{{-- Module: M4 Payment & Reporting | Owner: Koh Kai Minn | Screen 4.08 Refund request --}}
@extends('layouts.member')

@section('title', 'Refund request')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: Daniel Wong asks for a refund on Tennis Court 1 (cancelled after the 17:00 cut-off)
    $reasons = ['Facility problem on the day', 'Cancelled after the cut-off', 'Paid twice', 'Something else'];

    // Refund rules: tag, text, colour (ASK is amber because an admin has to decide)
    $rules = [
        ['tag' => 'Auto', 'text' => 'Cancel before 17:00 on the day', 'colour' => 'text-primary'],
        ['tag' => 'Auto', 'text' => 'Admin closure, e.g. Tarcian Run', 'colour' => 'text-primary'],
        ['tag' => 'Share', 'text' => 'Split booking: each player\'s own share', 'colour' => 'text-primary'],
        ['tag' => '50%', 'text' => 'Event deposit, 14+ days before', 'colour' => 'text-primary'],
        ['tag' => 'Ask', 'text' => 'Anything else: request it here', 'colour' => 'text-warning'],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- Left: the request form --}}
        <section class="col-lg-7 col-xl-8" aria-labelledby="refund-title">
            <x-section-heading number="01" overline="RC-2610-00544 · Tennis Court 1 · 28 Oct" />
            <h1 id="refund-title" class="display-3 mb-4">Ask for RM55.00<br>back.</h1>

            <div class="alert alert-warning d-flex gap-3 mb-4">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div>
                    <p class="fw-medium mb-1">Cancelled after the cut-off</p>
                    <p class="text-body mb-0">Automatic refunds cover cancels before 17:00 and admin closures. You can still ask; an admin decides within 3 working days.</p>
                </div>
            </div>

            {{-- Prototype: the form only moves back to the payment history --}}
            <form action="{{ route('payment.history') }}" method="get">
                <div class="mb-3">
                    <label for="reason" class="form-label">Reason</label>
                    <select id="reason" name="reason" class="form-select">
                        @foreach ($reasons as $reason)
                            <option>{{ $reason }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-4">
                    <label for="details" class="form-label">What happened</label>
                    <textarea id="details" name="details" class="form-control" rows="4" required>Court 1 surface was wet from the morning rain and staff said play wasn't safe. We left at 09:20.</textarea>
                </div>

                <div class="form-check d-flex align-items-center gap-3 ps-0 py-3 border-bottom mb-4">
                    <input class="form-check-input fs-4 m-0 flex-shrink-0" type="radio" name="refund_to" id="refund-original" value="original" checked>
                    <label class="form-check-label flex-grow-1" for="refund-original">
                        <span class="d-block fw-medium">Refund to original payment</span>
                        <small class="text-body-secondary">FPX · CIMB Clicks · split bookings refund each share</small>
                    </label>
                    <span class="font-monospace">RM55.00</span>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Send refund request</button>
                    <a href="{{ route('payment.history') }}" class="btn btn-link text-decoration-none">Cancel</a>
                </div>
            </form>
        </section>

        {{-- Right: refund rules --}}
        <aside class="col-lg-5 col-xl-4" aria-label="Refund rules">
            <x-section-heading number="02" overline="Refund rules" />
            <dl class="mb-0">
                @foreach ($rules as $rule)
                    <div class="d-flex gap-3 py-4 border-bottom">
                        <dt class="col-2 font-monospace text-uppercase fw-medium {{ $rule['colour'] }}">{{ $rule['tag'] }}</dt>
                        <dd class="mb-0">{{ $rule['text'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </aside>
    </div>
@endsection
