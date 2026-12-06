{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.03 Payment success and PDF receipt --}}
@extends('layouts.member')

@section('title', 'Paid')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong's receipt for Badminton Court 3 (from 4.01 / 4.02)
    $bookingCode = 'BK-2611-05102';
    $receipt = [
        'number' => 'RC-2611-00731',
        'rows' => [
            ['label' => 'Date', 'value' => '23 Nov 2026, 18:44'],
            ['label' => 'Billed to', 'value' => 'Daniel Wong · A19-04432'],
            ['label' => 'Booking', 'value' => $bookingCode],
            ['label' => 'Badminton Court 3 · 30 Nov 19:00', 'value' => 'RM15.00'],
            ['label' => 'SST 6%', 'value' => 'RM0.90'],
            ['label' => 'Platform fee', 'value' => 'RM2.00'],
        ],
        'total' => 'RM17.90',
        'paidWith' => 'FPX · Maybank2u · PAY-2611-88213',
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- Left: confirmation --}}
        <section class="col-lg-7 col-xl-8" aria-labelledby="paid-title">
            <x-section-heading number="01" overline="Paid" />
            <h1 id="paid-title" class="display-1 mb-4">Court 3<br>is yours.</h1>
            <p class="text-body-secondary col-xl-8 mb-4">Mon 30 Nov, 19:00-20:00. QR ticket and receipt sent to daniel.wong88@gmail.com.</p>

            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="{{ route('booking.ticket') }}" class="btn btn-primary">Show QR ticket</a>
                {{-- TODO backend: link to the real PDF receipt --}}
                <a href="#" class="btn btn-secondary">Download PDF</a>
                <a href="#" class="btn btn-link text-decoration-none">Add to calendar</a>
            </div>

            {{-- Mini ticket --}}
            <div class="card mb-4">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    {{-- TODO backend: swap the icon for a real QR image of the booking code --}}
                    <i class="bi bi-qr-code bg-white text-black rounded-3 p-2 display-3 lh-1" role="img" aria-label="QR code for {{ $bookingCode }}"></i>
                    <div>
                        <p class="font-monospace mb-1">{{ $bookingCode }}</p>
                        <x-status-badge type="confirmed" class="mb-1" />
                        <p class="small text-body-secondary mb-0">Check in 18:45-19:15 · Sports Complex counter</p>
                    </div>
                </div>
            </div>

            <a href="{{ route('booking.post-spare') }}" class="small"><i class="bi bi-people me-2" aria-hidden="true"></i>Spare places? Post an open match</a>
        </section>

        {{-- Right: PDF receipt preview (light "paper") --}}
        <aside class="col-lg-5 col-xl-4" aria-label="Receipt preview">
            <div class="bg-light text-dark rounded-3 shadow p-4">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <span class="d-flex align-items-center gap-2"><span class="brand-mark">T</span>TAR UMT</span>
                    <span class="text-end">
                        <span class="overline text-dark text-opacity-75 d-block">Official receipt</span>
                        <span class="font-monospace small">{{ $receipt['number'] }}</span>
                    </span>
                </div>
                <dl class="small mb-0">
                    @foreach ($receipt['rows'] as $row)
                        <div class="d-flex justify-content-between gap-3 py-2 border-bottom border-dark border-opacity-10">
                            <dt class="fw-normal text-dark text-opacity-75">{{ $row['label'] }}</dt>
                            <dd class="font-monospace text-end mb-0">{{ $row['value'] }}</dd>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-between align-items-end gap-3 pt-3">
                        <dt class="fw-medium">Total paid</dt>
                        <dd class="h2 text-dark mb-0">{{ $receipt['total'] }}</dd>
                    </div>
                </dl>
                <p class="font-monospace small text-dark text-opacity-75 mt-3 mb-2">{{ $receipt['paidWith'] }}</p>
                <p class="small text-dark text-opacity-75 mb-0">TAR UMT, Jalan Genting Kelang, 53300 KL · sample SST No.</p>
            </div>
        </aside>
    </div>
@endsection
