{{-- resources/views/livewire/cost-per-plate/index.blade.php --}}
<div class="container-fluid">
    <!-- Header -->
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">LISTADO GENERAL DE COSTO POR PLACA</h4>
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
                    <a href="#" class="f-s-14">Costo por placa</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="row table-section">
        <!-- Tabla -->
        <div class="col-xl-12">
            <div class="card shadow-sm">

                <div class="card-body pb-2">
                    {{-- Barra común (components/filtros), aquí solo con los botones: Generar es el «Nuevo» de
                         esta pantalla (crea los costos del mes). --}}
                    <x-filtros class="my-2">
                        <x-filtros.acciones lado="derecha">
                            @hasanyrole('director')
                            <x-boton accion="nuevo" icono="square-rounded-plus" wire:click="questionGenerate">Generar</x-boton>
                            @endhasanyrole

                            <x-boton accion="excel" wire:click="export" />

                            <x-boton id="down" color="secondary" icono="chevron-down" solo-icono>Bajar</x-boton>
                        </x-filtros.acciones>
                    </x-filtros>

                    {{-- En el celular cada fila es una tarjeta (tabla-tarjetas, app/adaptable/_base.scss). --}}
                    <div class="table-responsive tableFixHead">
                        <table class="table table-bordered table-striped table-hover tabla-tarjetas">
                            <thead class="bg-primary">
                            <tr>
                                <th>Nº</th>
                                <th class="d-none d-md-table-cell">M</th>
                                <th>Mes</th>
                                <th>Año</th>
                                <th>Placas</th>
                                <th>S/</th>
                                <th class="ancho-10"></th>
                            </tr>
                            </thead>

                            <tbody>
                            @php
                                $years = $result->pluck('year')->unique()->sort()->reverse()->values();
                                $yearColors = [];
                                foreach ($years as $i => $y) {
                                    $yearColors[$y] = $i % 2 === 0 ? '#000' : 'red';
                                }
                            @endphp
                            @forelse($result as $item)
                                <tr>
                                    <td class="celda-indice">{{ $loop->iteration }}</td>
                                    <td class="d-none d-md-table-cell" style="color: {{ $yearColors[$item->year] ?? '#000' }}; font-weight:bold;">{{ str_pad($item->month, 2, '0', STR_PAD_LEFT) }}</td>
                                    <td class="celda-titulo">{{ ucfirst(\Carbon\Carbon::create(null, $item->month, 1)->locale('es')->translatedFormat('F')) }}</td>
                                    <td data-label="Año" style="color: {{ $yearColors[$item->year] ?? '#000' }}; font-weight:bold;">{{ $item->year }}</td>
                                    <td data-label="Placas">{{ number_format($item->plates) }}</td>
                                    <td data-label="S/">{{ number_format($item->amount, 2) }}</td>
                                    {{-- El lápiz va en un <button> (antes era el <i> con el wire:click): así la tarjeta del
                                         celular lo muestra como botón para el dedo; en la tabla se ve igual. --}}
                                    <td class="celda-acciones">
                                        <button type="button" class="boton-lapiz border-0 bg-transparent p-0" title="Editar" aria-label="Editar"
                                                wire:click="openDetail({{ $item->year }}, {{ $item->month }})">
                                            <i class="ti ti-edit f-s-18 text-success"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="celda-vacia py-4 text-muted" colspan="7">No se encontraron resultados</td>
                                </tr>
                            @endforelse
                            </tbody>

                            <tfoot class="bg-primary">
                            {{-- Siete celdas, como las columnas: con seis, el total de placas caía bajo «Año» y el
                                 importe bajo «Placas». --}}
                            <tr>
                                <td></td>
                                <td>TOTAL</td>
                                <td></td>
                                <td></td>
                                <td data-label="Placas">
                                    {{ number_format(collect($result)->sum('plates')) }}
                                </td>
                                <td data-label="S/">
                                    {{ number_format(collect($result)->sum('amount'), 2) }}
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
