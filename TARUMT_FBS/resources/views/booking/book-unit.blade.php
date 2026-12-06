{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.02 Book unit: court and 1-2 h --}}
@extends('layouts.member')

@section('title', 'Pick a court')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong (Alumni) books Badminton Court 3, Mon 30 Nov 19:00-20:00 at RM15.00/h
    // (the same booking as 3.01, 2.04 and 4.01-4.03)
    $days = ['Mon 23', 'Tue 24', 'Wed 25', 'Thu 26', 'Fri 27', 'Sat 28', 'Sun 29', 'Mon 30'];
    $pickedDay = 'Mon 30';

    $times = ['17:00', '18:00', '19:00', '20:00'];
    $peakTimes = ['19:00', '20:00'];

    // One row per court: [slot-cell state, label] for 17:00, 18:00, 19:00, 20:00.
    // The picked cell keeps its normal label ("Free"), so it reads right again after you pick another cell.
    $courts = [
        'Court 1' => [['booked', 'Booked'], ['booked', 'Booked'], ['free', 'Free'], ['free', 'Free']],
        'Court 2' => [['free', 'Free'], ['booked', 'Booked'], ['booked', 'Booked'], ['booked', 'Booked']],
        'Court 3' => [['free', 'Free'], ['free', 'Free'], ['selected', 'Free'], ['free', 'Free']],
        'Court 4' => [['closed', 'Damage'], ['closed', 'Damage'], ['booked', 'Booked'], ['free', 'Free']],
        'Court 5' => [['free', 'Free'], ['free', 'Free'], ['free', 'Free'], ['booked', 'Booked']],
    ];

    // Price for 1 hour (Alumni rate): RM15.00 + RM0.90 SST + RM2.00 fee = RM17.90
    $priceRows = [
        ['Court · 1 h × RM15.00', 'RM15.00'],
        ['SST 6%', 'RM0.90'],
        ['Platform fee', 'RM2.00'],
    ];

    // Family saved on the profile (1.01). Staff and Alumni tick them here instead of retyping names.
    $family = [
        ['name' => 'Grace Wong', 'relation' => 'Spouse'],
        ['name' => 'Ethan Wong', 'relation' => 'Child · 9'],
        ['name' => 'Chloe Wong', 'relation' => 'Child · 6'],
    ];
@endphp

@section('content')
    {{-- Page header --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Pick a court</h1>
        <p class="text-body-secondary mb-0">Badminton Hall · step 1 of 3. Tap a free cell, check the price, then continue.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: day + court x time grid. Both cards are h-100, so they share a top and bottom edge from 992px.
             8 of 12 columns until 1200px so all four time columns fit without scrolling. --}}
        <div class="col-lg-8 col-xl-7">
            <section class="card h-100" aria-labelledby="courts-title">
                <div class="card-body">
                    <h2 id="courts-title" class="h3 mb-3">Courts on {{ $pickedDay }} Nov</h2>
                    <nav class="d-flex gap-2 overflow-x-auto pb-2 mb-3" aria-label="Day">
                        @foreach ($days as $day)
                            <a href="{{ route('booking.book-unit') }}" class="btn btn-sm chip flex-shrink-0 {{ $day === $pickedDay ? 'active' : '' }}"
                               @if ($day === $pickedDay) aria-current="date" @endif>{{ $day }}</a>
                        @endforeach
                    </nav>

                    {{-- The grid scrolls sideways inside this box on narrow screens --}}
                    <div class="table-responsive" data-slot-grid>
                        <table class="table table-borderless table-sm align-middle m3-grid mb-0">
                            <caption class="visually-hidden">Badminton courts, Mon 30 Nov, 17:00 to 21:00</caption>
                            <thead>
                                <tr>
                                    <th scope="col"><span class="visually-hidden">Court</span></th>
                                    @foreach ($times as $time)
                                        <th scope="col" class="fw-normal text-body-secondary">
                                            <span class="font-monospace">{{ $time }}</span>
                                            @if (in_array($time, $peakTimes)) <span class="d-block small">Peak</span> @endif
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
                </div>
                <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Court 4 is blocked 17:00-19:00 (torn net, report DR-0412). It reopens when the Sports Office marks it fixed.</span>
                </div>
            </section>
        </div>

        {{-- Right: your booking, price and the one main action --}}
        <div class="col-lg-4 col-xl-5">
            {{-- Prototype: the form only moves to the next screen (2.04 extras) --}}
            <form action="{{ route('facility.equipment') }}" method="get" class="card h-100" aria-labelledby="pick-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="pick-title" class="h3 mb-1">Court 3</h2>
                    <p class="text-body-secondary mb-4">Mon 30 Nov · <span class="font-monospace">19:00-20:00</span></p>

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

                    {{-- Bring family (Staff and Alumni): pick from the family saved on the profile --}}
                    <fieldset class="mb-4">
                        <legend class="form-label">Bring family <span class="text-body-secondary">(optional)</span></legend>
                        @foreach ($family as $i => $person)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="family[]" id="family-{{ $i }}" value="{{ $person['name'] }}">
                                <label class="form-check-label" for="family-{{ $i }}">
                                    {{ $person['name'] }} <span class="text-body-secondary">· {{ $person['relation'] }}</span>
                                </label>
                            </div>
                        @endforeach
                        <p class="small text-body-secondary mb-0">They count as players. The court price stays the same.
                            <a href="{{ route('member.profile') }}">Manage family</a></p>
                    </fieldset>

                    {{-- Price: label left, amount right in its own column. mt-auto keeps the total at the card bottom. --}}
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
