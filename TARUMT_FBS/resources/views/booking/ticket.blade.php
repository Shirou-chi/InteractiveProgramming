{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', 'Your ticket')

@php
    $facility = $booking->unit->facility;
    $code = 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);
    $checkInBy = $booking->starts_at->copy()->addMinutes(15)->format('H:i');

    if ($paid > 0) {
        $paidText = 'RM' . number_format($paid, 2);
    } elseif ($booking->status === 'pending') {
        $paidText = 'Not paid yet';
    } else {
        $paidText = 'Free';
    }

    $details = [
        ['Name', $booking->member->user->name],
        ['Players', $booking->bookingParticipants->count() + 1],
        ['Paid', $paidText],
    ];

    $canChange = $isOwner && ! $booking->purpose && in_array($booking->status, ['pending', 'confirmed']) && $booking->starts_at->copy()->subHours(2)->isFuture();

    $canLeave = ! $isOwner && in_array($booking->status, ['pending', 'confirmed']) && $booking->starts_at->isFuture();

    $changes = [];
    if ($canLeave) {
        $changes[] = ['icon' => 'bi-box-arrow-right', 'title' => 'Leave booking', 'text' => 'Not playing? Take yourself off this booking.', 'modal' => '#leave-' . $booking->id];
    }
    if ($canChange) {
        $changes[] = ['icon' => 'bi-arrow-left-right', 'title' => 'Reschedule', 'text' => 'Up to 2 hours before the start.', 'href' => route('booking.manage', ['booking' => $booking->id])];
        $changes[] = ['icon' => 'bi-x-lg', 'title' => 'Cancel', 'text' => 'Releases the court to others.', 'modal' => '#cancel-' . $booking->id];
    }
    $changes[] = ['icon' => 'bi-tools', 'title' => 'Report damage', 'text' => 'Broken net, light or floor on your court.', 'href' => route('facility.report-damage', ['booking' => $booking->id])];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Your ticket: {{ $facility->name }} {{ $booking->unit->name }}</h1>
        <p class="text-body-secondary mb-0">Show the QR code at the {{ $facility->building }} counter. Turn your screen brightness up.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($paymentNote)
        <div class="alert alert-warning" role="status">{{ $paymentNote }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-5">
            <x-ticket layout="vertical" :facility="$facility->name" :venue="$facility->building" :start="$booking->starts_at->format('H:i')" :end="$booking->ends_at->format('H:i')"
                      :court="Str::after($booking->unit->name, 'Court ')" :date="$booking->starts_at->format('D j M Y')" :check-in-by="$checkInBy" :code="$code"
                      :status="str_replace('_', '-', $booking->status)" :qr="$booking->qr_token" class="h-100" />
        </div>

        <div class="col-lg-7 card-stack">
            <section class="card" aria-labelledby="details-title">
                <div class="card-body">
                    <h2 id="details-title" class="h3 mb-3">Booking details</h2>
                    <dl class="row g-0 mb-0">
                        @foreach ($details as $detail)
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">{{ $detail[0] }}</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $detail[1] }}</dd>
                        @endforeach
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary pt-2">Check in by</dt>
                        <dd class="col-7 col-sm-8 mb-0 pt-2">
                            <span class="font-monospace fw-medium text-warning">{{ $checkInBy }}</span>
                            <span class="d-block small text-body-secondary">Check in at the counter from {{ $booking->starts_at->format('H:i') }} until {{ $checkInBy }}. If you're not scanned by then, the court goes to the next person and you may get a ban.</span>
                        </dd>
                    </dl>
                </div>
            </section>

            <section class="card" aria-labelledby="changes-title">
                <div class="card-body pb-2">
                    <h2 id="changes-title" class="h3 mb-2">Need to change something?</h2>
                    @foreach ($changes as $change)
                        @if (isset($change['modal']))
                            <button type="button" class="btn btn-link d-flex align-items-center gap-3 w-100 px-0 py-3 rounded-0 text-start text-body text-decoration-none fw-normal {{ $loop->last ? '' : 'border-bottom' }}" data-bs-toggle="modal" data-bs-target="{{ $change['modal'] }}">
                        @else
                            <a href="{{ $change['href'] }}" class="d-flex align-items-center gap-3 py-3 text-body text-decoration-none {{ $loop->last ? '' : 'border-bottom' }}">
                        @endif
                            <i class="bi {{ $change['icon'] }} fs-5 text-body-secondary" aria-hidden="true"></i>
                            <span class="flex-grow-1">
                                <span class="d-block fw-medium">{{ $change['title'] }}</span>
                                <small class="text-body-secondary">{{ $change['text'] }}</small>
                            </span>
                            <i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i>
                        @if (isset($change['modal']))
                            </button>
                        @else
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        </div>
    </div>

    @if ($canChange)
        <x-cancel-modal :id="'cancel-' . $booking->id" :action="route('booking.cancel', ['booking' => $booking->id])"
                        :title="'Cancel ' . $facility->name . ' ' . $booking->unit->name . ', ' . $booking->starts_at->format('D j M H:i') . '?'"
                        text="The court goes back to other members. If you paid, we refund you automatically." />
    @endif

    @if ($canLeave)
        <x-cancel-modal :id="'leave-' . $booking->id" :action="route('booking.leave', ['booking' => $booking->id])"
                        :title="'Leave ' . $facility->name . ' ' . $booking->unit->name . ', ' . $booking->starts_at->format('D j M H:i') . '?'"
                        :text="$booking->member->user->name . ' keeps the booking. It comes off your My bookings.'"
                        keep="Stay in booking" confirm="Leave booking" />
    @endif
@endsection
