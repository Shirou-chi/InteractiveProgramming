{{-- Author: TAR UMT FBS team (M1-M4) --}}
@props(['type', 'label' => null])
@php
    $types = [
        'confirmed'   => ['success', 'Confirmed', true],
        'pending'     => ['warning', 'Pending', true],
        'checked-in'  => ['primary', 'Checked-in', true],
        'no-show'     => ['danger', 'No-show', true],
        'cancelled'   => ['neutral', 'Cancelled', true],
        'on-hold'     => ['info', 'On hold · split', true],
        'paid'        => ['success', 'Paid', true],
        'partly-paid' => ['warning', 'Partly paid', true],
        'unpaid'      => ['neutral', 'Unpaid', true],
        'refunded'    => ['info', 'Refunded', true],
        'partially_refunded' => ['info', 'Partly refunded', true],
        'approved'    => ['success', 'Approved', true],
        'rejected'    => ['danger', 'Rejected', true],
        'failed'      => ['danger', 'Failed', true],
        'student'     => ['student', 'Student', false],
        'staff'       => ['staff', 'Staff', false],
        'alumni'      => ['alumni', 'Alumni', false],
        'public'      => ['public', 'Public', false],
        'unit-based'  => ['neutral', 'Unit-Based', true],
        'shared'      => ['info', 'Shared', true],
        'success'     => ['success', 'Success', true],
        'warning'     => ['warning', 'Warning', true],
        'danger'      => ['danger', 'Danger', true],
        'info'        => ['info', 'Info', true],
        'neutral'     => ['neutral', 'Neutral', true],
    ];
    [$colour, $text, $hasDot] = $types[$type] ?? ['neutral', ucfirst($type), true];
@endphp
<span {{ $attributes->merge(['class' => 'pill pill-' . $colour . ($hasDot ? ' pill-dot' : '')]) }}>{{ $label ?? $text }}</span>
