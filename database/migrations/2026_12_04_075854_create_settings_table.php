<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuración que se cambia desde la aplicación (clave y valor). La primera:
 * las reglas de sanción de Sorteos (App\Services\SanctionRules). Sin filas
 * vale lo de siempre: 2 sanciones suspenden 3 días de sorteo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
