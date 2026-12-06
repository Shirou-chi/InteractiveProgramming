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
    <x-section-heading number="01" overline="Badminton Hall · Sports Complex GF" />
    <h1 class="display-2 mb-4 mb-md-5">Booking paused.</h1>

    {{-- Ban well: days left + end date + next steps --}}
    <div class="alert alert-danger rounded-4 p-4 p-md-5 d-flex flex-column flex-md-row align-items-md-center gap-4 mb-5" role="status">
        <div class="d-flex align-items-end gap-3 flex-shrink-0">
            <span class="font-heading text-danger display-1 fw-bold lh-1">1</span>
            <span class="font-heading text-danger fs-2 fw-medium pb-2">day left</span>
        </div>
        <div class="text-body">
            <p class="fs-4 mb-2">You can book again from Wed 25 Nov, 00:00.</p>
            <p class="text-body-secondary mb-3">3-day ban for a no-show on Sat 21 Nov (Badminton Court 3, 19:00). You can still browse times and keep your other bookings.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('member.penalty') }}" class="btn btn-primary">Appeal this ban</a>
                <a href="{{ route('member.penalty') }}" class="btn btn-secondary">See penalty</a>
            </div>
        </div>
    </div>

    {{-- 02 View-only slots: same cells as the grid, but every button is disabled --}}
    <section aria-label="Tue 24 Nov 19:00, view only">
        <x-section-heading number="02" overline="Tue 24 Nov · 19:00 · View only" />
        <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-2 col-xl-7 opacity-75 mb-5">
            @foreach ($courts as $court)
                <div class="col">
                    <x-slot-cell :state="$court[1]" time="19:00" :label="$court[0]" disabled />
                </div>
            @endforeach
        </div>
        <p class="d-flex align-items-center gap-2 text-body-secondary mb-0">
            <i class="bi bi-lock" aria-hidden="true"></i> Booking buttons unlock automatically.
        </p>
    </section>
@endsection
