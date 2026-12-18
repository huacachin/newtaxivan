@push('datepicker_css')
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://code.jquery.com/ui/1.14.1/jquery-ui.js"></script>
@endpush
<div class="container-fluid">

    {{-- ===== Header & Breadcrumb ===== --}}
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">LISTA GENERAL DE INGRESO OTROS</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-settings f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2">
                        <span class="d-none d-md-block">Caja</span>
                    </a>
                </li>
                <li class="d-flex active">
                    <a href="#" class="f-s-14">Ingreso Otros</a>
                </li>
            </ul>
        </div>
    </div>

    {{-- Flash alerts --}}
    @if(session('income_success'))
        <div class="alert alert-success alert-dismissible fade show py-2 mb-2" role="alert">
            {{ session('income_success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('income_error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 mb-2" role="alert">
            {{ session('income_error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">

        {{-- ===== Table ===== --}}
        <div class="col-xl-12">
            <div class="card">

                <div class="card-body">
                    {{-- GET nativo + historial propio (datalist/localStorage via data-search-history en custom.js):
                         Chrome clasifica estos campos como caja de busqueda y no guarda su historial de autofill.
                         El formulario queda fuera de la barra y la caja se le asocia con form="ingresos-busqueda":
                         dentro de la barra la caja tiene que ser hija directa de la pieza (lupa y ✕), y Enter
                         sigue enviando solo la búsqueda (con las fechas ahí dentro ya no se enviaría). --}}
                    <form id="ingresos-busqueda" method="GET" action="{{ route('cash.incomes') }}" autocomplete="on">
                        <input type="hidden" name="filterType" value="{{ $filterType }}">
                        <input type="hidden" name="date_start" value="{{ $ui_date_start }}">
                        <input type="hidden" name="date_end" value="{{ $ui_date_end }}">
                    </form>

                    {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y
                         colores salen de public/assets/scss/app/_piezas.scss. --}}
                    <x-filtros class="my-2">
                        <x-filtros.buscar-por id="ingresos-buscar-por" wire:model.live="filterType"
                                              :opciones="[1 => 'A', 2 => 'Motivo', 3 => 'Usuario']">
                            <input
                                type="search"
                                form="ingresos-busqueda"
                                name="income_search"
                                autocomplete="on"
                                list="income_search_hist"
                                data-search-history="income_search"
                                class="form-control form-control-sm"
                                placeholder="Buscar..."
                                aria-label="Buscar"
                                value="{{ $search }}"
                                wire:model="search">
                            <datalist id="income_search_hist" wire:ignore></datalist>
                        </x-filtros.buscar-por>

                        <x-filtros.rango para="date_start">
                            <x-slot:desde>
                                <input type="text" wire:ignore id="date_start" class="form-control form-control-sm" aria-label="Desde" wire:model="ui_date_start">
                            </x-slot:desde>
                            <x-slot:hasta>
                                <input type="text" wire:ignore id="date_end" class="form-control form-control-sm" aria-label="Hasta" wire:model="ui_date_end">
                            </x-slot:hasta>
                        </x-filtros.rango>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" wire:click="applyDate" />
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            @hasanyrole('director|gerente|administrador')
                            <x-boton accion="nuevo" :href="route('cash.incomes.create')" />
                            @endhasanyrole
                            <x-boton accion="excel" wire:click="export">Excel</x-boton>
                            <x-boton id="down" color="secondary" icono="chevron-down" solo-icono>Ir al final</x-boton>
                        </x-filtros.acciones>
                    </x-filtros>

                    {{-- Una sola tabla para todos los anchos: por debajo de 768 px cada fila es una tarjeta
                         (tabla-tarjetas + data-label; título = A, importe destacado, Motivo a todo el ancho,
                         editar y fotos abajo) y el total, un resumen al final. Desde 768 px, la tabla de siempre. --}}
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover tabla-tarjetas">
                            <thead class="bg-primary">
                            <tr>
                                <th></th>
                                <th>Nº</th>
                                <th>Fecha</th>
                                <th>Usuario</th>
                                <th>A</th>
                                <th>Motivo</th>
                                <th>S/</th>
                                <th class="text-center">Img</th>
                            </tr>
                            </thead>
                            <tbody>

                            @forelse($incomes as $i)
                                <tr wire:key="exp-{{ $i->id }}">
                                    <td class="celda-acciones" data-label="Opciones">
                                        @can('update', $i)
                                            <a href="{{ route('cash.incomes.edit', $i->id) }}">
                                                <i class="ti ti-edit f-s-18 text-success" style="cursor:pointer"></i>
                                            </a>
                                        @endcan
                                    </td>
                                    <td class="celda-indice" data-label="Nº">{{ $incomes->firstItem() + $loop->index }}</td>
                                    <td data-label="Fecha">{{ \Carbon\Carbon::parse($i->date)->format('d/m/Y') }}</td>
                                    <td data-label="Usuario">{{ $i->user->username ?? '-' }}</td>
                                    <td class="celda-titulo" data-label="A">{{ $i->reason }}</td>
                                    <td class="celda-ancha celda-texto" data-label="Motivo">{{ $i->detail }}</td>
                                    <td class="text-end celda-monto" data-label="S/">{{ number_format($i->total, 2) }}</td>
                                    <td class="text-center celda-acciones" data-label="Img">
                                        @if($i->images->isNotEmpty())
                                            @php
                                                $urls = $i->images->map(fn($im) => asset('storage/'.$im->image_path))->values();
                                            @endphp
                                            {{-- Botón (antes <span>): en la tarjeta del celular la celda de acciones solo
                                                 muestra lo que es <a>/<button>; con el teclado también se alcanza. --}}
                                            <button type="button" class="boton-fotos border-0 p-0" aria-label="Ver fotos"
                                                  x-data="{ urls: {{ json_encode($urls) }} }"
                                                  style="cursor:pointer;position:relative;display:inline-block;"
                                                  x-on:click="$dispatch('open-lightbox', { images: urls, index: 0 })">
                                                <i class="fa-solid fa-camera f-s-18 text-dark"></i>
                                                @if($i->images->count() > 1)
                                                    <span class="badge bg-primary" style="position:absolute;top:-8px;right:-12px;font-size:9px;">{{ $i->images->count() }}</span>
                                                @endif
                                            </button>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr wire:key="inc-1">
                                    <td colspan="8" class="celda-vacia">Sin resultados para los filtros seleccionados.</td>
                                </tr>
                            @endforelse
                            </tbody>
                            <tfoot class="bg-primary">
                            <tr style="font-size: 1.3rem; color: #000 !important;">
                                <td colspan="6" class="fw-bold text-end" style="padding: 4px 8px !important;">Total General</td>
                                <td class="fw-bold text-end" style="padding: 4px 8px !important;">{{ number_format($totalGeneral, 2) }}</td>
                                <td></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>


                </div>
            </div>
        </div>

    </div>

    {{-- ===== Modal: Nuevo Ingreso Otros ===== --}}
    <div class="modal fade" id="modalAddIncome" aria-hidden="true" tabindex="-1" data-bs-backdrop="static"
         wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo ingreso otros</h5>
                    <button type="button" class="btn-close btn-close-white m-0 fs-5" data-bs-dismiss="modal"
                            aria-label="Close" wire:click="closeModal('modalAddIncome')"></button>
                </div>

                <div class="modal-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <strong>Corrige los siguientes errores:</strong>
                            <ul class="mb-0 mt-2 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Fecha</label>
                            <input id="dateAdd" type="text" class="form-control" wire:model.live="date">
                            @error('date') <span class="title-modules">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Moneda</label>
                            <select class="form-select" wire:model.live="currency">
                                <option value="Soles">Soles</option>
                                <option value="Dolares">Dólares</option>
                            </select>
                            @error('currency') <span class="title-modules">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Monto</label>
                            <input type="text" inputmode="decimal" class="form-control" placeholder="0.00"
                                   name="income_amount_inline" autocomplete="on"
                                   wire:model.live="amount_input">
                            @error('amount_input') <span class="title-modules">{{ $message }}</span> @enderror
                            @if(!is_null($converted_total))
                                <small class="text-muted">Total en S/: {{ number_format($converted_total, 2) }}</small>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">A</label>
                            <input type="text" class="form-control" placeholder="A quién / Área"
                                   wire:model.defer="reason">
                            @error('reason') <span class="title-modules">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Motivo</label>
                            <input type="text" class="form-control" placeholder="Detalle" wire:model.defer="detail">
                            @error('detail') <span class="title-modules">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Comprobante (imagen)</label>
                            <input type="file" class="form-control" wire:model="image_file" accept="image/*">
                            @error('image_file') <span class="title-modules">{{ $message }}</span> @enderror

                            {{-- Vista previa si el usuario ya seleccionó una imagen --}}
                            @if ($image_file)
                                <div class="mt-2">
                                    <img src="{{ $image_file->temporaryUrl() }}" alt="Vista previa"
                                         class="img-fluid rounded border" style="max-height: 220px;">
                                </div>
                            @endif
                        </div>

                        <div class="col-12">
                            <div class="form-text">TC usado (MVP): 3.80</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light-secondary" data-bs-dismiss="modal"
                            wire:click="closeModal('modalAddIncome')">Cerrar
                    </button>
                    <button type="button" class="btn btn-sm btn-light-primary" wire:click="save" wire:loading.attr="disabled">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm"></span>
                        <span wire:loading.remove wire:target="save">Guardar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @include('partials.image-lightbox')

</div>

@push('datepicker_js')
    <script>
        $( function() {
            var wire = @this;
            initLivewireDatepicker([
                ['#date_start', 'ui_date_start'],
                ['#date_end',   'ui_date_end'],
                ['#dateAdd',    'date'],
            ], wire);
        });
    </script>
@endpush


