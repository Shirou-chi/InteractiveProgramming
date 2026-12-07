@extends('layouts.member')

@section('title', 'Extras')

@php
    $bookingOptions = [];
    foreach ($bookings as $item) {
        $bookingOptions[$item->id] = $item->unit->facility->name . ' ' . $item->unit->name . ' · ' . $item->starts_at->format('D j M · H:i');
    }
    $savedTotal = $booking ? $booking->rentals->sum(fn ($rental) => $rental->quantity * $rental->equipment->rental_price) : 0;
@endphp

@section('content')
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Extras</h1>
        @if ($booking)
            <p class="text-body-secondary mb-3">{{ $booking->unit->facility->name }} {{ $booking->unit->name }} · {{ $booking->starts_at->format('D j M') }} · {{ $booking->starts_at->format('H:i') }}-{{ $booking->ends_at->format('H:i') }}. Rent gear from the {{ $booking->unit->facility->building }} counter and pay for it with the court.</p>
        @endif
        <ol class="list-unstyled d-flex flex-wrap align-items-center gap-2 gap-md-3 mb-0" aria-label="Booking steps">
            <li class="d-flex align-items-center gap-2 text-body-secondary">
                <span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Pick a slot
            </li>
            <li class="step-line active" aria-hidden="true"></li>
            <li class="d-flex align-items-center gap-2" aria-current="step"><span class="step-num active">2</span>Extras</li>
            <li class="step-line" aria-hidden="true"></li>
            <li class="d-flex align-items-center gap-2 text-body-secondary"><span class="step-num">3</span>Pay</li>
        </ol>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (count($bookingOptions) > 1)
        <form method="get" action="{{ route('facility.equipment') }}" class="d-flex flex-wrap align-items-end gap-2 mb-4">
            <x-dropdown label="Booking" name="booking" id="booking-pick" :options="$bookingOptions" :selected="$booking?->id" />
            <button type="submit" class="btn btn-secondary">Show extras</button>
        </form>
    @endif

    @if (! $booking)
        <p class="text-body-secondary">You have no upcoming bookings. <a href="{{ route('facility.browse') }}" class="text-body">Book a facility</a> first, then add extras here.</p>
    @else
        <form method="post" action="{{ route('facility.equipment.store') }}">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->id }}">
            <div class="row g-4 g-xl-5">
                <div class="col-lg-7">
                    <section class="card h-100" aria-labelledby="items-title">
                        <div class="card-body">
                            <h2 id="items-title" class="h3 mb-2">Rent at the counter</h2>
                            @error('booking_id')
                                <div class="alert alert-danger" role="alert">{{ $message }}</div>
                            @enderror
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

                            @if ($booking->rentals->isNotEmpty())
                                <h3 class="h4 mt-4 mb-2">Already added</h3>
                                <ul class="list-unstyled mb-0">
                                    @foreach ($booking->rentals as $rental)
                                        <li class="money-row small text-body-secondary py-1">
                                            <span>{{ $rental->quantity }} × {{ $rental->equipment->name }}</span>
                                            <span class="money-row-amount">RM{{ number_format($rental->quantity * $rental->equipment->rental_price, 2) }}</span>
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
                                <span>Added to your court booking</span>
                                <span class="money-row-amount fs-3">RM{{ number_format($savedTotal, 2) }}</span>
                            </div>
                            <div class="money-row text-body-secondary mt-2">
                                <span>Picked, not added yet</span>
                                <span class="money-row-amount" id="equipment-total">RM0.00</span>
                            </div>
                            <p class="small text-warning mt-3 mb-0" id="equipment-unsaved" role="status" hidden></p>
                            <p class="small text-body-secondary mt-3 mb-0">Return by {{ $booking->ends_at->copy()->addMinutes(\App\Models\Rental::RETURN_GRACE_MINUTES)->format('H:i') }}. Late or damaged returns add a fee to your profile.</p>
                        </div>
                        <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                            <button type="submit" class="btn btn-primary" id="equipment-add" disabled>Add items</button>
                            <a href="{{ route('payment.checkout', ['booking' => $booking->id]) }}" class="btn btn-secondary" id="equipment-pay" data-href="{{ route('payment.checkout', ['booking' => $booking->id]) }}">Continue to payment</a>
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
                    document.getElementById('equipment-add').textContent = count === 0 ? 'Add items' : 'Add ' + count + (count === 1 ? ' item' : ' items');
                    document.getElementById('equipment-add').disabled = count === 0;
                    var unsaved = document.getElementById('equipment-unsaved');
                    unsaved.hidden = count === 0;
                    unsaved.textContent = count === 0 ? '' : 'Add the picked items, or set them back to 0, before you pay.';
                    var pay = document.getElementById('equipment-pay');
                    pay.classList.toggle('disabled', count > 0);
                    if (count > 0) {
                        pay.removeAttribute('href');
                        pay.setAttribute('aria-disabled', 'true');
                    } else {
                        pay.href = pay.dataset.href;
                        pay.removeAttribute('aria-disabled');
                    }
                });
            });
        });
    </script>
@endpush
