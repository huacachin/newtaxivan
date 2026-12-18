<div class="container-fluid">

    <style>
        .sunday { background: #ff0000 !important; color: #fff !important; }
        .cell-paid { background: green !important; color: #fff; font-weight: 600; }
        .cell-zero { background: #ff0000 !important; }
        .cell-sunday { background: #fff !important; }
        #mitabla { border-spacing: 1px !important; border-collapse: separate !important; }
        #mitabla td, #mitabla th { padding: 3px !important; line-height: 1.6; }
    </style>

    {{-- Encabezado --}}
    <div class="row align-items-center mb-3">
        <div class="col-sm-6">
            <h4 class="main-title mb-0 title-modules">
                REPORTE DIARIO DE PAGO {{ mb_strtoupper(\Carbon\Carbon::create($year,$month,1)->translatedFormat('F Y'), 'UTF-8') }}
            </h4>
        </div>
        <div class="col-sm-6 mt-2 mt-sm-0">
            <ul class="breadcrumb breadcrumb-start float-sm-end mb-0">
                <li class="d-flex">
                    <i class="ti ti-cash f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2">
                        <span class="d-none d-md-block">Pagos</span>
                    </a>
                </li>
                <li class="d-flex active">
                    <a href="#" class="f-s-14">Reporte diario</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="row table-section">
        {{-- Tabla --}}
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body" style="overflow-x:auto">
                    {{-- Barra de filtros común (components/filtros) --}}
                    <x-filtros class="mb-2">
                        <x-filtros.campo etiqueta="Año" tipo="corto" para="pagos-diario-anio">
                            <select id="pagos-diario-anio" class="form-select form-select-sm" wire:model="year">
                                @foreach($years as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>
                        </x-filtros.campo>

                        <x-filtros.campo etiqueta="Mes" tipo="corto" para="pagos-diario-mes">
                            <select id="pagos-diario-mes" class="form-select form-select-sm" wire:model="month">
                                @foreach($months as $mVal => $mName)
                                    <option value="{{ $mVal }}">{{ $mName }}</option>
                                @endforeach
                            </select>
                        </x-filtros.campo>

                        <x-filtros.campo etiqueta="Modo" tipo="corto" para="pagos-diario-modo">
                            <select id="pagos-diario-modo" class="form-select form-select-sm" wire:model="mode">
                                <option value="Pago">Pago</option>
                                <option value="Caja">Caja</option>
                            </select>
                        </x-filtros.campo>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" wire:click="$refresh" />
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            <x-boton color="secondary" icono="arrow-back-up" :href="route('payments.index')">Regresar</x-boton>
                            <x-boton accion="excel" href="#" wire:click.prevent="export" />
                            <x-boton id="down" color="secondary" icono="chevron-down" solo-icono>Bajar</x-boton>
                        </x-filtros.acciones>
                    </x-filtros>

                    @php
                        $days = range(1, $daysInMonth);
                        // Columnas:
                        // 3 (item, placa, cond) + días + 2 (Total Pagos: días + S/)
                        $baseCols  = 3 + $daysInMonth + 2;
                        // En modo Pago: +2 (Deuda) +2 (Deuda Real) => 4
                        $extraCols = ($mode === 'Pago') ? 4 : 0;
                        $totalCols = $baseCols + $extraCols;
                    @endphp

                    {{-- Sin el min-width de 1800 px que tenía la tabla: era para que no la aplastara el
                         partido de celdas de antes (que ya no existe) y la hacía desplazarse aun a 1920 px.
                         Las celdas van en una línea; la tabla mide lo que su contenido y se desplaza en su
                         caja. La placa queda fija al desplazar (celda-placa-fija, en el parcial del módulo). --}}
                    <div class="table-responsive" style="overflow-x:auto;-webkit-overflow-scrolling:touch;max-width:100%">
                        <table id="mitabla" class="table table-bordered table-hover" style="white-space:nowrap">
                            <thead class="bg-primary text-white">
                            {{-- Fila 1 de encabezados (agrupadores) --}}
                            <tr>
                                <th rowspan="2">Nº</th>
                                <th rowspan="2" class="celda-placa-fija">Placa</th>
                                <th rowspan="2">Cond.</th>

                                @foreach($days as $d)
                                    @php
                                        $date = \Carbon\Carbon::create($year, $month, $d);
                                        $isSun = $date->isSunday();
                                    @endphp
                                    <th rowspan="2" class="{{ $isSun ? 'sunday' : '' }}">
                                        {{ $d }}
                                    </th>
                                @endforeach

                                <th colspan="2">TOTAL PAGOS</th>

                                @if($mode === 'Pago')
                                    <th colspan="2">TOTAL DEUDA</th>
                                    <th colspan="2">TOTAL D. REAL</th>
                                @endif
                            </tr>

                            {{-- Fila 2 de encabezados (subcolumnas) --}}
                            <tr>
                                <th>Días</th>
                                <th>S/</th>

                                @if($mode === 'Pago')
                                    <th>Días</th>
                                    <th>S/</th>
                                    <th>Días</th>
                                    <th>S/</th>
                                @endif
                            </tr>
                            </thead>

                            <tbody>
                            @php $i=0; @endphp
                            @forelse($rows as $vid => $r)
                                @php
                                    $i++;
                                    $isLegacy = $vid < 0;
                                    $cond = strtoupper($r['cond'] ?? '');
                                    $condClass = 'cond-badge ';
                                    if (str_starts_with($cond, 'EX')) {
                                        $condClass .= 'cond-EX';
                                    } elseif ($cond === 'GN') {
                                        $condClass .= 'cond-GN';
                                    } elseif ($cond === 'DT') {
                                        $condClass .= 'cond-DT';
                                    }
                                @endphp
                                <tr>
                                    <td style="background:#D0CECE">{{ $i }}</td>
                                    <td class="celda-placa-fija" style="background:#D0CECE">
                                        @if($isLegacy)
                                            <span style="color:red;font-weight:bold;" data-bs-toggle="tooltip" data-bs-placement="top" title="Cesado">{{ $r['plate'] }}</span>
                                        @else
                                            {{ $r['plate'] }}
                                            @if(! empty($r['retired']))
                                                <span class="badge" style="background:#475569;color:#fff;font-weight:600" title="Dada de baja: se muestran sus pagos del mes y su deuda cuenta solo hasta la baja">{{ $r['retired'] }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td style="background:#D0CECE">
                                        <span class="{{ $condClass }}">{{ $cond ?: '-' }}</span>
                                    </td>

                                    @foreach($days as $d)
                                        @php
                                            $val = (float)($r['days'][$d] ?? 0);
                                            $isSunday = \Carbon\Carbon::create($year, $month, $d)->isSunday();
                                            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                                        @endphp
                                        <td class="{{ $isSunday ? 'cell-sunday' : ($val > 0 ? 'cell-paid' : 'cell-zero') }} text-end">
                                            @if(!$isSunday && $val > 0)
                                                <a href="{{ route('payments.index', ['q' => $r['plate'], 'filter' => '1', 'from' => $dateStr, 'to' => $dateStr]) }}" target="_blank" style="color:white">{{ number_format($val, 2) }}</a>
                                            @endif
                                        </td>
                                    @endforeach

                                    {{-- TOTAL PAGOS --}}
                                    <td style="background:#D0CECE">{{ number_format($r['days_paid']) }}</td>
                                    <td style="background:#D0CECE">{{ number_format($r['total'], 2) }}</td>

                                    @if($mode === 'Pago')
                                        {{-- TOTAL DEUDA --}}
                                        <td style="background:#D0CECE">{{ number_format($r['debt_days']) }}</td>
                                        <td style="background:#D0CECE">{{ number_format($r['debt_amount'], 2) }}</td>

                                        {{-- TOTAL D. REAL --}}
                                        <td style="background:#D0CECE">{{ number_format($r['real_debt_days']) }}</td>
                                        <td style="background:#D0CECE">{{ number_format($r['real_debt_amount'], 2) }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $totalCols }}">
                                        Sin datos para el mes seleccionado.
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>

                            <tfoot class="bg-primary fw-semibold text-white">
                            <tr>
                                <td colspan="3">Totales por día (S/)</td>

                                @foreach($days as $d)
                                    <td>{{ number_format($totalsPerDay[$d] ?? 0, 2) }}</td>
                                @endforeach

                                {{-- TOTAL PAGOS --}}
                                <td>{{ number_format($sumDaysPaid) }}</td>
                                <td>{{ number_format($grandTotal, 2) }}</td>

                                @if($mode === 'Pago')
                                    {{-- TOTAL DEUDA --}}
                                    <td>{{ number_format($sumDebtDays) }}</td>
                                    <td>{{ number_format($sumDebtAmount, 2) }}</td>

                                    {{-- TOTAL D. REAL --}}
                                    <td>{{ number_format($sumRealDebtDays) }}</td>
                                    <td>{{ number_format($sumRealDebtAmount, 2) }}</td>
                                @endif
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                    <small class="text-muted">
                        * Días Pag. cuenta PAGO/RETRASO ({{ $mode === 'Pago' ? 'date_payment' : 'date_register' }}) excluyendo domingos.<br>
                        * TOTAL PAGOS muestra días trabajados y monto del mes.<br>
                        * TOTAL DEUDA y TOTAL D. REAL muestran días y montos según las reglas de condición (EX, GN, DT, etc.).<br>
                        * Domingos resaltados en rojo no computan para deuda ni días pagados.<br>
                        * BAJA dd/mm: placa dada de baja ese día. Sale al final con sus pagos del mes; su deuda cuenta solo los días anteriores a la baja.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>
