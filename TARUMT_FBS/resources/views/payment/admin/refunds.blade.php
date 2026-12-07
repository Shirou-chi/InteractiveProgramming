@extends('layouts.admin')

@section('title', 'Refunds')

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Refunds</h1>
        <p class="text-body-secondary mb-0">{{ $pending->count() }} requests waiting.</p>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (! $selected)
        <p class="text-body-secondary">No refund requests yet.</p>
    @else
        @php
            $selectedPayment = $selected->payment;
            $selectedBooking = $selectedPayment->booking;
            $amount = 'RM' . number_format($selected->amount, 2);
            $details = [
                ['label' => 'Receipt', 'value' => $selectedPayment->receipt_no],
                ['label' => 'Booking', 'value' => $selectedBooking->unit->facility->name . ' ' . $selectedBooking->unit->name . ' · ' . $selectedBooking->starts_at->format('j M H:i')],
                ['label' => 'Paid with', 'value' => $selectedPayment->methodLabel()],
                ['label' => 'Requested', 'value' => $selected->requested_at->format('j M Y H:i')],
            ];
        @endphp

        <div class="row g-4 g-xl-5">
            <div class="col-xl-5">
                <section class="card h-100" aria-labelledby="waiting-title">
                    <div class="card-body">
                        <h2 id="waiting-title" class="h3 mb-3">Requests</h2>
                        <div class="list-group list-group-flush">
                            @foreach ($refunds as $refund)
                                <a href="{{ route('payment.admin.refunds', ['refund' => $refund->id]) }}" class="list-group-item list-group-item-action money-row text-body py-3 {{ $refund->id === $selected->id ? 'border border-primary rounded-3 bg-body-secondary' : 'bg-transparent' }}"
                                   @if ($refund->id === $selected->id) aria-current="true" @endif>
                                    <span>
                                        <span class="d-block fw-medium">{{ $refund->payment->booking->member->user->name }}</span>
                                        <small class="text-body-secondary">{{ $refund->payment->booking->unit->facility->name }} {{ $refund->payment->booking->unit->name }} · {{ $refund->payment->booking->starts_at->format('j M') }}</small>
                                    </span>
                                    <span class="text-end">
                                        <span class="money-row-amount d-block">RM{{ number_format($refund->amount, 2) }}</span>
                                        @if ($refund->status !== 'pending')
                                            <x-status-badge :type="$refund->status" />
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>

                        <button class="btn btn-link p-0 mt-3 text-body text-decoration-underline" type="button"
                                data-bs-toggle="collapse" data-bs-target="#refund-stats" aria-expanded="false" aria-controls="refund-stats">
                            More details
                        </button>
                        <dl id="refund-stats" class="collapse small mt-2 mb-0">
                            <div class="money-row py-2">
                                <dt class="fw-normal text-body-secondary">Approved requests</dt>
                                <dd class="money-row-amount mb-0">RM{{ number_format($approvedTotal, 2) }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>
            </div>

            <div class="col-xl-7">
                <section class="card h-100" aria-labelledby="request-title">
                    <div class="card-body">
                        <h2 id="request-title" class="h3 mb-3">{{ $amount }} to {{ $selectedBooking->member->user->name }}</h2>
                        <dl class="row g-0 mb-4">
                            @foreach ($details as $detail)
                                <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">{{ $detail['label'] }}</dt>
                                <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom">{{ $detail['value'] }}</dd>
                            @endforeach
                            <dt class="col-5 col-sm-4 fw-normal text-body-secondary py-2 border-bottom">Status</dt>
                            <dd class="col-7 col-sm-8 mb-0 py-2 border-bottom"><x-status-badge :type="$selected->status" /></dd>
                        </dl>

                        <p class="fw-medium mb-1">Member says</p>
                        <blockquote class="border-start border-2 ps-3 mb-0">
                            <p class="mb-0">{{ $selected->reason }}</p>
                        </blockquote>
                    </div>
                    @if ($selected->status === 'pending')
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            <form action="{{ route('payment.admin.refunds.approve', $selected) }}" method="post" onsubmit="return confirm('Refund {{ $amount }} to the member through Stripe?')">
                                @csrf
                                <button type="submit" class="btn btn-primary">Approve {{ $amount }}</button>
                            </form>
                            <form action="{{ route('payment.admin.refunds.reject', $selected) }}" method="post">
                                @csrf
                                <button type="submit" class="btn btn-secondary">Reject</button>
                            </form>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    @endif
@endsection
