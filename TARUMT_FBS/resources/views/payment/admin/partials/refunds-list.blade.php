@if ($refunds->total() === 0)
    <div class="card">
        <div class="card-body text-center py-5">
            <p class="fw-medium mb-1">No refunds match these filters</p>
            <p class="text-body-secondary mb-3">Try a different search or clear the filters.</p>
            <a href="{{ route('payment.admin.refunds') }}" class="btn btn-secondary">Clear filters</a>
        </div>
    </div>
@else
    @php
        $selectedPayment = $selected->payment;
        $selectedBooking = $selectedPayment->booking;
        $amount = 'RM' . number_format($selected->amount, 2);
        $headingPrefix = ['approved' => 'Approved: ', 'rejected' => 'Rejected: '][$selected->status] ?? 'Refund request: ';
        $paidShares = $selectedPayment->shares->whereIn('status', ['paid', 'refunded']);
        $details = [
            ['label' => 'Receipt', 'value' => $selectedPayment->receipt_no],
            ['label' => 'Booking', 'value' => $selectedBooking->unit->facility->name . ' ' . $selectedBooking->unit->name . ' · ' . $selectedBooking->starts_at->format('j M H:i')],
            ['label' => 'Paid with', 'value' => $selectedPayment->methodLabel()],
            ['label' => 'Requested', 'value' => $selected->requested_at->format('j M Y H:i')],
        ];
    @endphp

    <div class="row g-4 g-xl-5">
        <div class="col-xl-5 {{ $showDetail ? 'd-none d-xl-block' : '' }}">
            <section class="card h-100" aria-labelledby="waiting-title">
                <div class="card-body">
                    <h2 id="waiting-title" class="h3 mb-3">Requests</h2>
                    <div class="list-group list-group-flush">
                        @foreach ($refunds as $refund)
                            <a href="{{ route('payment.admin.refunds', array_merge(request()->query(), ['page' => $refunds->currentPage(), 'refund' => $refund->id])) }}" data-live-link
                               class="list-group-item list-group-item-action money-row money-row-3 text-body py-3 {{ $refund->id === $selected->id ? 'border border-primary rounded-3 bg-body-secondary' : 'bg-transparent' }}"
                               @if ($refund->id === $selected->id) aria-current="true" @endif>
                                <span class="d-flex gap-2">
                                    <span class="index-row-id">{{ $refunds->firstItem() + $loop->index }}</span>
                                    <span>
                                        <span class="d-block fw-medium">{{ $refund->payment->booking->member->user->name }}</span>
                                        <small class="text-body-secondary">{{ $refund->payment->booking->unit->facility->name }} {{ $refund->payment->booking->unit->name }} · {{ $refund->payment->booking->starts_at->format('j M') }}</small>
                                    </span>
                                </span>
                                <span class="money-row-amount">RM{{ number_format($refund->amount, 2) }}</span>
                                <x-status-badge :type="$refund->status" />
                            </a>
                        @endforeach
                    </div>

                    @if ($refunds->hasPages())
                        @include('facility.partials.pager', ['items' => $refunds, 'label' => 'Refund pages'])
                    @else
                        <p class="small text-body-secondary mt-3 mb-0">{{ $refunds->firstItem() }}–{{ $refunds->lastItem() }} of {{ $refunds->total() }}</p>
                    @endif

                    <dl class="small mt-3 mb-0">
                        <div class="money-row py-2">
                            <dt class="fw-normal text-body-secondary">Approved requests</dt>
                            <dd class="money-row-amount mb-0">RM{{ number_format($approvedTotal, 2) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-xl-7 {{ $showDetail ? '' : 'd-none d-xl-block' }}">
            <a href="{{ route('payment.admin.refunds', request()->except('refund')) }}" data-live-link class="d-inline-flex d-xl-none align-items-center small mb-3">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to refunds
            </a>
            <section class="card h-100" aria-labelledby="request-title">
                <div class="card-body">
                    <h2 id="request-title" class="h3 mb-3">{{ $headingPrefix }}{{ $amount }} to {{ $selectedBooking->member->user->name }}</h2>
                    <dl class="row g-0 mb-4">
                        @foreach ($details as $detail)
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">{{ $detail['label'] }}</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $detail['value'] }}</dd>
                        @endforeach
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">Status</dt>
                        <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom"><x-status-badge :type="$selected->status" /></dd>
                    </dl>

                    @if ($paidShares->isNotEmpty())
                        <p class="fw-medium mb-1">Who paid</p>
                        <dl class="small mb-4">
                            @foreach ($paidShares as $share)
                                <div class="money-row py-2">
                                    <dt class="fw-normal text-body-secondary">{{ $share->member->user->name }}</dt>
                                    <dd class="money-row-amount mb-0">RM{{ number_format($share->amount, 2) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    <p class="fw-medium mb-1">Member says</p>
                    <blockquote class="border-start border-2 ps-3 mb-0">
                        <p class="mb-0">{{ $selected->reason }}</p>
                    </blockquote>
                </div>
                @if ($selected->status === 'pending')
                    <div class="card-footer d-grid gap-2 d-sm-flex flex-sm-row-reverse px-4 py-3">
                        <form action="{{ route('payment.admin.refunds.approve', $selected) }}" method="post" data-confirm-title="Approve this refund?" data-confirm="Refund {{ $amount }} to {{ $selectedBooking->member->user->name }}? {{ $selectedPayment->type === 'equipment' ? 'The equipment rental' : 'The booking' }} will be cancelled." data-confirm-ok="Approve refund">
                            @csrf
                            <input type="hidden" name="page" value="{{ $refunds->currentPage() }}">
                            <button type="submit" class="btn btn-primary w-100">Approve {{ $amount }}</button>
                        </form>
                        <form action="{{ route('payment.admin.refunds.reject', $selected) }}" method="post" data-confirm-title="Reject this refund?" data-confirm="Reject this {{ $amount }} refund? The member can't ask again for this payment." data-confirm-ok="Reject refund">
                            @csrf
                            <input type="hidden" name="page" value="{{ $refunds->currentPage() }}">
                            <button type="submit" class="btn btn-secondary w-100">Reject</button>
                        </form>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endif
