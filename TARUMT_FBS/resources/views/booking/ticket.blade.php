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
        ['icon' => 'bi-arrow-left-right', 'title' => 'Reschedule', 'text' => 'Once, until 17:00 today.', 'route' => 'booking.cancel-reschedule'],
        ['icon' => 'bi-x-lg', 'title' => 'Cancel', 'text' => 'Free booking, so nothing to refund. Releases the court to others.', 'route' => 'booking.cancel-reschedule'],
        ['icon' => 'bi-tools', 'title' => 'Report damage', 'text' => 'Broken net, light or floor on your court.', 'route' => 'facility.report-damage'],
    ];
@endphp

@section('content')
    {{-- Page header: what this is and what to do with it --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Your ticket: Badminton Court 02</h1>
        <p class="text-body-secondary mb-0">Show the QR code at the Sports Complex counter. Turn your screen brightness up.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: the pass with the big QR block. h-100 makes the ticket box end on the same line as the right column
             (its calendar/PDF buttons live in the Booking details card footer). --}}
        <div class="col-lg-5">
            <x-ticket layout="vertical" facility="Badminton" venue="Sports Complex GF" start="19:00" end="20:00" court="02"
                      date="Mon 23 Nov 2026" check-in-by="19:15" code="BK-2611-04830" status="confirmed" class="h-100" />
        </div>

        {{-- Right: booking details, then changes. Cards line up with the ticket's top edge; card-stack makes the
             last card grow if this column is the shorter one. --}}
        <div class="col-lg-7 card-stack">
            <section class="card" aria-labelledby="details-title">
                <div class="card-body">
                    <h2 id="details-title" class="h3 mb-3">Booking details</h2>
                    <dl class="row g-0 mb-0">
                        @foreach ($details as $detail)
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">{{ $detail[0] }}</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $detail[1] }}</dd>
                        @endforeach
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary pt-2">Check in by</dt>
                        <dd class="col-7 col-sm-8 mb-0 pt-2">
                            <span class="font-monospace fw-medium text-warning">19:15</span>
                            <span class="d-block small text-body-secondary">If you're not scanned by then, the court goes to the next person and Students get a 3-day ban.</span>
                        </dd>
                    </dl>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2">
                    <a href="#" class="btn btn-secondary"><i class="bi bi-calendar-plus me-2" aria-hidden="true"></i>Add to calendar</a>
                    <a href="#" class="btn btn-secondary"><i class="bi bi-file-earmark-text me-2" aria-hidden="true"></i>PDF receipt</a>
                </div>
            </section>

            <section class="card" aria-labelledby="changes-title">
                <div class="card-body pb-2">
                    <h2 id="changes-title" class="h3 mb-2">Need to change something?</h2>
                    @foreach ($changes as $change)
                        <a href="{{ route($change['route']) }}" class="d-flex align-items-center gap-3 py-3 text-body text-decoration-none {{ $loop->last ? '' : 'border-bottom' }}">
                            <i class="bi {{ $change['icon'] }} fs-5 text-body-secondary" aria-hidden="true"></i>
                            <span class="flex-grow-1">
                                <span class="d-block fw-medium">{{ $change['title'] }}</span>
                                <small class="text-body-secondary">{{ $change['text'] }}</small>
                            </span>
                            <i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
