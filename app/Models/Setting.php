<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Un valor de configuración que se cambia desde la aplicación (clave y valor).
 * Cada cambio queda en la auditoría. Ver App\Services\SanctionRules.
 */
class Setting extends Model
{
    use Auditable;

    protected $auditModule = 'Configuración';

    protected $fillable = ['key', 'value'];

    /**
     * Valores guardados de esas claves (las que no están, no vienen).
     *
     * @param  list<string>  $keys
     * @return array<string, string|null>
     */
    public static function valuesOf(array $keys): array
    {
        return static::whereIn('key', $keys)->pluck('value', 'key')->all();
    }

    /** Guarda el valor de una clave (la crea si no existe). */
    public static function put(string $key, string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
