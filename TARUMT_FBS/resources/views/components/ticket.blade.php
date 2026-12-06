{{-- Module: Shared | Owner: whole team | Component: booking ticket with lime QR stub and notches (S.02, 3.06m, 3.07) --}}
{{-- Use: <x-ticket facility="Badminton Hall" venue="Sports Complex GF" start="19:00" end="20:00" court="02"
                   players="4" check-in-by="19:15" paid="Free" code="BK-2611-04830" status="confirmed" />
     layout="horizontal" (default): stub on the right; on phones the stub becomes a lime "Show QR" bar under the ticket.
     layout="vertical" (3.07, 3.06m): time on top, big QR block below, at every width. Optional date="Mon 23 Nov 2026".
     status = any <x-status-badge> type.
     Horizontal layout only: buttons put between <x-ticket ...> and </x-ticket> show at the bottom of the ticket body,
     so the ticket box (not a button row under it) lines up with the card next to it. --}}
@props([
    'layout' => 'horizontal',
    'facility',
    'venue',
    'start',
    'end',
    'court',
    'date' => null,
    'players' => null,
    'checkInBy',
    'paid' => null,
    'code',
    'status' => 'confirmed',
])
@if ($layout === 'vertical')
    <article {{ $attributes->merge(['class' => 'ticket ticket-vertical']) }} aria-label="Booking {{ $code }}: {{ $facility }}, {{ $start }} to {{ $end }}">
        <div class="ticket-body">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                <span class="text-body-secondary small me-auto">{{ $facility }} · {{ $venue }}</span>
                <x-status-badge :type="$status" class="d-none d-md-inline-flex" />
            </div>
            <div class="d-flex flex-wrap align-items-end column-gap-3 mb-2">
                <span class="ticket-time">{{ $start }}</span>
                <span class="fs-3 text-body-secondary pb-1"><i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $end }}</span>
            </div>
            <p class="mb-0">{{ $date ? $date . ' · ' : '' }}Court {{ $court }}</p>
        </div>

        <div class="ticket-stub">
            {{-- TODO backend: swap the icon for a real QR image of the booking code. --}}
            <i class="bi bi-qr-code ticket-qr" role="img" aria-label="QR code for {{ $code }}"></i>
            <span class="font-monospace">{{ $code }}</span>
            <span>Check in by {{ $checkInBy }}</span>
        </div>
    </article>
@else
    <article {{ $attributes->merge(['class' => 'ticket']) }} aria-label="Booking {{ $code }}: {{ $facility }}, {{ $start }} to {{ $end }}">
        <div class="ticket-body">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <span class="text-body-secondary small">{{ $facility }} · {{ $venue }}</span>
                <x-status-badge :type="$status" class="d-none d-md-inline-flex" />
            </div>

            <div class="d-flex align-items-end gap-3 mb-3 mb-md-4">
                <span class="ticket-time">{{ $start }}</span>
                <span class="fs-2 text-body-secondary pb-2"><i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $end }}</span>
            </div>

            <dl class="d-flex flex-wrap row-gap-3 column-gap-4 column-gap-xl-5 mb-0">
                <div>
                    <dt class="overline fw-medium">Court</dt>
                    <dd class="fs-3 mb-0">{{ $court }}</dd>
                </div>
                @if ($players)
                    <div class="d-none d-md-block">
                        <dt class="overline fw-medium">Players</dt>
                        <dd class="fs-3 mb-0">{{ $players }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="overline fw-medium">Check in by</dt>
                    <dd class="fs-3 mb-0 text-warning font-heading">{{ $checkInBy }}</dd>
                </div>
                @if ($paid)
                    <div class="d-none d-md-block">
                        <dt class="overline fw-medium">Paid</dt>
                        <dd class="fs-3 mb-0">{{ $paid }}</dd>
                    </div>
                @endif
            </dl>

            @if ($slot->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 mt-4">{{ $slot }}</div>
            @endif
        </div>

        <div class="ticket-stub">
            {{-- Desktop: QR + code. TODO backend: swap the icon for a real QR image of the booking code. --}}
            <i class="bi bi-qr-code ticket-qr d-none d-md-block" role="img" aria-label="QR code for {{ $code }}"></i>
            <span class="d-none d-md-block small">Show at the counter</span>
            <span class="d-none d-md-block font-monospace small">{{ $code }}</span>
            {{-- Phone: one lime bar --}}
            <span class="d-md-none">Show QR at the counter</span>
            <i class="bi bi-qr-code fs-4 d-md-none" aria-hidden="true"></i>
        </div>
    </article>
@endif
