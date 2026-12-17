<?php

namespace App\Livewire\Draws;

use App\Models\Draw;
use App\Models\DrawBlock;
use App\Models\DrawBlockException;
use App\Models\DrawEntry;
use App\Models\Holiday;
use App\Models\Vehicle;
use App\Services\DrawService;
use App\Services\SanctionReasons;
use App\Services\SanctionRules;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Sorteos: grilla de vehículos activos (sin los NT en rojo) por días hábiles
 * del mes (lunes a sábado sin feriados no laborables; el feriado laborable se sortea
 * normal y su columna va en rojo). Se sortea hoy o el siguiente día hábil, con su botón
 * en la cabecera; todos salen marcados y quien se desmarca no participa ese
 * día (queda registrado como excluido). El reparto y sus reglas viven en
 * DrawService. Solo el director anula, solo el último sorteo y con motivo.
 *
 * Cada día sorteado (real o simulado) abre el PDF de su orden de salida, que
 * se descarga y se manda por WhatsApp como archivo.
 *
 * Placas bloqueadas (director, gerente y administrador): se bloquean todo un
 * mes, un rango de fechas, días específicos o hasta desbloquearlas, y no
 * entran al sorteo ni a la simulación esos días (candado en la grilla). Las
 * que no entran a ningún sorteo que queda del mes van abajo de todo. Con clic
 * en los candados se marcan días para desbloquearlos con un motivo. Cada placa
 * tiene su historial de sanciones (clic en la placa).
 *
 * Amonestar placas (en el código "sancionar"; los mismos que bloquean):
 * motivo y foto opcional; sola no bloquea. Al juntar las que piden las reglas
 * (2 si no se cambian) la placa se suspende sola: 1 día de sorteo si los
 * motivos son distintos, 2 si se repite uno, sin contar domingos
 * (DrawService::sanction). Las reglas las cambian el director, el gerente y
 * los administradores en Configuración (SanctionRules). Cada placa lleva su
 * semáforo: verde, ámbar o rojo (a una de la suspensión o suspendida).
 *
 * Simular llena el mes en pantalla sin guardar nada: cada día participan al
 * azar entre simMin y simMax vehículos y al resto se le quita el check. Se
 * guarda solo la semilla, así cada render rehace la misma simulación.
 */
class Index extends Component
{
    use WithFileUploads;

    /** Aviso cuando el controlador intenta quitar un bloqueo que no puso él hoy. */
    private const LIFT_ONLY_TODAY = 'El controlador solo puede desbloquear los bloqueos que puso él mismo hoy; los demás los quita el director, el gerente o el administrador.';

    public const MONTHS = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    #[Url]
    public int $month = 0;

    #[Url]
    public int $year = 0;

    /** Vehículos marcados por día sorteable: ['Y-m-d' => [vehicle_id, ...]]. */
    public array $included = [];

    public ?int $annulDrawId = null;

    public string $annulReason = '';

    public string $holidayDate = '';

    public string $holidayDescription = '';

    /** Feriado laborable: ese día se sortea normal (si no, Sorteos lo salta). */
    public bool $holidayWorking = false;

    /** Semilla de la simulación en pantalla (null = viendo los sorteos reales). */
    public ?int $simSeed = null;

    public int $simMin = 28;

    public int $simMax = 38;

    /** Placa cuyo historial de sanciones se está viendo. */
    public ?int $historyVehicleId = null;

    /** Domingo cuyo sorteo se está preparando (lista para elegir quiénes participan). */
    public ?string $sundayDate = null;

    /** Foto de la sanción que se está registrando (opcional). */
    public ?TemporaryUploadedFile $sanctionPhoto = null;

    public function mount(): void
    {
        $this->authorizeAccess();

        if ($this->month < 1 || $this->month > 12 || $this->year < 2000) {
            $this->month = Carbon::today()->month;
            $this->year = Carbon::today()->year;
        }
    }

    public function prevMonth(): void
    {
        $this->goToMonth(Carbon::create($this->year, $this->month, 1)->subMonth()->toDateString());
    }

    public function nextMonth(): void
    {
        $this->goToMonth(Carbon::create($this->year, $this->month, 1)->addMonth()->toDateString());
    }

    public function goToMonth(string $date): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return;
        }
        $day = Carbon::parse($date);
        $this->month = $day->month;
        $this->year = $day->year;
    }

    /* ---------- Simular (no guarda nada) ---------- */

    public function openSimulation(): void
    {
        $this->authorizeAccess();

        $this->resetValidation();
        $this->dispatch('open-modal', ['name' => 'simulateModal', 'focus' => 'simMin']);
    }

    public function simulate(): void
    {
        $this->authorizeAccess();

        $this->validate(
            ['simMin' => 'required|integer|min:1|max:999', 'simMax' => 'required|integer|gte:simMin|max:999'],
            ['simMax.gte' => 'El máximo no puede ser menor que el mínimo.'],
            ['simMin' => 'mínimo', 'simMax' => 'máximo'],
        );

        $this->simSeed = random_int(1, 2_147_483_647);
        $this->dispatch('modal-close', ['name' => 'simulateModal']);
    }

    public function resimulate(): void
    {
        $this->authorizeAccess();

        $this->simSeed = random_int(1, 2_147_483_647);
    }

    public function exitSimulation(): void
    {
        $this->simSeed = null;
    }

    /* ---------- Sortear ---------- */

    /**
     * Valida y pide confirmación mostrando cuántos participan y a quiénes se quita.
     */
    public function confirmDraw(string $date): void
    {
        $this->authorizeAccess();

        $drawable = $this->drawableDates();
        if (! in_array($date, $drawable, true)) {
            $this->dispatch('errorAlert', ['message' => 'Ese día ya no se puede sortear. Actualiza la página.']);

            return;
        }

        $vehicles = DrawService::activeVehicles($date)->get(['id', 'plate']);
        // Con las casillas cerradas entran todas las habilitadas, igual que al sortear
        $included = DrawService::participantIds($date, $vehicles->pluck('id')->all(), $this->included[$date] ?? []);
        $participants = $vehicles->whereIn('id', $included);
        $excluded = $vehicles->whereNotIn('id', $included);

        if ($participants->isEmpty()) {
            $this->dispatch('errorAlert', ['message' => 'Marca al menos un vehículo para sortear.']);

            return;
        }

        $html = 'Participan <b>'.$participants->count().'</b> vehículo(s), números del 1 al '.$participants->count().'.';
        if (Carbon::parse($date)->isSunday()) {
            // Domingo: entran solo los elegidos en la lista; se nombran ellos, no los que faltan
            $html .= '<br>Solo ellos: <b>'.e($participants->sortBy('plate')->pluck('plate')->implode(', ')).'</b>'
                .'<br><small>El domingo es un sorteo aparte: no cambia la rotación ni los números de lunes a sábado.</small>';
        } else {
            if ($excluded->isNotEmpty()) {
                $html .= '<br>Sin participar ('.$excluded->count().'): <b>'.e($excluded->pluck('plate')->implode(', ')).'</b>';
            }
            $blockedPlates = Vehicle::whereIn('id', DrawBlock::blockedVehicleIdsOn($date))->orderBy('plate')->pluck('plate');
            if ($blockedPlates->isNotEmpty()) {
                $html .= '<br>Bloqueadas, no entran ('.$blockedPlates->count().'): '.e($blockedPlates->implode(', '));
            }
        }
        if ($this->isSundayTest($date)) {
            // En prueba no se guarda nada: no hay días saltados ni lunes que cambie
            $html .= '<br><b class="text-warning">PRUEBA: el sorteo de los domingos todavía no se guarda.</b>';
            $this->dispatch('draw-confirm', date: $date, title: '¿Sortear el '.$this->dayLabel($date).'? (prueba)', html: $html);

            return;
        }
        // Días hábiles que se saltan (el domingo es opcional, no se avisa)
        $skipped = array_filter($drawable, fn (string $d) => $d < $date && ! Carbon::parse($d)->isSunday());
        if ($skipped) {
            $html .= '<br><span class="text-danger">El '.e(implode(' y el ', array_map(fn (string $d) => $this->dayLabel($d), $skipped))).' quedará sin sorteo.</span>';
        }
        $html .= '<br><small class="text-muted">Una vez sorteado no se puede repetir; solo el director puede anularlo.</small>';

        $this->dispatch('draw-confirm', date: $date, title: '¿Sortear el '.$this->dayLabel($date).'?', html: $html);
    }

    /**
     * Sortear un domingo: primero se abre la lista de placas activas (sin las
     * bloqueadas ni los NT en rojo), todas sin marcar, para elegir quiénes
     * SOLO participan.
     */
    public function openSundayDraw(string $date): void
    {
        $this->authorizeAccess();

        if (! Carbon::parse($date)->isSunday() || ! in_array($date, $this->drawableDates(), true)) {
            $this->dispatch('errorAlert', ['message' => 'Ese domingo ya no se puede sortear. Actualiza la página.']);

            return;
        }

        $this->sundayDate = $date;
        $this->dispatch('sunday-draw-open', date: $date, selected: array_map('intval', $this->included[$date] ?? []));
    }

    /**
     * Toma las placas elegidas en la lista del domingo y pasa a la confirmación
     * de siempre (y de ahí al sorteo).
     *
     * @param  array<int, int|string>  $vehicleIds
     */
    public function confirmSundayDraw(string $date, array $vehicleIds): void
    {
        $this->authorizeAccess();

        if ($date !== $this->sundayDate || ! Carbon::parse($date)->isSunday()) {
            $this->dispatch('errorAlert', ['message' => 'Vuelve a abrir el sorteo del domingo.']);

            return;
        }

        $eligible = DrawService::activeVehicles($date)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $chosen = array_values(array_intersect(array_map('intval', $vehicleIds), $eligible));
        if (! $chosen) {
            $this->dispatch('errorAlert', ['message' => 'Marca al menos una placa para el sorteo del domingo.']);

            return;
        }

        $this->included[$date] = array_map('strval', $chosen);
        $this->dispatch('modal-close', ['name' => 'sundayDrawModal']);
        $this->confirmDraw($date);
    }

    public function draw(string $date): void
    {
        $this->authorizeAccess();

        try {
            $draw = app(DrawService::class)->run($date, $this->included[$date] ?? [], auth()->user());
        } catch (ValidationException $e) {
            $this->dispatch('errorAlert', ['message' => collect($e->errors())->flatten()->first()]);

            return;
        } catch (QueryException $e) {
            // 23000: otro usuario sorteó ese día justo antes; 40001: choque de bloqueos
            if (! in_array($e->getCode(), ['23000', '40001'], true)) {
                throw $e;
            }
            $this->dispatch('errorAlert', ['message' => 'Otro usuario acaba de sortear. Actualiza la página.']);

            return;
        }

        unset($this->included[$date]);
        if ($this->sundayDate === $date) {
            $this->sundayDate = null;
        }

        // Si por fuerza mayor alguien repitió número en el mes, se avisa en el momento
        $warning = '';
        if ($draw->repeated_numbers > 0) {
            $plates = app(DrawService::class)->repeatedPlates($draw);
            $warning = "Ojo: {$draw->repeated_numbers} placa(s) repitieron un número que ya tuvieron este mes"
                .($plates ? ' ('.implode(', ', $plates).')' : '')
                .'. Pasa cuando participan pocos vehículos; en la grilla quedan con recuadro rojo.';
        }

        // Aviso con el PDF del orden de salida para verlo o descargarlo y mandarlo por WhatsApp
        $this->dispatch('draw-done',
            title: '¡Sorteo realizado!',
            text: Draw::orderTitleFor($draw->date->toDateString())." · {$draw->participants} participantes",
            warning: $warning,
            pdfUrl: route('draws.pdf', $draw),
            downloadUrl: route('draws.pdf', ['draw' => $draw, 'descargar' => 1]),
        );
    }

    /* ---------- Anular (solo director) ---------- */

    public function openAnnul(int $drawId): void
    {
        $this->authorizeDirector();

        $this->annulDrawId = $drawId;
        $this->annulReason = '';
        $this->resetValidation();
        $this->dispatch('open-modal', ['name' => 'annulDrawModal', 'focus' => 'annulReason']);
    }

    public function annul(): void
    {
        $this->authorizeDirector();

        $this->validate(
            ['annulDrawId' => 'required|integer', 'annulReason' => 'required|string|min:5|max:255'],
            [],
            ['annulReason' => 'motivo'],
        );

        try {
            $draw = app(DrawService::class)->annul($this->annulDrawId, trim($this->annulReason), auth()->user());
        } catch (ValidationException $e) {
            $this->dispatch('modal-close', ['name' => 'annulDrawModal']);
            $this->dispatch('errorAlert', ['message' => collect($e->errors())->flatten()->first()]);

            return;
        }

        $this->reset('annulDrawId', 'annulReason');
        $this->dispatch('modal-close', ['name' => 'annulDrawModal']);
        $this->dispatch('successAlert', ['message' => 'Sorteo del '.$this->dayLabel($draw->date->toDateString()).' anulado.']);
    }

    /* ---------- Placas bloqueadas ---------- */

    public function openBlocks(): void
    {
        $this->authorizeAccess();

        $this->dispatch('open-modal', ['name' => 'blocksModal']);
    }

    /**
     * Datos del formulario de "Bloquear": desde qué día se puede bloquear (lo
     * ya sorteado no cambia), los feriados que el calendario deshabilita y los
     * meses que se pueden bloquear completos.
     *
     * @return array{minDate: string, maxDate: string, holidays: array<int, string>, months: array<int, array{value: string, label: string}>}
     */
    #[Renderless]
    public function blockFormOptions(): array
    {
        $this->authorizeBlocking();

        $firstOpen = Carbon::parse($this->firstOpenDate());
        $maxDate = $firstOpen->copy()->addYear();
        $months = [];
        for ($month = $firstOpen->copy()->startOfMonth(), $i = 0; $i < 3; $i++, $month->addMonth()) {
            $months[] = ['value' => $month->format('Y-m'), 'label' => Str::ucfirst($month->translatedFormat('F Y'))];
        }

        return [
            'minDate' => $firstOpen->toDateString(),
            'maxDate' => $maxDate->toDateString(),
            'holidays' => Holiday::nonWorkingDatesBetween($firstOpen->toDateString(), $maxDate->toDateString()),
            // Con sorteo los domingos, en "Días específicos" el domingo se marca como cualquier otro día
            'sundays' => DrawService::sundayMode() === DrawService::SUNDAYS_ON,
            'months' => $months,
        ];
    }

    /**
     * Bloquea las placas marcadas en la tabla ("Bloqueo múltiple") con un
     * mismo motivo y periodo: todo un mes, un rango de fechas, días
     * específicos o hasta desbloquearlas. Cada placa queda con su bloqueo
     * (los que ya tenía siguen igual). Devuelve true si se guardó.
     *
     * @param  array<int, int|string>  $vehicleIds
     * @param  array{kind?: string, month?: string, from?: string, to?: string, dates?: array<int, string>, reason?: string}  $form
     */
    public function blockVehicles(array $vehicleIds, array $form): bool
    {
        $this->authorizeBlocking();

        try {
            $period = $this->blockPeriod($form);
        } catch (ValidationException $e) {
            $this->dispatch('errorAlert', ['message' => collect($e->errors())->flatten()->first()]);

            return false;
        }

        $vehicles = Vehicle::active()->whereIn('id', array_map('intval', $vehicleIds))->orderBy('plate')->get(['id', 'plate']);
        if ($vehicles->isEmpty()) {
            $this->dispatch('errorAlert', ['message' => 'Marca al menos una placa para bloquear.']);

            return false;
        }

        $created = DB::transaction(fn () => $vehicles->map(fn (Vehicle $vehicle) => DrawBlock::create($period + [
            'vehicle_id' => $vehicle->id,
            'blocked_by' => auth()->id(),
        ])));

        $this->dispatch('successAlert', ['message' => 'Bloqueadas ('.$vehicles->count().'): '.$vehicles->pluck('plate')->implode(', ')
            .' · '.$created->first()->periodLabel()]);

        return true;
    }

    /**
     * Desbloquea días sueltos (clic en los candados de la grilla): ese día la
     * placa sí entra al sorteo aunque su bloqueo lo cubra. Solo días que
     * todavía no se sortearon; el motivo queda en su historial. El
     * controlador solo desbloquea días de bloqueos que puso él mismo hoy: si
     * alguno de los que cubren el día es anterior o de otro usuario, ese día
     * se queda bloqueado.
     *
     * @param  array<int, string>  $cells  "vehicleId|Y-m-d"
     */
    public function unblockDays(array $cells, string $reason): bool
    {
        $this->authorizeBlocking();

        $reason = $this->cleanReason($reason);
        if ($reason === null) {
            return false;
        }

        $firstOpen = $this->firstOpenDate();
        $drawable = $this->drawableDates(); // incluye el domingo tardío
        $pairs = collect($cells)
            ->map(fn ($cell) => explode('|', (string) $cell))
            ->filter(fn (array $p) => count($p) === 2 && ctype_digit($p[0]) && $this->validDate($p[1]) && ($p[1] >= $firstOpen || in_array($p[1], $drawable, true)))
            ->map(fn (array $p) => [(int) $p[0], $p[1]])
            ->unique(fn (array $p) => $p[0].'|'.$p[1])
            ->sortBy(fn (array $p) => $p[1])->values();

        $toUnblock = [];
        $denied = [];
        foreach ($pairs as [$vehicleId, $date]) {
            $blocks = DrawBlock::active()->where('vehicle_id', $vehicleId)->onDate($date)->get();
            if ($blocks->isEmpty()) {
                continue;
            }
            if ($blocks->contains(fn (DrawBlock $block) => ! $block->canBeLiftedBy(auth()->user()))) {
                $denied[] = [$vehicleId, $date];

                continue;
            }
            $toUnblock[] = [$vehicleId, $date, $blocks];
        }

        DB::transaction(function () use ($toUnblock, $reason) {
            foreach ($toUnblock as [, $date, $blocks]) {
                foreach ($blocks as $block) {
                    DrawBlockException::firstOrCreate(
                        ['draw_block_id' => $block->id, 'date' => $date],
                        ['reason' => $reason, 'created_by' => auth()->id()],
                    );
                }
            }
        });

        $plates = Vehicle::whereIn('id', array_merge(array_column($toUnblock, 0), array_column($denied, 0)))->pluck('plate', 'id');
        $label = fn (array $pairs) => implode(', ', array_map(fn (array $p) => $plates[$p[0]].' '.DrawBlock::dayLabel($p[1]), $pairs));
        $deniedNote = $denied ? self::LIFT_ONLY_TODAY.' Siguen bloqueados: '.$label($denied).'.' : '';

        if (! $toUnblock) {
            $this->dispatch('errorAlert', ['message' => $deniedNote ?: 'Marca días con candado que todavía no se hayan sorteado.']);

            return false;
        }

        foreach ($toUnblock as [$vehicleId, $date]) {
            $this->includeAgain([$vehicleId], $date);
        }
        $this->dispatch('successAlert', ['message' => 'Desbloqueados '.count($toUnblock).' día(s): '.$label($toUnblock)
            .($deniedNote ? '. '.$deniedNote : '')]);

        return true;
    }

    /** Abre el historial de sanciones (bloqueos y días desbloqueados) de una placa. */
    public function openHistory(int $vehicleId): void
    {
        $this->authorizeAccess();

        $this->historyVehicleId = Vehicle::whereKey($vehicleId)->value('id');
        $this->dispatch('open-modal', ['name' => 'historyModal']);
    }

    /**
     * Quita todos los bloqueos vigentes de las placas marcadas en la tabla,
     * con el motivo (queda en su historial). El controlador solo quita los
     * que puso él mismo hoy; los demás siguen. Devuelve true si se guardó.
     *
     * @param  array<int, int|string>  $vehicleIds
     */
    public function unblockVehicles(array $vehicleIds, string $reason): bool
    {
        $this->authorizeBlocking();

        $reason = $this->cleanReason($reason);
        if ($reason === null) {
            return false;
        }

        $blocks = DrawBlock::active()->with('vehicle:id,plate')->whereIn('vehicle_id', array_map('intval', $vehicleIds))->get();
        if ($blocks->isEmpty()) {
            $this->dispatch('errorAlert', ['message' => 'Las placas marcadas no tienen bloqueos vigentes.']);

            return false;
        }

        [$liftable, $denied] = $blocks->partition(fn (DrawBlock $block) => $block->canBeLiftedBy(auth()->user()));
        $deniedNote = $denied->isNotEmpty() ? self::LIFT_ONLY_TODAY.' Siguen bloqueadas: '.$denied->pluck('vehicle.plate')->unique()->implode(', ').'.' : '';
        if ($liftable->isEmpty()) {
            $this->dispatch('errorAlert', ['message' => $deniedNote]);

            return false;
        }

        DB::transaction(fn () => $liftable->each(fn (DrawBlock $block) => $this->lift($block, $reason)));
        $this->includeAgain($liftable->pluck('vehicle_id')->unique()->all());

        $this->dispatch('successAlert', ['message' => 'Desbloqueadas: '.$liftable->pluck('vehicle.plate')->unique()->implode(', ')
            .($deniedNote ? '. '.$deniedNote : '')]);

        return true;
    }

    /** Levanta un bloqueo de la lista de Bloqueos, con el motivo (el controlador, solo si se puso hoy). */
    public function unblockVehicle(int $blockId, string $reason): bool
    {
        $this->authorizeBlocking();

        $reason = $this->cleanReason($reason);
        if ($reason === null) {
            return false;
        }

        $block = DrawBlock::active()->with('vehicle:id,plate')->findOrFail($blockId);
        if (! $block->canBeLiftedBy(auth()->user())) {
            $this->dispatch('errorAlert', ['message' => self::LIFT_ONLY_TODAY]);

            return false;
        }
        $this->lift($block, $reason);
        $this->includeAgain([$block->vehicle_id]);
        $this->dispatch('successAlert', ['message' => 'Desbloqueada: '.$block->vehicle?->plate]);

        return true;
    }

    /* ---------- Amonestaciones y sanciones ---------- */

    /**
     * Amonesta las placas marcadas con un mismo motivo y la foto (si se subió).
     * La que junta las amonestaciones que piden las reglas queda suspendida
     * los días de sorteo que piden y deja de estar marcada esos días. Devuelve
     * true si se guardó.
     *
     * @param  array<int, int|string>  $vehicleIds
     */
    public function sanctionVehicles(array $vehicleIds, string $reason): bool
    {
        $prepared = $this->prepareSanction($vehicleIds, $reason, 'amonestar');
        if ($prepared === null) {
            return false;
        }

        ['sanctions' => $sanctions, 'suspensions' => $suspensions] = app(DrawService::class)
            ->sanction($prepared['vehicles'], $prepared['reason'], $this->storeSanctionPhoto(), auth()->user());

        $plates = Vehicle::whereIn('id', $sanctions->pluck('vehicle_id'))->orderBy('plate')->pluck('plate');
        $message = 'Amonestadas ('.$plates->count().'): '.$plates->implode(', ').'.';
        if ($suspensions->isNotEmpty()) {
            $message .= ' Juntaron '.SanctionRules::current()['strikes'].' amonestaciones y quedan suspendidas: '.$this->suspendedSummary($suspensions).'.';
        }
        $this->dispatch('successAlert', ['message' => $message]);

        return true;
    }

    /**
     * Sanciona directamente las placas marcadas: quedan suspendidas en el acto
     * $days días de sorteo (sin esperar amonestaciones), con el motivo y la
     * foto, y dejan de estar marcadas esos días. No cambia sus amonestaciones
     * acumuladas. Devuelve true si se guardó.
     *
     * @param  array<int, int|string>  $vehicleIds
     */
    public function sanctionVehiclesDirectly(array $vehicleIds, string $reason, mixed $days): bool
    {
        $this->authorizeBlocking();

        $validator = Validator::make(['days' => $days], ['days' => SanctionRules::validationRules()['days_distinct']], [], ['days' => 'días de sorteo']);
        if ($validator->fails()) {
            $this->dispatch('errorAlert', ['message' => $validator->errors()->first()]);

            return false;
        }

        $prepared = $this->prepareSanction($vehicleIds, $reason, 'sancionar');
        if ($prepared === null) {
            return false;
        }

        ['suspensions' => $suspensions] = app(DrawService::class)
            ->sanctionDirectly($prepared['vehicles'], $prepared['reason'], $this->storeSanctionPhoto(), (int) $days, auth()->user());

        $this->dispatch('successAlert', ['message' => 'Sancionadas ('.$suspensions->count().') y suspendidas: '.$this->suspendedSummary($suspensions).'.']);

        return true;
    }

    /**
     * Lo común a amonestar y sancionar: permiso, motivo, foto y placas
     * (activas). Null, con el aviso, si algo no sirve.
     *
     * @param  array<int, int|string>  $vehicleIds
     * @return array{vehicles: list<int>, reason: string}|null
     */
    private function prepareSanction(array $vehicleIds, string $reason, string $verb): ?array
    {
        $this->authorizeBlocking();

        $reason = $this->cleanReason($reason);
        if ($reason === null) {
            return null;
        }

        try {
            $this->validate(
                ['sanctionPhoto' => ['nullable', 'image', 'max:8192']],
                ['sanctionPhoto.image' => 'La foto tiene que ser una imagen.', 'sanctionPhoto.max' => 'La foto pesa demasiado (máximo 8 MB).'],
            );
        } catch (ValidationException $e) {
            $this->dispatch('errorAlert', ['message' => collect($e->errors())->flatten()->first()]);

            return null;
        }

        $vehicles = Vehicle::active()->whereIn('id', array_map('intval', $vehicleIds))->pluck('id')->all();
        if (! $vehicles) {
            $this->dispatch('errorAlert', ['message' => 'Marca al menos una placa para '.$verb.'.']);

            return null;
        }

        return ['vehicles' => $vehicles, 'reason' => $reason];
    }

    /** Guarda la foto subida (si hay) y la quita del formulario. */
    private function storeSanctionPhoto(): ?string
    {
        $photoPath = $this->sanctionPhoto?->storePublicly('draw-sanctions', 'public');
        $this->reset('sanctionPhoto');

        return $photoPath ?: null;
    }

    /**
     * Saca las suspensiones nuevas de los sorteos marcados y las resume por
     * días: "ABC123, DEF456 (Sáb 05/12); GHI789 (Lun 07/12)". Si una placa ya
     * tenía días bloqueados, su suspensión va en los siguientes libres.
     *
     * @param  \Illuminate\Support\Collection<int, DrawBlock>  $suspensions
     */
    private function suspendedSummary(Collection $suspensions): string
    {
        foreach ($suspensions as $block) {
            $this->excludeFrom($block->vehicle_id, $block->dates);
        }

        return $suspensions->groupBy(fn (DrawBlock $block) => $block->periodLabel())
            ->map(fn ($group, string $days) => $group->pluck('vehicle.plate')->implode(', ').' ('.$days.')')->implode('; ');
    }

    public function removeSanctionPhoto(): void
    {
        $this->reset('sanctionPhoto');
    }

    /**
     * Cambia las reglas de las amonestaciones: cuántas suspenden y cuántos
     * días de sorteo dura la suspensión con motivos distintos y con un motivo
     * repetido. Solo el director, el gerente y los administradores. Vale para
     * las próximas suspensiones. Devuelve true si se guardó.
     */
    public function saveSanctionRules(mixed $strikes, mixed $daysDistinct, mixed $daysRepeated): bool
    {
        abort_unless(SanctionRules::canEdit(auth()->user()), 403);

        $input = ['strikes' => $strikes, 'days_distinct' => $daysDistinct, 'days_repeated' => $daysRepeated];
        $validator = Validator::make($input, SanctionRules::validationRules(), [], [
            'strikes' => 'amonestaciones para suspender',
            'days_distinct' => 'días si los motivos son distintos',
            'days_repeated' => 'días si se repite el motivo',
        ]);
        if ($validator->fails()) {
            $this->dispatch('errorAlert', ['message' => $validator->errors()->first()]);

            return false;
        }

        SanctionRules::save((int) $strikes, (int) $daysDistinct, (int) $daysRepeated);
        $this->dispatch('successAlert', ['message' => 'Reglas guardadas: '.SanctionRules::ruleSentence(SanctionRules::current())
            .'. Vale para las próximas suspensiones; las que ya están se quedan como están.']);

        return true;
    }

    /* ---------- Feriados ---------- */

    public function openHolidays(): void
    {
        $this->authorizeAccess();

        $this->reset('holidayDate', 'holidayDescription', 'holidayWorking');
        $this->resetValidation();
        $this->dispatch('open-modal', ['name' => 'holidaysModal', 'focus' => 'holidayDate']);
    }

    /**
     * Un feriado no laborable no puede caer en un día que ya se sorteó (ese
     * sorteo quedaría fuera de la grilla); como laborable sí.
     */
    public function addHoliday(): void
    {
        $this->authorizeAccess();

        $this->validate(
            ['holidayDate' => 'required|date_format:Y-m-d|unique:holidays,date', 'holidayDescription' => 'required|string|max:100', 'holidayWorking' => 'boolean'],
            [],
            ['holidayDate' => 'fecha', 'holidayDescription' => 'descripción'],
        );

        if (! $this->holidayWorking && Draw::active()->whereDate('date', $this->holidayDate)->exists()) {
            $this->addError('holidayDate', 'Ese día ya tiene sorteo: márcalo como laborable, o el director debe anular el sorteo primero.');

            return;
        }

        Holiday::create([
            'date' => $this->holidayDate,
            'description' => trim($this->holidayDescription),
            'working' => $this->holidayWorking,
            'created_by' => auth()->id(),
        ]);

        $this->reset('holidayDate', 'holidayDescription', 'holidayWorking');
    }

    /**
     * Pasa un feriado de no laborable (no se sortea) a laborable (se sortea
     * normal y va pintado) o al revés. No deja pasarlo a no laborable si ese
     * día ya tiene sorteo.
     */
    public function toggleHolidayWorking(int $id): void
    {
        $this->authorizeAccess();

        $holiday = Holiday::findOrFail($id);

        if ($holiday->working && Draw::active()->whereDate('date', $holiday->date->toDateString())->exists()) {
            $this->dispatch('errorAlert', ['message' => 'El '.$holiday->date->format('d/m/Y').' ya tiene sorteo: no puede quedar como no laborable. El director debe anular ese sorteo primero.']);

            return;
        }

        $holiday->update(['working' => ! $holiday->working]);
    }

    public function deleteHoliday(int $id): void
    {
        $this->authorizeAccess();

        Holiday::findOrFail($id)->delete();
    }

    /**
     * Carga los feriados nacionales del año que se está viendo (sin duplicar).
     * Entran como no laborables, salvo los que caen en un día que ya tiene
     * sorteo: ese día se trabajó, así que entran como laborables.
     */
    public function loadNationalHolidays(): void
    {
        $this->authorizeAccess();

        $drawn = Draw::active()->whereYear('date', $this->year)->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())->all();

        $added = 0;
        $working = 0;
        foreach (Holiday::nationalFor($this->year) as $date => $description) {
            $holiday = Holiday::firstOrCreate(['date' => $date], [
                'description' => $description,
                'working' => in_array($date, $drawn, true),
                'created_by' => auth()->id(),
            ]);
            $added += $holiday->wasRecentlyCreated ? 1 : 0;
            $working += $holiday->wasRecentlyCreated && $holiday->working ? 1 : 0;
        }

        $message = $added > 0
            ? "Se agregaron {$added} feriado(s) nacionales de {$this->year}."
            : "Los feriados nacionales de {$this->year} ya estaban cargados.";
        if ($working > 0) {
            $message .= " {$working} quedaron como laborables porque ese día ya tiene sorteo.";
        }

        $this->dispatch('successAlert', ['message' => $message]);
    }

    /* ---------- Vista ---------- */

    public function render()
    {
        $monthStart = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->startOfDay();
        $from = $monthStart->toDateString();
        $to = $monthEnd->toDateString();

        $monthHolidays = Holiday::whereBetween('date', [$from, $to])->orderBy('date')->get();

        $days = DrawService::workingDaysOfMonth($this->year, $this->month);

        $activeVehicles = DrawService::gridVehicles()->with('driver:id,name')
            ->get(['id', 'sort_order', 'plate', 'condition', 'status', 'not_working_since', 'termination_date', 'driver_id']);
        $simulating = $this->simSeed !== null;
        $drawable = $simulating ? [] : $this->drawableDates();
        // Domingos: todos los del mes, sorteados o no (la simulación no los usa)
        if (! $simulating) {
            $days = $this->withSundays($days, $drawable, $from, $to);
        }
        // Quién entra a cada día sorteable (los bloqueados ese día de la semana no tienen casilla)
        $eligible = [];
        foreach ($drawable as $date) {
            $eligible[$date] = DrawService::activeVehicles($date)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }
        if (! $simulating) {
            $this->syncIncluded($drawable, $eligible);
        }

        [$results, $cells, $simulated] = $simulating
            ? $this->simulatedMonth(array_column($days, 'date'))
            : [...$this->recordedMonth($from, $to), []];

        // Bloqueos vigentes (para la lista y el detalle de cada placa) y días con candado del mes
        $blocks = DrawBlock::active()->with('blockedBy:id,name,username', 'vehicle.driver:id,name', 'exceptions.createdBy:id,name,username')->get()
            ->sortBy(fn (DrawBlock $b) => [$b->vehicle?->sort_order ?? PHP_INT_MAX, $b->vehicle?->plate, $b->starts_on])->values();
        $blocksByVehicle = $blocks->groupBy('vehicle_id');
        // Placas que alguna vez tuvieron un bloqueo (aunque ya se cumplió o se levantó): van en rojo
        $everBlocked = DrawBlock::distinct()->pluck('vehicle_id')->flip();
        $lockedDays = $this->blockedDaysOfMonth(array_column($days, 'date'), $from, $to);
        $frozenDays = $this->daysNotLiftable($blocks, array_column($days, 'date'));

        // Abajo de todo van solo las bloqueadas TODOS los días del mes (domingos incluidos);
        // con un solo día libre, ya sorteado o por sortear, se quedan arriba con candado
        // los días que no entran
        $firstOpen = $this->firstOpenDate();
        $monthDates = array_column($days, 'date');
        $isBottom = fn (Vehicle $v) => $monthDates && collect($monthDates)->every(fn (string $d) => isset($lockedDays[$v->id][$d]));
        $bottomVehicles = $activeVehicles->filter($isBottom)->values();
        $inPlaceVehicles = $activeVehicles->reject($isBottom)->values();

        // Vehículos con resultados este mes que hoy ya no entran (inactivos o NT en rojo), antes de las bloqueadas
        $formerIds = collect($cells)->flatMap(fn (array $day) => array_keys($day))->unique()->diff($activeVehicles->pluck('id'));
        $formerVehicles = Vehicle::whereIn('id', $formerIds)->with('driver:id,name')->orderBy('sort_order')->orderBy('plate')
            ->get(['id', 'sort_order', 'plate', 'condition', 'status', 'not_working_since', 'termination_date', 'driver_id']);

        $sundayDates = array_flip(array_column(array_filter($days, fn (array $day) => $day['sunday'] ?? false), 'date'));
        $rows = [];
        foreach ([[$inPlaceVehicles, 'active'], [$formerVehicles, 'former'], [$bottomVehicles, 'blocked']] as [$vehicles, $kind]) {
            foreach ($vehicles as $vehicle) {
                // El domingo es un sorteo aparte: no suma a B/M/A y sus números se comparan solo entre domingos
                $counts = array_fill_keys(DrawEntry::BANDS, 0);
                $numbers = ['week' => [], 'sunday' => []];
                foreach ($cells as $date => $day) {
                    $band = $day[$vehicle->id]->band ?? null;
                    if ($band === null) {
                        continue;
                    }
                    $series = isset($sundayDates[$date]) ? 'sunday' : 'week';
                    $numbers[$series][] = $day[$vehicle->id]->number;
                    if ($series === 'week') {
                        $counts[$band]++;
                    }
                }
                $rowBlocks = $kind === 'former' ? collect() : ($blocksByVehicle[$vehicle->id] ?? collect());
                $rows[] = [
                    'id' => $vehicle->id,
                    'cod' => $vehicle->sort_order,
                    'plate' => $vehicle->plate,
                    // Buscador de "Bloqueo múltiple": placa, COD y conductor, en minúsculas y sin tildes
                    'search' => Str::lower(Str::ascii($vehicle->plate.' '.$vehicle->sort_order.' '.$vehicle->driver?->name)),
                    'condition' => $vehicle->condition,
                    'nt' => Vehicle::notWorkingBadge($vehicle->not_working_since),
                    // Desde su fecha de baja (ese día incluido) ya no entra al sorteo
                    'retiredFrom' => $vehicle->termination_date?->toDateString(),
                    // Ya está de baja: la fila sigue por los números que tuvo este mes, marcada "BAJA"
                    'retired' => $vehicle->isRetired(),
                    'active' => $kind === 'active',
                    'blocked' => $kind === 'blocked',
                    // Bloqueos vigentes de la placa (para el candado junto a la placa)
                    'blocks' => $rowBlocks,
                    // ¿Tiene alguno que este usuario pueda quitar? (el controlador, solo los que puso él hoy)
                    'canLift' => $rowBlocks->contains(fn (DrawBlock $block) => $block->canBeLiftedBy(auth()->user())),
                    'everBlocked' => isset($everBlocked[$vehicle->id]),
                    'counts' => $counts,
                    // Números que esta placa recibió más de una vez en el mes, por serie (no debería pasar)
                    'repeatedNumbers' => array_map(fn (array $series) => array_keys(array_filter(array_count_values($series), fn (int $times) => $times > 1)), $numbers),
                ];
            }
        }

        // La lista de bloqueos en el mismo orden que la tabla (su Nº es correlativo)
        $rowPositions = array_flip(array_column($rows, 'id'));
        $blocks = $blocks->sortBy(fn (DrawBlock $b) => [$rowPositions[$b->vehicle_id] ?? PHP_INT_MAX, $b->starts_on])->values();

        $rules = SanctionRules::current();

        return view('livewire.draws.index', [
            'days' => $days,
            'rows' => $rows,
            'cells' => $cells,
            'results' => $results,
            'simulating' => $simulating,
            'simSummary' => $simulating ? DrawService::summarize($simulated) : null,
            'simExportUrl' => $simulating ? route('exports.draws-simulation', [
                'year' => $this->year, 'month' => $this->month, 'seed' => $this->simSeed, 'min' => $this->simMin, 'max' => $this->simMax,
            ]) : null,
            'drawable' => $drawable,
            'eligible' => $eligible,
            'today' => Carbon::today()->toDateString(),
            'firstOpen' => $firstOpen,
            'bottomCount' => $bottomVehicles->count(),
            'drawableLabels' => array_combine($drawable, array_map(fn ($d) => $this->dayLabel($d), $drawable)),
            // Días sorteables con las casillas cerradas (fecha => true): entran todas y no se desmarca
            'checksLockedOn' => array_fill_keys(array_filter($drawable, fn (string $d) => DrawService::checksLocked($d)), true),
            'monthHolidays' => $monthHolidays,
            // Feriados laborables del mes (fecha => descripción): su columna va pintada
            'workingHolidays' => Holiday::workingByDate($monthHolidays),
            'yearHolidays' => Holiday::whereYear('date', $this->year)->orderBy('date')->get(),
            'blocks' => $blocks,
            'lockedDays' => $lockedDays,
            'frozenDays' => $frozenDays,
            'canUnblockAll' => $this->canUnblockAll(),
            // Lista del domingo que se está preparando: las placas que pueden entrar ese día
            'sundayVehicles' => ! $simulating && $this->sundayDate && in_array($this->sundayDate, $drawable, true)
                ? DrawService::activeVehicles($this->sundayDate)->with('driver:id,name')->get(['id', 'sort_order', 'plate', 'condition', 'driver_id'])
                : collect(),
            'sundayTest' => DrawService::sundayMode() === DrawService::SUNDAYS_TEST,
            ...$this->historyData(),
            ...$this->sanctionData($rules),
            ...$this->lightData($rules),
            'canBlock' => $this->canBlock(),
            'annulledDraws' => $simulating ? collect() : Draw::whereNotNull('annulled_at')->whereBetween('date', [$from, $to])
                ->with('drawnBy:id,name', 'annulledBy:id,name')->orderBy('annulled_at')->get(),
            'lastActiveDrawId' => $simulating ? null : Draw::active()->orderByDesc('date')->value('id'),
            'annulTarget' => $this->annulDrawId ? Draw::find($this->annulDrawId, ['id', 'date', 'participants']) : null,
            'isDirector' => auth()->user()->hasRole('director'),
            'monthName' => self::MONTHS[$this->month],
            'years' => range(Carbon::today()->year - 2, Carbon::today()->year + 1),
            'bandLabels' => DrawEntry::BAND_LABELS,
        ]);
    }

    /**
     * Sorteos vigentes del mes: cabecera por día y resultado por vehículo.
     *
     * @return array{0: array<string, array{participants: int, deviations: int, title: string, drawId: int|null, drawnAt: string|null, drawnBy: string|null, simulated: bool, url: string}>, 1: array<string, array<int, object>>}
     */
    private function recordedMonth(string $from, string $to): array
    {
        $draws = Draw::active()->whereBetween('date', [$from, $to])->with('drawnBy:id,name')->get();

        $results = [];
        $dateById = [];
        foreach ($draws as $draw) {
            $date = $draw->date->toDateString();
            $dateById[$draw->id] = $date;
            $results[$date] = [
                'participants' => $draw->participants,
                'deviations' => $draw->deviations,
                'title' => 'Sorteado por '.($draw->drawnBy?->name ?? '—').' el '.$draw->created_at->format('d/m H:i')
                    ." · {$draw->participants} participantes · {$draw->deviations} desvío(s)"
                    .($draw->repeated_numbers > 0 ? " · {$draw->repeated_numbers} número(s) repetido(s) en el mes" : ''),
                'drawId' => $draw->id,
                'drawnAt' => $draw->created_at->format('d/m/Y H:i'),
                'drawnBy' => $draw->drawnBy?->name,
                'simulated' => false,
                'url' => route('draws.pdf', $draw),
            ];
        }

        $cells = [];
        $entries = DrawEntry::whereIn('draw_id', array_keys($dateById))->get(['draw_id', 'vehicle_id', 'plate', 'driver_name', 'number', 'band', 'previous_band', 'deviated']);
        foreach ($entries as $entry) {
            $cells[$dateById[$entry->draw_id]][$entry->vehicle_id] = $entry;
        }

        return [$results, $cells];
    }

    /**
     * Simulación del mes con la semilla actual, partiendo de las franjas reales
     * anteriores al mes. Cada día entran los habilitados a esa fecha.
     *
     * @param  array<int, string>  $dates
     * @return array{0: array<string, array{participants: int, deviations: int, title: string, drawId: int|null, drawnAt: string|null, drawnBy: string|null, simulated: bool, url: string}>, 1: array<string, array<int, object>>, 2: array<string, array<int, array>>}
     */
    private function simulatedMonth(array $dates): array
    {
        if (count($dates) === 0) {
            return [[], [], []];
        }

        $service = new DrawService(new Randomizer(new Mt19937($this->simSeed)));
        $simulated = $service->simulateMonth($dates, $this->simMin, $this->simMax);

        $results = [];
        $cells = [];
        foreach ($simulated as $date => $day) {
            $participants = count(array_filter($day, fn (array $e) => $e['number'] !== null));
            $deviations = count(array_filter($day, fn (array $e) => $e['deviated']));
            $results[$date] = [
                'participants' => $participants,
                'deviations' => $deviations,
                'title' => "Simulación · {$participants} participantes · {$deviations} desvío(s)",
                'drawId' => null,
                'drawnAt' => null,
                'drawnBy' => null,
                'simulated' => true,
                'url' => route('draws.simulation', ['date' => $date, 'seed' => $this->simSeed, 'min' => $this->simMin, 'max' => $this->simMax]),
            ];
            $cells[$date] = array_map(fn (array $e) => (object) $e, $day);
        }

        return [$results, $cells, $simulated];
    }

    /**
     * @return array<int, string>
     */
    protected function drawableDates(): array
    {
        $today = Carbon::today();
        $lastDate = Draw::active()->max('date');
        // Para el domingo tardío: el domingo sin sortear aunque ya esté sorteado el lunes
        $drawn = Draw::active()->where('date', '>=', $today->toDateString())->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->all();

        $holidays = DrawService::holidaysAround($today);
        $dates = DrawService::drawableDates($lastDate ? Carbon::parse($lastDate)->toDateString() : null, $today, $holidays, $drawn);

        return DrawService::withSundayMode($dates, DrawService::sundayMode(), $today, $holidays, $drawn);
    }

    /** ¿$date es un domingo con el sorteo en prueba (se ve, pero no se sortea)? */
    protected function isSundayTest(?string $date): bool
    {
        return $date !== null && Carbon::parse($date)->isSunday() && DrawService::sundayMode() === DrawService::SUNDAYS_TEST;
    }

    /**
     * Días hábiles del mes en que cada placa estuvo o está bloqueada, para el
     * candado de la grilla: cuentan desde que se registró el bloqueo hasta que
     * se levantó (también los ya cumplidos), menos los días desbloqueados. Si
     * se levantó con un día ya sorteado, ese día conserva su candado
     * (DrawBlock::locksDay): la placa no entró a ese sorteo.
     *
     * @param  array<int, string>  $dates  días hábiles del mes
     * @return array<int, array<string, DrawBlock>> vehicle_id => [Y-m-d => bloqueo]
     */
    private function blockedDaysOfMonth(array $dates, string $from, string $to): array
    {
        $blocks = DrawBlock::overlapping($from, $to)->with('blockedBy:id,name,username', 'exceptions')->orderBy('id')->get();

        // Hora de cada sorteo del mes: el bloqueo levantado después no le quita el candado a ese día
        $drawnAt = Draw::active()->whereBetween('date', [$from, $to])->get(['date', 'created_at'])
            ->mapWithKeys(fn (Draw $draw) => [$draw->date->toDateString() => $draw->created_at])->all();

        $locked = [];
        foreach ($blocks as $block) {
            foreach ($dates as $date) {
                if ($block->locksDay($date, $drawnAt[$date] ?? null)) {
                    $locked[$block->vehicle_id][$date] = $block;
                }
            }
        }

        return $locked;
    }

    /**
     * Días con candado que este usuario no puede desbloquear: los que cubre
     * algún bloqueo vigente que no puede quitar (al controlador, los puestos
     * antes de hoy).
     *
     * @param  Collection<int, DrawBlock>  $blocks  vigentes, con sus días desbloqueados cargados
     * @param  array<int, string>  $dates
     * @return array<int, array<string, true>> vehicle_id => [Y-m-d => true]
     */
    private function daysNotLiftable(Collection $blocks, array $dates): array
    {
        $frozen = [];
        foreach ($blocks as $block) {
            if ($block->canBeLiftedBy(auth()->user())) {
                continue;
            }
            foreach ($dates as $date) {
                if ($block->appliesOn($date)) {
                    $frozen[$block->vehicle_id][$date] = true;
                }
            }
        }

        return $frozen;
    }

    /**
     * Historial de sanciones de la placa abierta: todos sus bloqueos con sus
     * días desbloqueados, del más nuevo al más viejo.
     *
     * @return array{historyVehicle: Vehicle|null, history: \Illuminate\Support\Collection<int, DrawBlock>}
     */
    protected function historyData(): array
    {
        $vehicle = $this->historyVehicleId
            ? Vehicle::with('driver:id,name')->find($this->historyVehicleId, ['id', 'plate', 'sort_order', 'driver_id'])
            : null;
        $history = $vehicle ? DrawBlock::historyFor($vehicle->id) : collect();

        return ['historyVehicle' => $vehicle, 'history' => $history];
    }

    /**
     * Datos del formulario "Amonestar o sancionar": las placas, los días que
     * tocaría una suspensión si se generara ahora (por amonestaciones con
     * motivos distintos y con un motivo repetido, y los próximos días de
     * sorteo para la sanción directa) y los motivos que puede elegir quien
     * amonesta, según sus sucursales (SanctionReasons).
     *
     * @param  array{strikes: int, days_distinct: int, days_repeated: int}  $rules
     * @return array{sanctionable: \Illuminate\Support\Collection<int, Vehicle>, suspensionPreview: string, suspensionDayLabels: list<string>, sanctionReasons: list<array{stop: string, reasons: list<string>}>}
     */
    protected function sanctionData(array $rules): array
    {
        if (! $this->canBlock()) {
            return ['sanctionable' => collect(), 'suspensionPreview' => '', 'suspensionDayLabels' => [], 'sanctionReasons' => []];
        }

        $today = Carbon::today();
        $lastDate = Draw::active()->max('date');
        $holidays = Holiday::nonWorkingDatesBetween($today->toDateString(), $today->copy()->addDays(60)->toDateString());
        // Sin bloqueos previos, una suspensión de N días toma los N primeros de esta lista
        $dates = DrawService::suspensionDates($today, $lastDate ? Carbon::parse($lastDate)->toDateString() : null, $holidays, SanctionRules::MAX_DAYS);
        $preview = fn (int $days) => Str::replaceLast(', ', ' y ', implode(', ', array_map(fn (string $date) => DrawBlock::dayLabel($date), array_slice($dates, 0, $days))));

        return [
            'sanctionable' => DrawService::gridVehicles()->with('driver:id,name')->get(['id', 'sort_order', 'plate', 'driver_id']),
            'suspensionPreview' => $rules['days_distinct'] === $rules['days_repeated']
                ? $preview($rules['days_distinct'])
                : 'motivos distintos: '.$preview($rules['days_distinct']).' · mismo motivo: '.$preview($rules['days_repeated']),
            'suspensionDayLabels' => array_map(fn (string $date) => DrawBlock::dayLabel($date), $dates),
            'sanctionReasons' => SanctionReasons::forUser(auth()->user()),
        ];
    }

    /**
     * Reglas de sanción y semáforo de las placas (SanctionRules). Lo ven todos
     * los que entran a Sorteos, puedan sancionar o no.
     *
     * @param  array{strikes: int, days_distinct: int, days_repeated: int}  $rules
     * @return array{sanctionRules: array{strikes: int, days_distinct: int, days_repeated: int}, lights: array<int, array{light: string, pending: int, suspended: bool, reasons: list<string>}>, canEditRules: bool}
     */
    protected function lightData(array $rules): array
    {
        return [
            'sanctionRules' => $rules,
            'lights' => SanctionRules::lights($rules['strikes']),
            'canEditRules' => SanctionRules::canEdit(auth()->user()),
        ];
    }

    /** El motivo sin espacios de más, o null (con aviso) si no tiene de 3 a 255 caracteres. */
    private function cleanReason(string $reason): ?string
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            $this->dispatch('errorAlert', ['message' => 'Escribe un motivo de 3 a 255 caracteres.']);

            return null;
        }

        return $reason;
    }

    /** Levanta un bloqueo completo: queda en el historial con quién, cuándo y por qué. */
    private function lift(DrawBlock $block, string $reason): void
    {
        $block->update(['unblocked_at' => now(), 'unblocked_by' => auth()->id(), 'unblock_reason' => $reason]);
    }

    /** Primer día que todavía se puede sortear (desde ahí se bloquea o desbloquea). */
    protected function firstOpenDate(): string
    {
        $today = Carbon::today();
        $lastDate = Draw::active()->max('date');

        return DrawService::firstOpenDate($lastDate ? Carbon::parse($lastDate)->toDateString() : null, $today, DrawService::holidaysAround($today));
    }

    /**
     * Valida el formulario de "Bloquear" y arma el periodo del bloqueo.
     *
     * @param  array<string, mixed>  $form
     * @return array{kind: string, reason: string, starts_on: string, ends_on: string|null, dates: array<int, string>|null}
     *
     * @throws ValidationException
     */
    private function blockPeriod(array $form): array
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['block' => $message]);

        $reason = trim((string) ($form['reason'] ?? ''));
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            $fail('Escribe un motivo de 3 a 255 caracteres.');
        }

        $firstOpen = $this->firstOpenDate();
        $tooEarly = 'Solo se puede bloquear desde el '.DrawBlock::dayLabel($firstOpen).': lo anterior ya se sorteó.';
        $base = ['kind' => (string) ($form['kind'] ?? ''), 'reason' => $reason, 'dates' => null];

        switch ($base['kind']) {
            case DrawBlock::KIND_MONTH:
                $month = (string) ($form['month'] ?? '');
                if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
                    $fail('Elige el mes que quieres bloquear.');
                }
                $start = Carbon::createFromFormat('!Y-m', $month);
                if ($start->copy()->endOfMonth()->toDateString() < $firstOpen) {
                    $fail('Ese mes ya terminó de sortearse.');
                }

                return $base + ['starts_on' => $start->toDateString(), 'ends_on' => $start->copy()->endOfMonth()->toDateString()];

            case DrawBlock::KIND_RANGE:
                $from = $this->validDate($form['from'] ?? null);
                $to = $this->validDate($form['to'] ?? null);
                if (! $from || ! $to) {
                    $fail('Elige desde qué día y hasta qué día.');
                }
                if ($from > $to) {
                    [$from, $to] = [$to, $from];
                }
                if ($from < $firstOpen) {
                    $fail($tooEarly);
                }
                if (Carbon::parse($from)->addYear()->toDateString() < $to) {
                    $fail('El rango no puede pasar de un año.');
                }

                return $base + ['starts_on' => $from, 'ends_on' => $to];

            case DrawBlock::KIND_DATES:
                $dates = collect((array) ($form['dates'] ?? []))->map(fn ($d) => $this->validDate($d))->filter()->unique()->sort()->values()->all();
                if (! $dates) {
                    $fail('Elige al menos un día en el calendario.');
                }
                if (count($dates) > 60) {
                    $fail('Son demasiados días sueltos: usa un rango de fechas.');
                }
                if ($dates[0] < $firstOpen) {
                    $fail($tooEarly);
                }

                return ['dates' => $dates] + $base + ['starts_on' => $dates[0], 'ends_on' => end($dates)];

            case DrawBlock::KIND_INDEFINITE:
                return $base + ['starts_on' => $firstOpen, 'ends_on' => null];
        }

        $fail('Elige cómo quieres bloquear.');
    }

    /** "2026-11-07" si es una fecha válida; null si no. */
    private function validDate(mixed $value): ?string
    {
        $value = (string) $value;
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::createFromFormat('!Y-m-d', $value) : false;

        return $date && $date->toDateString() === $value ? $value : null;
    }

    /**
     * Vuelve a marcar (participan) a las placas desbloqueadas en los días
     * sorteables, o solo en $date: al desbloquear entran como todos.
     *
     * @param  array<int, int>  $vehicleIds
     */
    private function includeAgain(array $vehicleIds, ?string $date = null): void
    {
        foreach ($this->drawableDates() as $drawable) {
            if ($date !== null && $drawable !== $date) {
                continue;
            }
            $current = $this->included[$drawable] ?? null;
            if ($current === null) {
                continue; // aún no se pintó ese día: al pintarse entran todos los habilitados
            }
            $this->included[$drawable] = array_values(array_unique(array_merge($current, array_map('strval', $vehicleIds))));
        }
    }

    /**
     * Desmarca a una placa en los días sorteables de $dates (al suspenderla ya no entra).
     *
     * @param  array<int, string>  $dates
     */
    private function excludeFrom(int $vehicleId, array $dates): void
    {
        foreach (array_intersect(array_keys($this->included), $dates) as $date) {
            $this->included[$date] = array_values(array_diff($this->included[$date], [(string) $vehicleId, $vehicleId]));
        }
    }

    /**
     * Deja solo los días sorteables y marca en los nuevos a todos los que
     * entran ese día; lo que el usuario ya desmarcó se respeta. Los domingos
     * empiezan sin nadie: se elige quiénes participan en su lista. Con las
     * casillas cerradas (DrawService::checksLocked) el día vuelve a tener a
     * todos marcados en cada pintada: lo desmarcado no cuenta.
     *
     * @param  array<int, string>  $drawable
     * @param  array<string, array<int, int>>  $eligible  fecha => vehicle_ids que entran
     */
    protected function syncIncluded(array $drawable, array $eligible): void
    {
        $this->included = array_intersect_key($this->included, array_flip($drawable));
        foreach ($drawable as $date) {
            $everyone = array_map('strval', $eligible[$date] ?? []);
            if (DrawService::checksLocked($date)) {
                $this->included[$date] = $everyone;

                continue;
            }
            $this->included[$date] ??= Carbon::parse($date)->isSunday() ? [] : $everyone;
        }
    }

    /**
     * Columnas de la grilla: los días hábiles del mes más todos sus domingos, aunque
     * no se hayan sorteado (DrawService::calendarDays).
     *
     * @param  array<int, array{date: string, n: int, weekday: string}>  $days
     * @param  array<int, string>  $drawable
     * @return array<int, array{date: string, n: int, weekday: string, sunday?: bool}>
     */
    private function withSundays(array $days, array $drawable, string $from, string $to): array
    {
        $keep = collect(Draw::active()->whereBetween('date', [$from, $to])->pluck('date'))
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->merge($drawable)
            ->all();

        return DrawService::calendarDays($days, $from, $to, Holiday::nonWorkingDatesBetween($from, $to), $keep);
    }

    /** "Sáb 31/10" */
    protected function dayLabel(string $date): string
    {
        $day = Carbon::parse($date);

        return DrawService::weekdayLabel($day).' '.$day->format('d/m');
    }

    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->can('draws'), 403);
    }

    /** Bloquear, sancionar y desbloquear placas: director, gerente, administrador y controlador (los controladores manejan Sorteos desde el celular; desbloquean solo lo que pusieron ellos mismos hoy, ver canBeLiftedBy). */
    protected function canBlock(): bool
    {
        return (bool) auth()->user()?->hasAnyRole('director', 'gerente', 'administrador', 'controlador');
    }

    /** Quitar cualquier bloqueo: director, gerente y administrador (el controlador, solo los que puso él hoy). */
    protected function canUnblockAll(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(DrawBlock::LIFT_ANY_ROLES);
    }

    private function authorizeBlocking(): void
    {
        abort_unless($this->canBlock(), 403);
    }

    private function authorizeDirector(): void
    {
        abort_unless(auth()->user()?->hasRole('director'), 403);
    }
}
