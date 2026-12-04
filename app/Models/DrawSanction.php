<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Amonestación de una placa en Sorteos (una falta, en el código "sanción"),
 * con motivo y foto opcional; sola no bloquea.
 * Al juntar las sanciones acumuladas (sin suspensión todavía) que piden las
 * reglas (App\Services\SanctionRules) la placa se suspende sola
 * (DrawService::sanction); las que la generaron quedan con draw_block_id. Se
 * ve en el historial de la placa.
 *
 * La sanción directa (direct = true, DrawService::sanctionDirectly) suspende
 * en el acto: nace ya ligada a su suspensión y no cuenta como acumulada.
 */
class DrawSanction extends Model
{
    use Auditable;

    /** Nombre y color del motivo en el historial (sin rojo, como los bloqueos). */
    public const LABEL = 'Amonestación';

    public const COLOR = '#475569';

    /** Nombre de la sanción directa; su motivo va con el color de la suspensión. */
    public const DIRECT_LABEL = 'Sanción directa';

    protected $auditModule = 'Sorteos - Amonestaciones';

    protected $fillable = ['vehicle_id', 'reason', 'photo_path', 'draw_block_id', 'direct', 'created_by'];

    protected $casts = [
        'direct' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Suspensión que generó (al juntarse con otra). */
    public function block(): BelongsTo
    {
        return $this->belongsTo(DrawBlock::class, 'draw_block_id');
    }

    /** Amonestaciones acumuladas: todavía no generaron una suspensión (nunca una sanción directa). */
    public function scopePending(Builder $q): Builder
    {
        return $q->whereNull('draw_block_id')->where('direct', false);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /**
     * Sanciones de una placa, de la más nueva a la más vieja.
     *
     * @return Collection<int, DrawSanction>
     */
    public static function historyFor(int $vehicleId): Collection
    {
        return static::where('vehicle_id', $vehicleId)->with('createdBy:id,name,username', 'block')
            ->orderByDesc('created_at')->orderByDesc('id')->get();
    }
}
