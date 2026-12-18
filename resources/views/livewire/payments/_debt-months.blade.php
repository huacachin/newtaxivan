{{-- Pago DEUDA: un pago es de UN mes, siempre el pendiente más antiguo (los demás salen con
     candado hasta que ese termine), y no puede pasar lo que debe ese mes
     (App\Services\DebtPaymentAllocator::forMonth). Lo que queda del mes se calcula en el
     navegador con el monto escrito (debtPreview en custom.js). --}}
@once
    {{-- Los estilos de esta vista están en public/assets/scss/app/vistas/_salidas-pagos.scss --}}
@endonce

@if(!is_null($pending_debt))
    @if($pending_debt <= 0)
        <small class="text-warning">Esta placa no tiene deuda pendiente.</small>
    @else
        <div class="debt-months" wire:key="debt-months-{{ md5(json_encode($debtMonths)) }}"
             x-data="debtPreview(@js(collect($debtMonths)->mapWithKeys(fn ($month) => [$month['id'] => ['label' => $month['label'], 'pending' => (float) $month['pending']]])))">
            <div class="debt-months__head">
                <span class="debt-months__title">Mes que paga <span class="fw-normal text-muted">(primero el más antiguo)</span></span>
                <span class="debt-months__total">Debe en total S/ {{ number_format($pending_debt, 2) }} · {{ count($debtMonths) }} {{ count($debtMonths) === 1 ? 'mes' : 'meses' }}</span>
            </div>
            <div class="debt-months__list" role="radiogroup" aria-label="Mes que paga">
                @foreach($debtMonths as $month)
                    <label @class(['debt-month', 'is-locked' => ! $loop->first]) wire:key="debt-month-{{ $month['id'] }}" :class="{ 'is-selected': isSelected({{ $month['id'] }}) }"
                           title="{{ $loop->first ? 'El mes más antiguo: se paga primero' : 'Se paga cuando '.$debtMonths[0]['label'].' quede pagado' }}">
                        <input type="radio" class="form-check-input" name="debt_month_choice" value="{{ $month['id'] }}" wire:model.live="debt_month_id" @disabled(! $loop->first)>
                        <span class="debt-month__text">
                            <span class="debt-month__label">{{ $month['label'] }}</span>
                            <span class="debt-month__owe">debe S/ {{ number_format($month['pending'], 2) }}</span>
                        </span>
                        <i @class(['ti ti-lock debt-month__lock', 'd-none' => $loop->first]) aria-hidden="true"></i>
                    </label>
                @endforeach
            </div>
            <div class="debt-months__result" :class="resultClass()" x-text="result()"></div>
            <div class="text-danger small" x-show="excess() > 0" x-cloak x-text="excessText()"></div>
            <small class="debt-months__hint d-block" x-text="hint()">Puede pagar una parte o todo el mes, como máximo lo que debe. Los demás meses se habilitan cuando el más antiguo quede pagado.</small>
        </div>
    @endif
@endif
@error('debt_month_id') <span class="title-modules d-block">{{ $message }}</span> @enderror
