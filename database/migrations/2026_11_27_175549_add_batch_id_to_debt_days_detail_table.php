<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exoneración masiva: las exoneraciones hechas en una misma tanda comparten
     * este id, para poder deshacer la tanda completa.
     */
    public function up(): void
    {
        Schema::table('debt_days_detail', function (Blueprint $table) {
            $table->uuid('batch_id')->nullable()->after('user_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('debt_days_detail', function (Blueprint $table) {
            $table->dropIndex(['batch_id']);
            $table->dropColumn('batch_id');
        });
    }
};
