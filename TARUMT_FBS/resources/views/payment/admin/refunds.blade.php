{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.10 Refunds --}}
@extends('layouts.admin')

@section('title', 'Refunds')

@php
    // Dummy data: this month's refund numbers (shown under "More details")
    $stats = [
        ['label' => 'Auto-refunded this month', 'value' => 'RM3,812.40'],
        ['label' => 'Approved requests', 'value' => 'RM466.00'],
        ['label' => 'Average time to refund', 'value' => '1.6 days'],
    ];

    // Refund requests outside the automatic rules. The first one is open on the right.
    $waiting = [
        ['name' => 'Daniel Wong', 'what' => 'Tennis Court 1 · 28 Oct', 'amount' => 'RM55.00'],
        ['name' => 'Rajesh Kumar', 'what' => 'Futsal Court · 14 Nov', 'amount' => 'RM159.00'],
        ['name' => 'Nur Izzati', 'what' => 'Gym guest pass · 20 Nov', 'amount' => 'RM5.30'],
        ['name' => 'Kevin Lau', 'what' => 'Squash Court 2 · 21 Nov', 'amount' => 'RM12.60'],
    ];

    $details = [
        ['label' => 'Receipt', 'value' => 'RC-2610-00544'],
        ['label' => 'Booking', 'value' => 'Tennis Court 1 · 28 Oct 09:00'],
        ['label' => 'Paid with', 'value' => 'FPX · CIMB'],
        ['label' => 'Cancelled', 'value' => '08:55, after the cut-off'],
    ];
@endphp

@section('content')
    {{-- Page header: title + one-line lead, CSV export on the right --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Refunds</h1>
            <p class="text-body-secondary mb-0">4 requests waiting. Rule-based refunds run on their own; only requests outside the rules wait here.</p>
        </div>
        {{-- TODO backend: download the list as a CSV file --}}
        <a href="#" class="btn btn-secondary">Export CSV</a>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: waiting list. Both cards are h-100, so they share a top and bottom edge from 992 px. --}}
        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="waiting-title">
                <div class="card-body">
                    <h2 id="waiting-title" class="h3 mb-3">Waiting</h2>
                    {{-- Each row: who + what | amount (.money-row). The open one is marked lime (selected). --}}
                    <div class="list-group list-group-flush">
                        @foreach ($waiting as $request)
                            <a href="#" class="list-group-item list-group-item-action money-row text-body py-3 {{ $loop->first ? 'border border-primary rounded-3 bg-body-secondary' : 'bg-transparent' }}"
                               @if ($loop->first) aria-current="true" @endif>
                                <span>
                                    <span class="d-block fw-medium">{{ $request['name'] }}</span>
                                    <small class="text-body-secondary">{{ $request['what'] }}</small>
                                </span>
                                <span class="money-row-amount">{{ $request['amount'] }}</span>
                            </a>
                        @endforeach
                    </div>

                    {{-- Extras behind a collapse so the list stays short --}}
                    <button class="btn btn-link p-0 mt-3 text-body text-decoration-underline" type="button"
                            data-bs-toggle="collapse" data-bs-target="#refund-stats" aria-expanded="false" aria-controls="refund-stats">
                        More details
                    </button>
                    <dl id="refund-stats" class="collapse small mt-2 mb-0">
                        @foreach ($stats as $stat)
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">{{ $stat['label'] }}</dt>
                                <dd class="money-row-amount mb-0">{{ $stat['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>
        </div>

        {{-- Right: the open request. Approve / Reject pinned in the card footer. --}}
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="request-title">
                <div class="card-body">
                    <h2 id="request-title" class="h3 mb-3">RM55.00 to Daniel Wong</h2>
                    <dl class="row g-0 mb-4">
                        @foreach ($details as $detail)
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">{{ $detail['label'] }}</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $detail['value'] }}</dd>
                        @endforeach
                    </dl>

                    <p class="fw-medium mb-1">Member says</p>
                    <blockquote class="border-start border-2 ps-3 mb-4">
                        <p class="mb-0">Court 1 surface was wet from the morning rain and staff said play wasn't safe. We left at 09:20.</p>
                    </blockquote>

                    <div class="alert alert-info d-flex gap-3 mb-0">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <div>
                            <p class="fw-medium mb-1">Counter note · 28 Oct 09:10</p>
                            <p class="text-body mb-0">"Tennis courts wet, advised members not to play." · Ahmad Faiz</p>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="button" class="btn btn-primary">Approve RM55.00</button>
                    <button type="button" class="btn btn-secondary">Reject</button>
                </div>
            </section>
        </div>
    </div>
@endsection
