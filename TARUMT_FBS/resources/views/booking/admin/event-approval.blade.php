{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.14 Event request approval --}}
@extends('layouts.admin')

@section('title', 'Event requests')

@php
    // Dummy data: three pending event requests; the first one is open on the right
    $requests = [
        ['date' => 'Sat 12 Dec', 'name' => 'FOCS Badminton Club day', 'venue' => 'Badminton Hall'],
        ['date' => 'Sat 19 Dec', 'name' => 'Inter-faculty Futsal Cup', 'venue' => 'Football Field'],
        ['date' => 'Thu 3 Dec', 'name' => 'Chinese Society dance', 'venue' => 'Martial Art Foyer'],
    ];

    $facts = [
        ['When', 'Sat 12 Dec · 09:00-12:00'],
        ['Where', 'Badminton Hall · 5 courts'],
        ['Who', '40 players · Aisyah Rahman'],
    ];

    $priceOptions = ['Student club rate · RM300.00', 'Staff rate · RM375.00', 'Public rate · RM450.00', 'Waive fee · RM0.00'];
@endphp

@section('content')
    <div class="row gx-4 gx-md-5 gy-5">
        {{-- 01 Pending list --}}
        <section class="col-lg-5" aria-label="Pending requests">
            <x-section-heading number="01" overline="Pending · 3" />
            @foreach ($requests as $item)
                <a href="{{ route('booking.admin.event-approval') }}"
                   class="d-block px-3 py-3 text-body text-decoration-none {{ $loop->first ? 'bg-body-secondary border border-primary rounded-4' : 'border-bottom' }}"
                   @if ($loop->first) aria-current="true" @endif>
                    <span class="d-block font-monospace text-uppercase text-body-secondary mb-1">{{ $item['date'] }}</span>
                    <span class="d-block">{{ $item['name'] }}</span>
                    <small class="text-body-secondary">{{ $item['venue'] }}</small>
                </a>
            @endforeach
        </section>

        {{-- 02 Request detail --}}
        <section class="col-lg-7" aria-labelledby="request-title">
            <x-section-heading number="02" overline="EV-2611-0051" />
            <h1 id="request-title" class="display-3 mb-4">FOCS Badminton Club day</h1>

            <dl class="score-cols mb-4">
                @foreach ($facts as $fact)
                    <div>
                        <dt class="overline">{{ $fact[0] }}</dt>
                        <dd class="mb-0">{{ $fact[1] }}</dd>
                    </div>
                @endforeach
            </dl>

            <p class="fs-5">Club welcome day for new members: games and coaching. No fees charged to players.</p>

            <div class="alert alert-warning d-flex gap-3 mb-4">
                <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
                <div class="text-body">
                    <div class="fw-medium text-warning">Clashes with 14 member bookings</div>
                    Approving cancels and refunds them (RM96.00) and notifies those members.
                </div>
            </div>

            {{-- Prototype: both buttons come back to this list --}}
            <form action="{{ route('booking.admin.event-approval') }}" method="get">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="price" class="form-label">Price</label>
                        <select id="price" class="form-select">
                            @foreach ($priceOptions as $option)
                                <option>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="message" class="form-label">Message to organiser</label>
                        <input type="text" id="message" class="form-control" value="Return court keys by 12:15.">
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Approve · deposit due 26 Dec</button>
                    <button type="submit" class="btn btn-secondary">Reject with reason</button>
                </div>
            </form>
        </section>
    </div>
@endsection
