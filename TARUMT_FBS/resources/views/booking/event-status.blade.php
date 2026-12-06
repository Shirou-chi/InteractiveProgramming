{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.10 Event request status --}}
@extends('layouts.member')

@section('title', 'Event requests')

@php
    // Dummy data: Aisyah Rahman's three event requests, one of each status
    $filters = ['All · 3', 'Pending', 'Approved', 'Rejected'];
@endphp

@section('content')
    <x-page-header number="01" overline="Event requests" title="Decisions, not email threads.">
        <p class="text-body-secondary w-100 mb-0">Pending requests wait for the Sports Office. Approved ones show what to pay and when.</p>
        <a href="{{ route('booking.event-request') }}" class="btn btn-primary btn-sm">New request</a>
    </x-page-header>

    {{-- Filter chips. Prototype: they don't filter yet. --}}
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter requests">
        @foreach ($filters as $filter)
            <a href="{{ route('booking.event-status') }}" class="btn btn-sm rounded-pill {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}"
               @if ($loop->first) aria-current="page" @endif>{{ $filter }}</a>
        @endforeach
    </nav>

    {{-- Approved --}}
    <article class="py-5 border-bottom">
        <div class="d-flex flex-wrap align-items-end gap-3 mb-3">
            <div class="me-auto">
                <p class="font-monospace text-uppercase text-body-secondary mb-1">Sat 19 Dec</p>
                <h2 class="mb-1">Inter-faculty Futsal Cup 2026</h2>
                <p class="text-body-secondary mb-0">Football Field · 08:00-18:00</p>
            </div>
            <x-status-badge type="confirmed" label="Approved" />
        </div>
        <div class="score-cols mb-3">
            <div>
                <div>Deposit · RM450.00</div>
                <small class="text-warning">Due Mon 7 Dec</small>
            </div>
            <div>
                <div>Balance · RM450.00</div>
                <small class="text-body-secondary">Due Sat 12 Dec</small>
            </div>
            <div>
                <div>Note from Nurul Huda</div>
                <small class="text-body-secondary">Tents from the Sports Office store. Lights off at 18:00.</small>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('payment.event-deposit') }}" class="btn btn-primary">Pay deposit RM450.00</a>
            <a href="#" class="btn btn-secondary">Approval letter</a>
        </div>
    </article>

    {{-- Pending --}}
    <article class="py-5 border-bottom">
        <div class="d-flex flex-wrap align-items-end gap-3 mb-3">
            <div class="me-auto">
                <p class="font-monospace text-uppercase text-body-secondary mb-1">Sat 12 Dec</p>
                <h2 class="mb-1">FOCS Badminton Club day</h2>
                <p class="text-body-secondary mb-0">Badminton Hall · all 5 courts · 09:00-12:00</p>
            </div>
            <x-status-badge type="pending" />
        </div>
        <p class="d-flex gap-2 text-body-secondary">
            <i class="bi bi-clock" aria-hidden="true"></i> Sent Mon 23 Nov, 10:14. Replies usually take 3 working days.
        </p>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('booking.event-request') }}" class="btn btn-secondary">Edit</a>
            <button type="button" class="btn btn-link fw-semibold text-decoration-none">Withdraw</button>
        </div>
    </article>

    {{-- Rejected --}}
    <article class="py-5 border-bottom">
        <div class="d-flex flex-wrap align-items-end gap-3 mb-3">
            <div class="me-auto">
                <p class="font-monospace text-uppercase text-body-secondary mb-1">Fri 27 Nov</p>
                <h2 class="mb-1">Night run training</h2>
                <p class="text-body-secondary mb-0">Track · 20:00-22:00</p>
            </div>
            <x-status-badge type="failed" label="Rejected" />
        </div>
        <blockquote class="border-start border-2 border-danger ps-3 col-lg-7 mb-3">
            <p class="overline text-danger mb-1">Reason from Sports Office</p>
            <p class="fs-5 mb-0">The track closes at 21:00 and has no lights after that. Try 18:00-20:00 on the same day.</p>
        </blockquote>
        <a href="{{ route('booking.event-request') }}" class="btn btn-secondary">Request 18:00-20:00 instead</a>
    </article>
@endsection
