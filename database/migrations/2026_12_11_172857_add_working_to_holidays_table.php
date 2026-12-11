<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feriados laborables en Sorteos: con working = true el día se sortea como
 * cualquier otro y la grilla lo pinta de rojo; con false (los que ya había)
 * sigue siendo un día que Sorteos salta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('holidays', function (Blueprint $table) {
            $table->boolean('working')->default(false)->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('holidays', function (Blueprint $table) {
            $table->dropColumn('working');
        });
    }
};
