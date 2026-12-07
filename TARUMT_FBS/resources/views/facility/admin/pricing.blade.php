@extends('layouts.admin')

@section('title', 'Pricing')

@php
    $per = $facility->booking_mode === 'shared' ? 'session' : 'hour';
    $membersCanBook = $errors->any() ? (bool) old('members_can_book') : $facility->prices->whereIn('role', ['student', 'staff'])->isNotEmpty();
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Prices: {{ $facility->name }}</h1>
            <p class="text-body-secondary mb-0">Price per {{ $per }}, per role and day type. Use 0.00 for free. Leave a box empty to stop that role booking on that day. Checkout adds SST 6% and the RM2.00 platform fee.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('facility.admin.pricing', ['facility' => $facility->id]) }}" class="btn btn-secondary">Discard</a>
            <button type="submit" form="pricing-form" class="btn btn-primary">Save prices</button>
        </div>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <form method="get" action="{{ route('facility.admin.pricing') }}" class="row g-2 align-items-end d-md-none mb-4">
        <div class="col">
            <x-dropdown label="Facility" name="facility" id="facility-picker" :options="$facilities->mapWithKeys(fn ($item) => [$item->id => $item->name . ' · ' . $item->building])->all()" :selected="$facility->id" />
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-secondary">Show</button>
        </div>
    </form>

    <div class="d-none d-md-flex flex-wrap gap-2 mb-4 mb-md-5" role="group" aria-label="Facility">
        @foreach ($facilities as $item)
            @php $active = $item->id === $facility->id; @endphp
            <a href="{{ route('facility.admin.pricing', ['facility' => $item->id]) }}" class="btn btn-sm chip {{ $active ? 'active' : '' }}"
               @if ($active) aria-current="page" @endif>{{ $item->name }} · {{ $item->building }}</a>
        @endforeach
    </div>

    <div class="row g-4 g-xl-5">
        <div class="col-12">
            <form id="pricing-form" class="card h-100" data-focus-error method="post" action="{{ route('facility.admin.pricing.update', $facility) }}" aria-labelledby="matrix-title">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <h2 id="matrix-title" class="h3 mb-3">Price per {{ $per }} (RM)</h2>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="members-can-book" name="members_can_book" value="1" @checked($membersCanBook)>
                        <label class="form-check-label" for="members-can-book">Students &amp; staff can book (free)</label>
                    </div>
                    <div class="table-responsive position-relative">
                        <table class="table align-middle mb-3">
                            <thead>
                                <tr class="overline">
                                    <th scope="col">Role</th>
                                    @foreach ($dayTypes as $dayType)
                                        <th scope="col" class="text-end">{{ ucfirst($dayType) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (['student', 'staff'] as $role)
                                    <tr>
                                        <th scope="row" class="fw-normal text-nowrap"><x-status-badge :type="$role" /></th>
                                        @foreach ($dayTypes as $dayType)
                                            <td class="text-end text-body-secondary" data-member-price>{{ $membersCanBook ? 'Free' : 'Not open' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                                @foreach ($paidRoles as $role)
                                    <tr>
                                        <th scope="row" class="fw-normal text-nowrap"><x-status-badge :type="$role" /></th>
                                        @foreach ($dayTypes as $dayType)
                                            @php
                                                $field = 'prices.' . $role . '.' . $dayType;
                                                $price = $facility->prices->where('role', $role)->where('day_type', $dayType)->first();
                                            @endphp
                                            <td>
                                                <label for="price-{{ $role }}-{{ $dayType }}" class="visually-hidden">{{ ucfirst($role) }}, {{ $dayType }} (RM)</label>
                                                <input id="price-{{ $role }}-{{ $dayType }}" name="prices[{{ $role }}][{{ $dayType }}]"
                                                       class="form-control font-monospace text-end @error($field) is-invalid bg-danger-subtle text-danger @enderror"
                                                       value="{{ old($field, $price?->amount) }}" inputmode="decimal"
                                                       @error($field) aria-invalid="true" aria-describedby="pricing-error" @enderror>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($errors->any())
                        <div id="pricing-error" class="text-danger" role="alert">
                            @foreach ($errors->all() as $message)
                                <p class="d-flex gap-2 mb-1"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>{{ $message }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var box = document.getElementById('members-can-book');
            box.addEventListener('change', function () {
                document.querySelectorAll('[data-member-price]').forEach(function (cell) {
                    cell.textContent = box.checked ? 'Free' : 'Not open';
                });
            });
        });
    </script>
@endpush
