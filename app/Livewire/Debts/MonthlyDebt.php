<?php

namespace App\Livewire\Debts;

use App\Models\DebtDay;
use App\Models\Vehicle;
use App\Services\MassExoneration;
use App\Services\PastedPlates;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class MonthlyDebt extends Component
{
    // ======= Filtros / UI =======
    #[Url(as: 'month', history: true)]
    public string $monthDate = ''; // YYYY-MM-DD (día 1 del mes)

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'cond', history: true)]
    public string $condition = ''; // DT / GN / EX / EX5 / Exonerado / Amortizado / PEN (con deuda pendiente)

    // Selects mes/año para homogeneizar con la vista
    public int $month;            // 1..12
    public int $year;             // p.ej. 2023..2028
    public array $months = [];    // [1=>'ENERO', ...]
    public array $years  = [];    // [2022,2023,2024,...]

    // ======= Placas pegadas desde Excel (ver PastedPlates) =======
    /** @var list<string> Placas del filtro (vacío = sin filtro); se mantiene al cambiar de mes */
    #[Locked]
    public array $plateList = [];

    /** @var list<string> Placas pegadas que no salen en la tabla */
    #[Locked]
    public array $plateListMissing = [];

    public bool $plateListOpen = false;

    /** Texto del cuadro de pegar (se puede editar antes de filtrar). */
    public string $plateListText = '';

    // Datos de salida
    public array $rows = [];
    public array $totals = [
        'total'      => 0.0,
        'exonerated' => 0.0,
        'to_pay'     => 0.0,
        'amortized'  => 0.0,
        'pending'    => 0.0,
    ];

    // ======= Exoneración masiva (solo director y administrador; ver MassExoneration) =======
    /** @var list<int|string> Deudas marcadas (ids de debt_days) */
    public array $selected = [];

    public bool $bulkOpen = false;

    /** Qué exonerar a cada placa: todo el pendiente, un monto fijo o N días (abre en monto fijo vacío: 0 a cada una). */
    public string $bulkMode = MassExoneration::MODE_FIXED;

    /** Monto fijo por placa (modo "monto fijo"). */
    public $bulkAmount = null;

    /** Días por placa (modo "días"). */
    public $bulkDays = 1;

    public string $bulkReason = '';

    /** @var list<array{id: int, plate: string, pending: float, unit: float, amount: string}> Vista previa editable */
    public array $bulkRows = [];

    /** @var list<string> Motivos más usados, para sugerirlos */
    public array $bulkReasons = [];

    /** Modo de la vista previa cuando los montos vienen de lo pegado (ninguna opción marcada). */
    public const BULK_MODE_PASTED = 'pasted';

    /** @var list<string> Avisos de lo pegado que no entró a la exoneración (sin pendiente, sin monto...) */
    #[Locked]
    public array $bulkNotes = [];

    /** @var list<array{id: string, plates: int, total: float, at: string, reason: string, user: string}> Tandas del mes */
    public array $batches = [];

    // ======= Ciclo de vida =======
    public function mount(): void
    {
        // monthDate por defecto: primer día del mes actual
        if (empty($this->monthDate)) {
            $this->monthDate = now()->startOfMonth()->toDateString();
        }

        // Catálogo de meses (ES)
        $this->months = [
            1=>'ENERO', 2=>'FEBRERO', 3=>'MARZO', 4=>'ABRIL',
            5=>'MAYO', 6=>'JUNIO', 7=>'JULIO', 8=>'AGOSTO',
            9=>'SEPTIEMBRE', 10=>'OCTUBRE', 11=>'NOVIEMBRE', 12=>'DICIEMBRE',
        ];

        // Rango de años (ajústalo a tu gusto)
        $yNow = (int) now()->year;
        $this->years = range($yNow - 5, $yNow + 1);

        // Sincronizar month/year a partir de monthDate
        $this->syncMonthYearFromMonthDate();

        $this->loadData();
    }

    public function render()
    {
        return view('livewire.debts.monthly-debt', ['canExonerate' => $this->canExonerate()]);
    }

    // ======= Exoneración masiva =======
    private function canExonerate(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(MassExoneration::ROLES);
    }

    /** Marca todas las deudas de la lista que tienen pendiente (respeta los filtros). */
    public function selectPending(): void
    {
        abort_unless($this->canExonerate(), 403);

        $this->selected = collect($this->rows)
            ->filter(fn (array $row) => round((float) $row['pending'], 2) > 0)
            ->map(fn (array $row) => (string) $row['id'])
            ->values()->all();
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    /** Abre la vista previa con las deudas marcadas que todavía tienen pendiente. */
    public function openBulk(): void
    {
        abort_unless($this->canExonerate(), 403);

        $this->loadData(); // pendientes al día (pudo entrar un pago)
        $marked = array_map('strval', $this->selected);

        $this->bulkRows = collect($this->rows)
            ->filter(fn (array $row) => in_array((string) $row['id'], $marked, true) && round((float) $row['pending'], 2) > 0)
            ->map(fn (array $row) => [
                'id' => (int) $row['id'],
                'plate' => (string) $row['plate'],
                'pending' => round((float) $row['pending'], 2),
                'unit' => (float) $row['unit'],
                'amount' => '',
            ])->values()->all();

        if ($this->bulkRows === []) {
            $this->dispatch('errorAlert', ['message' => 'Marca al menos una placa con deuda pendiente.']);

            return;
        }

        $this->resetErrorBag();
        $this->bulkNotes = [];
        // Empieza en 0 por placa: el monto de cada una se escribe (o se elige "Todo el pendiente")
        $this->bulkMode = MassExoneration::MODE_FIXED;
        $this->bulkAmount = null;
        $this->bulkDays = 1;
        $this->bulkReason = '';
        $this->bulkReasons = MassExoneration::frequentReasons();
        $this->fillBulkAmounts();
        $this->bulkOpen = true;
    }

    /**
     * Abre la vista previa con los montos pegados (columnas Placa y Monto):
     * las placas de la tabla que traen monto y tienen pendiente, cada una con
     * su monto. Avisa de las que se quedan fuera.
     *
     * @param  array<string, float>  $amounts  placa => monto (PastedPlates::amounts)
     */
    private function openBulkWithAmounts(array $amounts): void
    {
        $withPending = [];
        $noPending = [];
        $noAmount = [];
        foreach ($this->rows as $row) {
            $hasPending = round((float) $row['pending'], 2) > 0;
            if (! isset($amounts[PastedPlates::key((string) $row['plate'])])) {
                if ($hasPending) {
                    $noAmount[] = $row['plate'];
                }
            } elseif ($hasPending) {
                $withPending[] = (string) $row['id'];
            } else {
                $noPending[] = $row['plate'];
            }
        }

        $month = ($this->months[$this->month] ?? '').' '.$this->year;
        if ($withPending === []) {
            $this->dispatch('errorAlert', ['message' => "Ninguna de las placas pegadas con monto tiene deuda pendiente en {$month}."]);

            return;
        }

        $this->selected = $withPending;
        $this->openBulk();
        $this->bulkMode = self::BULK_MODE_PASTED;
        foreach ($this->bulkRows as $i => $row) {
            $this->bulkRows[$i]['amount'] = number_format($amounts[PastedPlates::key($row['plate'])] ?? 0, 2, '.', '');
        }

        $notInTable = array_values(array_intersect($this->plateListMissing, array_keys($amounts)));
        $this->bulkNotes = array_values(array_filter([
            $noPending ? 'Sin deuda pendiente, no entran: '.implode(', ', $noPending).'.' : null,
            $noAmount ? 'Sin monto en lo pegado, no entran: '.implode(', ', $noAmount).'.' : null,
            $notInTable ? "No están en la tabla de {$month}: ".implode(', ', $notInTable).'.' : null,
        ]));
    }

    public function closeBulk(): void
    {
        $this->bulkOpen = false;
        $this->bulkRows = [];
        $this->bulkNotes = [];
        $this->resetErrorBag();
    }

    public function updatedBulkMode(): void
    {
        $this->fillBulkAmounts();
    }

    public function updatedBulkAmount(): void
    {
        $this->fillBulkAmounts();
    }

    public function updatedBulkDays(): void
    {
        $this->fillBulkAmounts();
    }

    /** Propone el monto de cada placa según el modo elegido (pisa lo escrito a mano). */
    private function fillBulkAmounts(): void
    {
        if ($this->bulkMode === self::BULK_MODE_PASTED) {
            return; // los montos pegados no se pisan hasta elegir una opción
        }

        $amount = self::toNumber($this->bulkAmount);
        $days = (int) self::toNumber($this->bulkDays);

        foreach ($this->bulkRows as $i => $row) {
            $proposed = MassExoneration::proposed($this->bulkMode, (float) $row['pending'], (float) $row['unit'], $amount, $days);
            $this->bulkRows[$i]['amount'] = number_format($proposed, 2, '.', '');
        }
    }

    public function removeBulkRow(int $index): void
    {
        unset($this->bulkRows[$index]);
        $this->bulkRows = array_values($this->bulkRows);

        if ($this->bulkRows === []) {
            $this->closeBulk();
        }
    }

    /** Guarda la tanda: todo o nada. */
    public function confirmBulk(MassExoneration $exoneration): void
    {
        abort_unless($this->canExonerate(), 403);

        $this->resetErrorBag();
        $this->bulkReason = trim($this->bulkReason);
        try {
            $this->validate(
                ['bulkReason' => 'required|string|max:'.MassExoneration::REASON_MAX],
                [],
                ['bulkReason' => 'motivo'],
            );
        } catch (ValidationException $e) {
            // Con muchas placas el motivo queda fuera de la vista: el navegador lo enfoca
            $this->dispatch('bulk-invalid', target: 'bulkReason');

            throw $e;
        }

        $rows = array_map(fn (array $row) => [
            'id' => (int) $row['id'],
            'plate' => (string) $row['plate'],
            'pending' => (float) $row['pending'],
            'amount' => round(self::toNumber($row['amount']), 2),
        ], $this->bulkRows);

        if ($problems = MassExoneration::problems($rows)) {
            $this->addError('bulk', implode(' ', $problems));
            $first = collect($rows)->first(fn (array $row) => MassExoneration::problems([$row]) !== []);
            $this->dispatch('bulk-invalid', target: 'bulk-amount-'.$first['id']);

            return;
        }

        try {
            $done = $exoneration->apply(array_column($rows, 'amount', 'id'), $this->bulkReason, (int) auth()->id());
        } catch (\DomainException $e) {
            $this->addError('bulk', $e->getMessage());
            $this->loadData();

            return;
        }

        $this->closeBulk();
        $this->selected = [];
        $this->loadData();
        $this->dispatch('successAlert', ['message' => "Se exoneraron {$done['count']} placa(s) por S/ ".number_format($done['total'], 2).'.']);
    }

    /** Deshace una tanda completa: lo exonerado vuelve al pendiente de cada placa. */
    public function undoBatch(string $batchId, MassExoneration $exoneration): void
    {
        abort_unless($this->canExonerate(), 403);

        $undone = $exoneration->undo($batchId);
        $this->loadData();

        if ($undone['count'] === 0) {
            $this->dispatch('errorAlert', ['message' => 'Esa exoneración masiva ya no existe.']);

            return;
        }

        $this->dispatch('successAlert', ['message' => "Se deshizo la exoneración de {$undone['count']} placa(s) por S/ ".number_format($undone['total'], 2).'.']);
    }

    /** Número escrito con punto o coma decimal (vacío o inválido = 0). */
    private static function toNumber(mixed $value): float
    {
        $value = str_replace(',', '.', trim((string) $value));

        return is_numeric($value) ? (float) $value : 0.0;
    }

    // ======= Placas pegadas =======
    /** Abre el cuadro de pegar con lo último pegado (o la lista vigente), para cambiarlo. */
    public function openPlateList(): void
    {
        $this->resetErrorBag('plateListText');
        if (trim($this->plateListText) === '') {
            $this->plateListText = implode("\n", $this->plateList);
        }
        $this->plateListOpen = true;
    }

    public function closePlateList(): void
    {
        $this->plateListOpen = false;
        $this->resetErrorBag('plateListText');
    }

    /** Deja en el cuadro cada placa en su línea, con su monto si lo trae (quita "(BAJA 27/11)" y lo demás). */
    public function cleanPlateList(): void
    {
        $this->resetErrorBag('plateListText');
        $this->plateListText = PastedPlates::clean($this->plateListText);
    }

    /**
     * Filtra la tabla por las placas pegadas (reemplaza la búsqueda de una
     * placa). Si traen monto, a quien puede exonerar le abre la exoneración
     * con esos montos.
     */
    public function applyPlateList(): void
    {
        $this->validate(['plateListText' => 'max:'.PastedPlates::TEXT_MAX], [], ['plateListText' => 'lista de placas']);

        $plates = PastedPlates::parse($this->plateListText);
        if ($plates === []) {
            $this->addError('plateListText', 'No se encontró ninguna placa en lo pegado.');

            return;
        }

        $this->plateList = $plates;
        $this->search = '';
        $this->plateListOpen = false;
        $this->loadData();

        $amounts = PastedPlates::amounts($this->plateListText);
        if ($amounts !== [] && $this->canExonerate()) {
            $this->openBulkWithAmounts($amounts);
        }
    }

    public function clearPlateList(): void
    {
        $this->plateList = [];
        $this->plateListText = '';
        $this->loadData();
    }

    // ======= Sync helpers =======
    private function syncMonthYearFromMonthDate(): void
    {
        $d = Carbon::parse($this->monthDate ?: now())->startOfMonth();
        $this->month = (int) $d->month;
        $this->year  = (int) $d->year;
    }

    private function syncMonthDateFromParts(): void
    {
        // Siempre usa día 1 del mes seleccionado
        $m = max(1, min(12, (int)$this->month));
        $y = (int) $this->year;
        $this->monthDate = Carbon::create($y, $m, 1)->toDateString();
    }

    private function monthRange(): array
    {
        $d1 = Carbon::parse($this->monthDate ?: now())->startOfMonth();
        $d2 = (clone $d1)->endOfMonth();
        return [$d1->toDateString(), $d2->toDateString()];
    }

    // ======= Listeners de UI =======
    public function updated($prop): void
    {
        if (in_array($prop, ['monthDate','search','condition'], true)) {
            if ($prop === 'monthDate') {
                $this->syncMonthYearFromMonthDate();
            }
            $this->loadData();
        }
    }

    // Cambios desde los selects
    public function updatedMonth(): void
    {
        $this->syncMonthDateFromParts();
        $this->loadData();
    }
    public function updatedYear(): void
    {
        $this->syncMonthDateFromParts();
        $this->loadData();
    }

    public function prevMonth(): void
    {
        $this->monthDate = Carbon::parse($this->monthDate ?: now())
            ->subMonthNoOverflow()
            ->startOfMonth()
            ->toDateString();

        $this->syncMonthYearFromMonthDate();
        $this->loadData();
    }

    public function nextMonth(): void
    {
        $this->monthDate = Carbon::parse($this->monthDate ?: now())
            ->addMonthNoOverflow()
            ->startOfMonth()
            ->toDateString();

        $this->syncMonthYearFromMonthDate();
        $this->loadData();
    }

    // ======= Core =======
    public function loadData(): void
    {
        [$from, $to] = $this->monthRange();

        $q = DebtDay::query()
            ->whereBetween('date', [$from, $to]);

        // Filtro por condición
        if ($this->condition === 'Exonerado') {
            $q->where('exonerated', '>', 0);
        } elseif ($this->condition === 'Amortizado') {
            $q->where('amortized', '>', 0);
        } elseif ($this->condition === 'PEN') {
            // Misma formula que la columna PEND: total - exonerado - amortizado
            $q->whereRaw('COALESCE(total,0) - COALESCE(exonerated,0) - COALESCE(amortized,0) > 0');
        } elseif (!empty($this->condition)) {
            $q->where('condition', $this->condition);
        }

        // Filtro por búsqueda de placa (en legacy_plate o vehicles.plate)
        if (!empty($this->search)) {
            $needle = mb_strtolower(trim($this->search));
            $q->where(function ($w) use ($needle) {
                $w->whereRaw('LOWER(legacy_plate) LIKE ?', ['%' . $needle . '%'])
                    ->orWhereExists(function ($sub) use ($needle) {
                        $sub->from('vehicles as v')
                            ->whereColumn('v.id', 'debt_days.vehicle_id')
                            ->whereRaw('LOWER(v.plate) LIKE ?', ['%' . $needle . '%']);
                    });
            });
        }

        $rows = $q->with('details.images')->orderBy('id')->get();

        // Map vehículos para COD/PLACA/COND
        $vehicleIds = $rows->pluck('vehicle_id')->filter()->unique()->values();

        // Puedes dejarlo sin orderBy aquí; el orden real lo haremos en $out.
        // Lo dejo con COALESCE por si lo quieres mantener.
        $vehicles = Vehicle::query()
            ->whereIn('id', $vehicleIds)
            ->get(['id','sort_order','plate','condition','status','termination_date'])
            ->keyBy('id');

        // Lookup por placa para legacy plates (sin vehicle_id)
        $legacyPlates = $rows->whereNull('vehicle_id')->pluck('legacy_plate')->filter()->unique()->values();
        $vehiclesByPlate = $legacyPlates->isNotEmpty()
            ? Vehicle::query()
                ->whereIn('plate', $legacyPlates)
                ->get(['id','sort_order','plate','condition','status','termination_date'])
                ->keyBy(fn($v) => strtoupper(trim($v->plate)))
            : collect();

        $out = [];

        // reinicia acumuladores en cada loadData()
        $tt_total = 0.0;
        $tt_ex    = 0.0;
        $tt_toPay = 0.0;
        $tt_amort = 0.0;
        $tt_pend  = 0.0;

        // Placas pegadas: solo salen las de la lista (y se anota cuáles no están)
        $listed = array_flip($this->plateList);
        $found = [];

        $item = 0;
        foreach ($rows as $row) {
            $veh      = $row->vehicle_id ? ($vehicles[$row->vehicle_id] ?? null) : null;
            if (!$veh && $row->legacy_plate) {
                $veh = $vehiclesByPlate[strtoupper(trim($row->legacy_plate))] ?? null;
            }
            $plateStr = $veh ? $veh->plate : ($row->legacy_plate ?? '');

            if ($listed) {
                $plateKey = PastedPlates::key($plateStr);
                if (! isset($listed[$plateKey])) {
                    continue;
                }
                $found[$plateKey] = true;
            }
            $item++;

            // La placa de baja ya no tiene número en el orden: sale con su etiqueta "BAJA dd/mm"
            $retired  = $veh ? Vehicle::retiredLabel($veh->status, $veh->termination_date?->toDateString()) : null;
            $cod      = $retired ? '' : ($veh?->sort_order ?? '');
            $cond     = $row->condition ?: ($veh->condition ?? '');

            $daysText      = $this->buildDaysLabel($row, $from);
            $daysBreakdown = $this->buildDaysBreakdown($row, $from);

            $daysLate   = (int) $row->days_late;    // DÍAS
            $total      = (float) $row->total;      // S/
            $exonerated = (float) $row->exonerated; // S/
            $amort      = (float) $row->amortized;  // S/
            $toPay      = max(0.0, $total - $exonerated);          // S/
            $pending    = max(0.0, $total - $exonerated - $amort); // S/

            // Recopilar imágenes de todos los detalles
            $images = [];
            foreach ($row->details as $det) {
                foreach ($det->images as $img) {
                    $images[] = asset('storage/' . $img->image_path);
                }
            }

            $out[] = [
                'id'             => $row->id,
                'item'           => $item,
                'cod'            => $cod,
                'plate'          => $plateStr,
                'retired'        => $retired,
                'condition'      => $cond,
                'days_text'      => $daysText,
                'days_breakdown' => $daysBreakdown,
                'days_late'      => $daysLate,
                'total'          => $total,
                'exonerated'     => $exonerated,
                'to_pay'         => $toPay,
                'amortized'      => $amort,
                'pending'        => $pending,
                'unit'           => MassExoneration::unitCost($total, $daysLate), // costo de un día de esta deuda
                'images'         => $images,
            ];

            // Acumuladores
            $tt_total += $total;
            $tt_ex    += $exonerated;
            $tt_toPay += $toPay;
            $tt_amort += $amort;
            $tt_pend  += $pending;
        }

        $this->rows = collect($out)->values()->all();
        $this->plateListMissing = array_values(array_diff($this->plateList, array_keys($found)));
        $this->totals = [
            'total'      => $tt_total,
            'exonerated' => $tt_ex,
            'to_pay'     => $tt_toPay,
            'amortized'  => $tt_amort,
            'pending'    => $tt_pend,
        ];

        // Exoneración masiva: solo siguen marcadas las deudas visibles con pendiente
        $markable = collect($out)->filter(fn (array $r) => round((float) $r['pending'], 2) > 0)->map(fn (array $r) => (string) $r['id'])->all();
        $this->selected = array_values(array_intersect(array_map('strval', $this->selected), $markable));

        $this->batches = $this->canExonerate()
            ? MassExoneration::batchesBetween($from, $to)->map(fn (object $batch) => [
                'id' => (string) $batch->batch_id,
                'plates' => (int) $batch->plates,
                'total' => (float) $batch->total,
                'at' => Carbon::parse($batch->created_at)->format('d/m/Y H:i'),
                'reason' => (string) $batch->reason,
                'user' => (string) $batch->user_name,
            ])->all()
            : [];
    }


    /** Construye texto de días “X / X1” (azul en X1) */
    private function buildDaysLabel(DebtDay $row, string $fromDate): string
    {
        $monthStart   = Carbon::parse($fromDate)->startOfMonth();
        $daysInMonth  = $monthStart->daysInMonth;

        $parts = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $col = 'd'.$d;
            $val = (string) ($row->{$col} ?? '');
            if ($val === 'X1') {
                $parts[] = "<b style='color:blue'>{$d},</b>";
            } elseif ($val === 'X') {
                $parts[] = "{$d},";
            }
        }
        return implode('', $parts);
    }

    /**
     * Devuelve un array estructurado de los días no trabajados,
     * pensado para renderizar chips en la vista mobile.
     *   [['day' => 5, 'kind' => 'X'], ['day' => 12, 'kind' => 'X1'], ...]
     */
    private function buildDaysBreakdown(DebtDay $row, string $fromDate): array
    {
        $monthStart  = Carbon::parse($fromDate)->startOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        $out = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $val = (string) ($row->{'d'.$d} ?? '');
            if ($val === 'X' || $val === 'X1') {
                $out[] = ['day' => $d, 'kind' => $val];
            }
        }
        return $out;
    }

    public function detail($id): void
    {
        $route = route('debts.monthly.detail', ["id" => $id]);
        $this->dispatch('url-open', ["url" => $route]);
    }

    // ======= Export (ajusta route names si usas otros) =======
    public function exportSummary(): void
    {
        $route = route('exports.debts.monthly', [
            'month'     => $this->monthDate,
            'search'    => $this->search,
            'condition' => $this->condition,
        ]);
        $this->dispatch('url-open', ['url' => $route]);
    }

    public function export(): void
    {
        $route = route('exports.debts-monthly', [
            'month'     => $this->monthDate,
            'search'    => $this->search,
            'condition' => $this->condition,
        ]);
        $this->dispatch('url-open', ['url' => $route]);
    }
}
