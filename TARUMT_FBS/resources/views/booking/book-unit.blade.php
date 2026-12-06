{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.02 Book unit: court and 1-2 h --}}
@extends('layouts.member')

@section('title', 'Pick a court')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong (Alumni) books Badminton Court 3, Tue 24 Nov 19:00-21:00 at RM15.00/h
    $days = ['Mon 23', 'Tue 24', 'Wed 25', 'Thu 26', 'Fri 27', 'Sat 28', 'Sun 29'];
    $pickedDay = 'Tue 24';

    $times = ['17:00', '18:00', '19:00', '20:00'];
    $peakTimes = ['19:00', '20:00'];

    // One row per court: [slot-cell state, label] for 17:00, 18:00, 19:00, 20:00
    $courts = [
        'Court 1' => [['booked', 'Booked'], ['booked', 'Booked'], ['free', 'Free'], ['free', 'Free']],
        'Court 2' => [['free', 'Free'], ['booked', 'Booked'], ['booked', 'Booked'], ['booked', 'Booked']],
        'Court 3' => [['free', 'Free'], ['free', 'Free'], ['selected', 'Selected'], ['selected', 'Selected']],
        'Court 4' => [['closed', 'Damage DR-0412'], ['closed', 'Damage DR-0412'], ['booked', 'Booked'], ['free', 'Free']],
        'Court 5' => [['free', 'Free'], ['free', 'Free'], ['free', 'Free'], ['booked', 'Booked']],
    ];

    // Price for 2 hours (Alumni rate)
    $priceRows = [
        ['Court · 2 h × RM15.00', 'RM30.00'],
        ['SST 6%', 'RM1.80'],
        ['Platform fee', 'RM2.00'],
    ];
@endphp

@section('content')
    <x-section-heading number="01" overline="Book · Step 1 of 3" />
    <h1 class="display-2 mb-3">Pick a court.</h1>

    {{-- Steps (same step dots as register) --}}
    <ol class="list-unstyled d-flex flex-wrap align-items-center gap-2 small mb-4 mb-md-5">
        <li class="d-flex align-items-center gap-2"><span class="step-num active">1</span> Pick a slot</li>
        <li class="step-line" aria-hidden="true"></li>
        <li class="d-flex align-items-center gap-2 text-body-secondary"><span class="step-num">2</span> Extras</li>
        <li class="step-line" aria-hidden="true"></li>
        <li class="d-flex align-items-center gap-2 text-body-secondary"><span class="step-num">3</span> Pay</li>
    </ol>

    <div class="row gx-4 gx-md-5 gy-4">
        {{-- Court x time grid --}}
        <section class="col-xl-7" aria-label="Courts on {{ $pickedDay }} Nov">
            <nav class="d-flex gap-2 overflow-x-auto pb-2 mb-3" aria-label="Day">
                @foreach ($days as $day)
                    <a href="{{ route('booking.book-unit') }}" class="btn btn-sm chip flex-shrink-0 {{ $day === $pickedDay ? 'active' : '' }}"
                       @if ($day === $pickedDay) aria-current="date" @endif>{{ $day }}</a>
                @endforeach
            </nav>

            <div class="table-responsive mb-3">
                <table class="table table-borderless table-sm align-middle m3-grid mb-0">
                    <caption class="visually-hidden">Badminton courts, Tue 24 Nov, 17:00 to 21:00</caption>
                    <thead>
                        <tr>
                            <th scope="col"><span class="visually-hidden">Court</span></th>
                            @foreach ($times as $time)
                                <th scope="col" class="font-monospace fw-normal {{ in_array($time, $peakTimes) ? 'text-primary' : 'text-body-secondary' }}">
                                    {{ $time }}
                                    @if (in_array($time, $peakTimes)) <span class="d-block overline text-primary">Peak</span> @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($courts as $court => $cells)
                            <tr>
                                <th scope="row" class="fw-medium text-nowrap pe-3">{{ $court }}</th>
                                @foreach ($cells as $i => $cell)
                                    <td><x-slot-cell :state="$cell[0]" :time="$times[$i]" :label="$cell[1]" /></td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="alert alert-info d-flex gap-3 col-lg-10 mb-0">
                <i class="bi bi-info-circle fs-5" aria-hidden="true"></i>
                <div class="text-body">
                    <div class="fw-medium text-info">Court 4 blocked 17:00-19:00</div>
                    Damage report DR-0412 (torn net). It reopens when the Sports Office marks it fixed.
                </div>
            </div>
        </section>

        {{-- Your booking --}}
        <aside class="col-xl-4 offset-xl-1">
            {{-- Prototype: the form only moves to the next screen (payment) --}}
            <form action="{{ route('payment.checkout') }}" method="get" class="card">
                <div class="card-body">
                    <p class="overline mb-1">Your booking</p>
                    <h2 class="mb-1">Court 3</h2>
                    <p class="mb-4">Tue 24 Nov · 19:00-21:00</p>

                    <fieldset class="mb-3">
                        <legend class="overline mb-2">Length</legend>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="length" id="length-1" value="1">
                                <label class="btn btn-secondary m3-pick w-100" for="length-1">1 hour</label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="length" id="length-2" value="2" checked>
                                <label class="btn btn-secondary m3-pick w-100" for="length-2">2 hours</label>
                            </div>
                        </div>
                    </fieldset>

                    <label for="players" class="form-label">Players (2-8)</label>
                    <input type="number" id="players" class="form-control" value="4" min="2" max="8">
                </div>

                <div class="card-body m3-tear">
                    <dl class="mb-0">
                        @foreach ($priceRows as $row)
                            <div class="d-flex justify-content-between mb-2">
                                <dt class="fw-normal text-body-secondary">{{ $row[0] }}</dt>
                                <dd class="font-monospace mb-0">{{ $row[1] }}</dd>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between align-items-end mt-4 mb-3">
                            <dt class="fw-normal text-body-secondary">Total</dt>
                            <dd class="font-heading display-5 fw-bold mb-0">RM33.80</dd>
                        </div>
                    </dl>
                    <button type="submit" class="btn btn-primary w-100 mb-3">Continue to extras</button>
                    <p class="overline mb-0">Held for 5:00 once you continue</p>
                </div>
            </form>
        </aside>
    </div>
@endsection
