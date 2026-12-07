@extends('layouts.admin')

@section('title', 'Pricing')

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Prices: {{ $facility->name }}</h1>
            <p class="text-body-secondary mb-0">Price per hour, per role and day type. Use 0.00 for free. Leave a box empty to stop that role booking on that day. Checkout adds SST 6% and the RM2.00 platform fee.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('facility.admin.pricing', ['facility' => $facility->id]) }}" class="btn btn-secondary">Discard</a>
            <button type="submit" form="pricing-form" class="btn btn-primary">Save prices</button>
        </div>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="d-flex flex-wrap gap-2 mb-4 mb-md-5" role="group" aria-label="Facility">
        @foreach ($facilities as $item)
            @php $active = $item->id === $facility->id; @endphp
            <a href="{{ route('facility.admin.pricing', ['facility' => $item->id]) }}" class="btn btn-sm chip {{ $active ? 'active' : '' }}"
               @if ($active) aria-current="page" @endif>{{ $item->name }} · {{ $item->building }}</a>
        @endforeach
    </div>

    <div class="row g-4 g-xl-5">
        <div class="col-xl-8">
            <form id="pricing-form" class="card h-100" method="post" action="{{ route('facility.admin.pricing.update', $facility) }}" aria-labelledby="matrix-title">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <h2 id="matrix-title" class="h3 mb-3">Price per role (RM)</h2>
                    @php $membersCanBook = $facility->prices->whereIn('role', ['student', 'staff'])->isNotEmpty(); @endphp
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="members-can-book" name="members_can_book" value="1" @checked($errors->any() ? old('members_can_book') : $membersCanBook)>
                        <label class="form-check-label" for="members-can-book">Students &amp; staff can book (free)</label>
                    </div>
                    <div class="table-responsive position-relative">
                        <table class="table align-middle m2-wide mb-3">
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
                                            <td class="text-end text-body-secondary">Free</td>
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
