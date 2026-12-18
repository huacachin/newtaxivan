{{-- Aviso: la placa tiene deuda de meses anteriores, con cualquier tipo de pago.
     Con tipo Deuda no se muestra: debajo sale el mes que paga (_debt-months).
     Un pago es de un solo mes y siempre del más antiguo: los demás salen con candado
     hasta que ese termine. Tocar el más antiguo o "Cobrar deuda" lo cobra
     (AddPayment::collectDebt: tipo Deuda con lo que debe ese mes). --}}
@once
    {{-- Los estilos de esta vista están en public/assets/scss/app/vistas/_salidas-pagos.scss --}}
@endonce

@php $monthCount = count($debtMonths); @endphp
<div class="debt-alert" role="alert">
    <div class="debt-alert__icon" aria-hidden="true"><i class="ti ti-alert-triangle"></i></div>

    <div class="debt-alert__body">
        <div class="debt-alert__head">
            <div class="debt-alert__title">
                <span class="debt-alert__plate">{{ $plate }}</span> tiene deuda pendiente
                <span class="debt-alert__count">· {{ $monthCount }} {{ $monthCount === 1 ? 'mes' : 'meses' }}</span>
            </div>
            <div class="debt-alert__total"><small>S/</small> {{ number_format($pending_debt, 2) }}</div>
        </div>

        <ul class="debt-alert__months">
            @foreach($debtMonths as $month)
                <li wire:key="debt-alert-month-{{ $month['id'] }}">
                    @if($loop->first)
                        <button type="button" class="debt-alert__month" title="Cobrar {{ $month['label'] }}"
                                wire:click="collectDebt" wire:loading.attr="disabled">
                            {{ $month['label'] }} <b>S/ {{ number_format($month['pending'], 2) }}</b>
                        </button>
                    @else
                        <span class="debt-alert__month is-locked" title="Se paga cuando {{ $debtMonths[0]['label'] }} quede pagado">
                            <i class="ti ti-lock"></i> {{ $month['label'] }} <b>S/ {{ number_format($month['pending'], 2) }}</b>
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="debt-alert__hint">Se cobra con el tipo <b>Deuda</b>, <b>un pago por mes y primero el más antiguo</b>{{ count($debtMonths) > 1 ? ': los demás se habilitan cuando '.$debtMonths[0]['label'].' quede pagado' : '' }}.</div>
    </div>

    <button type="button" class="btn btn-sm btn-warning debt-alert__action"
            wire:click="collectDebt" wire:loading.attr="disabled">
        <i class="ti ti-cash"></i> Cobrar {{ $debtMonths[0]['label'] }}
    </button>
</div>
