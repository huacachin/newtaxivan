{{-- Amonestar o sancionar placas: arriba se elige si es una amonestación (Draws\Index::sanctionVehicles,
     llamada de atención que no bloquea) o una sanción directa (sanctionVehiclesDirectly: suspende
     ya los días de sorteo que se escriban, sin tocar las amonestaciones acumuladas). Los botones
     que lo abren mandan el modo con el evento sanction-mode ('warn' o 'direct'). Se eligen las
     placas, el motivo y, si se quiere, una foto. Al juntar las sanciones que piden las reglas ($sanctionRules, ver
     App\Services\SanctionRules) la placa se suspende sola esos días de sorteo (sin domingos);
     cada placa lleva su semáforo. Lo usan la grilla y el celular. La selección vive en Alpine; la foto sube
     con Livewire ($sanctionPhoto), achicada antes en el navegador (data-compress-image); mientras
     se procesa o sube, no se puede guardar (uploading).
     El motivo de la amonestación se elige de las listas de las sucursales de quien sanciona ($sanctionReasons, ver
     App\Services\SanctionReasons) o se escribe con "Otro motivo"; sin listas, solo se escribe. La sanción
     directa no usa esas listas: se escribe el detalle a mano, con los días de suspensión al costado.
     Al cambiar de modo el motivo se borra.
     Requiere $canBlock, $sanctionable, $lights, $sanctionRules, $suspensionPreview, $suspensionDayLabels,
     $sanctionReasons y $sanctionPhoto. --}}
@if($canBlock)
    @once
        @push('styles')
            <style>
                #sanctionModal .modal-body { background: #f4f7fb; }
                #sanctionModal .ds-step { font-size: 15px; font-weight: 700; margin: 14px 0 6px; color: #0f172a; }
                #sanctionModal .ds-step:first-of-type { margin-top: 0; }
                #sanctionModal .ds-input { font-size: 16px !important; border-radius: 12px; }
                #sanctionModal .ds-list { max-height: 38vh; overflow-y: auto; }
                #sanctionModal .ds-pick { display: flex; align-items: center; gap: 12px; padding: 9px 10px; border-bottom: 1px solid #f1f5f9; margin: 0; cursor: pointer; }
                #sanctionModal .ds-pick:has(input:checked) { background: #fff1f2; }
                #sanctionModal .ds-pick .form-check-input { width: 24px !important; height: 24px !important; margin: 0 !important; flex: none; }
                #sanctionModal .ds-cod { width: 30px; flex: none; color: #64748b; font-size: 13px; }
                #sanctionModal .ds-who { flex: 1 1 auto; min-width: 0; line-height: 1.2; }
                #sanctionModal .ds-plate { display: block; font-size: 17px; font-weight: 800; letter-spacing: .5px; }
                #sanctionModal .ds-driver { display: block; font-size: 13px; color: #64748b; }
                #sanctionModal .ds-reasons-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: #64748b; margin: 8px 2px 4px; }
                #sanctionModal .ds-reason { display: flex; align-items: center; gap: 12px; padding: 10px; border-bottom: 1px solid #f1f5f9; margin: 0; cursor: pointer; font-size: 15px; font-weight: 500; line-height: 1.25; }
                #sanctionModal .ds-reason:last-child { border-bottom: 0; }
                #sanctionModal .ds-reason:has(input:checked) { background: #fff1f2; font-weight: 700; }
                #sanctionModal .ds-reason .form-check-input { width: 22px !important; height: 22px !important; margin: 0 !important; flex: none; }
                #sanctionModal .ds-photo-btn { flex: 1; min-height: 48px; border-radius: 12px; font-weight: 600; font-size: 15px !important;
                    display: inline-flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer; margin: 0; }
                #sanctionModal .ds-preview { max-width: 100%; max-height: 220px; border-radius: 12px; border: 1px solid #e2e8f0; object-fit: contain; background: #fff; }
                #sanctionModal .ds-save { min-height: 52px; border-radius: 14px; font-size: 17px !important; font-weight: 800; }
                #sanctionModal .ds-mode { display: flex; flex-direction: column; gap: 2px; border-radius: 12px; padding: 8px 12px; line-height: 1.2; }
                #sanctionModal .ds-mode small { font-size: 12px; opacity: .85; }
            </style>
        @endpush
    @endonce

    <div class="modal fade" id="sanctionModal" tabindex="-1" aria-hidden="true" wire:ignore.self
         x-data="{
             mode: 'warn',
             days: 1,
             picked: [],
             q: '',
             reason: '',
             other: {{ $sanctionReasons ? 'false' : 'true' }},
             saving: false,
             uploading: false,
             init() {
                 // El motivo de un modo no pasa al otro: la sanción se escribe a mano, desde vacío
                 this.$watch('mode', () => { this.reason = ''; this.other = {{ $sanctionReasons ? 'false' : 'true' }} });
             },
             save() {
                 if (this.saving) { return }
                 this.saving = true;
                 const call = this.mode === 'direct'
                     ? $wire.sanctionVehiclesDirectly([...this.picked], this.reason, this.days)
                     : $wire.sanctionVehicles([...this.picked], this.reason);
                 call.then((ok) => {
                     this.saving = false;
                     if (ok) { this.picked = []; this.reason = ''; this.other = {{ $sanctionReasons ? 'false' : 'true' }}; this.q = ''; this.days = 1; hideModal('sanctionModal') }
                 });
             },
             validDays() { return Number.isInteger(this.days) && this.days >= {{ \App\Services\SanctionRules::MIN_DAYS }} && this.days <= {{ \App\Services\SanctionRules::MAX_DAYS }} },
             // Los días que tocarían ahora (sin bloqueos previos), de la lista que manda el servidor
             previewDays() {
                 if (! this.validDays() || ! this.$refs.dayLabels) { return '' }
                 const labels = JSON.parse(this.$refs.dayLabels.dataset.labels).slice(0, this.days);
                 return labels.length > 1 ? labels.slice(0, -1).join(', ') + ' y ' + labels[labels.length - 1] : labels.join('');
             },
         }"
         x-on:sanction-mode.window="mode = $event.detail"
         x-on:change.capture="if ($event.target.type === 'file') { uploading = $event.target.files.length > 0 }"
         x-on:livewire-upload-finish="uploading = false" x-on:livewire-upload-error="uploading = false" x-on:livewire-upload-cancel="uploading = false">
        <div class="modal-dialog modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <span x-show="mode === 'warn'"><i class="ti ti-hand-stop"></i> Amonestar placas</span>
                        <span x-show="mode === 'direct'" x-cloak><i class="ti ti-gavel"></i> Sancionar placas</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex gap-2 mb-3" role="radiogroup" aria-label="Amonestar o sancionar">
                        <input type="radio" class="btn-check" name="sanction_mode" id="sanctionModeWarn" value="warn" x-model="mode">
                        <label class="btn btn-outline-warning flex-fill text-start ds-mode" for="sanctionModeWarn">
                            <b><i class="ti ti-hand-stop"></i> Amonestar</b><small>Llamada de atención: no bloquea</small>
                        </label>
                        <input type="radio" class="btn-check" name="sanction_mode" id="sanctionModeDirect" value="direct" x-model="mode">
                        <label class="btn btn-outline-danger flex-fill text-start ds-mode" for="sanctionModeDirect">
                            <b><i class="ti ti-gavel"></i> Sancionar ya</b><small>Suspende sin esperar amonestaciones</small>
                        </label>
                    </div>

                    <div class="alert alert-warning small py-2 mb-3" x-show="mode === 'warn'">
                        <i class="ti ti-alert-triangle"></i> La amonestación es solo una llamada de atención: no bloquea. Pero <b>{{ \App\Services\SanctionRules::ruleSentence($sanctionRules) }}</b>,
                        desde el próximo día sin sortear y sin contar domingos ni feriados no laborables.
                        @if($suspensionPreview)
                            Si se suspende ahora: <b>{{ $suspensionPreview }}</b>.
                        @endif
                        Si alguno de esos días ya está bloqueada, la suspensión pasa a sus siguientes días libres: se suma, no se cumple a la vez.
                    </div>
                    <div class="alert alert-danger small py-2 mb-3" x-show="mode === 'direct'" x-cloak>
                        {{-- Antes que la vista previa: el x-ref tiene que existir cuando Alpine la evalúa --}}
                        <span x-ref="dayLabels" class="d-none" data-labels="{{ json_encode($suspensionDayLabels) }}"></span>
                        <i class="ti ti-gavel"></i> La placa queda suspendida en el acto los días de sorteo que pongas junto al detalle, desde el próximo día sin sortear y sin contar domingos ni feriados no laborables.
                        Si alguno de esos días ya está bloqueada, pasa a sus siguientes días libres. No cambia sus amonestaciones acumuladas.
                    </div>

                    <div class="ds-step">1. ¿Qué placas? <span class="text-muted fw-normal small" x-show="picked.length" x-text="'(' + picked.length + ' marcadas)'"></span></div>
                    <input type="search" class="form-control ds-input mb-2" style="min-height: 44px;" placeholder="Buscar placa, COD o conductor" x-model="q">
                    <div class="bg-white rounded-3 border ds-list">
                        @foreach($sanctionable as $vehicle)
                            <label class="ds-pick" wire:key="sanction-pick-{{ $vehicle->id }}"
                                   data-search="{{ \Illuminate\Support\Str::lower($vehicle->plate.' '.$vehicle->sort_order.' '.$vehicle->driver?->name) }}"
                                   x-show="! q || $el.dataset.search.includes(q.toLowerCase())">
                                <input type="checkbox" class="form-check-input" value="{{ $vehicle->id }}" x-model.number="picked">
                                <span class="ds-cod">{{ $vehicle->sort_order }}</span>
                                <span class="ds-who">
                                    <span class="ds-plate">{{ $vehicle->plate }}</span>
                                    <span class="ds-driver">{{ \App\Services\DrawService::firstName($vehicle->driver?->name) }}</span>
                                </span>
                                <span style="flex: none;">@include('draws._light', ['light' => \App\Services\SanctionRules::lightOf($lights, $vehicle->id), 'rules' => $sanctionRules])</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="ds-step">
                        <span x-show="mode === 'warn'">2. Motivo</span>
                        <span x-show="mode === 'direct'" x-cloak>2. Detalle de la sanción y días</span>
                    </div>
                    {{-- Las listas de motivos son solo para amonestar --}}
                    <div x-show="mode === 'warn'">
                        @foreach($sanctionReasons as $group)
                            <div class="ds-reasons-title">{{ $group['stop'] }}</div>
                            <div class="bg-white rounded-3 border mb-2">
                                @foreach($group['reasons'] as $text)
                                    <label class="ds-reason" wire:key="sanction-reason-{{ $loop->parent->index }}-{{ $loop->index }}">
                                        <input type="radio" class="form-check-input" name="sanction_reason" value="{{ $text }}"
                                               x-on:change="other = false; reason = $el.value" x-bind:checked="! other && reason === $el.value">
                                        <span>{{ $text }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                        @if($sanctionReasons)
                            <div class="bg-white rounded-3 border mb-2">
                                <label class="ds-reason">
                                    <input type="radio" class="form-check-input" name="sanction_reason" value=""
                                           x-on:change="other = true; reason = ''" x-bind:checked="other">
                                    <span>Otro motivo</span>
                                </label>
                            </div>
                        @endif
                    </div>
                    <div class="d-flex gap-2 align-items-stretch">
                        <textarea class="form-control ds-input flex-grow-1" rows="2" maxlength="255" x-model="reason" x-show="other || mode === 'direct'"
                                  x-bind:placeholder="mode === 'direct' ? 'Detalle de la sanción (queda en el historial)' : '¿Por qué se amonesta? (queda en el historial)'"></textarea>
                        {{-- Sanción: los días al costado del detalle --}}
                        <div class="flex-shrink-0 text-center" style="width: 104px;" x-show="mode === 'direct'" x-cloak>
                            <label for="sanctionDays" class="small fw-bold mb-1 d-block">Días de sorteo</label>
                            <input type="number" id="sanctionDays" class="form-control ds-input text-center" x-model.number="days"
                                   min="{{ \App\Services\SanctionRules::MIN_DAYS }}" max="{{ \App\Services\SanctionRules::MAX_DAYS }}"
                                   x-bind:class="{ 'is-invalid': ! validDays() }">
                        </div>
                    </div>
                    {{-- Sin d-block: su !important le ganaría al x-show --}}
                    <div class="small text-muted mt-1" x-show="mode === 'direct'" x-cloak>
                        De {{ \App\Services\SanctionRules::MIN_DAYS }} a {{ \App\Services\SanctionRules::MAX_DAYS }} días.
                        <span x-show="previewDays()">Si se sanciona ahora: <b x-text="previewDays()"></b>.</span>
                    </div>

                    <div class="ds-step">3. Foto <span class="text-muted fw-normal small">(opcional)</span></div>
                    @if($sanctionPhoto && $sanctionPhoto->isPreviewable())
                        <div class="text-center">
                            <img src="{{ $sanctionPhoto->temporaryUrl() }}" alt="Foto de la amonestación" class="ds-preview">
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeSanctionPhoto" wire:loading.attr="disabled">
                                    <i class="ti ti-trash"></i> Quitar foto
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="d-flex gap-2">
                            <input id="sanction_photo_camera" type="file" class="visually-hidden" accept="image/*" capture="environment"
                                   wire:model="sanctionPhoto" data-compress-image>
                            <input id="sanction_photo_gallery" type="file" class="visually-hidden" accept="image/*"
                                   wire:model="sanctionPhoto" data-compress-image>
                            <label for="sanction_photo_camera" class="btn btn-outline-primary ds-photo-btn"><i class="ti ti-camera"></i> Tomar foto</label>
                            <label for="sanction_photo_gallery" class="btn btn-outline-secondary ds-photo-btn"><i class="ti ti-photo"></i> Galería</label>
                        </div>
                    @endif
                    @error('sanctionPhoto') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    <small data-photo-compress-status class="text-muted align-items-center gap-2 mt-2 d-none">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Procesando la foto...
                    </small>
                    <small wire:loading.flex wire:target="sanctionPhoto" class="text-primary align-items-center gap-2 mt-2">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Subiendo la foto...
                    </small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn w-100 ds-save" x-on:click="save()" :class="mode === 'direct' ? 'btn-danger' : 'btn-warning'"
                            :disabled="saving || uploading || ! picked.length || reason.trim().length < 3 || (mode === 'direct' && ! validDays())">
                        <span x-show="mode === 'warn'"><i class="ti ti-hand-stop"></i> Amonestar</span>
                        <span x-show="mode === 'direct'" x-cloak><i class="ti ti-gavel"></i> Sancionar y suspender</span>
                        (<span x-text="picked.length">0</span>)
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
