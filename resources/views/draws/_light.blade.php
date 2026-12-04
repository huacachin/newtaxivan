{{-- Semáforo de amonestaciones de una placa (App\Services\SanctionRules): punto verde, ámbar o rojo y,
     si tiene amonestaciones acumuladas, cuántas de cuántas ("1/3"; "susp." si solo está suspendida).
     Estilos en línea: se usa en la grilla, el celular, los formularios y el historial.
     Requiere $light (SanctionRules::lightOf) y $rules (SanctionRules::current). --}}
@php
    $lightDot = \App\Services\SanctionRules::COLORS[$light['light']];
    $lightInk = [\App\Services\SanctionRules::GREEN => '#15803d', \App\Services\SanctionRules::AMBER => '#b45309', \App\Services\SanctionRules::RED => '#b91c1c'][$light['light']];
    $lightText = \App\Services\SanctionRules::shortLabel($light, $rules['strikes']);
@endphp
<span title="{{ \App\Services\SanctionRules::describe($light, $rules) }}" aria-label="Semáforo de amonestaciones: {{ \App\Services\SanctionRules::describe($light, $rules) }}"
      style="display: inline-flex; align-items: center; gap: 3px; font-size: 11px; font-weight: 700; line-height: 1; white-space: nowrap; vertical-align: middle; color: {{ $lightInk }};">
    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; flex: none; background: {{ $lightDot }}; box-shadow: 0 0 0 2px {{ $lightDot }}33;"></span>{{ $lightText }}
</span>
