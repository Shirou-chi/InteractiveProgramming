@extends('layouts.member')

@section('title', 'Change booking')

@php
    $code = 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);
    $court = $booking->unit->facility->name . ' ' . $booking->unit->name;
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

    @if ($tooLate)
        <div class="alert alert-warning" role="status">Changes close 2 hours before the start time, so this booking can't be moved or cancelled any more.</div>
    @elseif ($errors->any())
        <div class="alert alert-danger" role="alert">
            {{ $errors->first() }}
            @if (session('day_booking'))
                <a href="{{ session('day_booking') }}">Open that booking</a>
            @endif
        </div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <form action="{{ route('booking.reschedule', ['booking' => $booking->id]) }}" method="post" class="card h-100" aria-labelledby="reschedule-title">
                @csrf
                <input type="hidden" name="starts_at" id="new-starts-at" value="">
                <fieldset class="card-body {{ $tooLate ? 'opacity-50' : '' }}" @disabled($tooLate)>
                    <h2 id="reschedule-title" class="h3 mb-1">Reschedule</h2>
                    <p class="text-body-secondary mb-3">Pick a new day and time on {{ $booking->unit->name }} ({{ $length }} h).</p>
                    <div class="d-flex flex-md-wrap gap-2 overflow-x-auto pb-2 mb-3" role="group" aria-label="New day">
                        @foreach ($days as $i => $day)
                            <button type="button" class="btn chip m3-day" data-day-target="{{ $i }}" aria-pressed="{{ $i === $pickedDay ? 'true' : 'false' }}" @disabled($day['locked'])>
                                <span class="d-block small">{{ $day['name'] }}</span>
                                <span class="d-block fw-semibold">{{ $day['short'] }}</span>
                                @if ($day['locked'])
                                    <span class="d-block small">{{ $day['status'] }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                    <div data-slot-grid>
                        @foreach ($days as $i => $day)
                            <div class="m3-slots mb-4" data-day-panel="{{ $i }}" @if ($i !== $pickedDay) hidden @endif>
                                @foreach ($day['cells'] as $cell)
                                    @php
                                        $isTaken = in_array($cell['state'], ['booked', 'closed']) && $cell['label'] !== 'Past';
                                        $otherTimes = $isTaken ? route('booking.alternatives', ['unit' => $booking->unit_id, 'starts_at' => $cell['startsAt'], 'hours' => $length, 'booking' => $booking->id]) : null;
                                    @endphp
                                    <x-slot-cell :state="$cell['state']" :time="$cell['time']" :label="$cell['state'] === 'free' ? 'Open' : $cell['label']" :href="$otherTimes"
                                                 data-starts="{{ $cell['startsAt'] }}" data-text="{{ $day['label'] }} · {{ $cell['time'] }}" />
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    <div class="money-row py-2 border-top">
                        <span class="text-body-secondary">Now</span>
                        <span class="money-row-amount">{{ $booking->starts_at->format('D j M · H:i') }}</span>
                    </div>
                    <div class="money-row py-2">
                        <span class="text-body-secondary">New time</span>
                        <span class="money-row-amount" id="new-time-text">Pick a time</span>
                    </div>
                </fieldset>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary" id="move-button" data-busy-label="Moving…" disabled>Move booking</button>
                    <a href="{{ route('booking.my-bookings') }}" class="btn btn-secondary">Keep current</a>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="cancel-title">
                <div class="card-body">
                    <h2 id="cancel-title" class="h3 mb-1">Cancel instead</h2>
                    <p class="text-body-secondary mb-4">Cancelling frees the court for others. If you paid, we refund you automatically.</p>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancel-modal" @disabled($tooLate)>Cancel booking…</button>
                </div>
            </section>
        </div>
    </div>

    <div class="modal fade" id="cancel-modal" tabindex="-1" aria-labelledby="cancel-modal-title" aria-describedby="cancel-modal-text" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('booking.cancel', ['booking' => $booking->id]) }}" method="post">
                @csrf
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="cancel-modal-title">Cancel {{ $court }}, {{ $booking->starts_at->format('D j M H:i') }}?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <p class="modal-body p-4 mb-0" id="cancel-modal-text">The court goes back to other members. If you paid, we refund you automatically.</p>
                <div class="modal-footer px-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep booking</button>
                    <button type="submit" class="btn btn-danger" data-busy-label="Cancelling…">Cancel booking</button>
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
