{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@extends('layouts.member')

@section('title', 'Refund request')

@php
    $amount = 'RM' . number_format($payment->amount, 2);
    $isSplit = $shares->isNotEmpty();
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">{{ $isSplit ? 'Ask for a refund of the split bill' : 'Ask for ' . $amount . ' back' }}</h1>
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
                        <textarea id="reason" name="reason" class="form-control @error('reason') is-invalid @enderror" rows="4" maxlength="255"
                                  @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror>{{ old('reason') }}</textarea>
                        @error('reason')
                            <div id="reason-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if ($isSplit)
                        <p class="mb-2 pt-3 border-top">Each share goes back to whoever paid it, to the card or account they used. You can't claim your friends' shares as yours.</p>
                        @foreach ($shares as $share)
                            <div class="money-row py-2">
                                <span>
                                    <span class="d-block fw-medium">{{ $share->member->user->name }}{{ $share->member_id === $payment->booking->member_id ? ' (you)' : '' }}</span>
                                    <small class="text-body-secondary">Refunded to their own payment</small>
                                </span>
                                <span class="money-row-amount">RM{{ number_format($share->amount, 2) }}</span>
                            </div>
                        @endforeach
                    @else
                        <div class="money-row pt-3 border-top">
                            <span>
                                <span class="d-block fw-medium">Refund to original payment</span>
                                <small class="text-body-secondary">{{ $payment->methodLabel() }}</small>
                            </span>
                            <span class="money-row-amount">{{ $amount }}</span>
                        </div>
                    @endif

                    <div class="form-check mt-3">
                        <input class="form-check-input @error('confirm') is-invalid @enderror" type="checkbox" name="confirm" id="confirm" value="1"
                               @error('confirm') aria-invalid="true" aria-describedby="confirm-error" @enderror>
                        <label class="form-check-label" for="confirm">{{ $isSplit ? 'I confirm I want to ask for these refunds.' : 'I confirm I want to ask for ' . $amount . ' back.' }}</label>
                        @error('confirm')
                            <div id="confirm-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="card-footer d-flex flex-column-reverse flex-sm-row justify-content-sm-end gap-2 px-4 py-3">
                    <a href="{{ route('payment.history') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" id="send-refund" class="btn btn-primary" data-busy-label="Sending…" disabled>Send refund request</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const confirmBox = document.getElementById('confirm');
        const sendButton = document.getElementById('send-refund');

        function updateSendButton() {
            sendButton.disabled = !confirmBox.checked;
        }

        confirmBox.addEventListener('change', updateSendButton);
        updateSendButton();
    </script>
@endpush
