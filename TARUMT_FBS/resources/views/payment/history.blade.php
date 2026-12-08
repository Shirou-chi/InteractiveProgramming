@extends('layouts.member')

@section('title', 'Payments')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Payments</h1>
        <p class="text-body-secondary mb-0">RM{{ number_format($paidThisYear, 2) }} paid this year. Every payment and refund on your account.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if ($payments->total() === 0)
        <p class="text-body-secondary mb-3">No payments yet. Book a court to get started.</p>
        <a href="{{ route('facility.browse') }}" class="btn btn-primary">Find a court</a>
    @endif

    <div class="d-flex flex-column gap-4">
        @foreach ($months as $month => $rows)
            <section class="card" aria-labelledby="month-{{ $loop->index }}">
                <div class="card-body">
                    <h2 id="month-{{ $loop->index }}" class="h3 mb-2">{{ $month }}</h2>
                    @foreach ($rows as $payment)
                        @php
                            $openRefund = $payment->refunds->whereIn('status', ['pending', 'approved'])->first();
                            $type = $payment->shares_count ? 'Split' : ucfirst($payment->type);
                        @endphp
                        <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div>
                                <span class="d-block fw-medium">{{ $payment->booking->unit->facility->name }} {{ $payment->booking->unit->name }}</span>
                                <small class="text-body-secondary">
                                    {{ $type }} · <span class="font-monospace">{{ $payment->booking->starts_at->format('D j M, H:i') }}-{{ $payment->booking->ends_at->format('H:i') }}</span> · {{ $payment->methodLabel() }}
                                    @if ($payment->status === 'paid')
                                        · <a href="{{ route('payment.receipt', $payment) }}" class="fw-medium text-body">Receipt</a>
                                        @if ($openRefund)
                                            · Refund requested
                                        @else
                                            · <a href="{{ route('payment.refund-request', ['payment' => $payment->id]) }}" class="fw-medium text-body">Ask for a refund</a>
                                        @endif
                                    @elseif ($payment->status === 'pending')
                                        · <a href="{{ route('payment.gateway', ['payment' => $payment->id]) }}" class="fw-medium text-body">Pay</a>
                                    @endif
                                </small>
                            </div>
                            <span class="money-row-amount">RM{{ number_format($payment->amount, 2) }}</span>
                            <x-status-badge :type="$payment->status" />
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @if ($payments->hasPages())
        <nav class="d-flex align-items-center gap-2 mt-3" aria-label="Payment pages">
            <span class="small text-body-secondary me-auto">{{ $payments->firstItem() }}–{{ $payments->lastItem() }} of {{ $payments->total() }}</span>
            @if ($payments->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
            @else <a href="{{ $payments->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
            @if ($payments->hasMorePages()) <a href="{{ $payments->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
            @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
        </nav>
    @endif
@endsection
