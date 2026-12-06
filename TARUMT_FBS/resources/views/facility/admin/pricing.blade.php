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
    <x-page-header number="01" overline="Pricing · Futsal Court" title="Price per 2-hour block.">
        <div class="w-100"><p class="fs-5 text-body-secondary col-xl-8 mb-0">Per role and time band. Use 0.00 for free. Checkout adds SST 6% and the RM2.00 platform fee.</p></div>
        <button type="submit" form="pricing-form" class="btn btn-primary btn-sm">Save prices</button>
        <a href="{{ route('facility.admin.pricing') }}" class="btn btn-link btn-sm text-decoration-none">Discard</a>
    </x-page-header>

    {{-- Facility picker --}}
    <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Facility">
        @foreach ($facilities as $facility)
            <a href="{{ route('facility.admin.pricing') }}" class="btn btn-sm rounded-pill {{ $facility === 'Futsal Court' ? 'btn-primary' : 'btn-secondary' }}"
               @if ($facility === 'Futsal Court') aria-current="page" @endif>{{ $facility }}</a>
        @endforeach
    </div>

    <div class="row gx-4 gx-md-5 gy-5">
        {{-- Price matrix: scrolls sideways inside its own box on phones --}}
        <div class="col-xl-8">
            <form id="pricing-form" method="get" action="{{ route('facility.admin.pricing') }}">
                <div class="table-responsive position-relative">{{-- relative: keeps the hidden labels inside the scroll box --}}
                    <table class="table align-middle m2-wide mb-3">
                        <thead>
                            <tr class="overline">
                                <th scope="col">Role</th>
                                @foreach ($bands as $label)
                                    <th scope="col">{{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($prices as $row)
                                <tr>
                                    <th scope="row" class="fw-normal text-nowrap py-4">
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
                                                   class="form-control font-monospace {{ $invalid ? 'is-invalid bg-danger-subtle text-danger' : '' }} {{ $editing ? 'border-primary' : '' }}"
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
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>Public · Weekend peak can't be negative. Enter 0.00 or more.
                </p>
            </form>
        </div>

        {{-- 02 Checkout preview --}}
        <aside class="col-xl-4" aria-label="Checkout preview">
            <x-section-heading number="02" overline="Checkout preview" />
            <p class="font-monospace text-uppercase text-body-secondary mb-2">Alumni · Sat 28 Nov · 15:00</p>
            @foreach ($preview as $line)
                <div class="d-flex justify-content-between gap-3 py-4 border-bottom">
                    <span>{{ $line['label'] }}</span>
                    <span class="font-monospace">{{ $line['amount'] }}</span>
                </div>
            @endforeach
            <div class="d-flex align-items-center justify-content-between gap-3 py-4">
                <span>Total</span>
                <span class="score-num">RM134.50</span>
            </div>
        </aside>
    </div>
@endsection
