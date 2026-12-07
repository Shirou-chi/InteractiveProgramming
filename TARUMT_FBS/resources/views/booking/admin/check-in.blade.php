@extends('layouts.admin')

@section('title', 'QR check-in')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">QR check-in</h1>
        <p class="text-body-secondary mb-0">Sports Complex counter. Bookings not scanned 15 minutes after start become no-shows and the court is released.</p>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-xl-5 card-stack">
            <section class="card" aria-label="Scanner">
                <div class="card-body d-flex flex-column justify-content-center text-center py-5">
                    <div class="col-8 col-sm-6 mx-auto mb-4">
                        <div class="ratio ratio-1x1">
                            <div class="d-flex align-items-center justify-content-center border border-3 border-primary rounded-4">
                                <i class="bi bi-qr-code-scan display-4 text-primary" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                    <p class="text-body-secondary">Scan the member's QR or type the code</p>
                    <form class="text-start" action="{{ route('booking.admin.check-in.store') }}" method="post">
                        @csrf
                        <label for="booking-code" class="form-label">Booking code</label>
                        <div class="d-flex gap-2">
                            <input type="text" id="booking-code" name="qr_token" class="form-control font-monospace" maxlength="64" required autofocus>
                            <button type="submit" class="btn btn-secondary">Check in</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-xl-7 card-stack">
            @if (session('status'))
                <div class="alert alert-success mb-0" role="status">{{ session('status') }}</div>
            @endif

            @if ($checkedIn)
                <div class="alert alert-success rounded-4 p-4 mb-0" role="status">
                    <div class="d-flex flex-wrap justify-content-between gap-2 small mb-3">
                        <span class="fw-medium">Checked in at <span class="font-monospace">{{ $checkedIn->checked_in_at->format('H:i') }}</span></span>
                        <span class="font-monospace text-body">BK-{{ str_pad($checkedIn->id, 5, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <div class="text-body">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="h3 mb-0">{{ $checkedIn->member->user->name }}</span>
                            <x-status-badge :type="$checkedIn->booking_as" />
                        </div>
                        <span class="text-body-secondary">{{ $checkedIn->unit->facility->name }} {{ $checkedIn->unit->name }} · <span class="font-monospace">{{ $checkedIn->starts_at->format('H:i') }}-{{ $checkedIn->ends_at->format('H:i') }}</span> · {{ $checkedIn->bookingParticipants->count() + 1 }} players</span>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger d-flex gap-3 mb-0" role="alert">
                    <i class="bi bi-slash-circle fs-5" aria-hidden="true"></i>
                    <div class="text-body">{{ $errors->first() }}</div>
                </div>
            @endif

            <section class="card" aria-labelledby="today-title">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <h2 id="today-title" class="h3 mb-0">Today · {{ today()->format('D j M') }}</h2>
                        <form action="{{ route('booking.admin.no-shows') }}" method="post">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm">Mark no-shows</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" class="text-body-secondary">Time</th>
                                    <th scope="col" class="text-body-secondary">Member</th>
                                    <th scope="col" class="text-body-secondary">Court</th>
                                    <th scope="col" class="text-body-secondary text-end">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($today as $booking)
                                    <tr>
                                        <td class="font-monospace">{{ $booking->starts_at->format('H:i') }}</td>
                                        <td>
                                            {{ $booking->member->user->name }}
                                            <span class="d-block font-monospace small text-body-secondary">BK-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</span>
                                        </td>
                                        <td class="text-nowrap">{{ $booking->unit->facility->name }} {{ $booking->unit->name }}</td>
                                        <td class="text-end"><x-status-badge :type="str_replace('_', '-', $booking->status)" /></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-body-secondary">No bookings today.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
