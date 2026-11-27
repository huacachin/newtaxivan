<?php

namespace App\Livewire\Debts;

use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

use Illuminate\Support\Str;
use Livewire\Component;

class DebtPerDays extends Component
{
    /** Filtros */
    public string $monthDate = '';   // cualquier fecha del mes (YYYY-mm-dd)
    public bool   $onlyActive = true;
    public string $condition  = '';  // '', 'DT', 'GN', 'EX', 'EX5', etc.

    /** Datos calculados para la vista */
    public array $rows = [];       // filas de la grilla
    public array $summary = [];    // totales generales
    public array $days = [];       // cabecera de días del mes
    public array $dayTotals = [];  // totales por día (conteo de P y montos)

    public int $month;
    public int $year;
    public array $months = [];
    public array $years  = [];

// (opcional) persiste filtros en la URL:
    protected $queryString = [
        'onlyActive' => ['except' => true],
        'condition'  => ['except' => ''],
        'month'      => ['except' => null],
        'year'       => ['except' => null],
    ];

    public function mount(?string $monthDate = null, ?bool $onlyActive = true, ?string $condition = ''): void
    {
        $this->monthDate  = $monthDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $monthDate)
            ? $monthDate : now()->toDateString();
        $this->onlyActive = (bool) ($onlyActive ?? true);
        $this->condition  = (string) ($condition ?? '');

        $now = now(config('app.timezone','America/Lima'));
        // si vienen en querystring, respétalos; si no, calcula desde monthDate
        $seed = \Carbon\Carbon::parse($this->monthDate);
        $this->month = $this->month ?? (int) $seed->month;
        $this->year  = $this->year  ?? (int) $seed->year;

        // etiquetas de meses (ES)
        $this->months = [
            1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',
            7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'
        ];
        $this->years = range($now->year - 5, $now->year + 1);

        $this->syncMonthDate(); // asegura que monthDate = primer día de (year, month)
    }

    public function updatedMonth(): void
    {
        $this->syncMonthDate();
    }

    public function updatedYear(): void
    {
        $this->syncMonthDate();
    }

    private function syncMonthDate(): void
    {
        $dt = \Carbon\Carbon::create($this->year, $this->month, 1, 0, 0, 0, config('app.timezone','America/Lima'));
        $this->monthDate = $dt->toDateString();
    }


    /** Navegación de mes */
    public function prevMonth(): void
    {
        $this->monthDate = Carbon::parse($this->monthDate)->subMonth()->toDateString();
    }

    public function nextMonth(): void
    {
        $this->monthDate = Carbon::parse($this->monthDate)->addMonth()->toDateString();
    }

    /** Recalcular al cambiar filtros */
    public function updated($name): void
    {
        if (in_array($name, ['monthDate','onlyActive','condition'], true)) {
            // no hacemos nada especial; Livewire llamará a render()
        }
    }

    public function render()
    {
        $this->build();
        return view('livewire.debts.debt-per-days');
    }

    // =========================================================
    // ===================== CORE LÓGICA =======================
    // =========================================================

    private function build(): void
    {
        [$from, $toMonthEnd] = $this->monthBoundaries($this->monthDate);

        // Si es mes actual, cortar en hoy; si no, fin de mes
        $today   = now()->toDateString();
        $isCurr  = Carbon::parse($from)->isSameMonth($today);
        $cutoff  = $isCurr ? min($today, $toMonthEnd) : $toMonthEnd;

        // Días del mes (marcando domingos)
        $this->days = $this->makeDays($from, $toMonthEnd);

        // --- Vehículos a considerar ---
        $vehiclesQ = DB::table('vehicles as v')
            ->select('v.id','v.plate','v.sort_order','v.condition','v.status','v.termination_date');

        if ($this->onlyActive) {
            $vehiclesQ->where(function ($q) use ($from, $toMonthEnd) {
                $q->where('v.status', 'active')
                  ->orWhereExists(function ($sub) use ($from, $toMonthEnd) {
                      $sub->from('payments as p')
                          ->whereColumn('p.vehicle_id', 'v.id')
                          ->whereBetween(\DB::raw('DATE(p.date_payment)'), [$from, $toMonthEnd]);
                  })
                  ->orWhereExists(function ($sub) use ($from, $toMonthEnd) {
                      $sub->from('departures as d')
                          ->whereColumn('d.vehicle_id', 'v.id')
                          ->whereBetween('d.date', [$from, $toMonthEnd]);
                  });
            });
        }
        if ($this->condition !== '') {
            $vehiclesQ->where('v.condition', $this->condition);
        }

        // Los de baja van al final: ya no tienen número en el orden
        $vehicles = $vehiclesQ
            ->orderByRaw("v.status = 'active' DESC")
            ->orderByRaw('COALESCE(v.sort_order, 999999)')
            ->orderBy('v.plate')
            ->get();

        if ($vehicles->isEmpty()) {
            $this->rows    = [];
            $this->summary = ['paid_days'=>0,'paid_amount'=>0.0,'debt_days'=>0,'debt_amount'=>0.0];
            $this->dayTotals = [];
            return;
        }

        $vehicleIds = $vehicles->pluck('id')->all();

        // --- Costos por placa/día (todo el mes) ---
        $costs = DB::table('cost_per_plate_days as c')
            ->select('c.vehicle_id','c.date', DB::raw('SUM(c.amount) as amount'))
            ->whereIn('c.vehicle_id', $vehicleIds)
            ->whereBetween('c.date', [$from, $toMonthEnd])
            ->groupBy('c.vehicle_id','c.date')
            ->get();

        $costMap = [];
        foreach ($costs as $c) {
            $costMap[$c->vehicle_id][$c->date] = (float)$c->amount;
        }

        // --- Pagos por día (sum monto; excluye DEUDA) ---
        $payDay = DB::table('payments as p')
            ->select('p.vehicle_id', DB::raw('DATE(p.date_payment) as date'), DB::raw('SUM(p.amount) as total_paid'))
            ->whereIn('p.vehicle_id', $vehicleIds)
            ->where('p.type','<>','DEUDA')
            ->whereBetween(DB::raw('DATE(p.date_payment)'), [$from, $toMonthEnd])
            ->groupBy('p.vehicle_id', DB::raw('DATE(p.date_payment)'))
            ->get();

        $payMap = [];
        foreach ($payDay as $p) {
            $payMap[$p->vehicle_id][$p->date] = (float)$p->total_paid;
        }

        // --- Salidas por día (sum(times)) excluyendo Huachipa / Lima ---
        $deps = DB::table('departures as d')
            ->leftJoin('headquarters as h','h.id','=','d.headquarter_id')
            ->select('d.vehicle_id','d.date', DB::raw('SUM(d.times) as k1'))
            ->whereIn('d.vehicle_id', $vehicleIds)
            ->whereBetween('d.date', [$from, $toMonthEnd])
            ->where(function($q){
                $q->whereNull('h.name')->orWhereNotIn('h.name', ['Huachipa','lima']);
            })
            ->groupBy('d.vehicle_id','d.date')
            ->get();

        $depMap = [];
        foreach ($deps as $d) {
            $depMap[$d->vehicle_id][$d->date] = (int)$d->k1;
        }

        // --- Totales esperados (hasta cutoff, sin domingos) ---
        $expectedTotals = DB::table('cost_per_plate_days as c')
            ->select('c.vehicle_id', DB::raw('SUM(c.amount) as amt'))
            ->whereIn('c.vehicle_id', $vehicleIds)
            ->whereBetween('c.date', [$from, $cutoff])
            ->whereRaw('DAYOFWEEK(c.date) <> 1') // 1 = domingo
            ->groupBy('c.vehicle_id')
            ->pluck('amt','vehicle_id');

        // --- Inicializar totales por día (para el tfoot) ---
        $dayTotals = [];
        foreach ($this->days as $d) {
            $dayTotals[$d['d']] = [
                'p_count'     => 0,   // cantidad de "P" ese día
                'paid_amount' => 0.0, // monto acumulado de pagos (calculado por costo del día)
                'debt_count'  => 0,   // cantidad de días con deuda (celdas numéricas)
                'debt_amount' => 0.0, // monto acumulado de deuda ese día
            ];
        }

        // --- Construir filas ---
        $rows = [];
        $sumPaidDays = 0;   $sumPaidAmount = 0.0;
        $sumDebtDays = 0;   $sumDebtAmount = 0.0;
        $item = 0;

        foreach ($vehicles as $v) {
            $item++;
            $isExempt = Str::startsWith((string)$v->condition, 'EX'); // EX, EX5, ...
            // De baja: sale con su etiqueta "BAJA dd/mm"; desde ese día ya no se marca NT
            $retired = Vehicle::retiredLabel($v->status ?? 'active', $v->termination_date);
            $retiredFrom = $retired && $v->termination_date ? substr((string) $v->termination_date, 0, 10) : null;

            $row = [
                'item'        => $item,
                'cod'         => $retired ? '' : $v->sort_order,
                'plate'       => $v->plate,
                'retired'     => $retired,
                'condition'   => $v->condition,
                'is_legacy'   => false,
                'cells'       => [],
                'paid_days'   => 0,
                'paid_amount' => 0.0,
                'debt_days'   => 0,
                'debt_amount' => 0.0,
            ];

            foreach ($this->days as $d) {
                $date = $d['d'];

                // Domingos: no cuentan, celda vacía
                if ($d['isSunday']) {
                    $row['cells'][] = ['txt'=>'', 'class'=>''];
                    continue;
                }

                // Costo esperado: costpla_dia o fallback 10 si fecha <= 2023-04-30
                $cost = (float)($costMap[$v->id][$date] ?? 0.0);
                if ($cost == 0.0 && $date <= '2023-04-30') {
                    $cost = 10.0;
                }

                // Monto pagado ese día
                $paid = (float)($payMap[$v->id][$date] ?? 0.0);

                // 1) Si monto pagado >= costo esperado → "P" (pagado)
                if ($cost > 0 && $paid >= $cost) {
                    $row['cells'][] = ['txt'=>'P', 'class'=>'paid'];

                    if ($date <= $cutoff && !$isExempt) {
                        $row['paid_days']++;
                        $row['paid_amount'] += $cost;
                        $sumPaidDays++;
                        $sumPaidAmount += $cost;

                        $dayTotals[$date]['p_count']++;
                        $dayTotals[$date]['paid_amount'] += $cost;
                    }
                    continue;
                }

                // 2) Pago insuficiente o sin pago → ver salidas (ceil(k/2) vueltas)
                $k = (int)($depMap[$v->id][$date] ?? 0);
                if ($k > 0) {
                    $vueltas = (int)ceil($k / 2);
                    $row['cells'][] = ['txt'=>(string)$vueltas, 'class'=>'freq'];
                    if ($date <= $cutoff && !$isExempt) {
                        $row['debt_days']++;
                        $row['debt_amount'] += $cost;
                        $sumDebtDays++;
                        $sumDebtAmount += $cost;

                        $dayTotals[$date]['debt_count']++;
                        $dayTotals[$date]['debt_amount'] += $cost;
                    }
                } else {
                    // 3) Sin pago y sin salidas → NT (de baja: celda vacía)
                    $row['cells'][] = $retiredFrom && $date >= $retiredFrom
                        ? ['txt'=>'', 'class'=>'']
                        : ['txt'=>'NT', 'class'=>'nopay'];
                }
            }

            // Redondeos finales (EX ya es 0)
            if (!$isExempt) {
                $row['paid_amount'] = round($row['paid_amount'], 2);
                $row['debt_amount'] = round($row['debt_amount'], 2);
            }

            $rows[] = $row;
        }

        // --- Cesados: pagos con vehicle_id=NULL y legacy_plate (igual que payments/daily) ---
        $legacyAggs = DB::table('payments')
            ->selectRaw("legacy_plate as plate, DATE(date_payment) as date, SUM(amount) as total_paid")
            ->whereIn(DB::raw('UPPER(type)'), ['PAGO','RETRASO'])
            ->whereNotNull('date_payment')
            ->whereBetween('date_payment', [$from, $toMonthEnd])
            ->whereNull('vehicle_id')
            ->whereNotNull('legacy_plate')
            ->where('legacy_plate', '!=', '')
            ->groupBy('plate', 'date')
            ->get();

        // Agrupar por placa
        $legacyPlates = [];
        foreach ($legacyAggs as $r) {
            $plate = strtoupper(trim($r->plate));
            $legacyPlates[$plate][$r->date] = (float)$r->total_paid;
        }

        foreach ($legacyPlates as $plate => $payDays) {
            $item++;

            $row = [
                'item'        => $item,
                'cod'         => '',
                'plate'       => $plate,
                'condition'   => '',
                'is_legacy'   => true,
                'cells'       => [],
                'paid_days'   => 0,
                'paid_amount' => 0.0,
                'debt_days'   => 0,
                'debt_amount' => 0.0,
            ];

            foreach ($this->days as $d) {
                $date = $d['d'];
                if ($d['isSunday']) {
                    $row['cells'][] = ['txt'=>'', 'class'=>''];
                    continue;
                }

                $paid = (float)($payDays[$date] ?? 0.0);
                if ($paid > 0) {
                    $row['cells'][] = ['txt'=>'P', 'class'=>'paid'];
                    if ($date <= $cutoff) {
                        $row['paid_days']++;
                        $row['paid_amount'] += $paid;
                        $sumPaidDays++;
                        $sumPaidAmount += $paid;
                        $dayTotals[$date]['p_count']++;
                        $dayTotals[$date]['paid_amount'] += $paid;
                    }
                } else {
                    $row['cells'][] = ['txt'=>'', 'class'=>''];
                }
            }

            $row['paid_amount'] = round($row['paid_amount'], 2);
            $rows[] = $row;
        }

        $this->rows = $rows;
        $this->summary = [
            'paid_days'   => $sumPaidDays,
            'paid_amount' => round($sumPaidAmount, 2),
            'debt_days'   => $sumDebtDays,
            'debt_amount' => round($sumDebtAmount, 2),
        ];
        $this->dayTotals = $dayTotals;
    }

    // ======================= Helpers =========================

    private function monthBoundaries(string $anyDay): array
    {
        $d = Carbon::parse($anyDay)->startOfMonth();
        return [$d->toDateString(), $d->copy()->endOfMonth()->toDateString()];
    }

    private function makeDays(string $from, string $to): array
    {
        $days = [];
        $c = Carbon::parse($from);
        $end = Carbon::parse($to);
        while ($c->lte($end)) {
            $days[] = [
                'd' => $c->toDateString(),         // 2025-09-01
                'n' => (int)$c->format('j'),       // 1..31
                'isSunday' => $c->dayOfWeekIso === 7, // 7 = Domingo
            ];
            $c->addDay();
        }
        return $days;
    }

    public function exportSummary(){
        $route = route('exports.debts-per-days',["monthDate" => $this->monthDate, "onlyActive" => $this->onlyActive, "condition" => $this->condition]);
        $this->dispatch('url-open',["url" => $route]);
    }

    public function exportDetail(){
        $route = route('exports.debts-per-days-detail',["monthDate" => $this->monthDate, "onlyActive" => $this->onlyActive, "condition" => $this->condition]);
        $this->dispatch('url-open',["url" => $route]);
    }

}
