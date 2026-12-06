{{-- Module: M2 Facility & Schedule | Owner: Ching Yong Le | Screen 2.07 Pricing matrix --}}
@extends('layouts.admin')

@section('title', 'Pricing')

@php
    // Dummy data: Futsal Court prices per 2-hour block (RM), per role and time band.
    // Public weekend peak holds a wrong value (-15.00) to show the error state.
    $bands = ['weekday' => 'Weekday', 'weekday_peak' => 'Weekday peak', 'weekend' => 'Weekend', 'weekend_peak' => 'Weekend peak'];
    $prices = [
        ['role' => 'student', 'label' => 'Student', 'weekday' => '0.00', 'weekday_peak' => '0.00', 'weekend' => '100.00', 'weekend_peak' => '100.00'],
        ['role' => 'staff', 'label' => 'Staff', 'weekday' => '0.00', 'weekday_peak' => '0.00', 'weekend' => '100.00', 'weekend_peak' => '100.00'],
        ['role' => 'alumni', 'label' => 'Alumni', 'weekday' => '100.00', 'weekday_peak' => '100.00', 'weekend' => '125.00', 'weekend_peak' => '125.00'],
        ['role' => 'public', 'label' => 'Public', 'weekday' => '120.00', 'weekday_peak' => '120.00', 'weekend' => '150.00', 'weekend_peak' => '-15.00'],
        ['role' => null, 'label' => 'Guest of Staff', 'weekday' => '50.00', 'weekday_peak' => '50.00', 'weekend' => '100.00', 'weekend_peak' => '100.00'],
        ['role' => null, 'label' => 'Guest of Alumni', 'weekday' => '60.00', 'weekday_peak' => '60.00', 'weekend' => '125.00', 'weekend_peak' => '125.00'],
    ];

    $facilities = ['Badminton Hall', 'Futsal Court', 'Pickleball', 'Tennis', 'Swimming Pool'];

    // Checkout preview for the cell being edited (Alumni, weekend): price + SST 6% + RM2.00 fee
    $preview = [
        ['label' => 'Futsal Court 1 · 2 h', 'amount' => 'RM125.00'],
        ['label' => 'SST 6%', 'amount' => 'RM7.50'],
        ['label' => 'Platform fee', 'amount' => 'RM2.00'],
    ];
@endphp

@section('content')
    {{-- Page header: full width, one main action --}}
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Prices: Futsal Court</h1>
            <p class="text-body-secondary mb-0">Price per 2-hour block, per role and time band. Use 0.00 for free. Checkout adds SST 6% and the RM2.00 platform fee.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('facility.admin.pricing') }}" class="btn btn-secondary">Discard</a>
            <button type="submit" form="pricing-form" class="btn btn-primary">Save prices</button>
        </div>
    </header>

    {{-- Facility picker --}}
    <div class="d-flex flex-wrap gap-2 mb-4 mb-md-5" role="group" aria-label="Facility">
        @foreach ($facilities as $facility)
            <a href="{{ route('facility.admin.pricing') }}" class="btn btn-sm chip {{ $facility === 'Futsal Court' ? 'active' : '' }}"
               @if ($facility === 'Futsal Court') aria-current="page" @endif>{{ $facility }}</a>
        @endforeach
    </div>

    {{-- Matrix left, checkout preview right. Split at 1200px because the matrix needs the width;
         below that the preview sits under it. Both cards are h-100. --}}
    <div class="row g-4 g-xl-5">
        <div class="col-xl-8">
            <form id="pricing-form" class="card h-100" method="get" action="{{ route('facility.admin.pricing') }}" aria-labelledby="matrix-title">
                <div class="card-body">
                    <h2 id="matrix-title" class="h3 mb-3">Price per role (RM)</h2>
                    {{-- Scrolls sideways inside its own box on small screens. relative: keeps the hidden labels inside it. --}}
                    <div class="table-responsive position-relative">
                        <table class="table align-middle m2-wide mb-3">
                            <thead>
                                <tr class="overline">
                                    <th scope="col">Role</th>
                                    @foreach ($bands as $label)
                                        <th scope="col" class="text-end">{{ $label }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($prices as $row)
                                    <tr>
                                        <th scope="row" class="fw-normal text-nowrap">
                                            @if ($row['role'])
                                                <x-status-badge :type="$row['role']" />
                                            @else
                                                {{ $row['label'] }}
                                            @endif
                                        </th>
                                        @foreach ($bands as $key => $label)
                                            @php
                                                $invalid = (float) $row[$key] < 0;
                                                $editing = $row['role'] === 'alumni' && $key === 'weekend'; // the cell the preview is for
                                            @endphp
                                            <td>
                                                <label for="price-{{ $loop->parent->index }}-{{ $key }}" class="visually-hidden">{{ $row['label'] }}, {{ $label }} (RM)</label>
                                                <input id="price-{{ $loop->parent->index }}-{{ $key }}" name="price[{{ $loop->parent->index }}][{{ $key }}]"
                                                       class="form-control font-monospace text-end {{ $invalid ? 'is-invalid bg-danger-subtle text-danger' : '' }} {{ $editing ? 'border-primary' : '' }}"
                                                       value="{{ $row[$key] }}" inputmode="decimal"
                                                       @if ($invalid) aria-invalid="true" aria-describedby="pricing-error" @endif>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p id="pricing-error" class="d-flex gap-2 text-danger mb-0" role="alert">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>Public, weekend peak can't be negative. Enter 0.00 or more.
                    </p>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            {{-- "Total" sits on the card's bottom edge when the card is stretched (mt-auto) --}}
            <section class="card h-100" aria-labelledby="preview-title">
                <div class="card-body d-flex flex-column">
                    <h2 id="preview-title" class="h3 mb-1">Checkout preview</h2>
                    <p class="small text-body-secondary mb-3">Alumni · Sat 28 Nov · 15:00</p>
                    @foreach ($preview as $line)
                        <div class="money-row py-2">
                            <span class="text-body-secondary">{{ $line['label'] }}</span>
                            <span class="money-row-amount">{{ $line['amount'] }}</span>
                        </div>
                    @endforeach
                    <div class="money-row pt-3 mt-auto border-top">
                        <span class="fw-semibold">Total</span>
                        <span class="money-row-amount fs-3">RM134.50</span>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
