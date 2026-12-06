{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.01 7-day availability grid (3.01m at 375px) --}}
@extends('layouts.member')

@section('title', 'Badminton Hall times')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Badminton Hall, Sports Complex GF, seen on Mon 23 Nov 21:31 by Daniel Wong (Alumni), right after
    // Mon 30 Nov opened. He picks Mon 30 Nov 19:00, the same booking as 3.02, 2.04 and 4.01-4.03.
    // Tue 1 Dec is not released yet: it opens tomorrow (Tue 24) at 21:30, so its cells are locked.
    // Simplify pass: the sport switcher lives on Facilities, so this page only shows the grid and the one next step.
    $times = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];
    $peakTimes = ['19:00', '20:00'];

    // Desktop week grid: one label per hour (09:00 to 20:00) for each day. colour = text colour of the day heading.
    $days = [
        ['day' => 'Mon', 'date' => 23, 'note' => 'Today', 'colour' => 'text-body fw-semibold',
         'cells' => array_fill(0, 12, 'Past')],
        ['day' => 'Tue', 'date' => 24, 'note' => '', 'colour' => '',
         'cells' => ['2 free', '2 free', '5 free', '1 left', '1 left', '4 free', '3 free', '1 left', 'Full', '4 free', '2 free', '1 left']],
        ['day' => 'Wed', 'date' => 25, 'note' => '', 'colour' => '',
         'cells' => ['2 free', '5 free', '4 free', '5 free', '2 free', '5 free', 'Full', '2 free', 'CoQ class', 'CoQ class', 'Full', 'Full']],
        ['day' => 'Thu', 'date' => 26, 'note' => '', 'colour' => '',
         'cells' => ['5 free', '3 free', '2 free', '4 free', '2 free', '2 free', '3 free', 'Full', '2 free', '2 free', '1 left', 'Full']],
        ['day' => 'Fri', 'date' => 27, 'note' => '', 'colour' => '',
         'cells' => ['2 free', '2 free', '4 free', '5 free', '5 free', '2 free', '2 free', '1 left', 'Full', 'Full', '1 left', '1 left']],
        ['day' => 'Sat', 'date' => 28, 'note' => '', 'colour' => '',
         'cells' => ['4 free', '3 free', '4 free', 'Not open', 'Not open', 'Not open', '2 free', '1 left', '4 free', 'Full', 'Not open', 'Not open']],
        ['day' => 'Sun', 'date' => 29, 'note' => 'Closed', 'colour' => 'text-warning',
         'cells' => array_fill(0, 12, 'Tarcian Run')],
        ['day' => 'Mon', 'date' => 30, 'note' => 'Just opened', 'colour' => 'text-body fw-semibold',
         'cells' => ['5 free', '5 free', '5 free', '4 free', '5 free', '5 free', '4 free', '3 free', '2 free', '2 free', '3 free', '1 left']],
        ['day' => 'Tue', 'date' => 1, 'month' => 'Dec', 'note' => 'Not open yet', 'colour' => '',
         'cells' => array_fill(0, 12, 'Opens 21:30')],
    ];
    $picked = ['date' => 30, 'time' => '19:00']; // this cell starts lime (Daniel's pick)

    // Which slot-cell state a label gets. Any other label ("2 free", "1 left", "Free") is a free slot you can pick.
    $labelState = [
        'Past' => 'booked', 'Full' => 'booked', 'Not open' => 'booked', 'Booked' => 'booked',
        'Tarcian Run' => 'closed', 'CoQ class' => 'closed', 'Damage' => 'closed',
        'Opens 21:30' => 'unreleased',
    ];

    // Legend under the header: [slot state, text]
    $legend = [['free', 'Free'], ['selected', 'Your pick'], ['booked', 'Booked or past'], ['closed', 'Closed (reason shown)'],
               ['unreleased', 'Not open yet (opens 21:30)']];

    // Phone grid (3.01m): one day (Mon 30), one column per court. Court 4 is blocked 17:00-19:00 (torn net), as on 3.02.
    $phoneDays = ['Mon 23', 'Tue 24', 'Wed 25', 'Thu 26', 'Fri 27', 'Sat 28', 'Sun 29', 'Mon 30', 'Tue 1'];
    $phoneDay = 'Mon 30';
    $courts = ['Court 1', 'Court 2', 'Court 3', 'Court 4', 'Court 5'];
    $phoneRows = [
        '17:00' => ['Booked', 'Free', 'Free', 'Damage', 'Free'],
        '18:00' => ['Booked', 'Booked', 'Free', 'Damage', 'Free'],
        '19:00' => ['Free', 'Booked', 'Free', 'Booked', 'Free'],
        '20:00' => ['Free', 'Booked', 'Free', 'Free', 'Booked'],
    ];
    $phonePicked = ['court' => 'Court 3', 'time' => '19:00']; // this cell starts lime
@endphp

@section('content')
    {{-- Page header: what this is, in one line --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Badminton Hall</h1>
        <p class="text-body-secondary mb-0">Sports Complex GF · 5 courts · RM15.00/h for you (Alumni). Pick a time, then a court.</p>
    </header>

    {{-- Closure notice: one line, full width --}}
    <div class="alert alert-warning d-flex gap-3 mb-4">
        <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
        <div class="text-body">
            <span class="fw-medium text-warning">Sun 29 Nov closed all day for the Tarcian Run.</span>
            Nearest free: Sat 28 Nov 15:00 (3 courts).
        </div>
    </div>

    {{-- Legend: what each cell colour means --}}
    <ul class="list-unstyled d-flex flex-wrap column-gap-4 row-gap-2 small text-body-secondary mb-3">
        @foreach ($legend as $item)
            <li class="d-flex align-items-center gap-2"><span class="slot slot-{{ $item[0] }} m3-swatch"></span> {{ $item[1] }}</li>
        @endforeach
    </ul>

    {{-- Desktop / tablet: 7-day grid (scrolls sideways inside its own box on narrow screens) --}}
    <section class="d-none d-md-block" aria-label="Availability for the next 7 days">
        <div class="table-responsive mb-4" data-slot-grid="#week-summary">
            <table class="table table-borderless table-sm align-middle m3-grid mb-0">
                <caption class="visually-hidden">Badminton Hall: free courts per hour, Mon 23 Nov to Tue 1 Dec</caption>
                <thead>
                    <tr>
                        <th scope="col"><span class="visually-hidden">Time</span></th>
                        @foreach ($days as $day)
                            <th scope="col" class="fw-normal pb-2 {{ $day['colour'] ?: 'text-body-secondary' }}">
                                <span class="d-block small">{{ $day['day'] }}</span>
                                <span class="d-block fs-4 font-heading fw-bold lh-sm">{{ $day['date'] }}</span>
                                <span class="d-block small">{{ $day['note'] }}&nbsp;</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($times as $i => $time)
                        @php $isPeak = in_array($time, $peakTimes); @endphp
                        <tr>
                            <th scope="row" class="fw-normal text-body-secondary pe-3">
                                <span class="font-monospace">{{ $time }}</span>
                                @if ($isPeak) <span class="d-block small">Peak</span> @endif
                            </th>
                            @foreach ($days as $day)
                                @php
                                    $label = $day['cells'][$i];
                                    $state = $labelState[$label] ?? 'free';
                                    if ($day['date'] === $picked['date'] && $time === $picked['time']) {
                                        $state = 'selected';
                                    }
                                @endphp
                                <td>
                                    {{-- data-text: the day the summary card shows when this cell is picked (slot picker in app.js) --}}
                                    <x-slot-cell :state="$state" :time="$time" :label="$label" data-text="{{ $day['day'] }} {{ $day['date'] }} {{ $day['month'] ?? 'Nov' }}" />
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Picked slot + the page's one main action (the slot picker in app.js updates the text) --}}
        <div id="week-summary" class="card">
            <div class="card-body d-flex flex-wrap align-items-center gap-3 gap-md-4 py-3">
                <span class="font-heading fs-2 fw-bold lh-1" data-summary-time>19:00</span>
                <div class="me-auto">
                    <div><span data-summary-text>Mon 30 Nov</span> · pick a court next</div>
                    <small class="text-body-secondary">From RM17.90 incl. SST 6% and RM2.00 fee</small>
                </div>
                <a href="{{ route('booking.book-unit') }}" class="btn btn-primary">Choose court</a>
            </div>
        </div>
    </section>

    {{-- Phone (3.01m): pick a day, then a court --}}
    <section class="d-md-none" aria-label="Availability by court">
        {{-- Day chips are links; the current day is lime (same pattern as 3.02) --}}
        <nav class="d-flex gap-2 overflow-x-auto pb-2 mb-3" aria-label="Day">
            @foreach ($phoneDays as $day)
                <a href="{{ route('booking.grid') }}" class="btn btn-sm chip flex-shrink-0 {{ $day === $phoneDay ? 'active' : '' }}"
                   @if ($day === $phoneDay) aria-current="date" @endif>{{ $day }}</a>
            @endforeach
        </nav>

        <div class="table-responsive mb-3" data-slot-grid="#phone-summary">
            <table class="table table-borderless table-sm align-middle m3-grid mb-0">
                <caption class="visually-hidden">Badminton Hall courts on Mon 30 Nov</caption>
                <thead>
                    <tr>
                        <th scope="col"><span class="visually-hidden">Time</span></th>
                        @foreach ($courts as $court)
                            <th scope="col" class="small text-body-secondary fw-normal">{{ $court }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($phoneRows as $time => $labels)
                        <tr>
                            <th scope="row" class="fw-normal text-body-secondary pe-2">
                                <span class="font-monospace">{{ $time }}</span>
                                @if (in_array($time, $peakTimes)) <span class="d-block small">Peak</span> @endif
                            </th>
                            @foreach ($labels as $c => $label)
                                @php
                                    $state = $labelState[$label] ?? 'free';
                                    if ($courts[$c] === $phonePicked['court'] && $time === $phonePicked['time']) {
                                        $state = 'selected';
                                    }
                                @endphp
                                <td>
                                    <x-slot-cell :state="$state" :time="$time" :label="$label" data-text="{{ $courts[$c] }}" />
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div id="phone-summary" class="card">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="me-auto">
                    <div class="fw-medium"><span data-summary-text>Court 3</span> · <span data-summary-time>19:00</span></div>
                    <span class="font-monospace small text-body-secondary">RM17.90 total</span>
                </div>
                <a href="{{ route('booking.book-unit') }}" class="btn btn-primary">Continue</a>
            </div>
        </div>
    </section>
@endsection
