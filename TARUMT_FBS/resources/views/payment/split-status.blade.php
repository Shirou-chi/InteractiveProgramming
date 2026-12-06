{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.05 Split payment: status and pay my share --}}
@extends('layouts.member')

@section('title', 'Your share')

@php
    // Dummy data: Aisyah Rahman sees the split Chong Mei Ling made for Badminton Court 1 (RM17.90 / 4)
    $players = [
        ['initials' => 'CM', 'name' => 'Chong Mei Ling', 'role' => 'alumni', 'sub' => 'Booker · paid Mon 14:02', 'share' => 'RM4.48', 'status' => 'paid'],
        ['initials' => 'LW', 'name' => 'Lim Wei Jie', 'role' => 'student', 'sub' => 'Paid Mon 15:40', 'share' => 'RM4.48', 'status' => 'paid'],
        ['initials' => 'AR', 'name' => 'Aisyah Rahman (you)', 'role' => 'student', 'sub' => 'Request sent Mon 14:02', 'share' => 'RM4.48', 'status' => 'unpaid'],
        ['initials' => 'TJ', 'name' => 'Tan Jia Wei', 'role' => 'student', 'sub' => 'Reminder sent 2 h ago', 'share' => 'RM4.46', 'status' => 'unpaid'],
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
    {{-- Page header: whose split this is and the deadline --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Pay your share: Badminton Court 1</h1>
        <p class="text-body-secondary mb-0">Tue 24 Nov, 20:00 · Chong Mei Ling added you · <span class="text-warning">due Tue 12:00, 17 h left</span></p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: how much of the bill is paid, and by whom. Both cards are h-100, so they share a top and bottom edge. --}}
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="who-title">
                <div class="card-body">
                    <h2 id="who-title" class="h3 mb-3">Who has paid</h2>
                    <div class="money-row mb-2">
                        <span class="text-body-secondary">RM8.96 of RM17.90 paid</span>
                        <span class="small text-body-secondary">2 of 4 shares</span>
                    </div>
                    {{-- 2 of 4 shares paid = half the bar --}}
                    <div class="progress m4-progress-thin mb-2" role="progressbar" aria-label="Amount paid" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar w-50"></div>
                    </div>

                    {{-- Each row: player | share with its status under it. .money-row keeps every share on one right edge. --}}
                    <ul class="list-unstyled mb-0">
                        @foreach ($players as $player)
                            <li class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <span class="d-flex align-items-center gap-3">
                                    <span class="avatar">{{ $player['initials'] }}</span>
                                    <span>
                                        <span class="d-flex flex-wrap align-items-center gap-2"><span class="fw-medium">{{ $player['name'] }}</span> <x-status-badge :type="$player['role']" /></span>
                                        <small class="d-block text-body-secondary">{{ $player['sub'] }}</small>
                                    </span>
                                </span>
                                <span class="text-end">
                                    <span class="money-row-amount d-block mb-1">{{ $player['share'] }}</span>
                                    <x-status-badge :type="$player['status']" />
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>If someone doesn't pay: at 12:00 Chong Mei Ling pays any unpaid share and the booking is confirmed. Unpaid players are removed.</span>
                </div>
            </section>
        </div>

        {{-- Right: pay my share (same Summary pattern as 4.06). Pay button pinned in the card footer. --}}
        <div class="col-lg-5">
            {{-- Prototype: the form only moves to the gateway screen --}}
            <form action="{{ route('payment.gateway') }}" method="get" class="card h-100" aria-labelledby="share-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="share-title" class="h3 mb-3">Your share</h2>
                    <dl class="mb-3">
                        @foreach ($myShare as $line)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">{{ $line['label'] }}</dt>
                                <dd class="money-row-amount mb-0">{{ $line['amount'] }}</dd>
                            </div>
                        @endforeach
                        <div class="money-row pt-3 mt-2 border-top">
                            <dt class="fw-semibold">You pay</dt>
                            <dd class="money-row-amount fs-3 mb-0">RM4.48</dd>
                        </div>
                    </dl>
                    <x-dropdown label="Pay with" name="method" id="pay-with" :options="$payMethods" class="mt-auto" />
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary flex-grow-1">Pay my share RM4.48</button>
                    <a href="{{ route('payment.history') }}" class="btn btn-secondary">Decline and leave</a>
                </div>
            </form>
        </div>
    </div>
@endsection
