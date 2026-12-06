{{-- `autocomplete="off"`: Die Felder beschreiben den Verein, nicht das eigene Konto. Der Browser soll hier
     keine eigene Anschrift vorschlagen. --}}
<x-form-section submit="save">
    <x-slot name="title">
        {{ __('app.club_details') }}
    </x-slot>

    <x-slot name="description">
        {{ __('app.club_details_description') }}
    </x-slot>

    <x-slot name="form">
        <x-input-error for="outdated" class="col-span-6" />

        <div class="col-span-6 sm:col-span-4">
            <x-label for="name" value="{{ __('app.club_name') }}" />
            <x-input id="name" type="text" class="mt-1 block w-full" wire:model="name" required autocomplete="off" />
            <x-input-error for="name" class="mt-2" />
        </div>

        <div class="col-span-6 sm:col-span-4">
            <x-label for="street" value="{{ __('app.club_street') }}" />
            <x-input id="street" type="text" class="mt-1 block w-full" wire:model="street" autocomplete="off" />
            <x-input-error for="street" class="mt-2" />
        </div>

        <div class="col-span-6 sm:col-span-2">
            <x-label for="postalCode" value="{{ __('app.club_postal_code') }}" />
            <x-input id="postalCode" type="text" inputmode="numeric" class="mt-1 block w-full" wire:model="postalCode" autocomplete="off" />
            <x-input-error for="postalCode" class="mt-2" />
        </div>

        <div class="col-span-6 sm:col-span-4">
            <x-label for="city" value="{{ __('app.club_city') }}" />
            <x-input id="city" type="text" class="mt-1 block w-full" wire:model="city" autocomplete="off" />
            <x-input-error for="city" class="mt-2" />
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-action-message class="me-3" on="saved">
            {{ __('app.saved') }}
        </x-action-message>

        <x-button>
            {{ __('app.save') }}
        </x-button>
    </x-slot>
</x-form-section>
