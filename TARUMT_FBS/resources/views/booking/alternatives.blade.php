{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.04 Alternatives when full --}}
@extends('layouts.member')

@section('title', 'Slot taken')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Futsal Court 1, Sat 28 Nov 17:00 was booked by someone else for a group of 10
    $sameCourt = [
        ['date' => 'Fri 27 Nov', 'time' => '19:00', 'place' => 'Futsal Court 1 · peak', 'why' => '1 day earlier', 'price' => 'RM134.50'],
        ['date' => 'Sat 28 Nov', 'time' => '13:00', 'place' => 'Futsal Court 1', 'why' => 'Same day, 4 h earlier', 'price' => 'RM134.50'],
        ['date' => 'Wed 2 Dec', 'time' => '17:00', 'place' => 'Futsal Court 1 · opens Tue 21:30', 'why' => 'Same time next week', 'price' => 'RM107.00'],
    ];

    $otherPlaces = [
        ['date' => 'Sat 28 Nov', 'time' => '17:00', 'place' => 'Basketball 3x3 · Outdoor', 'why' => 'Same time, open-air', 'price' => 'RM55.00'],
        ['date' => 'Sat 28 Nov', 'time' => '17:00', 'place' => 'Multipurpose Hall', 'why' => 'Event request · 2-3 days', 'price' => 'Quote'],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        <div class="col-xl-8">
            <x-section-heading number="01" overline="Futsal Court · Sat 28 Nov" />
            <h1 class="display-2 mb-3">17:00 was just taken.</h1>
            <p class="fs-5 text-body-secondary mb-5">Someone booked it while you were looking. Here's what's closest.</p>

            {{-- 02 and 03: same layout, so one loop over both lists --}}
            @foreach ([['02', 'Same court, nearest times', $sameCourt], ['03', 'Other places that fit 10 players', $otherPlaces]] as $group)
                <section class="mb-5" aria-label="{{ $group[1] }}">
                    <x-section-heading :number="$group[0]" :overline="$group[1]" />
                    @foreach ($group[2] as $option)
                        <div class="py-4 border-bottom">
                            <div class="row align-items-center gx-3 gy-2">
                                <div class="col-5 col-md-2 font-monospace text-uppercase text-body-secondary">{{ $option['date'] }}</div>
                                <div class="col-7 col-md-2 font-heading display-6 fw-bold lh-1">{{ $option['time'] }}</div>
                                <div class="col-12 col-md">
                                    <div>{{ $option['place'] }}</div>
                                    <small class="text-primary">{{ $option['why'] }}</small>
                                </div>
                                <div class="col col-md-auto font-monospace text-md-end">{{ $option['price'] }}</div>
                                <div class="col-auto">
                                    <a href="{{ $option['price'] === 'Quote' ? route('booking.event-request') : route('booking.book-unit') }}" class="btn btn-secondary btn-sm">Book</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>

        {{-- 04 Notify me --}}
        <aside class="col-xl-4">
            <x-section-heading number="04" overline="Tell me if it frees up" />
            <p class="text-body-secondary">If someone cancels 17:00 you're notified first, with 10 minutes to book it.</p>
            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" role="switch" id="notify-me" checked>
                <label class="form-check-label" for="notify-me">Notify me</label>
            </div>
            <div class="card">
                <div class="card-body p-3">
                    <p class="overline mb-2">Your pick</p>
                    <div class="col-6">
                        <x-slot-cell state="booked" time="17:00" label="Just taken" />
                    </div>
                </div>
            </div>
        </aside>
    </div>
@endsection
