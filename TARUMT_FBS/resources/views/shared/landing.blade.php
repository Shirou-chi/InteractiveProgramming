{{-- Module: Shared | Owner: whole team | Screen S.01 Landing (signed out) --}}
{{-- Own full page (no rail, no split layout). Uses the shared <head> partial. --}}
@php
    // Live grid preview: court => list of [state, time, label]
    $grid = [
        'Court 1' => [['booked', '17:00', null], ['free', '18:00', null], ['selected', '19:00', null], ['free', '20:00', null]],
        'Court 2' => [['free', '17:00', null], ['booked', '18:00', null], ['booked', '19:00', null], ['free', '20:00', null]],
        'Court 3' => [['closed', '17:00', 'CoQ class'], ['closed', '18:00', 'CoQ class'], ['free', '19:00', null], ['free', '20:00', null]],
    ];

    $numbers = [
        ['value' => '18', 'label' => 'facilities in 4 venues', 'colour' => ''],
        ['value' => '7', 'label' => 'days ahead you can book', 'colour' => 'text-primary'],
        ['value' => '21:30', 'label' => 'new day opens', 'colour' => ''],
        ['value' => 'RM2', 'label' => 'platform fee, shown up front', 'colour' => ''],
    ];

    $changes = [
        ['id' => '01', 'title' => 'Closed? You see why', 'text' => '"Closed: Tarcian Run", not "Fully Booked", plus the nearest free time.'],
        ['id' => '02', 'title' => 'Price before you pick', 'text' => 'RM15.00 + RM0.90 SST + RM2.00 fee = RM17.90, shown on the grid.'],
        ['id' => '03', 'title' => 'Who can book, up front', 'text' => 'Each facility lists its roles. No "Continue as Guest" dead ends.'],
        ['id' => '04', 'title' => 'A week, not two days', 'text' => 'Plan the whole week. Popular slots still open at 21:30.'],
    ];

    $venues = [
        ['photo' => 'futsal1.jpg', 'sports' => 'Gym · Pickleball · Futsal · Track', 'icon' => 'bi-activity', 'count' => 5, 'name' => 'Skyfield Arena', 'colour' => 'text-primary'],
        ['photo' => 'badminton2.jpg', 'sports' => 'Badminton · Tennis · Squash', 'icon' => 'bi-people', 'count' => 5, 'name' => 'Sports Complex', 'colour' => 'text-info'],
        ['photo' => 'swimming2.jpg', 'sports' => 'Pool · Karaoke · Snooker', 'icon' => 'bi-grid', 'count' => 6, 'name' => 'Club House', 'colour' => 'text-staff'],
        ['photo' => 'basketballfull1.jpg', 'sports' => 'Basketball', 'icon' => 'bi-flag', 'count' => 2, 'name' => 'Outdoor', 'colour' => 'text-alumni'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    {{-- Top nav --}}
    <header class="d-flex align-items-center gap-3 px-3 px-md-5 py-3 border-bottom">
        <a href="{{ route('landing') }}" class="d-flex align-items-center gap-2 text-body text-decoration-none me-auto">
            <span class="brand-mark">T</span>
            <span class="lh-sm"><strong class="d-block small">TAR UMT</strong><small class="text-body-secondary">Facility Booking</small></span>
        </a>
        <nav class="d-none d-lg-flex gap-4 me-3" aria-label="Site">
            <a href="#venues" class="link-body-emphasis text-decoration-none text-body-secondary">Facilities</a>
            <a href="#how" class="link-body-emphasis text-decoration-none text-body-secondary">How it works</a>
            <a href="#how" class="link-body-emphasis text-decoration-none text-body-secondary">Fees</a>
        </nav>
        <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Sign in</a>
        <a href="{{ route('register') }}" class="btn btn-primary btn-sm d-none d-sm-inline-block">Create account</a>
    </header>

    <main id="main">
        {{-- 01 Hero + live grid --}}
        <section class="glow px-3 px-md-5 pt-5 pb-4">
            <div class="row gx-4 gx-md-5 gy-5 align-items-end">
                <div class="col-xl-6">
                    <x-section-heading number="01" overline="KL Setapak · 18 facilities" class="mb-4" />
                    <h1 class="display-1 mb-4">Book the court. Show the QR. Play.</h1>
                    <p class="fs-5 text-body-secondary mb-4 col-lg-10">Seven days of courts, the real reason a slot is closed, and the full price before you pay.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('login') }}" class="btn btn-primary">Sign in with TAR UMT email</a>
                        <a href="{{ route('register') }}" class="btn btn-secondary">Continue as Public guest</a>
                    </div>
                </div>

                <div class="col-xl-6">
                    <div class="card shadow">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <span class="font-monospace text-uppercase text-body-secondary small">Badminton Hall · Today</span>
                                <x-status-badge type="confirmed" label="Live" class="ms-auto" />
                            </div>
                            @foreach ($grid as $court => $slots)
                                <div class="row g-2 align-items-center mb-2">
                                    <div class="col-12 col-sm-2 small text-body-secondary">{{ $court }}</div>
                                    @foreach ($slots as $slot)
                                        <div class="col">
                                            <x-slot-cell :state="$slot[0]" :time="$slot[1]" :label="$slot[2]" />
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Scoreboard --}}
            <div class="score-cols mt-5">
                @foreach ($numbers as $number)
                    <div>
                        <div class="score-num {{ $number['colour'] }}">{{ $number['value'] }}</div>
                        <div class="small mt-2">{{ $number['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 02 What changes from GateTic --}}
        <section id="how" class="px-3 px-md-5 py-5">
            <x-section-heading number="02" overline="What changes from GateTic" class="mb-4" />
            @foreach ($changes as $change)
                <div class="row g-0 align-items-center py-4 border-bottom">
                    <div class="col-md-5 d-flex align-items-center gap-3">
                        <span class="index-row-id">{{ $change['id'] }}</span>
                        <h2 class="index-row-title mb-0">{{ $change['title'] }}</h2>
                    </div>
                    <p class="col-md-7 text-body-secondary mb-0">{{ $change['text'] }}</p>
                </div>
            @endforeach
        </section>

        {{-- 03 Four venues: photo tiles on a full-bleed band --}}
        <section id="venues" class="px-3 px-md-5 py-5 border-top bg-dark">
            <x-section-heading number="03" overline="Four venues" class="mb-4" />
            <div class="row g-3">
                @foreach ($venues as $venue)
                    <div class="col-sm-6 col-xl-3">
                        <a href="{{ route('login') }}" class="photo-tile h-100" style="background-image: url('{{ asset('images/facilities/' . $venue['photo']) }}')">
                            <span class="d-flex justify-content-between gap-2 font-monospace small text-uppercase {{ $venue['colour'] }}">
                                {{ $venue['sports'] }} <i class="bi {{ $venue['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <span>
                                <span class="photo-tile-num d-block {{ $venue['colour'] }}">{{ $venue['count'] }}</span>
                                <span class="d-block">facilities</span>
                                <span class="d-block h3 mb-0 fw-medium">{{ $venue['name'] }}</span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="d-flex flex-wrap gap-3 justify-content-between px-3 px-md-5 py-4 border-top font-monospace text-uppercase small text-body-secondary">
        <span>TAR UMT Sports &amp; Recreation Office · Jalan Genting Kelang, 53300 KL</span>
        <span>Open 09:00-21:00 · Peak 19:00-21:00</span>
    </footer>
</body>
</html>
