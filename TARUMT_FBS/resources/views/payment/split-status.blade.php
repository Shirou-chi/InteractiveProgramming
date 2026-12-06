{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.05 Split payment: status and pay my share --}}
@extends('layouts.member')

@section('title', 'Your share')

@php
    // Dummy data: Aisyah Rahman sees the split Chong Mei Ling made for Badminton Court 1 (RM17.90 / 4)
    $players = [
        ['initials' => 'CM', 'name' => 'Chong Mei Ling', 'role' => 'alumni', 'sub' => 'Booker · paid Mon 14:02', 'share' => '4.48', 'status' => 'paid'],
        ['initials' => 'LW', 'name' => 'Lim Wei Jie', 'role' => 'student', 'sub' => 'Paid Mon 15:40', 'share' => '4.48', 'status' => 'paid'],
        ['initials' => 'AR', 'name' => 'Aisyah Rahman (you)', 'role' => 'student', 'sub' => 'Request sent Mon 14:02', 'share' => '4.48', 'status' => 'unpaid'],
        ['initials' => 'TJ', 'name' => 'Tan Jia Wei', 'role' => 'student', 'sub' => 'Reminder sent 2 h ago', 'share' => '4.46', 'status' => 'unpaid'],
    ];

    // My share broken down (court RM15.00, SST RM0.90, fee RM2.00, each divided by 4)
    $myShare = [
        ['label' => '¼ of court (RM15.00)', 'amount' => 'RM3.75'],
        ['label' => '¼ of SST 6%', 'amount' => 'RM0.23'],
        ['label' => '¼ of platform fee', 'amount' => 'RM0.50'],
    ];
    $payMethods = ['FPX · Maybank2u', 'Card · Visa 4421', 'E-wallet · Touch \'n Go'];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- Left: how much of the bill is paid, and by whom --}}
        <section class="col-lg-7 col-xl-8" aria-labelledby="split-title">
            <x-section-heading number="01" overline="Chong Mei Ling added you" />
            <h1 id="split-title" class="h2 mb-3">Badminton Court 1 · Tue 24 Nov · 20:00</h1>

            <div class="d-flex flex-wrap align-items-end column-gap-3 mb-4">
                <span class="display-1">RM8.96</span>
                <span class="pb-2">
                    <span class="d-block fs-4 text-body-secondary">of RM17.90 paid</span>
                    <span class="font-monospace text-uppercase text-warning">Due Tue 12:00 · 17 h left</span>
                </span>
            </div>

            {{-- 2 of 4 shares paid = half the bar --}}
            <div class="progress m4-progress-thin mb-3" role="progressbar" aria-label="Amount paid" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar w-50"></div>
            </div>

            <ul class="list-unstyled mb-4">
                @foreach ($players as $player)
                    <li class="d-flex align-items-center gap-3 py-3 border-bottom">
                        <span class="avatar">{{ $player['initials'] }}</span>
                        <span class="flex-grow-1">
                            <span class="d-flex flex-wrap align-items-center gap-2"><span class="fw-medium">{{ $player['name'] }}</span> <x-status-badge :type="$player['role']" /></span>
                            <small class="d-block text-body-secondary">{{ $player['sub'] }}</small>
                        </span>
                        <span class="d-flex flex-column flex-md-row align-items-end align-items-md-center gap-md-3">
                            <span class="fs-1 font-heading fw-bold">{{ $player['share'] }}</span>
                            <x-status-badge :type="$player['status']" />
                        </span>
                    </li>
                @endforeach
            </ul>

            <div class="alert alert-info d-flex gap-3 mb-0">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <div>
                    <p class="fw-medium mb-1">If someone doesn't pay</p>
                    <p class="text-body mb-0">At 12:00 Chong Mei Ling pays any unpaid share and the booking is confirmed. Unpaid players are removed.</p>
                </div>
            </div>
        </section>

        {{-- Right: pay my share --}}
        <aside class="col-lg-5 col-xl-4" aria-label="Your share">
            <x-section-heading number="02" overline="Your share" />
            {{-- Prototype: the form only moves to the gateway screen --}}
            <form action="{{ route('payment.gateway') }}" method="get" class="card shadow">
                <div class="card-body">
                    <p class="overline mb-1">You pay</p>
                    <p class="display-3 mb-3">RM4.48</p>
                    @foreach ($myShare as $line)
                        <div class="d-flex justify-content-between gap-3 py-2 border-bottom small">
                            <span class="text-body-secondary">{{ $line['label'] }}</span>
                            <span class="font-monospace fw-medium">{{ $line['amount'] }}</span>
                        </div>
                    @endforeach

                    <label for="pay-with" class="form-label mt-4">Pay with</label>
                    <select id="pay-with" name="method" class="form-select mb-3">
                        @foreach ($payMethods as $method)
                            <option>{{ $method }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary w-100 mb-2">Pay my share</button>
                    <a href="{{ route('payment.history') }}" class="btn btn-link w-100 text-decoration-none">Decline and leave</a>
                </div>
            </form>
        </aside>
    </div>
@endsection
