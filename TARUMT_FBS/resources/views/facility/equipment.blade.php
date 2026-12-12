{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.member')

@section('title', 'Extras')

@php
    $unpaidGroups = $unpaidRentals->groupBy(fn ($rental) => $rental->equipment_id . ':' . number_format($rental->unitPrice(), 2, '.', ''));
    $paidGroups = $paidRentals->groupBy('payment_id');
    $existingCheckoutUrl = $booking
        ? ($canReviewInvoice
            ? route('facility.equipment.invoice', ['booking' => $booking->id])
            : ($continuePayment ? route('payment.gateway', ['payment' => $continuePayment->id]) : ''))
        : '';
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Extras</h1>
        @if ($booking)
            <p class="text-body-secondary mb-3">{{ $booking->unit->facility->name }} {{ $booking->unit->name }} · {{ $booking->starts_at->format('D j M') }} · {{ $booking->starts_at->format('H:i') }}-{{ $booking->ends_at->format('H:i') }}. Choose equipment for this booking. Your selection is saved only when you click Go to checkout.</p>
        @endif
        <ol class="list-unstyled d-flex flex-wrap align-items-center gap-2 gap-md-3 mb-0" aria-label="Booking steps">
            <li class="d-flex align-items-center gap-2 text-body-secondary">
                <span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Pick a slot
            </li>
            <li class="step-line active" aria-hidden="true"></li>
            <li class="d-flex align-items-center gap-2" aria-current="step"><span class="step-num active">2</span>Equipment</li>
            <li class="step-line" aria-hidden="true"></li>
            <li class="d-flex align-items-center gap-2 text-body-secondary"><span class="step-num">3</span>Pay</li>
        </ol>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (! $booking)
        <p class="text-body-secondary">You have no upcoming bookings. <a href="{{ route('facility.browse') }}" class="text-body">Book a facility</a> first, then add extras here.</p>
    @else
        <form method="post" action="{{ route('facility.equipment.store', ['booking' => $booking->id]) }}">
            @csrf
            <div class="row g-4 g-xl-5">
                <div class="col-lg-7">
                    <section class="card h-100" aria-labelledby="items-title">
                        <div class="card-body">
                            <h2 id="items-title" class="h3 mb-2">Choose equipment</h2>
                            @error('qty')
                                <div class="alert alert-danger" role="alert">{{ $message }}</div>
                            @enderror
                            @forelse ($items as $item)
                                @php $equipment = $item['equipment']; @endphp
                                <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}" data-item data-price="{{ $equipment->rental_price }}" data-max="{{ $item['left'] }}">
                                    <div>
                                        <span id="item-{{ $equipment->id }}" class="d-block">{{ $equipment->name }}</span>
                                        <small class="{{ $item['left'] <= 2 ? 'text-warning' : 'text-body-secondary' }}">
                                            @if ($item['left'] <= 2)
                                                Only {{ $item['left'] }} left
                                            @else
                                                {{ $item['left'] }} of {{ $equipment->stock }} left
                                            @endif
                                        </small>
                                        @error('qty.' . $equipment->id)
                                            <small class="d-block text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                    <span class="money-row-amount">RM{{ number_format($equipment->rental_price, 2) }}</span>
                                    <div class="input-group input-group-sm m2-qty" role="group" aria-labelledby="item-{{ $equipment->id }}">
                                        <button type="button" class="btn btn-secondary" data-step="-1" aria-label="One less">−</button>
                                        <input type="text" class="form-control text-center font-monospace" name="qty[{{ $equipment->id }}]" value="0" inputmode="numeric" aria-label="Quantity" readonly>
                                        <button type="button" class="btn btn-secondary" data-step="1" aria-label="One more">+</button>
                                    </div>
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0">This facility has no equipment to rent.</p>
                            @endforelse

                            @if ($unpaidGroups->isNotEmpty())
                                <h3 class="h4 mt-4 mb-2">Unpaid equipment</h3>
                                <ul class="list-unstyled mb-0">
                                    @foreach ($unpaidGroups as $group)
                                        @php
                                            $rental = $group->first();
                                            $quantity = $group->sum('quantity');
                                        @endphp
                                        <li class="money-row small text-body-secondary py-1">
                                            <span>{{ $quantity }} × {{ $rental->equipment->name }} <small class="d-block">Unpaid · quantity combined in the invoice</small></span>
                                            <span class="money-row-amount">RM{{ number_format($quantity * $rental->unitPrice(), 2) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($paidGroups->isNotEmpty())
                                <h3 class="h4 mt-4 mb-2">Paid equipment</h3>
                                <ul class="list-unstyled mb-0">
                                    @foreach ($paidGroups as $paymentId => $group)
                                        @php
                                            $paymentTotal = $group->sum(fn ($rental) => $rental->quantity * $rental->unitPrice());
                                        @endphp
                                        <li class="border-bottom py-2">
                                            <div class="d-flex justify-content-between align-items-start gap-3">
                                                <span class="fw-semibold">Receipt items</span>
                                                <span class="money-row-amount">RM{{ number_format($paymentTotal, 2) }}</span>
                                            </div>
                                            <ul class="list-unstyled small text-body-secondary my-2">
                                                @foreach ($group as $rental)
                                                    <li>{{ $rental->quantity }} × {{ $rental->equipment->name }} · RM{{ number_format($rental->quantity * $rental->unitPrice(), 2) }}</li>
                                                @endforeach
                                            </ul>
                                            <small class="text-success">Paid · <a href="{{ route('payment.receipt', ['payment' => $paymentId]) }}" class="text-body">View receipt</a></small>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </section>
                </div>

                <div class="col-lg-5">
                    <section class="card h-100" aria-labelledby="total-title">
                        <div class="card-body">
                            <h2 id="total-title" class="h3 mb-3">Equipment total</h2>
                            <div class="money-row">
                                <span>Unpaid invoice total</span>
                                <span class="money-row-amount fs-3">RM{{ number_format($unbilledTotal, 2) }}</span>
                            </div>
                            <div class="money-row text-body-secondary mt-2">
                                <span>Selected, not saved yet</span>
                                <span class="money-row-amount" id="equipment-total">RM0.00</span>
                            </div>
                            @if ($unpaidRentals->isNotEmpty() && $nextHoldExpiry)
                                <p class="small text-warning mt-3 mb-0">Pay by {{ $nextHoldExpiry->format('j M, H:i') }}. Unpaid equipment holds expire after 15 minutes and release the stock.</p>
                            @endif
                            <p class="small text-warning mt-3 mb-0" id="equipment-unsaved" role="status" hidden></p>
                            <section class="border rounded-3 p-3 mt-4" aria-labelledby="rental-policy-title">
                                <h3 id="rental-policy-title" class="h5 mb-2">Rental and return rules</h3>
                                <ul class="small text-body-secondary mb-0 ps-3">
                                    <li>Collect items after checking in and when your booking starts.</li>
                                    <li>Return items by your booking end time. A 15-minute grace period applies.</li>
                                    <li>Undamaged late returns still receive the deposit refund, but pause booking for 3 days.</li>
                                    <li>Each invoice has one refundable RM100 deposit. It is refunded after all items on that invoice are returned undamaged; damage keeps the deposit.</li>
                                    <li>Unpaid rental stock is held for 15 minutes, then released if the invoice is not paid.</li>
                                </ul>
                            </section>
                        </div>
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            <button type="submit" class="btn btn-primary" id="equipment-checkout" data-existing-href="{{ $existingCheckoutUrl }}" @disabled($existingCheckoutUrl === '')>Go to checkout</button>
                        </div>
                    </section>
                </div>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-step]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var row = button.closest('[data-item]');
                    var input = row.querySelector('input');
                    var qty = Number(input.value) + Number(button.dataset.step);
                    input.value = Math.min(Math.max(qty, 0), Number(row.dataset.max));

                    var total = 0;
                    var count = 0;
                    document.querySelectorAll('[data-item]').forEach(function (item) {
                        var n = Number(item.querySelector('input').value);
                        total += n * Number(item.dataset.price);
                        count += n;
                    });
                    document.getElementById('equipment-total').textContent = 'RM' + total.toFixed(2);
                    var checkout = document.getElementById('equipment-checkout');
                    checkout.disabled = count === 0 && checkout.dataset.existingHref === '';
                    checkout.textContent = count === 0 ? 'Go to checkout' : 'Go to checkout · ' + count + (count === 1 ? ' item' : ' items');
                    var unsaved = document.getElementById('equipment-unsaved');
                    unsaved.hidden = count === 0;
                    unsaved.textContent = count === 0 ? '' : 'Your selection is not saved yet. Click Go to checkout to save it and review the invoice.';
                });
            });

            var form = document.querySelector('form[action*="/facilities/equipment/"]');
            var checkout = document.getElementById('equipment-checkout');

            if (form && checkout) {
                form.addEventListener('submit', function (event) {
                    var count = 0;
                    document.querySelectorAll('[data-item] input[name^="qty"]').forEach(function (input) {
                        count += Number(input.value);
                    });

                    if (count === 0 && checkout.dataset.existingHref) {
                        event.preventDefault();
                        window.location.assign(checkout.dataset.existingHref);
                    } else if (count === 0) {
                        event.preventDefault();
                    }
                });
            }
        });
    </script>
@endpush
