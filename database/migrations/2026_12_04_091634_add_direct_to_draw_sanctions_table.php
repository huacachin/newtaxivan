<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sanción directa en Sorteos: suspende la placa en el acto, sin esperar
 * amonestaciones. Se guarda como una amonestación ya ligada a su suspensión,
 * con direct = true; no cuenta para las amonestaciones acumuladas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('draw_sanctions', function (Blueprint $table) {
            $table->boolean('direct')->default(false)->after('draw_block_id');
        });
    }

    public function down(): void
    {
        Schema::table('draw_sanctions', function (Blueprint $table) {
            $table->dropColumn('direct');
        });
    }
};
