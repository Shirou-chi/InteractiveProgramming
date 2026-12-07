@extends('layouts.member')

@section('title', 'Gymnasium')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    $days = ['Mon 23', 'Tue 24', 'Wed 25', 'Thu 26', 'Fri 27', 'Sat 28', 'Sun 29'];
    $pickedDay = 'Tue 24';

    $sessions = [
        ['name' => 'Session 1', 'time' => '09:00-11:00', 'left' => 14, 'bar' => 25, 'note' => '', 'picked' => false],
        ['name' => 'Session 2', 'time' => '15:00-17:00', 'left' => 3, 'bar' => 75, 'note' => 'Your pick', 'picked' => true],
        ['name' => 'Session 3', 'time' => '17:00-19:00', 'left' => 0, 'bar' => 100, 'note' => 'Full · join the waitlist', 'picked' => false],
        ['name' => 'Session 4 · Peak', 'time' => '19:00-21:00', 'left' => 8, 'bar' => 50, 'note' => '', 'picked' => false],
    ];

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
                    <h2 id="sessions-title" class="h3 mb-3">Sessions on {{ $pickedDay }} Nov</h2>
                    <nav class="d-flex gap-2 overflow-x-auto pb-2 mb-3" aria-label="Day">
                        @foreach ($days as $day)
                            <a href="{{ route('booking.book-shared') }}" class="btn btn-sm chip flex-shrink-0 {{ $day === $pickedDay ? 'active' : '' }}"
                               @if ($day === $pickedDay) aria-current="date" @endif>{{ $day }}</a>
                        @endforeach
                    </nav>

                    @foreach ($sessions as $session)
                        <div class="{{ $session['picked'] ? 'border border-primary rounded-3 bg-body-secondary my-2' : ($loop->last ? '' : 'border-bottom') }} px-3 py-3">
                            <div class="money-row">
                                <div>
                                    <p class="fw-semibold mb-0">{{ $session['name'] }}</p>
                                    <p class="font-monospace small text-body-secondary mb-0">{{ $session['time'] }}</p>
                                </div>
                                <span class="money-row-amount {{ $session['left'] === 0 ? 'text-body-secondary' : ($session['left'] <= 3 ? 'text-warning' : '') }}">{{ $session['left'] }} of 20 left</span>
                            </div>
                            <div class="progress m3-bar mt-2" role="progressbar" aria-label="{{ $session['name'] }} booked" aria-valuenow="{{ $session['bar'] }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar {{ $session['left'] <= 3 ? 'bg-warning' : 'bg-success' }} w-{{ $session['bar'] }}"></div>
                            </div>
                            @if ($session['note'])
                                <p class="small text-body-secondary mt-2 mb-0">{{ $session['note'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <form action="{{ route('booking.ticket') }}" method="get" class="card h-100" aria-labelledby="spot-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="spot-title" class="h3 mb-1">Your spot</h2>
                    <p class="text-body-secondary mb-3">Session 2 · Tue 24 Nov · <span class="font-monospace">15:00-17:00</span></p>
                    <p class="text-warning fw-medium mb-3">Only 3 spots left</p>

                    <div class="money-row py-2 border-top">
                        <span class="text-body-secondary">Booking for</span>
                        <span>Daniel Wong</span>
                    </div>
                    <div class="form-check py-2 mb-3">
                        <input class="form-check-input" type="checkbox" id="add-family" name="family">
                        <label class="form-check-label" for="add-family">Add Grace Wong (spouse) · <span class="font-monospace">RM5.00</span></label>
                    </div>

                    <dl class="mb-0 mt-auto">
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
                    <button type="submit" class="btn btn-primary w-100 mb-2">Book my spot</button>
                    <p class="small text-body-secondary text-center mb-0">Free bookings confirm at once.</p>
                </div>
            </form>
        </div>
    </div>
@endsection
