@extends('layouts.member')

@section('title', 'Pick a court')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    $pickedDate = request('date');
    if (! is_string($pickedDate)) {
        $pickedDate = now('Asia/Kuala_Lumpur')->addDay()->format('D j M');
    }

    $times = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];

    $pickedTime = request('time');
    if (! in_array($pickedTime, $times, true)) {
        $pickedTime = '19:00';
    }
    $endTime = ((int) substr($pickedTime, 0, 2) + 1) . ':00';

    $pattern = [['booked', 'Booked'], ['free', 'Free'], ['free', 'Free'], ['booked', 'Booked'], ['free', 'Free']];
    $courtsByTime = [];
    foreach ($times as $t => $time) {
        foreach ([1, 2, 3, 4, 5] as $n) {
            $courtsByTime[$time]['Court ' . $n] = $pattern[($n + $t) % 5];
        }
    }
    foreach (['17:00', '18:00'] as $time) {
        $courtsByTime[$time]['Court 4'] = ['closed', 'Damage'];
    }
    $courts = $courtsByTime[$pickedTime];
    $pickedCourt = array_search(['free', 'Free'], $courts);

    $priceRows = [
        ['Court · 1 h × RM15.00', 'RM15.00'],
        ['SST 6%', 'RM0.90'],
        ['Platform fee', 'RM2.00'],
    ];
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Pick a court</h1>
        <p class="text-body-secondary mb-0">Badminton Hall · step 1 of 3. Tap a free court, check the price, then continue.</p>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-8 col-xl-7">
            <section class="card" aria-labelledby="courts-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                        <h2 id="courts-title" class="h3 mb-0">Courts on {{ $pickedDate }} · {{ $pickedTime }}</h2>
                        <a href="{{ route('booking.grid') }}">Change date</a>
                    </div>

                    <div data-slot-grid="#court-pick">
                        <div class="m3-slots" role="group" aria-label="Courts at {{ $pickedTime }}">
                            @foreach ($courts as $court => $cell)
                                <x-slot-cell :state="$court === $pickedCourt ? 'selected' : $cell[0]" :time="$court" :label="$cell[1]" data-text="{{ $pickedDate }} · {{ $pickedTime }}-{{ $endTime }}" />
                            @endforeach
                        </div>
                    </div>
                </div>
                @if ($courts['Court 4'][1] === 'Damage')
                    <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>Court 4 is blocked 17:00-19:00 (torn net, report DR-0412). It reopens when the Sports Office marks it fixed.</span>
                    </div>
                @endif
            </section>
        </div>

        <div class="col-lg-4 col-xl-5">
            <form action="{{ route('facility.equipment') }}" method="get" id="court-pick" class="card h-100" aria-labelledby="pick-title">
                <div class="card-body d-flex flex-column">
                    <div role="status">
                        <h2 id="pick-title" class="h3 mb-1" data-summary-time>{{ $pickedCourt }}</h2>
                        <p class="text-body-secondary mb-4" data-summary-text>{{ $pickedDate }} · {{ $pickedTime }}-{{ $endTime }}</p>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label">Length</legend>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="length" id="length-1" value="1" checked>
                                <label class="btn btn-secondary m3-pick w-100" for="length-1">1 hour</label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="length" id="length-2" value="2">
                                <label class="btn btn-secondary m3-pick w-100" for="length-2">2 hours</label>
                            </div>
                        </div>
                    </fieldset>

                    <div class="mb-4">
                        <label for="players" class="form-label">Players (2-8)</label>
                        <input type="number" id="players" name="players" class="form-control" value="4" min="2" max="8">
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
                            <dd class="money-row-amount fs-3 mb-0">RM17.90</dd>
                        </div>
                    </dl>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100 mb-2">Continue to extras</button>
                    <p class="small text-body-secondary text-center mb-0">We hold the court for 5 minutes once you continue.</p>
                </div>
            </form>
        </div>
    </div>
@endsection
