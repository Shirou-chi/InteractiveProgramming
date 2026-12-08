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

    <div class="row g-4 g-xl-5">
        <div class="col-xl-8">
            <section class="card h-100" aria-labelledby="due-title">
                <div class="card-body">
                    <h2 id="due-title" class="h3 mb-2">Due back today</h2>
                    @forelse ($rentals as $rental)
                        @php
                            $name = $rental->booking->member->user->name;
                            $initials = collect(explode(' ', $name))->map(fn ($word) => substr($word, 0, 1))->take(2)->join('');
                            $late = $rental->return_status === null && $rental->dueAt()->lt(now());
                        @endphp
                        <form method="post" action="{{ route('facility.admin.rentals.return', $rental) }}" class="d-flex flex-wrap align-items-center gap-3 py-3 border-bottom">
                            @csrf
                            @method('PUT')
                            <span class="avatar">{{ strtoupper($initials) }}</span>
                            <div class="flex-grow-1">
                                <p class="fw-medium mb-0">{{ $name }}</p>
                                <p class="small text-body-secondary mb-0">{{ $rental->quantity }} × {{ $rental->equipment->name }} · {{ $rental->booking->unit->name }}</p>
                            </div>
                            <span class="small {{ $late ? 'text-warning' : 'text-body-secondary' }}">Due <span class="font-monospace">{{ $rental->dueAt()->format('H:i') }}</span></span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Return for {{ $name }}">
                                @foreach ($marks as $key => $label)
                                    <button type="submit" name="return_status" value="{{ $key }}" class="btn btn-secondary m2-mark-{{ $key }} {{ $rental->return_status === $key ? 'active' : '' }}"
                                            aria-pressed="{{ $rental->return_status === $key ? 'true' : 'false' }}"
                                            @if ($key !== 'returned') onclick="return confirm('Mark {{ $label }} and add a penalty?')" @endif>{{ $label }}</button>
                                @endforeach
                            </div>
                        </form>
                    @empty
                        <p class="text-body-secondary mb-0">Nothing is due back today.</p>
                    @endforelse

                    @error('return_status')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror

                    @if (session('penalty'))
                        <div class="alert alert-danger d-flex gap-3 mt-4 mb-0" role="status">
                            <i class="bi bi-slash-circle fs-5" aria-hidden="true"></i>
                            <div>
                                <p class="fw-semibold mb-0">{{ session('penalty')['title'] }}</p>
                                <p class="text-body mb-0">{{ session('penalty')['text'] }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-xl-4">
            <section class="card h-100" aria-labelledby="stock-title">
                <div class="card-body">
                    <h2 id="stock-title" class="h3 mb-2">Stock</h2>
                    @forelse ($equipment as $item)
                        @php $free = $freeNow[$item->id]; @endphp
                        <div class="money-row m2-stock-row py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div>
                                <span class="d-block">{{ $item->name }}</span>
                                <span class="small text-body-secondary">{{ $item->facility->name }} ·</span>
                                <span class="small {{ $free <= 2 ? 'text-warning' : 'text-body-secondary' }}">{{ $free }} of {{ $item->stock }} free</span>
                            </div>
                            <span class="money-row-amount">RM{{ number_format($item->rental_price, 2) }}</span>
                            <a href="{{ route('facility.admin.equipment', ['equipment' => $item->id, 'page' => $equipment->currentPage()]) }}" class="btn btn-sm btn-secondary">Edit<span class="visually-hidden"> {{ $item->name }}</span></a>
                        </div>
                    @empty
                        <p class="text-body-secondary mb-0">No equipment yet. Use Add item.</p>
                    @endforelse
                    @include('facility.partials.pager', ['items' => $equipment, 'label' => 'Equipment pages'])
                </div>

                @if ($editing)
                    <div class="card-footer px-4 py-3">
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
        </div>
    </div>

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

@if ($fromNew)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('item-modal')).show();
            });
        </script>
    @endpush
@endif
