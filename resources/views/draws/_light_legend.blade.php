{{-- Leyenda del semáforo de amonestaciones (App\Services\SanctionRules) con cuántas placas hay en cada
     color y cuáles están en rojo, más la regla vigente. Quien puede (director, gerente y
     administrador: $canEditRules) la cambia aquí mismo. Estilos en línea, como _light.
     Requiere $plates (vehicle_id => placa, las que se ven), $lights, $rules y $canEditRules. --}}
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
<div class="d-flex flex-wrap align-items-center gap-2 small mb-2" wire:key="sanction-legend-{{ $rules['strikes'] }}-{{ $rules['days'] }}"
     x-data="{ editing: false, strikes: {{ $rules['strikes'] }}, days: {{ $rules['days'] }}, saving: false,
               save() {
                   if (this.saving) { return }
                   this.saving = true;
                   $wire.saveSanctionRules(this.strikes, this.days).then((ok) => { this.saving = false; if (ok) { this.editing = false } });
               } }">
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

    <span class="text-muted ms-md-auto" x-show="! editing">
        Regla: con <b>{{ $rules['strikes'] }}</b> amonestaciones la placa se suspende <b>{{ $rules['days'] }}</b> {{ $rules['days'] === 1 ? 'día' : 'días' }} de sorteo.
        @if($canEditRules)
            <button type="button" class="btn btn-link btn-sm p-0 align-baseline" x-on:click="editing = true">Cambiar</button>
        @endif
    </span>
    @if($canEditRules)
        <span class="d-inline-flex flex-wrap align-items-center gap-1 ms-md-auto" x-show="editing" x-cloak>
            Con
            <input type="number" class="form-control form-control-sm" style="width: 64px;" min="{{ SanctionRules::MIN_STRIKES }}" max="{{ SanctionRules::MAX_STRIKES }}"
                   x-model.number="strikes" aria-label="Amonestaciones para suspender" x-on:keydown.enter.prevent="save()">
            amonestaciones, suspender
            <input type="number" class="form-control form-control-sm" style="width: 64px;" min="{{ SanctionRules::MIN_DAYS }}" max="{{ SanctionRules::MAX_DAYS }}"
                   x-model.number="days" aria-label="Días de suspensión" x-on:keydown.enter.prevent="save()">
            días de sorteo
            <button type="button" class="btn btn-sm btn-primary" :disabled="saving" x-on:click="save()"><i class="ti ti-device-floppy"></i> Guardar</button>
            <button type="button" class="btn btn-sm btn-light" x-on:click="editing = false; strikes = {{ $rules['strikes'] }}; days = {{ $rules['days'] }}">Cancelar</button>
            <span class="text-muted w-100">De {{ SanctionRules::MIN_STRIKES }} a {{ SanctionRules::MAX_STRIKES }} amonestaciones y de {{ SanctionRules::MIN_DAYS }} a {{ SanctionRules::MAX_DAYS }} días. Vale para las próximas suspensiones.</span>
        </span>
    @endif
</div>
