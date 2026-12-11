{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', 'Event requests')

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Event requests</h1>
            <p class="text-body-secondary mb-0">Approved requests show what to pay. Pending ones wait for the Sports Office.</p>
        </div>
        <a href="{{ route('booking.event-request') }}" class="btn btn-secondary">New request</a>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter event requests">
        @foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'cancelled' => 'Cancelled'] as $key => $text)
            <a href="{{ route('booking.event-status', ['filter' => $key]) }}" class="btn btn-sm chip {{ $filter === $key ? 'active' : '' }}"
               @if ($filter === $key) aria-current="page" @endif>{{ $text }}</a>
        @endforeach
    </nav>

    <div class="d-flex flex-column gap-4">
        @forelse ($events as $event)
            @php
                $deposit = $event->payments->firstWhere('type', 'deposit');
                $upcoming = $event->starts_at->isFuture();
                $canMove = $upcoming && $event->status === 'pending' && ! $event->payments->contains('status', 'paid');
                $canCancel = $upcoming && in_array($event->status, ['pending', 'confirmed']);
            @endphp
            <div>
                <article class="card" aria-labelledby="event-{{ $event->id }}-title">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-start gap-2 mb-2">
                            <div class="me-auto">
                                <h2 id="event-{{ $event->id }}-title" class="h3 mb-1">{{ $event->purpose }}</h2>
                                <p class="text-body-secondary mb-0">{{ $event->unit->facility->name }} {{ $event->unit->name }} · {{ $event->dateText() }} · <span class="font-monospace text-nowrap">{{ $event->starts_at->format('H:i') }}-{{ $event->ends_at->format('H:i') }}</span></p>
                            </div>
                            <x-event-badge :event="$event" />
                        </div>
                        @if ($event->status === 'cancelled' && $event->reject_reason)
                            <p class="small mb-0"><span class="text-danger">Reason:</span> {{ $event->reject_reason }}</p>
                        @elseif ($event->status === 'pending' && ! $event->approved_by)
                            <p class="small text-body-secondary mb-0">Sent {{ $event->created_at->format('D j M, H:i') }}. Replies usually take 3 working days.</p>
                        @elseif ($event->status === 'pending' && $deposit && $deposit->status === 'paid')
                            <p class="small text-body-secondary mb-0">Deposit paid. Open your ticket to confirm the booking.</p>
                        @elseif ($event->status === 'pending' && $deposit)
                            <p class="small text-body-secondary mb-0">Deposit due {{ $deposit->due_at->format('D j M Y, H:i') }}. Unpaid events are cancelled after this.</p>
                        @elseif ($event->status === 'pending')
                            <p class="small text-body-secondary mb-0">Approved. Pay the 50% deposit within 14 days to keep the venue.</p>
                        @endif
                    </div>
                    @if ($event->status === 'pending' && $event->approved_by)
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            @if (! $deposit || $deposit->status !== 'paid')
                                <a href="{{ route('payment.event-deposit', ['booking' => $event->id]) }}" class="btn btn-primary" data-confirm-title="Pay the deposit for {{ $event->purpose }}?" data-confirm="You check the amount and pay on the next page." data-confirm-ok="Go to payment">Pay deposit</a>
                            @endif
                            <a href="{{ route('booking.show-ticket', ['booking' => $event->id]) }}" class="btn btn-secondary">Ticket</a>
                            @if ($canMove)
                                <a href="{{ route('booking.event-reschedule', ['booking' => $event->id]) }}" class="btn btn-secondary">Reschedule</a>
                            @endif
                            @if ($canCancel)
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancel-event-{{ $event->id }}">Cancel</button>
                            @endif
                        </div>
                    @elseif ($event->status === 'confirmed')
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            <a href="{{ route('booking.show-ticket', ['booking' => $event->id]) }}" class="btn btn-secondary btn-sm">Ticket</a>
                            <a href="{{ route('payment.event-deposit', ['booking' => $event->id]) }}" class="btn btn-secondary btn-sm">Payments</a>
                            @if ($canCancel)
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancel-event-{{ $event->id }}">Cancel</button>
                            @endif
                        </div>
                    @elseif ($event->status === 'pending')
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            @if ($canMove)
                                <a href="{{ route('booking.event-reschedule', ['booking' => $event->id]) }}" class="btn btn-secondary btn-sm">Reschedule</a>
                            @endif
                            @if ($canCancel)
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancel-event-{{ $event->id }}">Cancel</button>
                            @endif
                        </div>
                    @elseif ($event->status === 'cancelled')
                        <div class="card-footer px-4 py-3">
                            <a href="{{ route('booking.event-request') }}" class="btn btn-secondary btn-sm">Send a new request</a>
                        </div>
                    @endif
                </article>
            </div>
        @empty
            <p class="text-body-secondary mb-0">{{ ['upcoming' => 'No upcoming event requests.', 'past' => 'No past events yet.', 'cancelled' => 'No cancelled or rejected requests.'][$filter] }}</p>
        @endforelse
    </div>

    @if ($events->hasPages())
        <nav class="d-flex align-items-center gap-2 mt-4" aria-label="Event request pages">
            <span class="small text-body-secondary me-auto">{{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }}</span>
            @if ($events->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
            @else <a href="{{ $events->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
            @if ($events->hasMorePages()) <a href="{{ $events->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
            @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
        </nav>
    @endif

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
