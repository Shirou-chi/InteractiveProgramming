{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.04 Equipment rental picker --}}
@extends('layouts.member')

@section('title', 'Extras')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: rentable items at the Sports Complex counter for Badminton Court 3, Mon 30 Nov 19:00-20:00
    // qty = what's picked so far (nothing yet, so checkout stays RM17.90), left = stock still free, total = full stock
    $items = [
        ['name' => 'Yonex racket', 'price' => 3.00, 'qty' => 0, 'left' => 14, 'total' => 20],
        ['name' => 'Shuttlecock tube (6)', 'price' => 12.00, 'qty' => 0, 'left' => 30, 'total' => null],
        ['name' => 'Grip tape', 'price' => 2.00, 'qty' => 0, 'left' => 2, 'total' => null],
    ];

    $total = 0;
    foreach ($items as $item) {
        $total += $item['price'] * $item['qty'];
    }
@endphp

@section('content')
    {{-- Page header: which booking this is for, then the booking steps (same layout as 4.01 checkout) --}}
    <header class="mb-4 mb-md-5">
        <h1 class="mb-2">Extras</h1>
        <p class="text-body-secondary mb-3">Badminton Court 3 · Mon 30 Nov · 19:00-20:00. Rent gear from the Sports Complex counter and pay for it with the court.</p>
        {{-- Booking steps: Pick a slot (done) > Extras (now) > Pay --}}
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

    {{-- The picker is on the page itself (no pop-up): items left, total + the one main button right.
         Both cards are h-100, so they share a top and bottom edge from 992px. --}}
    <form method="get" action="{{ route('payment.checkout') }}">
        <div class="row g-4 g-xl-5">
            <div class="col-lg-7">
                <section class="card h-100" aria-labelledby="items-title">
                    <div class="card-body">
                        <h2 id="items-title" class="h3 mb-2">Rent at the counter</h2>
                        @foreach ($items as $item)
                            {{-- name + stock | price (right-aligned column) | quantity stepper --}}
                            <div class="money-row money-row-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}" data-item data-price="{{ $item['price'] }}" data-max="{{ $item['left'] }}">
                                <div>
                                    <span id="item-{{ $loop->index }}" class="d-block">{{ $item['name'] }}</span>
                                    <small class="{{ $item['left'] <= 2 ? 'text-warning' : 'text-body-secondary' }}">
                                        @if ($item['left'] <= 2)
                                            Only {{ $item['left'] }} left
                                        @elseif ($item['total'])
                                            {{ $item['left'] }} of {{ $item['total'] }} left
                                        @else
                                            {{ $item['left'] }} left
                                        @endif
                                    </small>
                                </div>
                                <span class="money-row-amount">RM{{ number_format($item['price'], 2) }}</span>
                                {{-- Quantity stepper --}}
                                <div class="input-group input-group-sm m2-qty" role="group" aria-labelledby="item-{{ $loop->index }}">
                                    <button type="button" class="btn btn-secondary" data-step="-1" aria-label="One less">−</button>
                                    <input type="text" class="form-control text-center font-monospace" name="qty[]" value="{{ $item['qty'] }}" inputmode="numeric" aria-label="Quantity" readonly>
                                    <button type="button" class="btn btn-secondary" data-step="1" aria-label="One more">+</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="card h-100" aria-labelledby="total-title">
                    <div class="card-body">
                        <h2 id="total-title" class="h3 mb-3">Equipment total</h2>
                        <div class="money-row">
                            <span>Added to your court booking</span>
                            <span class="money-row-amount fs-3" id="equipment-total">RM{{ number_format($total, 2) }}</span>
                        </div>
                        <p class="small text-body-secondary mt-3 mb-0">Return by 20:15. Late or damaged returns add a fee to your profile.</p>
                    </div>
                    <div class="card-footer d-flex flex-wrap gap-2 px-4 py-3">
                        {{-- Nothing picked: one button "Continue without extras". After a pick: "Add 2 items" + Skip --}}
                        <button type="submit" class="btn btn-primary" id="equipment-add">Continue without extras</button>
                        <a href="{{ route('payment.checkout') }}" class="btn btn-secondary" id="equipment-skip" hidden>Skip</a>
                    </div>
                </section>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // +/- buttons: change the quantity (0 to stock left), then update the total and the button text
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
                    document.getElementById('equipment-add').textContent = count === 0 ? 'Continue without extras' : 'Add ' + count + (count === 1 ? ' item' : ' items');
                    document.getElementById('equipment-skip').hidden = count === 0;
                });
            });
        });
    </script>
@endpush
