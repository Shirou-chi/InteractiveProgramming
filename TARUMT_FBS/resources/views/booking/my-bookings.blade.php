{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', 'My bookings')

@php
    $filters = [
        'upcoming' => 'Upcoming · ' . $groups['upcoming']->count(),
        'past' => 'Past',
        'cancelled' => 'Cancelled',
    ];

    $cards = [];
    foreach ($shown as $booking) {
        $isOwner = $booking->member_id == $member->user_id;
        $cutOff = \App\Http\Controllers\BookingController::CUT_OFF_HOURS;
        $changeable = $isOwner && in_array($booking->status, ['pending', 'confirmed']) && $booking->starts_at->isFuture();
        $canChange = $changeable && $booking->starts_at->copy()->subHours($cutOff)->isFuture();
        $canRent = $isOwner
            && $booking->status === 'confirmed'
            && $booking->starts_at->isFuture()
            && $booking->unit->facility->equipment->isNotEmpty();

        $leave = null;

        if (! $isOwner && $booking->status === 'confirmed' && $booking->starts_at->isFuture()) {
            $leave = [
                'action' => $booking->openMatch ? route('booking.open-match.leave', ['match' => $booking->openMatch->id]) : route('booking.leave', ['booking' => $booking->id]),
                'disabled' => $booking->openMatch && $booking->starts_at->copy()->subHours($cutOff)->isPast(),
                'hint' => "You can't leave within " . $cutOff . ' hours of the start.',
            ];
        }

        $confirm = new \Illuminate\View\ComponentAttributeBag();
        $waiting = null;
        $split = $booking->payments->where('status', 'pending')->first(fn ($payment) => $payment->shares->isNotEmpty());

        if ($booking->status === 'pending' && $isOwner && $booking->isHeldOpenMatch()) {
            $heldPayment = $booking->payments->firstWhere('status', 'pending');
            $paidSeats = $heldPayment->shares->where('status', 'paid')->count();
            $restShare = $heldPayment->shares->where('member_id', $booking->member_id)->firstWhere('status', 'pending');
            $emptySeats = $booking->openMatch->target_pax - $paidSeats;

            if ($restShare) {
                $waiting = 'Pay for ' . $emptySeats . ' empty ' . \Illuminate\Support\Str::plural('seat', $emptySeats) . ' RM' . number_format($restShare->amount, 2) . ' by ' . $heldPayment->due_at->copy()->addHour()->format('D j M, H:i');
                $main = ['Pay for empty seats', route('payment.split-status', ['payment' => $heldPayment->id])];
            } else {
                $waiting = 'Waiting for players: ' . $paidSeats . ' of ' . $booking->openMatch->target_pax . ' paid · deadline ' . $heldPayment->due_at->format('D j M, H:i');
                $main = ['Waiting for players', route('payment.split-status', ['payment' => $heldPayment->id])];
            }
        } elseif ($booking->status === 'pending' && $isOwner && $split && ! $booking->openMatch) {
            $main = ['Split: ' . $split->shares->where('status', 'paid')->count() . ' of ' . $split->shares->where('status', '!=', 'expired')->count() . ' paid', route('payment.split-status', ['payment' => $split->id])];
        } elseif ($booking->status === 'pending' && $isOwner) {
            $main = ['Pay now', route('payment.checkout', ['booking' => $booking->id])];
            $confirm = new \Illuminate\View\ComponentAttributeBag([
                'data-confirm-title' => 'Pay for ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ', ' . $booking->starts_at->format('D j M H:i') . '?',
                'data-confirm' => 'You check the total and pay on the next page.',
                'data-confirm-ok' => 'Go to payment',
            ]);
        } else {
            $main = ['Show QR', route('booking.show-ticket', ['booking' => $booking->id])];
        }

        $cards[] = [
            'booking' => $booking,
            'name' => $booking->unit->facility->name . ' ' . $booking->unit->name,
            'place' => $booking->unit->facility->building . ($isOwner ? '' : ' · Joined'),
            'code' => 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT),
            'status' => str_replace('_', '-', $booking->status),
            'main' => $main,
            'waiting' => $waiting,
            'confirm' => $confirm,
            'refund' => $refundAmounts[$booking->id] ?? 0,
            'canChange' => $canChange,
            'changeLocked' => $changeable && ! $canChange,
            'changeHint' => "You can't cancel or reschedule within {$cutOff} hours of the start.",
            'canRent' => $canRent,
            'leave' => $leave,
            'reschedule' => route('booking.manage', ['booking' => $booking->id]),
        ];
    }

    $next = $groups['upcoming']->first();
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">My bookings</h1>
            <p class="text-body-secondary mb-0">{{ $groups['upcoming']->count() }} coming up. Check in at the counter from your start time until 15 minutes after.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('facility.browse') }}" class="btn btn-primary">Book a court</a>
            <a href="{{ route('booking.event-request') }}" class="btn btn-secondary">Book event</a>
        </div>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <nav id="bookings-list" class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter bookings" data-live-bookings="{{ route('booking.statuses', [], false) }}">
        @foreach ($filters as $key => $text)
            <a href="{{ route('booking.my-bookings', ['filter' => $key]) }}" class="btn btn-sm chip {{ $filter === $key ? 'active' : '' }}"
               @if ($filter === $key) aria-current="page" @endif>{{ $text }}</a>
        @endforeach
    </nav>

    @if (! $cards)
        <p class="text-body-secondary">No bookings here yet.</p>
    @endif

    <div class="d-none d-md-flex flex-column gap-4">
        @foreach ($cards as $card)
            <article class="card flex-row overflow-hidden">
                <div class="m3-date d-flex flex-column justify-content-center bg-body-secondary">
                    <span class="small text-body-secondary">{{ $card['booking']->starts_at->format('D') }}</span>
                    <span class="font-heading fs-2 fw-bold lh-1">{{ $card['booking']->starts_at->format('j') }}</span>
                    <span class="small text-body-secondary">{{ $card['booking']->starts_at->format('M') }}</span>
                </div>
                <div class="card-body d-flex flex-wrap align-items-center gap-3 px-4">
                    <div class="me-auto">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 class="h3 mb-0">{{ $card['name'] }}</h2>
                            <x-status-badge :type="$card['status']" :data-booking-status="$card['booking']->id" />
                        </div>
                        <p class="mb-0">
                            <span class="font-monospace fw-medium">{{ $card['booking']->starts_at->format('H:i') }}-{{ $card['booking']->ends_at->format('H:i') }}</span>
                            <span class="text-body-secondary"> · {{ $card['place'] }} · </span>
                            <span class="font-monospace small text-body-secondary">{{ $card['code'] }}</span>
                        </p>
                        @if ($card['waiting'])
                            <p class="small text-warning mt-1 mb-0"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>{{ $card['waiting'] }}</p>
                        @endif
                        @if ($filter === 'upcoming' && $card['main'][0] === 'Show QR')
                            <p class="small text-body-secondary mt-1 mb-0"><i class="bi bi-qr-code me-1" aria-hidden="true"></i>Show this QR at the counter to check in.</p>
                        @endif
                    </div>
                    <div class="d-flex flex-column align-items-end gap-1 ms-auto">
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ $card['main'][1] }}" {{ $card['confirm']->merge(['class' => 'btn btn-secondary']) }}>{{ $card['main'][0] }}</a>
                            @if ($card['canRent'])
                                <a href="{{ route('facility.equipment', ['booking' => $card['booking']->id]) }}" class="btn btn-secondary">Rent equipment</a>
                            @endif
                            @if ($card['canChange'])
                                <a href="{{ $card['reschedule'] }}" class="btn btn-secondary">Reschedule</a>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancel-{{ $card['booking']->id }}">{{ $card['refund'] > 0 ? 'Cancel and refund' : 'Cancel' }}</button>
                            @elseif ($card['changeLocked'])
                                <span class="d-inline-flex gap-2" tabindex="0" data-bs-toggle="tooltip" data-bs-title="{{ $card['changeHint'] }}">
                                    <button type="button" class="btn btn-secondary" disabled>Reschedule</button>
                                    <button type="button" class="btn btn-outline-danger" disabled>Cancel</button>
                                </span>
                            @endif
                            @if ($card['leave'])
                                <form action="{{ $card['leave']['action'] }}" method="post" data-confirm-title="Leave {{ $card['name'] }}, {{ $card['booking']->starts_at->format('D j M H:i') }}?" data-confirm="Your place opens for others." data-confirm-ok="Leave match">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger" @disabled($card['leave']['disabled']) aria-describedby="leave-hint-{{ $card['booking']->id }}">Leave match</button>
                                </form>
                            @endif
                        </div>
                        @if ($card['leave'] && $card['leave']['disabled'])
                            <p class="small text-body-secondary mb-0" id="leave-hint-{{ $card['booking']->id }}">{{ $card['leave']['hint'] }}</p>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="d-md-none">
        @if ($filter === 'upcoming' && $next)
            <x-ticket layout="vertical" :facility="$next->unit->facility->name" :venue="$next->unit->facility->building" :start="$next->starts_at->format('H:i')" :end="$next->ends_at->format('H:i')"
                      :court="Str::after($next->unit->name, 'Court ')" :date="$next->starts_at->format('D j M')" :check-in-by="$next->starts_at->copy()->addMinutes(15)->format('H:i')"
                      :code="$cards[0]['code']" :status="$cards[0]['status']" :booking-id="$next->id" :qr="$next->status === 'confirmed' ? $next->qr_token : null" class="mb-2" />
            @if ($cards[0]['main'][0] === 'Show QR')
                <p class="small text-body-secondary mb-2"><i class="bi bi-qr-code me-1" aria-hidden="true"></i>Show this QR at the counter to check in.</p>
            @endif
            @if ($cards[0]['waiting'])
                <p class="small text-warning mb-2"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>{{ $cards[0]['waiting'] }}</p>
            @endif
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="{{ $cards[0]['main'][1] }}" {{ $cards[0]['confirm']->merge(['class' => 'btn btn-secondary flex-grow-1']) }}>{{ $cards[0]['main'][0] === 'Show QR' ? 'Open ticket' : $cards[0]['main'][0] }}</a>
                @if ($cards[0]['canRent'])
                    <a href="{{ route('facility.equipment', ['booking' => $cards[0]['booking']->id]) }}" class="btn btn-secondary">Rent equipment</a>
                @endif
                @if ($cards[0]['canChange'] || $cards[0]['changeLocked'] || $cards[0]['leave'])
                    <x-booking-menu :card="$cards[0]" />
                @endif
            </div>
        @endif

        @foreach ($cards as $card)
            @continue($filter === 'upcoming' && $loop->first)
            <div class="border-bottom {{ $filter === 'upcoming' ? 'pb-3' : '' }}">
                <a href="{{ $card['main'][1] }}" {{ $card['confirm']->merge(['class' => 'd-flex align-items-center gap-3 py-3 text-body text-decoration-none']) }}>
                    <span class="lh-sm">
                        <span class="d-block small text-body-secondary">{{ $card['booking']->starts_at->format('D') }}</span>
                        <span class="fs-4">{{ $card['booking']->starts_at->format('j') }}</span>
                    </span>
                    <span class="flex-grow-1 ms-2">
                        <span class="d-block">{{ $card['name'] }}</span>
                        <small class="text-body-secondary">{{ $card['booking']->starts_at->format('H:i') }} · {{ $card['place'] }}</small>
                    </span>
                    <x-status-badge :type="$card['status']" :data-booking-status="$card['booking']->id" />
                </a>
                @if ($card['waiting'])
                    <p class="small text-warning mb-2"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>{{ $card['waiting'] }}</p>
                @endif
                @if ($filter === 'upcoming')
                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ $card['main'][1] }}" {{ $card['confirm']->merge(['class' => 'btn btn-secondary btn-sm']) }}>{{ $card['main'][0] }}</a>
                        @if ($card['canRent'])
                            <a href="{{ route('facility.equipment', ['booking' => $card['booking']->id]) }}" class="btn btn-secondary btn-sm">Rent equipment</a>
                        @endif
                        @if ($card['canChange'] || $card['changeLocked'] || $card['leave'])
                            <x-booking-menu :card="$card" class="btn-sm" />
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    @if ($shown->hasPages())
        <div class="mt-4">{{ $shown->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
    @endif

    <section class="mt-5" aria-labelledby="events-title">
        <h2 id="events-title" class="h3 mb-3">Event requests</h2>
        <div class="card">
            <div class="card-body py-2">
                @forelse ($events as $event)
                    @php
                        $eventPaid = $event->payments->contains(fn ($payment) => $payment->status === 'paid' || $payment->shares->contains('status', 'paid'));
                        $eventUpcoming = $event->starts_at->isFuture();
                        $eventCanMove = $eventUpcoming && $event->status === 'pending' && ! $eventPaid;
                        $eventCanCancel = $eventUpcoming && in_array($event->status, ['pending', 'confirmed']);
                    @endphp
                    <div class="d-flex flex-wrap align-items-start gap-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                        <div class="me-auto">
                            <p class="fw-semibold mb-0">{{ $event->purpose }}</p>
                            <p class="small text-body-secondary mb-0">{{ $event->unit->facility->name }} · {{ $event->dateText() }}</p>
                        </div>
                        <div class="d-flex flex-column align-items-end gap-2 ms-auto">
                            <x-event-badge :event="$event" />
                            @if (($event->approved_by && $event->status === 'pending') || $eventCanMove || $eventCanCancel)
                                <div class="d-flex flex-wrap justify-content-end gap-2">
                                    @if ($event->approved_by && $event->status === 'pending')
                                        <a href="{{ route('payment.event-deposit', ['booking' => $event->id]) }}" class="btn btn-primary btn-sm" data-confirm-title="Pay the deposit for {{ $event->purpose }}?" data-confirm="You check the amount and pay on the next page." data-confirm-ok="Go to payment">Pay deposit</a>
                                    @endif
                                    @if ($eventCanMove)
                                        <a href="{{ route('booking.event-reschedule', ['booking' => $event->id]) }}" class="btn btn-secondary btn-sm">Reschedule</a>
                                    @endif
                                    @if ($eventCanCancel)
                                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancel-event-{{ $event->id }}">Cancel</button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-body-secondary py-3 mb-0">No {{ $filter }} event requests.</p>
                @endforelse
            </div>
            <div class="card-footer d-flex flex-wrap align-items-center gap-3 px-4 py-3">
                @if ($events->hasPages())
                    <div class="w-100">{{ $events->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
                @endif
                <a href="{{ route('booking.event-status') }}" class="link-light">See all event requests</a>
            </div>
        </div>
    </section>

    <p class="d-flex gap-2 small text-body-secondary mt-4 mb-0">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        Cancel or reschedule up to 2 h before the start time.
    </p>

    @foreach ($cards as $card)
        @if ($card['canChange'])
            @php
                $isSplit = $card['booking']->payments->contains(fn ($payment) => $payment->shares->isNotEmpty());
                $refundText = 'RM' . number_format($card['refund'], 2) . ($isSplit ? ' (your share) goes back to your card. Each player\'s share goes back to the card they paid with.' : ' goes back to your card.');
            @endphp
            <x-cancel-modal :id="'cancel-' . $card['booking']->id" :action="route('booking.cancel', ['booking' => $card['booking']->id])"
                            :title="'Cancel ' . $card['name'] . ', ' . $card['booking']->starts_at->format('D j M H:i') . '?'"
                            :text="$card['refund'] > 0 ? 'The court goes back to other members. ' . $refundText : 'The court goes back to other members. If you paid, we refund you automatically.'" />
        @endif
    @endforeach

    @foreach ($events as $event)
        @if ($event->starts_at->isFuture() && in_array($event->status, ['pending', 'confirmed']))
            <x-cancel-modal :id="'cancel-event-' . $event->id" :action="route('booking.event-cancel', ['booking' => $event->id])"
                            :title="'Cancel ' . $event->purpose . '?'"
                            :text="$event->payments->contains('status', 'paid') ? 'The venue goes back to other members and we refund what you paid.' : 'The venue goes back to other members. Any unpaid deposit or balance is called off.'"
                            keep="Keep event" confirm="Cancel event" />
        @endif
    @endforeach

    <x-confirm-modal />
@endsection
