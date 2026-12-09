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
            <p class="text-body-secondary mb-0">{{ $outNow }} items out now · {{ $lateToday }} late today · {{ $damagedThisMonth }} damaged this month. Late or damaged returns add a penalty to the member's profile.</p>
        </div>
        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#item-modal">Add item</button>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @php
        $tabs = ['stock' => 'Equipment stock', 'current' => 'Current rentals', 'history' => 'Rental history'];
    @endphp

    <nav class="nav nav-pills gap-2 mb-4" aria-label="Equipment views">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('facility.admin.equipment', ['view' => $key]) }}" @class(['nav-link', 'active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @error('return_status')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if (session('penalty'))
        <div class="alert alert-danger" role="status">
            <strong>{{ session('penalty')['title'] }}</strong>
            <div>{{ session('penalty')['text'] }}</div>
        </div>
    @endif

    <section class="card" aria-labelledby="equipment-table-title">
        <div class="card-body">
            <h2 id="equipment-table-title" class="h3 mb-3">{{ $tabs[$tab] }}</h2>
            <div class="row g-3">
                <div class="col-sm">
                    <label for="equipment-search" class="form-label">Search</label>
                    <input type="search" id="equipment-search" class="form-control" placeholder="{{ $tab === 'stock' ? 'Item, facility or building' : 'Item, borrower or facility' }}">
                </div>
                <div class="col-sm">
                    <x-dropdown label="Venue" name="filter_venue" id="equipment-filter" :options="['' => 'Any venue'] + $venueOptions" />
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="ps-4">Item</th>
                        <th scope="col">Facility</th>
                        @if ($tab === 'stock')
                            <th scope="col" class="text-end">Stock</th>
                            <th scope="col" class="text-end">Available now</th>
                            <th scope="col" class="text-end">Rental price</th>
                        @else
                            <th scope="col">Borrower</th>
                            <th scope="col">Due</th>
                            <th scope="col">{{ $tab === 'history' ? 'Return recorded' : 'Status' }}</th>
                        @endif
                        <th scope="col" class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="equipment-rows">
                    @if ($tab === 'stock')
                        @foreach ($equipment as $item)
                            <tr data-venue="{{ $item->facility->building }}" data-search="{{ $item->name }} {{ $item->facility->name }} {{ $item->facility->building }}">
                                <th scope="row" class="ps-4">{{ $item->name }}</th>
                                <td>{{ $item->facility->name }}<span class="d-block small text-body-secondary">{{ $item->facility->building }}</span></td>
                                <td class="text-end">{{ $item->stock }}</td>
                                <td class="text-end">{{ $freeNow[$item->id] }}</td>
                                <td class="text-end text-nowrap">RM{{ number_format($item->rental_price, 2) }}</td>
                                <td class="pe-4 text-end"><a href="{{ route('facility.admin.equipment', ['equipment' => $item->id]) }}#equipment-edit" class="btn btn-sm btn-secondary">Edit<span class="visually-hidden"> {{ $item->name }}</span></a></td>
                            </tr>
                        @endforeach
                    @else
                        @foreach ($rentals as $rental)
                            @php
                                $name = $rental->booking->member->user->name;
                                $facility = $rental->equipment->facility;
                                $overdue = $rental->return_status === null && $rental->dueAt()->lt(now());
                            @endphp
                            <tr data-venue="{{ $facility->building }}" data-search="{{ $rental->equipment->name }} {{ $name }} {{ $facility->name }} {{ $facility->building }} {{ $rental->booking->unit->name }} {{ $rental->return_status }}">
                                <th scope="row" class="ps-4">{{ $rental->quantity }} × {{ $rental->equipment->name }}</th>
                                <td>{{ $facility->name }}<span class="d-block small text-body-secondary">{{ $rental->booking->unit->name }}</span></td>
                                <td>{{ $name }}</td>
                                <td class="text-nowrap">{{ $rental->dueAt()->format('d M Y, H:i') }}</td>
                                <td class="text-nowrap">
                                    @if ($tab === 'history')
                                        <span class="d-block">{{ $marks[$rental->return_status] }}</span>
                                        <span class="small text-body-secondary">{{ $rental->updated_at->format('d M Y, H:i') }}</span>
                                    @else
                                        <x-status-badge :type="$overdue ? 'warning' : 'info'" :label="$overdue ? 'Overdue' : 'On loan'" />
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    <form method="post" action="{{ route('facility.admin.rentals.return', ['rental' => $rental, 'view' => $tab]) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Return for {{ $name }}">
                                            @foreach ($marks as $key => $label)
                                                <button type="submit" name="return_status" value="{{ $key }}" @class(['btn btn-secondary m2-mark-' . $key, 'active' => $rental->return_status === $key])
                                                        aria-pressed="{{ $rental->return_status === $key ? 'true' : 'false' }}"
                                                        @if ($key !== 'returned') onclick="return confirm('Mark {{ $label }} and add a penalty?')" @endif>{{ $label }}</button>
                                            @endforeach
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                    <tr id="equipment-empty" @if (($tab === 'stock' ? $equipment : $rentals)->isNotEmpty()) hidden @endif>
                        <td colspan="6" class="px-4 py-4 text-body-secondary" role="status">
                            {{ ($tab === 'stock' ? $equipment : $rentals)->isNotEmpty() ? 'No results match your filters.' : match ($tab) {
                                'current' => 'No current rentals.',
                                'history' => 'No rental history yet.',
                                default => 'No equipment yet. Use Add item.',
                            } }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if ($editing)
            <div id="equipment-edit" class="card-footer px-4 py-3">
                <h3 class="h4 mb-3">Edit {{ $editing->name }}</h3>
                <form method="post" action="{{ route('facility.admin.equipment.update', $editing) }}" class="row g-3" data-focus-error>
                    @csrf
                    @method('PUT')
                    <div class="col-12">
                        <label for="edit-name" class="form-label">Item name</label>
                        <input id="edit-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ $fromEdit ? old('name') : $editing->name }}" maxlength="150" @error('name') aria-invalid="true" aria-describedby="edit-name-error" @enderror>
                        @error('name')
                            <div id="edit-name-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-6">
                        <label for="edit-stock" class="form-label">Stock count</label>
                        <input type="number" id="edit-stock" name="stock" class="form-control @error('stock') is-invalid @enderror" value="{{ $fromEdit ? old('stock') : $editing->stock }}" min="0" max="999" @error('stock') aria-invalid="true" aria-describedby="edit-stock-error" @enderror>
                        @error('stock')
                            <div id="edit-stock-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-6">
                        <label for="edit-price" class="form-label">Rental price</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text">RM</span>
                            <input type="number" id="edit-price" name="rental_price" class="form-control @error('rental_price') is-invalid @enderror" value="{{ $fromEdit ? old('rental_price') : $editing->rental_price }}" min="0" max="9999.99" step="0.01" @error('rental_price') aria-invalid="true" aria-describedby="edit-price-error" @enderror>
                            @error('rental_price')
                                <div id="edit-price-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-secondary btn-sm">Save item</button>
                        <a href="{{ route('facility.admin.equipment') }}" class="btn btn-link btn-sm">Cancel</a>
                        <button type="submit" form="equipment-delete-form" class="btn btn-outline-danger btn-sm ms-auto">Delete</button>
                    </div>
                </form>
                <form id="equipment-delete-form" method="post" action="{{ route('facility.admin.equipment.destroy', $editing) }}" onsubmit="return confirm('Delete this item?')">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        @endif
    </section>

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
                        <div class="col-12">
                            <x-facility-picker id="item-facility" :facilities="$facilities" :selected="$fromNew ? old('facility_id') : null"
                                               :error="$errors->newItem->first('facility_id')" />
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

@push('scripts')
    <script>
        const equipmentSearch = document.getElementById('equipment-search');
        const equipmentFilter = document.getElementById('equipment-filter').closest('.form-dropdown');
        const equipmentRows = [...document.querySelectorAll('#equipment-rows tr[data-venue]')];
        const equipmentEmpty = document.getElementById('equipment-empty');

        function filterEquipment() {
            const venue = equipmentFilter.querySelector('input').value;
            const terms = equipmentSearch.value.toLowerCase().trim().split(/\s+/);
            let hasMatch = false;

            for (const row of equipmentRows) {
                const matches = (!venue || row.dataset.venue === venue)
                    && terms.every((term) => row.dataset.search.toLowerCase().includes(term));
                row.hidden = !matches;
                hasMatch ||= matches;
            }
            equipmentEmpty.hidden = hasMatch;
        }

        equipmentSearch.addEventListener('input', filterEquipment);
        equipmentFilter.addEventListener('click', filterEquipment);
        filterEquipment();
    </script>
@endpush

@if ($fromNew)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('item-modal')).show();
            });
        </script>
    @endpush
@endif
