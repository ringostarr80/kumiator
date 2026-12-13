<x-action-section>
    <x-slot name="title">
        {{ __('app.my_data') }}
    </x-slot>

    <x-slot name="description">
        {{ __('app.my_data_description') }}
    </x-slot>

    <x-slot name="content">
        <div class="max-w-xl text-sm text-gray-600 dark:text-gray-400">
            {{ __('app.my_data_info') }}
        </div>

        <div class="mt-5">
            <x-confirms-password wire:then="downloadPersonalData">
                <x-secondary-button wire:loading.attr="disabled">
                    {{ __('app.my_data_download') }}
                </x-secondary-button>
            </x-confirms-password>
        </div>

        <form method="POST" action="{{ route('profile.personal-data') }}" x-data
              x-on:personal-data-download-confirmed.window="$el.submit()">
            @csrf
        </form>

        <x-password-confirmation-modal scope="personal-data" />
    </x-slot>
</x-action-section>
