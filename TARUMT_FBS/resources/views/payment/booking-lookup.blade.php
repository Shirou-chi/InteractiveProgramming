@extends('layouts.member')

@section('title', 'Booking lookup')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Booking lookup</h1>
        <p class="text-body-secondary mb-0">Gets booking details from the booking details service.</p>
    </header>

    @if (! config('services.booking_service.url'))
        <div class="alert alert-warning" role="status">Stub until M3 publishes the real booking details service.</div>
    @endif

    <section class="card mb-4" aria-labelledby="lookup-title">
        <div class="card-body">
            <h2 id="lookup-title" class="h3 mb-3">Find a booking</h2>
            <form action="{{ route('payment.booking-lookup') }}" method="get" class="d-flex gap-2 align-items-end">
                <div class="flex-grow-1">
                    <label for="bookingID" class="form-label">Booking ID</label>
                    <input type="number" id="bookingID" name="bookingID" class="form-control" value="{{ $bookingID }}" min="1" required>
                </div>
                <button type="submit" class="btn btn-primary">Look up</button>
            </form>
        </div>
    </section>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($message)
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @endif

    @if ($booking)
        <section class="card" aria-labelledby="result-title">
            <div class="card-body">
                <h2 id="result-title" class="h3 mb-3">Booking #{{ $booking['bookingID'] ?? '-' }}</h2>
                <dl class="mb-0">
                    <div class="money-row py-2">
                        <dt class="fw-normal text-body-secondary">Facility</dt>
                        <dd class="mb-0">{{ $booking['facility'] ?? '-' }}</dd>
                    </div>
                    <div class="money-row py-2">
                        <dt class="fw-normal text-body-secondary">Unit</dt>
                        <dd class="mb-0">{{ $booking['unit'] ?? '-' }}</dd>
                    </div>
                    <div class="money-row py-2">
                        <dt class="fw-normal text-body-secondary">Starts</dt>
                        <dd class="mb-0">{{ $booking['startsAt'] ?? '-' }}</dd>
                    </div>
                    <div class="money-row py-2">
                        <dt class="fw-normal text-body-secondary">Ends</dt>
                        <dd class="mb-0">{{ $booking['endsAt'] ?? '-' }}</dd>
                    </div>
                    <div class="money-row py-2">
                        <dt class="fw-normal text-body-secondary">Status</dt>
                        <dd class="mb-0">{{ $booking['status'] ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    @endif
@endsection
