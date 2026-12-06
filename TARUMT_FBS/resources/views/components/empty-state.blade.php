{{-- Module: Shared | Owner: whole team | Component: empty list message with an icon and one next step (DS "Feedback") --}}
{{-- Use: <x-empty-state icon="ticket-perforated" title="No upcoming bookings"
                         text="Courts for the next 7 days open at 21:30 each night."
                         action-text="Find a court" action-href="{{ route('facility.browse') }}" /> --}}
{{-- icon = a Bootstrap Icons name without the "bi-" prefix --}}
@props(['icon' => 'inbox', 'title', 'text' => null, 'actionText' => null, 'actionHref' => null])
<div {{ $attributes->merge(['class' => 'card']) }}>
    <div class="card-body d-flex align-items-start gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-2" aria-hidden="true">
            <i class="bi bi-{{ $icon }} fs-5"></i>
        </span>
        <div>
            <p class="fw-medium mb-1">{{ $title }}</p>
            @if ($text)
                <p class="small text-body-secondary mb-2">{{ $text }}</p>
            @endif
            @if ($actionText && $actionHref)
                <a href="{{ $actionHref }}" class="small">{{ $actionText }}</a>
            @endif
        </div>
    </div>
</div>
