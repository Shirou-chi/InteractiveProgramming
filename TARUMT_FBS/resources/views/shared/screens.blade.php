{{-- Module: Shared | Owner: whole team | Screens index: every screen grouped by module, with ID, title, owner and link --}}
{{-- Mobile frames (S.02m, 1.03m, 3.01m, 3.06m, 4.01m) are the same pages at 375px, so they aren't listed separately. --}}
@php
    // Module => [owner, list of [screen ID, title, route name]]
    $modules = [
        'Shared' => ['Whole team', [
            ['S.01', 'Landing (signed out)', 'landing'],
            ['S.02', 'Member home', 'home'],
            ['S.03', 'Login', 'login'],
            ['S.04', 'Register: choose account type', 'register'],
            ['S.05', 'Register: OTP verify', 'register-otp'],
            ['S.06', 'Forgot password', 'forgot-password'],
            ['S.07', 'Member nav shell (layouts/member)', 'home'],
            ['S.08', 'Admin nav shell (layouts/admin)', 'admin-home'],
        ]],
        'M1 Member & Access' => ['Pee Yong Qin', [
            ['1.01', 'Profile: Alumni ID and family', 'member.profile'],
            ['1.02', 'Penalty and appeal', 'member.penalty'],
            ['1.03', 'Notification centre and email preferences', 'member.notifications'],
            ['1.04', 'Users: search and manage', 'member.admin.users'],
            ['1.04b', 'User detail: verify Alumni ID, change role', 'member.admin.user-detail'],
            ['1.05', 'Appeal review', 'member.admin.appeals'],
            ['1.06', 'Audit log', 'member.admin.audit-log'],
        ]],
        'M2 Facility & Schedule' => ['Ching Yong Le', [
            ['2.01', 'Facility browse', 'facility.browse'],
            ['2.02', 'Facility detail and rules', 'facility.detail'],
            ['2.03', 'Report damage', 'facility.report-damage'],
            ['2.04', 'Equipment rental picker', 'facility.equipment'],
            ['2.05', 'Facilities and units', 'facility.admin.facilities'],
            ['2.06', 'Schedule and peak bands', 'facility.admin.schedule'],
            ['2.07', 'Pricing matrix', 'facility.admin.pricing'],
            ['2.08', 'Closures with reason', 'facility.admin.closures'],
            ['2.09', 'Damage report queue', 'facility.admin.damage-reports'],
            ['2.10', 'Equipment stock and returns', 'facility.admin.equipment'],
        ]],
        'M3 Booking & Queue' => ['Low Jwen Siong', [
            ['3.01', '7-day availability grid', 'booking.grid'],
            ['3.02', 'Book unit: court and 1-2 h', 'booking.book-unit'],
            ['3.03', 'Book shared session (spots left)', 'booking.book-shared'],
            ['3.04', 'Alternatives when full', 'booking.alternatives'],
            ['3.05', "Banned user: can't book", 'booking.banned'],
            ['3.06', 'My Bookings', 'booking.my-bookings'],
            ['3.07', 'QR ticket', 'booking.ticket'],
            ['3.08', 'Cancel and reschedule', 'booking.cancel-reschedule'],
            ['3.09', 'Event request form', 'booking.event-request'],
            ['3.10', 'Event request status', 'booking.event-status'],
            ['3.11', 'Open match browse and join', 'booking.open-match'],
            ['3.12', 'Post spare places', 'booking.post-spare'],
            ['3.13', 'QR check-in (staff)', 'booking.admin.check-in'],
            ['3.14', 'Event request approval', 'booking.admin.event-approval'],
        ]],
        'M4 Payment & Reporting' => ['Koh Kai Minn', [
            ['4.01', 'Checkout with full price breakdown', 'payment.checkout'],
            ['4.02', 'Simulated payment gateway', 'payment.gateway'],
            ['4.03', 'Payment success and PDF receipt', 'payment.success'],
            ['4.04', 'Split payment: pick players', 'payment.split-pick'],
            ['4.05', 'Split payment: status and pay my share', 'payment.split-status'],
            ['4.06', 'Event payment: deposit and balance', 'payment.event-deposit'],
            ['4.07', 'Payment history', 'payment.history'],
            ['4.08', 'Refund request', 'payment.refund-request'],
            ['4.09', 'Promo code management', 'payment.admin.promo-codes'],
            ['4.10', 'Refunds', 'payment.admin.refunds'],
            ['4.11', 'Reports dashboard', 'payment.admin.reports'],
        ]],
    ];
@endphp
@section('title', 'Every screen')
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <main id="main" class="px-3 px-md-5 py-5">
        <header class="mb-4 mb-md-5">
            <h1 class="mb-2">Every screen</h1>
            <p class="text-body-secondary mb-0">One link per Figma frame, grouped by module. Phone frames are the same pages at 375px.</p>
        </header>

        {{-- One table with a heading row per module, so the ID / Screen / URL columns line up down the whole page.
             The owner is in the module heading (same for every screen in it). URLs are hidden on phones. --}}
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="overline">
                        <th scope="col">ID</th>
                        <th scope="col">Screen</th>
                        <th scope="col" class="d-none d-md-table-cell">URL</th>
                    </tr>
                </thead>
                @foreach ($modules as $module => [$owner, $screens])
                    <tbody>
                        <tr>
                            <th scope="colgroup" colspan="3" class="h4 fw-semibold pt-5 pb-2">
                                {{ $module }} <span class="small fw-normal text-body-secondary">· {{ $owner }}</span>
                            </th>
                        </tr>
                        @foreach ($screens as [$id, $title, $routeName])
                            <tr>
                                <td class="font-monospace text-body-secondary">{{ $id }}</td>
                                <td><a href="{{ route($routeName) }}">{{ $title }}</a></td>
                                <td class="font-monospace small text-body-secondary d-none d-md-table-cell">{{ route($routeName, [], false) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    </main>
</body>
</html>
