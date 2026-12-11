{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.admin')

@section('title', 'Equipment')

@php
    $marks = ['returned' => 'Returned', 'late' => 'Late', 'damaged' => 'Damaged'];
    $fromNew = $errors->newItem->any();
    $fromEdit = $errors->any();
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Equipment</h1>
            <p class="text-body-secondary mb-0">{{ $outNow }} items currently held · {{ $lateToday }} late returns today · {{ $damagedThisMonth }} damaged returns this month.</p>
        </div>
        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#item-modal">Add item</button>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <section class="card" aria-label="Equipment and rental management">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <nav class="nav nav-pills" aria-label="Equipment views">
                    <a class="nav-link {{ $view === 'inventory' ? 'active' : '' }}" href="{{ route('facility.admin.equipment', array_filter(['view' => 'inventory', 'search' => $search, 'building' => $selectedBuilding])) }}" @if ($view === 'inventory') aria-current="page" @endif>Inventory</a>
                    <a class="nav-link {{ $view === 'current' ? 'active' : '' }}" href="{{ route('facility.admin.equipment', array_filter(['view' => 'current', 'search' => $search, 'building' => $selectedBuilding])) }}" @if ($view === 'current') aria-current="page" @endif>Current holding <span class="badge text-bg-secondary ms-1">{{ $currentRentalCount }}</span></a>
                    <a class="nav-link {{ $view === 'past' ? 'active' : '' }}" href="{{ route('facility.admin.equipment', array_filter(['view' => 'past', 'search' => $search, 'building' => $selectedBuilding])) }}" @if ($view === 'past') aria-current="page" @endif>Past rental <span class="badge text-bg-secondary ms-1">{{ $pastRentalCount }}</span></a>
                </nav>
                <form method="get" action="{{ route('facility.admin.equipment') }}" class="row g-2 align-items-end flex-grow-1 justify-content-end" data-auto-filter>
                    <input type="hidden" name="view" value="{{ $view }}">
                    <div class="col-sm-6 col-lg-4">
                        <label for="equipment-search" class="form-label">Search</label>
                        <input id="equipment-search" name="search" value="{{ $search }}" class="form-control" placeholder="Item, venue, unit or member" autocomplete="off">
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <x-dropdown label="Venue" name="building" id="equipment-building" :options="$venueOptions" :selected="$selectedBuilding" />
                    </div>
                    <div class="col-auto">
                        <a href="{{ route('facility.admin.equipment', ['view' => $view]) }}" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>

            @if ($view === 'inventory')
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Item</th><th scope="col">Facility</th><th scope="col" class="text-end">Availability</th><th scope="col" class="text-end">Rental price</th><th scope="col" class="text-end">Actions</th></tr></thead>
                        <tbody>
                        @forelse ($equipment as $item)
                            @php
                                $free = $freeNow[$item->id];
                                $availabilityPercent = $item->stock > 0 ? (int) round($free / $item->stock * 100) : 0;
                                $availabilityTone = $free === 0 ? 'danger' : ($free <= 2 && $free < $item->stock ? 'warning' : 'success');
                                $availabilityLabel = $free === 0 ? 'Out of stock' : ($availabilityTone === 'warning' ? 'Low stock' : 'In stock');
                            @endphp
                            <tr>
                                <th scope="row" class="fw-medium">{{ $item->name }}</th>
                                <td>{{ $item->facility->name }}<span class="d-block small text-body-secondary">{{ $item->facility->building }}</span></td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-block text-start" style="min-width: 9rem; max-width: 12rem; width: 100%">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <span class="fs-5 fw-semibold lh-1">{{ $free }} <span class="fs-6 fw-normal">available</span></span>
                                            <span class="badge text-bg-{{ $availabilityTone }}">{{ $availabilityLabel }}</span>
                                        </div>
                                        <div class="progress mt-2" style="height: .4rem" role="progressbar" aria-label="{{ $free }} of {{ $item->stock }} items available" aria-valuenow="{{ $availabilityPercent }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar bg-{{ $availabilityTone }}" style="width: {{ $availabilityPercent }}%"></div>
                                        </div>
                                        <span class="d-block small text-body-secondary mt-1">{{ $item->stock - $free }} out <span aria-hidden="true">·</span> {{ $item->stock }} total</span>
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">RM{{ number_format($item->rental_price, 2) }}</td>
                                <td class="text-end"><a href="{{ route('facility.admin.equipment', array_filter(['view' => 'inventory', 'equipment' => $item->id, 'page' => $equipment->currentPage(), 'search' => $search, 'building' => $selectedBuilding])) }}" class="btn btn-sm btn-secondary">Edit<span class="visually-hidden"> {{ $item->name }}</span></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-body-secondary">No equipment matches these filters.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @include('facility.partials.pager', ['items' => $equipment, 'label' => 'Inventory pages'])

            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Equipment</th><th scope="col">Member</th><th scope="col">Facility / unit</th><th scope="col" class="text-end">Qty</th>@if ($view === 'current')<th scope="col">Due back</th><th scope="col">Mark return</th>@else<th scope="col">Return status</th><th scope="col">Updated</th><th scope="col" class="text-end">Penalty</th>@endif</tr></thead>
                        <tbody>
                        @forelse ($rentals as $rental)
                            @php
                                $rentalMember = $rental->booking->member->user;
                                $rentalLate = $rental->dueAt()->lt(now());
                            @endphp
                            <tr>
                                <th scope="row" class="fw-medium">{{ $rental->equipment->name }}</th>
                                <td>{{ $rentalMember->name }}</td>
                                <td>{{ $rental->booking->unit->facility->name }}<span class="d-block small text-body-secondary">{{ $rental->booking->unit->name }}</span></td>
                                <td class="text-end">{{ $rental->quantity }}</td>
                                @if ($view === 'current')
                                    <td class="text-nowrap {{ $rentalLate ? 'text-warning' : '' }}">{{ $rental->dueAt()->format('d M Y, H:i') }}{{ $rentalLate ? ' · Late' : '' }}</td>
                                    <td>
                                        <form method="post" action="{{ route('facility.admin.rentals.return', $rental) }}" class="d-flex flex-wrap gap-1">
                                            @csrf @method('PUT')
                                            @foreach ($marks as $key => $label)
                                                <button type="submit" name="return_status" value="{{ $key }}" class="btn btn-sm {{ $rentalLate && $key === 'late' ? 'btn-warning' : 'btn-secondary' }}" @if ($key !== 'returned') onclick="return confirm('Mark {{ strtolower($label) }} and add a penalty?')" @endif>{{ $label }}</button>
                                            @endforeach
                                        </form>
                                    </td>
                                @else
                                    <td><span class="badge {{ $rental->return_status === 'returned' ? 'text-bg-success' : ($rental->return_status === 'late' ? 'text-bg-warning' : 'text-bg-danger') }}">{{ ucfirst($rental->return_status) }}</span></td>
                                    <td class="text-nowrap">{{ $rental->updated_at->format('d M Y, H:i') }}</td>
                                    <td class="text-end">{{ $rental->penalty ? 'RM' . number_format($rental->penalty->amount, 2) : '—' }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $view === 'current' ? 6 : 7 }}" class="text-body-secondary">{{ $view === 'current' ? 'No equipment is currently being held.' : 'No past rentals match these filters.' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @include('facility.partials.pager', ['items' => $rentals, 'label' => $view === 'current' ? 'Current rental pages' : 'Past rental pages'])
            @endif

            @error('return_status')<div class="alert alert-danger mt-3 mb-0" role="alert">{{ $message }}</div>@enderror
            @if (session('penalty'))
                <div class="alert alert-danger d-flex gap-3 mt-4 mb-0" role="status"><i class="bi bi-slash-circle fs-5" aria-hidden="true"></i><div><p class="fw-semibold mb-0">{{ session('penalty')['title'] }}</p><p class="text-body mb-0">{{ session('penalty')['text'] }}</p></div></div>
            @endif
        </div>
    </section>

    @if ($editing && $view === 'inventory')
        <div class="modal fade" id="edit-item-modal" tabindex="-1" aria-labelledby="edit-item-modal-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form id="equipment-delete-form" method="post" action="{{ route('facility.admin.equipment.destroy', $editing) }}" onsubmit="return confirm('Delete this item?')">@csrf @method('DELETE')</form>
                    <form method="post" action="{{ route('facility.admin.equipment.update', $editing) }}" data-focus-error>
                        @csrf @method('PUT')
                        <div class="modal-header px-4">
                            <div>
                                <h2 class="modal-title fs-3" id="edit-item-modal-title">Edit equipment</h2>
                                <p class="small text-body-secondary mb-0">{{ $editing->name }} · {{ $editing->facility->name }}</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label for="edit-name" class="form-label">Item name</label>
                                <input id="edit-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ $fromEdit ? old('name') : $editing->name }}" maxlength="150" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label for="edit-stock" class="form-label">Stock count</label>
                                    <input type="number" id="edit-stock" name="stock" class="form-control @error('stock') is-invalid @enderror" value="{{ $fromEdit ? old('stock') : $editing->stock }}" min="0" max="999" required>
                                    @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="edit-price" class="form-label">Rental price</label>
                                    <div class="input-group"><span class="input-group-text">RM</span><input type="number" id="edit-price" name="rental_price" class="form-control @error('rental_price') is-invalid @enderror" value="{{ $fromEdit ? old('rental_price') : $editing->rental_price }}" min="0" max="9999.99" step="0.01" required></div>
                                    @error('rental_price')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer px-4">
                            <button type="submit" form="equipment-delete-form" class="btn btn-outline-danger me-auto">Delete</button>
                            <a href="{{ route('facility.admin.equipment', array_filter(['view' => 'inventory', 'search' => $search, 'building' => $selectedBuilding])) }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="item-modal" tabindex="-1" aria-labelledby="item-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="{{ route('facility.admin.equipment.store') }}" data-focus-error>
                @csrf
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="item-modal-title">Add item</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="item-name" class="form-label">Item name</label>
                            <input id="item-name" name="name" class="form-control @error('name', 'newItem') is-invalid @enderror" placeholder="e.g. Exercise mat" value="{{ $fromNew ? old('name') : '' }}" maxlength="150" @error('name', 'newItem') aria-invalid="true" aria-describedby="item-name-error" @enderror>
                            @error('name', 'newItem')
                                <div id="item-name-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6">
                            <x-dropdown label="Facility" name="facility_id" id="item-facility" :options="$facilityOptions" :selected="$fromNew ? old('facility_id') : null"
                                        placeholder="Pick a facility" :error="$errors->newItem->first('facility_id')" />
                        </div>
                        <div class="col-sm-6">
                            <label for="item-stock" class="form-label">Stock count</label>
                            <input type="number" id="item-stock" name="stock" class="form-control @error('stock', 'newItem') is-invalid @enderror" value="{{ $fromNew ? old('stock') : 10 }}" min="0" max="999" @error('stock', 'newItem') aria-invalid="true" aria-describedby="item-stock-error" @enderror>
                            @error('stock', 'newItem')
                                <div id="item-stock-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="item-price" class="form-label">Rental price per booking</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">RM</span>
                                <input type="number" id="item-price" name="rental_price" class="form-control @error('rental_price', 'newItem') is-invalid @enderror" value="{{ $fromNew ? old('rental_price') : '5.00' }}" min="0" max="9999.99" step="0.01" @error('rental_price', 'newItem') aria-invalid="true" aria-describedby="item-price-error" @enderror>
                                @error('rental_price', 'newItem')
                                    <div id="item-price-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body px-4 rounded-bottom-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add item</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@if ($fromNew || ($editing && $view === 'inventory'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('{{ $fromNew ? 'item-modal' : 'edit-item-modal' }}');
                if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
            });
        </script>
    @endpush
@endif
