{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@props(['card'])

@php
    $id = $card['booking']->id;
@endphp

<div class="dropdown">
    <button type="button" {{ $attributes->merge(['class' => 'btn btn-secondary']) }} data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for {{ $card['name'] }}">
        <i class="bi bi-three-dots" aria-hidden="true"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        @if ($card['canChange'])
            <li><a class="dropdown-item" href="{{ $card['reschedule'] }}">Reschedule</a></li>
            <li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#cancel-{{ $id }}">{{ $card['refund'] > 0 ? 'Cancel and refund' : 'Cancel' }}</button></li>
        @elseif ($card['changeLocked'])
            <li><button type="button" class="dropdown-item" disabled>Reschedule</button></li>
            <li><button type="button" class="dropdown-item text-danger" disabled>Cancel</button></li>
            <li><span class="dropdown-item-text small text-body-secondary">{{ $card['changeHint'] }}</span></li>
        @endif
        @if ($card['leave'])
            <li>
                <form action="{{ $card['leave']['action'] }}" method="post" data-confirm-title="Leave {{ $card['name'] }}, {{ $card['booking']->starts_at->format('D j M H:i') }}?" data-confirm="Your place opens for others." data-confirm-ok="Leave match">
                    @csrf
                    <button type="submit" class="dropdown-item text-danger" @disabled($card['leave']['disabled'])>Leave match</button>
                </form>
            </li>
            @if ($card['leave']['disabled'])
                <li><span class="dropdown-item-text small text-body-secondary">{{ $card['leave']['hint'] }}</span></li>
            @endif
        @endif
    </ul>
</div>
