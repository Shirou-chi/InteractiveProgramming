{{-- Author: TAR UMT FBS team (M1-M4) --}}
@php
    $adminNav = [
        'Overview' => [
            ['route' => 'payment.admin.reports', 'icon' => 'bi-bar-chart', 'label' => 'Reports', 'patterns' => ['admin/reports*']],
        ],
        'Payments' => [
            ['route' => 'payment.admin.promo-codes', 'icon' => 'bi-ticket-perforated', 'label' => 'Promo codes', 'patterns' => ['admin/promo-codes*']],
            ['route' => 'payment.admin.refunds', 'icon' => 'bi-arrow-counterclockwise', 'label' => 'Refunds', 'patterns' => ['admin/refunds*']],
        ],
        'Members' => [
            ['route' => 'member.admin.users', 'icon' => 'bi-people', 'label' => 'Users', 'patterns' => ['admin/users*']],
            ...(auth()->user()?->admin?->isSuperAdmin() ? [
                ['route' => 'member.admin.admins', 'icon' => 'bi-person-gear', 'label' => 'Admins', 'patterns' => ['admin/admins*']],
            ] : []),
            ['route' => 'member.admin.appeals', 'icon' => 'bi-flag', 'label' => 'Appeals', 'patterns' => ['admin/appeals*']],
            ['route' => 'member.admin.audit-log', 'icon' => 'bi-file-earmark-text', 'label' => 'Audit log', 'patterns' => ['admin/audit-log*']],
        ],
        'Facilities' => [
            ['route' => 'facility.admin.facilities', 'icon' => 'bi-layers', 'label' => 'Facilities & units', 'patterns' => ['admin/facilities*']],
            ['route' => 'facility.admin.schedule', 'icon' => 'bi-clock', 'label' => 'Opening hours', 'patterns' => ['admin/schedule*']],
            ['route' => 'facility.admin.pricing', 'icon' => 'bi-tag', 'label' => 'Pricing', 'patterns' => ['admin/pricing*']],
            ['route' => 'facility.admin.closures', 'icon' => 'bi-slash-circle', 'label' => 'Closures', 'patterns' => ['admin/closures*']],
            ['route' => 'facility.admin.damage-reports', 'icon' => 'bi-wrench', 'label' => 'Damage reports', 'patterns' => ['admin/damage-reports*']],
            ['route' => 'facility.admin.equipment', 'icon' => 'bi-box-seam', 'label' => 'Equipment', 'patterns' => ['admin/equipment*']],
        ],
        'Bookings' => [
            ['route' => 'booking.admin.check-in', 'icon' => 'bi-qr-code-scan', 'label' => 'QR check-in', 'patterns' => ['admin/check-in*']],
            ['route' => 'booking.admin.event-approval', 'icon' => 'bi-calendar-event', 'label' => 'Event requests', 'patterns' => ['admin/events*']],
        ],
    ];

    $now = now('Asia/Kuala_Lumpur');
    $adminName = auth()->user()?->name ?? 'Admin';
    $adminInitials = strtoupper(mb_substr($adminName, 0, 2));
    $toReview = $toReview ?? (auth()->check() ? collect(\App\Http\Controllers\AdminHomeController::openItems())->sum('count') : 0);
    $pendingAppeals = $pendingAppeals ?? (auth()->check() ? \App\Models\PenaltyAppeal::where('status', 'pending')->count() : 0);
@endphp
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <a class="visually-hidden-focusable btn btn-primary position-absolute m-2" href="#main">Skip to content</a>

    <div class="d-xl-flex">
    <aside class="admin-sidebar">
        <div class="offcanvas-xl offcanvas-start" tabindex="-1" id="adminNav" aria-labelledby="adminNavLabel">
            <div class="offcanvas-body d-flex flex-column h-100 p-3">
                <div class="d-flex align-items-center mb-3 px-1">
                    <a href="{{ route('admin-home') }}" class="d-flex align-items-center gap-2 text-body text-decoration-none">
                        <span class="brand-mark">T</span>
                        <span class="lh-sm" id="adminNavLabel"><strong class="d-block">TAR UMT</strong><small class="text-body-secondary">Facility Booking</small></span>
                    </a>
                    <button type="button" class="btn-close d-xl-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#adminNav" aria-label="Close menu"></button>
                </div>

                <nav class="admin-nav flex-grow-1 overflow-y-auto mb-3" aria-label="Admin">
                    @foreach ($adminNav as $group => $links)
                        <p class="overline px-2 mt-2 mb-1">{{ $group }}</p>
                        @foreach ($links as $link)
                            @php
                                $active = false;
                                foreach ($link['patterns'] as $pattern) {
                                    if (request()->is($pattern)) {
                                        $active = true;
                                    }
                                }
                            @endphp
                            <a href="{{ route($link['route']) }}" class="admin-nav-link {{ $active ? 'active' : '' }} {{ $link['route'] === 'member.admin.appeals' ? 'appeals-link' : '' }}"
                               @if ($active) aria-current="page" @endif>
                                <i class="bi {{ $link['icon'] }}" aria-hidden="true"></i>{{ $link['label'] }}
                                @if ($link['route'] === 'member.admin.appeals' && $pendingAppeals > 0)
                                    <span class="badge rounded-pill text-bg-primary ms-auto">{{ $pendingAppeals }}</span>
                                @endif
                            </a>
                        @endforeach
                    @endforeach
                </nav>

                <div class="card mt-auto flex-shrink-0">
                    <div class="card-body d-flex align-items-center gap-2 p-3">
                        <span class="avatar text-success bg-success-subtle">{{ $adminInitials }}</span>
                        <div class="lh-sm flex-grow-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-medium">{{ $adminName }}</span>
                                <form action="{{ route('logout') }}" method="post" class="ms-auto">
                                    @csrf
                                    <button type="submit" class="btn btn-link text-body-secondary icon-btn px-2 py-1" aria-label="Sign out"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></button>
                                </form>
                            </div>
                            <small class="text-body-secondary text-nowrap">{{ auth()->user()?->admin?->isSuperAdmin() ? 'Super admin' : 'Facility admin' }}</small>
                            <a href="{{ route('admin.password.edit') }}" class="small d-block mt-1">Change password</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <div class="admin-main">
        <header class="status-strip d-flex align-items-center gap-3">
            <button class="btn btn-secondary btn-sm icon-btn d-xl-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminNav" aria-controls="adminNav" aria-label="Open menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <span class="text-body">Sports Office</span>
            <span class="d-none d-md-inline" aria-hidden="true">·</span>
            <span class="text-body d-none d-md-inline">{{ $now->format('D j M') }}</span>
            <span class="d-none d-md-inline" aria-hidden="true">·</span>
            <span class="text-body d-none d-md-inline">{{ $now->format('H:i') }}</span>

            @if ($toReview > 0)
                <span class="ms-auto d-none d-md-inline">Open items</span>
                <a href="{{ route('admin-home') }}" class="countdown-chip text-decoration-none ms-auto ms-md-0">{{ $toReview }} to review</a>
            @else
                <span class="ms-auto"></span>
            @endif

            <form class="strip-search position-relative d-none d-xl-block" role="search" action="{{ route('member.admin.users') }}">
                <label for="admin-search" class="visually-hidden">Search members or codes</label>
                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-body-secondary" aria-hidden="true"></i>
                <input id="admin-search" type="search" name="q" class="form-control form-control-sm ps-5 bg-transparent border-secondary-subtle" placeholder="Search members or codes">
            </form>
            <button type="button" class="btn btn-secondary btn-sm icon-btn" data-theme-toggle aria-label="Toggle colour theme">
                <i class="bi bi-sun" aria-hidden="true"></i>
                <i class="bi bi-moon" aria-hidden="true"></i>
            </button>
        </header>

        <main id="main" class="px-3 px-md-5 py-4 py-md-5">
            <x-breadcrumbs />
            @yield('content')
        </main>
    </div>
    </div>

    @stack('scripts')
</body>
</html>
