{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.07 Payment history --}}
@extends('layouts.member')

@section('title', 'Payments')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong's payments this year
    $stats = [
        ['number' => '14', 'label' => 'payments', 'colour' => ''],
        ['number' => 'RM134.50', 'label' => 'refunded', 'colour' => 'text-info'],
        ['number' => '1', 'label' => 'unpaid share', 'colour' => 'text-warning'],
        ['number' => '1', 'label' => 'failed', 'colour' => 'text-danger'],
    ];

    $filters = ['All', 'Bookings', 'Split shares', 'Events', 'Refunds'];

    // month => rows. 'badge' = <x-status-badge> type, 'badgeLabel' = optional custom text
    $months = [
        'November 2026' => [
            ['date' => '23 Nov', 'title' => 'Badminton Court 3 · BK-2611-05102', 'sub' => 'FPX · Maybank2u', 'badge' => 'paid', 'badgeLabel' => null, 'amount' => 'RM17.90', 'amountColour' => '', 'action' => 'Receipt', 'route' => 'payment.success'],
            ['date' => '23 Nov', 'title' => 'Split share · Badminton Court 1', 'sub' => 'Requested by Chong Mei Ling', 'badge' => 'unpaid', 'badgeLabel' => null, 'amount' => 'RM4.48', 'amountColour' => '', 'action' => 'Pay', 'route' => 'payment.split-status'],
            ['date' => '14 Nov', 'title' => 'Pickleball Court 2 + 2 paddles', 'sub' => 'Visa 4421', 'badge' => 'paid', 'badgeLabel' => null, 'amount' => 'RM28.62', 'amountColour' => '', 'action' => 'Receipt', 'route' => 'payment.success'],
            ['date' => '12 Nov', 'title' => 'Futsal Court 1 · Tarcian Run closure', 'sub' => 'Visa 4421', 'badge' => 'refunded', 'badgeLabel' => null, 'amount' => 'RM134.50', 'amountColour' => 'text-info', 'action' => 'Details', 'route' => 'payment.success'],
            ['date' => '2 Nov', 'title' => 'Swimming Pool · guest Grace Wong', 'sub' => 'Touch \'n Go', 'badge' => 'paid', 'badgeLabel' => null, 'amount' => 'RM7.30', 'amountColour' => '', 'action' => 'Receipt', 'route' => 'payment.success'],
        ],
        'October 2026' => [
            ['date' => '28 Oct', 'title' => 'Tennis Court 1 · cancelled after cut-off', 'sub' => 'FPX · CIMB', 'badge' => 'pending', 'badgeLabel' => 'Paid · no refund', 'amount' => 'RM55.00', 'amountColour' => '', 'action' => 'Refund?', 'route' => 'payment.refund-request'],
            ['date' => '20 Oct', 'title' => 'Badminton Court 2 · payment failed', 'sub' => 'FPX · RHB', 'badge' => 'failed', 'badgeLabel' => null, 'amount' => 'RM17.90', 'amountColour' => '', 'action' => 'Retry', 'route' => 'payment.checkout'],
        ],
    ];
@endphp

@section('content')
    <x-page-header number="01" overline="Payments" title="RM1,284.60 this year.">
        <p class="text-body-secondary w-100 mb-0">Every payment, share and refund on your account.</p>
        {{-- TODO backend: download the list as a CSV file --}}
        <a href="#" class="btn btn-secondary btn-sm">Export CSV</a>
    </x-page-header>

    {{-- Scoreboard --}}
    <div class="m4-score-grid mb-5">
        @foreach ($stats as $stat)
            <div>
                <span class="score-num d-block {{ $stat['colour'] }}">{{ $stat['number'] }}</span>
                <small>{{ $stat['label'] }}</small>
            </div>
        @endforeach
    </div>

    {{-- Filter chips (visual only in the prototype) --}}
    <div class="d-flex flex-wrap gap-2 mb-5" role="group" aria-label="Filter payments">
        @foreach ($filters as $filter)
            <button type="button" class="btn btn-sm chip {{ $loop->first ? 'active' : '' }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $filter }}</button>
        @endforeach
    </div>

    @foreach ($months as $month => $rows)
        <section class="mb-5" aria-labelledby="month-{{ $loop->index }}">
            <h2 id="month-{{ $loop->index }}" class="overline text-primary mb-2">{{ $month }}</h2>
            @foreach ($rows as $row)
                {{-- Phones: date + title on one line, status / amount / action on the next --}}
                <div class="py-4 border-bottom"><div class="row align-items-center gx-3 gy-2">
                    <div class="col-3 col-md-2 font-monospace text-uppercase text-body-secondary">{{ $row['date'] }}</div>
                    <div class="col-9 col-md-5">
                        <span class="d-block fw-medium">{{ $row['title'] }}</span>
                        <small class="text-body-secondary">{{ $row['sub'] }}</small>
                    </div>
                    <div class="col-auto col-md-2 text-md-end"><x-status-badge :type="$row['badge']" :label="$row['badgeLabel']" /></div>
                    <div class="col col-md-2 text-end font-monospace {{ $row['amountColour'] }}">{{ $row['amount'] }}</div>
                    <div class="col-auto col-md-1 text-end"><a href="{{ route($row['route']) }}" class="fw-medium text-decoration-none">{{ $row['action'] }}</a></div>
                </div></div>
            @endforeach
        </section>
    @endforeach
@endsection
