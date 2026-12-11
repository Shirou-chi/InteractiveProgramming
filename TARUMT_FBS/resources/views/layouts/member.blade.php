{{-- Author: TAR UMT FBS team (M1-M4) --}}
@php
    $railLinks = [
        ['route' => 'home', 'icon' => 'bi-house', 'label' => 'Home', 'patterns' => ['home']],
        ['route' => 'facility.browse', 'icon' => 'bi-grid', 'label' => 'Facilities', 'patterns' => ['facilities*', 'book/*']],
        ['route' => 'booking.my-bookings', 'icon' => 'bi-ticket-perforated', 'label' => 'Bookings', 'patterns' => ['bookings*', 'events*']],
        ['route' => 'booking.open-match', 'icon' => 'bi-people', 'label' => 'Matches', 'patterns' => ['matches*']],
        ['route' => 'payment.history', 'icon' => 'bi-credit-card', 'label' => 'Payments', 'patterns' => ['payments', 'payments/refund', 'payments/shares/*', 'payments/*/receipt', 'payments/*/calendar.ics', 'payments/booking-lookup', 'checkout*', 'split*']],
        ['route' => 'payment.refunds', 'icon' => 'bi-arrow-counterclockwise', 'label' => 'Refunds', 'patterns' => ['payments/refunds']],
    ];

    $bottomLinks = [
        ['route' => 'home', 'icon' => 'bi-house', 'label' => 'Home', 'patterns' => ['home']],
        ['route' => 'booking.my-bookings', 'icon' => 'bi-ticket-perforated', 'label' => 'Bookings', 'patterns' => ['bookings*', 'events*']],
        ['route' => 'booking.open-match', 'icon' => 'bi-people', 'label' => 'Matches', 'patterns' => ['matches*']],
        ['route' => 'payment.history', 'icon' => 'bi-credit-card', 'label' => 'Payments', 'patterns' => ['payments', 'payments/refund', 'payments/refunds', 'payments/shares/*', 'payments/*/receipt', 'payments/*/calendar.ics', 'payments/booking-lookup', 'checkout*', 'split*']],
        ['route' => 'member.profile', 'icon' => 'bi-person', 'label' => 'Profile', 'patterns' => ['profile', 'penalties']],
    ];

    $now = now('Asia/Kuala_Lumpur');
    $displayName = auth()->user()?->name ?? 'Member';
    $displayInitials = strtoupper(mb_substr($displayName, 0, 2));
    $bellUnread = auth()->check() ? auth()->user()->notifications()->whereNull('read_at')->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <a class="visually-hidden-focusable btn btn-primary position-absolute m-2" href="#main">Skip to content</a>

    <div class="d-xl-flex">
    <div class="app-rail-col d-none d-xl-block">
    <nav class="app-rail" aria-label="Main">
        <a href="{{ route('home') }}" class="brand-mark mb-4" aria-label="TAR UMT Facility Booking home">T</a>
        @foreach ($railLinks as $link)
            @php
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

        <button type="button" class="rail-link mt-auto bg-transparent border-0" data-theme-toggle aria-label="Toggle colour theme">
            <i class="bi bi-sun" aria-hidden="true"></i>
            <i class="bi bi-moon" aria-hidden="true"></i>
        </button>
        <a href="{{ route('member.notifications') }}" class="rail-link position-relative" aria-label="Notifications{{ $bellUnread > 0 ? ', ' . $bellUnread . ' unread' : '' }}" @can('access-member') data-live-bell="{{ route('member.notifications.unread') }}" @endcan>
            <i class="bi bi-bell" aria-hidden="true"></i>
            <span class="dot text-primary position-absolute top-0 end-0 me-3 mt-3" data-bell-dot @if ($bellUnread === 0) hidden @endif></span>
        </a>
        @auth
            <a href="{{ route('member.profile') }}" class="avatar mt-2" aria-label="Profile: @yield('user-name', $displayName)" data-user-avatar="@yield('user-initials', $displayInitials)">
                @hasSection('user-photo')
                    <img src="@yield('user-photo')" alt="">
                @else
                    @yield('user-initials', $displayInitials)
                @endif
            </a>
            <form action="{{ route('logout') }}" method="post" class="mt-2">
                @csrf
                <button type="submit" class="rail-link bg-transparent border-0" aria-label="Sign out"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Sign out</button>
            </form>
        @endauth
    </nav>
    </div>

    <div class="app-main">
        <header class="status-strip d-none d-md-flex align-items-center gap-3 text-nowrap">
            <span class="text-body">{{ $now->format('D j M') }}</span>
            <span aria-hidden="true">·</span>
            <span class="text-body">{{ $now->format('H:i') }}</span>
            <span class="d-none d-xl-inline" aria-hidden="true">·</span>
            <span class="text-body d-none d-xl-inline">KL Setapak</span>

            @php
                $release = \App\Services\BookingRules::nextRelease();
                $releaseDay = $release->copy()->addDays(2)->format('D j M');
            @endphp
            <span class="ms-auto d-none d-lg-inline">Booking for {{ $releaseDay }} opens {{ $release->isToday() ? 'today' : 'tomorrow' }} at {{ $release->format('H:i') }}</span>
            <span class="countdown-chip ms-auto ms-lg-0" data-countdown="{{ \App\Services\BookingRules::RELEASE_TIME }}" title="Time until booking opens for {{ $releaseDay }}" aria-label="Time until booking opens for {{ $releaseDay }}">--:--:--</span>

            <form class="strip-search position-relative d-none d-lg-block" role="search" action="{{ route('facility.browse') }}" @can('access-member') data-search="{{ route('facility.search') }}" @endcan>
                <label for="strip-search" class="visually-hidden">Search a sport or court</label>
                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
                <input id="strip-search" type="search" name="q" class="form-control form-control-sm ps-5 bg-transparent border-secondary-subtle" placeholder="Search a sport or court" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="strip-search-list">
                <ul id="strip-search-list" class="strip-search-list list-group position-absolute shadow" role="listbox" aria-label="Matching facilities and courts" hidden></ul>
                <span class="visually-hidden" role="status" data-search-status></span>
            </form>
        </header>

        <header class="d-flex d-md-none align-items-center gap-2 px-3 py-2 border-bottom">
            <a href="{{ route('home') }}" class="brand-mark" aria-label="TAR UMT Facility Booking home">T</a>
            <span class="h4 mb-0 ms-1">@yield('title', 'Home')</span>
            <button type="button" class="btn btn-secondary rounded-circle icon-btn ms-auto px-2 py-1" data-theme-toggle aria-label="Toggle colour theme">
                <i class="bi bi-sun" aria-hidden="true"></i>
                <i class="bi bi-moon" aria-hidden="true"></i>
            </button>
            <a href="{{ route('member.notifications') }}" class="btn btn-secondary rounded-circle icon-btn position-relative px-2 py-1" aria-label="Notifications{{ $bellUnread > 0 ? ', ' . $bellUnread . ' unread' : '' }}" @can('access-member') data-live-bell="{{ route('member.notifications.unread') }}" @endcan>
                <i class="bi bi-bell" aria-hidden="true"></i>
                <span class="dot text-primary position-absolute top-0 end-0" data-bell-dot @if ($bellUnread === 0) hidden @endif></span>
            </a>
        </header>

        <main id="main" class="px-3 px-md-5 py-4 py-md-5">
            <x-breadcrumbs />
            @yield('content')
        </main>
    </div>
    </div>

    <nav class="bottom-nav d-xl-none" aria-label="Main">
        @foreach ($bottomLinks as $link)
            @php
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
        @auth
            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button type="submit" class="rail-link bg-transparent border-0"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Sign out</button>
            </form>
        @endauth
    </nav>

    @if (request()->routeIs('home', 'member.profile') && auth()->user()?->can('access-member'))
        @php
            $tourAuto = request()->routeIs('home') && ($shares ?? collect())->isEmpty() && empty($unpaid);
        @endphp
        <x-member-tour :auto="$tourAuto" />
    @endif

    @stack('scripts')
</body>
</html>
