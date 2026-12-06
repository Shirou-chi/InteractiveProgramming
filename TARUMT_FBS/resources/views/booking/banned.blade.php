{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.05 Banned user: can't book --}}
@extends('layouts.member')

@section('title', 'Booking paused')

@php
    // Dummy data: Aisyah Rahman (Student) missed Badminton Court 3 on Sat 21 Nov, 3-day ban ends Wed 25 Nov 00:00
    $courts = [
        ['Court 1', 'free'],
        ['Court 2', 'booked'],
        ['Court 3', 'free'],
        ['Court 4', 'booked'],
        ['Court 5', 'free'],
    ];
@endphp

@section('content')
    {{-- Page header: what happened + the one main action --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Booking paused</h1>
            <p class="text-body-secondary mb-0">You can book again from Wed 25 Nov, 00:00.</p>
        </div>
        <a href="{{ route('member.penalty') }}" class="btn btn-primary">Appeal this ban</a>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: why. Both boxes are h-100, so they share a top and bottom edge from 992px. --}}
        <div class="col-lg-6">
            <section class="alert alert-danger rounded-4 h-100 p-4 mb-0" aria-labelledby="ban-title">
                <h2 id="ban-title" class="d-flex align-items-baseline gap-2 text-danger mb-3">
                    <span class="font-heading display-4 fw-bold lh-1">1</span> day left
                </h2>
                <p class="text-body mb-3">3-day ban for a no-show on Sat 21 Nov (Badminton Court 3, 19:00). You can still look at times and keep your other bookings.</p>
                <a href="{{ route('member.penalty') }}" class="btn btn-secondary">See penalty</a>
            </section>
        </div>

        {{-- Right: view-only slots (same cells as the grid, but every button is disabled) --}}
        <div class="col-lg-6">
            <section class="card h-100" aria-labelledby="view-title">
                <div class="card-body">
                    <h2 id="view-title" class="h3 mb-1">Badminton Hall</h2>
                    <p class="text-body-secondary mb-3">Tue 24 Nov · <span class="font-monospace">19:00</span> · view only</p>
                    <div class="row row-cols-2 row-cols-sm-3 g-2 opacity-75">
                        @foreach ($courts as $court)
                            <div class="col">
                                <x-slot-cell :state="$court[1]" time="19:00" :label="$court[0]" disabled />
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="card-footer small text-body-secondary px-4 py-3">
                    <i class="bi bi-lock me-1" aria-hidden="true"></i> Booking buttons unlock automatically on Wed 25 Nov.
                </div>
            </section>
        </div>
    </div>
@endsection
