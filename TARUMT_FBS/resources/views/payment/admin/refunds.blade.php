{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.10 Refunds --}}
@extends('layouts.admin')

@section('title', 'Refunds')

@php
    // Dummy data: refund requests outside the automatic rules
    $stats = [
        ['number' => '4', 'label' => 'waiting', 'colour' => 'text-warning'],
        ['number' => 'RM3,812.40', 'label' => 'auto-refunded this month', 'colour' => ''],
        ['number' => 'RM466.00', 'label' => 'approved requests', 'colour' => ''],
        ['number' => '1.6 d', 'label' => 'avg time to refund', 'colour' => 'text-success'],
    ];

    // The first request is the one open on the right
    $waiting = [
        ['name' => 'Daniel Wong', 'what' => 'Tennis Court 1 · 28 Oct', 'amount' => 'RM55.00'],
        ['name' => 'Rajesh Kumar', 'what' => 'Futsal Court · 14 Nov', 'amount' => 'RM159.00'],
        ['name' => 'Nur Izzati', 'what' => 'Gym guest pass · 20 Nov', 'amount' => 'RM5.30'],
        ['name' => 'Kevin Lau', 'what' => 'Squash Court 2 · 21 Nov', 'amount' => 'RM12.60'],
    ];

    $details = [
        ['label' => 'Booking', 'value' => 'Tennis Court 1 · 28 Oct 09:00'],
        ['label' => 'Paid with', 'value' => 'FPX · CIMB'],
        ['label' => 'Cancelled', 'value' => '08:55, after cut-off'],
    ];
@endphp

@section('content')
    <x-page-header number="01" overline="Refunds" title="4 waiting for you.">
        <p class="text-body-secondary w-100 mb-0">Rule-based refunds run on their own. Requests outside the rules wait here.</p>
        {{-- TODO backend: download the list as a CSV file --}}
        <a href="#" class="btn btn-secondary btn-sm">Export CSV</a>
    </x-page-header>

    {{-- Scoreboard --}}
    <div class="m4-score-grid mb-5">
        @foreach ($stats as $stat)
            <div>
                <span class="score-num d-block {{ $stat['colour'] }}">{{ $stat['number'] }}</span>
                <small class="text-body-secondary">{{ $stat['label'] }}</small>
            </div>
        @endforeach
    </div>

    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 02 Waiting list --}}
        <section class="col-xl-5" aria-label="Waiting">
            <x-section-heading number="02" overline="Waiting" />
            <div class="list-group list-group-flush">
                @foreach ($waiting as $request)
                    <a href="#" class="list-group-item list-group-item-action text-body d-flex justify-content-between align-items-center gap-3 py-3 {{ $loop->first ? 'border border-primary rounded-3 bg-body-secondary' : '' }}"
                       @if ($loop->first) aria-current="true" @endif>
                        <span>
                            <span class="d-block fw-medium">{{ $request['name'] }}</span>
                            <small class="text-body-secondary">{{ $request['what'] }}</small>
                        </span>
                        <span class="font-monospace">{{ $request['amount'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- 03 The open request --}}
        <section class="col-xl-7" aria-labelledby="request-title">
            <x-section-heading number="03" overline="RC-2610-00544" />
            <h2 id="request-title" class="d-flex flex-wrap align-items-end column-gap-3 mb-4">
                <span class="display-2">RM55.00</span>
                <span class="fs-3 fw-medium text-body-secondary pb-2">to Daniel Wong</span>
            </h2>

            <dl class="row row-cols-3 g-0 border-top border-bottom mb-4">
                @foreach ($details as $detail)
                    <div class="col py-3 {{ $loop->first ? 'pe-3' : 'px-3 border-start' }}">
                        <dt class="overline mb-2">{{ $detail['label'] }}</dt>
                        <dd class="mb-0">{{ $detail['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            <blockquote class="border-start border-2 border-primary ps-3 mb-4">
                <p class="overline text-primary mb-2">Member says</p>
                <p class="fs-5 mb-0">Court 1 surface was wet from the morning rain and staff said play wasn't safe. We left at 09:20.</p>
            </blockquote>

            <div class="alert alert-info d-flex gap-3 mb-4">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <div>
                    <p class="fw-medium mb-1">Counter note · 28 Oct 09:10</p>
                    <p class="text-body mb-0">"Tennis courts wet, advised members not to play." · Ahmad Faiz</p>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary">Approve RM55.00</button>
                <button type="button" class="btn btn-secondary">Reject</button>
            </div>
        </section>
    </div>
@endsection
