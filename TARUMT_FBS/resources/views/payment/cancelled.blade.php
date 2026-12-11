{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.member')

@section('title', 'Payment cancelled')

@php
    $booking = $payment->booking;
    $place = $booking->unit->facility->name . ' ' . $booking->unit->name;
    $isEvent = (bool) $booking->purpose;
    $cancelRoute = $isEvent ? 'booking.event-cancel' : 'booking.cancel';
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Payment cancelled</h1>
        <p class="text-body-secondary mb-0">{{ $place }} · {{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}</p>
    </header>

    <div class="alert alert-warning" role="status">Payment cancelled. You have not been charged.</div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="card" aria-labelledby="next-title">
        <div class="card-body">
            <h2 id="next-title" class="h3 mb-3">What now?</h2>
            @if ($isEvent)
                <p class="mb-4">Your {{ $payment->type }} of RM{{ number_format($payment->amount, 2) }} is due {{ $payment->due_at->format('D j M, H:i') }}. Pay by then to keep the date.</p>
            @else
                <p class="mb-4">We hold the court for 15 minutes.{{ $payment->due_at ? ' Pay by ' . $payment->due_at->format('H:i') . ' or the court is released.' : '' }}</p>
            @endif
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ $payUrl }}" class="btn btn-primary">Pay now</a>
                <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#cancel-{{ $booking->id }}">Cancel booking</button>
            </div>
        </div>
    </section>

    <x-cancel-modal :id="'cancel-' . $booking->id" :action="route($cancelRoute, ['booking' => $booking->id])"
                    :title="'Cancel ' . $place . ', ' . $booking->starts_at->format('D j M H:i') . '?'"
                    text="The court goes back to other members. If you paid, we refund you automatically." />
@endsection
