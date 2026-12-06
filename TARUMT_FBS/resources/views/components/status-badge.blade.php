{{-- Module: Shared | Owner: whole team | Component: status/role pill (DS "Badges and tags") --}}
{{-- Use: <x-status-badge type="confirmed" />  or  <x-status-badge type="shared" label="Shared · per spot" /> --}}
{{-- For any other status, pick a plain colour and give your own text: <x-status-badge type="warning" label="Open" /> --}}
@props(['type', 'label' => null])
@php
    // type => [colour, default text, show dot?]
    $types = [
        // booking status
        'confirmed'   => ['success', 'Confirmed', true],
        'pending'     => ['warning', 'Pending', true],
        'checked-in'  => ['primary', 'Checked-in', true],
        'no-show'     => ['danger', 'No-show', true],
        'cancelled'   => ['neutral', 'Cancelled', true],
        'on-hold'     => ['info', 'On hold · split', true],
        // payment status
        'paid'        => ['success', 'Paid', true],
        'partly-paid' => ['warning', 'Partly paid', true],
        'unpaid'      => ['neutral', 'Unpaid', true],
        'refunded'    => ['info', 'Refunded', true],
        'failed'      => ['danger', 'Failed', true],
        // roles (no dot)
        'student'     => ['student', 'Student', false],
        'staff'       => ['staff', 'Staff', false],
        'alumni'      => ['alumni', 'Alumni', false],
        'public'      => ['public', 'Public', false],
        // booking mode
        'unit-based'  => ['neutral', 'Unit-Based', true],
        'shared'      => ['info', 'Shared', true],
        'peak'        => ['danger', 'Peak', true],
        // plain colours (pass your own label)
        'success'     => ['success', 'Success', true],
        'warning'     => ['warning', 'Warning', true],
        'danger'      => ['danger', 'Danger', true],
        'info'        => ['info', 'Info', true],
        'neutral'     => ['neutral', 'Neutral', true],
    ];
    [$colour, $text, $hasDot] = $types[$type] ?? ['neutral', ucfirst($type), true];
@endphp
<span {{ $attributes->merge(['class' => 'pill pill-' . $colour . ($hasDot ? ' pill-dot' : '')]) }}>{{ $label ?? $text }}</span>
