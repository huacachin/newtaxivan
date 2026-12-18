@push('datepicker_css')
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://code.jquery.com/ui/1.14.1/jquery-ui.js"></script>
@endpush
<div class="container-fluid">
    <!-- Header -->
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">REGISTRO DE AUDITORÍA</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-clipboard-list f-s-16"></i>
                    <a href="#" class="f-s-14 d-flex gap-2"><span class="d-none d-md-block">Auditoría</span></a>
                </li>
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card-body pb-2">

            {{-- Barra de filtros común (components/filtros): la pantalla dice qué lleva; medidas y colores
                 salen de public/assets/scss/app/_piezas.scss. --}}
            <x-filtros class="mb-3">
                <x-filtros.campo etiqueta="Módulo" tipo="largo" para="auditoria-modulo">
                    <select id="auditoria-modulo" class="form-select form-select-sm" wire:model="module">
                        <option value="">Todos los módulos</option>
                        @foreach($modules as $m)
                            <option value="{{ $m }}">{{ $m }}</option>
                        @endforeach
                    </select>
                </x-filtros.campo>
                <x-filtros.campo etiqueta="Acción" tipo="largo" para="auditoria-accion">
                    <select id="auditoria-accion" class="form-select form-select-sm" wire:model="action">
                        <option value="">Todas las acciones</option>
                        <option value="created">Creación</option>
                        <option value="updated">Edición</option>
                        <option value="deleted">Eliminación</option>
                        <option value="login">Acceso</option>
                        <option value="login_failed">Acceso fallido</option>
                        <option value="session_closed">Cierre de sesión</option>
                        <option value="role_changed">Cambio de rol</option>
                        <option value="role_change_denied">Clave incorrecta</option>
                    </select>
                </x-filtros.campo>
                <x-filtros.campo etiqueta="Usuario" tipo="largo" para="auditoria-usuario">
                    <select id="auditoria-usuario" class="form-select form-select-sm" wire:model="userId">
                        <option value="">Todos los usuarios</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </x-filtros.campo>
                <x-filtros.rango para="audit_date_from">
                    <x-slot:desde>
                        <input type="text" wire:ignore id="audit_date_from" class="form-control form-control-sm" wire:model="dateFrom" autocomplete="off" placeholder="Desde" aria-label="Desde">
                    </x-slot:desde>
                    <x-slot:hasta>
                        <input type="text" wire:ignore id="audit_date_to" class="form-control form-control-sm" wire:model="dateTo" autocomplete="off" placeholder="Hasta" aria-label="Hasta">
                    </x-slot:hasta>
                </x-filtros.rango>
                <x-filtros.acciones>
                    <x-boton accion="buscar" wire:click="search" />
                    <x-boton accion="limpiar" wire:click="clearFilters" />
                </x-filtros.acciones>
            </x-filtros>

            <!-- Tabla -->
            <div class="table-responsive tableFixHead">
                <table class="table table-bordered table-striped table-hover">
                    <thead class="bg-primary">
                        <tr>
                            <th>Nº</th>
                            <th>Fecha/Hora</th>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Acción</th>
                            <th>Módulo</th>
                            <th>Registro</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $log->user_name ?? '—' }}</td>
                                <td>{{ $log->user_role ? __('roles.' . $log->user_role) : '—' }}</td>
                                <td>
                                    @php $isSoftDelete = $log->isSoftDelete(); @endphp
                                    @if($log->action === 'deleted' || $isSoftDelete)
                                        <span class="badge bg-danger">Eliminación</span>
                                    @elseif($log->action === 'created')
                                        <span class="badge bg-success">Creación</span>
                                    @elseif($log->action === 'updated')
                                        <span class="badge bg-warning text-dark">Edición</span>
                                    @elseif($log->action === 'login')
                                        <span class="badge bg-info">Acceso</span>
                                    @elseif($log->action === 'login_failed')
                                        <span class="badge bg-danger">Acceso fallido</span>
                                    @elseif($log->action === 'session_closed')
                                        <span class="badge bg-secondary">Cierre de sesión</span>
                                    @elseif($log->action === 'role_changed')
                                        <span class="badge bg-primary">Cambio de rol</span>
                                    @elseif($log->action === 'role_change_denied')
                                        <span class="badge bg-dark">Clave incorrecta</span>
                                    @endif
                                </td>
                                <td>{{ $log->module }}</td>
                                <td>{{ $log->record_id ? '#' . $log->record_id : '—' }}</td>
                                <td>
                                    @php $targetUrl = $this->targetUrlFor($log); @endphp
                                    <div class="d-inline-flex gap-1">
                                        <button class="btn btn-sm btn-outline-primary" wire:click="showDetail({{ $log->id }})" title="Ver detalle">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                        @if($targetUrl)
                                            <a href="{{ $targetUrl }}" target="_blank" class="btn btn-sm btn-outline-success"
                                               title="{{ ($log->action === 'deleted' || $isSoftDelete) ? 'Ver snapshot del registro eliminado' : 'Ir al registro' }}">
                                                <i class="ti ti-external-link"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-muted py-4">No se encontraron registros de auditoría</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$logs" />
        </div>
    </div>

    <!-- Modal Detalle -->
    @if($detail)
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,0.5)">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        Detalle de Auditoría —
                        @if($detail['action'] === 'created') <span class="text-success">Creación</span>
                        @elseif($detail['action'] === 'updated') <span class="text-warning">Edición</span>
                        @elseif($detail['action'] === 'deleted') <span class="text-danger">Eliminación</span>
                        @elseif($detail['action'] === 'login') <span class="text-info">Acceso</span>
                        @elseif($detail['action'] === 'login_failed') <span class="text-danger">Acceso fallido</span>
                        @elseif($detail['action'] === 'session_closed') <span class="text-secondary">Cierre de sesión</span>
                        @elseif($detail['action'] === 'role_changed') <span class="text-primary">Cambio de rol</span>
                        @elseif($detail['action'] === 'role_change_denied') <span class="text-dark">Clave incorrecta</span>
                        @endif
                    </h5>
                    <button type="button" class="btn-close" wire:click="closeDetail"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <small class="text-muted">Usuario</small>
                            <div class="fw-semibold">{{ $detail['user_name'] ?? '—' }} ({{ $detail['user_role'] ? __('roles.' . $detail['user_role']) : '—' }})</div>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Módulo</small>
                            <div class="fw-semibold">{{ $detail['module'] }}</div>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted">Registro</small>
                            <div class="fw-semibold">{{ $detail['record_id'] ? '#' . $detail['record_id'] : '—' }}</div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <small class="text-muted">Fecha</small>
                            <div>{{ \Carbon\Carbon::parse($detail['created_at'])->format('d/m/Y H:i:s') }}</div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">IP</small>
                            <div>{{ $detail['ip_address'] ?? '—' }}</div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">Navegador</small>
                            <div class="text-truncate" title="{{ $detail['user_agent'] ?? '' }}">{{ \Illuminate\Support\Str::limit($detail['user_agent'] ?? '—', 50) }}</div>
                        </div>
                    </div>

                    <hr>

                    @if($detail['action'] === 'created')
                        <h6>Datos creados</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead><tr><th>Campo</th><th>Valor</th></tr></thead>
                                <tbody>
                                    @foreach($detail['new_data'] ?? [] as $field => $value)
                                        <tr @if($field === 'vehicle_id') style="background:#dc3545;color:#fff" @endif>
                                            <td class="fw-semibold">{{ $field }}</td>
                                            <td class="celda-texto">{{ is_array($value) ? json_encode($value) : ($value ?? '—') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif($detail['action'] === 'updated')
                        <h6>Campos modificados</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead>
                                <tbody>
                                    @foreach($detail['changed_fields'] ?? [] as $field)
                                        <tr @if($field === 'vehicle_id') style="background:#dc3545;color:#fff" @else class="table-warning" @endif>
                                            <td class="fw-semibold">{{ $field }}</td>
                                            <td class="celda-texto">{{ is_array($detail['old_data'][$field] ?? null) ? json_encode($detail['old_data'][$field]) : ($detail['old_data'][$field] ?? '—') }}</td>
                                            <td class="celda-texto">{{ is_array($detail['new_data'][$field] ?? null) ? json_encode($detail['new_data'][$field]) : ($detail['new_data'][$field] ?? '—') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif($detail['action'] === 'deleted')
                        <h6>Datos eliminados</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead><tr><th>Campo</th><th>Valor</th></tr></thead>
                                <tbody>
                                    @foreach($detail['old_data'] ?? [] as $field => $value)
                                        <tr @if($field === 'vehicle_id') style="background:#dc3545;color:#fff" @endif>
                                            <td class="fw-semibold">{{ $field }}</td>
                                            <td class="celda-texto">{{ is_array($value) ? json_encode($value) : ($value ?? '—') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif(in_array($detail['action'], ['login', 'login_failed', 'session_closed', 'role_changed', 'role_change_denied'], true))
                        @php
                            // MySQL reordena las claves del JSON: se muestran en el orden del config.
                            $loginLabels = config('audit-field-labels.' . $detail['module'], []);
                            $loginData = $detail['new_data'] ?? [];
                            $loginData = array_merge(array_intersect_key($loginLabels, $loginData), $loginData);
                        @endphp
                        <h6>{{ match ($detail['action']) {
                            'login' => 'Datos del acceso',
                            'login_failed' => 'Datos del intento',
                            'session_closed' => 'Datos del cierre',
                            default => 'Datos del cambio de rol',
                        } }}</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead><tr><th>Campo</th><th>Valor</th></tr></thead>
                                <tbody>
                                    @foreach($loginData as $field => $value)
                                        <tr>
                                            <td class="fw-semibold">{{ $loginLabels[$field] ?? $field }}</td>
                                            <td class="celda-texto">{{ in_array($field, ['role', 'role_before', 'role_after'], true) && $value ? __('roles.' . $value) : (is_array($value) ? json_encode($value) : ($value ?? '—')) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <td class="fw-semibold">Navegador (completo)</td>
                                        <td class="text-break"><small>{{ $detail['user_agent'] ?? '—' }}</small></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button class="btn btn-sm btn-secondary" wire:click="closeDetail">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@push('datepicker_js')
    <script>
        $(function () {
            var wire = @this;
            initLivewireDatepicker([
                ['#audit_date_from', 'dateFrom'],
                ['#audit_date_to',   'dateTo'],
            ], wire);
        });
    </script>
@endpush
