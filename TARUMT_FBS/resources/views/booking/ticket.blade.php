{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.07 QR ticket --}}
@extends('layouts.member')

@section('title', 'Your ticket')

@php
    // Dummy data: Aisyah Rahman's free Student booking, Badminton Court 02, Mon 23 Nov 2026 19:00-20:00
    $details = [
        ['Name', 'Aisyah Rahman'],
        ['Players', '4'],
        ['Equipment', '2 rackets'],
        ['Paid', 'Free'],
    ];

    $changes = [
        ['icon' => 'bi-arrow-left-right', 'colour' => 'text-primary', 'title' => 'Reschedule', 'text' => 'Once, until 17:00 today.'],
        ['icon' => 'bi-x-lg', 'colour' => 'text-danger', 'title' => 'Cancel', 'text' => 'Free booking, so nothing to refund. Releases the court to others.'],
    ];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- Left: the pass with the big QR block --}}
        <div class="col-lg-5 col-xxl-4">
            <x-ticket layout="vertical" facility="Badminton" venue="Sports Complex GF" start="19:00" end="20:00" court="02"
                      date="Mon 23 Nov 2026" check-in-by="19:15" code="BK-2611-04830" status="confirmed" />
        </div>

        {{-- Right: details, then 02 Change of plans --}}
        <div class="col-lg-7 col-xxl-8">
            <x-section-heading number="01" overline="Your ticket" />
            <h1 class="display-2 mb-3">Court 02.</h1>
            <p class="fs-5 text-body-secondary col-xl-9 mb-4">Turn your screen brightness up. Staff scan this at the Sports Complex counter.</p>

            {{-- Booking details --}}
            <dl class="score-cols mb-4">
                @foreach ($details as $detail)
                    <div>
                        <dt class="overline">{{ $detail[0] }}</dt>
                        <dd class="mb-0">{{ $detail[1] }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="d-flex flex-wrap gap-2 mb-5">
                <a href="#" class="btn btn-secondary">Add to calendar</a>
                <a href="#" class="btn btn-secondary">PDF receipt</a>
                <a href="{{ route('facility.report-damage') }}" class="btn btn-link fw-semibold text-decoration-none">Report damage</a>
            </div>

            <section aria-label="Change of plans">
                <x-section-heading number="02" overline="Change of plans" />
                @foreach ($changes as $change)
                    <a href="{{ route('booking.cancel-reschedule') }}" class="d-flex align-items-center gap-3 py-3 border-bottom text-body text-decoration-none">
                        <i class="bi {{ $change['icon'] }} {{ $change['colour'] }} fs-5" aria-hidden="true"></i>
                        <span class="flex-grow-1">
                            <span class="d-block">{{ $change['title'] }}</span>
                            <small class="text-body-secondary">{{ $change['text'] }}</small>
                        </span>
                        <i class="bi bi-arrow-right text-body-secondary" aria-hidden="true"></i>
                    </a>
                @endforeach

                <div class="alert alert-warning d-flex gap-3 mt-4 mb-0">
                    <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
                    <div class="text-body">
                        <div class="fw-medium text-warning">Not scanned by 19:15?</div>
                        The court goes to the next person and Students get a 3-day ban.
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
