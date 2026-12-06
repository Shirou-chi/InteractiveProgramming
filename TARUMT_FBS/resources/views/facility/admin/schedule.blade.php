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
        'Public hol.' => [['closed', 12, 'Closed · uses Sunday rules if opened']],
    ];

    // Peak is amber (lime is kept for the main button and picked items)
    $bandClasses = [
        'open'   => 'bg-body-secondary border',
        'peak'   => 'bg-warning-subtle text-warning fw-medium',
        'closed' => 'm2-dashed text-body-secondary',
    ];

    $facilities = ['Badminton Hall', 'Pickleball', 'Futsal Court', 'Gymnasium', 'Swimming Pool'];

    $sessions = [
        ['id' => 'S1', 'time' => '15:00-17:00', 'spots' => 20],
        ['id' => 'S2', 'time' => '17:00-19:00', 'spots' => 20],
        ['id' => 'S3', 'time' => '19:00-21:00', 'spots' => 20],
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

    {{-- Week grid: scrolls sideways inside its own box on small screens, never the page --}}
    <section class="card mb-4 mb-xl-5" aria-labelledby="week-title">
        <div class="card-body">
            <h2 id="week-title" class="h3 mb-3">Week</h2>
            <form id="schedule-form" method="get" action="{{ route('facility.admin.schedule') }}" class="table-responsive">
                <div class="m2-wide">
                    <div class="d-flex align-items-center gap-3 mb-2" aria-hidden="true">
                        <span class="col-2"></span>
                        <div class="row gx-1 flex-grow-1">
                            @for ($hour = 9; $hour < 21; $hour++)
                                <span class="col-1 small text-body-secondary font-monospace text-nowrap">{{ sprintf('%02d:00', $hour) }}</span>
                            @endfor
                        </div>
                    </div>

                    @foreach ($days as $day => $bands)
                        <div class="d-flex align-items-center gap-3 py-1 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span class="col-2 fw-medium">{{ $day }}</span>
                            <div class="row gx-1 flex-grow-1">
                                @foreach ($bands as $band)
                                    <div class="col-{{ $band[1] }}">
                                        <div class="rounded-1 small px-2 py-2 text-truncate {{ $bandClasses[$band[0]] }}">{{ $band[2] }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </form>
        </div>
    </section>

    <div class="row g-4 g-xl-5">
        {{-- Left: booking window. Right: gym sessions. Both cards are h-100, so they end on one line. --}}
        <div class="col-xl-7">
            <section class="card h-100" aria-labelledby="window-title">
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
        </div>

        <div class="col-xl-5">
            <section class="card h-100" aria-labelledby="sessions-title">
                <div class="card-body">
                    <h2 id="sessions-title" class="h3 mb-2">Shared sessions: Gym</h2>
                    @foreach ($sessions as $session)
                        <div class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <span>Session {{ substr($session['id'], 1) }} <span class="font-monospace text-body-secondary ms-2">{{ $session['time'] }}</span></span>
                            <span class="money-row-amount">{{ $session['spots'] }} spots</span>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
