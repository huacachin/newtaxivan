{{-- resources/views/livewire/reports/report-stats.blade.php --}}
@push('styles')
    <style>
        .sunday { background-color: #ef4444 !important; color:#fff !important; }
        .num-val { color: #3e9281 !important; }
        .num-total { color: #000 !important; }
    </style>
@endpush

<div class="container-fluid">
    {{-- Header --}}
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">REPORTE ESTADÍSTICO DE PAGO – {{$this->monthName()}} {{$year}}</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-currency-dollar f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2"><span class="d-none d-md-block">Pagos</span></a>
                </li>
                <li class="d-flex active"><a href="#" class="f-s-14">Estadístico</a></li>
            </ul>
        </div>
    </div>

    <div class="row table-section">

        {{-- Tabla --}}
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header">

                    {{-- Barra de filtros común (components/filtros) --}}
                    <x-filtros>
                        <x-filtros.campo etiqueta="Mes" tipo="corto" para="pagos-estadistica-mes">
                            <select id="pagos-estadistica-mes" class="form-select form-select-sm" wire:model="month">
                                @foreach($months as $mVal => $mName)
                                    <option value="{{ $mVal }}">{{ $mName }}</option>
                                @endforeach
                            </select>
                        </x-filtros.campo>

                        <x-filtros.campo etiqueta="Año" tipo="corto" para="pagos-estadistica-anio">
                            <select id="pagos-estadistica-anio" class="form-select form-select-sm" wire:model="year">
                                @foreach($years as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>
                        </x-filtros.campo>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" wire:click="$refresh" />
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            <x-boton color="secondary" icono="arrow-back-up" :href="route('payments.index')">Regresar</x-boton>
                            <x-boton accion="excel" href="#" wire:click.prevent="export" />
                        </x-filtros.acciones>
                    </x-filtros>

                </div>
                <div class="card-body pb-2">


                    @php $days = range(1, $daysInMonth); @endphp

                    {{-- Sin el min-width de 1800 px que tenía la tabla: era para que no la aplastara el
                         partido de celdas de antes (que ya no existe) y la hacía desplazarse aun a 1920 px.
                         Las celdas van en una línea; la tabla mide lo que su contenido y se desplaza en su
                         caja solo si no cabe. Controlador y sede van con rowspan: sin columna fija. --}}
                    <div class="table-responsive" style="overflow-x:auto;-webkit-overflow-scrolling:touch;max-width:100%">
                        <table class="table table-bordered table-striped table-hover" style="white-space:nowrap">
                            <thead class="bg-primary">
                            <tr>
                                <th>CONTROL.</th>
                                <th colspan="2">PARADERO</th>
                                @foreach($days as $d)
                                    @php
                                        $date = \Carbon\Carbon::create($year, $month, $d);
                                        $isSun = $date->isSunday();
                                    @endphp
                                    <th class="@if($isSun) sunday @endif">{{ $d }}</th>
                                @endforeach
                                <th>Total</th>
                            </tr>
                            </thead>

                            <tbody>
                            @forelse($rows as $controller => $byHq)
                                @php
                                    $rowspan = max(1, count($byHq) * 3);
                                    $printController = true;
                                @endphp

                                @foreach($byHq as $hqName => $blocks)
                                    {{-- PAGO --}}
                                    <tr>
                                        @if($printController)
                                            <td rowspan="{{ $rowspan }}" class="fw-semibold bg-primary text-white">{{ $controller }}</td>
                                            @php $printController = false; @endphp
                                        @endif

                                        <td rowspan="3" class="fw-semibold bg-primary text-white">{{ $hqName }}</td>
                                        <td class="fw-semibold bg-primary text-white">Pago</td>

                                        @foreach($days as $d)
                                            @php
                                                $v = (float)($blocks['PAGO']['days'][$d] ?? 0);
                                                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                                            @endphp
                                            <td class="num-val">
                                                @if($v > 0)
                                                    <a href="{{ route('payments.index', ['q' => $controller, 'filter' => '2', 'from' => $dateStr, 'to' => $dateStr, 'type' => 'PAGO']) }}" target="_blank">{{ number_format($v, 2) }}</a>
                                                @endif
                                            </td>
                                        @endforeach
                                        @php $vt = (float)$blocks['PAGO']['total']; @endphp
                                        <td class="num-total fw-semibold">{{ $vt > 0 ? number_format($vt, 2) : '' }}</td>
                                    </tr>

                                    {{-- RETRASO --}}
                                    <tr>
                                        <td class="fw-semibold bg-primary text-white">Retraso</td>
                                        @foreach($days as $d)
                                            @php
                                                $v = (float)($blocks['RETRASO']['days'][$d] ?? 0);
                                                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                                            @endphp
                                            <td class="num-val">
                                                @if($v > 0)
                                                    <a href="{{ route('payments.index', ['q' => $controller, 'filter' => '2', 'from' => $dateStr, 'to' => $dateStr, 'type' => 'RETRASO']) }}" target="_blank">{{ number_format($v, 2) }}</a>
                                                @endif
                                            </td>
                                        @endforeach
                                        @php $vt = (float)$blocks['RETRASO']['total']; @endphp
                                        <td class="num-total fw-semibold">{{ $vt > 0 ? number_format($vt, 2) : '' }}</td>
                                    </tr>

                                    {{-- DEUDA --}}
                                    <tr>
                                        <td class="fw-semibold bg-primary text-white">Deuda</td>
                                        @foreach($days as $d)
                                            @php
                                                $v = (float)($blocks['DEUDA']['days'][$d] ?? 0);
                                                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                                            @endphp
                                            <td class="num-val">
                                                @if($v > 0)
                                                    <a href="{{ route('payments.index', ['q' => $controller, 'filter' => '2', 'from' => $dateStr, 'to' => $dateStr, 'type' => 'DEUDA']) }}" target="_blank">{{ number_format($v, 2) }}</a>
                                                @endif
                                            </td>
                                        @endforeach
                                        @php $vt = (float)$blocks['DEUDA']['total']; @endphp
                                        <td class="num-total fw-semibold">{{ $vt > 0 ? number_format($vt, 2) : '' }}</td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="{{ 3 + $daysInMonth + 1 }}" class="py-4 text-muted">Sin datos para el mes seleccionado.</td>
                                </tr>
                            @endforelse
                            </tbody>

                            <tfoot class="fw-semibold bg-primary">
                            <tr>
                                <td colspan="3">TOTAL GENERAL</td>
                                @foreach($days as $d)
                                    @php $v = (float)($totalsPerDay[$d] ?? 0); @endphp
                                    <td class="num-total">{{ $v > 0 ? number_format($v, 2) : '' }}</td>
                                @endforeach
                                @php $v = (float)$grandTotal; @endphp
                                <td class="num-total">{{ $v > 0 ? number_format($v, 2) : '' }}</td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                    <small class="text-muted">
                        * Cómputo por día usando <code>date_register</code> (PAGO/RETRASO/DEUDA). Domingos resaltados para referencia visual.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>
