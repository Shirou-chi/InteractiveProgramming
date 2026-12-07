@extends('layouts.member')

@section('title', 'Change booking')

@php
    $code = 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);
    $pickedDay = 0;
    foreach ($days as $i => $day) {
        if ($day['date'] === $booking->starts_at->toDateString()) {
            $pickedDay = $i;
        }
    }
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Change your booking</h1>
        <p class="text-body-secondary mb-0">{{ $booking->unit->facility->name }} {{ $booking->unit->name }} · {{ $booking->starts_at->format('D j M') }} · <span class="font-monospace">{{ $booking->starts_at->format('H:i') }}</span> · <span class="font-monospace">{{ $code }}</span></p>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($tooLate)
        <div class="alert alert-warning" role="status">Changes close 2 hours before the start time, so this booking can't be changed any more.</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <form action="{{ route('booking.reschedule', ['booking' => $booking->id]) }}" method="post" class="card h-100" aria-labelledby="reschedule-title">
                @csrf
                <input type="hidden" name="starts_at" id="new-starts-at" value="">
                <div class="card-body">
                    <h2 id="reschedule-title" class="h3 mb-1">Reschedule</h2>
                    <p class="text-body-secondary mb-3">Pick a new day and time on {{ $booking->unit->name }} ({{ $length }} h).</p>
                    <div class="d-flex gap-2 overflow-x-auto pb-2 mb-3" role="group" aria-label="New day">
                        @foreach ($days as $i => $day)
                            <button type="button" class="btn chip m3-day" data-day-target="{{ $i }}" aria-pressed="{{ $i === $pickedDay ? 'true' : 'false' }}">
                                <span class="d-block small">{{ $day['name'] }}</span>
                                <span class="d-block fw-semibold">{{ $day['short'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    @foreach ($days as $i => $day)
                        <div class="m3-slots mb-4" data-slot-grid data-day-panel="{{ $i }}" @if ($i !== $pickedDay) hidden @endif>
                            @foreach ($day['cells'] as $cell)
                                <x-slot-cell :state="$cell['state']" :time="$cell['time']" :label="$cell['state'] === 'free' ? 'Free' : $cell['label']"
                                             data-starts="{{ $cell['startsAt'] }}" data-text="{{ $day['label'] }} · {{ $cell['time'] }}" />
                            @endforeach
                        </div>
                    @endforeach
                    <div class="money-row py-2 border-top">
                        <span class="text-body-secondary">Now</span>
                        <span class="money-row-amount">{{ $booking->starts_at->format('D j M · H:i') }}</span>
                    </div>
                    <div class="money-row py-2">
                        <span class="text-body-secondary">New time</span>
                        <span class="money-row-amount" id="new-time-text">Pick a time</span>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary" id="move-button" disabled>Move booking</button>
                    <a href="{{ route('booking.my-bookings') }}" class="btn btn-secondary">Keep current</a>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <form action="{{ route('booking.cancel', ['booking' => $booking->id]) }}" method="post" class="card h-100" aria-labelledby="cancel-title">
                @csrf
                <div class="card-body">
                    <h2 id="cancel-title" class="h3 mb-1">Cancel instead</h2>
                    <p class="text-body-secondary mb-4">Cancelling frees the slot for others. If you already paid, ask for a refund on the <a href="{{ route('payment.refund-request') }}" class="link-light">refund page</a>.</p>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-outline-danger" @disabled($tooLate)>Cancel booking</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-starts]').forEach(function (slot) {
                slot.addEventListener('click', function () {
                    document.getElementById('new-starts-at').value = slot.dataset.starts;
                    document.getElementById('new-time-text').textContent = slot.dataset.text;
                    document.getElementById('move-button').disabled = false;
                });
            });
        });
    </script>
@endpush
