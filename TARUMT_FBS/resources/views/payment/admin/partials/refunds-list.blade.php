{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@if ($refunds->total() === 0)
    @php
        $nothing = [];
        if ($filters['q'] !== '') {
            $nothing[] = 'for "' . $filters['q'] . '"';
        }
        if ($filters['status'] !== '') {
            $nothing[] = 'with status ' . \App\Http\Controllers\RefundController::STATUSES[$filters['status']];
        }
        if ($filters['venue'] !== '') {
            $nothing[] = 'at ' . $filters['venue'];
        }
        if ($filters['facility'] !== '') {
            $nothing[] = 'in ' . \App\Models\Facility::find($filters['facility'])?->name;
        }
        if ($filters['from'] !== '' && $filters['to'] !== '') {
            $nothing[] = 'between ' . \Illuminate\Support\Carbon::parse($filters['from'])->format('j M') . ' and ' . \Illuminate\Support\Carbon::parse($filters['to'])->format('j M Y');
        } elseif ($filters['from'] !== '') {
            $nothing[] = 'from ' . \Illuminate\Support\Carbon::parse($filters['from'])->format('j M Y');
        } elseif ($filters['to'] !== '') {
            $nothing[] = 'until ' . \Illuminate\Support\Carbon::parse($filters['to'])->format('j M Y');
        }
        $nothingText = $nothing ? 'Nothing ' . implode(' ', $nothing) . '.' : 'Nothing here.';
        $hint = $filters['q'] !== '' ? 'Check the spelling or widen the dates.' : 'Try wider dates or fewer filters.';
    @endphp
    <div class="card">
        <div class="card-body text-center py-5">
            <h2 class="h4 mb-2">No refunds match these filters</h2>
            <p class="text-body-secondary mx-auto mb-3 empty-text">{{ $nothingText }} {{ $hint }}</p>
            <a href="{{ route('payment.admin.refunds') }}" class="btn btn-secondary btn-sm">Clear all filters</a>
        </div>
    </div>
@else
    @php
        $selectedPayment = $selected->payment;
        $selectedBooking = $selectedPayment->booking;
        $memberName = $selectedBooking->member->user->name;
        $firstName = explode(' ', $memberName)[0];
        $place = $selectedBooking->unit->facility->name . ' ' . $selectedBooking->unit->name;
        $amount = 'RM' . number_format($selected->amount, 2);
        $headingPrefix = ['approved' => 'Approved: ', 'rejected' => 'Rejected: '][$selected->status] ?? 'Refund request: ';
        $paidShares = $selectedPayment->shares->whereIn('status', ['paid', 'refunded']);
        $isEquipment = $selectedPayment->type === 'equipment';
        $isEquipmentDepositRefund = $isEquipment && str_starts_with($selected->reason, 'Automatic: Equipment rental deposit refund');
        $paidWith = $selectedPayment->methodLabel();
        $details = [
            ['label' => 'Receipt', 'value' => $selectedPayment->receipt_no, 'mono' => true],
            ['label' => 'Booking', 'value' => $place . ' · ' . $selectedBooking->starts_at->format('D j M Y, H:i'), 'mono' => false],
            ['label' => 'Venue', 'value' => $selectedBooking->unit->facility->building, 'mono' => false],
            ['label' => 'Paid with', 'value' => $paidWith, 'mono' => true],
            ['label' => 'Requested', 'value' => $selected->requested_at->format('j M Y, H:i'), 'mono' => false],
        ];

        $cancelsBooking = in_array($selectedBooking->status, ['pending', 'confirmed']) && $selectedBooking->starts_at->isFuture();
        if ($isEquipmentDepositRefund) {
            $cancelLine = 'The equipment rental stays active.';
        } elseif ($isEquipment) {
            $cancelLine = 'Cancels the equipment rental.';
        } elseif ($cancelsBooking) {
            $cancelLine = 'Cancels the booking.';
        } else {
            $cancelLine = '';
        }
        $moneyLine = $paidShares->count() > 1 ? 'Money goes back to each person who paid.' : 'Money goes back to ' . $paidWith . '.';

        if ($paidShares->count() > 2) {
            $approveText = 'All ' . $paidShares->count() . ' people who paid get their shares back to the card they paid with.';
        } elseif ($paidShares->count() === 2) {
            $payerNames = $paidShares->map(fn ($share) => explode(' ', $share->member->user->name)[0])->values();
            $approveText = $payerNames[0] . ' and ' . $payerNames[1] . ' get their shares back to the card they paid with.';
        } else {
            $approveText = $firstName . ' gets the money back to the card they paid with.';
        }
        $approveText .= " You can't undo this.";

        $approveRows = [['Refund to ' . ($paidShares->count() > 1 ? 'each payer' : $paidWith), $amount]];
        if ($isEquipmentDepositRefund) {
            $approveRows[] = ['Equipment rental', 'Stays active'];
        } elseif ($isEquipment) {
            $approveRows[] = ['Equipment rental', 'Cancelled'];
        } else {
            $approveRows[] = ['Booking', $cancelsBooking ? 'Cancelled' : 'Stays as it is'];
        }

        $rejectText = ($isEquipment ? 'The equipment rental' : 'The booking') . " stays as it is and no money moves. " . $firstName . " can't ask again for this payment.";
    @endphp

    <div class="row g-4">
        <div class="col-xl-6 {{ $showDetail ? 'd-none d-xl-block' : '' }}">
            <section class="card h-100" aria-labelledby="waiting-title">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                        <h2 id="waiting-title" class="section-mark"><span class="section-mark-num">02</span>Requests</h2>
                        <span class="small text-body-secondary">{{ $refunds->total() }} total</span>
                    </div>
                    <div class="refund-row refund-row-head d-none d-md-grid" aria-hidden="true">
                        <span>Member</span>
                        <span>Status</span>
                        <span class="text-end">Amount</span>
                    </div>
                    <div class="refund-list">
                        @foreach ($refunds as $refund)
                            <a href="{{ route('payment.admin.refunds', array_merge(request()->query(), ['page' => $refunds->currentPage(), 'refund' => $refund->id])) }}" data-live-link
                               class="refund-row {{ $refund->id === $selected->id ? 'is-selected' : '' }}" @if ($refund->id === $selected->id) aria-current="true" @endif>
                                <span class="refund-row-name">{{ $refund->payment->booking->member->user->name }}</span>
                                <small class="refund-row-place">{{ $refund->payment->booking->unit->facility->name }} {{ $refund->payment->booking->unit->name }} · {{ $refund->payment->booking->starts_at->format('j M') }}</small>
                                <x-status-badge :type="$refund->status" class="refund-row-status" />
                                <span class="money-row-amount">RM{{ number_format($refund->amount, 2) }}</span>
                            </a>
                        @endforeach
                    </div>

                    <nav class="d-flex align-items-center gap-2 mt-auto pt-3" aria-label="Refund pages">
                        <span class="small text-body-secondary me-auto">{{ $refunds->firstItem() }}–{{ $refunds->lastItem() }} of {{ $refunds->total() }}</span>
                        @if ($refunds->hasPages())
                            @if ($refunds->onFirstPage())
                                <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">Previous</span>
                            @else
                                <a href="{{ $refunds->previousPageUrl() }}" class="btn btn-secondary btn-sm" rel="prev">Previous</a>
                            @endif
                            @foreach ($refunds->getUrlRange(max(1, $refunds->currentPage() - 2), min($refunds->lastPage(), $refunds->currentPage() + 2)) as $number => $url)
                                <a href="{{ $url }}" class="btn btn-sm page-number d-none d-md-inline-block {{ $number === $refunds->currentPage() ? 'active' : '' }}" @if ($number === $refunds->currentPage()) aria-current="page" @endif aria-label="Page {{ $number }}">{{ $number }}</a>
                            @endforeach
                            @if ($refunds->hasMorePages())
                                <a href="{{ $refunds->nextPageUrl() }}" class="btn btn-secondary btn-sm" rel="next">Next</a>
                            @else
                                <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">Next</span>
                            @endif
                        @endif
                    </nav>
                </div>
            </section>
        </div>

        <div class="col-xl-6 {{ $showDetail ? 'refund-detail-only' : 'd-none d-xl-block' }}">
            <a href="{{ route('payment.admin.refunds', request()->except('refund')) }}" data-live-link class="d-inline-flex d-xl-none align-items-center gap-2 text-body mb-3">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>All requests
            </a>
            <section class="card h-100" aria-labelledby="request-title">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                        <p class="section-mark mb-0"><span class="section-mark-num">03</span>Request detail</p>
                        <x-status-badge :type="$selected->status" />
                    </div>
                    <h2 id="request-title" class="detail-amount mb-4">
                        <span class="visually-hidden">{{ $headingPrefix }}</span>{{ $amount }}
                        <span class="detail-amount-to">to {{ $memberName }}</span>
                    </h2>

                    <dl class="detail-list mb-4">
                        @foreach ($details as $detail)
                            <div>
                                <dt>{{ $detail['label'] }}</dt>
                                <dd @class(['font-monospace' => $detail['mono']])>{{ $detail['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @if ($paidShares->isNotEmpty())
                        <h3 class="section-mark mb-2">Who paid</h3>
                        <dl class="mb-4">
                            @foreach ($paidShares as $share)
                                <div class="money-row py-2">
                                    <dt class="fw-normal">{{ $share->member->user->name }}</dt>
                                    <dd class="money-row-amount mb-0">RM{{ number_format($share->amount, 2) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    <figure class="member-says mb-0">
                        <figcaption class="member-says-label">Member says</figcaption>
                        <blockquote class="mb-0">
                            <p class="mb-0">{{ $selected->reason }}</p>
                        </blockquote>
                    </figure>
                </div>
                @if ($selected->status === 'pending')
                    <div class="card-footer refund-actions">
                        <p class="small text-body-secondary mb-0">{{ trim($cancelLine . ' ' . $moneyLine) }}</p>
                        <div class="d-flex gap-2">
                            <form action="{{ route('payment.admin.refunds.reject', $selected) }}" method="post" class="flex-fill"
                                  data-confirm-title="Reject this refund?" data-confirm-meta="{{ $selectedPayment->receipt_no }} · {{ $memberName }} · {{ $amount }}"
                                  data-confirm="{{ $rejectText }}" data-confirm-cancel="Keep pending" data-confirm-ok="Reject refund" data-confirm-ok-class="btn-outline-danger">
                                @csrf
                                <input type="hidden" name="page" value="{{ $refunds->currentPage() }}">
                                @foreach (\App\Http\Controllers\RefundController::FILTER_KEYS as $key)
                                    <input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">
                                @endforeach
                                <button type="submit" class="btn btn-secondary w-100">Reject</button>
                            </form>
                            <form action="{{ route('payment.admin.refunds.approve', $selected) }}" method="post" class="flex-fill"
                                  data-confirm-title="Approve {{ $amount }} refund?" data-confirm-meta="{{ $selectedPayment->receipt_no }} · {{ $memberName }} · {{ $place }} · {{ $selectedBooking->starts_at->format('j M H:i') }}"
                                  data-confirm="{{ $approveText }}" data-confirm-rows="{{ json_encode($approveRows) }}" data-confirm-cancel="Keep pending" data-confirm-ok="Approve {{ $amount }}">
                                @csrf
                                <input type="hidden" name="page" value="{{ $refunds->currentPage() }}">
                                @foreach (\App\Http\Controllers\RefundController::FILTER_KEYS as $key)
                                    <input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">
                                @endforeach
                                <button type="submit" class="btn btn-primary w-100 text-nowrap">Approve {{ $amount }}</button>
                            </form>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endif
