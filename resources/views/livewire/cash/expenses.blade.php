{{-- resources/views/livewire/cash/expenses.blade.php --}}
@push('datepicker_css')
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://code.jquery.com/ui/1.14.1/jquery-ui.js"></script>
@endpush
<div class="container-fluid">

    {{-- Header --}}
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">EGRESOS</h4>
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
                    <a href="#" class="f-s-14">Egresos</a>
                </li>
            </ul>
        </div>
    </div>

    {{-- Flash alerts --}}
    @if(session('expense_success'))
        <div class="alert alert-success alert-dismissible fade show py-2 mb-2" role="alert">
            {{ session('expense_success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('expense_error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 mb-2" role="alert">
            {{ session('expense_error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Tabla --}}
    <div class="col-xl-12">
        <div class="card">

            <div class="card-body">
                {{-- GET nativo + historial propio (datalist/localStorage via data-search-history en custom.js):
                     Chrome clasifica estos campos como caja de busqueda y no guarda su historial de autofill.
                     El formulario queda fuera de la barra y la caja se le asocia con form="egresos-busqueda":
                     dentro de la barra la caja tiene que ser hija directa de la pieza (lupa y ✕), y Enter
                     sigue enviando solo la búsqueda (con las fechas ahí dentro ya no se enviaría). --}}
                <form id="egresos-busqueda" method="GET" action="{{ route('cash.expenses') }}" autocomplete="on">
                    <input type="hidden" name="filterType" value="{{ $filterType }}">
                    <input type="hidden" name="date_start" value="{{ $ui_date_start }}">
                    <input type="hidden" name="date_end" value="{{ $ui_date_end }}">
                </form>

                {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y
                     colores salen de public/assets/scss/app/_piezas.scss. --}}
                <x-filtros class="my-2">
                    <x-filtros.buscar-por id="egresos-buscar-por" wire:model.live="filterType"
                                          :opciones="[1 => 'A', 2 => 'Motivo', 3 => 'Usuario', 4 => 'Respons.']">
                        <input
                            type="search"
                            form="egresos-busqueda"
                            name="expense_search"
                            autocomplete="on"
                            list="expense_search_hist"
                            data-search-history="expense_search"
                            class="form-control form-control-sm"
                            placeholder="Buscar..."
                            aria-label="Buscar"
                            value="{{ $search }}"
                            wire:model="search">
                        <datalist id="expense_search_hist" wire:ignore></datalist>
                    </x-filtros.buscar-por>

                    <x-filtros.rango para="date_start">
                        <x-slot:desde>
                            <input type="text" id="date_start" class="form-control form-control-sm" aria-label="Desde" wire:ignore wire:model="ui_date_start">
                        </x-slot:desde>
                        <x-slot:hasta>
                            <input type="text" id="date_end" class="form-control form-control-sm" aria-label="Hasta" wire:ignore wire:model="ui_date_end">
                        </x-slot:hasta>
                    </x-filtros.rango>

                    <x-filtros.acciones>
                        <x-boton accion="buscar" wire:click="applyDate" />
                    </x-filtros.acciones>

                    <x-filtros.acciones lado="derecha">
                        <x-boton accion="nuevo" :href="route('cash.expenses.create')" />
                        <x-boton accion="excel" wire:click="export">Excel</x-boton>
                        <x-boton id="down" color="secondary" icono="chevron-down" solo-icono>Ir al final</x-boton>
                    </x-filtros.acciones>
                </x-filtros>
                @if(!empty($scopeLabels))
                    <div class="d-flex align-items-center gap-2 py-1" wire:key="egresos-filtro-reporte">
                        <span class="badge bg-info">
                            Filtrado desde reporte — {{ implode(' · ', $scopeLabels) }}
                        </span>
                        <button type="button" class="btn btn-sm btn-light py-0" wire:click="clearScopeFilters">
                            Quitar filtro <i class="ti ti-x f-s-12"></i>
                        </button>
                    </div>
                @endif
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
                            <th>T.Comp.</th>
                            <th>Respons.</th>
                            <th class="text-center">Img</th>
                        </tr>
                        </thead>

                        <tbody>


                        @forelse($expenses as $e)
                            <tr  wire:key="exp-{{ $e->id }}">
                                <td class="celda-acciones" data-label="Opciones">
                                    @can('update', $e)
                                        <a href="{{ route('cash.expenses.edit', $e->id) }}">
                                            <i class="ti ti-edit f-s-18 text-success" style="cursor:pointer"></i>
                                        </a>
                                    @endcan
                                </td>
                                <td class="celda-indice" data-label="Nº">{{ $expenses->firstItem() + $loop->index }}</td>
                                <td data-label="Fecha">{{ \Carbon\Carbon::parse($e->date)->format('d/m/Y') }}</td>
                                <td data-label="Usuario">{{ $e->user->username ?? '-' }}</td>
                                <td class="celda-titulo" data-label="A">{{ $e->reason }}</td>
                                <td class="celda-ancha celda-texto" data-label="Motivo">{{ $e->detail }}</td>
                                <td class="text-end celda-monto" data-label="S/">{{ number_format($e->total, 2) }}</td>
                                <td data-label="T.Comp.">{{ $e->document_type }}</td>
                                <td data-label="Respons.">{{ $e->in_charge }}</td>
                                <td class="text-center celda-acciones" data-label="Img">
                                    @if($e->images->isNotEmpty())
                                        @php
                                            $urls = $e->images->map(fn($i) => asset('storage/'.$i->image_path))->values();
                                        @endphp
                                        {{-- Botón (antes <span>): en la tarjeta del celular la celda de acciones solo
                                             muestra lo que es <a>/<button>; con el teclado también se alcanza. --}}
                                        <button type="button" class="boton-fotos border-0 p-0" aria-label="Ver fotos"
                                              x-data="{ urls: {{ json_encode($urls) }} }"
                                              style="cursor:pointer;position:relative;display:inline-block;"
                                              x-on:click="$dispatch('open-lightbox', { images: urls, index: 0 })">
                                            <i class="fa-solid fa-camera f-s-18 text-dark"></i>
                                            @if($e->images->count() > 1)
                                                <span class="badge bg-primary" style="position:absolute;top:-8px;right:-12px;font-size:9px;">{{ $e->images->count() }}</span>
                                            @endif
                                        </button>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr  wire:key="exp-1">
                                <td colspan="10" class="celda-vacia">Sin resultados para los filtros seleccionados.</td>
                            </tr>
                        @endforelse
                        </tbody>

                        <tfoot class="bg-primary">
                        <tr style="font-size: 1.3rem; color: #000 !important;">
                            <td colspan="6" class="text-end fw-bold" style="padding: 4px 8px !important;">Total General</td>
                            <td class="text-end fw-bold" style="padding: 4px 8px !important;">{{ number_format($totalGeneral ?? 0, 2) }}</td>
                            <td colspan="3"></td>
                        </tr>
                        </tfoot>
                    </table>

                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Crear / Editar --}}
    <div class="modal fade" id="modalExpense" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" wire:submit.prevent="save">
                <div class="modal-header">
                    <h5 class="modal-title">
                        {{ $editId ? 'Editar egreso' : 'Nuevo egreso' }}
                    </h5>
                    <button type="button" class="btn-close m-0 fs-5" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="form-label">Fecha</label>
                            <input type="date" class="form-control @error('date') is-invalid @enderror"
                                   wire:model.defer="date">
                            @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Tipo de egreso</label>
                            <select class="form-select @error('expenseKind') is-invalid @enderror"
                                    wire:model.live="expenseKind">
                                <option value="Otros">Otros</option>
                                <option value="Fijos">Fijos</option>
                            </select>
                            @error('expenseKind') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Campo A: depende de expenseKind --}}
                        <div class="col-md-4">
                            <label class="form-label">A</label>

                            @if($expenseKind === 'Fijos')
                                <select class="form-select @error('concept_id') is-invalid @enderror"
                                        wire:model.live="concept_id">
                                    <option value="">-- Seleccionar concepto --</option>
                                    @foreach($concepts as $c)
                                        <option value="{{ $c['id'] }}">{{ $c['name'] }}</option>
                                    @endforeach
                                </select>
                                @error('concept_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @else
                                <input type="text" class="form-control @error('reason_text') is-invalid @enderror"
                                       placeholder="Ej: Combustible, Servicio, etc."
                                       wire:model.defer="reason_text">
                                @error('reason_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @endif
                        </div>

                        <div class="col-md-8">
                            <label class="form-label">Motivo / Detalle</label>
                            <input type="text" class="form-control @error('detail') is-invalid @enderror"
                                   placeholder="Descripción breve"
                                   wire:model.defer="detail">
                            @error('detail') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Monto (S/)</label>
                            <input type="text" inputmode="decimal"
                                   name="expense_amount_inline" autocomplete="on"
                                   class="form-control @error('total') is-invalid @enderror"
                                   wire:model.defer="total">
                            @error('total') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">T. Comprobante</label>
                            <input type="text" class="form-control @error('document_type') is-invalid @enderror"
                                   placeholder="Factura, Boleta, etc."
                                   wire:model.defer="document_type">
                            @error('document_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Responsable</label>
                            <select class="form-select"  wire:model.defer="in_charge">
                                <option value="">-- Seleccionar responsable --</option>
                                @foreach($users as $i => $u)
                                    <option value="{{ $u }}">{{ $u }}</option>
                                @endforeach
                            </select>
                            @error('in_charge') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Comprobante (imagen)</label>
                            <input type="file" class="form-control" wire:model="image_file" accept="image/*">
                            @error('image_file') <div class="title-modules">{{ $message }}</div> @enderror

                            <div class="mt-2">
                                @if ($image_file)
                                    {{-- Vista previa temporal si el usuario selecciona nueva imagen --}}
                                    <img src="{{ $image_file->temporaryUrl() }}" alt="Vista previa" class="img-fluid rounded border" style="max-height: 220px;">
                                @else
                                    @php
                                        $p = $image_path;
                                        $exists = $p && \Illuminate\Support\Facades\Storage::disk('public')->exists($p);
                                        $url = $exists ? asset('storage/'.$p) : asset('images/placeholder-income.png');
                                    @endphp
                                    <img src="{{ $url }}" alt="Comprobante" class="img-fluid rounded border" style="max-height: 220px;">
                                @endif
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button class="btn btn-primary" type="submit">
                        Guardar
                    </button>
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">
                        Cerrar
                    </button>
                </div>
            </form>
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
            ], wire);
        });
    </script>
@endpush
