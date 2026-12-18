<div class="container-fluid">
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">LISTADO DE SUCURSALES</h4>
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
                    <a href="#" class="f-s-14">Sucursales</a>
                </li>
            </ul>
        </div>
    </div>

    @if(session('headquarter_success'))
        <div class="alert alert-success alert-dismissible fade show py-2 mb-2" role="alert">
            {{ session('headquarter_success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('headquarter_error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 mb-2" role="alert">
            {{ session('headquarter_error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row table-section">
        <div class="col-xl-12">
            <div class="card shadow-sm">
                <div class="card-body pb-2">
                    {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y
                         colores salen de public/assets/scss/app/_piezas.scss. --}}
                    <x-filtros class="my-2">
                        <x-filtros.busqueda para="sedes-buscar">
                            <input id="sedes-buscar" type="search"
                                   class="form-control form-control-sm"
                                   placeholder="Buscar por nombre"
                                   wire:model="search">
                        </x-filtros.busqueda>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" wire:click="$refresh" />
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            @hasanyrole('director|gerente|administrador')
                            <x-boton accion="nuevo" :href="route('settings.headquarters.create')" target="_blank" />
                            @endhasanyrole

                            <x-boton accion="excel" wire:click="export" />
                        </x-filtros.acciones>
                    </x-filtros>

                    {{-- En el celular cada fila es una tarjeta (tabla-tarjetas, app/adaptable/_base.scss). --}}
                    <div class="table-responsive tableFixHead">
                        <table class="table table-bordered table-striped table-hover tabla-tarjetas">
                            <thead class="bg-primary">
                            <tr>
                                <th>#</th>
                                <th>Nombre</th>
                                <th>Usuarios</th>
                                <th>Estado</th>
                                @hasanyrole('director')
                                <th></th>
                                @endhasanyrole
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($headquarters as $hq)
                                <tr>
                                    <td class="celda-indice">{{ $loop->iteration }}</td>
                                    <td class="celda-titulo">{{ $hq->name }}</td>
                                    <td class="celda-ancha" data-label="Usuarios">{{ $hq->activeUsers->pluck('username')->implode(', ') ?: '—' }}</td>
                                    <td data-label="Estado">
                                        <span class="badge {{ $hq->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $hq->status === 'active' ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </td>
                                    @hasanyrole('director')
                                    <td class="celda-acciones">
                                        <a href="{{ route('settings.headquarters.edit', $hq->id) }}">
                                            <i class="ti ti-edit f-s-18 text-success" style="cursor:pointer"></i>
                                        </a>
                                    </td>
                                        @endhasanyrole
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="celda-vacia py-4 text-muted">No se encontraron resultados</td>
                                </tr>
                            @endforelse
                            </tbody>
                            <tfoot class="bg-primary">
                            <tr>
                                <td></td>
                                <td></td>
                                <td class="text-start">TOTAL</td>
                                <td></td>
                                <td colspan="2" class="num">{{ $headquarters->count() }}</td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
