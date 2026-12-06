{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.03 Book shared session (spots left) --}}
@extends('layouts.member')

@section('title', 'Gymnasium')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong (Alumni) books one Gymnasium spot, Tue 24 Nov. 20 spots per 2-hour session.
    $days = ['Mon 23', 'Tue 24', 'Wed 25', 'Thu 26', 'Fri 27', 'Sat 28', 'Sun 29'];
    $pickedDay = 'Tue 24';

    // left = spots left out of 20, bar = how full the session is (25, 50, 75 or 100: Bootstrap .w-* sizes)
    $sessions = [
        ['name' => 'Session 1', 'time' => '09:00-11:00', 'left' => 14, 'bar' => 25, 'tone' => 'primary', 'note' => '', 'picked' => false],
        ['name' => 'Session 2', 'time' => '15:00-17:00', 'left' => 3, 'bar' => 75, 'tone' => 'warning', 'note' => 'Your pick', 'picked' => true],
        ['name' => 'Session 3', 'time' => '17:00-19:00', 'left' => 0, 'bar' => 100, 'tone' => 'warning', 'note' => 'Full · join the waitlist', 'picked' => false],
        ['name' => 'Session 4 · Peak', 'time' => '19:00-21:00', 'left' => 8, 'bar' => 50, 'tone' => 'primary', 'note' => '', 'picked' => false],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 01 Pick a session --}}
        <section class="col-xl-8" aria-labelledby="facility-name">
            <x-section-heading number="01" overline="Sports Complex · 1st floor · Shared" />
            <h1 id="facility-name" class="display-2 mb-2">Gymnasium</h1>
            <p class="text-body-secondary mb-4">You book one spot in a 2-hour session.</p>

            <nav class="d-flex gap-2 overflow-x-auto pb-2 mb-4" aria-label="Day">
                @foreach ($days as $day)
                    <a href="{{ route('booking.book-shared') }}" class="btn btn-sm chip flex-shrink-0 {{ $day === $pickedDay ? 'active' : '' }}"
                       @if ($day === $pickedDay) aria-current="date" @endif>{{ $day }}</a>
                @endforeach
            </nav>

            @foreach ($sessions as $session)
                {{-- The picked session gets a lime outline; the others are plain rows on a hairline --}}
                <div class="{{ $session['picked'] ? 'bg-body-secondary border border-primary rounded-4 my-3' : 'border-bottom' }} px-3 px-md-4 py-4">
                    <div class="d-flex align-items-end gap-3">
                        <div class="me-auto">
                            <p class="font-monospace text-uppercase text-body-secondary mb-1">{{ $session['name'] }}</p>
                            <p class="font-heading fs-2 fw-bold mb-0">{{ $session['time'] }}</p>
                        </div>
                        <span class="score-num {{ $session['left'] === 0 ? 'text-body-secondary' : ($session['left'] <= 3 ? 'text-warning' : '') }}">{{ $session['left'] }}</span>
                        <span class="font-monospace text-body-secondary text-nowrap pb-1">/ 20 left</span>
                    </div>
                    <div class="progress m3-bar mt-3" role="progressbar" aria-label="{{ $session['name'] }} booked" aria-valuenow="{{ $session['bar'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-{{ $session['tone'] }} w-{{ $session['bar'] }}"></div>
                    </div>
                    @if ($session['note'])
                        <p class="small text-body-secondary mt-3 mb-0">{{ $session['note'] }}</p>
                    @endif
                </div>
            @endforeach
        </section>

        {{-- 02 Your spot --}}
        <aside class="col-xl-4">
            <x-section-heading number="02" overline="Your spot" />
            {{-- Prototype: free booking, so it goes straight to the ticket --}}
            <form action="{{ route('booking.ticket') }}" method="get">
                <div class="score-row pt-0">
                    <span class="score-num text-warning">3</span>
                    <span class="text-end">
                        <span class="d-block">spots left</span>
                        <small class="text-body-secondary">Session 2 · Tue 24 Nov</small>
                    </span>
                </div>
                <div class="d-flex justify-content-between py-3 border-bottom">
                    <span class="text-body-secondary">Booking for</span>
                    <span>Daniel Wong</span>
                </div>
                <div class="form-check py-3 mb-0">
                    <input class="form-check-input" type="checkbox" id="add-family">
                    <label class="form-check-label" for="add-family">Add Grace Wong (spouse) · RM5.00</label>
                </div>
                <dl class="mb-0">
                    <div class="d-flex justify-content-between py-3 border-bottom">
                        <dt class="fw-normal text-body-secondary">Gym spot · Alumni</dt>
                        <dd class="font-monospace mb-0">RM0.00</dd>
                    </div>
                    <div class="d-flex justify-content-between py-3 border-bottom">
                        <dt class="fw-normal text-body-secondary">Platform fee</dt>
                        <dd class="font-monospace text-success mb-0">WAIVED</dd>
                    </div>
                    <div class="d-flex justify-content-between align-items-end py-3">
                        <dt class="fw-normal text-body-secondary">Total</dt>
                        <dd class="font-heading display-5 fw-bold mb-0">RM0.00</dd>
                    </div>
                </dl>
                <button type="submit" class="btn btn-primary w-100 mb-3">Book my spot</button>
                <p class="small text-body-secondary mb-0">Free bookings confirm at once.</p>
            </form>
        </aside>
    </div>
@endsection
