{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.01 7-day availability grid (3.01m at 375px) --}}
@extends('layouts.member')

@section('title', 'Badminton Hall')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Badminton Hall, Sports Complex GF, seen on Mon 23 Nov 18:40 by Daniel Wong (Alumni)
    // Simplify pass: the sport switcher lives on Facilities, so this page only shows the grid and the one next step.
    $times = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];
    $peakTimes = ['19:00', '20:00'];

    // Desktop week grid: one label per hour (09:00 to 20:00) for each day. colour = text colour of the day heading.
    $days = [
        ['day' => 'Mon', 'date' => 23, 'note' => 'Today', 'colour' => 'text-body fw-semibold',
         'cells' => ['Past', 'Past', 'Past', 'Past', 'Past', 'Past', 'Past', 'Past', 'Past', 'Past', '1 left', 'Full']],
        ['day' => 'Tue', 'date' => 24, 'note' => '', 'colour' => '',
         'cells' => ['2 free', '2 free', '5 free', '1 left', '1 left', '4 free', '3 free', '1 left', 'Full', '4 free', 'Selected', '1 left']],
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
        ['day' => 'Mon', 'date' => 30, 'note' => 'Opens 21:30', 'colour' => 'text-body-secondary',
         'cells' => array_fill(0, 12, 'Opens 21:30')],
    ];

    // Which slot-cell state each label gets. Any other label ("2 free") is a free slot.
    // "shared" is used for "1 left" and "Peak" because it shows the label in amber.
    $labelState = [
        'Past' => 'booked', 'Full' => 'booked', 'Not open' => 'booked', 'Booked' => 'booked',
        'Selected' => 'selected',
        '1 left' => 'shared', 'Peak' => 'shared',
        'Tarcian Run' => 'closed', 'CoQ class' => 'closed', 'Damage' => 'closed',
        'Opens 21:30' => 'unreleased',
    ];

    // Legend under the header: [slot state, text]
    $legend = [['free', 'Free'], ['selected', 'Your pick'], ['booked', 'Booked or past'], ['closed', 'Closed (reason shown)'], ['unreleased', 'Opens 21:30']];

    // Phone grid (3.01m): one day, one column per court
    $phoneDays = [['Mon', 23], ['Tue', 24], ['Wed', 25], ['Thu', 26], ['Fri', 27], ['Sat', 28], ['Sun', 29]];
    $courts = ['Court 1', 'Court 2', 'Court 3', 'Court 4', 'Court 5'];
    $phoneRows = [
        '17:00' => ['Booked', 'Free', 'Free', 'Damage', 'Free'],
        '18:00' => ['Free', 'Booked', 'Damage', 'Damage', 'Free'],
        '19:00' => ['Peak', 'Booked', 'Selected', 'Booked', 'Peak'],
        '20:00' => ['Peak', 'Booked', 'Peak', 'Peak', 'Booked'],
    ];
@endphp

@section('content')
    {{-- Page header: what this is, in one line --}}
    <header class="mb-4">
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
                <caption class="visually-hidden">Badminton Hall: free courts per hour, Mon 23 to Mon 30 Nov</caption>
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
                                @php $label = $day['cells'][$i]; @endphp
                                <td>
                                    {{-- data-state / data-label: what the cell goes back to when another slot is picked --}}
                                    <x-slot-cell :state="$labelState[$label] ?? 'free'" :time="$time" :label="$label"
                                                 data-state="{{ $label === 'Selected' ? 'free' : ($labelState[$label] ?? 'free') }}"
                                                 data-label="{{ $label === 'Selected' ? '2 free' : $label }}"
                                                 data-text="{{ $day['day'] }} {{ $day['date'] }} Nov" />
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Picked slot + the page's one main action (JS below updates the text) --}}
        <div id="week-summary" class="card">
            <div class="card-body d-flex flex-wrap align-items-center gap-3 gap-md-4 py-3">
                <span class="font-heading fs-2 fw-bold lh-1" data-summary-time>19:00</span>
                <div class="me-auto">
                    <div><span data-summary-text>Tue 24 Nov</span> · pick a court next</div>
                    <small class="text-body-secondary">From RM17.90 incl. SST 6% and RM2.00 fee</small>
                </div>
                <a href="{{ route('booking.book-unit') }}" class="btn btn-primary">Choose court</a>
            </div>
        </div>
    </section>

    {{-- Phone (3.01m): pick a day, then a court --}}
    <section class="d-md-none" aria-label="Availability by court">
        <div class="d-flex gap-2 overflow-x-auto pb-2 mb-3">
            @foreach ($phoneDays as $day)
                <a href="{{ route('booking.grid') }}" class="btn {{ $day[1] === 24 ? 'btn-primary' : 'btn-secondary' }} d-flex flex-column flex-shrink-0 lh-sm px-3 py-2"
                   @if ($day[1] === 24) aria-current="date" @endif>
                    <span class="small fw-normal">{{ $day[0] }}</span>
                    <span class="fs-4 fw-normal">{{ $day[1] }}</span>
                </a>
            @endforeach
        </div>

        <div class="table-responsive mb-3" data-slot-grid="#phone-summary">
            <table class="table table-borderless table-sm align-middle m3-grid mb-0">
                <caption class="visually-hidden">Badminton Hall courts on Tue 24 Nov</caption>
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
                            <th scope="row" class="font-monospace fw-normal text-body-secondary pe-2">{{ $time }}</th>
                            @foreach ($labels as $c => $label)
                                <td>
                                    <x-slot-cell :state="$labelState[$label] ?? 'free'" :time="$time" :label="$label"
                                                 data-state="{{ $label === 'Selected' ? 'shared' : ($labelState[$label] ?? 'free') }}"
                                                 data-label="{{ $label === 'Selected' ? 'Peak' : $label }}"
                                                 data-text="{{ $courts[$c] }}" />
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

@push('scripts')
    <script>
        // Pick one slot: the clicked free cell turns lime, the old pick goes back to how it was,
        // and the summary card shows the new day/court and time.
        document.querySelectorAll('[data-slot-grid]').forEach(function (grid) {
            var summary = document.querySelector(grid.dataset.slotGrid);

            grid.addEventListener('click', function (event) {
                var slot = event.target.closest('.slot');
                if (!slot || slot.disabled || slot.classList.contains('slot-selected')) {
                    return;
                }

                var old = grid.querySelector('.slot-selected');
                if (old) {
                    old.className = 'slot slot-' + old.dataset.state;
                    old.querySelector('.slot-label').textContent = old.dataset.label;
                    old.querySelector('.bi-check-lg').remove();
                    old.removeAttribute('aria-pressed');
                }

                slot.className = 'slot slot-selected';
                slot.querySelector('.slot-label').textContent = 'Selected';
                slot.querySelector('.slot-time').insertAdjacentHTML('beforeend', ' <i class="bi bi-check-lg" aria-hidden="true"></i>');
                slot.setAttribute('aria-pressed', 'true');

                summary.querySelector('[data-summary-time]').textContent = slot.querySelector('.slot-time').textContent.trim();
                summary.querySelector('[data-summary-text]').textContent = slot.dataset.text;
            });
        });
    </script>
@endpush
