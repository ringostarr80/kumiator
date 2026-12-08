@inject('clubRepository', 'App\Repositories\Contracts\ClubRepositoryContract')
<x-mail::message>
{{-- Greeting --}}
@if (! empty($greeting))
# {{ $greeting }}
@else
@if ($level === 'error')
# @lang('Whoops!')
@else
# @lang('Hello!')
@endif
@endif

{{-- Intro Lines --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Action Button --}}
@isset($actionText)
<?php
    $color = match ($level) {
        'success', 'error' => $level,
        default => 'primary',
    };
?>
<x-mail::button :url="$actionUrl" :color="$color">
{{ $actionText }}
</x-mail::button>
@endisset

{{-- Outro Lines --}}
@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{-- Salutation: als HTML-Block, den Markdown nicht deutet; „1. FC Köln“ würde sonst zur Liste --}}
@if (! empty($salutation))
{{ $salutation }}
@else
<p>{{ __('app.mail_salutation') }}<br>
{{ $clubRepository->current()->name }}</p>
@endif

{{-- Subcopy --}}
@isset($actionText)
<x-slot:subcopy>
{{ __('app.mail_action_hint', ['actionText' => $actionText]) }} <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
