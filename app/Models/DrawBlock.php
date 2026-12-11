<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bloqueo (sanción) de una placa en Sorteos: los días que cubre no entra al
 * sorteo ni a la simulación. Según `kind` cubre:
 *  - indefinite: desde starts_on hasta que lo desbloqueen (ends_on NULL)
 *  - month:      todo un mes (del día 1 al último)
 *  - range:      de starts_on a ends_on
 *  - dates:      solo los días de `dates` (starts_on/ends_on = el primero y el último)
 *  - suspension: como dates, pero lo pone el sistema solo al juntarse las
 *                amonestaciones (DrawSanction) que piden las reglas
 *                (SanctionRules): 1 día de sorteo con motivos distintos, 2 si
 *                se repite uno (si no se cambian), sin domingos; o al sancionar
 *                directamente, los días que se elijan (el motivo lo dice)
 *
 * Dentro del periodo se pueden desbloquear días sueltos (exceptions), cada uno
 * con su motivo. Levantarlo completo guarda unblocked_at/unblocked_by y el
 * motivo (unblock_reason); nunca se borra, así cada placa tiene su historial
 * de sanciones (historyFor).
 */
class DrawBlock extends Model
{
    use Auditable;

    public const KIND_INDEFINITE = 'indefinite';

    public const KIND_MONTH = 'month';

    public const KIND_RANGE = 'range';

    public const KIND_DATES = 'dates';

    /** Suspensión automática por sanciones acumuladas (no se elige en el formulario). */
    public const KIND_SUSPENSION = 'suspension';

    /** Tipos que se eligen en el formulario de "Bloquear", en ese orden. */
    public const KIND_LABELS = [
        self::KIND_MONTH => 'Todo el mes',
        self::KIND_RANGE => 'Rango de fechas',
        self::KIND_DATES => 'Días específicos',
        self::KIND_INDEFINITE => 'Hasta desbloquearla',
    ];

    /** Nombre de cada tipo en listas, historial y leyenda (incluye la suspensión por sanciones). */
    public const KIND_NAMES = self::KIND_LABELS + [
        self::KIND_SUSPENSION => 'Suspensión',
    ];

    /** Color del motivo según el tipo, en la lista de Placas bloqueadas (sin rojo, que ya marca otras cosas). */
    public const KIND_COLORS = [
        self::KIND_MONTH => '#1d4ed8',
        self::KIND_RANGE => '#0e7490', // no verde: el verde es de los días desbloqueados
        self::KIND_DATES => '#7e22ce',
        self::KIND_INDEFINITE => '#b45309',
        self::KIND_SUSPENSION => '#be185d',
    ];

    /** Quitan cualquier bloqueo (completo o días sueltos); el controlador solo los que puso él mismo hoy (canBeLiftedBy). */
    public const LIFT_ANY_ROLES = ['director', 'gerente', 'administrador'];

    public const STATUS_ACTIVE = 'vigente';

    public const STATUS_EXPIRED = 'cumplida';

    public const STATUS_LIFTED = 'levantada';

    private const WEEKDAYS_SHORT = [0 => 'Dom', 1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb'];

    protected $auditModule = 'Sorteos - Bloqueos';

    protected $fillable = ['vehicle_id', 'reason', 'kind', 'starts_on', 'ends_on', 'dates', 'blocked_by', 'unblocked_at', 'unblocked_by', 'unblock_reason'];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'dates' => 'array',
        'unblocked_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function unblockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unblocked_by');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(DrawBlockException::class)->orderBy('date');
    }

    /** Vigentes hoy: sin desbloquear y con su periodo sin terminar. */
    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('unblocked_at')
            ->where(fn (Builder $w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', Carbon::today()->toDateString()));
    }

    /** Los que cubren $date (sin contar los días desbloqueados). Ver coversDate para el domingo. */
    public function scopeOnDate(Builder $q, string $date): Builder
    {
        $day = Carbon::parse($date);

        return $q->where('starts_on', '<=', $date)
            ->where(fn (Builder $w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', $date))
            ->where(fn (Builder $w) => $w->whereNull('dates')
                ->orWhereJsonContains('dates', $date)
                ->when($day->isSunday(), fn (Builder $sunday) => $sunday->orWhere(fn (Builder $s) => $s
                    ->where('kind', self::KIND_SUSPENSION)
                    ->whereJsonContains('dates', $day->copy()->subDay()->toDateString())
                    ->whereJsonContains('dates', $day->copy()->addDay()->toDateString()))))
            ->whereDoesntHave('exceptions', fn (Builder $e) => $e->where('date', $date));
    }

    /** Los que tocan algún día entre $from y $to. */
    public function scopeOverlapping(Builder $q, string $from, string $to): Builder
    {
        return $q->where('starts_on', '<=', $to)
            ->where(fn (Builder $w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', $from));
    }

    /** "Rango de fechas", "Suspensión por sanciones"… */
    public function kindName(): string
    {
        return self::KIND_NAMES[$this->kind] ?? (string) $this->kind;
    }

    public function kindColor(): string
    {
        return self::KIND_COLORS[$this->kind] ?? 'inherit';
    }

    public function isIndefinite(): bool
    {
        return $this->kind === self::KIND_INDEFINITE;
    }

    /**
     * ¿$date cae en el periodo? (sin mirar días desbloqueados ni si está vigente)
     *
     * "Días específicos" bloquea exactamente los días marcados: el domingo
     * solo si se marcó (una placa que solo entra los domingos se bloquea de
     * lunes a sábado y sus domingos quedan libres). La suspensión por sanciones
     * se arma sola con días de sorteo y no incluye domingos: cubre el domingo
     * si suspende el sábado anterior Y el lunes siguiente (p. ej. sáb-lun-mar),
     * para que la placa no trabaje el domingo del medio. Los de periodo
     * continuo (rango, mes, hasta desbloquear) cubren todos sus domingos.
     */
    public function coversDate(string $date): bool
    {
        if ($this->starts_on && $date < $this->starts_on->toDateString()) {
            return false;
        }
        if ($this->ends_on && $date > $this->ends_on->toDateString()) {
            return false;
        }
        if ($this->dates === null) {
            return true;
        }

        if (in_array($date, $this->dates, true)) {
            return true;
        }

        $day = Carbon::parse($date);

        return $this->kind === self::KIND_SUSPENSION && $day->isSunday()
            && in_array($day->copy()->subDay()->toDateString(), $this->dates, true)
            && in_array($day->copy()->addDay()->toDateString(), $this->dates, true);
    }

    /**
     * Días desbloqueados dentro del periodo.
     *
     * @return array<int, string>
     */
    public function exceptionDates(): array
    {
        return $this->exceptions->map(fn (DrawBlockException $e) => $e->date->toDateString())->all();
    }

    /** ¿Bloquea $date? Cubre el día y ese día no se desbloqueó. */
    public function appliesOn(string $date): bool
    {
        return $this->coversDate($date) && ! in_array($date, $this->exceptionDates(), true);
    }

    /**
     * ¿La grilla le pone candado a $date? Cuenta desde el día en que se
     * registró el bloqueo hasta el día en que se levantó (también si ya se
     * cumplió), menos los días desbloqueados. Si se levantó cuando $date ya
     * estaba sorteado ($drawnAt, la hora de ese sorteo), el candado se queda:
     * ese sorteo se hizo sin la placa y lo ya sorteado no cambia.
     */
    public function locksDay(string $date, ?CarbonInterface $drawnAt = null): bool
    {
        if (! $this->appliesOn($date) || ($this->created_at && $date < $this->created_at->toDateString())) {
            return false;
        }
        if ($this->unblocked_at === null || $date <= $this->unblocked_at->toDateString()) {
            return true;
        }

        return $drawnAt !== null && $drawnAt->lessThanOrEqualTo($this->unblocked_at);
    }

    /** ¿Se levantó cuando $date ya estaba sorteado? (ese día conserva el candado, ver locksDay) */
    public function liftedAfterDrawOf(string $date): bool
    {
        return $this->unblocked_at !== null && $date > $this->unblocked_at->toDateString();
    }

    /** "Todo noviembre 2026", "Del 09/11 al 14/11/2026", "Mié 04/11, Jue 05/11", "Desde el 31/10/2026, hasta desbloquearla". */
    public function periodLabel(): string
    {
        return match ($this->kind) {
            self::KIND_MONTH => 'Todo '.$this->starts_on->translatedFormat('F Y'),
            self::KIND_RANGE => 'Del '.$this->starts_on->format('d/m').' al '.$this->ends_on->format('d/m/Y'),
            self::KIND_DATES, self::KIND_SUSPENSION => implode(', ', array_map(fn (string $date) => self::dayLabel($date), $this->dates ?? [])),
            default => 'Desde el '.($this->starts_on?->format('d/m/Y') ?? '—').', hasta desbloquearla',
        };
    }

    /**
     * ¿$user puede quitar este bloqueo, completo o por días sueltos? El
     * director, el gerente y el administrador, cualquiera; el controlador solo
     * los que registró él mismo hoy (para corregir un error suyo del mismo
     * día): los de otro controlador los ve, pero no los quita.
     */
    public function canBeLiftedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->hasAnyRole(self::LIFT_ANY_ROLES)) {
            return true;
        }

        return $user->hasRole('controlador')
            && $this->blocked_by !== null
            && (int) $this->blocked_by === (int) $user->getKey()
            && (bool) $this->created_at?->isToday();
    }

    /** Vigente, cumplida (ya terminó su periodo) o levantada (la desbloquearon). */
    public function status(): string
    {
        if ($this->unblocked_at) {
            return self::STATUS_LIFTED;
        }
        if ($this->ends_on && $this->ends_on->lt(Carbon::today())) {
            return self::STATUS_EXPIRED;
        }

        return self::STATUS_ACTIVE;
    }

    /** Usuario que se muestra en bloqueos e historial: su username ("Licet"), no nombre y apellidos. */
    public static function userLabel(?User $user): string
    {
        return $user?->username ?: ($user?->name ?? '—');
    }

    /**
     * Contenido del tooltip de la grilla (HTML, con los textos escapados): el
     * motivo y quién lo bloqueó. Sin los días del periodo, que confunden en una
     * celda de un solo día (están en el historial). Necesita blockedBy cargado.
     */
    public function tooltipHtml(): string
    {
        return '<div class="dr-tip-block"><b class="dr-tip-reason">'.e($this->reason).'</b>'
            .'<small>Bloqueado por '.e(self::userLabel($this->blockedBy)).($this->created_at ? ' el '.$this->created_at->format('d/m/Y H:i') : '').'</small></div>';
    }

    /** "Sáb 07/11" */
    public static function dayLabel(string $date): string
    {
        $day = Carbon::parse($date);

        return self::WEEKDAYS_SHORT[$day->dayOfWeek].' '.$day->format('d/m');
    }

    /**
     * Historial de sanciones de una placa: todos sus bloqueos con quién los
     * puso y levantó y sus días desbloqueados, del más nuevo al más viejo.
     *
     * @return Collection<int, DrawBlock>
     */
    public static function historyFor(int $vehicleId): Collection
    {
        return static::where('vehicle_id', $vehicleId)
            ->with('blockedBy:id,name,username', 'unblockedBy:id,name,username', 'exceptions.createdBy:id,name,username')
            ->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    /**
     * IDs de los vehículos que no entran al sorteo de $date.
     *
     * @return array<int, int>
     */
    public static function blockedVehicleIdsOn(string $date): array
    {
        return static::active()->onDate($date)->pluck('vehicle_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
