<?php

namespace App\Console\Commands;

use App\Services\VehicleOrder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeactivateCeasedVehicles extends Command
{
    protected $signature = 'vehicles:deactivate-ceased';

    protected $description = 'Marca como inactive los vehículos cuya fecha de cese (termination_date) es hoy o ya pasó y cierra los huecos que dejan en el orden';

    public function handle(): int
    {
        $today = now(config('app.timezone', 'America/Lima'))->toDateString();

        // Desde su fecha de baja (ese día incluido) ya no está activo: una baja
        // programada aplica a las 00:05 de ese día (Vehicle::statusForTermination)
        $affected = DB::table('vehicles')
            ->where('status', 'active')
            ->whereNotNull('termination_date')
            ->where('termination_date', '<=', $today)
            ->update(['status' => 'inactive', 'updated_at' => now()]);

        // Los que seguían en el orden bajan para cerrar los huecos (y de paso se corrige cualquier otro)
        $moved = VehicleOrder::arrange();

        Log::info("Vehículos desactivados: {$affected}. Orden corrido en {$moved}.");
        $this->info("Vehículos desactivados: {$affected}. Orden corrido en {$moved}.");

        return self::SUCCESS;
    }
}
