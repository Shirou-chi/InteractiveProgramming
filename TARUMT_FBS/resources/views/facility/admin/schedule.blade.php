{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.06 Schedule and peak bands --}}
@extends('layouts.admin')

@section('title', 'Schedule & peak')

@php
    // Dummy data: Badminton Hall opening hours, 09:00-21:00.
    // Each band = [type, hours, label]. type: open (non-peak) | peak | closed.
    // The hours of one day add up to 12, so each band is a Bootstrap col-N (1 column = 1 hour).
    $weekday = [['open', 10, 'Non-peak 09:00-19:00'], ['peak', 2, 'Peak 19-21']];
    $days = [
        'Mon' => $weekday,
        'Tue' => $weekday,
        'Wed' => $weekday,
        'Thu' => $weekday,
        'Fri' => $weekday,
        'Sat' => [['open', 3, 'Non-peak 09-12'], ['closed', 3, 'Closed'], ['peak', 4, 'Peak 15:00-19:00'], ['closed', 2, 'Closed']],
        'Sun' => [['closed', 6, 'Closed 09:00-15:00'], ['open', 2, '15-17'], ['peak', 2, 'Peak 17-19'], ['closed', 2, 'Closed']],
        // Holidays have no fixed bands: each one follows its own rule in "Public holidays" (Closed, Weekend rates or Normal hours)
        'Public hol.' => [['closed', 12, 'Set per holiday: Closed, Weekend rates or Normal hours']],
    ];

    // Peak is amber (lime is kept for the main button and picked items)
    $bandClasses = [
        'open'   => 'bg-body-secondary border',
        'peak'   => 'bg-warning-subtle text-warning fw-medium',
        'closed' => 'm2-dashed text-body-secondary',
    ];

    $facilities = ['Badminton Hall', 'Pickleball', 'Futsal Court', 'Gymnasium', 'Swimming Pool'];

    // Peak and non-peak bands, the same data as the week preview, one row per band
    $bands = [
        ['days' => 'Mon-Fri', 'start' => '09:00', 'end' => '19:00', 'peak' => false],
        ['days' => 'Mon-Fri', 'start' => '19:00', 'end' => '21:00', 'peak' => true],
        ['days' => 'Sat', 'start' => '09:00', 'end' => '12:00', 'peak' => false],
        ['days' => 'Sat', 'start' => '15:00', 'end' => '19:00', 'peak' => true],
        ['days' => 'Sun', 'start' => '15:00', 'end' => '17:00', 'peak' => false],
        ['days' => 'Sun', 'start' => '17:00', 'end' => '19:00', 'peak' => true],
    ];

    // Public holidays coming up. rule = what the facility does that day.
    $holidays = [
        ['date' => 'Fri 25 Dec', 'name' => 'Christmas Day', 'rule' => 'Closed', 'tone' => 'neutral'],
        ['date' => 'Fri 1 Jan', 'name' => "New Year's Day", 'rule' => 'Weekend rates', 'tone' => 'warning'],
    ];
    $holidayRules = ['Closed', 'Weekend rates', 'Normal hours'];

    // Gymnasium (Sports Complex 1F): a separate, Shared facility, so members book one spot in a fixed session.
    // Shown in its own full-width section below, only because Shared facilities have sessions.
    $sessions = [
        ['start' => '07:00', 'end' => '09:00', 'spots' => 20],
        ['start' => '15:00', 'end' => '17:00', 'spots' => 20],
        ['start' => '17:00', 'end' => '19:00', 'spots' => 20],
        ['start' => '19:00', 'end' => '21:00', 'spots' => 20],
    ];
@endphp

@section('content')
    {{-- Page header: full width, one main action --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Schedule: Badminton Hall</h1>
            <p class="text-body-secondary mb-0">Opening hours and peak bands. Peak hours use the peak price. Changes apply from the next 21:30 release.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-secondary">Copy to another facility</button>
            <button type="submit" form="schedule-form" class="btn btn-primary">Save schedule</button>
        </div>
    </header>

    {{-- Facility picker --}}
    <div class="d-flex flex-wrap gap-2 mb-4 mb-md-5" role="group" aria-label="Facility">
        @foreach ($facilities as $facility)
            <a href="{{ route('facility.admin.schedule') }}" class="btn btn-sm chip {{ $loop->first ? 'active' : '' }}"
               @if ($loop->first) aria-current="page" @endif>{{ $facility }}</a>
        @endforeach
    </div>

    {{-- The fields "Save schedule" sends live in several cards, so they point at this empty form with form="schedule-form" --}}
    <form id="schedule-form" method="get" action="{{ route('facility.admin.schedule') }}"></form>

    {{-- Left: peak bands. Right: booking window, then public holidays.
         card-stack: the last card in the shorter column grows, so both columns end on one line. --}}
    <div class="row g-4 g-xl-5">
        <div class="col-xl-7 card-stack">
            {{-- Peak bands: one row per band, then the "Add band" form --}}
            <section class="card" aria-labelledby="bands-title">
                <div class="card-body">
                    <h2 id="bands-title" class="h3 mb-2">Peak bands</h2>
                    {{-- A table keeps the days, times and band columns lined up --}}
                    <div class="table-responsive position-relative">
                        <table class="table align-middle text-nowrap mb-0">
                            <thead>
                                <tr class="overline">
                                    <th scope="col">Days</th>
                                    <th scope="col">Start</th>
                                    <th scope="col">End</th>
                                    <th scope="col" class="text-end">Band</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bands as $band)
                                    <tr>
                                        <th scope="row" class="fw-medium">{{ $band['days'] }}</th>
                                        <td class="font-monospace">{{ $band['start'] }}</td>
                                        <td class="font-monospace">{{ $band['end'] }}</td>
                                        <td class="text-end">
                                            @if ($band['peak'])
                                                <x-status-badge type="warning" label="Peak" />
                                            @else
                                                <x-status-badge type="neutral" label="Non-peak" />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer px-4 py-3">
                    <h3 class="h4 mb-3">Add a band</h3>
                    <form method="get" action="{{ route('facility.admin.schedule') }}" class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <x-dropdown label="Days" name="band_days" id="band-days" :options="['Mon-Fri', 'Sat', 'Sun', 'Every day', 'Public holidays']" />
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Band" name="band_type" id="band-type" :options="['Peak', 'Non-peak', 'Closed']" />
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="band-start" class="form-label">Start</label>
                            <input type="time" id="band-start" name="band_start" class="form-control" value="12:00">
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="band-end" class="form-label">End</label>
                            <input type="time" id="band-end" name="band_end" class="form-control" value="15:00">
                        </div>
                        <div class="col-md-4 d-grid">
                            <button type="submit" class="btn btn-secondary">Add band</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-xl-5 card-stack">
            {{-- Booking window --}}
            <section class="card" aria-labelledby="window-title">
                <div class="card-body">
                    <h2 id="window-title" class="h3 mb-3">Booking window</h2>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="days-ahead" class="form-label">Days ahead</label>
                            <input id="days-ahead" name="days" form="schedule-form" class="form-control" value="7" inputmode="numeric" aria-describedby="days-ahead-help">
                            <div id="days-ahead-help" class="form-text">GateTic today: 2</div>
                        </div>
                        <div class="col-md-4">
                            <label for="release" class="form-label">Release time</label>
                            <input id="release" name="release" form="schedule-form" class="form-control" value="21:30">
                        </div>
                        <div class="col-md-4">
                            <label for="grace" class="form-label">Check-in grace</label>
                            <input id="grace" name="grace" form="schedule-form" class="form-control" value="15 min">
                        </div>
                    </div>
                </div>
            </section>

            {{-- Public holidays: name + date | rule, then the "Add holiday" form --}}
            <section class="card" aria-labelledby="holidays-title">
                <div class="card-body">
                    <h2 id="holidays-title" class="h3 mb-1">Public holidays</h2>
                    <p class="small text-body-secondary mb-2">A holiday replaces that day's normal bands.</p>
                    @foreach ($holidays as $holiday)
                        <div class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span>
                                <span class="d-block fw-medium">{{ $holiday['name'] }}</span>
                                <span class="small font-monospace text-body-secondary">{{ $holiday['date'] }}</span>
                            </span>
                            <x-status-badge :type="$holiday['tone']" :label="$holiday['rule']" />
                        </div>
                    @endforeach
                </div>
                <div class="card-footer px-4 py-3">
                    <h3 class="h4 mb-3">Add a holiday</h3>
                    <form method="get" action="{{ route('facility.admin.schedule') }}" class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label for="holiday-name" class="form-label">Name</label>
                            <input id="holiday-name" name="holiday_name" class="form-control" placeholder="e.g. Thaipusam" required>
                        </div>
                        <div class="col-md-6">
                            <label for="holiday-date" class="form-label">Date</label>
                            <input type="date" id="holiday-date" name="holiday_date" class="form-control" value="2027-02-01">
                        </div>
                        <div class="col-md-6">
                            <x-dropdown label="Rule" name="holiday_rule" id="holiday-rule" :options="$holidayRules" />
                        </div>
                        <div class="col-md-6 d-grid">
                            <button type="submit" class="btn btn-secondary">Add holiday</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>

    {{-- Gymnasium sessions: a different facility from the Badminton Hall above (Shared, so it has sessions),
         so it gets its own full-width card under the two columns: sessions on the left, "Add a session" on the right.
         Each Edit button opens that session's fields under its row (Bootstrap collapse). --}}
    <section class="card mt-4 mt-xl-5" aria-labelledby="sessions-title">
        <div class="card-body">
            <h2 id="sessions-title" class="h3 mb-1">Gymnasium sessions (Sports Complex 1F)</h2>
            <p class="small text-body-secondary mb-2">Separate facility. The Gymnasium is Shared: members book one spot in a fixed session.</p>
            <div class="row g-4 g-xl-5">
                <div class="col-lg-7">
                    @foreach ($sessions as $session)
                        @php $n = $loop->iteration; @endphp
                        <div class="py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div class="money-row money-row-3">
                                <span>
                                    <span class="d-block fw-medium">Session {{ $n }}</span>
                                    <span class="small font-monospace text-body-secondary text-nowrap">{{ $session['start'] }}-{{ $session['end'] }}</span>
                                </span>
                                <span class="money-row-amount">{{ $session['spots'] }} spots</span>
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#session-{{ $n }}"
                                        aria-expanded="false" aria-controls="session-{{ $n }}">Edit<span class="visually-hidden"> session {{ $n }}</span></button>
                            </div>
                            <div class="collapse" id="session-{{ $n }}">
                                <div class="row g-2 pt-3">
                                    <div class="col-6 col-md-4">
                                        <label for="session-{{ $n }}-start" class="form-label small">Start</label>
                                        <input type="time" id="session-{{ $n }}-start" name="sessions[{{ $n }}][start]" form="schedule-form" class="form-control" value="{{ $session['start'] }}">
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label for="session-{{ $n }}-end" class="form-label small">End</label>
                                        <input type="time" id="session-{{ $n }}-end" name="sessions[{{ $n }}][end]" form="schedule-form" class="form-control" value="{{ $session['end'] }}">
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label for="session-{{ $n }}-spots" class="form-label small">Spots</label>
                                        <input type="number" id="session-{{ $n }}-spots" name="sessions[{{ $n }}][spots]" form="schedule-form" class="form-control" value="{{ $session['spots'] }}" min="1">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="col-lg-5">
                    <h3 class="h4 mb-3 pt-lg-3">Add a session</h3>
                    <form method="get" action="{{ route('facility.admin.schedule') }}" class="row g-2 align-items-end">
                        <div class="col-6">
                            <label for="new-session-start" class="form-label small">Start</label>
                            <input type="time" id="new-session-start" name="new_start" class="form-control" value="09:00">
                        </div>
                        <div class="col-6">
                            <label for="new-session-end" class="form-label small">End</label>
                            <input type="time" id="new-session-end" name="new_end" class="form-control" value="11:00">
                        </div>
                        <div class="col-6">
                            <label for="new-session-spots" class="form-label small">Spots</label>
                            <input type="number" id="new-session-spots" name="new_spots" class="form-control" value="20" min="1">
                        </div>
                        <div class="col-6 d-grid">
                            <button type="submit" class="btn btn-secondary">Add session</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- Week preview: the bands above drawn as a week. Hidden until asked for, so the page stays short.
         The grid scrolls sideways inside its own box on small screens, never the page. --}}
    <section class="card mt-4 mt-xl-5" aria-labelledby="week-title">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 id="week-title" class="h3 mb-0">Week preview</h2>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#week-preview"
                        aria-expanded="false" aria-controls="week-preview">Show week</button>
            </div>
            <div class="collapse" id="week-preview">
                <div class="table-responsive pt-3">
                    <div class="m2-wide">
                        <div class="d-flex align-items-center gap-3 mb-2" aria-hidden="true">
                            <span class="col-2"></span>
                            <div class="row gx-1 flex-grow-1">
                                @for ($hour = 9; $hour < 21; $hour++)
                                    <span class="col-1 small text-body-secondary font-monospace text-nowrap">{{ sprintf('%02d:00', $hour) }}</span>
                                @endfor
                            </div>
                        </div>

                        @foreach ($days as $day => $dayBands)
                            <div class="d-flex align-items-center gap-3 py-1 {{ $loop->last ? '' : 'border-bottom' }}">
                                <span class="col-2 fw-medium">{{ $day }}</span>
                                <div class="row gx-1 flex-grow-1">
                                    @foreach ($dayBands as $band)
                                        <div class="col-{{ $band[1] }}">
                                            <div class="rounded-1 small px-2 py-2 text-truncate {{ $bandClasses[$band[0]] }}">{{ $band[2] }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
