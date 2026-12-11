{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@if ($payments->total() === 0 && $friendShares->isEmpty())
    @if ($hasFilters)
        <p class="text-body-secondary mb-3">No payments match these filters. Try clearing some of them.</p>
    @else
        <p class="text-body-secondary mb-3">No payments yet. Book a court to get started.</p>
        <a href="{{ route('facility.browse') }}" class="btn btn-primary">Find a court</a>
    @endif
@endif

<div class="d-flex flex-column gap-4">
    @if ($friendShares->isNotEmpty() && $payments->onFirstPage())
        <section class="card" aria-labelledby="my-shares">
            <div class="card-body">
                <h2 id="my-shares" class="h3 mb-2">Shares you paid</h2>
                @foreach ($friendShares as $share)
                    @php
                        $shareBooking = $share->payment->booking;
                    @endphp
                    <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                        <div>
                            <span class="d-block fw-medium">{{ $shareBooking->unit->facility->name }} {{ $shareBooking->unit->name }}</span>
                            <small class="text-body-secondary">
                                Split share · <span class="font-monospace">{{ $shareBooking->starts_at->format('D j M, H:i') }}-{{ $shareBooking->ends_at->format('H:i') }}</span>
                                @if ($share->status === 'paid')
                                    · <a href="{{ route('payment.share-receipt', $share) }}" class="fw-medium text-body">Receipt</a>
                                @endif
                            </small>
                        </div>
                        <span class="money-row-amount">RM{{ number_format($share->amount, 2) }}</span>
                        <x-status-badge :type="$share->status" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @foreach ($months as $month => $rows)
        <section class="card" @if ($month !== '') aria-labelledby="month-{{ $loop->index }}" @endif>
            <div class="card-body">
                @if ($month !== '')
                    <h2 id="month-{{ $loop->index }}" class="h3 mb-2">{{ $month }}</h2>
                @endif
                @foreach ($rows as $payment)
                    @php
                        $openRefund = $payment->refunds->whereIn('status', ['pending', 'approved'])->first();
                        $type = $payment->typeLabel();
                    @endphp
                    <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                        <div>
                            <span class="d-block fw-medium">{{ $payment->booking->unit->facility->name }} {{ $payment->booking->unit->name }}</span>
                            <small class="text-body-secondary">
                                {{ $type }} · <span class="font-monospace">{{ $payment->booking->starts_at->format('D j M, H:i') }}-{{ $payment->booking->ends_at->format('H:i') }}</span> · {{ $payment->methodLabel() }}
                                @unless ($payment->booking->purpose)
                                    · <a href="{{ route('booking.show-ticket', ['booking' => $payment->booking_id]) }}" class="fw-medium text-body">View booking</a>
                                @endunless
                                @if (in_array($payment->status, ['paid', 'partially_refunded'], true))
                                    · <a href="{{ route('payment.receipt', $payment) }}" class="fw-medium text-body">Receipt</a>
                                    @if ($payment->status === 'partially_refunded')
                                        · RM{{ number_format($payment->refunds->where('status', 'approved')->sum('amount'), 2) }} refunded
                                    @elseif ($openRefund)
                                        · Refund requested
                                    @elseif ($payment->hasRejectedRequest())
                                        · <span class="text-body-secondary">Refund rejected</span>
                                    @elseif ($payment->amount > 0)
                                        · <a href="{{ route('payment.refund-request', ['payment' => $payment->id]) }}" class="fw-medium text-body">Ask for a refund</a>
                                    @endif
                                @elseif ($payment->status === 'partially_refunded')
                                    · <a href="{{ route('payment.receipt', $payment) }}" class="fw-medium text-body">Receipt</a>
                                    · RM{{ number_format($payment->refunds->where('status', 'approved')->sum('amount'), 2) }} refunded
                                @elseif ($payment->status === 'pending')
                                    @if ($payment->shares->isNotEmpty())
                                        · RM{{ number_format($payment->shares->where('status', 'paid')->sum('amount'), 2) }} of RM{{ number_format($payment->amount, 2) }} paid
                                    @endif
                                    · <a href="{{ $payment->shares->isNotEmpty() ? route('payment.split-status', ['payment' => $payment->id]) : route('payment.gateway', ['payment' => $payment->id]) }}" class="fw-medium text-body">{{ $payment->shares->isNotEmpty() ? 'Split status' : 'Pay' }}</a>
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
