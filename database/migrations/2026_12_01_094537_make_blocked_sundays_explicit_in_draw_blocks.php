<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Días específicos" pasa a bloquear exactamente los días marcados. Antes, el
 * domingo entre un sábado y un lunes marcados quedaba bloqueado sin estar en
 * la lista. Para que el historial no cambie, a los bloqueos que ya existen se
 * les escribe ese domingo en su lista, solo si ya pasó o ya se sorteó; los
 * domingos que faltan quedan libres con la regla nueva. Las suspensiones por
 * sanciones conservan la regla del domingo y no se tocan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $lastDraw = DB::table('draws')->max('date');
        $yesterday = Carbon::yesterday(config('app.timezone', 'America/Lima'))->toDateString();
        $until = max($yesterday, $lastDraw ? Carbon::parse($lastDraw)->toDateString() : $yesterday);

        DB::table('draw_blocks')->whereNotNull('dates')->where('kind', '<>', 'suspension')->orderBy('id')
            ->get(['id', 'dates', 'starts_on', 'ends_on'])
            ->each(function (object $block) use ($until) {
                $dates = json_decode((string) $block->dates, true) ?: [];
                $added = false;

                foreach ($dates as $date) {
                    $saturday = Carbon::parse($date);
                    if (! $saturday->isSaturday() || ! in_array($saturday->copy()->addDays(2)->toDateString(), $dates, true)) {
                        continue;
                    }

                    $sunday = $saturday->copy()->addDay()->toDateString();
                    if ($sunday <= $until && ! in_array($sunday, $dates, true)) {
                        $dates[] = $sunday;
                        $added = true;
                    }
                }

                if ($added) {
                    sort($dates);
                    DB::table('draw_blocks')->where('id', $block->id)->update(['dates' => json_encode(array_values($dates))]);
                }
            });
    }

    /** No se deshace: no se puede distinguir el domingo escrito aquí del marcado a mano después. */
    public function down(): void
    {
        //
    }
};
