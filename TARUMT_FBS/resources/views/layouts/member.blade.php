{{-- Module: Shared | Owner: whole team | Screen S.07 Member shell: icon rail + status strip, bottom nav under 768px --}}
{{-- Use: @extends('layouts.member') + @section('title', '...') + @section('content') ... @endsection. Page JS: @push('scripts') --}}
@php
    // Rail items. patterns = the URLs that light the item up ("*" means "anything after this").
    // No Events tab: event requests start from a facility page, and their status lives under Bookings (/events*).
    $railLinks = [
        ['route' => 'home', 'icon' => 'bi-house', 'label' => 'Home', 'patterns' => ['home']],
        ['route' => 'facility.browse', 'icon' => 'bi-grid', 'label' => 'Facilities', 'patterns' => ['facilities*', 'book/*']],
        ['route' => 'booking.my-bookings', 'icon' => 'bi-ticket-perforated', 'label' => 'Bookings', 'patterns' => ['bookings*', 'events*']],
        ['route' => 'booking.open-match', 'icon' => 'bi-people', 'label' => 'Matches', 'patterns' => ['matches*']],
        ['route' => 'payment.history', 'icon' => 'bi-credit-card', 'label' => 'Payments', 'patterns' => ['payments*', 'checkout*', 'split*']],
    ];

    // Bottom nav on phones (S.02m): Home, Bookings, Alerts, Profile
    $bottomLinks = [
        ['route' => 'home', 'icon' => 'bi-house', 'label' => 'Home', 'patterns' => ['home']],
        ['route' => 'booking.my-bookings', 'icon' => 'bi-ticket-perforated', 'label' => 'Bookings', 'patterns' => ['bookings*', 'events*']],
        ['route' => 'member.notifications', 'icon' => 'bi-bell', 'label' => 'Alerts', 'patterns' => ['notifications']],
        ['route' => 'member.profile', 'icon' => 'bi-person', 'label' => 'Profile', 'patterns' => ['profile', 'penalties']],
    ];

    // Status strip clock (Malaysia time). New slots open every night at 21:30 for the day 7 days ahead.
    $now = now('Asia/Kuala_Lumpur');
@endphp
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <a class="visually-hidden-focusable btn btn-primary position-absolute m-2" href="#main">Skip to content</a>

    {{-- From 768px the rail column and the main area sit side by side (d-md-flex). The rail column is as tall as
         the page, so its dark background reaches the bottom; the icons inside stay on screen (sticky). --}}
    <div class="d-md-flex">
    {{-- Icon rail (768px and up) --}}
    <div class="app-rail-col d-none d-md-block">
    <nav class="app-rail" aria-label="Main">
        <a href="{{ route('home') }}" class="brand-mark mb-4" aria-label="TAR UMT Facility Booking home">T</a>
        @foreach ($railLinks as $link)
            @php
                // Active when the current URL matches one of the link's patterns
                $active = false;
                foreach ($link['patterns'] as $pattern) {
                    if (request()->is($pattern)) {
                        $active = true;
                    }
                }
            @endphp
            <a href="{{ route($link['route']) }}" class="rail-link {{ $active ? 'active' : '' }}"
               @if ($active) aria-current="page" @endif>
                <i class="bi {{ $link['icon'] }}" aria-hidden="true"></i>{{ $link['label'] }}
            </a>
        @endforeach

        <a href="{{ route('member.notifications') }}" class="rail-link mt-auto position-relative" aria-label="Notifications">
            <i class="bi bi-bell" aria-hidden="true"></i>
            <span class="dot text-primary position-absolute top-0 end-0 me-3 mt-3"></span>
        </a>
        {{-- Signed-in member: Aisyah Rahman by default. A page can change it with @section('user-initials', 'DW') + @section('user-name', 'Daniel Wong') --}}
        {{-- Photo: a page can set @section('user-photo', '/images/...'), else the initials show.
             data-user-avatar = the initials; app.js swaps in the photo the member picked on /profile. --}}
        <a href="{{ route('member.profile') }}" class="avatar mt-2" aria-label="Profile: @yield('user-name', 'Aisyah Rahman')" data-user-avatar="@yield('user-initials', 'AR')">
            @hasSection('user-photo')
                <img src="@yield('user-photo')" alt="">
            @else
                @yield('user-initials', 'AR')
            @endif
        </a>
    </nav>
    </div>

    <div class="app-main">
        {{-- Status strip (768px and up) --}}
        <header class="status-strip d-none d-md-flex align-items-center gap-3 text-nowrap">
            <span class="text-body">{{ $now->format('D j M') }}</span>
            <span aria-hidden="true">·</span>
            <span class="text-body">{{ $now->format('H:i') }}</span>
            {{-- Campus label only from 1200px, so the strip stays on one line at 992-1199px --}}
            <span class="d-none d-xl-inline" aria-hidden="true">·</span>
            <span class="text-body d-none d-xl-inline">KL Setapak</span>

            <span class="ms-auto d-none d-lg-inline">Next release · {{ $now->copy()->addDays(7)->format('D j M') }}</span>
            <span class="countdown-chip ms-auto ms-lg-0" data-countdown="21:30" aria-label="Time until next slot release">--:--:--</span>

            <form class="strip-search position-relative d-none d-lg-block" role="search" action="{{ route('facility.browse') }}">
                <label for="strip-search" class="visually-hidden">Search a sport or court</label>
                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
                <input id="strip-search" type="search" name="q" class="form-control form-control-sm ps-5 bg-transparent border-secondary-subtle" placeholder="Search a sport or court">
            </form>
        </header>

        {{-- Phone top bar (under 768px) --}}
        <header class="d-flex d-md-none align-items-center gap-2 px-3 py-2 border-bottom">
            <a href="{{ route('home') }}" class="brand-mark" aria-label="TAR UMT Facility Booking home">T</a>
            <span class="h4 mb-0 ms-1">@yield('title', 'Home')</span>
            <a href="{{ route('member.notifications') }}" class="btn btn-secondary rounded-circle ms-auto px-2 py-1" aria-label="Notifications">
                <i class="bi bi-bell" aria-hidden="true"></i>
            </a>
        </header>

        <main id="main" class="px-3 px-md-5 py-4 py-md-5">
            @yield('content')
        </main>
    </div>
    </div>

    {{-- Bottom nav (under 768px) --}}
    <nav class="bottom-nav d-md-none" aria-label="Main">
        @foreach ($bottomLinks as $link)
            @php
                // Same check as the rail above
                $active = false;
                foreach ($link['patterns'] as $pattern) {
                    if (request()->is($pattern)) {
                        $active = true;
                    }
                }
            @endphp
            <a href="{{ route($link['route']) }}" class="rail-link {{ $active ? 'active' : '' }}"
               @if ($active) aria-current="page" @endif>
                <i class="bi {{ $link['icon'] }}" aria-hidden="true"></i>{{ $link['label'] }}
            </a>
        @endforeach
    </nav>

    @stack('scripts')
</body>
</html>
