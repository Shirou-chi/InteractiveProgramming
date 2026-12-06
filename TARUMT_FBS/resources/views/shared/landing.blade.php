{{-- Module: Shared | Owner: whole team | Screen S.01 Landing (signed out) --}}
{{-- Own full page (no rail, no split layout). Uses the shared <head> partial. --}}
@php
    // Live grid preview: court => list of [state, time, label]
    $grid = [
        'Court 1' => [['booked', '17:00', null], ['free', '18:00', null], ['selected', '19:00', null], ['free', '20:00', null]],
        'Court 2' => [['free', '17:00', null], ['booked', '18:00', null], ['booked', '19:00', null], ['free', '20:00', null]],
        'Court 3' => [['closed', '17:00', 'CoQ class'], ['closed', '18:00', 'CoQ class'], ['free', '19:00', null], ['free', '20:00', null]],
    ];

    // Simplify pass: the old scoreboard facts (7 days ahead, 21:30 release, RM2 fee) now sit in the grid card footer
    // and in the "What changes" list, so the hero shows one message and one main action.
    $changes = [
        ['id' => '01', 'title' => 'Closed? You see why', 'text' => '"Closed: Tarcian Run", not "Fully Booked", plus the nearest free time.'],
        ['id' => '02', 'title' => 'Price before you pick', 'text' => 'RM15.00 + RM0.90 SST + RM2.00 fee = RM17.90, shown on the grid.'],
        ['id' => '03', 'title' => 'Who can book, up front', 'text' => 'Each facility lists its roles. No "Continue as Guest" dead ends.'],
        ['id' => '04', 'title' => 'A week, not two days', 'text' => 'Plan the whole week. Popular slots still open at 21:30.'],
    ];

    $venues = [
        ['photo' => 'futsal1.jpg', 'sports' => 'Gym · Pickleball · Futsal · Track', 'count' => 5, 'name' => 'Skyfield Arena'],
        ['photo' => 'badminton2.jpg', 'sports' => 'Badminton · Tennis · Squash', 'count' => 5, 'name' => 'Sports Complex'],
        ['photo' => 'swimming2.jpg', 'sports' => 'Pool · Karaoke · Snooker', 'count' => 6, 'name' => 'Club House'],
        ['photo' => 'basketballfull1.jpg', 'sports' => 'Basketball', 'count' => 2, 'name' => 'Outdoor'],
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
        </nav>
        <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Sign in</a>
        <a href="{{ route('register') }}" class="btn btn-secondary btn-sm d-none d-sm-inline-block">Create account</a>
    </header>

    <main id="main">
        {{-- Hero: the message + the one main action (left), a live grid preview (right).
             Both columns start on one line; the card is h-100 so it ends on the same line as the text. --}}
        <section class="glow px-3 px-md-5 pt-5 pb-5">
            <div class="row g-4 g-xl-5">
                <div class="col-xl-6">
                    <p class="text-body-secondary mb-3">KL Setapak · 18 facilities in 4 venues</p>
                    <h1 class="display-1 mb-4">Book the court. Show the QR. Play.</h1>
                    <p class="fs-5 text-body-secondary mb-4 col-lg-10">Seven days of courts, the real reason a slot is closed, and the full price before you pay.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('login') }}" class="btn btn-primary">Sign in with TAR UMT email</a>
                        <a href="{{ route('register') }}" class="btn btn-secondary">Continue as Public guest</a>
                    </div>
                </div>

                <div class="col-xl-6">
                    <div class="card shadow h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center mb-3">
                                <h2 class="h4 mb-0">Badminton Hall · today</h2>
                                <x-status-badge type="confirmed" label="Live" class="ms-auto" />
                            </div>
                            {{-- The court rows share the card's spare height (justify-content-around), so there is no empty gap above the footer.
                                 Picture only: signed-out visitors can't book, so "inert" makes the cells unclickable and hides them from screen readers. --}}
                            <div class="flex-grow-1 d-flex flex-column justify-content-around" inert>
                            @foreach ($grid as $court => $slots)
                                <div class="row g-2 align-items-center py-2">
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
                        <div class="card-footer small text-body-secondary px-4 py-3">
                            <i class="bi bi-clock me-1" aria-hidden="true"></i> Book up to 7 days ahead. A new day opens every night at 21:30.
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- What changes from GateTic --}}
        <section id="how" class="px-3 px-md-5 py-5" aria-labelledby="how-title">
            <h2 id="how-title" class="mb-3">What changes from GateTic</h2>
            @foreach ($changes as $change)
                <div class="row g-0 align-items-center py-4 border-bottom">
                    <div class="col-md-5 d-flex align-items-center gap-3">
                        <span class="index-row-id">{{ $change['id'] }}</span>
                        <h3 class="h4 mb-0">{{ $change['title'] }}</h3>
                    </div>
                    <p class="col-md-7 text-body-secondary mt-2 mt-md-0 mb-0">{{ $change['text'] }}</p>
                </div>
            @endforeach
        </section>

        {{-- Four venues: photo tiles on a full-bleed band. h-100 so every tile in a row is the same height. --}}
        <section id="venues" class="px-3 px-md-5 py-5 border-top bg-dark" aria-labelledby="venues-title">
            <h2 id="venues-title" class="mb-4">Four venues</h2>
            <div class="row g-3">
                @foreach ($venues as $venue)
                    <div class="col-sm-6 col-xl-3">
                        <a href="{{ route('login') }}" class="photo-tile h-100" style="background-image: url('{{ asset('images/facilities/' . $venue['photo']) }}')">
                            <span class="small">{{ $venue['sports'] }}</span>
                            <span>
                                <span class="d-block h3 mb-1 fw-medium">{{ $venue['name'] }}</span>
                                <span class="d-block small">{{ $venue['count'] }} facilities</span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="d-flex flex-wrap gap-3 justify-content-between px-3 px-md-5 py-4 border-top small text-body-secondary">
        <span>TAR UMT Sports &amp; Recreation Office · Jalan Genting Kelang, 53300 KL</span>
        <span>Open 09:00-21:00 · Peak 19:00-21:00</span>
    </footer>
</body>
</html>
