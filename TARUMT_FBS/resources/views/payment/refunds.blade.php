@extends('layouts.member')

@section('title', 'My refunds')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">My refunds</h1>
        <p class="text-body-secondary mb-0">Every refund you have asked for, newest first.</p>
    </header>

    @if ($refunds->isEmpty())
        <p class="text-body-secondary mb-3">No refunds yet. You can ask for one from your payments.</p>
        <a href="{{ route('payment.history') }}" class="btn btn-primary">My payments</a>
    @else
        <section class="card" aria-labelledby="refund-list">
            <div class="card-body">
                <h2 id="refund-list" class="h3 mb-2">Refund requests</h2>
                @foreach ($refunds as $refund)
                    @php
                        $booking = $refund->payment->booking;
                    @endphp
                    <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                        <div>
                            <span class="d-block fw-medium">{{ $booking->unit->facility->name }} {{ $booking->unit->name }}</span>
                            <small class="text-body-secondary">
                                @if ($refund->payment_share_id)
                                    Your share ·
                                @endif
                                <span class="font-monospace">{{ $booking->starts_at->format('D j M, H:i') }}-{{ $booking->ends_at->format('H:i') }}</span>
                                · Requested {{ $refund->requested_at->format('j M Y') }}
                                @if ($refund->status === 'approved')
                                    · Refunded {{ $refund->updated_at->format('j M Y') }}
                                @endif
                            </small>
                        </div>
                        <span class="money-row-amount">RM{{ number_format($refund->amount, 2) }}</span>
                        <x-status-badge :type="$refund->status" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
