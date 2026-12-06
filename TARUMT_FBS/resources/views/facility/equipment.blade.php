{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.04 Equipment rental picker --}}
@extends('layouts.member')

@section('title', 'Extras')
@section('user-initials', 'DW')
@section('user-name', 'Daniel Wong')

@php
    // Dummy data: rentable items at the Sports Complex counter for Badminton Court 3, Mon 30 Nov 19:00-21:00
    // qty = what's picked so far, left = stock still free, total = full stock
    $items = [
        ['name' => 'Yonex racket', 'price' => 3.00, 'qty' => 2, 'left' => 14, 'total' => 20],
        ['name' => 'Shuttlecock tube (6)', 'price' => 12.00, 'qty' => 1, 'left' => 30, 'total' => null],
        ['name' => 'Grip tape', 'price' => 2.00, 'qty' => 0, 'left' => 2, 'total' => null],
    ];

    $total = 0;
    $count = 0;
    foreach ($items as $item) {
        $total += $item['price'] * $item['qty'];
        $count += $item['qty'];
    }
@endphp

@section('content')
    <x-page-header number="01" overline="Book · Step 2 of 3" title="Extras" class="mb-4" />

    {{-- Booking steps: Pick a slot (done) > Extras (now) > Pay --}}
    <ol class="list-unstyled d-flex flex-wrap align-items-center gap-2 gap-md-3 mb-5" aria-label="Booking steps">
        <li class="d-flex align-items-center gap-2 text-body-secondary">
            <span class="step-num active"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Pick a slot
        </li>
        <li class="step-line active" aria-hidden="true"></li>
        <li class="d-flex align-items-center gap-2" aria-current="step"><span class="step-num active">2</span>Extras</li>
        <li class="step-line" aria-hidden="true"></li>
        <li class="d-flex align-items-center gap-2 text-body-secondary"><span class="step-num">3</span>Pay</li>
    </ol>

    {{-- Behind the modal (and after closing it): what this step is for + a button to open the picker again --}}
    <p class="font-monospace text-uppercase text-body-secondary mb-2">Badminton Court 3 · Mon 30 Nov · 19:00-21:00</p>
    <p class="text-body-secondary col-lg-7 mb-4">Rent rackets, shuttles or grip tape from the Sports Complex counter. You pay for them with the court on the next step.</p>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#equipment-modal">
            <i class="bi bi-box-seam me-1" aria-hidden="true"></i> Add equipment
        </button>
        <a href="{{ route('payment.checkout') }}" class="btn btn-link fw-semibold text-decoration-none">Skip to payment</a>
    </div>

    {{-- Equipment picker: opens on page load (Figma 2.04 shows it open) --}}
    <div class="modal fade" id="equipment-modal" tabindex="-1" aria-labelledby="equipment-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="get" action="{{ route('payment.checkout') }}">
                <div class="modal-header px-4">
                    <h2 class="modal-title h3 fw-medium" id="equipment-title">Add equipment</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4">
                    <p class="font-monospace text-uppercase text-body-secondary mb-2">Badminton Court 3 · Mon 30 Nov · 19:00-21:00</p>

                    @foreach ($items as $item)
                        <div class="d-flex align-items-center gap-3 py-3 border-bottom" data-item data-price="{{ $item['price'] }}" data-max="{{ $item['left'] }}">
                            <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-3 border bg-body-secondary p-2" aria-hidden="true">
                                <i class="bi bi-box fs-5"></i>
                            </span>
                            <div class="flex-grow-1">
                                <div id="item-{{ $loop->index }}">{{ $item['name'] }}</div>
                                <small class="{{ $item['left'] <= 2 ? 'text-warning' : 'text-body-secondary' }}">
                                    RM{{ number_format($item['price'], 2) }} ·
                                    @if ($item['left'] <= 2)
                                        only {{ $item['left'] }} left
                                    @elseif ($item['total'])
                                        {{ $item['left'] }} of {{ $item['total'] }} left
                                    @else
                                        {{ $item['left'] }} left
                                    @endif
                                </small>
                            </div>
                            {{-- Quantity stepper --}}
                            <div class="input-group input-group-sm m2-qty flex-shrink-0" role="group" aria-labelledby="item-{{ $loop->index }}">
                                <button type="button" class="btn btn-secondary" data-step="-1" aria-label="One less">−</button>
                                <input type="text" class="form-control text-center font-monospace" name="qty[]" value="{{ $item['qty'] }}" inputmode="numeric" aria-label="Quantity" readonly>
                                <button type="button" class="btn btn-secondary" data-step="1" aria-label="One more">+</button>
                            </div>
                        </div>
                    @endforeach

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-4">
                        <small class="text-body-secondary col-6">Return by 21:15. Late or damaged returns add a fee.</small>
                        <span class="font-heading fs-1 fw-bold" id="equipment-total">RM{{ number_format($total, 2) }}</span>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary px-4">
                    <a href="{{ route('payment.checkout') }}" class="btn btn-secondary">Skip</a>
                    <button type="submit" class="btn btn-primary" id="equipment-add">Add {{ $count }} items</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Open the picker as soon as the page loads (it's this step's main task)
            new bootstrap.Modal(document.getElementById('equipment-modal')).show();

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
                    document.getElementById('equipment-add').textContent = 'Add ' + count + (count === 1 ? ' item' : ' items');
                });
            });
        });
    </script>
@endpush
