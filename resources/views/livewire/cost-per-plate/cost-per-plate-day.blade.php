{{-- resources/views/livewire/cost-per-plate/days.blade.php --}}
<div class="container-fluid">
    <!-- Header -->
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">INGRESO</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-settings f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2"><span class="d-none d-md-block">Configuración</span></a>
                </li>
                <li class="d-flex active">
                    <a href="#" class="f-s-14">Costo por placa</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="row table-section">
        <!-- Tabla -->
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body pb-2">

                    <h5 class="my-2"> Fecha: {{ $now->format('d/m/Y') }} </h5>

                    {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y
                         colores salen de public/assets/scss/app/_piezas.scss. --}}
                    <x-filtros class="my-2">
                        <x-filtros.busqueda etiqueta="Placa" tipo="medio" para="costos-dia-placa">
                            <input id="costos-dia-placa" type="text"
                                   class="form-control form-control-sm"
                                   placeholder="Buscar por placa"
                                   wire:model="plate">
                        </x-filtros.busqueda>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" wire:click="$refresh" />
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            <x-boton accion="excel" wire:click="export" />

                            <x-boton color="secondary" icono="arrow-back-up" wire:click="goBack">Regresar</x-boton>

                            <x-boton id="down" color="secondary" icono="chevron-down" solo-icono>Bajar</x-boton>
                        </x-filtros.acciones>
                    </x-filtros>

                    {{-- En el celular cada fila es una tarjeta (tabla-tarjetas, app/adaptable/_base.scss). --}}
                    <div class="table-responsive tableFixHead">
                        <table class="table table-bordered table-striped table-hover tabla-tarjetas">
                            <thead class="bg-primary">
                            <tr>
                                <th>Nº</th>
                                <th>Mes</th>
                                <th>Año</th>
                                <th>Placa</th>
                                <th>S/ ({{ $now->format('d/m/Y') }})</th>
                                <th class="ancho-10"></th>
                            </tr>
                            </thead>

                            <tbody>
                            @if($result->count() > 0)
                                @foreach($result as $item)
                                    <tr>
                                        <td class="celda-indice">{{ $loop->iteration }}</td>
                                        <td data-label="Mes">{{ ucfirst(\Carbon\Carbon::create(null, $item->month, 1)->locale('es')->translatedFormat('F')) }}</td>
                                        <td data-label="Año">{{ $item->year }}</td>
                                        <td class="celda-titulo">{{ $item->plate }}</td>
                                        <td class="celda-monto" data-label="S/">{{ number_format($item->amount, 2) }}</td>
                                        {{-- El lápiz va en un <button> (antes era el <i> con el wire:click): así la tarjeta del
                                             celular lo muestra como botón para el dedo; en la tabla se ve igual. --}}
                                        <td class="celda-acciones">
                                            <button type="button" class="boton-lapiz border-0 bg-transparent p-0" title="Editar" aria-label="Editar"
                                                    wire:click="openCalendar('{{ $item->plate }}', {{ $item->year }}, {{ $item->month }})">
                                                <i class="ti ti-edit f-s-18 text-success"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="6" class="celda-vacia py-4 text-muted">No se encontraron resultados</td>
                                </tr>
                            @endif
                            </tbody>

                            <tfoot class="bg-primary">
                            <tr>
                                <td></td>
                                <td>TOTAL</td>
                                <td></td>
                                <td>
                                    {{-- cantidad de registros (placas listadas) --}}
                                    {{ $result->count() }} registro{{ $result->count() === 1 ? '' : 's' }}
                                </td>
                                <td class="num">
                                    {{ number_format($result->sum('amount'), 2) }}
                                </td>
                                <td></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
