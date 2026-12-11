{{-- Author: TAR UMT FBS team (M1-M4) --}}
@php
    $slots = [['booked', '17:00'], ['free', '18:00'], ['free', '19:00'], ['closed', '20:00']];

    $changes = [
        ['id' => '01', 'title' => 'Closed? You see why', 'text' => 'Closures show their reason, plus the nearest free time.'],
        ['id' => '02', 'title' => 'Price before you pick', 'text' => 'Base price, SST and the platform fee are shown before you book.'],
        ['id' => '03', 'title' => 'Who can book, up front', 'text' => 'Each facility lists its roles. No "Continue as Guest" dead ends.'],
        ['id' => '04', 'title' => 'A week, not two days', 'text' => 'Plan the whole week. A new day opens every night at 21:30.'],
    ];

    $photos = [
        'Skyfield Arena' => 'futsal1.jpg',
        'Sports Complex' => 'badminton2.jpg',
        'Club House' => 'swimming2.jpg',
        'Outdoor Facilities' => 'basketballfull1.jpg',
    ];
@endphp
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <header class="d-flex align-items-center gap-3 px-3 px-md-5 py-3 border-bottom">
        <a href="{{ route('landing') }}" class="d-flex align-items-center gap-2 text-body text-decoration-none me-auto">
            <span class="brand-mark">T</span>
            <span class="lh-sm"><strong class="d-block small">TAR UMT</strong><small class="text-body-secondary">Facility Booking</small></span>
        </a>
        <nav class="d-none d-lg-flex gap-4 me-3" aria-label="Site">
            <a href="#venues" class="link-body-emphasis text-decoration-none text-body-secondary">Facilities</a>
            <a href="#how" class="link-body-emphasis text-decoration-none text-body-secondary">How it works</a>
        </nav>
        <button type="button" class="btn btn-secondary btn-sm icon-btn" data-theme-toggle aria-label="Toggle colour theme">
            <i class="bi bi-sun" aria-hidden="true"></i>
            <i class="bi bi-moon" aria-hidden="true"></i>
        </button>
        <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Sign in</a>
        <a href="{{ route('register') }}" class="btn btn-secondary btn-sm d-none d-sm-inline-block">Create account</a>
    </header>

    <main id="main">
        <section class="glow px-3 px-md-5 pt-5 pb-5">
            <div class="row g-4 g-xl-5">
                <div class="col-xl-6">
                    <p class="text-body-secondary mb-3">KL Setapak · {{ $total }} {{ Str::plural('facility', $total) }} in {{ $venues->count() }} {{ Str::plural('venue', $venues->count()) }}</p>
                    <h1 class="display-1 mb-4">Book the court. Show the QR. Play.</h1>
                    <p class="fs-5 text-body-secondary mb-4 col-lg-10">Seven days of courts, the real reason a slot is closed, and the full price before you pay.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('login') }}" class="btn btn-primary">Sign in with TAR UMT email</a>
                        <a href="{{ route('register') }}" class="btn btn-secondary">Create a Public account</a>
                    </div>
                </div>

                @if ($preview)
                    <div class="col-xl-6">
                        <div class="card shadow h-100">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex align-items-center mb-3">
                                    <h2 class="h4 mb-0">{{ $preview->name }} · example day</h2>
                                    <x-status-badge type="confirmed" label="Preview" class="ms-auto" />
                                </div>
                                <div class="flex-grow-1 d-flex flex-column justify-content-around">
                                    @foreach ($preview->units->take(3) as $unit)
                                        <div class="row g-2 align-items-center py-2">
                                            <div class="col-12 col-sm-2 small text-body-secondary">{{ $unit->name }}</div>
                                            @foreach ($slots as $slot)
                                                <div class="col">
                                                    <div class="slot slot-{{ $slot[0] }}">
                                                        <span class="slot-time">{{ $slot[1] }}</span>
                                                        <span class="slot-label">{{ ucfirst($slot[0]) }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                                <a href="{{ route('booking.grid', $preview) }}" class="btn btn-secondary align-self-start mt-3">See today's times</a>
                            </div>
                            <div class="card-footer small text-body-secondary px-4 py-3">
                                <i class="bi bi-clock me-1" aria-hidden="true"></i> Book up to 7 days ahead. A new day opens every night at 21:30.
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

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

        <section id="venues" class="px-3 px-md-5 py-5 border-top bg-sidebar" aria-labelledby="venues-title">
            <h2 id="venues-title" class="mb-4">{{ $venues->count() }} {{ Str::plural('venue', $venues->count()) }}</h2>
            <div class="row g-3">
                @foreach ($venues as $name => $facilities)
                    <div class="col-sm-6 col-xl-3">
                        <a href="{{ route('facility.browse') }}" class="photo-tile h-100" style="background-image: url('{{ asset('images/facilities/' . ($photos[$name] ?? 'futsal1.jpg')) }}')">
                            <span class="small">{{ $facilities->pluck('name')->unique()->implode(' · ') }}</span>
                            <span>
                                <span class="d-block h3 mb-1 fw-medium">{{ $name }}</span>
                                <span class="d-block small">{{ $facilities->count() }} {{ Str::plural('facility', $facilities->count()) }}</span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="d-flex flex-wrap gap-3 justify-content-between px-3 px-md-5 py-4 border-top small text-body-secondary">
        <span>TAR UMT Sports &amp; Recreation Office · Jalan Genting Kelang, 53300 KL</span>
        <span>Open 09:00-21:00</span>
    </footer>
</body>
</html>
