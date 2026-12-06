{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.08 Refund request --}}
@extends('layouts.member')

@section('title', 'Refund request')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong asks for a refund on Tennis Court 1 (cancelled after the 17:00 cut-off)
    $reasons = ['Facility problem on the day', 'Cancelled after the cut-off', 'Paid twice', 'Something else'];

    // Refund rules: text + tag pill. 'Ask' is amber because an admin has to decide.
    $rules = [
        ['tag' => 'Auto', 'text' => 'Cancel before 17:00 on the day', 'pill' => 'success'],
        ['tag' => 'Auto', 'text' => 'Admin closure, e.g. Tarcian Run', 'pill' => 'success'],
        ['tag' => 'Own share', 'text' => 'Split booking: each player gets their own share back', 'pill' => 'success'],
        ['tag' => '50%', 'text' => 'Event deposit, 14+ days before', 'pill' => 'success'],
        ['tag' => 'Ask', 'text' => 'Anything else: request it here', 'pill' => 'warning'],
    ];
@endphp

@section('content')
    {{-- Page header: what you're asking for --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Ask for RM55.00 back</h1>
        <p class="text-body-secondary mb-0">Tennis Court 1 · 28 Oct · receipt <span class="font-monospace">RC-2610-00544</span></p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the request form. Both cards are h-100, so they share a top and bottom edge from 992 px. --}}
        <div class="col-lg-7">
            {{-- Prototype: the form only moves back to the payment history --}}
            <form action="{{ route('payment.history') }}" method="get" class="card h-100" aria-labelledby="request-title">
                <div class="card-body">
                    <h2 id="request-title" class="h3 mb-3">Your request</h2>
                    <div class="alert alert-warning d-flex gap-3 mb-4">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <p class="text-body mb-0">You cancelled after the cut-off, so this isn't refunded automatically. An admin decides within 3 working days.</p>
                    </div>

                    <x-dropdown label="Reason" name="reason" :options="$reasons" class="mb-3" />
                    <div class="mb-4">
                        <label for="details" class="form-label">What happened</label>
                        <textarea id="details" name="details" class="form-control" rows="4" required>Court 1 surface was wet from the morning rain and staff said play wasn't safe. We left at 09:20.</textarea>
                    </div>

                    {{-- Where the money goes: label | amount (.money-row) --}}
                    <div class="form-check money-row ps-0 pt-3 border-top">
                        <span class="d-flex align-items-center gap-3">
                            <input class="form-check-input fs-4 m-0 flex-shrink-0" type="radio" name="refund_to" id="refund-original" value="original" checked>
                            <label class="form-check-label" for="refund-original">
                                <span class="d-block fw-medium">Refund to original payment</span>
                                <small class="text-body-secondary">FPX · CIMB Clicks · split bookings refund each share</small>
                            </label>
                        </span>
                        <span class="money-row-amount">RM55.00</span>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Send refund request</button>
                    <a href="{{ route('payment.history') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        {{-- Right: refund rules. Rule text left, tag in a right-hand column. --}}
        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="rules-title">
                <div class="card-body">
                    <h2 id="rules-title" class="h3 mb-2">Refund rules</h2>
                    <dl class="mb-0">
                        @foreach ($rules as $rule)
                            <div class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <dt class="fw-normal">{{ $rule['text'] }}</dt>
                                <dd class="mb-0"><span class="pill pill-{{ $rule['pill'] }}">{{ $rule['tag'] }}</span></dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>
        </div>
    </div>
@endsection
