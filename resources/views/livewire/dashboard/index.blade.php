{{-- =========================================================
     PANEL DE CONTROL · Sala de mando TaxiVan
     ========================================================= --}}
<div class="tx-dashboard">

    @php
        $hour = (int) now()->format('H');
        $greeting = $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches');
        $userName = trim(explode(' ', auth()->user()->name ?? 'Operador')[0]);

        $fmt = fn($n, $d=2) => number_format((float)$n, $d, '.', ',');

        // Iniciales y color HSL determinístico por placa o nombre
        $iniciales = function (?string $s) {
            $s = trim((string) $s);
            if ($s === '' || $s === '—') return '··';
            $clean = preg_replace('/[^A-Z0-9]/', '', strtoupper($s));
            if (strlen($clean) >= 2) return substr($clean, 0, 3);
            return collect(explode(' ', $s))->filter()->take(2)
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
        };
        $avatarStyle = function (?string $s) {
            $h = abs(crc32(mb_strtolower(trim((string) $s)))) % 360;
            return "background: hsl({$h}, 55%, 92%); color: hsl({$h}, 60%, 28%); border-color: hsl({$h}, 50%, 80%);";
        };
    @endphp

    {{-- ════════ TIRA SUPERIOR ════════ --}}
    <div class="tx-topstrip">
        <div class="tx-topstrip__left">
            <span class="tx-eyebrow">{{ now()->translatedFormat('l, d \\d\\e F · Y') }}</span>
            <h1 class="tx-greeting">
                {{ $greeting }}, <em>{{ $userName }}</em>.
                <span class="tx-greeting__sub">Esto es lo que pasa hoy en Huacachin · TaxiVan.</span>
            </h1>
        </div>
        <div class="tx-topstrip__right">
            <span class="tx-pulse"></span>
            <span class="tx-eyebrow tx-eyebrow--mono">act. {{ now()->format('H:i') }}</span>
        </div>
    </div>

    {{-- ════════ ROW 1 · HERO + OPS DEL DÍA ════════ --}}
    <div class="row g-3 tx-stagger">

        {{-- HERO · Ingresos del mes --}}
        <div class="col-xl-8 col-lg-12 tx-anim" style="--i:1">
            <article class="tx-hero">
                <div class="tx-hero__grain"></div>
                <header class="tx-hero__head">
                    <span class="tx-eyebrow tx-eyebrow--light">Ingresos · {{ now()->translatedFormat('F · Y') }}</span>
                    <span class="tx-chip">
                        <span class="tx-chip__dot"></span>
                        {{ $vehiclesActive }} vehículos activos
                    </span>
                </header>

                <div class="tx-hero__num">
                    <span class="tx-currency">S/</span>
                    <span class="tx-bigint">{{ $fmt(floor($ingMes), 0) }}</span>
                    <span class="tx-decimal">.{{ str_pad((int)round(($ingMes - floor($ingMes))*100), 2, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="tx-hero__foot">
                    <div class="tx-hero__sparkwrap" wire:ignore>
                        <div id="txSpark"></div>
                        <span class="tx-hero__sparklbl">Ingresos · últimos 7 días</span>
                    </div>
                    <div class="tx-hero__split">
                        <div>
                            <span class="tx-eyebrow tx-eyebrow--light">utilidad mes</span>
                            <span class="tx-hero__val {{ $utilMes < 0 ? 'tx-hero__val--warn' : '' }}">S/ {{ $fmt($utilMes) }}</span>
                        </div>
                        <div>
                            <span class="tx-eyebrow tx-eyebrow--light">deuda pendiente</span>
                            <span class="tx-hero__val tx-hero__val--warn">S/ {{ $fmt($debtsPending) }}</span>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        {{-- OPS DEL DÍA --}}
        <div class="col-xl-4 col-lg-12 tx-anim" style="--i:2">
            <article class="tx-ops">
                <header class="tx-ops__head">
                    <span class="tx-eyebrow">Operación del día</span>
                    <span class="tx-eyebrow tx-eyebrow--mono">{{ now()->format('d.m.Y') }}</span>
                </header>

                <ul class="tx-ops__list">
                    <li class="tx-ops__row">
                        <span class="tx-ops__dot tx-ops__dot--cyan"></span>
                        <div class="tx-ops__txt">
                            <span class="tx-ops__lbl">Ingresos hoy</span>
                            <span class="tx-ops__sub">
                                @if($deltaIngresos >= 0)
                                    <i class="ti ti-arrow-up-right"></i> {{ $fmt(abs($deltaIngresos), 1) }}% vs ayer
                                @else
                                    <i class="ti ti-arrow-down-right"></i> {{ $fmt(abs($deltaIngresos), 1) }}% vs ayer
                                @endif
                            </span>
                        </div>
                        <span class="tx-ops__num">S/ {{ $fmt($ingHoy) }}</span>
                    </li>
                    <li class="tx-ops__row">
                        <span class="tx-ops__dot tx-ops__dot--green"></span>
                        <div class="tx-ops__txt">
                            <span class="tx-ops__lbl">Egresos hoy</span>
                            <span class="tx-ops__sub">– salida del día</span>
                        </div>
                        <span class="tx-ops__num">S/ {{ $fmt($egrHoy) }}</span>
                    </li>
                    <li class="tx-ops__row tx-ops__row--total">
                        <span class="tx-ops__dot tx-ops__dot--ink"></span>
                        <div class="tx-ops__txt">
                            <span class="tx-ops__lbl">Saldo neto</span>
                            <span class="tx-ops__sub">ingresos − egresos</span>
                        </div>
                        <span class="tx-ops__num tx-ops__num--big {{ $saldoHoy >= 0 ? '' : 'is-neg' }}">
                            S/ {{ $fmt($saldoHoy) }}
                        </span>
                    </li>
                </ul>
            </article>
        </div>
    </div>

    {{-- ════════ DIVISOR 01 ════════ --}}
    <div class="tx-section">
        <span class="tx-section__num">01</span>
        <span class="tx-section__lbl">Indicadores · resumen del mes</span>
        <span class="tx-section__rule"></span>
    </div>

    {{-- ════════ KPI GRID ════════ --}}
    <div class="row g-3 tx-stagger">
        <div class="col-xl-3 col-md-6 tx-anim" style="--i:3">
            <article class="tx-kpi">
                <div class="tx-kpi__top">
                    <span class="tx-eyebrow">Ingresos mes</span>
                    <i class="ti ti-arrow-down-left tx-kpi__icon"></i>
                </div>
                <div class="tx-kpi__num"><small>S/</small>{{ $fmt($ingMes, 0) }}</div>
                <div class="tx-kpi__foot"><span class="tx-mono">{{ now()->translatedFormat('F') }}</span></div>
            </article>
        </div>

        <div class="col-xl-3 col-md-6 tx-anim" style="--i:4">
            <article class="tx-kpi">
                <div class="tx-kpi__top">
                    <span class="tx-eyebrow">Egresos mes</span>
                    <i class="ti ti-arrow-up-right tx-kpi__icon"></i>
                </div>
                <div class="tx-kpi__num"><small>S/</small>{{ $fmt($egrMes, 0) }}</div>
                <div class="tx-kpi__foot"><span class="tx-mono">caja de operaciones</span></div>
            </article>
        </div>

        <div class="col-xl-3 col-md-6 tx-anim" style="--i:5">
            <article class="tx-kpi {{ $utilMes < 0 ? 'tx-kpi--warn' : '' }}">
                <div class="tx-kpi__top">
                    <span class="tx-eyebrow">Utilidad mes</span>
                    <i class="ti ti-report-money tx-kpi__icon"></i>
                </div>
                <div class="tx-kpi__num"><small>S/</small>{{ $fmt($utilMes, 0) }}</div>
                <div class="tx-kpi__foot"><span class="tx-mono">prom. diario S/ {{ $fmt($promSaldoDia, 0) }}</span></div>
            </article>
        </div>

        <div class="col-xl-3 col-md-6 tx-anim" style="--i:6">
            <article class="tx-kpi {{ $vehiclesWithDebtCount > 0 ? 'tx-kpi--warn' : '' }}">
                <div class="tx-kpi__top">
                    <span class="tx-eyebrow">Vehículos con deuda</span>
                    <i class="ti ti-alert-triangle tx-kpi__icon"></i>
                </div>
                <div class="tx-kpi__num">{{ $vehiclesWithDebtCount }}</div>
                <div class="tx-kpi__bar">
                    <span style="width: {{ $vehiclesActive > 0 ? min(100, ($vehiclesWithDebtCount / $vehiclesActive) * 100) : 0 }}%"></span>
                </div>
            </article>
        </div>
    </div>

    {{-- ════════ DIVISOR 02 ════════ --}}
    <div class="tx-section">
        <span class="tx-section__num">02</span>
        <span class="tx-section__lbl">Tendencia · ingresos vs egresos</span>
        <span class="tx-section__rule"></span>
    </div>

    {{-- ════════ ROW 3 · CHART + DONUT SEDES ════════ --}}
    <div class="row g-3 tx-stagger">
        <div class="col-xl-8 tx-anim" style="--i:7">
            <article class="tx-panel">
                <header class="tx-panel__head">
                    <div>
                        <span class="tx-eyebrow">Movimiento diario · {{ now()->translatedFormat('F') }}</span>
                        <h3 class="tx-panel__title">
                            S/ <em>{{ $fmt($ingMes) }}</em><small> ingresos · S/ {{ $fmt($egrMes) }} egresos</small>
                        </h3>
                    </div>
                    <div class="tx-legend">
                        <span><i class="tx-legend__sw" style="background:#15803D"></i> Ingresos</span>
                        <span><i class="tx-legend__sw" style="background:#B91C1C"></i> Egresos</span>
                    </div>
                </header>
                <div class="tx-panel__body" wire:ignore>
                    <div id="txChart30" style="height:300px;"></div>
                </div>
            </article>
        </div>

        <div class="col-xl-4 tx-anim" style="--i:8">
            <article class="tx-panel tx-panel--ink">
                <header class="tx-panel__head">
                    <div>
                        <span class="tx-eyebrow tx-eyebrow--light">Top sedes · ingreso del mes</span>
                        <h3 class="tx-panel__title tx-panel__title--light">
                            <em>{{ count($topHQ) }}</em><small> sedes con movimiento</small>
                        </h3>
                    </div>
                </header>
                <div class="tx-panel__body" wire:ignore>
                    <div id="txDonut" style="height:200px;"></div>
                </div>
                <ul class="tx-donut__legend">
                    @foreach($topHQ as $i => $row)
                        @php
                            $palette = ['#00B4D8','#F59E0B','#22C55E','#A855F7','#EC4899'];
                            $color = $palette[$i % count($palette)];
                        @endphp
                        <li>
                            <span class="tx-donut__sw" style="background: {{ $color }}"></span>
                            <span class="tx-donut__lbl">{{ $row['hq'] }}</span>
                            <span class="tx-donut__val">S/ {{ $fmt($row['sum'], 0) }}</span>
                        </li>
                    @endforeach
                    @if(empty($topHQ))
                        <li class="tx-donut__empty">Sin movimiento este mes</li>
                    @endif
                </ul>
            </article>
        </div>
    </div>

    {{-- ════════ DIVISOR 03 ════════ --}}
    <div class="tx-section">
        <span class="tx-section__num">03</span>
        <span class="tx-section__lbl">Atención · alertas y movimiento</span>
        <span class="tx-section__rule"></span>
    </div>

    {{-- ════════ ROW 4 · ALERTAS + ÚLTIMOS PAGOS ════════ --}}
    <div class="row g-3 tx-stagger">
        <div class="col-xl-5 tx-anim" style="--i:9">
            <article class="tx-panel tx-panel--warn">
                <header class="tx-panel__head">
                    <div>
                        <span class="tx-eyebrow tx-eyebrow--warn">Atención inmediata</span>
                        <h3 class="tx-panel__title">Vencimientos & deuda</h3>
                    </div>
                    <a href="{{ route('settings.vehicles.index') }}" class="tx-link">Vehículos
                        <i class="ti ti-arrow-narrow-right"></i></a>
                </header>
                <div class="tx-panel__body p-0">
                    @if(empty($expiringAlerts) && empty($debtsTop))
                        <div class="tx-empty">
                            <i class="ti ti-circle-check"></i>
                            <p>Sin vencimientos ni deuda activa. Flota al día.</p>
                        </div>
                    @else
                        <ul class="tx-alerts">
                            @foreach($expiringAlerts as $a)
                                @php
                                    $kind = $a['kind'] ?? 'vehicle';
                                    $routeName = match($kind) {
                                        'owner'  => 'settings.owners.expiration',
                                        'driver' => 'settings.drivers.expiration',
                                        default  => 'settings.vehicles.expiration',
                                    };
                                    $subject = $a['subject'] ?? ($a['plate'] ?? '—');
                                @endphp
                                <li class="tx-alerts__row">
                                    <span class="tx-alerts__pill tx-alerts__pill--{{ $a['color'] }}">{{ $a['abbr'] }}</span>
                                    <div class="tx-alerts__main">
                                        <a href="{{ route($routeName, ['id' => $a['id'], 'field' => $a['field']]) }}"
                                           class="tx-alerts__name">
                                            {{ $subject }}
                                        </a>
                                        <span class="tx-alerts__meta">
                                            <span class="tx-alerts__kind tx-alerts__kind--{{ $kind }}">{{ $a['kind_label'] ?? ucfirst($kind) }}</span>
                                            · {{ $a['label'] }}
                                        </span>
                                    </div>
                                    <div class="tx-alerts__num">
                                        @if($a['status'] === 'today')
                                            <span class="tx-alerts__val">HOY</span>
                                        @else
                                            <span class="tx-alerts__val">{{ $a['days'] }}</span>
                                            <span class="tx-alerts__days {{ $a['color'] === 'warning' ? 'is-warn' : '' }}">
                                                {{ $a['status'] === 'expired' ? 'días atrás' : 'días' }}
                                            </span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                            @foreach($debtsTop as $d)
                                <li class="tx-alerts__row tx-alerts__row--debt">
                                    <span class="tx-alerts__pill tx-alerts__pill--debt">$</span>
                                    <div class="tx-alerts__main">
                                        <span class="tx-alerts__name">{{ $d['plate'] }}</span>
                                        <span class="tx-alerts__meta">Deuda pendiente</span>
                                    </div>
                                    <div class="tx-alerts__num">
                                        <span class="tx-alerts__val">S/ {{ $fmt($d['pending']) }}</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </article>
        </div>

        <div class="col-xl-7 tx-anim" style="--i:10">
            <article class="tx-panel">
                <header class="tx-panel__head">
                    <div>
                        <span class="tx-eyebrow">Movimiento reciente</span>
                        <h3 class="tx-panel__title">Últimos pagos registrados</h3>
                    </div>
                    <a href="{{ route('payments.index') }}" class="tx-link">Ver todos
                        <i class="ti ti-arrow-narrow-right"></i></a>
                </header>
                <div class="tx-panel__body p-0">
                    @if($recentPayments->isEmpty())
                        <div class="tx-empty">
                            <i class="ti ti-cash-off"></i>
                            <p>Sin pagos registrados.</p>
                        </div>
                    @else
                        <ul class="tx-feed">
                            @foreach($recentPayments as $pago)
                                @php
                                    $tipoUp = strtoupper($pago->type ?? '');
                                    $iconClass = match($tipoUp) {
                                        'PAGO'    => 'ti-cash',
                                        'DEUDA'   => 'ti-alert-triangle',
                                        'RETRASO' => 'ti-clock-hour-4',
                                        default   => 'ti-receipt-2',
                                    };
                                    $tipoMod = match($tipoUp) {
                                        'PAGO'    => 'pago',
                                        'DEUDA'   => 'deuda',
                                        'RETRASO' => 'retraso',
                                        default   => 'def',
                                    };
                                    $plate = $pago->vehicle?->plate ?? $pago->legacy_plate ?? '—';
                                    $hace = $pago->date_register
                                        ? \Carbon\Carbon::parse($pago->date_register)->locale('es')->diffForHumans(['parts' => 1, 'short' => true])
                                        : '';
                                @endphp
                                <li class="tx-feed__row">
                                    <span class="tx-feed__avatar" style="{{ $avatarStyle($plate) }}" title="{{ $plate }}">
                                        {{ $iniciales($plate) }}
                                        <span class="tx-feed__dot tx-feed__dot--{{ $tipoMod }}" title="{{ $pago->type }}">
                                            <i class="ti {{ $iconClass }}"></i>
                                        </span>
                                    </span>
                                    <div class="tx-feed__main">
                                        <div class="tx-feed__top">
                                            <span class="tx-feed__name">{{ $plate }}</span>
                                            <span class="tx-feed__amount tx-feed__amount--{{ $tipoMod }}">
                                                S/ {{ $fmt($pago->amount) }}
                                            </span>
                                        </div>
                                        <div class="tx-feed__bot">
                                            <span class="tx-pill is-{{ $tipoMod }}">{{ $pago->type ?: '—' }}</span>
                                            <span class="tx-feed__meta">
                                                <i class="ti ti-map-pin"></i> {{ $pago->headquarter?->name ?? '—' }}
                                                <span class="tx-feed__sep">·</span>
                                                <i class="ti ti-clock"></i> {{ $hace }}
                                            </span>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </article>
        </div>
    </div>

    {{-- ════════ ROW 5 · ÚLTIMAS SALIDAS ════════ --}}
    <div class="row g-3 mt-1 tx-stagger">
        <div class="col-12 tx-anim" style="--i:11">
            <article class="tx-panel">
                <header class="tx-panel__head">
                    <div>
                        <span class="tx-eyebrow">Operación</span>
                        <h3 class="tx-panel__title">Últimas salidas</h3>
                    </div>
                    <a href="{{ route('departures.index') }}" class="tx-link">Ir a salidas
                        <i class="ti ti-arrow-narrow-right"></i></a>
                </header>
                <div class="tx-panel__body p-0">
                    @if($recentDepartures->isEmpty())
                        <div class="tx-empty">
                            <i class="ti ti-car-off"></i>
                            <p>Sin salidas registradas.</p>
                        </div>
                    @else
                        <ul class="tx-feed tx-feed--grid">
                            @foreach($recentDepartures as $d)
                                @php
                                    $plate = $d->vehicle?->plate ?? $d->legacy_plate ?? '—';
                                    $hace = $d->date
                                        ? \Carbon\Carbon::parse($d->date)->locale('es')->diffForHumans(['parts' => 1, 'short' => true])
                                        : '';
                                @endphp
                                <li class="tx-feed__row">
                                    <span class="tx-feed__avatar" style="{{ $avatarStyle($plate) }}" title="{{ $plate }}">
                                        {{ $iniciales($plate) }}
                                        <span class="tx-feed__dot tx-feed__dot--dep">
                                            <i class="ti ti-route"></i>
                                        </span>
                                    </span>
                                    <div class="tx-feed__main">
                                        <div class="tx-feed__top">
                                            <span class="tx-feed__name">{{ $plate }}</span>
                                            <span class="tx-feed__amount">S/ {{ $fmt($d->price) }}</span>
                                        </div>
                                        <div class="tx-feed__bot">
                                            <span class="tx-pill is-dep">Salida</span>
                                            <span class="tx-feed__meta">
                                                <i class="ti ti-map-pin"></i> {{ $d->headquarter?->name ?? '—' }}
                                                <span class="tx-feed__sep">·</span>
                                                <i class="ti ti-users"></i> {{ (int) $d->passenger }}p
                                                <span class="tx-feed__sep">·</span>
                                                <i class="ti ti-clock"></i> {{ $hace }}
                                            </span>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </article>
        </div>
    </div>

{{-- ════════════════════════ ESTILOS (scoped) ════════════════════════ --}}
{{-- Los estilos de esta vista están en public/assets/scss/app/vistas/_sorteos.scss --}}

</div>

@script
<script>
(function () {
    const dataIni = {
        spark: @json($spark7Vals),
        days:  @json(array_values(array_filter($days, fn($r) => ($r['income'] != 0 || $r['expense'] != 0)))),
        donut: {
            labels: @json(collect($topHQ)->pluck('hq')->values()),
            data:   @json(collect($topHQ)->pluck('sum')->map(fn($v) => (float)$v)->values()),
        },
    };
    const palette = ['#00B4D8','#F59E0B','#22C55E','#A855F7','#EC4899'];

    let chart30 = null;

    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    function buildSpark() {
        const el = document.getElementById('txSpark');
        if (!el || el.dataset.rendered === '1') return;
        new ApexCharts(el, {
            chart: { type: 'area', height: 70, sparkline: { enabled: true }, animations: { speed: 700 } },
            stroke: { curve: 'smooth', width: 2 },
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.5, opacityTo: 0, stops: [0, 100] } },
            colors: ['#00B4D8'],
            series: [{ name: 'Ingresos', data: dataIni.spark }],
            tooltip: { theme: 'dark', x: { show: false }, y: { formatter: v => 'S/ ' + Number(v).toLocaleString('es-PE',{minimumFractionDigits:2}) } },
        }).render();
        el.dataset.rendered = '1';
    }

    function buildChart30(filtered) {
        const el = document.getElementById('txChart30');
        if (!el) return;
        if (chart30) { chart30.destroy(); chart30 = null; }
        if (!filtered || !filtered.length) return;

        chart30 = new ApexCharts(el, {
            chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'Poppins, sans-serif', animations: { speed: 600 } },
            series: [
                { name: 'Ingresos', data: filtered.map(d => parseFloat(Number(d.income).toFixed(2))) },
                { name: 'Egresos',  data: filtered.map(d => parseFloat(Number(d.expense).toFixed(2))) },
            ],
            colors: ['#15803D', '#B91C1C'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
            dataLabels: { enabled: false },
            xaxis: {
                categories: filtered.map(d => {
                    const parts = d.date.split('-');
                    return parts[2] + '/' + parts[1];
                }),
                labels: { style: { fontSize: '10px', colors: '#6B6F7A', fontFamily: 'Poppins, sans-serif' } },
                axisBorder: { show: false }, axisTicks: { show: false },
            },
            yaxis: {
                labels: {
                    style: { fontSize: '10px', colors: '#9AA0AA', fontFamily: 'Poppins, sans-serif' },
                    formatter: v => 'S/ ' + (v >= 1000 ? (v/1000).toFixed(1) + 'k' : v.toFixed(0)),
                },
            },
            grid: { borderColor: '#ECECF0', strokeDashArray: 3, padding: { left: 10, right: 10 } },
            tooltip: { y: { formatter: v => 'S/ ' + Number(v).toLocaleString('es-PE', {minimumFractionDigits:2}) } },
            legend: { show: false },
        });
        chart30.render();
    }

    function buildDonut() {
        const el = document.getElementById('txDonut');
        if (!el || el.dataset.rendered === '1' || !dataIni.donut.data.length) return;
        new ApexCharts(el, {
            chart: { type: 'donut', height: 200, fontFamily: 'Poppins, sans-serif', animations: { speed: 700 } },
            series: dataIni.donut.data,
            labels: dataIni.donut.labels,
            colors: dataIni.donut.labels.map((_, i) => palette[i % palette.length]),
            stroke: { width: 0 },
            dataLabels: { enabled: false },
            legend: { show: false },
            plotOptions: {
                pie: {
                    donut: {
                        size: '72%',
                        labels: {
                            show: true,
                            name:  { show: true, fontSize: '11px', fontWeight: 500, color: 'rgba(255,255,255,.65)', offsetY: 22 },
                            value: { show: true, fontSize: '20px', fontWeight: 700, color: '#fff', offsetY: -8, formatter: v => 'S/ ' + (v >= 1000 ? (v/1000).toFixed(1)+'k' : Number(v).toFixed(0)) },
                            total: { show: true, label: 'Total', fontSize: '11px', fontWeight: 500, color: 'rgba(255,255,255,.65)', formatter: w => 'S/ ' + (w.globals.seriesTotals.reduce((a,b)=>a+b,0) >= 1000 ? (w.globals.seriesTotals.reduce((a,b)=>a+b,0)/1000).toFixed(1)+'k' : w.globals.seriesTotals.reduce((a,b)=>a+b,0).toFixed(0)) },
                        }
                    }
                }
            },
            tooltip: { theme: 'dark', y: { formatter: v => 'S/ ' + Number(v).toLocaleString('es-PE', {minimumFractionDigits:2}) } },
        }).render();
        el.dataset.rendered = '1';
    }

    function buildAll() {
        if (typeof ApexCharts === 'undefined') { setTimeout(buildAll, 120); return; }
        buildSpark();
        buildChart30(dataIni.days);
        buildDonut();
    }

    ready(buildAll);

    // Refresca chart 30d cuando cambia el mes
    $wire.on('chart-data', (event) => {
        buildChart30(event.data);
    });
})();
</script>
@endscript
