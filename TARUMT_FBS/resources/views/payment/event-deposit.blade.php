{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.06 Event payment: deposit and balance --}}
@extends('layouts.member')

@section('title', 'Event payment')

@php
    // Dummy data: Aisyah Rahman's approved event request (Football Field, club rate)
    // Steps: 'current' = the one to pay now (lime number, amber due line)
    $steps = [
        [
            'num' => '01', 'title' => '50% reservation deposit', 'due' => 'Due Mon 7 Dec · 14 days after approval',
            'text' => 'Pay this to keep the date. If it\'s late, the request is cancelled.',
            'amount' => 'RM450.00', 'pill' => 'warning', 'pillText' => 'Due in 14 days', 'current' => true,
        ],
        [
            'num' => '02', 'title' => 'Balance', 'due' => 'Due Sat 12 Dec · 7 days before',
            'text' => 'We remind you 3 days and 1 day before each deadline.',
            'amount' => 'RM450.00', 'pill' => 'neutral', 'pillText' => 'Not yet due', 'current' => false,
        ],
        [
            'num' => '03', 'title' => 'Event day', 'due' => 'Sat 19 Dec · Check in by 07:45',
            'text' => null,
            'amount' => 'RM0.00', 'pill' => 'neutral', 'pillText' => 'Upcoming', 'current' => false,
        ],
    ];

    $summary = [
        ['label' => 'Football Field · club rate', 'amount' => 'RM849.06', 'colour' => ''],
        ['label' => 'SST 6%', 'amount' => 'RM50.94', 'colour' => ''],
        ['label' => 'Platform fee', 'amount' => 'WAIVED', 'colour' => 'text-success'],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- Left: the three payment steps --}}
        <section class="col-lg-7 col-xl-8" aria-labelledby="event-title">
            <x-section-heading number="01" overline="EV-2611-0042 · Approved Mon 23 Nov" />
            <h1 id="event-title" class="display-3 mb-2">Futsal Cup 2026</h1>
            <p class="text-body-secondary mb-4 mb-md-5">Football Field · Sat 19 Dec, 08:00-18:00</p>

            <ol class="list-unstyled mb-0">
                @foreach ($steps as $step)
                    <li class="py-4 border-bottom"><div class="row gx-3 gy-2">
                        <div class="col-auto">
                            <span class="avatar font-monospace {{ $step['current'] ? 'bg-primary text-dark' : 'bg-body-secondary text-body-secondary' }}">{{ $step['num'] }}</span>
                        </div>
                        <div class="col">
                            <h2 class="h3 fw-medium mb-1">{{ $step['title'] }}</h2>
                            <p class="font-monospace text-uppercase small mb-2 {{ $step['current'] ? 'text-warning' : 'text-body-secondary' }}">{{ $step['due'] }}</p>
                            @if ($step['text'])
                                <p class="small text-body-secondary mb-0">{{ $step['text'] }}</p>
                            @endif
                            @if ($step['current'])
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <a href="{{ route('payment.gateway') }}" class="btn btn-primary">Pay deposit {{ $step['amount'] }}</a>
                                    <a href="{{ route('payment.split-pick') }}" class="btn btn-secondary">Split with committee</a>
                                </div>
                            @endif
                        </div>
                        {{-- Amount + status: under the text on phones, on the right from 768px --}}
                        <div class="col-12 col-md-auto d-flex flex-md-column flex-xl-row align-items-center align-items-md-end align-items-xl-start gap-2 ps-5 ps-md-2">
                            <span class="display-6">{{ $step['amount'] }}</span>
                            <span class="pill pill-dot pill-{{ $step['pill'] }} mt-xl-2">{{ $step['pillText'] }}</span>
                        </div>
                    </div></li>
                @endforeach
            </ol>
        </section>

        {{-- Right: summary --}}
        <aside class="col-lg-5 col-xl-4" aria-label="Summary">
            <x-section-heading number="02" overline="Summary" />
            <dl class="mb-4">
                @foreach ($summary as $line)
                    <div class="d-flex justify-content-between gap-3 py-3 border-bottom small">
                        <dt class="fw-normal text-body-secondary">{{ $line['label'] }}</dt>
                        <dd class="font-monospace fw-medium mb-0 {{ $line['colour'] }}">{{ $line['amount'] }}</dd>
                    </div>
                @endforeach
                <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                    <dt class="fw-normal text-body-secondary small">Event total</dt>
                    <dd class="display-6 mb-0">RM900.00</dd>
                </div>
                {{-- flex-row-reverse: label on the right, big number on the left --}}
                <div class="d-flex flex-row-reverse justify-content-between align-items-center gap-3 py-3 border-bottom">
                    <dt class="fw-normal text-end"><span class="d-block">left to pay</span><small class="text-body-secondary">RM0.00 paid</small></dt>
                    <dd class="display-6 mb-0">RM900.00</dd>
                </div>
            </dl>

            <div class="alert alert-warning d-flex gap-3 mb-0">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div>
                    <p class="fw-medium mb-1">Cancel by Sat 5 Dec for 50% back</p>
                    <p class="text-body mb-0">After that the deposit is kept.</p>
                </div>
            </div>
        </aside>
    </div>
@endsection
