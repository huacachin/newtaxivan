{{-- resources/views/livewire/vehicles/edit.blade.php --}}
@push('datepicker_css')
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://code.jquery.com/ui/1.14.1/jquery-ui.js"></script>
    {{-- Select2 para los selects con buscador del formulario (lo monta initSelect2 en custom.js) --}}
    <link rel="stylesheet" href="{{ asset('assets/vendor/select/select2.min.css') }}">
    <script src="{{ asset('assets/vendor/select/select2.min.js') }}"></script>
@endpush
<div class="container-fluid">
    <div class="row">
        <div class="col-sm-6">
            <h4 class="main-title title-modules">VEHICULO: ACTUALIZAR</h4>
        </div>
        <div class="col-sm-6 mt-sm-2">
            <ul class="breadcrumb breadcrumb-start float-sm-end">
                <li class="d-flex">
                    <i class="ti ti-settings f-s-16"></i>
                    <a href="{{route('settings.vehicles.index')}}" class="f-s-14 d-flex gap-2">
                        <span class="d-none d-md-block">Vehículos</span>
                    </a>
                </li>
                <li class="d-flex active">
                    <a href="#" class="f-s-14">Editar</a>
                </li>
            </ul>
        </div>
    </div>
    <div class="card">
        <div class="card-body">

    @include('livewire.vehicles._form')

            <div class="mt-3 d-flex flex-wrap gap-2 justify-content-end">
                <button type="button" class="btn btn-sm btn-primary" wire:click="update" wire:loading.attr="disabled"><span wire:loading wire:target="update" class="spinner-border spinner-border-sm"></span><span wire:loading.remove wire:target="update">Guardar</span></button>
                @hasanyrole('director')
                    @if($retired)
                        <button type="button" class="btn btn-sm btn-success" wire:click="questionReactivate({{ $vehicle->id }})"
                                title="Quita la fecha de baja y la vuelve a activar"><i class="ti ti-player-play"></i> Reactivar</button>
                    @elseif($hasHistory)
                        <button type="button" class="btn btn-sm btn-danger" wire:click="questionRetire({{ $vehicle->id }})"
                                title="Tiene historial, así que no se borra: queda inactiva en el acto con fecha de baja hoy"><i class="ti ti-user-off"></i> Dar de baja</button>
                    @endif
                    @if(! $hasHistory)
                        <button type="button" class="btn btn-sm btn-danger" wire:click="questionDelete({{$vehicle->id}})">Eliminar</button>
                    @endif
                @endhasanyrole
                <a href="{{ route('settings.vehicles.index') }}" class="btn btn-sm btn-secondary"><i class="ti ti-arrow-back-up"></i> Regresar</a>
            </div>

        </div>

    </div>

    @if($drawHistory !== null)
        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h6 class="mb-0"><i class="ti ti-history"></i> Historial de bloqueos y amonestaciones en Sorteos</h6>
                    <a href="{{ route('draws.index') }}" class="btn btn-sm btn-outline-secondary"><i class="ti ti-arrows-shuffle"></i> Ir a Sorteos</a>
                </div>
                @include('draws._sanctions', ['history' => $drawHistory, 'vehicle' => $vehicle])
            </div>
        </div>
    @endif
</div>

@push('datepicker_js')
    <script>
        $( function() {
            var wire = @this;
            initLivewireDatepicker([
                ['#entry_date',       'entry_date'],
                ['#termination_date', 'termination_date'],
                ['#soat_date',        'soat_date'],
                ['#certificate_date', 'certificate_date'],
                ['#technical_review', 'technical_review'],
            ], wire);
        });
    </script>
@endpush
