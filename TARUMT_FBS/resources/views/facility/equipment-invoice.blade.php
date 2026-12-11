{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.member')

@section('title', 'Equipment invoice')

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <p class="overline mb-2">Booking BK-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</p>
            <h1 class="mb-2">Equipment invoice</h1>
            <p class="text-body-secondary mb-0">
                {{ $booking->unit->facility->name }} {{ $booking->unit->name }} ·
                {{ $booking->starts_at->format('D j M Y, H:i') }}-{{ $booking->ends_at->format('H:i') }}
            </p>
            @if ($hasPendingInvoice)
                <p class="small text-body-secondary mt-2 mb-0">New and previously unpaid quantities will be combined into this invoice.</p>
            @endif
        </div>
        <a href="{{ route('facility.equipment', ['booking' => $booking->id]) }}" class="btn btn-secondary">Back to equipment</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-lg-7">
            <section class="card h-100" aria-labelledby="rental-lines-title">
                <div class="card-body">
                    <h2 id="rental-lines-title" class="h3 mb-3">Rental items</h2>
                    @foreach ($rentals->groupBy(fn ($rental) => $rental->equipment_id . ':' . number_format($rental->unitPrice(), 2, '.', '')) as $group)
                        @php
                            $rental = $group->first();
                            $quantity = $group->sum('quantity');
                            $lineTotal = $quantity * $rental->unitPrice();
                        @endphp
                        <div class="money-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div>
                                <span class="d-block fw-medium">{{ $rental->equipment->name }}</span>
                                <small class="text-body-secondary">{{ $quantity }} × RM{{ number_format($rental->unitPrice(), 2) }}</small>
                            </div>
                            <span class="money-row-amount">RM{{ number_format($lineTotal, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card h-100" aria-labelledby="invoice-summary-title">
                <div class="card-body">
                    <h2 id="invoice-summary-title" class="h3 mb-3">Invoice summary</h2>
                    <div class="money-row py-2">
                        <span>Equipment rental</span>
                        <span class="money-row-amount">RM{{ number_format($rentalAmount, 2) }}</span>
                    </div>
                    <div class="money-row py-2">
                        <span>Refundable equipment deposit <small class="d-block text-body-secondary">One deposit per rental invoice</small></span>
                        <span class="money-row-amount">RM{{ number_format($depositAmount, 2) }}</span>
                    </div>
                    <div class="money-row py-3 mt-2 border-top">
                        <span class="fw-semibold">Total to pay</span>
                        <span class="money-row-amount fs-3">RM{{ number_format($amount, 2) }}</span>
                    </div>
                    <p class="small text-body-secondary mb-0">The RM100 deposit is refunded when all items on this invoice are returned without damage. Late but undamaged returns still receive the deposit refund, but pause booking for 3 days. Any damage keeps the deposit. Once payment starts, stock is held for 15 minutes; unpaid items are then released automatically.</p>
                </div>
                <div class="card-footer px-4 py-3">
                    <form method="post" action="{{ route('facility.equipment.invoice.pay', ['booking' => $booking->id]) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary w-100">Continue to payment</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
