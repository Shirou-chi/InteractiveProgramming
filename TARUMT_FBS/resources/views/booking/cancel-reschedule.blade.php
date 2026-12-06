{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.08 Cancel and reschedule --}}
@extends('layouts.member')

@section('title', 'Change booking')

@php
    // Dummy data: Aisyah Rahman moves Badminton Court 02 from Mon 23 Nov 19:00 to Tue 24 Nov 19:00
    $days = ['Mon 23', 'Tue 24', 'Wed 25', 'Thu 26'];
    $pickedDay = 'Tue 24';

    // Free times on Tue 24: [slot-cell state, time, label]
    $slots = [
        ['free', '17:00', 'Court 2'],
        ['booked', '18:00', 'Full'],
        ['selected', '19:00', 'Court 2'],
        ['shared', '20:00', 'Court 5'],
    ];

    $reasons = ["Can't make it", 'Not enough players', 'Weather', 'Booked by mistake', 'Other'];
@endphp

@section('content')
    <x-page-header number="01" overline="My bookings" title="3 coming up.">
        <p class="text-body-secondary w-100 mb-0">Badminton Court 02 · Mon 23 Nov · 19:00 · BK-2611-04830</p>
        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#reschedule-modal">Reschedule</button>
        <button type="button" class="btn btn-link fw-semibold text-decoration-none" data-bs-toggle="modal" data-bs-target="#cancel-modal">Cancel booking</button>
    </x-page-header>

    {{-- Reschedule modal --}}
    <div class="modal fade" id="reschedule-modal" tabindex="-1" aria-labelledby="reschedule-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            {{-- Prototype: moving the booking goes back to My bookings --}}
            <form action="{{ route('booking.my-bookings') }}" method="get" class="modal-content overflow-hidden">
                <div class="modal-header px-4">
                    <h2 class="modal-title h3 fw-medium" id="reschedule-title">Reschedule Court 02</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="font-monospace small text-uppercase text-body-secondary mb-3">Now · Mon 23 Nov · 19:00</p>
                    <div class="d-flex flex-wrap gap-2 mb-3" aria-label="New day">
                        @foreach ($days as $day)
                            <button type="button" class="btn btn-sm rounded-pill {{ $day === $pickedDay ? 'btn-primary' : 'btn-secondary' }}"
                                    @if ($day === $pickedDay) aria-pressed="true" @endif>{{ $day }}</button>
                        @endforeach
                    </div>
                    <div class="row row-cols-2 row-cols-sm-4 g-2 mb-4">
                        @foreach ($slots as $slot)
                            <div class="col"><x-slot-cell :state="$slot[0]" :time="$slot[1]" :label="$slot[2]" /></div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
                        <span class="text-body-secondary">New time</span>
                        <span class="font-monospace text-primary">TUE 24 NOV · 19:00</span>
                    </div>
                    <p class="small text-body-secondary mb-0">You can reschedule once.</p>
                </div>
                <div class="modal-footer bg-body-secondary px-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep current</button>
                    <button type="submit" class="btn btn-primary">Move to Tue 19:00</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Cancel modal --}}
    <div class="modal fade" id="cancel-modal" tabindex="-1" aria-labelledby="cancel-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('booking.my-bookings') }}" method="get" class="modal-content overflow-hidden">
                <div class="modal-header px-4">
                    <h2 class="modal-title h3 fw-medium" id="cancel-title">Cancel this booking?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="font-monospace small text-uppercase text-body-secondary mb-3">Badminton Court 2 · Mon 23 Nov · 19:00</p>
                    <p class="small text-body-secondary">Paid bookings cancelled before 17:00 on the day are refunded in full to the original payer within 3 working days.</p>
                    <label for="cancel-reason" class="form-label">Reason (optional)</label>
                    <select id="cancel-reason" class="form-select">
                        @foreach ($reasons as $reason)
                            <option>{{ $reason }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer bg-body-secondary px-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep booking</button>
                    <button type="submit" class="btn btn-outline-danger">Cancel booking</button>
                </div>
            </form>
        </div>
    </div>
@endsection
