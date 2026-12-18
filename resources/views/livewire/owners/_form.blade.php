{{-- resources/views/livewire/owners/_form.blade.php --}}

@php
    // Si no viene inyectada, por defecto no resaltamos expiraciones (Create)
    $highlightExpiration = $highlightExpiration ?? false;
    $isEdit = isset($owner) && ($owner?->exists ?? false);
@endphp

<div class="row g-3">
    <div class="col-12 col-md-6 col-lg-auto">
        <label for="document_type" class="form-label">Tipo de documento</label>
        <select id="document_type" class="form-select form-select-sm" wire:model="document_type">
            <option value="">Seleccionar</option>
            <option value="dni">DNI</option>
            <option value="ruc">RUC</option>
        </select>
        @error('document_type') <span class="title-modules">{{ $message }}</span> @enderror
    </div>

    @php $docLocked = $isEdit && !auth()->user()?->hasRole('director'); @endphp
    <div class="col-12 col-md-6 col-lg-auto">
        <label for="document_number" class="form-label {{ $docLocked ? 'text-muted' : '' }}">Número de documento</label>
        <input id="document_number" type="text" class="form-control form-control-sm" placeholder="Documento" wire:model="document_number" @if(!($highlightExpiration ?? false) && !$isEdit) wire:change="checkDocumentNumber" @endif autocomplete="off" @if($docLocked) disabled @endif>
        @error('document_number') <span class="title-modules">{{ $message }}</span> @enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="name" class="form-label">Empresa/Nombre</label>
        <input id="name" type="text" class="form-control form-control-sm" placeholder="Ingresar nombres y apellidos" wire:model="name" autocomplete="off">
        @error('name') <span class="title-modules">{{ $message }}</span> @enderror
    </div>

    <div class="col-12 col-md-6 col-lg-auto">
        <label for="document_expiration_date"
               class="form-label {{ $highlightExpiration && $this->documentExpirationExpired ? 'label-expired' : '' }}">
            Doc F.Vencimiento
        </label>
        <input id="document_expiration_date" type="text"
               class="form-control form-control-sm"
               wire:model="document_expiration_date">
        @error('document_expiration_date') <span class="title-modules">{{ $message }}</span> @enderror
    </div>


    <div class="col-12 col-md-6 col-lg-auto">
        <label for="birthdate" class="form-label">Fecha Nacimiento</label>
        <input id="birthdate" type="text" class="form-control form-control-sm" wire:model="birthdate">
        @error('birthdate') <span class="title-modules">{{ $message }}</span> @enderror
    </div>

    <div class="col-12 col-md-6 col-lg-auto">
        <label for="district" class="form-label">Distrito</label>
        <input id="district" type="text" class="form-control form-control-sm" placeholder="Distrito" wire:model="district">
        @error('district') <span class="title-modules">{{ $message }}</span> @enderror
    </div>

    <div class="col-12 col-md-6 col-lg-auto">
        <label for="address" class="form-label">Dirección</label>
        <input id="address" type="text" class="form-control form-control-sm" placeholder="Ingresar dirección" wire:model="address">
        @error('address') <span class="title-modules">{{ $message }}</span> @enderror
    </div>

    <div class="col-12 col-md-6 col-lg-auto">
        <label for="phone" class="form-label">Teléfono</label>
        <input id="phone" type="text" class="form-control form-control-sm" placeholder="Teléfono" wire:model="phone" inputmode="tel" autocomplete="off">
        @error('phone') <span class="title-modules">{{ $message }}</span> @enderror
    </div>

    <div class="col-12 col-md-6 col-lg-auto">
        <label for="email" class="form-label">Email</label>
        <input id="email" type="email" class="form-control form-control-sm" placeholder="correo@dominio.com" wire:model="email" autocomplete="off">
        @error('email') <span class="title-modules">{{ $message }}</span> @enderror
    </div>

    <div class="col-12"><div class="app-divider-v justify-content-center"><p>FOTOS</p></div></div>

    @include('livewire.partials._multi-photos', ['entityLabel' => 'propietario'])
</div>

@include('partials.image-lightbox')
