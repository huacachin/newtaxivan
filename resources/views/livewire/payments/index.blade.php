@push('datepicker_css')
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://code.jquery.com/ui/1.14.1/jquery-ui.js"></script>
@endpush

<div class="container-fluid">
    <style>
        tr.row-retraso td, tr.row-retraso th,
        tr.row-deuda td, tr.row-deuda th { color: #cc0000 !important; font-weight: 600; }
        /* Paga un mes de hace dos o más (en noviembre, septiembre o antes): amarillo Huacachin sobre
           las CELDAS, para que la cebra y el hover de Bootstrap no lo tapen (como en Deuda mensual). */
        .pay-list > tbody > tr.row-old-month > td {
            background-color: #ffff00 !important;
            --bs-table-bg-type: transparent; --bs-table-accent-bg: transparent; --bs-table-bg-state: transparent; box-shadow: none;
        }
        .list-card.list-card--old-month { background: #ffff00; border-left: 4px solid #eab308; }
        .pay-old-legend { display: inline-block; width: 14px; height: 14px; border-radius: 3px; vertical-align: -2px; margin-right: 4px;
            background: #ffff00; border: 1px solid #eab308; }
    </style>
    <!-- Header -->
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">LISTADO GENERAL DE PAGOS</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-currency-dollar f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2">
                        <span class="d-none d-md-block">Pagos</span>
                    </a>
                </li>
                <li class="d-flex active">
                    <a href="#" class="f-s-14">Listar</a>
                </li>
            </ul>
        </div>
    </div>

    @if(session('payment_success'))
    <div class="alert alert-success alert-dismissible fade show py-2 mb-2" role="alert">
        <i class="ti ti-circle-check me-1"></i> {{ session('payment_success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
    @endif

    @if(session('payment_error'))
    <div class="alert alert-danger alert-dismissible fade show py-2 mb-2" role="alert">
        <i class="ti ti-alert-circle me-1"></i> {{ session('payment_error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
    @endif

    <div class="row table-section">

        <!-- Tabla -->
        <div class="col-xl-12">
            <div class="card shadow-sm">



                <div class="card-body">
                    {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y
                         colores salen de public/assets/scss/app/_piezas.scss. «Buscar por» son pastillas:
                         el wire:model="filter" de siempre pasa a cada una (Placa 1, Usuario 2, Serie 3,
                         Todos vacío). --}}
                    <x-filtros class="mb-2">
                        <x-filtros.buscar-por :opciones="['1' => 'Placa', '2' => 'Usuario', '3' => 'Serie', '' => 'Todos']"
                                              wire:model="filter" id="pagos-buscar-por">
                            {{-- Historial propio (datalist/localStorage via data-search-history en custom.js),
                                 igual que los buscadores de ingresos, egresos y salidas: Chrome clasifica estos
                                 campos como caja de busqueda y no guarda su historial de autofill. --}}
                            <input type="search"
                                   name="payments_search"
                                   autocomplete="on"
                                   list="payments_search_hist"
                                   data-search-history="payments_search"
                                   class="form-control form-control-sm"
                                   placeholder="@switch($filter)
                                    @case('1') Buscar por placa... @break
                                    @case('2') Buscar por usuario... @break
                                    @case('3') Buscar por serie... @break
                                    @default Buscar...
                                @endswitch"
                                   aria-label="Buscar"
                                   wire:model="search">
                            <datalist id="payments_search_hist" wire:ignore></datalist>
                        </x-filtros.buscar-por>

                        {{-- Fecha Inicio → Fecha Fin (los id los usa el calendario de abajo) --}}
                        <x-filtros.rango para="date_start">
                            <x-slot:desde>
                                <input type="text" id="date_start" class="form-control form-control-sm" wire:model.defer="ui_date_start" aria-label="Desde">
                            </x-slot:desde>
                            <x-slot:hasta>
                                <input type="text" id="date_end" class="form-control form-control-sm" wire:model.defer="ui_date_end" aria-label="Hasta">
                            </x-slot:hasta>
                        </x-filtros.rango>

                        <x-filtros.campo etiqueta="Sucursal" tipo="medio" para="pagos-sucursal">
                            <select id="pagos-sucursal"
                                    class="form-select form-select-sm"
                                    wire:model="headquarter_id"
                                    aria-label="Selecciona sucursal"
                                    wire:key="hq-select">
                                <option value="">Todos</option>
                                @foreach($headquarters as $h)
                                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                                @endforeach
                            </select>
                        </x-filtros.campo>

                        <x-filtros.campo etiqueta="Tipo" tipo="corto" para="pagos-tipo">
                            <select id="pagos-tipo"
                                    class="form-select form-select-sm"
                                    wire:model="type"
                                    aria-label="Selecciona tipo">
                                <option value="">Todos</option>
                                <option value="PAGO">Pago</option>
                                <option value="DEUDA">Deuda</option>
                                <option value="RETRASO">Retraso</option>
                            </select>
                        </x-filtros.campo>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" wire:click="applyDate" wire:target="applyDate" />
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            <x-boton accion="nuevo" :href="route('payments.add')" target="_blank" />
                            <x-boton color="secondary" icono="report-analytics" :href="route('payments.daily')" target="_blank">Diario</x-boton>
                            <x-boton color="secondary" icono="report-analytics" :href="route('payments.monthly')" target="_blank">Mensual</x-boton>
                            <x-boton color="secondary" icono="report-analytics" :href="route('payments.stats')" target="_blank">Estadis.</x-boton>
                            <x-boton accion="excel" wire:click="export" solo-icono />
                            <x-boton id="down" color="secondary" icono="chevron-down" solo-icono>Bajar</x-boton>
                        </x-filtros.acciones>
                    </x-filtros>
                    {{-- ════════ MOBILE: cards de pagos ════════ --}}
                    <div class="d-md-none list-cards">
                        @forelse($payments as $p)
                            @php
                                $typeClass = match($p->type) {
                                    'PAGO'    => 'list-chip list-chip--success',
                                    'DEUDA'   => 'list-chip list-chip--danger',
                                    'RETRASO' => 'list-chip list-chip--warn',
                                    default   => 'list-chip',
                                };
                            @endphp
                            <article @class(['list-card', 'list-card--old-month' => $p->paysOldMonth()])>
                                <header class="list-card__head">
                                    <div class="list-card__title-wrap">
                                        <span class="list-card__index">{{ $loop->iteration }}</span>
                                        <span class="list-card__title list-card__title--plate">{{ $p->legacy_plate ?: '—' }}</span>
                                    </div>
                                    @if($p->canBeEditedBy(auth()->user()))
                                        <a href="{{ route('payments.edit', $p->id) }}" class="list-card__edit" aria-label="Editar">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                    @endif
                                </header>

                                <div class="list-card__chips">
                                    @if($p->type)<span class="{{ $typeClass }}">{{ $p->type }}</span>@endif
                                    @if($p->date_payment)<span class="list-chip list-chip--info">{{ $p->date_payment->format('d/m/Y') }}</span>@endif
                                    @if($p->paysOldMonth())
                                        <span class="list-chip list-chip--warn"><i class="ti ti-calendar-time"></i> Paga {{ \App\Services\DebtPaymentAllocator::monthLabel($p->date_payment->toDateString()) }}</span>
                                    @endif
                                    @if($p->headquarter?->name)<span class="list-chip list-chip--muted">{{ $p->headquarter->name }}</span>@endif
                                </div>

                                <ul class="list-card__meta">
                                    <li>
                                        <span class="list-card__meta-lbl"><i class="ti ti-cash"></i> Monto (S/)</span>
                                        <span class="list-card__meta-val list-card__meta-val--amount">{{ number_format($p->amount, 2) }}</span>
                                    </li>
                                    @if($p->serie)
                                        <li>
                                            <span class="list-card__meta-lbl"><i class="ti ti-receipt"></i> Serie</span>
                                            <span class="list-card__meta-val">{{ $p->serie }}</span>
                                        </li>
                                    @endif
                                    @if($p->user?->username)
                                        <li>
                                            <span class="list-card__meta-lbl"><i class="ti ti-user"></i> Usuario</span>
                                            <span class="list-card__meta-val">{{ $p->user->username }}</span>
                                        </li>
                                    @endif
                                </ul>
                            </article>
                        @empty
                            <div class="list-cards__empty">No se encontraron resultados</div>
                        @endforelse
                    </div>

                    {{-- ════════ DESKTOP: tabla original ════════ --}}
                    <div class="table-responsive tableFixHead d-none d-md-block">
                        <table class="table table-bordered table-striped table-hover pay-list">
                            <thead class="text-center bg-primary">
                            <tr>
                                <th></th>
                                <th>Nº</th>
                                <th>Placa</th>
                                <th>Serie</th>
                                <th>Fecha Registro</th>
                                <th>Fecha Pago</th>
                                <th>Hora</th>
                                <th>Tipo</th>
                                <th>Sucursal</th>
                                <th>Usuario</th>
                                <th>S/.</th>
                                <th>Map</th>
                            </tr>
                            </thead>

                            <tbody>
                            @forelse($payments as $p)
                                <tr @class(['row-retraso' => $p->type === 'RETRASO', 'row-deuda' => $p->type === 'DEUDA', 'row-old-month' => $p->paysOldMonth()])
                                    @if($p->paysOldMonth()) title="Paga {{ \App\Services\DebtPaymentAllocator::monthLabel($p->date_payment->toDateString()) }}: {{ $p->monthsBack() }} meses antes de su registro" @endif>
                                    <td width="50">
                                        @if($p->canBeEditedBy(auth()->user()))
                                        <a href="{{ route('payments.edit', $p->id) }}">
                                            <i class="ti ti-edit f-s-18 text-success" style="cursor:pointer"></i>
                                        </a>
                                        @endif
                                    </td>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $p->legacy_plate }}</td>
                                    <td>{{ $p->serie }}</td>
                                    <td>{{ optional($p->date_register)->format('Y-m-d') }}</td>
                                    <td>{{ optional($p->date_payment)->format('Y-m-d') }}</td>
                                    <td>{{ $p->hour }}</td>
                                    <td>{{ $p->type }}</td>
                                    <td>{{ $p->headquarter->name ?? '-' }}</td>
                                    <td>{{ $p->user->username ?? '-' }}</td>
                                    <td class="text-end">{{ number_format($p->amount, 2) }}</td>
                                    <td>
                                        @if(!empty($p->latitude) && !empty($p->longitude))
                                            <a href="https://maps.google.com/?q={{ $p->latitude }},{{ $p->longitude }}"
                                               target="_blank" class="text-decoration-underline">🌍</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="text-muted">No se encontraron resultados</td>
                                </tr>
                            @endforelse
                            </tbody>

                            <tfoot class="fw-semibold bg-primary">
                            <tr>
                                <th colspan="10">Total general:</th>
                                <th>{{ number_format($total_general, 2) }}</th>
                                <th></th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if($payments->contains(fn ($p) => $p->paysOldMonth()))
                        <div class="small text-muted mt-2">
                            <span class="pay-old-legend"></span> Paga un mes de hace dos o más (ej.: registrado en noviembre, paga septiembre o antes; octubre no).
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>

@push('datepicker_js')
    <script>
        $( function() {
            var wire = @this;
            initLivewireDatepicker([
                ['#date_start', 'ui_date_start'],
                ['#date_end',   'ui_date_end'],
            ], wire);

            window.addEventListener('restore-payment-dates', function (e) {
                var d = (e.detail && e.detail[0]) ? e.detail[0] : (e.detail || {});
                var today = $.datepicker.formatDate('yy-mm-dd', new Date());
                var ds = d.date_start || today;
                var de = d.date_end   || today;
                $('#date_start').val(ds);
                $('#date_end').val(de);
            });
        });
    </script>
@endpush

@push('scripts')

    <script>



        (function () {
            function setGeoOnComponent(lat, lng) {
                const opened = document.querySelector('.modal.show'); if (!opened) return;
                const compEl = opened.closest('[wire\\:id]'); if (!compEl) return;
                const comp   = Livewire.find(compEl.getAttribute('wire:id')); if (!comp) return;
                comp.set('latitude',  Number(lat.toFixed(6)));
                comp.set('longitude', Number(lng.toFixed(6)));
            }
            function getGeoAndSet() {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition(
                    (pos) => setGeoOnComponent(pos.coords.latitude, pos.coords.longitude),
                    () => {},
                    { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
                );
            }
            document.addEventListener('shown.bs.modal', function (e) {
                const id = e.target?.id || '';
                if (id === 'modalAddPayment' || id === 'modalEditPayment') getGeoAndSet();
            });
        })();

        document.addEventListener('hidden.bs.modal', function (e) {
            const id = e.target?.id || '';
            if (id === 'modalAddPayment')  { Livewire.dispatch('call', { method: 'cancelAdd'  }); }
            if (id === 'modalEditPayment') { Livewire.dispatch('call', { method: 'cancelEdit' }); }
        });
    </script>
@endpush
