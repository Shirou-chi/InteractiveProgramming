{{-- Module: Shared | Owner: whole team | Component: one slot in an availability grid (DS "Slot cells") --}}
{{-- Use: <x-slot-cell state="free" time="19:00" />  <x-slot-cell state="closed" time="19:00" label="Closed: Tarcian Run" /> --}}
{{-- state: free | selected | booked | closed | unreleased | shared. Only free, selected and shared can be clicked. --}}
@props(['state' => 'free', 'time', 'label' => null])
@php
    $defaultLabels = [
        'free'       => 'Free',
        'selected'   => 'Selected',
        'booked'     => 'Booked',
        'closed'     => 'Closed',
        'unreleased' => 'Opens 21:30',
        'shared'     => 'Spots left',
    ];
    $label = $label ?? ($defaultLabels[$state] ?? '');
    $canClick = in_array($state, ['free', 'selected', 'shared']);
@endphp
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
