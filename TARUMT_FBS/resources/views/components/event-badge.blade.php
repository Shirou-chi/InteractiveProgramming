{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@props(['event'])
@php
    if ($event->status === 'cancelled' && $event->reject_reason) {
        $badge = ['failed', 'Rejected'];
    } elseif ($event->status === 'cancelled') {
        $badge = ['cancelled', null];
    } elseif ($event->status === 'pending' && ! $event->approved_by) {
        $badge = ['pending', null];
    } elseif ($event->status === 'pending') {
        $badge = ['confirmed', 'Approved'];
    } else {
        $badge = [str_replace('_', '-', $event->status), null];
    }
@endphp
<x-status-badge :type="$badge[0]" :label="$badge[1]" />
