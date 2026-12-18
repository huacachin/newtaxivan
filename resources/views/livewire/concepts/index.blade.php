{{-- resources/views/livewire/concepts/index.blade.php --}}
<div class="container-fluid">
    <!-- Header -->
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">LISTADO GENERAL DE CONCEPTOS</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-settings f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2">
                        <span class="d-none d-md-block">Configuración</span>
                    </a>
                </li>
                <li class="d-flex active">
                    <a href="#" class="f-s-14">Conceptos</a>
                </li>
            </ul>
        </div>
    </div>

    {{-- Flash alerts --}}
    @if(session('concept_success'))
        <div class="alert alert-success alert-dismissible fade show py-2 mb-2" role="alert">
            {{ session('concept_success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('concept_error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 mb-2" role="alert">
            {{ session('concept_error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row table-section">

        <!-- Tabla -->
        <div class="col-xl-12">
            <div class="card shadow-sm">

                <div class="card-body pb-2">

                    {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y
                         colores salen de public/assets/scss/app/_piezas.scss. --}}
                    <x-filtros class="my-2">
                        <x-filtros.busqueda para="conceptos-buscar">
                            <input id="conceptos-buscar" type="search"
                                   class="form-control form-control-sm"
                                   placeholder="Buscar por nombre"
                                   wire:model="search">
                        </x-filtros.busqueda>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" wire:click="$refresh" />
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            @hasanyrole('director|gerente|administrador')
                            <x-boton accion="nuevo" :href="route('settings.concepts.create')" target="_blank" />
                            @endhasanyrole

                            <x-boton accion="excel" wire:click="export" />
                        </x-filtros.acciones>
                    </x-filtros>

                    {{-- En el celular cada fila es una tarjeta (tabla-tarjetas, app/adaptable/_base.scss). --}}
                    <div class="table-responsive tableFixHead">
                        <table class="table table-bordered table-striped table-hover tabla-tarjetas">
                            <thead class="bg-primary">
                            <tr>
                                <th>Nº</th>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th></th>
                            </tr>
                            </thead>

                            <tbody>
                            @if($concepts->count() > 0)
                                @foreach($concepts as $concept)
                                    <tr>
                                        <td class="celda-indice">{{ $loop->iteration }}</td>
                                        <td class="celda-titulo">{{ $concept->name }}</td>
                                        <td data-label="Tipo">{{ ucfirst($concept->type) }}</td>
                                        <td class="celda-acciones">
                                            @hasanyrole('director')
                                            <a href="{{ route('settings.concepts.edit', $concept->id) }}">
                                                <i class="ti ti-edit f-s-18 text-success" style="cursor:pointer"></i>
                                            </a>
                                            @endhasanyrole
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="celda-vacia py-4 text-muted" colspan="5">No se encontraron resultados
                                    </td>
                                </tr>
                            @endif
                            </tbody>

                            <tfoot class="bg-primary">
                            <tr>
                                <td class="sticky-col"></td>
                                <td class="text-start">TOTAL</td>
                                <td class="sticky-col-2"></td>
                                <td colspan="2" class="num">{{ number_format($concepts->count()) }}</td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
