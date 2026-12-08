@inject('clubRepository', 'App\Repositories\Contracts\ClubRepositoryContract')
@php($club = $clubRepository->current())
<x-mail::layout>
    {{-- Header --}}
    <x-slot:header>
        <x-mail::header :url="config('app.url')">
            {{ $club->name }}
        </x-mail::header>
    </x-slot:header>

    {{-- Body --}}
    {{ $slot }}

    {{-- Subcopy --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {{ $subcopy }}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Footer --}}
    <x-slot:footer>
        <x-mail::footer>
            {{ $club->name }}@if ($club->address !== null) · {{ $club->address->street }} · {{ $club->address->postalCode }} {{ $club->address->city }}@endif
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>
