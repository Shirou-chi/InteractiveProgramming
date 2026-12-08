@extends('layouts.admin')

@section('title', 'Event request details')

@php
    $facts = [
        ['When', $event->starts_at->format('D j M Y') . ' · ' . $event->starts_at->format('H:i') . '-' . $event->ends_at->format('H:i')],
        ['Where', $event->unit->facility->name . ' · ' . $event->unit->name],
        ['Who', $event->member->user->name . ' · ' . ucfirst($event->booking_as)],
        ['Email', $event->member->user->email],
        ['Sent', $event->created_at->format('D j M Y, H:i')],
    ];

    if ($event->approver) {
        $facts[] = ['Approved by', $event->approver->user->name];
    }

    if ($event->reject_reason) {
        $facts[] = ['Reason', $event->reject_reason];
    }
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Event request details</h1>
            <p class="text-body-secondary mb-0">Read only. This request was already decided.</p>
        </div>
        <a href="{{ route('booking.admin.event-history') }}" class="btn btn-secondary">Back to history</a>
    </header>

    <section class="card" aria-labelledby="request-title">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                <p class="font-monospace small text-body-secondary mb-1">EV-{{ str_pad($event->id, 5, '0', STR_PAD_LEFT) }}</p>
                @if ($event->status === 'cancelled' && ! $event->approved_by && $event->reject_reason)
                    <x-status-badge type="failed" label="Rejected" />
                @elseif ($event->status === 'cancelled')
                    <x-status-badge type="cancelled" />
                @else
                    <x-event-badge :event="$event" />
                @endif
            </div>
            <h2 id="request-title" class="h3 mb-3">{{ $event->purpose }}</h2>

            <dl class="row g-0 mb-0">
                @foreach ($facts as $fact)
                    <dt class="col-4 col-sm-3 fw-normal text-body-secondary py-2 border-bottom">{{ $fact[0] }}</dt>
                    <dd class="col-8 col-sm-9 mb-0 py-2 border-bottom text-break">{{ $fact[1] }}</dd>
                @endforeach
            </dl>
        </div>
    </section>
@endsection
