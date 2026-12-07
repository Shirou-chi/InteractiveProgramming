@extends('layouts.member')

@section('title', 'Refund request')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    $amount = 'RM' . number_format($payment->amount, 2);
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Ask for {{ $amount }} back</h1>
        <p class="text-body-secondary mb-0">{{ $payment->booking->unit->facility->name }} {{ $payment->booking->unit->name }} · {{ $payment->booking->starts_at->format('j M') }} · receipt <span class="font-monospace">{{ $payment->receipt_no }}</span></p>
    </header>

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <form action="{{ route('payment.refund-request.store') }}" method="post" class="card h-100" aria-labelledby="request-title">
                @csrf
                <input type="hidden" name="payment_id" value="{{ $payment->id }}">
                <div class="card-body">
                    <h2 id="request-title" class="h3 mb-3">Your request</h2>
                    <div class="alert alert-warning d-flex gap-3 mb-4">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <p class="text-body mb-0">An admin reviews every refund request before any money goes back.</p>
                    </div>

                    <div class="mb-4">
                        <label for="reason" class="form-label">What happened</label>
                        <textarea id="reason" name="reason" class="form-control @error('reason') is-invalid @enderror" rows="4" maxlength="255" required>{{ old('reason') }}</textarea>
                        @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="money-row pt-3 border-top">
                        <span>
                            <span class="d-block fw-medium">Refund to original payment</span>
                            <small class="text-body-secondary">{{ $payment->methodLabel() }}</small>
                        </span>
                        <span class="money-row-amount">{{ $amount }}</span>
                    </div>

                    <div class="form-check mt-3">
                        <input class="form-check-input @error('confirm') is-invalid @enderror" type="checkbox" name="confirm" id="confirm" value="1" required>
                        <label class="form-check-label" for="confirm">I confirm I want to ask for {{ $amount }} back.</label>
                        @error('confirm')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                    <button type="submit" class="btn btn-primary">Send refund request</button>
                    <a href="{{ route('payment.history') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
