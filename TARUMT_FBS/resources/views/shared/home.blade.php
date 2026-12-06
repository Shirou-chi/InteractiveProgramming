{{-- Module: Shared | Owner: whole team | Screen S.02 Member home (S.02m at 375px) --}}
@extends('layouts.member')

@section('title', 'Home')

@php
    // Dummy data (Aisyah Rahman, Student)
    $tonight = [
        ['number' => 14, 'label' => 'free courts', 'sub' => 'after 19:00', 'colour' => '', 'phone' => true],
        ['number' => 12, 'label' => 'gym spots', 'sub' => 'Session 2 · 17:00', 'colour' => '', 'phone' => false],
        ['number' => 3, 'label' => 'open matches', 'sub' => 'need 1-2 players', 'colour' => 'text-primary', 'phone' => true],
    ];

    $bookAgain = [
        ['photo' => 'badminton1.jpg', 'place' => 'Sports Complex GF', 'icon' => 'bi-activity', 'number' => 5, 'text' => 'courts free at 20:00', 'name' => 'Badminton Hall', 'colour' => 'text-primary'],
        ['photo' => 'gym2.jpg', 'place' => 'Sports Complex 1F', 'icon' => 'bi-people', 'number' => 12, 'text' => 'spots at 17:00', 'name' => 'Gymnasium', 'colour' => 'text-info'],
        ['photo' => 'pickleball1.jpg', 'place' => 'Skyfield 6F', 'icon' => 'bi-grid', 'number' => 2, 'text' => 'courts free at 18:00', 'name' => 'Pickleball', 'colour' => 'text-alumni'],
        ['photo' => 'swimming.jpg', 'place' => 'Club House GF', 'icon' => 'bi-activity', 'number' => 9, 'text' => 'spots at 19:00', 'name' => 'Swimming Pool', 'colour' => 'text-staff'],
    ];

    $activity = [
        ['when' => '18:38', 'dot' => 'text-primary', 'title' => 'Lim Wei Jie joined your open match', 'sub' => 'Pickleball Court 2 · Wed 18:00 · 3 of 4 players'],
        ['when' => '17:41', 'dot' => 'text-warning', 'title' => 'Pay your share · RM4.48', 'sub' => 'Badminton Court 1, split by Chong Mei Ling · due Tue 12:00'],
        ['when' => 'Sun', 'dot' => 'text-success', 'title' => 'Event request approved', 'sub' => 'Inter-faculty Futsal Cup · Sat 19 Dec · deposit by Mon 7 Dec'],
        ['when' => 'Sat', 'dot' => 'text-info', 'title' => 'Refund sent · RM134.50', 'sub' => 'Futsal Court 1 closed for Tarcian Run'],
    ];

    $sports = [
        ['id' => '06', 'name' => 'Badminton', 'meta' => '5 courts'],
        ['id' => '05', 'name' => 'Pickleball', 'meta' => '4 courts'],
        ['id' => '04', 'name' => 'Futsal', 'meta' => '1 court'],
        ['id' => '07', 'name' => 'Gym', 'meta' => '20 spots'],
        ['id' => '11', 'name' => 'Swimming', 'meta' => '30 spots'],
        ['id' => '25', 'name' => 'Karaoke', 'meta' => 'Students & Staff'],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-4">
        {{-- 01 Next up: the hero ticket --}}
        <section class="col-xl-8" aria-labelledby="next-up">
            <x-section-heading number="01" overline="Next up" />
            <h1 id="next-up" class="mb-4"><span class="d-none d-md-inline">Good evening</span><span class="d-md-none">Evening</span>, Aisyah.</h1>

            <x-ticket facility="Badminton Hall" venue="Sports Complex GF" start="19:00" end="20:00" court="02"
                      players="4" check-in-by="19:15" paid="Free" code="BK-2611-04830" status="confirmed" class="col-xxl-11" />

            <div class="d-none d-md-flex gap-2 mt-4">
                <a href="#" class="btn btn-secondary">Get directions</a>
                <a href="{{ route('booking.cancel-reschedule') }}" class="btn btn-link text-decoration-none">Reschedule</a>
                <a href="{{ route('booking.cancel-reschedule') }}" class="btn btn-link text-decoration-none">Cancel</a>
            </div>
        </section>

        {{-- 02 Tonight: scoreboard numbers --}}
        <section class="col-xl-4" aria-label="Tonight">
            <x-section-heading number="02" overline="Tonight" />
            @foreach ($tonight as $row)
                <div class="score-row {{ $row['phone'] ? '' : 'd-none d-md-flex' }}">
                    <span class="score-num {{ $row['colour'] }}">{{ $row['number'] }}</span>
                    <span class="text-end">
                        <span class="d-block">{{ $row['label'] }}</span>
                        <small class="text-body-secondary {{ $row['phone'] && $loop->first ? '' : 'd-none d-md-inline' }}">{{ $row['sub'] }}</small>
                    </span>
                </div>
            @endforeach
            <p class="d-none d-md-block small text-body-secondary mt-3 mb-0">
                <i class="bi bi-clock me-1" aria-hidden="true"></i> Mon 30 Nov opens tonight at 21:30
            </p>

            {{-- Phone only (S.02m): split share reminder --}}
            <div class="alert alert-warning d-flex d-md-none align-items-center gap-3 mt-4 mb-0">
                <i class="bi bi-credit-card fs-5" aria-hidden="true"></i>
                <div class="flex-grow-1 text-body">
                    <div class="fw-medium">Pay your share · RM4.48</div>
                    <small class="text-body-secondary">Due Tue 12:00</small>
                </div>
                <a href="{{ route('payment.split-status') }}" class="btn btn-primary btn-sm">Pay</a>
            </div>
        </section>
    </div>

    {{-- 03 Book again: photo tiles (from 768px) --}}
    <section class="d-none d-md-block mt-5" aria-label="Book again">
        <div class="d-flex align-items-center mb-3">
            <x-section-heading number="03" overline="Book again" class="mb-0" />
            <div class="ms-auto d-flex gap-2">
                <button type="button" class="btn btn-secondary rounded-circle px-2 py-1" data-scroll="-1" aria-label="Scroll left"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-secondary rounded-circle px-2 py-1" data-scroll="1" aria-label="Scroll right"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            </div>
        </div>
        <div id="book-again" class="d-flex gap-3 overflow-x-auto pb-2">
            @foreach ($bookAgain as $tile)
                <a href="{{ route('booking.grid') }}" class="photo-tile flex-shrink-0 {{ $loop->first ? 'col-6' : 'col-4' }}"
                   style="background-image: url('{{ asset('images/facilities/' . $tile['photo']) }}')">
                    <span class="d-flex justify-content-between gap-2 font-monospace small text-uppercase {{ $tile['colour'] }}">
                        {{ $tile['place'] }} <i class="bi {{ $tile['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <span>
                        <span class="photo-tile-num d-block {{ $tile['colour'] }}">{{ $tile['number'] }}</span>
                        <span class="d-block">{{ $tile['text'] }}</span>
                        <span class="d-block h3 mb-0 fw-medium">{{ $tile['name'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="row gx-4 gx-md-5 gy-5 mt-0 d-none d-md-flex">
        {{-- 04 Activity --}}
        <section class="col-lg-7" aria-label="Activity">
            <x-section-heading number="04" overline="Activity" />
            @foreach ($activity as $item)
                <div class="d-flex align-items-center gap-4 py-4 border-bottom">
                    <span class="col-1 font-monospace text-body-secondary">{{ $item['when'] }}</span>
                    <span class="dot {{ $item['dot'] }}"></span>
                    <span>
                        <span class="d-block fw-medium">{{ $item['title'] }}</span>
                        <span class="text-body-secondary">{{ $item['sub'] }}</span>
                    </span>
                </div>
            @endforeach
        </section>

        {{-- 05 All sports: index rows --}}
        <section class="col-lg-5" aria-label="All sports">
            <x-section-heading number="05" overline="All sports" />
            @foreach ($sports as $sport)
                <a href="{{ route('facility.browse') }}" class="index-row">
                    <span class="index-row-id">{{ $sport['id'] }}</span>
                    <span class="index-row-title">{{ $sport['name'] }}</span>
                    <span class="small text-body-secondary">{{ $sport['meta'] }}</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            @endforeach
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        // Book again arrows: scroll the photo row one tile left or right
        document.querySelectorAll('[data-scroll]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('book-again').scrollBy({ left: button.dataset.scroll * 400, behavior: 'smooth' });
            });
        });
    </script>
@endpush
