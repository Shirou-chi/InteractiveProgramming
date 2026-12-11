{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@extends('layouts.member')

@section('title', $facility->name . ' times')

@php
    $free = $rate !== null && (float) $rate === 0.0;
    $rateText = $free ? 'Free' : 'RM' . number_format((float) $rate, 2) . '/h';
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">{{ $facility->name }}</h1>
        <p class="text-body-secondary mb-0">{{ $facility->building }} · {{ $units->count() }} {{ Str::plural('court', $units->count()) }}@if ($rate !== null) · {{ $rateText }} for you ({{ ucfirst($role) }})@endif. Pick a date, a time, then a court.</p>
    </header>

    <h2 class="h5 mb-3">1. Pick a date</h2>
    <div class="d-flex flex-md-wrap gap-2 overflow-x-auto pb-2 mb-4" role="group" aria-label="Date">
        @foreach ($days as $i => $day)
            <button type="button" class="btn chip m3-day" data-day-target="{{ $i }}" aria-pressed="{{ $i === $pickedDay ? 'true' : 'false' }}" @disabled($day['locked'])>
                <span class="d-block small">{{ $day['name'] }}</span>
                <span class="d-block fw-semibold">{{ $day['short'] }}</span>
                <span class="d-block small" data-day-status>{{ $day['status'] }}</span>
            </button>
        @endforeach
    </div>

    <h2 class="h5 mb-3">2. Pick a time</h2>
    <div class="mb-4" data-slot-grid="#week-summary" data-live-slots="{{ route('booking.slots', ['facility' => $facility->id], false) }}">
        @foreach ($days as $i => $day)
            <section aria-label="Times on {{ $day['label'] }}" data-day-panel="{{ $i }}" data-date="{{ $day['date'] }}" @if ($i !== $pickedDay) hidden @endif>
                <div class="m3-slots">
                    @foreach ($day['cells'] as $cell)
                        @php
                            $state = $cell['state'];
                            if ($i === $pickedDay && $cell['time'] === $pickedTime) {
                                $state = 'selected';
                            }
                            $isTaken = in_array($state, ['booked', 'closed']) && $cell['label'] !== 'Past' && $units->isNotEmpty();
                            $otherTimes = $isTaken ? route('booking.alternatives', ['unit' => $units->first()->id, 'starts_at' => $cell['startsAt'], 'hours' => 1]) : null;
                        @endphp
                        <x-slot-cell :state="$state" :time="$cell['time']" :label="$cell['label']" :href="$otherTimes" data-text="{{ $day['date'] }}" data-label="{{ $day['label'] }}" data-time="{{ $cell['time'] }}" data-state="{{ $cell['state'] }}" />
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div id="week-summary" class="card">
        <div class="card-body d-flex flex-wrap align-items-center gap-3 gap-md-4 py-3">
            <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4 me-auto" role="status">
                <span class="font-heading fs-2 fw-bold lh-1" data-summary-time>{{ $pickedTime ?? '--:--' }}</span>
                <div>
                    <div><span data-summary-text>{{ $pickedTime ? $days[$pickedDay]['label'] : 'Pick a time' }}</span> · pick a court next</div>
                    @if (! $free)
                        <small class="text-body-secondary">SST 6% and RM2.00 fee are added at checkout</small>
                    @endif
                </div>
            </div>
            @if ($pickedTime)
                <a href="{{ route('booking.book-unit', ['facility' => $facility->id, 'date' => $days[$pickedDay]['date'], 'time' => $pickedTime]) }}" class="btn btn-primary" data-summary-link="{{ route('booking.book-unit', ['facility' => $facility->id]) }}">Choose court</a>
            @else
                <a class="btn btn-primary disabled" aria-disabled="true" tabindex="-1" data-summary-link="{{ route('booking.book-unit', ['facility' => $facility->id]) }}">Choose court</a>
            @endif
        </div>
    </div>
@endsection
