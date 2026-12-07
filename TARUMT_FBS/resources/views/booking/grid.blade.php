@extends('layouts.member')

@section('title', 'Badminton Hall times')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    $now = now('Asia/Kuala_Lumpur');
    $times = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];

    $cellsByDay = [
        ['2 free', '2 free', '5 free', '1 left', '1 left', '4 free', '3 free', '1 left', 'Full', '4 free', '2 free', '1 left'],
        ['2 free', '5 free', '4 free', '5 free', '2 free', '5 free', 'Full', '2 free', 'CoQ class', 'CoQ class', 'Full', 'Full'],
        ['5 free', '3 free', '2 free', '4 free', '2 free', '2 free', '3 free', 'Full', '2 free', '2 free', '1 left', 'Full'],
        ['2 free', '2 free', '4 free', '5 free', '5 free', '2 free', '2 free', '1 left', 'Full', 'Full', '1 left', '1 left'],
        ['4 free', '3 free', '4 free', 'Full', 'Full', 'Full', '2 free', '1 left', '4 free', 'Full', 'Full', 'Full'],
        array_fill(0, 12, 'Tarcian Run'),
        array_fill(0, 12, 'Opens 21:30'),
    ];

    $labelState = [
        'Past' => 'booked', 'Full' => 'booked',
        'Tarcian Run' => 'closed', 'CoQ class' => 'closed',
        'Opens 21:30' => 'unreleased',
    ];

    $days = [];
    $pickedDay = null;
    foreach ($cellsByDay as $i => $cells) {
        $date = $now->copy()->addDays($i);

        if ($i === 0) {
            foreach ($times as $t => $time) {
                if ((int) substr($time, 0, 2) <= $now->hour) {
                    $cells[$t] = 'Past';
                }
            }
        }

        $freeTimes = [];
        foreach ($cells as $t => $label) {
            if (! isset($labelState[$label])) {
                $freeTimes[] = $times[$t];
            }
        }

        $wholeDay = count(array_unique($cells)) === 1;
        $firstState = $labelState[$cells[0]] ?? 'free';
        if ($wholeDay && $firstState === 'closed') {
            $status = 'Closed';
        } elseif ($wholeDay && $firstState === 'unreleased') {
            $status = 'Not open yet';
        } elseif ($wholeDay && $cells[0] === 'Past') {
            $status = 'Past';
        } elseif ($freeTimes) {
            $status = count($freeTimes) . ' free';
        } else {
            $status = 'Full';
        }

        if ($pickedDay === null && $freeTimes) {
            $pickedDay = $i;
        }

        $days[] = [
            'name' => $i === 0 ? 'Today' : $date->format('D'),
            'date' => $date->format('j M'),
            'label' => $date->format('D j M'),
            'status' => $status,
            'cells' => $cells,
            'freeTimes' => $freeTimes,
        ];
    }
    $pickedTime = $days[$pickedDay]['freeTimes'][0];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Badminton Hall</h1>
        <p class="text-body-secondary mb-0">Sports Complex GF · 5 courts · RM15.00/h for you (Alumni). Pick a date, a time, then a court.</p>
    </header>

    <h2 class="h5 mb-3">1. Pick a date</h2>
    <div class="d-flex gap-2 overflow-x-auto pb-2 mb-4" role="group" aria-label="Date">
        @foreach ($days as $i => $day)
            <button type="button" class="btn chip m3-day" data-day-target="{{ $i }}" aria-pressed="{{ $i === $pickedDay ? 'true' : 'false' }}">
                <span class="d-block small">{{ $day['name'] }}</span>
                <span class="d-block fw-semibold">{{ $day['date'] }}</span>
                <span class="d-block small">{{ $day['status'] }}</span>
            </button>
        @endforeach
    </div>

    <h2 class="h5 mb-3">2. Pick a time</h2>
    <div class="mb-4" data-slot-grid="#week-summary">
        @foreach ($days as $i => $day)
            <section aria-label="Times on {{ $day['label'] }}" data-day-panel="{{ $i }}" @if ($i !== $pickedDay) hidden @endif>
                @if ($day['status'] === 'Closed')
                    @php
                        $nearest = $pickedDay;
                        foreach ($days as $j => $other) {
                            if ($other['freeTimes'] && abs($j - $i) < abs($nearest - $i)) {
                                $nearest = $j;
                            }
                        }
                    @endphp
                    <div class="alert alert-warning mb-0">
                        <p class="fw-medium text-warning mb-2">Closed: {{ $day['cells'][0] }}</p>
                        <button type="button" class="btn btn-sm btn-secondary" data-day-target="{{ $nearest }}" data-pick-time="{{ $days[$nearest]['freeTimes'][0] }}">
                            Nearest free: {{ $days[$nearest]['label'] }} {{ $days[$nearest]['freeTimes'][0] }}
                        </button>
                    </div>
                @elseif ($day['status'] === 'Not open yet')
                    <p class="m2-dashed rounded-3 text-body-secondary p-3 mb-0">
                        <i class="bi bi-lock" aria-hidden="true"></i> Opens at 21:30
                    </p>
                @else
                    <div class="m3-slots">
                        @foreach ($day['cells'] as $t => $label)
                            @php
                                $state = $labelState[$label] ?? 'free';
                                if ($i === $pickedDay && $times[$t] === $pickedTime) {
                                    $state = 'selected';
                                }
                            @endphp
                            <x-slot-cell :state="$state" :time="$times[$t]" :label="$label" data-text="{{ $day['label'] }}" data-time="{{ $times[$t] }}" />
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>

    <div id="week-summary" class="card">
        <div class="card-body d-flex flex-wrap align-items-center gap-3 gap-md-4 py-3">
            <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4 me-auto" role="status">
                <span class="font-heading fs-2 fw-bold lh-1" data-summary-time>{{ $pickedTime }}</span>
                <div>
                    <div><span data-summary-text>{{ $days[$pickedDay]['label'] }}</span> · pick a court next</div>
                    <small class="text-body-secondary">From RM17.90 incl. SST 6% and RM2.00 fee</small>
                </div>
            </div>
            <a href="{{ route('booking.book-unit', ['date' => $days[$pickedDay]['label'], 'time' => $pickedTime]) }}" class="btn btn-primary" data-summary-link="{{ route('booking.book-unit') }}">Choose court</a>
        </div>
    </div>
@endsection
