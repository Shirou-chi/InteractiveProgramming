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

    $bandClasses = [
        'open'   => 'bg-body-secondary border',
        'peak'   => 'bg-primary text-dark fw-medium',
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
    <x-page-header number="01" overline="Schedule · Badminton Hall" title="Hours and peak bands.">
        <div class="w-100"><p class="fs-5 text-body-secondary col-xl-8 mb-0">Drag edges to change hours. Peak (lime) sets the peak price. Changes apply from the next 21:30 release.</p></div>
        <button type="submit" form="schedule-form" class="btn btn-primary btn-sm">Save schedule</button>
        <button type="button" class="btn btn-secondary btn-sm">Copy to another facility</button>
    </x-page-header>

    {{-- Facility picker --}}
    <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Facility">
        @foreach ($facilities as $facility)
            <a href="{{ route('facility.admin.schedule') }}" class="btn btn-sm rounded-pill {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}"
               @if ($loop->first) aria-current="page" @endif>{{ $facility }}</a>
        @endforeach
    </div>

    {{-- Week grid: scrolls sideways on phones, never the page --}}
    <form id="schedule-form" method="get" action="{{ route('facility.admin.schedule') }}" class="table-responsive mb-5">
        <div class="m2-wide">
            <div class="d-flex align-items-center gap-3 mb-2" aria-hidden="true">
                <span class="col-2"></span>
                <div class="row gx-1 flex-grow-1">
                    @for ($hour = 9; $hour < 21; $hour++)
                        <span class="col-1 overline text-nowrap">{{ sprintf('%02d:00', $hour) }}</span>
                    @endfor
                </div>
            </div>

            @foreach ($days as $day => $bands)
                <div class="d-flex align-items-center gap-3 py-1 border-bottom">
                    <span class="col-2 font-monospace text-uppercase">{{ $day }}</span>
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

    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 02 Booking window --}}
        <section class="col-lg-7 col-xl-8" aria-label="Booking window">
            <x-section-heading number="02" overline="Booking window" />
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
        </section>

        {{-- 03 Shared sessions (gym) --}}
        <section class="col-lg-5 col-xl-4" aria-label="Shared sessions, gym">
            <x-section-heading number="03" overline="Shared sessions · Gym" class="mb-0" />
            @foreach ($sessions as $session)
                <div class="d-flex align-items-center gap-3 py-4 border-bottom">
                    <span class="font-monospace small text-body-secondary">{{ $session['id'] }}</span>
                    <span class="fs-4 flex-grow-1">{{ $session['time'] }}</span>
                    <span class="font-monospace text-uppercase">{{ $session['spots'] }} spots</span>
                </div>
            @endforeach
        </section>
    </div>
@endsection
