{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@props(['state' => 'free', 'time', 'label' => null, 'href' => null])
@php
    $defaultLabels = [
        'free'       => 'Open',
        'selected'   => 'Selected',
        'booked'     => 'Booked',
        'closed'     => 'Closed',
        'unreleased' => 'Opens 21:30',
        'shared'     => 'Spots left',
    ];
    $label = $label ?? ($defaultLabels[$state] ?? '');
    $canClick = in_array($state, ['free', 'selected', 'shared']);
@endphp
@if ($href && ! $canClick)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'slot slot-' . $state . ' text-decoration-none']) }} aria-label="{{ $time }}, {{ $label }}. See other times">
        <span class="slot-time">
            {{ $time }}
            <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </span>
        <span class="slot-label">{{ $label }}</span>
    </a>
@else
<button type="button" {{ $attributes->merge(['class' => 'slot slot-' . $state]) }}
        @if (! $canClick) disabled @endif
        @if ($state === 'selected') aria-pressed="true" @endif>
    <span class="slot-time">
        {{ $time }}
        @if ($state === 'selected') <i class="bi bi-check-lg" aria-hidden="true"></i> @endif
        @if ($state === 'unreleased') <i class="bi bi-lock" aria-hidden="true"></i> @endif
    </span>
    <span class="slot-label">{{ $label }}</span>
</button>
@endif
