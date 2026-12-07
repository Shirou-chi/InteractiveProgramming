@extends('layouts.member')

@section('title', 'Split the bill')

@php
    $booking = $payment->booking;
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Split RM{{ number_format($payment->amount, 2) }} with up to {{ $slots }} players</h1>
        <p class="text-body-secondary mb-0">{{ $booking->unit->facility->name }} {{ $booking->unit->name }} · {{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}</p>
    </header>

    <form action="{{ route('payment.split.store') }}" method="post" class="row g-4 g-xl-5">
        @csrf
        <input type="hidden" name="payment_id" value="{{ $payment->id }}">
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="players-title">
                <div class="card-body">
                    <h2 id="players-title" class="h3 mb-3">Players</h2>

                    <div class="money-row py-3">
                        <span>
                            <span class="fw-medium">{{ $booking->member->user->name }} (you)</span>
                            <small class="d-block text-body-secondary">Booker · pays any unpaid share after the deadline</small>
                        </span>
                    </div>

                    @error('emails')
                        <div class="alert alert-danger" role="alert">{{ $message }}</div>
                    @enderror

                    @error('stripe')
                        <div class="alert alert-danger" role="alert">{{ $message }}</div>
                    @enderror

                    @for ($i = 0; $i < $slots; $i++)
                        <div class="py-3 border-top">
                            <label for="email-{{ $i }}" class="form-label">Player {{ $i + 2 }} email</label>
                            <input type="email" id="email-{{ $i }}" name="emails[]" value="{{ old('emails.' . $i) }}" class="form-control @error('emails.' . $i) is-invalid @enderror" placeholder="name@student.tarc.edu.my"
                                   @error('emails.' . $i) aria-invalid="true" aria-describedby="email-{{ $i }}-error" @enderror>
                            @error('emails.' . $i)
                                <div id="email-{{ $i }}-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endfor
                </div>
                <div class="card-footer small text-body-secondary d-flex gap-2 px-4 py-3">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Everyone pays an equal share, rounded down to the sen. You pay the leftover sen, so the total stays RM{{ number_format($payment->amount, 2) }}.</span>
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="summary-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="summary-title" class="h3 mb-3">Summary</h2>
                    <dl class="mb-0">
                        <div class="money-row py-2 border-bottom">
                            <dt class="fw-normal text-body-secondary">Total</dt>
                            <dd class="money-row-amount mb-0">RM{{ number_format($payment->amount, 2) }}</dd>
                        </div>
                        <div class="money-row py-2">
                            <dt class="fw-normal text-body-secondary">Everyone pays by</dt>
                            <dd class="money-row-amount mb-0">{{ $deadline->format('D j M, H:i') }}</dd>
                        </div>
                    </dl>
                    <p class="form-text mt-3 mb-0">The court is held until then. After that you pay the rest.</p>
                </div>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary w-100" data-busy-label="Splitting…">Split and send requests</button>
                </div>
            </section>
        </div>
    </form>
@endsection
