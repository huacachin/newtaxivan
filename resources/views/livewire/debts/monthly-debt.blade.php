<div class="container-fluid">
    {{-- Header / migas --}}
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">DEUDA</h4>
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
                    <a href="#" class="f-s-14">Deuda mensual</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="row table-section">



        {{-- Tabla (estilo Payments) --}}
        <div class="col-xl-12">
            <div class="card">

                <div class="card-body">
                    <div class="row my-2">
                        <div class="col-12">
                            <div class="d-flex flex-wrap align-items-end gap-2 overflow-auto py-1">

                                <!-- Buscar placa -->
                                <div class="flex-shrink-0" >
                                    <label class="form-label mb-1">Buscar placa</label>
                                    <input type="search"
                                           class="form-control form-control-sm"
                                           placeholder="ABC123"
                                           wire:model="search">
                                </div>

                                <!-- Pegar varias placas (columna de Excel) -->
                                <button type="button" class="btn btn-sm btn-outline-dark flex-shrink-0 align-self-end"
                                        title="Pegar una lista de placas (p. ej. la columna Placa de un Excel) para ver solo esas"
                                        wire:click="openPlateList">
                                    <i class="ti ti-clipboard-list f-s-12"></i> Pegar placas
                                </button>



                                <!-- Mes -->
                                <div class="flex-shrink-0" >
                                    <label class="form-label mb-1">Mes</label>
                                    <select class="form-select form-select-sm" wire:model="month">
                                        @foreach($months as $val => $label)
                                            <option value="{{ $val }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Año -->
                                <div class="flex-shrink-0">
                                    <label class="form-label mb-1">Año</label>
                                    <select class="form-select form-select-sm" wire:model="year">
                                        @foreach($years as $y)
                                            <option value="{{ $y }}">{{ $y }}</option>
                                        @endforeach
                                    </select>
                                </div>



                                <!-- Condición -->
                                <div class="flex-shrink-0">
                                    <label class="form-label mb-1">Condición</label>
                                    <select class="form-select form-select-sm" wire:model="condition">
                                        <option value="">Todas</option>
                                        <option value="DT">DT</option>
                                        <option value="GN">GN</option>
                                        <option value="EX">EX</option>
                                        <option value="EX5">EX5</option>
                                        <option value="Exonerado">Exonerado</option>
                                        <option value="Amortizado">Amortizado</option>
                                        <option value="PEN" title="Con deuda pendiente (columna PEND mayor a 0)">PEN</option>
                                    </select>
                                </div>

                                <button class="btn btn-sm btn-dark flex-shrink-0 align-self-end" wire:click="$refresh">
                                    <i class="ti ti-search f-s-12"></i>
                                </button>

                                <!-- Exportar -->
                                <button class="btn btn-sm btn-export flex-shrink-0 align-self-end"
                                        wire:click="export">
                                    <i class="ti ti-file-analytics f-s-12"></i>
                                </button>

                                <!-- Ir al final -->
                                <button id="down"
                                        class="btn btn-sm btn-primary flex-shrink-0 align-self-end" >
                                    <i class="fa-solid fa-angle-down"></i>
                                </button>

                            </div>
                        </div>
                    </div>
                    {{-- ════════ Filtro por placas pegadas ════════ --}}
                    @if($plateList)
                        <div class="alert alert-info d-flex flex-wrap align-items-center gap-2 py-2 px-3 mb-2 small">
                            <i class="ti ti-filter"></i>
                            <span>
                                Viendo solo las <strong>{{ count($plateList) }}</strong> placas pegadas:
                                <strong>{{ count($plateList) - count($plateListMissing) }}</strong> en la tabla de {{ $months[$month] ?? '' }} {{ $year }}.
                                @if($plateListMissing)
                                    <span class="text-danger">No aparecen: <strong>{{ implode(', ', $plateListMissing) }}</strong>.</span>
                                @endif
                            </span>
                            <span class="ms-auto d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-dark py-0" wire:click="openPlateList">Cambiar lista</button>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0" wire:click="clearPlateList">Quitar filtro</button>
                            </span>
                        </div>
                    @endif

                    {{-- ════════ Exoneración masiva (solo director y administrador) ════════ --}}
                    @if($canExonerate)
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2" x-data>
                            <button type="button" class="btn btn-sm btn-outline-dark" wire:click="selectPending">
                                <i class="ti ti-checkbox f-s-12"></i> Marcar las que tienen pendiente
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" x-show="$wire.selected.length > 0" wire:click="clearSelection">
                                Quitar marcas
                            </button>
                            <button type="button" class="btn btn-sm btn-danger" x-bind:disabled="$wire.selected.length === 0"
                                    wire:click="openBulk" wire:loading.attr="disabled" wire:target="openBulk">
                                <i class="ti ti-discount f-s-12"></i> Exonerar seleccionadas (<span x-text="$wire.selected.length">0</span>)
                            </button>
                        </div>

                        @if($batches)
                            <div class="border rounded p-2 mb-2 small" style="background:#f8fafc">
                                <div class="fw-semibold mb-1">Exoneraciones masivas de este mes</div>
                                @foreach($batches as $batch)
                                    <div class="d-flex flex-wrap align-items-center gap-2 py-1" wire:key="batch-{{ $batch['id'] }}">
                                        <span>
                                            {{ $batch['at'] }} · {{ $batch['user'] ?: '—' }} · “{{ $batch['reason'] }}” ·
                                            <strong>{{ $batch['plates'] }} placa(s)</strong> · <strong>S/ {{ number_format($batch['total'], 2) }}</strong>
                                        </span>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0"
                                                wire:click="undoBatch('{{ $batch['id'] }}')"
                                                wire:confirm="¿Deshacer la exoneración de {{ $batch['plates'] }} placa(s) por S/ {{ number_format($batch['total'], 2) }}? Ese monto vuelve a quedar pendiente en cada placa.">
                                            Deshacer
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    {{-- ════════ MOBILE: cards de deuda mensual ════════ --}}
                    <div class="d-md-none list-cards">
                        @forelse($rows as $r)
                            @php
                                $pending = (float)($r['pending'] ?? 0);
                                $hasPending = $pending > 0;
                                $cardClass = $hasPending ? 'list-card list-card--danger' : 'list-card';
                            @endphp
                            {{-- Clave por deuda (no por posición): si al filtrar se reusara la casilla de otra placa, quedaría mal marcada --}}
                            <article class="{{ $cardClass }}" wire:key="card-{{ $r['id'] }}">
                                <header class="list-card__head">
                                    <div class="list-card__title-wrap">
                                        @if($canExonerate && $hasPending)
                                            <input type="checkbox" class="form-check-input" value="{{ $r['id'] }}" wire:model="selected" aria-label="Marcar para exonerar">
                                        @endif
                                        <span class="list-card__index">{{ $loop->iteration }}</span>
                                        <span class="list-card__title list-card__title--plate">{{ $r['plate'] }}</span>
                                        @if(! empty($r['retired']))
                                            <span class="badge" style="background:#475569;color:#fff;font-weight:600" title="Placa dada de baja: deuda de antes de la baja">{{ $r['retired'] }}</span>
                                        @endif
                                        @if($r['condition'])
                                            <span class="list-chip">{{ $r['condition'] }}</span>
                                        @endif
                                    </div>
                                    @hasanyrole('director|gerente|administrador')
                                        @if(($r['total'] ?? 0) > 0)
                                            <a href="{{ route('debts.monthly.detail', ['id' => $r['id']]) }}" target="_blank" rel="noopener" class="list-card__edit" aria-label="Editar">
                                                <i class="ti ti-edit"></i>
                                            </a>
                                        @endif
                                    @endhasanyrole
                                </header>

                                <div class="list-card__subtitle">
                                    {{ $r['days_late'] }} día(s) no trabajado(s) en {{ $months[$month] ?? '' }}
                                </div>

                                @if(!empty($r['days_breakdown']))
                                    <div class="list-card__chips">
                                        @foreach($r['days_breakdown'] as $d)
                                            <span class="list-chip {{ $d['kind'] === 'X1' ? 'list-chip--info' : '' }}"
                                                  title="{{ $d['kind'] === 'X1' ? 'Día especial' : 'Día no trabajado' }}">
                                                {{ $d['day'] }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <ul class="list-card__meta">
                                    <li>
                                        <span class="list-card__meta-lbl"><i class="ti ti-receipt-tax"></i> Total deuda</span>
                                        <span class="list-card__meta-val">S/ {{ number_format($r['total'], 2) }}</span>
                                    </li>
                                    @if((float)($r['exonerated'] ?? 0) > 0)
                                        <li>
                                            <span class="list-card__meta-lbl"><i class="ti ti-discount"></i> Exonerado</span>
                                            <span class="list-card__meta-val">S/ {{ number_format($r['exonerated'], 2) }}</span>
                                        </li>
                                    @endif
                                    @if((float)($r['amortized'] ?? 0) > 0)
                                        <li>
                                            <span class="list-card__meta-lbl"><i class="ti ti-arrow-down"></i> Amortizado</span>
                                            <span class="list-card__meta-val">S/ {{ number_format($r['amortized'], 2) }}</span>
                                        </li>
                                    @endif
                                    <li>
                                        <span class="list-card__meta-lbl"><i class="ti ti-alert-circle"></i> Pendiente</span>
                                        <span class="list-card__meta-val {{ $hasPending ? 'text-danger fw-bold' : '' }}">
                                            S/ {{ number_format($pending, 2) }}
                                        </span>
                                    </li>
                                    @if(!empty($r['images']))
                                        <li class="d-flex justify-content-end pt-1">
                                            <button type="button" class="btn btn-sm btn-outline-dark"
                                                    x-data="{ urls: @js($r['images']) }"
                                                    x-on:click="$dispatch('open-lightbox', { images: urls, index: 0 })">
                                                <i class="fa-solid fa-camera"></i> Ver imágenes
                                                <span class="badge bg-primary ms-1">{{ count($r['images']) }}</span>
                                            </button>
                                        </li>
                                    @endif
                                </ul>
                            </article>
                        @empty
                            <div class="list-cards__empty">No se encontraron resultados</div>
                        @endforelse
                    </div>

                    {{-- ════════ DESKTOP: tabla original ════════ --}}
                    <div class="table-responsive d-none d-md-block">
                        <style>
                            /* Con deuda en PEND: amarillo Huacachin (#ffff00, el de Morosos en prestamoh) sobre las
                               CELDAS. La cebra y el hover de Bootstrap pintan el <td> con un box-shadow interior que
                               tapaba o teñía el fondo del <tr>; se apagan aquí. */
                            .deuda-mensual > tbody > tr.fila-pendiente > td {
                                background-color: #ffff00 !important;
                                --bs-table-bg-type: transparent; --bs-table-accent-bg: transparent; --bs-table-bg-state: transparent; box-shadow: none;
                            }
                        </style>
                        <table class="table table-bordered table-striped table-hover deuda-mensual">
                            <thead class="bg-primary">
                            <tr>
                                <th></th>
                                <th>Nº</th>
                                <th>Cod</th>
                                <th>Placa</th>
                                <th>Condición</th>
                                <th title="Días NO trabajados">DIAS NO TRABAJADOS (<span style="color:#eab723">{{ $months[$month] ?? '' }}</span>)</th>
                                <th title="Total Días no Trabajados">T.D.N.T</th>
                                <th title="Total Deuda">T. D.</th>
                                <th title="Exonerado">EX</th>
                                <th title="Total por pagar">T. D.X.P</th>
                                <th title="Amortización">AMOR</th>
                                <th title="Pendiente">PEND</th>
                                <th class="text-center" title="Imágenes">Img</th>
                            </tr>
                            </thead>

                            <tbody>
                            {{-- filas --}}
                            @forelse($rows as $r)
                                {{-- Clave por deuda (no por posición): si al filtrar se reusara la casilla de otra placa, quedaría mal marcada --}}
                                <tr wire:key="row-{{ $r['id'] }}" @class(['fila-pendiente' => round((float) ($r['pending'] ?? 0), 2) > 0])>
                                    <td class="text-nowrap">
                                        @if($canExonerate && round((float) ($r['pending'] ?? 0), 2) > 0)
                                            <input type="checkbox" class="form-check-input me-1" value="{{ $r['id'] }}" wire:model="selected" title="Marcar para exonerar">
                                        @endif
                                        @hasanyrole('director|gerente|administrador')
                                        @if(($r['total'] ?? 0) > 0)
                                            <a href="{{ route('debts.monthly.detail', ['id' => $r['id']]) }}" target="_blank" rel="noopener" title="Editar">
                                                <i class="ti ti-edit f-s-12 text-success"></i>
                                            </a>
                                        @endif
                                        @endhasanyrole
                                    </td>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $r['cod'] }}</td>
                                    <td>
                                        <strong>{{ $r['plate'] }}</strong>
                                        @if(! empty($r['retired']))
                                            <span class="badge" style="background:#475569;color:#fff;font-weight:600" title="Placa dada de baja: deuda de antes de la baja">{{ $r['retired'] }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $r['condition'] }}</td>
                                    <td>{!! $r['days_text'] !!}</td>
                                    <td>{{ $r['days_late'] }}</td>
                                    <td>{{ number_format($r['total'], 2) }}</td>
                                    <td class="title-modules">{{ number_format($r['exonerated'], 2) }}</td>
                                    <td>{{ number_format($r['to_pay'], 2) }}</td>
                                    <td>{{ number_format($r['amortized'], 2) }}</td>
                                    <td>{{ number_format($r['pending'], 2) }}</td>
                                    <td class="text-center">
                                        @if(!empty($r['images']))
                                            <span style="cursor:pointer;position:relative;display:inline-block;"
                                                  x-data="{ urls: @js($r['images']) }"
                                                  x-on:click="$dispatch('open-lightbox', { images: urls, index: 0 })">
                                                <i class="fa-solid fa-camera f-s-18 text-dark"></i>
                                                <span class="badge bg-primary"
                                                      style="position:absolute;top:-8px;right:-12px;font-size:9px;">{{ count($r['images']) }}</span>
                                            </span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13">No se encontraron resultados.</td>
                                </tr>
                            @endforelse
                            </tbody>

                            <tfoot class="bg-primary">
                            <tr>
                                <td colspan="7">TOTAL GENERAL</td>
                                <td>{{ number_format($totals['total'] ?? 0, 2) }}</td>
                                <td>{{ number_format($totals['exonerated'] ?? 0, 2) }}</td>
                                <td>{{ number_format($totals['to_pay'] ?? 0, 2) }}</td>
                                <td>{{ number_format($totals['amortized'] ?? 0, 2) }}</td>
                                <td>{{ number_format($totals['pending'] ?? 0, 2) }}</td>
                                <td></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-2 small text-muted">
                        <div>“T. d.n.t” = total de días sin pago considerados en el mes.</div>
                        <div>“T. D.x.P” = Total Deuda menos Exonerado.</div>
                    </div>
                </div>
            </div>
        </div>

    {{-- ════════ Pegar placas: filtra la tabla por una lista (ver PastedPlates) ════════ --}}
    @if($plateListOpen)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" style="background: rgba(15,23,42,.55);"
             x-data x-on:keydown.escape.window="$wire.closePlateList()">
            {{-- Movible desde el título (draggableDialog en custom.js) --}}
            <div class="modal-dialog" wire:ignore.self x-data="draggableDialog" x-bind:style="dialogStyle()"
                 x-on:pointermove.window="move($event)" x-on:pointerup.window="stop()" x-on:pointercancel.window="stop()">
                <div class="modal-content">
                    <div class="modal-header" style="cursor: move; user-select: none; touch-action: none;" title="Arrastra para mover"
                         x-on:pointerdown="start($event)">
                        <h5 class="modal-title"><i class="ti ti-arrows-move f-s-14 text-muted me-1"></i>Pegar placas</h5>
                        <button type="button" class="btn-close" aria-label="Cerrar" wire:click="closePlateList"></button>
                    </div>

                    <div class="modal-body">
                        <label class="form-label mb-1" for="plateListText">
                            Copia la columna Placa del Excel y pégala aquí (una por línea){{ $canExonerate ? ', o las columnas Placa y Monto' : '' }}
                        </label>
                        <textarea id="plateListText" class="form-control form-control-sm font-monospace" rows="10"
                                  maxlength="{{ \App\Services\PastedPlates::TEXT_MAX }}"
                                  placeholder="{{ $canExonerate ? "D0B155    45\nC7Y732    45\nBJY422 (BAJA 27/11)    75" : "D0B155\nC7Y732\nBJY422 (BAJA 27/11)" }}"
                                  x-init="$el.focus()" wire:model="plateListText"></textarea>
                        @error('plateListText') <span class="title-modules">{{ $message }}</span> @enderror
                        @if($canExonerate)
                            <small class="d-block text-muted mt-1">Si cada placa trae su monto, al filtrar se abre “Exonerar” con esos montos para que los revises.</small>
                        @endif

                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="cleanPlateList">
                                <i class="ti ti-eraser f-s-12"></i> Limpiar texto
                            </button>
                            <small class="text-muted">Deja cada placa con su monto y borra lo que va entre paréntesis, como “(BAJA 27/11)”. Si no lo borras, igual se ignora.</small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-secondary" wire:click="closePlateList">Cancelar</button>
                        <button type="button" class="btn btn-sm btn-dark" wire:click="applyPlateList" wire:loading.attr="disabled" wire:target="applyPlateList">
                            <i class="ti ti-filter f-s-12"></i> Filtrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ════════ Exoneración masiva: vista previa antes de guardar ════════ --}}
    @if($canExonerate && $bulkOpen)
        @php
            $toNumber = fn ($value) => is_numeric($n = str_replace(',', '.', trim((string) $value))) ? (float) $n : 0.0;
            $bulkPending = collect($bulkRows)->sum('pending');
            $bulkTotal = collect($bulkRows)->sum(fn ($row) => $toNumber($row['amount']));
        @endphp
        {{-- bulk-invalid (confirmBulk): lleva la vista al campo con error y lo enfoca (el motivo o la casilla de la placa) --}}
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" style="background: rgba(15,23,42,.55);"
             x-data x-on:bulk-invalid.window="setTimeout(() => {
                 const field = document.getElementById($event.detail.target);
                 if (! field) return;
                 field.scrollIntoView({ block: 'center', behavior: 'smooth' });
                 field.focus({ preventScroll: true });
             }, 80)">
            {{-- Movible desde el título (draggableDialog en custom.js); wire:ignore.self para que Livewire no le quite la posición al refrescar --}}
            <div class="modal-dialog modal-lg modal-dialog-scrollable" wire:ignore.self x-data="draggableDialog" x-bind:style="dialogStyle()"
                 x-on:pointermove.window="move($event)" x-on:pointerup.window="stop()" x-on:pointercancel.window="stop()">
                <div class="modal-content">
                    <div class="modal-header" style="cursor: move; user-select: none; touch-action: none;" title="Arrastra para mover"
                         x-on:pointerdown="start($event)">
                        <h5 class="modal-title"><i class="ti ti-arrows-move f-s-14 text-muted me-1"></i>Exonerar {{ count($bulkRows) }} placa(s) · {{ $months[$month] ?? '' }} {{ $year }}</h5>
                        <button type="button" class="btn-close" aria-label="Cerrar" wire:click="closeBulk"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label mb-1" for="bulkReason">Motivo (el mismo para todas)</label>
                            <input id="bulkReason" type="text" @class(['form-control form-control-sm', 'is-invalid' => $errors->has('bulkReason')]) maxlength="{{ \App\Services\MassExoneration::REASON_MAX }}"
                                   list="bulk-reasons" placeholder="Ej.: Exonerado no trabajó" autocomplete="off" wire:model="bulkReason">
                            <datalist id="bulk-reasons">
                                @foreach($bulkReasons as $reason)
                                    <option value="{{ $reason }}"></option>
                                @endforeach
                            </datalist>
                            @error('bulkReason') <span class="title-modules">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label mb-1 d-block">Qué exonerar a cada placa</label>
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" id="bulkModePending" value="pending" wire:model.live="bulkMode">
                                    <label class="form-check-label ms-1" for="bulkModePending">Todo el pendiente</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" id="bulkModeFixed" value="fixed" wire:model.live="bulkMode">
                                    <label class="form-check-label ms-1" for="bulkModeFixed">Un monto fijo</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" id="bulkModeDays" value="days" wire:model.live="bulkMode">
                                    <label class="form-check-label ms-1" for="bulkModeDays">Días</label>
                                </div>

                                @if($bulkMode === 'fixed')
                                    <div class="d-flex align-items-center gap-1">
                                        <span>S/</span>
                                        <input type="text" inputmode="decimal" class="form-control form-control-sm text-end" style="width:90px" placeholder="15.00"
                                               aria-label="Monto fijo por placa" wire:model.live.debounce.400ms="bulkAmount">
                                        <span class="text-muted">por placa</span>
                                    </div>
                                @elseif($bulkMode === 'days')
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="number" min="1" step="1" class="form-control form-control-sm text-end" style="width:70px"
                                               aria-label="Días por placa" wire:model.live.debounce.400ms="bulkDays">
                                        <span class="text-muted">día(s) por placa, al costo por día de cada una</span>
                                    </div>
                                @endif
                            </div>
                            @if($bulkMode === \App\Livewire\Debts\MonthlyDebt::BULK_MODE_PASTED)
                                <small class="d-block mt-1" style="color:#0369a1">
                                    <i class="ti ti-clipboard-check"></i> Montos tomados de lo pegado. Si eliges una de estas opciones, se reemplazan.
                                </small>
                            @endif
                        </div>

                        @if($bulkNotes)
                            <div class="alert alert-warning py-2 small mb-3">
                                @foreach($bulkNotes as $note)
                                    <div>{{ $note }}</div>
                                @endforeach
                            </div>
                        @endif

                        <style>
                            /* Monto a exonerar mayor que el pendiente (ver x-data de cada fila) */
                            /* La cebra de Bootstrap pinta las celdas con un box-shadow interior encima del fondo: aquí se apaga para que el rojo no se tiña */
                            .bulk-over > td { background-color: #fee2e2 !important; color: #b91c1c !important; box-shadow: none !important; }
                            /* Columna "Exonerar (S/)" en rojo, también en las filas que pasan el pendiente */
                            .bulk-exonerate, .bulk-over > td.bulk-exonerate { background-color: #dc2626 !important; color: #fff !important; box-shadow: none !important; }
                            .bulk-exonerate .invalid-feedback { color: #fff; font-weight: 600; }
                        </style>
                        <table class="table table-sm table-bordered table-striped align-middle mb-2">
                            <thead>
                            <tr>
                                <th class="text-center" style="width:40px">#</th>
                                <th>Placa</th>
                                <th class="text-end">Costo por día</th>
                                <th class="text-end">Pendiente</th>
                                <th class="text-end bulk-exonerate">Exonerar (S/)</th>
                                <th class="text-end">Queda</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($bulkRows as $i => $row)
                                @php
                                    $amount = $toNumber($row['amount']);
                                    $over = round($amount, 2) > round($row['pending'], 2);
                                @endphp
                                {{-- Monto mayor que el pendiente: la fila en rojo mientras se escribe (typed) y, ya enviado, con lo que tiene el servidor --}}
                                <tr wire:key="bulk-{{ $row['id'] }}" @class(['bulk-over' => $over])
                                    x-data="{
                                        typed: null,
                                        get over() {
                                            const value = this.typed ?? (this.$wire.bulkRows.find(r => r.id === {{ $row['id'] }})?.amount ?? '');
                                            const amount = parseFloat(String(value).replace(',', '.'));
                                            return ! isNaN(amount) && Math.round(amount * 100) > {{ (int) round($row['pending'] * 100) }};
                                        },
                                    }"
                                    x-bind:class="{ 'bulk-over': over }">
                                    <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                    <td><strong>{{ $row['plate'] }}</strong></td>
                                    <td class="text-end">{{ $row['unit'] > 0 ? number_format($row['unit'], 2) : '—' }}</td>
                                    <td class="text-end">{{ number_format($row['pending'], 2) }}</td>
                                    <td class="bulk-exonerate" style="width:150px">
                                        <input type="text" inputmode="decimal" @class(['form-control form-control-sm text-end', 'is-invalid' => $over])
                                               id="bulk-amount-{{ $row['id'] }}" aria-label="Monto a exonerar de {{ $row['plate'] }}" wire:model.blur="bulkRows.{{ $i }}.amount"
                                               x-bind:class="{ 'is-invalid': over }" x-bind:aria-invalid="over"
                                               x-on:input="typed = $el.value" x-on:blur="typed = null" x-on:focus="$el.select()">
                                        <div class="invalid-feedback">No puede pasar el pendiente (S/ {{ number_format($row['pending'], 2) }})</div>
                                    </td>
                                    <td class="text-end">{{ number_format(max(0, $row['pending'] - $amount), 2) }}</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-link text-danger p-0" title="Quitar de la lista" wire:click="removeBulkRow({{ $i }})">
                                            <i class="ti ti-x"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                            <tr>
                                <th colspan="3">Total</th>
                                <th class="text-end">{{ number_format($bulkPending, 2) }}</th>
                                <th class="text-end bulk-exonerate">{{ number_format($bulkTotal, 2) }}</th>
                                <th class="text-end">{{ number_format(max(0, $bulkPending - $bulkTotal), 2) }}</th>
                                <th></th>
                            </tr>
                            </tfoot>
                        </table>

                        <small class="text-muted">
                            Puedes cambiar el monto de una placa o quitarla de la lista. Se guarda todo o nada, y la tanda completa se puede deshacer después.
                        </small>

                        @error('bulk') <div class="alert alert-danger py-2 mt-2 mb-0">{{ $message }}</div> @enderror
                    </div>

                    <div class="modal-footer">
                        {{-- Junto al botón, por si el aviso quedó fuera de la vista --}}
                        @if($errors->has('bulkReason') || $errors->has('bulk'))
                            <span class="text-danger small fw-semibold me-auto" role="alert">
                                <i class="ti ti-alert-triangle"></i>
                                No se guardó: {{ $errors->has('bulkReason') ? 'falta el motivo (arriba).' : 'revisa el aviso en rojo debajo de la lista.' }}
                            </span>
                        @endif
                        <button type="button" class="btn btn-sm btn-secondary" wire:click="closeBulk">Cancelar</button>
                        <button type="button" class="btn btn-sm btn-danger" wire:click="confirmBulk" wire:loading.attr="disabled" wire:target="confirmBulk">
                            Exonerar {{ count($bulkRows) }} placa(s) por S/ {{ number_format($bulkTotal, 2) }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @include('partials.image-lightbox')
</div>
