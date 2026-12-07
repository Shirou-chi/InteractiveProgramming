@extends('layouts.member')

@section('title', 'Gymnasium')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    $now = now('Asia/Kuala_Lumpur');

    $sessions = [
        ['name' => 'Session 1', 'time' => '09:00-11:00'],
        ['name' => 'Session 2', 'time' => '15:00-17:00'],
        ['name' => 'Session 3', 'time' => '17:00-19:00'],
        ['name' => 'Session 4', 'time' => '19:00-21:00'],
    ];

    $spotsLeftByDay = [
        [0, 3, 0, 6],
        [14, 3, 0, 8],
        [12, 9, 4, 0],
        [16, 11, 7, 2],
        [15, 6, 0, 0],
        [15, 13, 10, 5],
        [17, 15, 12, 9],
    ];

    $days = [];
    $pickedDay = null;
    foreach ($spotsLeftByDay as $i => $spotsLeft) {
        $date = $now->copy()->addDays($i);

        $past = [];
        $open = [];
        foreach ($sessions as $s => $session) {
            $past[$s] = $i === 0 && (int) substr($session['time'], 0, 2) <= $now->hour;
            if ($spotsLeft[$s] > 0 && ! $past[$s]) {
                $open[] = $s;
            }
        }

        if ($open) {
            $status = count($open) . ' open';
        } else {
            $status = 'Full';
        }

        if ($pickedDay === null && $open) {
            $pickedDay = $i;
        }

        $days[] = [
            'name' => $i === 0 ? 'Today' : $date->format('D'),
            'date' => $date->format('j M'),
            'label' => $date->format('D j M'),
            'status' => $status,
            'spotsLeft' => $spotsLeft,
            'past' => $past,
            'open' => $open,
        ];
    }
    $pickedSession = $days[$pickedDay]['open'][0];
    $pickedLeft = $days[$pickedDay]['spotsLeft'][$pickedSession];

    $priceRows = [
        ['Gym spot · Alumni', 'RM0.00'],
        ['Platform fee', 'Waived'],
    ];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Gymnasium</h1>
        <p class="text-body-secondary mb-0">Sports Complex 1F. You book one spot in a 2-hour session (20 spots each).</p>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="sessions-title">
                <div class="card-body">
                    <h2 id="sessions-title" class="h3 mb-3">Sessions</h2>
                    <div class="d-flex gap-2 overflow-x-auto pb-2 mb-3" role="group" aria-label="Date">
                        @foreach ($days as $i => $day)
                            <button type="button" class="btn chip m3-day" data-day-target="{{ $i }}" aria-pressed="{{ $i === $pickedDay ? 'true' : 'false' }}">
                                <span class="d-block small">{{ $day['name'] }}</span>
                                <span class="d-block fw-semibold">{{ $day['date'] }}</span>
                                <span class="d-block small">{{ $day['status'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    @foreach ($days as $i => $day)
                        <div aria-label="Sessions on {{ $day['label'] }}" role="group" data-day-panel="{{ $i }}" @if ($i !== $pickedDay) hidden @endif>
                            @foreach ($sessions as $s => $session)
                                @php
                                    $left = $day['spotsLeft'][$s];
                                    $barWidth = (int) round((20 - $left) / 20 * 100);
                                    $isPast = $day['past'][$s];
                                @endphp
                                <input type="radio" class="btn-check" name="session" id="session-{{ $i }}-{{ $s }}" value="{{ $day['label'] }} {{ $session['name'] }}" form="spot-form"
                                       data-name="{{ $session['name'] }}" data-date="{{ $day['label'] }}" data-time="{{ $session['time'] }}" data-left="{{ $left }}"
                                       @checked($i === $pickedDay && $s === $pickedSession) @disabled($left === 0 || $isPast)>
                                <label class="m3-session rounded-3 px-3 py-3 mb-2" for="session-{{ $i }}-{{ $s }}">
                                    <span class="money-row">
                                        <span>
                                            <span class="d-block fw-semibold">{{ $session['name'] }} <i class="bi bi-check-lg m3-session-check" aria-hidden="true"></i></span>
                                            <span class="d-block font-monospace small text-body-secondary">{{ $session['time'] }}</span>
                                        </span>
                                        <span class="money-row-amount {{ $isPast || $left === 0 ? 'text-body-secondary' : ($left <= 3 ? 'text-warning' : '') }}">{{ $left }} of 20 left</span>
                                    </span>
                                    @if ($isPast)
                                        <span class="d-block small text-body-secondary mt-2">Past</span>
                                    @elseif ($left === 0)
                                        <span class="d-block small text-body-secondary mt-2">Full · join the waitlist</span>
                                    @else
                                        <span class="progress m3-bar mt-2" role="progressbar" aria-label="{{ $session['name'] }} booked" aria-valuenow="{{ $barWidth }}" aria-valuemin="0" aria-valuemax="100">
                                            <span class="progress-bar {{ $left <= 3 ? 'bg-warning' : 'bg-success' }}" style="width: {{ $barWidth }}%"></span>
                                        </span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <form action="{{ route('booking.ticket') }}" method="get" id="spot-form" class="card" aria-labelledby="spot-title" data-spot-card>
                <div class="card-body d-flex flex-column">
                    <h2 id="spot-title" class="h3 mb-1">Your spot</h2>
                    <p class="text-body-secondary mb-3" role="status" data-spot-text>{{ $sessions[$pickedSession]['name'] }} · {{ $days[$pickedDay]['label'] }} · {{ $sessions[$pickedSession]['time'] }}</p>
                    <p class="fw-medium mb-3 {{ $pickedLeft <= 3 ? 'text-warning' : '' }}" data-spot-left>{{ $pickedLeft }} of 20 spots left</p>

                    <div class="money-row py-2 border-top mb-3">
                        <span class="text-body-secondary">Booking for</span>
                        <span>Daniel Wong</span>
                    </div>

                    <dl class="mb-0">
                        @foreach ($priceRows as $row)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">{{ $row[0] }}</dt>
                                <dd class="money-row-amount mb-0">{{ $row[1] }}</dd>
                            </div>
                        @endforeach
                        <div class="money-row pt-3 mt-2 border-top">
                            <dt class="fw-semibold">Total</dt>
                            <dd class="money-row-amount fs-3 mb-0">RM0.00</dd>
                        </div>
                    </dl>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100 mb-2" data-spot-book>Book my spot</button>
                    <p class="small text-body-secondary text-center mb-0">Free bookings confirm at once.</p>
                </div>
            </form>
        </div>
    </div>
@endsection
