
<div class="container-fluid">

    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">REPORTE GENERAL</h4>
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
                    <a href="#" class="f-s-14">Reporte General</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="row">

        {{-- ===== Table ===== --}}
        <div class="col-xl-12">
            <div class="card">

                <div class="card-body">
                    {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y
                         colores salen de public/assets/scss/app/_piezas.scss. --}}
                    <x-filtros class="my-2">
                        <x-filtros.campo etiqueta="Mes" tipo="corto" para="reporte-general-mes">
                            <select id="reporte-general-mes" wire:model="month" class="form-select form-select-sm">
                                @for($m=1;$m<=12;$m++)
                                    <option value="{{ $m }}">
                                        {{ \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::create(null, $m, 1)->locale('es')->translatedFormat('F')) }}
                                    </option>
                                @endfor
                            </select>
                        </x-filtros.campo>

                        <x-filtros.campo etiqueta="Año" tipo="corto" para="reporte-general-anio">
                            <select id="reporte-general-anio" wire:model="year" class="form-select form-select-sm">
                                @for($y=now()->year-5;$y<=now()->year+1;$y++)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </x-filtros.campo>

                        <x-filtros.acciones>
                            <x-boton accion="buscar" icono="refresh" wire:click="$refresh">Actualizar</x-boton>
                        </x-filtros.acciones>

                        <x-filtros.acciones lado="derecha">
                            <x-boton accion="excel" wire:click="export" />
                            <x-boton id="down" color="secondary" icono="chevron-down" solo-icono>Ir al final</x-boton>
                        </x-filtros.acciones>
                    </x-filtros>

                    {{-- Reporte ancho: la tabla se desplaza dentro de su caja y el N.° queda fijo
                         (tabla-fija-1; las filas de saldo del día y el pie empiezan con colspan y no se fijan).
                         La glosa envuelve por palabras (celda-texto) antes que desplazar la tabla. --}}
                    <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped tabla-fija-1">
                        <thead class="bg-primary">
                        <tr>
                            <th>Nº</th>
                            <th>FECHA</th>
                            <th>DATOS CLIENTE</th>
                            <th>GLOSA</th>
                            <th>INGRESO</th>
                            <th>EGRESO</th>
                        </tr>
                        </thead>

                        <tbody>
                        @php $item=1; @endphp

                        @foreach($rowsByDay as $day => $pack)
                            @php
                                $rows    = $pack['rows'];
                                $sumI    = $pack['sum_ingreso'];
                                $sumE    = $pack['sum_egreso'];
                                $saldoD  = $pack['saldo_dia'];   // saldo del día
                                $saldoA  = $pack['saldo_acum'];  // saldo acumulado
                                $hayMov  = ($sumI != 0 || $sumE != 0); // ¿hubo algo este día?
                            @endphp


                            {{-- Filas del día (si no hay, este foreach no imprime nada) --}}
                            @foreach($rows as $r)
                                <tr>
                                    <td>{{ $item++ }}</td>
                                    <td>{{ $r['date'] }}</td>
                                    <td>{{ ($r['cliente'] ?? '—') . ' - ' . \Carbon\Carbon::parse($r['date'])->format('d/m/Y') }}</td>
                                    <td class="celda-texto">{{ $r['glosa'] }}</td>
                                    <td class="report-blue">{{ $r['ingreso'] ? number_format($r['ingreso'],2) : '0.00' }}</td>
                                    <td class="title-modules">{{ $r['egreso'] ? number_format($r['egreso'],2) : '0.00' }}</td>
                                </tr>
                            @endforeach

                            @if($hayMov)
                                {{-- FOOT del día: Saldos en la misma fila --}}
                                <tr class="bg-white">

                                    {{-- Columna "DATOS CLIENTE" --}}
                                    <td colspan="4">
                                        <strong class="f-w-bold title-modules f-w-bold">
                    Saldo del día:
                    <span class="text-primary">{{ number_format($saldoD, 2) }}</span>
                </strong>
                                        <strong class="f-w-bold title-modules f-w-bold">Saldo acumulado:</strong>
                                        <strong class="text-primary">{{ number_format($saldoA, 2) }}</strong>
                                    </td>

                                    {{-- Totales del día --}}
                                    <td class="report-blue">{{ number_format($sumI, 2) }}</td>
                                    <td class="title-modules">{{ number_format($sumE, 2) }}</td>
                                </tr>
                            @endif
                        @endforeach

                        </tbody>

                        {{-- FOOTER del mes --}}
                        <tfoot>
                        <tr style="background-color: #d4edda;">
                            <td></td>
                            <td class="fw-bold text-primary">UTILIDAD</td>
                            <td class="fw-bold">{{ number_format($finalBalance,2) }}</td>
                            <td class="fw-bold text-center">
                                <span class="text-dark">TOTAL </span><span class="text-success fw-bold">GENERAL</span>
                            </td>
                            <td class="fw-bold report-blue">{{ number_format($totalIncomes,2) }}</td>
                            <td class="fw-bold title-modules">{{ number_format($totalExpenses,2) }}</td>
                        </tr>
                        </tfoot>
                    </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
