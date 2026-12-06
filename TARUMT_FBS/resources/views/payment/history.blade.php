{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.07 Payment history --}}
@extends('layouts.member')

@section('title', 'Payments')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong's payments this year
    $filters = ['All', 'Bookings', 'Split shares', 'Events', 'Refunds'];

    // month => rows. 'badge' = <x-status-badge> type, 'badgeLabel' = optional custom text
    $months = [
        'November 2026' => [
            ['date' => '23 Nov', 'title' => 'Badminton Court 3', 'sub' => 'FPX · Maybank2u', 'badge' => 'paid', 'badgeLabel' => null, 'amount' => 'RM17.90', 'action' => 'Receipt', 'route' => 'payment.success'],
            ['date' => '23 Nov', 'title' => 'Split share · Badminton Court 1', 'sub' => 'Requested by Chong Mei Ling', 'badge' => 'unpaid', 'badgeLabel' => null, 'amount' => 'RM4.48', 'action' => 'Pay', 'route' => 'payment.split-status'],
            ['date' => '14 Nov', 'title' => 'Pickleball Court 2 + 2 paddles', 'sub' => 'Visa 4421', 'badge' => 'paid', 'badgeLabel' => null, 'amount' => 'RM28.62', 'action' => 'Receipt', 'route' => 'payment.success'],
            ['date' => '12 Nov', 'title' => 'Futsal Court 1 · Tarcian Run closure', 'sub' => 'Visa 4421', 'badge' => 'refunded', 'badgeLabel' => null, 'amount' => 'RM134.50', 'action' => 'Details', 'route' => 'payment.success'],
            ['date' => '2 Nov', 'title' => 'Swimming Pool · guest Grace Wong', 'sub' => 'Touch \'n Go', 'badge' => 'paid', 'badgeLabel' => null, 'amount' => 'RM7.30', 'action' => 'Receipt', 'route' => 'payment.success'],
        ],
        'October 2026' => [
            ['date' => '28 Oct', 'title' => 'Tennis Court 1 · cancelled after cut-off', 'sub' => 'FPX · CIMB', 'badge' => 'pending', 'badgeLabel' => 'No refund', 'amount' => 'RM55.00', 'action' => 'Ask for a refund', 'route' => 'payment.refund-request'],
            ['date' => '20 Oct', 'title' => 'Badminton Court 2 · payment failed', 'sub' => 'FPX · RHB', 'badge' => 'failed', 'badgeLabel' => null, 'amount' => 'RM17.90', 'action' => 'Retry', 'route' => 'payment.checkout'],
        ],
    ];
@endphp

@section('content')
    {{-- Page header: title + one-line lead, CSV export on the right --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Payments</h1>
            <p class="text-body-secondary mb-0">RM1,284.60 paid this year. Every payment, share and refund on your account.</p>
        </div>
        {{-- TODO backend: download the list as a CSV file --}}
        <a href="#" class="btn btn-secondary">Export CSV</a>
    </header>

    {{-- The one thing to do: the unpaid split share --}}
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-3 mb-4">
        <i class="bi bi-credit-card fs-5" aria-hidden="true"></i>
        <span class="flex-grow-1 text-body">Your RM4.48 share for Badminton Court 1 is due Tue 12:00.</span>
        <a href="{{ route('payment.split-status') }}" class="btn btn-primary">Pay RM4.48</a>
    </div>

    {{-- Filter chips (radio buttons). Prototype: they don't filter the list yet. --}}
    <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter payments">
        @foreach ($filters as $filter)
            <input type="radio" class="btn-check" name="filter" id="filter-{{ $loop->index }}" @checked($loop->first)>
            <label class="btn btn-sm chip" for="filter-{{ $loop->index }}">{{ $filter }}</label>
        @endforeach
    </div>

    {{-- One card per month. Each row: payment | amount | status (.money-row-3), so the amounts line up. --}}
    <div class="d-flex flex-column gap-4">
        @foreach ($months as $month => $rows)
            <section class="card" aria-labelledby="month-{{ $loop->index }}">
                <div class="card-body">
                    <h2 id="month-{{ $loop->index }}" class="h3 mb-2">{{ $month }}</h2>
                    @foreach ($rows as $row)
                        <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div>
                                <span class="d-block fw-medium">{{ $row['title'] }}</span>
                                <small class="text-body-secondary">
                                    <span class="font-monospace">{{ $row['date'] }}</span> · {{ $row['sub'] }} ·
                                    <a href="{{ route($row['route']) }}" class="fw-medium text-body">{{ $row['action'] }}</a>
                                </small>
                            </div>
                            <span class="money-row-amount">{{ $row['amount'] }}</span>
                            <x-status-badge :type="$row['badge']" :label="$row['badgeLabel']" />
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection
