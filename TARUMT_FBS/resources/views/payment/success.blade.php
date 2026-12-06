{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.03 Payment success and PDF receipt --}}
@extends('layouts.member')

@section('title', 'Paid')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong's receipt for Badminton Court 3 (from 4.01 / 4.02)
    $bookingCode = 'BK-2611-05102';
    $booking = [
        ['When', 'Mon 30 Nov, 19:00-20:00'],
        ['Where', 'Badminton Court 3 · Sports Complex'],
        ['Check in', '18:45-19:15 at the counter'],
        ['Free cancel until', '17:00 on Mon 30 Nov'],
    ];
    $receipt = [
        'number' => 'RC-2611-00731',
        // Who / when lines (text), then the price lines (amounts)
        'info' => [
            ['label' => 'Date', 'value' => '23 Nov 2026, 21:34'],
            ['label' => 'Billed to', 'value' => 'Daniel Wong · A19-04432'],
            ['label' => 'Booking', 'value' => $bookingCode],
        ],
        'lines' => [
            ['label' => 'Badminton Court 3 · 30 Nov 19:00', 'amount' => 'RM15.00'],
            ['label' => 'SST 6%', 'amount' => 'RM0.90'],
            ['label' => 'Platform fee', 'amount' => 'RM2.00'],
        ],
        'total' => 'RM17.90',
        'paidWith' => 'FPX · Maybank2u · PAY-2611-88213',
    ];
@endphp

@section('content')
    {{-- Page header: the good news + the one main action --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Paid. Court 3 is yours.</h1>
            <p class="text-body-secondary mb-0">Mon 30 Nov, 19:00-20:00. QR ticket and receipt sent to daniel.wong88@gmail.com.</p>
        </div>
        {{-- The QR and booking code are on this page (left card), so the main action is saving the date --}}
        <a href="#" class="btn btn-primary"><i class="bi bi-calendar-plus me-2" aria-hidden="true"></i>Add to calendar</a>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the booking. Both cards are h-100, so they share a top and bottom edge from 992 px. --}}
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="booking-title">
                <div class="card-body">
                    <h2 id="booking-title" class="h3 mb-3">Your booking</h2>
                    <div class="d-flex align-items-center gap-3">
                        {{-- TODO backend: swap the icon for a real QR image of the booking code --}}
                        <i class="bi bi-qr-code bg-white text-black rounded-3 p-2 display-3 lh-1" role="img" aria-label="QR code for {{ $bookingCode }}"></i>
                        <div>
                            <p class="font-monospace mb-1">{{ $bookingCode }}</p>
                            <x-status-badge type="confirmed" />
                        </div>
                    </div>
                    <dl class="row g-0 mt-3 mb-0">
                        @foreach ($booking as $detail)
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">{{ $detail[0] }}</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $detail[1] }}</dd>
                        @endforeach
                    </dl>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <a href="{{ route('booking.post-spare') }}" class="btn btn-secondary"><i class="bi bi-people me-2" aria-hidden="true"></i>Post spare places</a>
                </div>
            </section>
        </div>

        {{-- Right: PDF receipt preview (light "paper"). Price lines use .money-row so the amounts line up. --}}
        <div class="col-lg-5">
            <section class="card h-100 bg-light text-dark border-0" aria-label="Receipt preview">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <span class="d-flex align-items-center gap-2"><span class="brand-mark">T</span>TAR UMT</span>
                        <span class="text-end">
                            <span class="small d-block">Official receipt</span>
                            <span class="font-monospace small">{{ $receipt['number'] }}</span>
                        </span>
                    </div>
                    <dl class="small mb-0 flex-grow-1 d-flex flex-column">
                        @foreach ($receipt['info'] as $row)
                            <div class="money-row py-2 border-bottom border-dark border-opacity-10">
                                <dt class="fw-normal">{{ $row['label'] }}</dt>
                                <dd class="text-end mb-0">{{ $row['value'] }}</dd>
                            </div>
                        @endforeach
                        @foreach ($receipt['lines'] as $line)
                            <div class="money-row py-2 border-bottom border-dark border-opacity-10">
                                <dt class="fw-normal">{{ $line['label'] }}</dt>
                                <dd class="money-row-amount mb-0">{{ $line['amount'] }}</dd>
                            </div>
                        @endforeach
                        <div class="money-row pt-3 mt-auto">
                            <dt class="fw-semibold fs-6">Total paid</dt>
                            <dd class="money-row-amount fs-3 mb-0">{{ $receipt['total'] }}</dd>
                        </div>
                    </dl>
                    <p class="font-monospace small mt-3 mb-0">{{ $receipt['paidWith'] }}</p>
                </div>
                <div class="card-footer bg-transparent border-dark border-opacity-10 px-4 py-3">
                    {{-- TODO backend: link to the real PDF receipt --}}
                    <a href="#" class="btn btn-outline-dark w-100"><i class="bi bi-download me-2" aria-hidden="true"></i>Download PDF</a>
                    <p class="small mt-2 mb-0">TAR UMT, Jalan Genting Kelang, 53300 KL · sample SST No.</p>
                </div>
            </section>
        </div>
    </div>
@endsection
