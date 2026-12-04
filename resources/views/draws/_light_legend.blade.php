{{-- Leyenda del semáforo de amonestaciones (App\Services\SanctionRules): cuántas placas hay en cada
     color y cuáles están en rojo. La regla se cambia en Configuración (grilla). Estilos en línea,
     como _light. Requiere $plates (vehicle_id => placa, las que se ven), $lights y $rules. --}}
@use('App\Services\SanctionRules')
@php
    $legendLights = collect($plates)->map(fn (string $plate, int $id) => SanctionRules::lightOf($lights, $id)['light']);
    $legendCounts = $legendLights->countBy();
    $legendRed = $legendLights->filter(fn (string $light) => $light === SanctionRules::RED)->keys()->map(fn (int $id) => $plates[$id])->sort()->values();
    $legendItems = [
        SanctionRules::GREEN => 'sin amonestaciones',
        SanctionRules::AMBER => 'con amonestaciones',
        SanctionRules::RED => 'en rojo: a una amonestación de la suspensión, o suspendida',
    ];
@endphp
<div class="d-flex flex-wrap align-items-center gap-2 small mb-2">
    <span class="text-muted"><i class="ti ti-traffic-lights"></i> Semáforo de amonestaciones:</span>
    @foreach($legendItems as $legendLight => $legendName)
        @continue($legendLight === SanctionRules::AMBER && $rules['strikes'] < 3 && ! $legendCounts->has(SanctionRules::AMBER))
        <span class="fw-semibold" style="white-space: nowrap;">
            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; vertical-align: -1px; margin-right: 3px; background: {{ SanctionRules::COLORS[$legendLight] }};"></span>{{ $legendCounts[$legendLight] ?? 0 }} {{ $legendName }}
        </span>
    @endforeach
    @if($legendRed->isNotEmpty())
        <span class="fw-bold" style="color: #b91c1c;">· {{ $legendRed->implode(', ') }}</span>
    @endif
</div>
