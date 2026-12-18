@push('styles')
    <style>
        .draws-module .dr-table { font-size: 13px; }
        .draws-module .dr-table th, .draws-module .dr-table td { padding: 4px 6px; vertical-align: middle; white-space: nowrap; word-break: normal; overflow-wrap: normal; }
        .draws-module .dr-sticky { position: sticky; left: -1px; z-index: 2; background: #fff; }
        .draws-module .dr-table thead tr, .draws-module .dr-table tfoot tr,
        .draws-module thead .dr-sticky, .draws-module tfoot .dr-sticky { background-color: inherit; }
        /* La grilla tiene su propio scroll para no mover toda la página: los días quedan fijos arriba
           y PLACA a la izquierda. El alto lo calcula fitGrid(); 70vh es el respaldo si no corriera.
           Van a -1px porque el borde de la tabla no viaja con la celda fija y por ese pixel se veían las filas. */
        .draws-module .dr-scroll { overflow: auto; -webkit-overflow-scrolling: touch; max-width: 100%; max-height: 70vh; }
        .draws-module .dr-table thead th { position: sticky; top: -1px; z-index: 3; background-color: inherit; }
        .draws-module .dr-table thead th.dr-sticky { z-index: 4; }
        .draws-module .dr-day { min-width: 46px; text-align: center; line-height: 1.15; }
        .draws-module .dr-day-open { background: #fff7d6 !important; color: #1b2430 !important; }
        .draws-module .dr-day-meta { font-size: 11px; opacity: .9; }
        .draws-module .dr-open { background: #fffbeb; }
        /* Domingo: sorteo aparte, toda su columna va en gris (sorteado o no) para no confundirlo con lunes a sábado:
           la cabecera y el pie del mismo gris que las líneas de los lados. Las casillas con color propio
           (franja, candado, baja) lo conservan: sus reglas van más abajo. */
        .draws-module thead .dr-day-sunday, .draws-module tfoot .dr-sunday-cell { background: #64748b !important; color: #fff !important; }
        .draws-module .dr-day-sunday, .draws-module .dr-sunday-cell { border-left: 2px solid #64748b; border-right: 2px solid #64748b; }
        .draws-module .dr-sunday-cell { background: #e2e8f0; }
        /* Feriado laborable: se sortea como cualquier día; la cabecera y el pie van en rojo (también si está
           pendiente o ya sorteado) y la columna lleva una línea roja suave a los lados para seguirla hacia abajo. */
        .draws-module thead .dr-day-holiday, .draws-module tfoot .dr-holiday-cell { background: #dc2626 !important; color: #fff !important; }
        .draws-module .dr-day-holiday, .draws-module .dr-holiday-cell { border-left: 2px solid #fca5a5; border-right: 2px solid #fca5a5; }
        .draws-module .dr-sunday-list { max-height: 55vh; overflow-y: auto; }
        .draws-module .dr-sunday-list label { display: flex; align-items: center; gap: 10px; padding: 6px 10px; border-bottom: 1px solid #f1f5f9; cursor: pointer; margin: 0; }
        .draws-module .dr-sunday-list label:hover { background: #f8fafc; }
        .draws-module .dr-sunday-list .form-check-input { width: 1.2em; height: 1.2em; margin: 0; flex: none; }
        .draws-module .dr-sunday-head { display: flex; align-items: center; gap: 10px; padding: 4px 10px; position: sticky; top: 0; z-index: 1;
            background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .draws-module .dr-sunday-check { width: 1.2em; flex: none; }
        .draws-module .dr-sunday-n { width: 24px; flex: none; text-align: right; }
        .draws-module .dr-sunday-cod { width: 34px; flex: none; }
        .draws-module .dr-sunday-plate { min-width: 76px; flex: none; }
        .draws-module .dr-sunday-stats { display: flex; flex-wrap: wrap; gap: 8px; }
        .draws-module .dr-sunday-stats span { background: #f1f5f9; color: #334155; border-radius: 8px; padding: 4px 10px; font-size: 13px; }
        .draws-module .dr-sunday-stats .is-picked { background: #fef3c7; color: #92400e; }
        .draws-module .dr-low { background: #dcfce7; color: #166534; font-weight: 600; }
        .draws-module .dr-mid { background: #fef3c7; color: #92400e; font-weight: 600; }
        .draws-module .dr-high { background: #fee2e2; color: #991b1b; font-weight: 600; }
        .draws-module .dr-repeat { outline: 2px solid #dc2626; outline-offset: -2px; }
        .draws-module .dr-blocked-sep td { background: #f1f5f9 !important; color: #475569; font-weight: 600; font-size: 12px; letter-spacing: .02em; }
        .draws-module .dr-blocked td { background: #f8fafc; color: #64748b; }
        .draws-module .dr-blocked td.dr-sticky { background: #f8fafc; }
        .draws-module .dr-lock { cursor: pointer; }
        .draws-module .dr-list th, .draws-module .dr-list td { word-break: normal; overflow-wrap: normal; }
        .draws-module .dr-nowrap { white-space: nowrap !important; } /* el tema fuerza text-wrap en las celdas */
        .draws-module .dr-plate { color: inherit; text-decoration: none; }
        .draws-module .dr-plate:hover { text-decoration: underline; }
        .draws-module .dr-locked { background: #f1f5f9; color: #94a3b8; font-size: 11px; }
        /* Placa dada de baja: etiqueta junto a la placa y sus días desde la baja */
        .draws-module .dr-retired-badge { background: #475569; color: #fff; font-weight: 600; }
        .draws-module .dr-retired-day { background: #f8fafc; color: #94a3b8; font-size: 11px; }
        .draws-module .dr-locked-open { cursor: pointer; color: #64748b; }
        .draws-module .dr-locked-open:hover { background: #e2e8f0; color: #1e293b; }
        /* Tooltip de los bloqueos (se pinta en el body, fuera de .draws-module) */
        .dr-tip { --bs-tooltip-max-width: 320px; }
        .dr-tip .tooltip-inner { text-align: left; }
        .dr-tip .dr-tip-block + .dr-tip-block { margin-top: 6px; padding-top: 6px; border-top: 1px solid rgba(255, 255, 255, .25); }
        .dr-tip .dr-tip-reason { display: block; margin-bottom: 2px; white-space: normal; }
        .dr-tip .dr-tip-hint { display: block; margin-top: 4px; opacity: .75; font-style: italic; }
        .draws-module .dr-locked.dr-day-sel { background: #dcfce7 !important; color: #166534; outline: 2px solid #16a34a; outline-offset: -2px; }
        /* Flotante abajo: si empujara la tabla, el siguiente clic caería en otra fila */
        .draws-module .dr-daybar { position: fixed; left: 50%; bottom: 24px; transform: translateX(-50%); z-index: 1040; margin: 0;
            border-color: #86efac; background: #f0fdf4; box-shadow: 0 8px 24px rgba(15, 23, 42, .18); max-width: calc(100vw - 32px); }
        .draws-module .dr-sel { width: 30px; text-align: center; background: #eef4ff !important; }
        .draws-module thead .dr-sel { background: #1e3a8a !important; color: #fff; }
        .draws-module .dr-selbar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 8px 12px; margin-bottom: 8px;
            border: 1px solid #c7d7fe; background: #eef4ff; border-radius: 10px; font-size: 13px; }
        [x-cloak] { display: none !important; }
        .draws-module .dr-swatch { display: inline-block; width: 14px; height: 14px; border-radius: 3px; vertical-align: -2px; margin-right: 4px; }
        .draws-module .dr-pending .btn { border-radius: 10px; }
        .draws-module .dr-day-done { position: relative; cursor: pointer; }
        .draws-module .dr-day-done:hover { filter: brightness(1.12); }
        .draws-module .dr-day-done .dr-annul { position: relative; z-index: 2; }
        /* Buscador de "Bloqueo múltiple" (las filas se ocultan con la regla que arma filterCss()) */
        .draws-module .dr-selsearch { position: relative; flex: 0 1 260px; min-width: 180px; }
        .draws-module .dr-selsearch .ti { position: absolute; left: 9px; top: 50%; transform: translateY(-50%); color: #64748b; pointer-events: none; }
        .draws-module .dr-selsearch input { padding-left: 28px; border-radius: 8px; background: #fff; }

    </style>
@endpush

<div class="container-fluid draws-module" x-data="{
    selecting: false,
    toBlock: [],
    days: [],
    q: '',
    init() {
        this.fitGrid();
        // Lo de arriba cambia de alto (barra de selección, aviso de simulación, filtros en dos líneas)
        new ResizeObserver(() => requestAnimationFrame(() => this.fitGrid())).observe(this.$el)
    },
    fitGrid() {
        const box = this.$el.querySelector('.dr-scroll');
        if (! box) { return }
        // Franja visible: entre la cabecera y el pie fijos del sistema (en celular no hay pie)
        const edge = (selector, side, fallback) => {
            const el = document.querySelector(selector);
            return el && el.offsetHeight && getComputedStyle(el).position === 'fixed' ? el.getBoundingClientRect()[side] : fallback
        };
        const top = edge('header.header-main', 'bottom', 0), bottom = edge('.app-wrapper > footer', 'top', window.innerHeight);
        // La grilla llega justo hasta el pie; si arriba queda poco sitio, un mínimo que igual entra en la franja
        const room = bottom - (box.getBoundingClientRect().top + window.scrollY) - 12;
        box.style.maxHeight = Math.round(Math.max(room, Math.min(240, bottom - top - 24))) + 'px'
    },
    startSelecting() { this.selecting = true; this.$nextTick(() => this.$refs.selSearch?.focus()) },
    stopSelecting() { this.selecting = false; this.toBlock = []; this.q = '' },
    words() { return this.selecting ? window.listSearchWords(this.q) : [] },
    rowHits(tr) {
        const text = tr?.dataset.search || '';
        return this.words().every(w => text.includes(w))
    },
    visibleCount() { return [...document.querySelectorAll('.dr-table > tbody > tr[data-search]')].filter(tr => this.rowHits(tr)).length },
    hiddenSelected() {
        if (! this.words().length) { return 0 }
        return this.toBlock.filter(id => ! this.rowHits(document.querySelector(`input[data-sel][value='${id}']`)?.closest('tr'))).length
    },
    filterCss() {
        const words = this.words();
        if (! words.length) { return '' }
        return '.draws-module .dr-table > tbody > tr:not(' + words.map(w => `[data-search*='${CSS.escape(w)}']`).join('') + ') { display: none !important; }'
    },
    platesOf(ids) {
        return ids.map(id => document.querySelector(`input[data-sel][value='${id}']`)?.dataset.plate).filter(Boolean).join(', ')
    },
    withBlocks() {
        return this.toBlock.filter(id => document.querySelector(`input[data-sel][value='${id}']`)?.dataset.hasBlock === '1')
    },
    toggleAll(checked) {
        const shown = (selector) => [...document.querySelectorAll(selector)].filter(c => this.rowHits(c.closest('tr'))).map(c => c.value);
        if (checked) { this.toBlock = [...new Set([...this.toBlock, ...shown('input[data-sel=block]')])]; return }
        const off = shown('input[data-sel]');
        this.toBlock = this.toBlock.filter(id => ! off.includes(id))
    },
    blockSelected() {
        if (! this.toBlock.length) { return }
        const ids = [...this.toBlock];
        $wire.blockFormOptions().then((opts) => window.drawsBlockForm(ids.length, this.platesOf(ids), opts,
            (form) => $wire.blockVehicles(ids, form).then((ok) => { if (ok) { this.stopSelecting() } return ok })))
    },
    unblockSelected() {
        const ids = this.withBlocks();
        if (! ids.length) { return }
        this.askReason('Quitar todos los bloqueos de ' + ids.length + ' placa(s)', this.platesOf(ids) + ' vuelven a entrar desde el próximo sorteo.',
            (reason) => $wire.unblockVehicles(ids, reason).then((ok) => { if (ok) { this.stopSelecting() } }))
    },
    toggleDay(key) {
        const i = this.days.indexOf(key);
        if (i === -1) { this.days.push(key) } else { this.days.splice(i, 1) }
    },
    unblockDaysSelected() {
        if (! this.days.length) { return }
        const cells = [...this.days];
        this.askReason('Desbloquear ' + cells.length + ' día(s)', cells.map(k => document.querySelector(`[data-day='${k}']`)?.dataset.label || k).join(', '),
            (reason) => $wire.unblockDays(cells, reason).then((ok) => { if (ok) { this.days = [] } }))
    },
    askReason(title, text, action) {
        const info = document.createElement('div');
        info.className = 'small text-muted mb-2';
        info.textContent = text;
        Swal.fire({
            title: title,
            html: info,
            input: 'text',
            inputPlaceholder: 'Motivo (queda en el historial)',
            inputAttributes: { maxlength: 255 },
            inputValidator: (v) => (! v || v.trim().length < 3) ? 'Escribe un motivo (mínimo 3 letras).' : undefined,
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Desbloquear',
            cancelButtonText: 'Cancelar',
        }).then((result) => { if (result.isConfirmed) { action(result.value.trim()) } })
    },
    ask(d) {
        Swal.fire({
            title: d.title,
            html: d.html,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, sortear',
            cancelButtonText: 'Cancelar',
        }).then((result) => { if (result.isConfirmed) { $wire.draw(d.date) } })
    },
    done(d) {
        const html = document.createElement('div');
        html.innerHTML = '<p class=\'mb-3\'></p><div class=\'d-flex flex-wrap justify-content-center gap-2\'>'
            + '<a class=\'btn btn-primary\' target=\'_blank\' rel=\'noopener\'><i class=\'ti ti-file-text\'></i> Ver PDF</a>'
            + '<a class=\'btn btn-success\'><i class=\'ti ti-download\'></i> Descargar PDF</a></div>';
        html.querySelector('p').textContent = d.text;
        if (d.warning) {
            const warn = document.createElement('div');
            warn.className = 'alert alert-warning text-start small py-2 mb-3';
            warn.textContent = d.warning;
            html.querySelector('p').after(warn);
        }
        const links = html.querySelectorAll('a');
        links[0].href = d.pdfUrl;
        links[1].href = d.downloadUrl;
        Swal.fire({ title: d.title, html: html, icon: d.warning ? 'warning' : 'success', confirmButtonText: 'Cerrar', confirmButtonColor: '#6c757d' })
    },
    confirmThen(title, text, action, confirmText = 'Sí, quitar') {
        Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancelar',
        }).then((result) => { if (result.isConfirmed) { action() } })
    }
}" x-on:draw-confirm.window="ask($event.detail)" x-on:draw-done.window="done($event.detail)" x-on:resize.window.debounce.100ms="fitGrid()">

    {{-- Header --}}
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">{{ $simulating ? 'SIMULACIÓN DE SORTEOS' : 'SORTEOS' }} DE {{ \Illuminate\Support\Str::upper($monthName) }} DEL {{ $year }}</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-arrows-shuffle f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2"><span class="d-none d-md-block">Sorteos</span></a>
                </li>
                <li class="d-flex active"><a href="#" class="f-s-14">Sorteo diario</a></li>
            </ul>
        </div>
    </div>

    <div class="row table-section">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body">

                    {{-- Filtros y pendientes: el mes y el año van en la barra común (components/filtros), con los
                         días pendientes, que solo llevan a su mes (en ámbar, como siempre). Los botones del sorteo
                         no son filtros: van aparte, a la derecha, con su color. --}}
                    <div class="d-flex flex-wrap align-items-end gap-2 mb-2">
                        <x-filtros class="dr-filtros mb-0">
                            <x-filtros.acciones>
                                <x-boton color="secondary" icono="chevron-left" solo-icono wire:click="prevMonth">Mes anterior</x-boton>
                            </x-filtros.acciones>
                            <x-filtros.campo etiqueta="Mes" tipo="corto" para="sorteos-mes">
                                <select id="sorteos-mes" class="form-select form-select-sm" wire:model.live="month">
                                    @foreach(\App\Livewire\Draws\Index::MONTHS as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </x-filtros.campo>
                            <x-filtros.campo etiqueta="Año" tipo="corto" para="sorteos-anio">
                                <select id="sorteos-anio" class="form-select form-select-sm" wire:model.live="year">
                                    @foreach($years as $y)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endforeach
                                </select>
                            </x-filtros.campo>
                            <x-filtros.acciones>
                                <x-boton color="secondary" icono="chevron-right" solo-icono wire:click="nextMonth">Mes siguiente</x-boton>
                            </x-filtros.acciones>

                            <x-filtros.acciones class="dr-pending">
                                @if($simulating)
                                    <x-filtros.nota><i class="ti ti-flask"></i> Viendo una simulación: los sorteos reales no se muestran.</x-filtros.nota>
                                @elseif(count($drawable))
                                    <x-filtros.nota><i class="ti ti-clock"></i> Pendiente de sorteo:</x-filtros.nota>
                                    @foreach($drawableLabels as $date => $label)
                                        <button class="btn btn-sm btn-warning" wire:click="goToMonth('{{ $date }}')" title="Ir a ese mes">{{ $label }}</button>
                                    @endforeach
                                @else
                                    <x-filtros.nota class="text-success"><i class="ti ti-circle-check"></i> No hay días pendientes de sortear.</x-filtros.nota>
                                @endif
                            </x-filtros.acciones>
                        </x-filtros>

                        <div class="dr-acciones d-flex flex-wrap gap-2 align-self-end ms-auto">
                            @unless($simulating)
                                <button class="btn btn-sm btn-outline-primary" wire:click="openSimulation" title="Llenar el mes con sorteos de prueba, sin guardar nada">
                                    <i class="ti ti-flask"></i> Simular
                                </button>
                            @endunless
                            @if($canBlock && ! $simulating)
                                <button class="btn btn-sm" :class="selecting ? 'btn-primary' : 'btn-outline-primary'" x-on:click="selecting ? stopSelecting() : startSelecting()"
                                        title="Marcar varias placas en la tabla para bloquearlas o desbloquearlas">
                                    <i class="ti ti-checkbox"></i> <span x-text="selecting ? 'Terminar selección' : 'Bloqueo múltiple'">Bloqueo múltiple</span>
                                </button>
                            @endif
                            <button class="btn btn-sm btn-outline-secondary" wire:click="openBlocks" title="Placas que no entran al sorteo hasta desbloquearlas">
                                <i class="ti ti-lock"></i> Bloqueos
                                @if($blocks->isNotEmpty())
                                    <span class="badge bg-secondary ms-1">{{ $blocks->count() }}</span>
                                @endif
                            </button>
                            <button class="btn btn-sm btn-outline-secondary" wire:click="openHolidays">
                                <i class="ti ti-calendar-off"></i> Feriados
                            </button>
                            @if($canEditRules)
                                <button class="btn btn-sm btn-outline-secondary" title="Reglas de las amonestaciones"
                                        x-on:click="bootstrap.Modal.getOrCreateInstance(document.getElementById('drawSettingsModal')).show()">
                                    <i class="ti ti-settings"></i> Configuración
                                </button>
                            @endif
                        </div>
                    </div>

                    @if($simulating)
                        <div class="dr-sim alert alert-warning d-flex flex-wrap align-items-center gap-2 py-2 mb-2">
                            <div class="flex-grow-1">
                                <b><i class="ti ti-flask"></i> SIMULACIÓN — no se guarda nada.</b>
                                Cada día participan al azar entre {{ $simMin }} y {{ $simMax }} vehículos; al resto se le quitó el check.
                                <div class="small mt-1">
                                    {{ $simSummary['days'] }} días ·
                                    {{ $simSummary['minParticipants'] }}–{{ $simSummary['maxParticipants'] }} participantes por día ·
                                    {{ number_format($simSummary['numbers']) }} números ·
                                    <b>{{ $simSummary['repeats'] }}</b> repeticiones de franja ·
                                    <b>{{ $simSummary['repeatedNumbers'] }}</b> números repetidos en el mes ·
                                    {{ $simSummary['deviations'] }} desvíos ·
                                    B/M/A parejo (diferencia de 1 o menos) en {{ $simSummary['even'] }} de {{ $simSummary['vehicles'] }} vehículos, diferencia máxima {{ $simSummary['maxGap'] }}
                                </div>
                            </div>
                            <a class="btn btn-sm btn-export" href="{{ $simExportUrl }}"><i class="ti ti-file-spreadsheet"></i> Exportar Excel</a>
                            <button class="btn btn-sm btn-warning" wire:click="resimulate" wire:loading.attr="disabled" wire:target="resimulate"><i class="ti ti-refresh"></i> Otra simulación</button>
                            <button class="btn btn-sm btn-dark" wire:click="exitSimulation"><i class="ti ti-x"></i> Salir de la simulación</button>
                        </div>
                    @endif

                    @if($canBlock && ! $simulating)
                        <div class="dr-selbar" x-show="selecting" x-cloak>
                            <span><i class="ti ti-checkbox"></i> Marca las placas en la columna azul de la tabla.</span>
                            <div class="dr-selsearch">
                                <i class="ti ti-search"></i>
                                <input type="search" class="form-control form-control-sm" placeholder="Buscar placa, COD o conductor"
                                       x-model="q" x-ref="selSearch" x-on:keydown.escape.stop="q = ''">
                            </div>
                            <span class="small" x-show="words().length" x-cloak :class="visibleCount() ? 'text-muted' : 'text-danger fw-semibold'"
                                  x-text="visibleCount() ? visibleCount() + ' coinciden' : 'Ninguna placa coincide con «' + q.trim() + '»'"></span>
                            <span class="small text-primary fw-semibold" x-show="hiddenSelected()" x-cloak
                                  title="Siguen marcadas aunque la búsqueda no las muestre"
                                  x-text="hiddenSelected() + ' marcada(s) fuera de la búsqueda'"></span>
                            <button type="button" class="btn btn-sm btn-dark" :disabled="! toBlock.length" x-on:click="blockSelected()">
                                <i class="ti ti-lock"></i> Bloquear (<span x-text="toBlock.length">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-success" x-show="withBlocks().length" x-on:click="unblockSelected()"
                                    title="Quita todos los bloqueos vigentes de las placas marcadas">
                                <i class="ti ti-lock-open"></i> Desbloquear (<span x-text="withBlocks().length">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-light ms-auto" x-on:click="stopSelecting()">Cancelar</button>
                        </div>
                        {{-- El filtro va como regla CSS fuera del morph de Livewire: las filas no llevan
                             x-show y siguen actualizándose normal mientras hay una búsqueda escrita. --}}
                        <div wire:ignore><style x-text="filterCss()"></style></div>
                        <div class="dr-selbar dr-daybar" x-show="days.length" x-cloak>
                            <span><i class="ti ti-calendar-event"></i> <b x-text="days.length">0</b> día(s) con candado marcados.</span>
                            <button type="button" class="btn btn-sm btn-success" x-on:click="unblockDaysSelected()">
                                <i class="ti ti-lock-open"></i> Desbloquear esos días
                            </button>
                            <button type="button" class="btn btn-sm btn-light ms-auto" x-on:click="days = []">Limpiar</button>
                        </div>
                    @endif

                    @include('draws._light_legend', ['plates' => collect($rows)->filter(fn (array $row) => $row['active'] || $row['blocked'])->pluck('plate', 'id'), 'rules' => $sanctionRules])

                    {{-- wire:ignore.self: el alto lo pone fitGrid() y el morph de Livewire no debe quitarlo --}}
                    <div class="dr-scroll mb-2" wire:ignore.self>
                        <table class="table table-bordered table-hover dr-table mb-0">
                            <thead class="bg-primary">
                            <tr>
                                <th class="dr-sel" x-show="selecting" x-cloak title="Marcar todas las que entran al sorteo">
                                    <input type="checkbox" class="form-check-input m-0" x-on:change="toggleAll($event.target.checked)">
                                </th>
                                <th>Nº</th>
                                <th>COD</th>
                                <th class="dr-sticky">PLACA</th>
                                <th>COND.</th>
                                @forelse($days as $day)
                                    @php
                                        $result = $results[$day['date']] ?? null;
                                        $isOpen = ! $result && in_array($day['date'], $drawable, true);
                                        // Feriado laborable: se sortea normal y la columna va en rojo
                                        $holidayName = $workingHolidays[$day['date']] ?? null;
                                    @endphp
                                    <th class="dr-day {{ $isOpen ? 'dr-day-open' : '' }} {{ $result ? 'dr-day-done' : '' }} {{ ($day['sunday'] ?? false) ? 'dr-day-sunday' : '' }} {{ $holidayName ? 'dr-day-holiday' : '' }}" wire:key="head-{{ $day['date'] }}"
                                        @if($result) title="{{ $result['title'] }}{{ $holidayName ? ' · Feriado laborable: '.$holidayName : '' }} · clic para abrir el PDF del orden de salida" @elseif($day['sunday'] ?? false) title="Domingo: sorteo opcional, solo con las placas que elijas{{ $sundayTest ? ' · EN PRUEBA: no se guarda' : '' }}" @elseif($holidayName) title="Feriado laborable: {{ $holidayName }} · se sortea como cualquier día" @endif>
                                        <div class="small">{{ $day['weekday'] }}</div>
                                        <div class="fw-bold">{{ $day['n'] }}</div>
                                        @if($result)
                                            <div class="dr-day-meta">
                                                <a href="{{ $result['url'] }}" target="_blank" rel="noopener" class="stretched-link text-white text-decoration-none" aria-label="Abrir el PDF del orden de salida del {{ $day['weekday'] }} {{ $day['n'] }}"><i class="ti ti-list-numbers"></i>{{ $result['participants'] }}</a>
                                                @if($isDirector && $result['drawId'] && $result['drawId'] === $lastActiveDrawId)
                                                    <button type="button" class="btn btn-link btn-sm p-0 text-white dr-annul" wire:click.stop="openAnnul({{ $result['drawId'] }})" title="Anular este sorteo">
                                                        <i class="ti ti-ban"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        @elseif($isOpen && ($day['sunday'] ?? false))
                                            {{-- Domingo: primero se eligen en una lista quiénes participan --}}
                                            <button type="button" class="btn btn-sm btn-warning mt-1 px-2 py-0" wire:click="openSundayDraw('{{ $day['date'] }}')"
                                                    wire:loading.attr="disabled" wire:target="openSundayDraw,confirmDraw,draw">
                                                <i class="ti ti-arrows-shuffle"></i> Sortear
                                            </button>
                                        @elseif($isOpen)
                                            <button type="button" class="btn btn-sm btn-warning mt-1 px-2 py-0" wire:click="confirmDraw('{{ $day['date'] }}')"
                                                    wire:loading.attr="disabled" wire:target="confirmDraw,draw">
                                                <i class="ti ti-arrows-shuffle"></i> Sortear
                                            </button>
                                        @endif
                                    </th>
                                @empty
                                    <th>No hay días hábiles en este mes.</th>
                                @endforelse
                                <th class="text-center" title="Veces con número bajo en el mes (lunes a sábado)">B</th>
                                <th class="text-center" title="Veces con número medio en el mes (lunes a sábado)">M</th>
                                <th class="text-center" title="Veces con número alto en el mes (lunes a sábado)">A</th>
                            </tr>
                            </thead>

                            <tbody>
                            @forelse($rows as $i => $row)
                                @if($row['blocked'] && ! ($rows[$i - 1]['blocked'] ?? false))
                                    <tr class="dr-blocked-sep" wire:key="blocked-sep">
                                        <td colspan="{{ count($days) + 8 }}"><i class="ti ti-lock"></i> BLOQUEADAS TODO EL MES ({{ $bottomCount }}): no entran a ningún sorteo de {{ \Illuminate\Support\Str::lower($monthName) }}@if($canBlock && ! $simulating). Clic en un candado para desbloquear ese día.@endif</td>
                                    </tr>
                                @endif
                                @php
                                    $blockTip = $row['blocks']->map(fn ($b) => $b->tooltipHtml())->implode('').'<small class="dr-tip-hint">Clic para ver el historial de la placa</small>';
                                @endphp
                                <tr wire:key="row-{{ $row['id'] }}" data-search="{{ $row['search'] }}" @class(['dr-blocked' => $row['blocked']])>
                                    <td class="dr-sel" x-show="selecting" x-cloak>
                                        @if($row['active'] || $row['blocked'])
                                            <input type="checkbox" class="form-check-input m-0" data-sel="{{ $row['blocked'] ? 'blocked' : 'block' }}" data-plate="{{ $row['plate'] }}"
                                                   data-has-block="{{ $row['canLift'] ? 1 : 0 }}" value="{{ $row['id'] }}" x-model="toBlock" title="Marcar para bloquear o desbloquear">
                                        @endif
                                    </td>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $row['cod'] }}</td>
                                    <td class="dr-sticky">
                                        @if($row['active'] || $row['blocked'])
                                            <a href="#" class="dr-plate" wire:click.prevent="openHistory({{ $row['id'] }})"
                                               title="{{ $row['everBlocked'] ? 'Tiene bloqueos en su historial · ' : '' }}Ver historial de bloqueos y amonestaciones"><strong @class(['text-danger' => $row['everBlocked']])>{{ $row['plate'] }}</strong></a>
                                            @include('draws._light', ['light' => \App\Services\SanctionRules::lightOf($lights, $row['id']), 'rules' => $sanctionRules])
                                            @if($row['blocks']->isNotEmpty())
                                                <span @class(['badge dr-lock', 'bg-secondary' => $row['blocked'], 'bg-light text-dark border' => ! $row['blocked']])
                                                      wire:click="openHistory({{ $row['id'] }})" x-on:click="window.bootstrap?.Tooltip.getInstance($el)?.hide()" data-bs-toggle="tooltip" data-bs-html="true" data-bs-custom-class="dr-tip" data-bs-title="{{ $blockTip }}"><i class="ti ti-lock"></i>@if($row['blocks']->count() > 1) {{ $row['blocks']->count() }}@endif</span>
                                            @endif
                                        @else
                                            <a href="#" class="dr-plate" wire:click.prevent="openHistory({{ $row['id'] }})" title="Ya no entra al sorteo (inactivo o NT en rojo). Ver historial de bloqueos y amonestaciones"><strong class="text-danger">{{ $row['plate'] }}</strong></a>
                                        @endif
                                        @if($row['nt'])
                                            <span class="badge {{ $row['nt']['class'] }} {{ $row['nt']['text'] }}" title="{{ $row['nt']['title'] }}">{{ $row['nt']['abbr'] }}</span>
                                        @endif
                                        @if($row['retired'])
                                            {{-- Sigue en la grilla por los números que tuvo este mes --}}
                                            <span class="badge dr-retired-badge" title="Dada de baja{{ $row['retiredFrom'] ? ' el '.\App\Models\DrawBlock::dayLabel($row['retiredFrom']) : '' }}: ya no entra a ningún sorteo">BAJA{{ $row['retiredFrom'] ? ' '.\Illuminate\Support\Carbon::parse($row['retiredFrom'])->format('d/m') : '' }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $row['condition'] }}</td>

                                    @foreach($days as $day)
                                        @php
                                            $date = $day['date'];
                                            $cell = $cells[$date][$row['id']] ?? null;
                                            // Candado los días que estuvo o está bloqueada (desde que se registró hasta que se levantó)
                                            $lock = $lockedDays[$row['id']][$date] ?? null;
                                            $dayKey = $row['id'].'|'.$date;
                                            // Dada de baja: desde su fecha de baja (ese día incluido) ya no sale
                                            $retiredDay = $row['retired'] && $row['retiredFrom'] && $date >= $row['retiredFrom'];
                                            // Domingo: toda la columna va en gris. Feriado laborable: línea roja a los lados
                                            $dayCell = trim((($day['sunday'] ?? false) ? 'dr-sunday-cell' : '').' '.(isset($workingHolidays[$date]) ? 'dr-holiday-cell' : ''));
                                        @endphp
                                        @if($retiredDay && $cell && $cell->number !== null)
                                            <td class="text-center dr-retired-day {{ $dayCell }}" title="Le tocó el {{ $cell->number }}, pero está de baja desde el {{ \App\Models\DrawBlock::dayLabel($row['retiredFrom']) }}: ese número se salta"><s>{{ $cell->number }}</s></td>
                                        @elseif($retiredDay)
                                            <td class="text-center dr-retired-day {{ $dayCell }}" title="De baja desde el {{ \App\Models\DrawBlock::dayLabel($row['retiredFrom']) }}">baja</td>
                                        @elseif(! $cell && $lock && $canBlock && ! $simulating && $date >= $firstOpen && ! isset($frozenDays[$row['id']][$date]))
                                            <td class="text-center dr-locked dr-locked-open {{ $dayCell }}" data-day="{{ $dayKey }}" data-label="{{ $row['plate'] }} {{ \App\Models\DrawBlock::dayLabel($date) }}"
                                                :class="days.includes('{{ $dayKey }}') && 'dr-day-sel'" x-on:click="toggleDay('{{ $dayKey }}')"
                                                data-bs-toggle="tooltip" data-bs-html="true" data-bs-custom-class="dr-tip" data-bs-title="{{ $lock->tooltipHtml().'<small class="dr-tip-hint">Clic para marcar este día y desbloquearlo</small>' }}">
                                                <i class="ti" :class="days.includes('{{ $dayKey }}') ? 'ti-lock-open' : 'ti-lock'"></i>
                                            </td>
                                        @elseif(! $cell && $lock)
                                            {{-- Desbloqueada con el día ya sorteado: el candado se queda y el aviso dice por qué --}}
                                            <td class="text-center dr-locked {{ $dayCell }}" data-bs-toggle="tooltip" data-bs-html="true" data-bs-custom-class="dr-tip"
                                                data-bs-title="{{ $lock->tooltipHtml().($lock->liftedAfterDrawOf($date) ? '<small class="dr-tip-hint">Se desbloqueó el '.$lock->unblocked_at->format('d/m H:i').', cuando este día ya estaba sorteado</small>' : '') }}"><i class="ti ti-lock"></i></td>
                                        @elseif(isset($results[$date]))
                                            @if(! $cell)
                                                <td class="{{ $dayCell }}"></td>
                                            @elseif($cell->number === null)
                                                <td class="text-center text-muted {{ $dayCell }}" title="No participó">—</td>
                                            @else
                                                @php $isRepeated = in_array($cell->number, $row['repeatedNumbers'][($day['sunday'] ?? false) ? 'sunday' : 'week'], true); @endphp
                                                <td class="text-center dr-{{ $cell->band }} {{ $isRepeated ? 'dr-repeat' : '' }} {{ $dayCell }}"
                                                    title="{{ $bandLabels[$cell->band] }}@if($cell->deviated) · no siguió el ciclo: venía de {{ \Illuminate\Support\Str::lower($bandLabels[$cell->previous_band]) }} y le tocaba {{ \Illuminate\Support\Str::lower($bandLabels[\App\Models\DrawEntry::nextBand($cell->previous_band)]) }}@endif @if($isRepeated) · número repetido en el mes @endif">
                                                    {{ $cell->number }}@if($cell->deviated)<sup>*</sup>@endif
                                                </td>
                                            @endif
                                        @elseif(($day['sunday'] ?? false) && $row['active'] && in_array($date, $drawable, true) && in_array($row['id'], $eligible[$date] ?? [], true))
                                            {{-- Domingo: se elige en la lista de "Sortear"; aquí solo se ve quién quedó elegido --}}
                                            <td class="text-center dr-open dr-sunday-cell">
                                                @if(in_array((string) $row['id'], $included[$date] ?? [], true))
                                                    <i class="ti ti-check text-success" title="Elegida para el sorteo del domingo"></i>
                                                @endif
                                            </td>
                                        @elseif($row['active'] && in_array($date, $drawable, true) && in_array($row['id'], $eligible[$date] ?? [], true))
                                            <td class="text-center dr-open {{ $dayCell }}">
                                                @if(isset($checksLockedOn[$date]))
                                                    {{-- Casillas cerradas (DRAWS_LOCK_CHECKS): entran todas; para sacar una placa hay que bloquearla --}}
                                                    <input type="checkbox" class="form-check-input m-0" checked disabled
                                                           title="Participa el {{ $drawableLabels[$date] }}. Las casillas están cerradas: para que no entre, bloquéala.">
                                                @else
                                                    <input type="checkbox" class="form-check-input m-0" wire:model="included.{{ $date }}" value="{{ $row['id'] }}"
                                                           title="Desmarca para que no participe el {{ $drawableLabels[$date] }}">
                                                @endif
                                            </td>
                                        @elseif($row['active'] && $row['retiredFrom'] && $date >= $row['retiredFrom'] && in_array($date, $drawable, true))
                                            <td class="text-center text-muted {{ $dayCell }}" title="De baja desde el {{ \App\Models\DrawBlock::dayLabel($row['retiredFrom']) }}"><i class="ti ti-user-off"></i></td>
                                        @else
                                            <td class="{{ $dayCell }}"></td>
                                        @endif
                                    @endforeach

                                    <td class="text-center dr-low">{{ $row['counts']['low'] }}</td>
                                    <td class="text-center dr-mid">{{ $row['counts']['mid'] }}</td>
                                    <td class="text-center dr-high">{{ $row['counts']['high'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($days) + 8 }}" class="text-center text-muted">No hay vehículos activos.</td></tr>
                            @endforelse
                            </tbody>

                            <tfoot class="bg-primary">
                            <tr>
                                <td x-show="selecting" x-cloak></td>
                                <td colspan="2"></td>
                                <td class="dr-sticky">PARTICIPAN</td>
                                <td></td>
                                @foreach($days as $day)
                                    <td @class(['text-center', 'dr-sunday-cell' => $day['sunday'] ?? false, 'dr-holiday-cell' => isset($workingHolidays[$day['date']])])>{{ $results[$day['date']]['participants'] ?? '' }}</td>
                                @endforeach
                                <td colspan="3"></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Leyenda --}}
                    <div class="small text-muted">
                        <div class="d-flex flex-wrap gap-3 mb-1">
                            <span><span class="dr-swatch dr-low"></span>Bajo: primer tercio de los números del día</span>
                            <span><span class="dr-swatch dr-mid"></span>Medio: segundo tercio</span>
                            <span><span class="dr-swatch dr-high"></span>Alto: último tercio</span>
                            <span><b>*</b> no pudo seguir el ciclo ese día</span>
                            <span><b>—</b> no participó</span>
                            <span><i class="ti ti-lock"></i> bloqueada: todos los días (abajo) o solo algunos días de la semana (candado en esos días)</span>
                            <span><span class="dr-swatch" style="outline: 2px solid #dc2626; outline-offset: -2px;"></span>número repetido en el mes</span>
                            @if(collect($days)->contains('sunday', true))
                                <span><span class="dr-swatch" style="background: #64748b;"></span>domingo: sorteo aparte, no cuenta en B/M/A</span>
                            @endif
                            @if($workingHolidays !== [])
                                <span><span class="dr-swatch" style="background: #dc2626;"></span>feriado laborable: se sortea como cualquier día</span>
                            @endif
                        </div>
                        <div>Cada vehículo rota bajo → medio → alto → bajo, nunca repite franja dos sorteos seguidos ni un número dentro del mes. Se sortea de lunes a sábado; el feriado no laborable se salta y el laborable se sortea normal (columna en rojo); el domingo es opcional, solo con las placas que se elijan, y va aparte: tiene su propia rotación y sus propios números, y no cuenta para los de lunes a sábado. Los NT en rojo ({{ \App\Models\Vehicle::NOT_WORKING_DROP_DAYS }}+ días sin trabajar) no entran al sorteo.</div>
                        @if($monthHolidays->isNotEmpty())
                            <div>Feriados del mes:
                                {{ $monthHolidays->map(fn ($h) => $h->date->format('d/m').' '.$h->description.($h->working ? ' (laborable)' : ' (no se sortea)'))->implode(' · ') }}
                            </div>
                        @endif
                    </div>

                    {{-- Anulados --}}
                    @if($annulledDraws->isNotEmpty())
                        <div class="mt-3">
                            <h6 class="mb-2"><i class="ti ti-ban text-danger"></i> Sorteos anulados en el mes</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0 small">
                                    <thead>
                                    <tr><th>Día</th><th>Sorteado por</th><th>Anulado por</th><th>Cuándo</th><th>Motivo</th><th></th></tr>
                                    </thead>
                                    <tbody>
                                    @foreach($annulledDraws as $annulled)
                                        <tr wire:key="annulled-{{ $annulled->id }}">
                                            <td>{{ $annulled->date->format('d/m/Y') }}</td>
                                            <td>{{ $annulled->drawnBy?->name ?? '—' }} <span class="text-muted">{{ $annulled->created_at->format('d/m H:i') }}</span></td>
                                            <td>{{ $annulled->annulledBy?->name ?? '—' }}</td>
                                            <td>{{ $annulled->annulled_at->format('d/m/Y H:i') }}</td>
                                            <td class="celda-texto" style="white-space: normal;">{{ $annulled->annul_reason }}</td>
                                            <td><a href="{{ route('draws.pdf', $annulled) }}" target="_blank" rel="noopener" title="PDF del sorteo anulado"><i class="ti ti-file-text"></i></a></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>

    {{-- Modal: anular sorteo --}}
    <div class="modal fade" id="annulDrawModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" wire:submit.prevent="annul">
                <div class="modal-header">
                    <h5 class="modal-title">Anular sorteo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if($annulTarget)
                        <p class="mb-2">Se anulará el sorteo del <b>{{ $annulTarget->date->format('d/m/Y') }}</b> ({{ $annulTarget->participants }} vehículos). Queda en el historial y el día vuelve a quedar libre.</p>
                    @endif
                    <label class="form-label" for="annulReason">Motivo</label>
                    <textarea id="annulReason" rows="3" class="form-control @error('annulReason') is-invalid @enderror" wire:model="annulReason" maxlength="255"></textarea>
                    @error('annulReason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" wire:loading.attr="disabled" wire:target="annul"><i class="ti ti-ban"></i> Anular</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: configuración de Sorteos (director, gerente y administrador): por ahora, las reglas de
         las amonestaciones (SanctionRules). Lo escrito vuelve a lo guardado al cerrar sin guardar. --}}
    @if($canEditRules)
        <div class="modal fade" id="drawSettingsModal" tabindex="-1" aria-hidden="true" wire:ignore.self
             x-data="{
                 saved: { strikes: {{ $sanctionRules['strikes'] }}, distinct: {{ $sanctionRules['days_distinct'] }}, repeated: {{ $sanctionRules['days_repeated'] }} },
                 strikes: {{ $sanctionRules['strikes'] }},
                 distinct: {{ $sanctionRules['days_distinct'] }},
                 repeated: {{ $sanctionRules['days_repeated'] }},
                 saving: false,
                 save() {
                     if (this.saving) { return }
                     this.saving = true;
                     $wire.saveSanctionRules(this.strikes, this.distinct, this.repeated).then((ok) => {
                         this.saving = false;
                         if (ok) { this.saved = { strikes: this.strikes, distinct: this.distinct, repeated: this.repeated }; hideModal('drawSettingsModal') }
                     });
                 },
             }"
             x-on:hidden-bs-modal.dot="strikes = saved.strikes; distinct = saved.distinct; repeated = saved.repeated">
            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                <form class="modal-content" x-on:submit.prevent="save()">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="ti ti-settings"></i> Configuración de Sorteos</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <h6 class="fw-bold mb-1"><i class="ti ti-hand-stop"></i> Amonestaciones</h6>
                        <p class="small text-muted mb-3">La amonestación es una llamada de atención: sola no bloquea. Cuando la placa junta las que pide la regla, se suspende sola: menos días si los motivos son distintos, más si se repite un motivo (sin domingos ni feriados no laborables). Después la cuenta vuelve a empezar, aunque la nueva amonestación repita un motivo de antes.</p>
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label mb-1" for="ruleStrikes">Amonestaciones para suspender</label>
                                <input type="number" id="ruleStrikes" class="form-control" style="max-width: 120px;" x-model.number="strikes"
                                       min="{{ \App\Services\SanctionRules::MIN_STRIKES }}" max="{{ \App\Services\SanctionRules::MAX_STRIKES }}">
                                <div class="form-text">De {{ \App\Services\SanctionRules::MIN_STRIKES }} a {{ \App\Services\SanctionRules::MAX_STRIKES }}.</div>
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="ruleDaysDistinct">Días si los motivos son distintos</label>
                                <input type="number" id="ruleDaysDistinct" class="form-control" x-model.number="distinct"
                                       min="{{ \App\Services\SanctionRules::MIN_DAYS }}" max="{{ \App\Services\SanctionRules::MAX_DAYS }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-1" for="ruleDaysRepeated">Días si se repite el motivo</label>
                                <input type="number" id="ruleDaysRepeated" class="form-control" x-model.number="repeated"
                                       min="{{ \App\Services\SanctionRules::MIN_DAYS }}" max="{{ \App\Services\SanctionRules::MAX_DAYS }}">
                            </div>
                            <div class="col-12 form-text mt-0">Días de sorteo, de {{ \App\Services\SanctionRules::MIN_DAYS }} a {{ \App\Services\SanctionRules::MAX_DAYS }}.</div>
                        </div>
                        <div class="alert alert-light border small py-2 mt-3 mb-0">
                            <i class="ti ti-info-circle"></i> Vale para las próximas suspensiones; las que ya están puestas no cambian.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" :disabled="saving"><i class="ti ti-device-floppy"></i> Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal: simular --}}
    <div class="modal fade" id="simulateModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" wire:submit.prevent="simulate">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti ti-flask"></i> Simular {{ $monthName }} {{ $year }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Llena todos los días hábiles del mes con el mismo algoritmo de los sorteos reales. Cada día participan al azar entre el mínimo y el máximo de vehículos; al resto se le quita el check. <b>No se guarda nada.</b></p>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label mb-1" for="simMin">Mínimo por día</label>
                            <input type="number" id="simMin" min="1" class="form-control @error('simMin') is-invalid @enderror" wire:model="simMin">
                            @error('simMin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label mb-1" for="simMax">Máximo por día</label>
                            <input type="number" id="simMax" min="1" class="form-control @error('simMax') is-invalid @enderror" wire:model="simMax">
                            @error('simMax') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simulate"><i class="ti ti-flask"></i> Simular</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: placas bloqueadas --}}
    <div class="modal fade" id="blocksModal" tabindex="-1" aria-hidden="true" wire:ignore.self
         x-data="listSearch" x-on:hidden-bs-modal.dot="q = ''">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti ti-lock"></i> Placas bloqueadas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Los días que cubre un bloqueo, la placa no entra al sorteo ni a la simulación (candado en la grilla). Si ya no entra a ningún sorteo que queda del mes, va abajo de todo. Queda registrado quién, cuándo y por qué; el historial de cada placa se ve con clic en la placa.</p>

                    <div class="alert alert-light border small py-2 mb-3">
                        @if($canBlock)
                            <i class="ti ti-info-circle"></i> Para bloquear, usa <b>Bloqueo múltiple</b> en la tabla, marca las placas y pulsa <b>Bloquear</b>: todo el mes, un rango de fechas, días específicos o hasta desbloquearla.
                            Para que entre un día suelto (por ejemplo un sábado), haz clic en sus candados de la grilla, puedes marcar varios, y pulsa <b>Desbloquear esos días</b> con el motivo.
                            @unless($canUnblockAll)
                                <div class="mt-1"><i class="ti ti-alert-circle"></i> Como controlador solo puedes desbloquear los bloqueos que pusiste tú hoy; los demás los quita el director, el gerente o el administrador.</div>
                            @endunless
                            {{-- Sólidos y grandes: con borde solo casi no se veían --}}
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                <button type="button" class="btn btn-warning text-dark fw-bold px-4 shadow-sm"
                                        x-on:click="$dispatch('sanction-mode', 'warn'); hideModal('blocksModal'); setTimeout(() => bootstrap.Modal.getOrCreateInstance(document.getElementById('sanctionModal')).show(), 350)">
                                    <i class="ti ti-hand-stop"></i> Amonestar placas
                                </button>
                                <button type="button" class="btn btn-danger fw-bold px-4 shadow-sm"
                                        x-on:click="$dispatch('sanction-mode', 'direct'); hideModal('blocksModal'); setTimeout(() => bootstrap.Modal.getOrCreateInstance(document.getElementById('sanctionModal')).show(), 350)">
                                    <i class="ti ti-gavel"></i> Sancionar placas
                                </button>
                            </div>
                            <div class="text-muted mt-2">Amonestar no bloquea: es una llamada de atención. Pero {{ \App\Services\SanctionRules::ruleSentence($sanctionRules) }} (sin domingos). Sancionar suspende en el acto los días que elijas. La regla la cambian el director, el gerente y los administradores en Configuración.</div>
                        @else
                            Solo el director, el gerente, los administradores y los controladores pueden bloquear y amonestar placas. Desbloquear: el director, el gerente y los administradores (los controladores, solo los bloqueos que pusieron ellos mismos hoy).
                        @endif
                    </div>

                    @include('draws._kind_legend')

                    @if($blocks->isNotEmpty())
                        <input type="search" class="form-control form-control-sm mb-2" style="max-width: 320px;"
                               placeholder="Buscar placa, COD o conductor" x-model="q">
                    @endif

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0 small dr-list">
                            <thead>
                            <tr><th>Nº</th><th>COD</th><th>Placa</th><th>Conductor</th><th>Fecha y hora</th><th>Usuario</th><th>Tipo</th><th>Periodo</th><th>Motivo</th><th></th></tr>
                            </thead>
                            <tbody>
                            @forelse($blocks as $block)
                                <tr wire:key="block-{{ $block->id }}"
                                    data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($block->vehicle?->plate.' '.$block->vehicle?->sort_order.' '.$block->vehicle?->driver?->name)) }}"
                                    x-show="hits($el.dataset.search)">
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="text-center">{{ $block->vehicle?->sort_order ?? '—' }}</td>
                                    <td class="dr-nowrap">
                                        <a href="#" class="dr-plate" title="Ver historial de bloqueos y amonestaciones"
                                           x-on:click.prevent="hideModal('blocksModal'); $wire.openHistory({{ $block->vehicle_id }})"><strong>{{ $block->vehicle?->plate ?? '—' }}</strong></a>
                                    </td>
                                    <td title="{{ $block->vehicle?->driver?->name }}">{{ \App\Services\DrawService::firstName($block->vehicle?->driver?->name) ?: '—' }}</td>
                                    <td class="dr-nowrap">{{ $block->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ \App\Models\DrawBlock::userLabel($block->blockedBy) }}</td>
                                    <td>{{ $block->kindName() }}</td>
                                    <td class="celda-texto" style="white-space: normal;">
                                        {{ $block->periodLabel() }}
                                        @if($block->exceptions->isNotEmpty())
                                            @foreach($block->exceptions as $exception)
                                                @include('draws._unblocked_day', ['exception' => $exception])
                                            @endforeach
                                        @endif
                                    </td>
                                    <td class="fw-semibold celda-texto" style="white-space: normal; color: {{ $block->kindColor() }};">{{ $block->reason }}</td>
                                    <td class="text-end dr-nowrap">
                                        @if($canBlock && $block->canBeLiftedBy(auth()->user()))
                                            <button type="button" class="btn btn-sm btn-outline-success py-0"
                                                    x-on:click="hideModal('blocksModal'); askReason('Desbloquear ' + @js($block->vehicle?->plate ?? ''), @js($block->periodLabel().' · vuelve a entrar desde el próximo sorteo.'), (reason) => $wire.unblockVehicle({{ $block->id }}, reason))">
                                                <i class="ti ti-lock-open"></i> Desbloquear
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="text-center text-muted">No hay placas bloqueadas.</td></tr>
                            @endforelse
                            @if($blocks->isNotEmpty())
                                <tr x-show="! anyHit()" x-cloak>
                                    <td colspan="10" class="text-center text-muted">Ninguna placa bloqueada coincide con «<span x-text="q.trim()"></span>».</td>
                                </tr>
                            @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('draws._block-form')
    @include('draws._sanction-form')

    {{-- Modal: historial de sanciones de una placa --}}
    <div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-history"></i> Historial de bloqueos y amonestaciones
                        @if($historyVehicle)
                            · <strong>{{ $historyVehicle->plate }}</strong>
                        @endif
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if($historyVehicle)
                        @include('draws._sanctions', ['history' => $history, 'vehicle' => $historyVehicle])
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: sorteo del domingo. Se eligen (selección múltiple) las placas que SOLO participan;
         empiezan sin marcar. La selección vive en Alpine y se manda al confirmar. --}}
    <div class="modal fade" id="sundayDrawModal" tabindex="-1" aria-hidden="true" wire:ignore.self
         x-data="{
             date: null,
             selected: [],
             q: '',
             visibleIds() {
                 return [...$el.querySelectorAll('[data-sunday-row]')].filter(r => r.style.display !== 'none').map(r => Number(r.dataset.id))
             },
         }"
         x-on:sunday-draw-open.window="date = $event.detail.date; selected = ($event.detail.selected || []).map(Number); q = ''; $nextTick(() => bootstrap.Modal.getOrCreateInstance($el).show())">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-arrows-shuffle"></i> Sorteo del domingo
                        @if($sundayDate)
                            <small class="text-muted fw-normal">· {{ \App\Models\Draw::dayTitleFor($sundayDate) }}</small>
                        @endif
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-2">
                        Marca las placas que <b>sí</b> trabajan este domingo: solo ellas entran al sorteo.
                        Salen las activas, sin las bloqueadas ni las NT en rojo.
                    </p>
                    <div class="dr-sunday-stats mb-2">
                        <span><b>{{ $sundayVehicles->count() }}</b> placa(s) pueden entrar</span>
                        <span class="is-picked"><b x-text="selected.length">0</b> elegida(s)</span>
                    </div>
                    <div class="d-flex gap-2 mb-2">
                        <input type="search" class="form-control form-control-sm" placeholder="Buscar placa o conductor" x-model="q">
                        <button type="button" class="btn btn-sm btn-outline-primary text-nowrap"
                                x-on:click="selected = [...new Set([...selected, ...visibleIds()])]">Marcar todas</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" x-on:click="selected = []">Quitar todas</button>
                    </div>
                    <div class="dr-sunday-list border rounded">
                        @if($sundayVehicles->isNotEmpty())
                            <div class="dr-sunday-head" aria-hidden="true">
                                <span class="dr-sunday-check"></span>
                                <span class="dr-sunday-n">#</span>
                                <span class="dr-sunday-cod">Cod</span>
                                <span class="dr-sunday-plate">Placa</span>
                                <span>Conductor</span>
                                <span class="ms-auto">Cond.</span>
                            </div>
                        @endif
                        @forelse($sundayVehicles as $vehicle)
                            @php $firstName = \App\Services\DrawService::firstName($vehicle->driver?->name); @endphp
                            <label data-sunday-row data-id="{{ $vehicle->id }}" wire:key="sunday-{{ $vehicle->id }}"
                                   data-search="{{ \Illuminate\Support\Str::lower($vehicle->plate.' '.$vehicle->sort_order.' '.$vehicle->driver?->name) }}"
                                   x-show="! q || $el.dataset.search.includes(q.toLowerCase())">
                                <input type="checkbox" class="form-check-input" value="{{ $vehicle->id }}" x-model.number="selected">
                                <span class="dr-sunday-n text-muted small">{{ $loop->iteration }}</span>
                                <span class="dr-sunday-cod text-muted small">{{ $vehicle->sort_order }}</span>
                                <strong class="dr-sunday-plate">{{ $vehicle->plate }}</strong>
                                <span class="text-muted small">{{ $firstName }}</span>
                                <span class="ms-auto small text-muted">{{ $vehicle->condition }}</span>
                            </label>
                        @empty
                            <div class="text-center text-muted small py-3">No hay placas que puedan entrar este domingo.</div>
                        @endforelse
                    </div>
                </div>
                <div class="modal-footer">
                    <span class="me-auto small text-muted"><b x-text="selected.length">0</b> elegida(s)</span>
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-sm btn-warning" :disabled="! selected.length"
                            x-on:click="$wire.confirmSundayDraw(date, selected)" wire:loading.attr="disabled" wire:target="confirmSundayDraw">
                        <i class="ti ti-arrows-shuffle"></i> Sortear con <span x-text="selected.length">0</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: feriados --}}
    <div class="modal fade" id="holidaysModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Feriados {{ $year }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small py-2 mb-3">
                        <i class="ti ti-info-circle"></i> <b>No laborable</b>: ese día no se sortea. <b>Laborable</b>: se sortea como cualquier día y su columna sale en rojo en la grilla.
                    </div>

                    <form class="row g-2 align-items-start mb-3" wire:submit.prevent="addHoliday">
                        <div class="col-sm-3">
                            <label class="form-label mb-1" for="holidayDate">Fecha</label>
                            <input type="date" id="holidayDate" class="form-control form-control-sm @error('holidayDate') is-invalid @enderror" wire:model="holidayDate">
                            @error('holidayDate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label mb-1" for="holidayDescription">Descripción</label>
                            <input type="text" id="holidayDescription" class="form-control form-control-sm @error('holidayDescription') is-invalid @enderror" wire:model="holidayDescription" maxlength="100" placeholder="Ej. Día no laborable">
                            @error('holidayDescription') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label mb-1 d-none d-sm-block">&nbsp;</label>
                            <div class="form-check form-switch pt-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="holidayWorking" wire:model="holidayWorking">
                                <label class="form-check-label" for="holidayWorking">Laborable (se sortea)</label>
                            </div>
                        </div>
                        <div class="col-sm-2 d-grid">
                            <label class="form-label mb-1 d-none d-sm-block">&nbsp;</label>
                            <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="addHoliday"><i class="ti ti-plus"></i> Agregar</button>
                        </div>
                    </form>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted">{{ $yearHolidays->count() }} feriado(s) en {{ $year }}</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="loadNationalHolidays" wire:loading.attr="disabled" wire:target="loadNationalHolidays">
                            <i class="ti ti-download"></i> Cargar feriados nacionales {{ $year }}
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead>
                            <tr><th>Fecha</th><th>Día</th><th>Descripción</th><th>Laborable</th><th></th></tr>
                            </thead>
                            <tbody>
                            @forelse($yearHolidays as $holiday)
                                {{-- El tipo va en la llave: al cambiar, la fila se vuelve a dibujar con el interruptor en su sitio --}}
                                <tr wire:key="holiday-{{ $holiday->id }}-{{ (int) $holiday->working }}">
                                    <td>{{ $holiday->date->format('d/m/Y') }}</td>
                                    <td>{{ \App\Services\DrawService::weekdayLabel($holiday->date) }}</td>
                                    <td>{{ $holiday->description }}</td>
                                    <td>
                                        {{-- .prevent: el interruptor solo cambia cuando el servidor acepta el cambio --}}
                                        <div class="form-check form-switch d-inline-flex align-items-center gap-2 mb-0 ps-0">
                                            <input class="form-check-input float-none ms-0 mt-0" type="checkbox" role="switch" id="holidayWorking{{ $holiday->id }}" @checked($holiday->working)
                                                   x-on:click.prevent="$wire.toggleHolidayWorking({{ $holiday->id }})"
                                                   title="{{ $holiday->working ? 'Se sortea como cualquier día. Clic para pasarlo a no laborable.' : 'Ese día no se sortea. Clic para pasarlo a laborable.' }}">
                                            <label class="form-check-label small {{ $holiday->working ? 'text-danger fw-semibold' : 'text-muted' }}" for="holidayWorking{{ $holiday->id }}">{{ $holiday->working ? 'Sí, se sortea' : 'No se sortea' }}</label>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-link text-danger p-0" title="Quitar feriado"
                                                x-on:click="confirmThen('¿Quitar el feriado?', @js($holiday->date->format('d/m/Y').' '.$holiday->description), () => $wire.deleteHoliday({{ $holiday->id }}))">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">No hay feriados cargados para {{ $year }}.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
