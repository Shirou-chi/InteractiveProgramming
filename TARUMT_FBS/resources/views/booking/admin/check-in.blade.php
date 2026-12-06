{{-- Module: M3 Booking & Queue | Owner: Low Jwen Siong | Screen 3.13 QR check-in (staff) --}}
@extends('layouts.admin')

@section('title', 'QR check-in')

@php
    // Dummy data: Sports Complex counter on Mon 23 Nov, 18:52. Nurul Huda just scanned Aisyah Rahman.
    // status = <x-status-badge> type, label = optional text
    $today = [
        ['time' => '18:00', 'name' => 'Lim Wei Jie', 'code' => 'BK-…04790', 'court' => 'Court 1', 'status' => 'checked-in', 'label' => null],
        ['time' => '18:00', 'name' => 'Siti Aminah', 'code' => 'BK-…04802', 'court' => 'Court 2', 'status' => 'no-show', 'label' => null],
        ['time' => '19:00', 'name' => 'Aisyah Rahman', 'code' => 'BK-…04830', 'court' => 'Court 2', 'status' => 'checked-in', 'label' => null],
        ['time' => '19:00', 'name' => 'Chong Mei Ling', 'code' => 'BK-…04911', 'court' => 'Court 1', 'status' => 'pending', 'label' => '23 min left'],
        ['time' => '19:00', 'name' => 'Kevin Lau', 'code' => 'BK-…04915', 'court' => 'Court 5', 'status' => 'pending', 'label' => '23 min left'],
    ];
@endphp

@section('content')
    {{-- Page header --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">QR check-in</h1>
        <p class="text-body-secondary mb-0">Sports Complex counter. Bookings not scanned 15 minutes after start become no-shows and the court is released.</p>
    </header>

    <div class="row g-4 g-xl-5">
        {{-- Left: scanner. card-stack on both columns = both end on one line (the scanner card grows). --}}
        <div class="col-lg-5 card-stack">
            <section class="card" aria-label="Scanner">
                <div class="card-body d-flex flex-column justify-content-center text-center py-5">
                    {{-- TODO backend: show the camera feed inside this frame --}}
                    <div class="col-8 col-sm-6 mx-auto mb-4">
                        <div class="ratio ratio-1x1">
                            <div class="d-flex align-items-center justify-content-center border border-3 border-primary rounded-4">
                                <i class="bi bi-qr-code-scan display-4 text-primary" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                    <p class="text-body-secondary">Point the scanner at the member's QR</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#type-code" aria-expanded="false" aria-controls="type-code">Type code</button>
                        <button type="button" class="btn btn-secondary btn-sm">USB scanner</button>
                    </div>
                    <form id="type-code" class="collapse mt-3 text-start" action="{{ route('booking.admin.check-in') }}" method="get">
                        <label for="booking-code" class="form-label">Booking code</label>
                        <div class="d-flex gap-2">
                            <input type="text" id="booking-code" name="code" class="form-control font-monospace" placeholder="BK-2611-04830">
                            <button type="submit" class="btn btn-secondary">Check in</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        {{-- Right: last scan, a wrong-day scan, then today's list --}}
        <div class="col-lg-7 card-stack">
            {{-- Last scan: success well with the page's one main action --}}
            <div class="alert alert-success rounded-4 p-4 mb-0" role="status">
                <div class="d-flex flex-wrap justify-content-between gap-2 small mb-3">
                    <span class="fw-medium">Checked in at <span class="font-monospace">18:52</span></span>
                    <span class="font-monospace text-body">BK-2611-04830</span>
                </div>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar">AR</span>
                    <div class="text-body">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="h3 mb-0">Aisyah Rahman</span>
                            <x-status-badge type="student" />
                        </div>
                        <span class="text-body-secondary">Badminton Court 2 · <span class="font-monospace">19:00-20:00</span> · 4 players</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary">Hand out 2 rackets</button>
                    <button type="button" class="btn btn-link text-body fw-semibold text-decoration-none">Undo</button>
                </div>
            </div>

            {{-- Wrong-time scan --}}
            <div class="alert alert-danger d-flex gap-3 mb-0" role="alert">
                <i class="bi bi-slash-circle fs-5" aria-hidden="true"></i>
                <div class="text-body">
                    <span class="fw-medium text-danger">Wrong day: <span class="font-monospace">BK-2611-04901</span></span>
                    is for Wed 25 Nov, 18:00.
                </div>
            </div>

            {{-- Today's list: a table keeps time, member, court and status in straight columns --}}
            <section class="card" aria-labelledby="today-title">
                <div class="card-body">
                    <h2 id="today-title" class="h3 mb-2">Today 18:00-20:00</h2>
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
                                @foreach ($today as $row)
                                    <tr>
                                        <td class="font-monospace">{{ $row['time'] }}</td>
                                        <td>
                                            {{ $row['name'] }}
                                            <span class="d-block font-monospace small text-body-secondary">{{ $row['code'] }}</span>
                                        </td>
                                        <td class="text-nowrap">{{ $row['court'] }}</td>
                                        <td class="text-end"><x-status-badge :type="$row['status']" :label="$row['label']" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
