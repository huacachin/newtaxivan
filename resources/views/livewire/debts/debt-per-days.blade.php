

@push('styles')
    <style>
        .sun-head{ background:#ef4444 !important; color:#fff !important; }
        .sun-col{  background:#fee2e2 !important; }
        .day-val{ color:#ef4444 !important; }
        .total-val{ color:#000 !important; }
    </style>
@endpush

@php
    $monthName = \Illuminate\Support\Str::upper(
        \Carbon\Carbon::create($year, $month, 1)->translatedFormat('F')
    );

    $years  = range(now()->year-10, now()->year+1);
@endphp


<div class="container-fluid">

    {{-- Header --}}
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">REPORTE DE RETRASOS DEL MES DE {{$monthName}} DEL {{$year}}</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-settings f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2"><span class="d-none d-md-block">Caja</span></a>
                </li>
                <li class="d-flex active"><a href="#" class="f-s-14">Deuda por días</a></li>
            </ul>
        </div>
    </div>

    <div class="row table-section">

        {{-- Tabla --}}
        <div class="col-xl-12">
            <div class="card">

                <div class="card-body">

                    {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y
                         colores salen de public/assets/scss/app/_piezas.scss. --}}
                    <x-filtros class="my-2">
                        <x-filtros.campo etiqueta="Mes" tipo="corto" para="retrasos-mes">
                            <select id="retrasos-mes" class="form-select form-select-sm" wire:model="month">
                                @foreach($months as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </x-filtros.campo>

                        <x-filtros.campo etiqueta="Año" tipo="corto" para="retrasos-anio">
                            <select id="retrasos-anio" class="form-select form-select-sm" wire:model="year">
                                @foreach($years as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>
                        </x-filtros.campo>

                        <x-filtros.campo etiqueta="Condición" tipo="corto" para="retrasos-condicion">
                            <select id="retrasos-condicion" class="form-select form-select-sm" wire:model="condition">
                                <option value="">Todas</option>
                                <option value="DT">DT</option>
                                <option value="GN">GN</option>
                                <option value="EX">EX</option>
                                <option value="EX5">EX5</option>
                            </select>
                        </x-filtros.campo>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" wire:click="$refresh" />
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            {{-- Segundo Excel (el detalle): el mismo verde, solo en contorno (_piezas.scss) --}}
                            <x-boton color="outline-success" icono="file-description" wire:click="exportDetail">E. detalle</x-boton>
                            <x-boton accion="excel" wire:click="exportSummary" />
                            <x-boton id="down" color="secondary" icono="chevron-down" solo-icono>Bajar</x-boton>
                        </x-filtros.acciones>
                    </x-filtros>

                    {{-- Matriz ancha: se desplaza dentro de su caja (la que ya tenía) con el N.° fijo a la
                         izquierda (tabla-fija-1). --}}
                    <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;max-width:100%">
                        <table class="table table-bordered table-hover tabla-fija-1" style="min-width:1800px;white-space:nowrap">
                            <thead class="bg-primary">
                            <tr>
                                <th>Nº</th>
                                <th>COD</th>
                                <th>PLACA</th>
                                <th>CONDICIÓN</th>

                                @foreach($days as $d)
                                    <th class="{{ $d['isSunday'] ? 'sun-head' : '' }}">{{ $d['n'] }}</th>
                                @endforeach

                                <th>PAGOS (D)</th>
                                <th>PAGOS (S/)</th>
                                <th>DEUDA (D)</th>
                                <th>DEUDA (S/)</th>
                            </tr>
                            </thead>

                            <tbody>
                            @foreach($rows as $r)
                                <tr>
                                    <td>{{ $r['item'] }}</td>
                                    <td>{{ $r['cod'] }}</td>
                                    <td class="sticky-col-2">
                                        @if(!empty($r['is_legacy']))
                                            <strong style="color:red;" data-bs-toggle="tooltip" title="Cesado">{{ $r['plate'] }}</strong>
                                        @else
                                            <strong>{{ $r['plate'] }}</strong>
                                            @if(! empty($r['retired']))
                                                <span class="badge" style="background:#475569;color:#fff;font-weight:600" title="Dada de baja: se muestra lo de antes de la baja">{{ $r['retired'] }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td>{{ $r['condition'] }}</td>

                                    @foreach($r['cells'] as $i => $c)
                                        <td class="{{ 'cell-' . ($c['class'] ?? '') }} {{ $days[$i]['isSunday'] ? 'sun-col' : '' }} {{ is_numeric(str_replace(',', '', $c['txt'] ?? '')) ? 'day-val' : '' }}">
                                            <a href="{{ route('departures.by-debt', ['plate' => $r['plate'], 'date' => $days[$i]['d']]) }}"
                                               target="_blank"
                                               style="text-decoration:none; color:inherit;">
                                                {{ $c['txt'] }}
                                            </a>
                                        </td>
                                    @endforeach

                                    <td class="total-val"><strong>{{ $r['paid_days'] }}</strong></td>
                                    <td class="total-val"><strong>{{ number_format($r['paid_amount'], 2) }}</strong></td>
                                    <td class="total-val"><strong>{{ $r['debt_days'] }}</strong></td>
                                    <td class="total-val"><strong>{{ number_format($r['debt_amount'], 2) }}</strong></td>
                                </tr>
                            @endforeach
                            </tbody>

                            <tfoot class="bg-primary" >
                            <tr>
                                <td></td>
                                <td></td>
                                <td colspan="2">TOTAL</td>

                                @foreach($days as $d)
                                    <td>{{ number_format($dayTotals[$d['d']]['paid_amount'] ?? 0, 2) }}</td>
                                @endforeach

                                <td>{{ $summary['paid_days'] ?? 0 }}</td>
                                <td>{{ number_format($summary['paid_amount'] ?? 0, 2) }}</td>
                                <td>{{ $summary['debt_days'] ?? 0 }}</td>
                                <td>{{ number_format($summary['debt_amount'] ?? 0, 2) }}</td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-2 small text-muted">
                        <div>En el pie por día se muestra la <b>suma de costos del día (S/)</b> de todos los vehículos que pagaron (P) ese día.</div>
                        <div>Domingos resaltados en rojo; “DEUDA (D)” cuenta celdas con #salidas y sin pago.</div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
