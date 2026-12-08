@extends('layouts.member')

@section('title', 'Pick a court')

@php
    $pickedDate = $startsAt->format('D j M');
    $timeText = $startsAt->format('H:i') . '-' . $endsAt->format('H:i');
    $free = $rate !== null && (float) $rate === 0.0;
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Pick a court</h1>
        <p class="text-body-secondary mb-0">{{ $facility->name }} · Tap an open court, pick the length, then {{ $free ? 'confirm' : 'continue to payment' }}.</p>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            {{ $errors->first() }}
            @if (session('day_booking'))
                <a href="{{ session('day_booking') }}">Open that booking</a>
            @endif
            @foreach (session('unpaid_holds', []) as $hold)
                <div>{{ $hold['label'] }} (<a href="{{ $hold['pay'] }}">Pay now</a> / <a href="{{ $hold['cancel'] }}">Cancel</a>)</div>
            @endforeach
        </div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-8 col-xl-7">
            <section class="card" aria-labelledby="courts-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                        <h2 id="courts-title" class="h3 mb-0">Courts on {{ $pickedDate }} · {{ $startsAt->format('H:i') }}</h2>
                        <a href="{{ route('booking.grid', ['facility' => $facility->id, 'date' => $startsAt->toDateString()]) }}">Change date</a>
                    </div>

                    <div data-slot-grid="#court-pick">
                        <div class="m3-slots" role="group" aria-label="Courts at {{ $startsAt->format('H:i') }}">
                            @foreach ($courts as $court)
                                @php
                                    $isPicked = $picked && $court['unit']->id === $picked['unit']->id;
                                    $isTaken = in_array($court['state'], ['booked', 'closed']) && $court['label'] !== 'Past';
                                    $otherTimes = $isTaken ? route('booking.alternatives', ['unit' => $court['unit']->id, 'starts_at' => $startsAt->format('Y-m-d H:i'), 'hours' => 1]) : null;
                                @endphp
                                <x-slot-cell :state="$isPicked ? 'selected' : $court['state']" :time="$court['unit']->name" :label="$court['label']" :href="$otherTimes" data-text="{{ $pickedDate }} · {{ $timeText }}" data-unit-id="{{ $court['unit']->id }}" />
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-4 col-xl-5">
            <form action="{{ route('booking.store') }}" method="post" id="court-pick" class="card h-100" aria-labelledby="pick-title">
                @csrf
                <input type="hidden" name="unit_id" id="unit-id" value="{{ $picked['unit']->id ?? '' }}">
                <input type="hidden" name="starts_at" value="{{ $startsAt->format('Y-m-d H:i') }}">
                <div class="card-body d-flex flex-column">
                    <div role="status">
                        <h2 id="pick-title" class="h3 mb-1" data-summary-time>{{ $picked ? $picked['unit']->name : 'No open court' }}</h2>
                        <p class="text-body-secondary mb-4" data-summary-text>{{ $pickedDate }} · {{ $timeText }}</p>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label">Length</legend>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="hours" id="length-1" value="1" checked>
                                <label class="btn btn-secondary m3-pick w-100" for="length-1">1 hour</label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="hours" id="length-2" value="2" @disabled(! $canBookTwo)>
                                <label class="btn btn-secondary m3-pick w-100" for="length-2">2 hours</label>
                            </div>
                        </div>
                        @unless ($canBookTwo)
                            <p class="small text-body-secondary mt-2 mb-0">{{ $facility->name }} closes at {{ substr($facility->closes_at, 0, 5) }}, so only 1 hour is left.</p>
                        @endunless
                    </fieldset>

                    <dl class="mb-0 mt-auto">
                        <div class="money-row py-2">
                            <dt class="fw-normal text-body-secondary">Court · per hour</dt>
                            <dd class="money-row-amount mb-0">{{ $free ? 'Free' : ($rate !== null ? 'RM' . number_format($rate, 2) : 'Price unavailable') }}</dd>
                        </div>
                        @unless ($free)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">SST 6% and platform fee</dt>
                                <dd class="money-row-amount mb-0">At checkout</dd>
                            </div>
                        @endunless
                    </dl>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100 mb-2" data-busy-label="Booking…" @disabled(! $picked)>{{ $free ? 'Confirm booking' : 'Continue to payment' }}</button>
                    <p class="small text-body-secondary text-center mb-0">{{ $free ? 'Your booking is confirmed straight away.' : 'Your booking stays pending until it is paid.' }}</p>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-unit-id]').forEach(function (slot) {
                slot.addEventListener('click', function () {
                    document.getElementById('unit-id').value = slot.dataset.unitId;
                });
            });
        });
    </script>
@endpush
