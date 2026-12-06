{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.14 Event request approval --}}
@extends('layouts.admin')

@section('title', 'Event approvals')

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
    {{-- Page header --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Event requests</h1>
        <p class="text-body-secondary mb-0">3 waiting for a decision. Approving a request cancels and refunds the member bookings it clashes with.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: pending list. Both cards are h-100, so they share a top and bottom edge from 992px. --}}
        <div class="col-xl-4">
            <section class="card h-100" aria-labelledby="pending-title">
                <div class="card-body">
                    <h2 id="pending-title" class="h3 mb-3">Pending · 3</h2>
                    <div class="list-group">
                        @foreach ($requests as $item)
                            {{-- The open request gets a lime outline (selected state) --}}
                            <a href="{{ route('booking.admin.event-approval') }}"
                               class="list-group-item list-group-item-action bg-transparent py-3 {{ $loop->first ? 'border-primary' : '' }}"
                               @if ($loop->first) aria-current="true" @endif>
                                <span class="d-block fw-medium">{{ $item['name'] }}</span>
                                <small class="text-body-secondary">{{ $item['date'] }} · {{ $item['venue'] }}</small>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        {{-- Right: the open request + decision form, with the one main action in the footer --}}
        <div class="col-xl-8">
            {{-- Prototype: both buttons come back to this list --}}
            <form action="{{ route('booking.admin.event-approval') }}" method="get" class="card h-100" aria-labelledby="request-title">
                <div class="card-body">
                    <p class="font-monospace small text-body-secondary mb-1">EV-2611-0051</p>
                    <h2 id="request-title" class="h3 mb-3">FOCS Badminton Club day</h2>

                    <dl class="row g-0 mb-3">
                        @foreach ($facts as $fact)
                            <dt class="col-4 col-sm-3 fw-normal text-body-secondary py-2 border-bottom">{{ $fact[0] }}</dt>
                            <dd class="col-8 col-sm-9 mb-0 py-2 border-bottom">{{ $fact[1] }}</dd>
                        @endforeach
                    </dl>

                    <p>Club welcome day for new members: games and coaching. No fees charged to players.</p>

                    <div class="alert alert-warning d-flex gap-3 mb-4">
                        <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
                        <div class="text-body">
                            <div class="fw-medium text-warning">Clashes with 14 member bookings</div>
                            Approving cancels and refunds them (<span class="font-monospace">RM96.00</span>) and notifies those members.
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-dropdown label="Price" name="price" :options="$priceOptions" />
                        </div>
                        <div class="col-md-6">
                            <label for="message" class="form-label">Message to organiser</label>
                            <input type="text" id="message" name="message" class="form-control" value="Return court keys by 12:15.">
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Approve · deposit due 26 Dec</button>
                    <button type="submit" class="btn btn-secondary">Reject with reason</button>
                </div>
            </form>
        </div>
    </div>
@endsection
