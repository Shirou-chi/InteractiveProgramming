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
    <x-page-header number="01" overline="Sports Complex counter" title="Scan. Done.">
        <p class="text-body-secondary mb-0">Bookings not scanned 15 minutes after start become no-shows and the court is released.</p>
    </x-page-header>

    <div class="row gx-4 gx-md-5 gy-4">
        {{-- Scanner --}}
        <div class="col-lg-6">
            <div class="card mb-3">
                <div class="card-body text-center py-5">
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
                            <input type="text" id="booking-code" class="form-control font-monospace" placeholder="BK-2611-04830">
                            <button type="submit" class="btn btn-primary">Check in</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Wrong-time scan --}}
            <div class="alert alert-danger d-flex gap-3 mb-0" role="alert">
                <i class="bi bi-slash-circle fs-5" aria-hidden="true"></i>
                <div class="text-body">
                    <div class="fw-medium text-danger">Wrong day · BK-2611-04901</div>
                    That QR is for Wed 25 Nov, 18:00.
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            {{-- Last scan: success well --}}
            <div class="alert alert-success rounded-4 p-4 mb-4" role="status">
                <div class="d-flex flex-wrap justify-content-between gap-2 font-monospace small text-uppercase mb-3">
                    <span>Checked in · 18:52</span>
                    <span class="text-body">BK-2611-04830</span>
                </div>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar">AR</span>
                    <div class="text-body">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="h2 mb-0">Aisyah Rahman</span>
                            <x-status-badge type="student" />
                        </div>
                        <span class="text-body-secondary">Badminton Court 2 · 19:00-20:00 · 4 players</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary">Hand out 2 rackets</button>
                    <button type="button" class="btn btn-link fw-semibold text-decoration-none">Undo</button>
                </div>
            </div>

            {{-- 02 Today's list --}}
            <x-section-heading number="02" overline="Today 18:00-20:00" />
            @foreach ($today as $row)
                <div class="d-flex flex-wrap align-items-center gap-3 py-3 border-bottom">
                    <span class="font-monospace text-body-secondary">{{ $row['time'] }}</span>
                    <span class="me-auto">
                        <span class="d-block">{{ $row['name'] }}</span>
                        <span class="font-monospace small text-body-secondary">{{ $row['code'] }}</span>
                    </span>
                    <span class="text-body-secondary">{{ $row['court'] }}</span>
                    <x-status-badge :type="$row['status']" :label="$row['label']" />
                </div>
            @endforeach
        </div>
    </div>
@endsection
