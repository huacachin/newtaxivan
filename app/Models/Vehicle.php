<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use Auditable;

    protected $auditModule = 'Vehículos';

    /** Días "No trabaja" tras los que el badge NT pasa a rojo: se sugiere la baja y ya no entra a Sorteos. */
    public const NOT_WORKING_DROP_DAYS = 60;

    /**
     * Columnas opcionales de número o fecha: vacías se guardan como NULL. La
     * base no acepta '' en ellas (ver App\Traits\ConvertsBlankToNull).
     */
    public const BLANK_AS_NULL = [
        'owner_id', 'driver_id', 'year', 'seats', 'passengers',
        'entry_date', 'termination_date', 'soat_date', 'certificate_date', 'technical_review',
    ];

    protected $fillable = [
        'sort_order',
        'plate',
        'headquarters',
        'entry_date',
        'termination_date',
        'class',
        'brand',
        'year',
        'model',
        'bodywork',
        'color',
        'type',
        'affiliated_company',
        'condition',
        'not_working_since',
        'owner_id',
        'driver_id',
        'fuel',
        'soat_date',
        'certificate_date',
        'technical_review',
        'detail',
        'validity_status',
        'status',
        'seats',
        'passengers',
    ];

    protected $casts = [
        'order' => 'integer',
        'year' => 'integer',
        'entry_date' => 'date',
        'termination_date' => 'date',
        'soat_date' => 'date',
        'certificate_date' => 'date',
        'technical_review' => 'date',
        'not_working_since' => 'date',
    ];

    protected $appends = ['badges'];

    // Relaciones
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class)->withDefault();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withDefault();
    }

    public function costs()
    {
        return $this->hasMany(CostPerPlate::class);
    }

    public function departures(): HasMany
    {
        return $this->hasMany(Departure::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(VehicleImage::class);
    }

    /* ---------- Scopes / Helpers ---------- */

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    /**
     * Sigue activo el $date: sin fecha de baja o con la baja después de ese día.
     * Desde su fecha de baja (ese mismo día incluido) ya no trabaja.
     */
    public function scopeWorksOn($q, string $date)
    {
        return $q->where(fn ($w) => $w->whereNull('termination_date')->orWhere('termination_date', '>', $date));
    }

    /**
     * Estado que le corresponde según su fecha de baja ($today y la baja en Y-m-d):
     * inactivo desde su fecha de baja, el mismo día (poner la baja hoy la da de
     * baja en el acto); con una baja futura sigue activo hasta el día anterior
     * y vehicles:deactivate-ceased la inactiva ese día a las 00:05.
     */
    public static function statusForTermination(?string $terminationDate, string $today): string
    {
        return $terminationDate !== null && $terminationDate <= $today ? 'inactive' : 'active';
    }

    /** ¿Ya está de baja? Inactivo o con su fecha de baja hoy o antes. */
    public function isRetired(): bool
    {
        return $this->status !== 'active'
            || ($this->termination_date !== null && $this->termination_date->toDateString() <= Carbon::today()->toDateString());
    }

    /**
     * ¿Está de baja y ya lo estaba el $date (Y-m-d)? Cuenta desde su fecha de
     * baja, ese día incluido. Sirve para marcar en Sorteos el número que tenía
     * una placa en un sorteo hecho antes de darla de baja.
     */
    public function wasRetiredBy(string $date): bool
    {
        return $this->isRetired()
            && $this->termination_date !== null
            && $this->termination_date->toDateString() <= $date;
    }

    /**
     * Etiqueta para listados y reportes de una placa de baja: "BAJA 27/11", o
     * "BAJA" si no tiene fecha. Null si sigue activa (aunque tenga la baja programada).
     */
    public static function retiredLabel(?string $status, ?string $terminationDate): ?string
    {
        if ($status === 'active') {
            return null;
        }

        return $terminationDate ? 'BAJA '.Carbon::parse($terminationDate)->format('d/m') : 'BAJA';
    }

    public function scopeByCondition($q, ?string $cond)
    {
        if ($cond === null || $cond === '') {
            return $q;
        }

        return $q->where('condition', $cond);
    }

    public function scopeByPlate($q, string $term)
    {
        return $q->where('plate', 'like', '%'.strtoupper($term).'%');
    }

    public function setPlateAttribute($value): void
    {
        $s = strtoupper(trim((string) $value));
        // Limpia raros, mantiene guiones/espacios si los usas:
        $s = preg_replace('/[^A-Z0-9\- ]/', '', $s);
        $this->attributes['plate'] = $s;
    }

    /** Clave de comparación de placa (sin espacios/guiones) */
    public function plateKey(): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $this->plate));
    }

    public function debtDays()
    {
        return $this->hasMany(\App\Models\DebtDay::class);
    }

    /**
     * Badge "No trabaja" a partir de la fecha de marcado (reutilizable desde
     * vistas que traen la columna via join, sin hidratar el modelo).
     */
    public static function notWorkingBadge($since): ?array
    {
        if (! $since) {
            return null;
        }

        $days = (int) Carbon::parse($since)->startOfDay()->diffInDays(Carbon::today());
        $left = self::NOT_WORKING_DROP_DAYS - $days;

        return [
            'abbr' => "NT {$days}d",
            'title' => $left > 0
                ? "No trabaja hace {$days} día(s). Faltan {$left} día(s) para sugerir la baja."
                : "No trabaja hace {$days} día(s). Ya cumplió los 60 días: evaluar darle de baja.",
            // Tooltip Bootstrap con HTML (data-bs-html en la vista)
            'html' => $left > 0
                ? "<div class='text-start'><strong>&#128663; No trabaja</strong><br>Hace <b>{$days}</b> día(s)<br>Faltan <b>{$left}</b> día(s) para sugerir la baja</div>"
                : "<div class='text-start'><strong>&#128663; No trabaja</strong><br>Hace <b>{$days}</b> día(s)<br><b>Cumplió los 60 días:</b> evaluar darle de baja</div>",
            'class' => $left <= 0 ? 'bg-danger' : 'bg-warning',
            'text' => $left <= 0 ? 'text-white' : 'text-dark',
        ];
    }

    public function getBadgesAttribute(): array
    {
        $badges = [];

        // Recordatorio "No trabaja": cuenta los dias desde que se marcó;
        // a los 60 se sugiere la baja definitiva.
        if ($nt = self::notWorkingBadge($this->not_working_since)) {
            $badges[] = $nt;
        }

        $add = function ($date, string $abbrType, string $label) use (&$badges) {
            if (! $date) {
                return;
            }

            $days = $this->dayDelta($date);
            if ($days === null) {
                return;
            }

            $due = $date instanceof \Carbon\Carbon
                ? $date->toDateString()
                : \Carbon\Carbon::parse($date)->toDateString();

            if ($days < 0) {
                $badges[] = [
                    'abbr' => $abbrType, // ST | RT | CD
                    'title' => "{$label} venció hace ".abs($days)." día(s) ({$due})",
                    'class' => 'bg-danger',
                ];

                return;
            }

            if ($days === 0) {
                $badges[] = [
                    'abbr' => $abbrType,
                    'title' => "{$label} vence hoy ({$due})",
                    'class' => 'bg-danger',
                ];

                return;
            }

            if ($days <= 10) {
                $badges[] = [
                    'abbr' => $abbrType,
                    'title' => "{$label} vence en {$days} día(s) ({$due})",
                    'class' => $days <= 5 ? 'bg-danger' : 'bg-warning',
                ];
            }
        };

        $add($this->soat_date, 'ST', 'SOAT');
        $add($this->technical_review, 'RT', 'Revisión Técnica');
        $add($this->certificate_date, 'CD', 'Certificado');

        return $badges;
    }

    public function expiringAlerts(): array
    {
        $alerts = [];
        $id = $this->id;
        $plate = $this->plate;

        $add = function ($date, string $abbrType, string $label, string $fieldSlug) use (&$alerts, $id, $plate) {
            if (! $date) {
                return;
            }

            $days = $this->dayDelta($date);
            if ($days === null) {
                return;
            }

            $due = $date instanceof \Carbon\Carbon
                ? $date->toDateString()
                : \Carbon\Carbon::parse($date)->toDateString();

            $base = [
                'id' => $id,
                'kind' => 'vehicle',
                'kind_label' => 'Vehículo',
                'subject' => $plate,
                'plate' => $plate,        // mantener compat
                'abbr' => $abbrType,     // ST | RT | CD
                'field' => $fieldSlug,    // soat | tecnica | certificado
                'label' => $label,
            ];

            if ($days < 0) {
                $alerts[] = $base + [
                    'days' => abs($days),
                    'due_date' => $due,
                    'color' => 'danger',
                    'status' => 'expired',
                    'message' => "{$label} venció hace ".abs($days).' día(s)',
                ];

                return;
            }

            if ($days === 0) {
                $alerts[] = $base + [
                    'days' => 0,
                    'due_date' => $due,
                    'color' => 'danger',
                    'status' => 'today',
                    'message' => "{$label} vence hoy",
                ];

                return;
            }

            if ($days <= 10) {
                $alerts[] = $base + [
                    'days' => $days,
                    'due_date' => $due,
                    'color' => $days <= 5 ? 'danger' : 'warning',
                    'status' => 'upcoming',
                    'message' => "{$label} vence en {$days} día(s)",
                ];
            }
        };

        $add($this->soat_date, 'ST', 'SOAT', 'soat');
        $add($this->technical_review, 'RT', 'Revisión Técnica', 'tecnica');
        $add($this->certificate_date, 'CD', 'Certificado', 'certificado');

        return $alerts;
    }

    /**
     * Diferencia firmada en días entre HOY y $date.
     * <0 = vencido, 0 = hoy, >0 = faltan N días.
     */
    protected function dayDelta($date): ?int
    {
        if (! $date) {
            return null;
        }

        $tz = config('app.timezone', 'UTC');

        // Normaliza ambos al inicio de día en la TZ de la app
        $d = $date instanceof \Carbon\Carbon
            ? $date->copy()->timezone($tz)->startOfDay()
            : \Carbon\Carbon::parse($date, $tz)->startOfDay();

        $today = \Carbon\Carbon::now($tz)->startOfDay();

        if ($d->equalTo($today)) {
            return 0;
        }

        // IMPORTANTE: calculamos el signo manualmente
        if ($d->lessThan($today)) {
            // Vencido: días negativos
            return -$d->diffInDays($today); // diffInDays SIEMPRE positivo; le ponemos el signo
        }

        // Futuro: días positivos
        return $today->diffInDays($d);
    }
}
