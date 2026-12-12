{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@extends('layouts.admin')

@section('title', 'Equipment')

@php
    $fromNew = $errors->newItem->any();
    $fromEdit = $errors->any();
@endphp

@section('content')
    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 mb-md-5">
        <div>
            <h1 class="mb-2">Equipment</h1>
            <p class="text-body-secondary mb-0">{{ $outNow }} items physically held · {{ $lateToday }} late returns today · {{ $damagedThisMonth }} damaged returns this month.</p>
        </div>
        <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#item-modal">Add item</button>
    </header>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif

    @error('collection')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror

    @if ($view === 'rentals' && request()->filled('return_booking'))
        <div class="modal fade" id="equipment-return-modal" tabindex="-1" aria-labelledby="equipment-return-title" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title fs-4" id="equipment-return-title">Record equipment return</h2>
                            @if ($returnBooking)
                                <p class="small text-body-secondary mb-0">BK-{{ str_pad($returnBooking->id, 5, '0', STR_PAD_LEFT) }} · {{ $returnBooking->member->user->name }} · {{ $returnBooking->unit->facility->name }} · {{ $returnBooking->unit->name }}</p>
                            @endif
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if (! $returnBooking || $returnBooking->rentals->isEmpty())
                            <p class="text-body-secondary mb-0">No equipment is currently awaiting return for this booking.</p>
                        @else
                            @php
                                $returnDeadline = $returnBooking->ends_at->copy()->addMinutes(\App\Models\Rental::RETURN_GRACE_MINUTES);
                                $returnIsLate = now()->gt($returnDeadline);
                            @endphp
                            <div class="alert alert-{{ $returnIsLate ? 'warning' : 'info' }}" role="status">
                                @if ($returnIsLate)
                                    <strong>Late return.</strong> The 15-minute grace period ended at {{ $returnDeadline->format('d M Y, H:i') }}. Undamaged items will be marked late and a 3-day booking pause will apply.
                                @else
                                    Record before {{ $returnDeadline->format('d M Y, H:i') }} to mark undamaged items on time. After that deadline, they will be marked late automatically and a 3-day booking pause will apply.
                                @endif
                            </div>
                            <p class="small text-body-secondary">Enter the damaged quantity for each item. All remaining items are automatically marked on time or late based on when you save. Damaged items are deducted from stock; any damage on an invoice keeps its single RM100 deposit.</p>
                            @error('items')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
                            <form id="equipment-return-form" method="post" action="{{ route('facility.admin.bookings.return-rentals', $returnBooking) }}">
                                @csrf @method('PUT')
                                <div class="table-responsive">
                                    <table class="table align-middle">
                                        <thead><tr><th scope="col">Equipment</th><th scope="col" class="text-end">Rented</th><th scope="col">Damaged quantity <span class="small text-body-secondary">(deposit retained)</span></th></tr></thead>
                                        <tbody>
                                        @foreach ($returnBooking->rentals as $rental)
                                            <tr>
                                                <th scope="row" class="fw-medium">{{ $rental->equipment->name }}<span class="d-block small text-body-secondary">RM{{ number_format($rental->unitPrice(), 2) }} each</span></th>
                                                <td class="text-end">{{ $rental->quantity }}</td>
                                                <td>
                                                    <label for="damaged-quantity-{{ $rental->id }}" class="visually-hidden">Damaged quantity for {{ $rental->equipment->name }}</label>
                                                    <input id="damaged-quantity-{{ $rental->id }}" name="items[{{ $rental->id }}][damaged_quantity]" type="number" class="form-control" value="{{ old('items.' . $rental->id . '.damaged_quantity', 0) }}" min="0" max="{{ $rental->quantity }}" inputmode="numeric" required>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </form>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <a href="{{ route('facility.admin.equipment', ['view' => 'rentals', 'rental_status' => 'current']) }}" class="btn btn-secondary">Cancel</a>
                        @if ($returnBooking && $returnBooking->rentals->isNotEmpty())
                            <button type="submit" form="equipment-return-form" class="btn btn-primary">Save return and process deposit</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <section class="card" aria-label="Equipment and rental management">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <nav class="nav nav-pills" aria-label="Equipment views">
                    <a class="nav-link {{ $view === 'inventory' ? 'active' : '' }}" href="{{ route('facility.admin.equipment', array_filter(['view' => 'inventory', 'search' => $search, 'building' => $selectedBuilding])) }}" @if ($view === 'inventory') aria-current="page" @endif>Inventory</a>
                    <a class="nav-link {{ $view === 'rentals' ? 'active' : '' }}" href="{{ route('facility.admin.equipment', array_filter(['view' => 'rentals', 'rental_status' => 'all', 'search' => $search, 'building' => $selectedBuilding])) }}" @if ($view === 'rentals') aria-current="page" @endif>Rentals</a>
                </nav>
                <form method="get" action="{{ route('facility.admin.equipment') }}" class="row g-2 align-items-end flex-grow-1 justify-content-end" data-live-list="#equipment-results">
                    <input type="hidden" name="view" value="{{ $view }}">
                    @if ($view === 'rentals')
                        <div class="col-sm-6 col-lg-3">
                            <x-dropdown label="Rental status" name="rental_status" id="rental-status" :options="$rentalStatusOptions" :selected="$rentalStatus" />
                        </div>
                    @endif
                    <div class="col-sm-6 col-lg-{{ $view === 'rentals' ? '3' : '4' }}">
                        <label for="equipment-search" class="form-label">Search</label>
                        <input type="search" id="equipment-search" name="search" value="{{ $search }}" class="form-control" placeholder="Item, venue, unit or member" autocomplete="off">
                    </div>
                    <div class="col-sm-6 col-lg-{{ $view === 'rentals' ? '3' : '4' }}">
                        <x-dropdown label="Venue" name="building" id="equipment-building" :options="$venueOptions" :selected="$selectedBuilding" />
                    </div>
                    <div class="col-auto">
                        <a href="{{ route('facility.admin.equipment', ['view' => $view, 'rental_status' => $view === 'rentals' ? 'all' : null]) }}" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
            <div id="equipment-results">
                @include('facility.admin.partials.equipment-results')
            </div>
            @if ($view === 'rentals')
                <div class="modal fade" id="equipment-collection-modal" tabindex="-1" aria-labelledby="equipment-collection-title" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form id="equipment-collection-form" method="post" action="#">
                                @csrf @method('PUT')
                                <div class="modal-header px-4">
                                    <div>
                                        <h2 class="modal-title fs-4" id="equipment-collection-title">Confirm equipment collection</h2>
                                        <p class="small text-body-secondary mb-0">Confirm after the member has checked in and received these items.</p>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body px-4">
                                    <dl class="row mb-0">
                                        <dt class="col-sm-4">Booking</dt><dd class="col-sm-8" id="collection-booking"></dd>
                                        <dt class="col-sm-4">Member</dt><dd class="col-sm-8" id="collection-member"></dd>
                                        <dt class="col-sm-4">Facility / unit</dt><dd class="col-sm-8" id="collection-unit"></dd>
                                        <dt class="col-sm-4">Equipment</dt><dd class="col-sm-8"><ul id="collection-items" class="list-unstyled mb-0"></ul></dd>
                                    </dl>
                                </div>
                                <div class="modal-footer px-4">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Confirm collection</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="rental-details-modal" tabindex="-1" aria-labelledby="rental-details-title" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header px-4">
                                <div>
                                    <h2 class="modal-title fs-4" id="rental-details-title">Rental details</h2>
                                    <p class="small text-body-secondary mb-0" id="rental-details-subtitle"></p>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <dl class="row mb-4">
                                    <dt class="col-sm-3">Member</dt><dd class="col-sm-9" id="rental-details-member"></dd>
                                    <dt class="col-sm-3">Facility / unit</dt><dd class="col-sm-9" id="rental-details-facility"></dd>
                                    <dt class="col-sm-3">Booking time</dt><dd class="col-sm-9" id="rental-details-period"></dd>
                                    <dt class="col-sm-3">Booking status</dt><dd class="col-sm-9" id="rental-details-booking-status"></dd>
                                </dl>
                                <h3 class="h5 mb-3">Rented equipment</h3>
                                <div id="rental-details-items" class="d-grid gap-3"></div>
                            </div>
                            <div class="modal-footer px-4">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @error('return_status')<div class="alert alert-danger mt-3 mb-0" role="alert">{{ $message }}</div>@enderror
            @error('items')<div class="alert alert-danger mt-3 mb-0" role="alert">{{ $message }}</div>@enderror
            @if (session('penalty'))
                <div class="alert alert-danger d-flex gap-3 mt-4 mb-0" role="status"><i class="bi bi-slash-circle fs-5" aria-hidden="true"></i><div><p class="fw-semibold mb-0">{{ session('penalty')['title'] }}</p><p class="text-body mb-0">{{ session('penalty')['text'] }}</p></div></div>
            @endif
            @foreach (session('penalties', []) as $penaltyNotice)
                <div class="alert alert-danger mt-3 mb-0" role="status"><p class="fw-semibold mb-0">{{ $penaltyNotice['title'] }}</p><p class="text-body mb-0">{{ $penaltyNotice['text'] }}</p></div>
            @endforeach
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
                                    <label for="edit-stock" class="form-label">Rentable stock</label>
                                    <input type="number" id="edit-stock" name="stock" class="form-control @error('stock') is-invalid @enderror" value="{{ $fromEdit ? old('stock') : $editing->stock }}" min="0" max="999" required>
                                    <div class="form-text">Damaged items are deducted after a return. Add the quantity back here if repaired.</div>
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
                            <x-facility-picker id="item-facility" name="facility_id" :facilities="$facilityOptions" :selected="$fromNew ? old('facility_id') : null"
                                               :error="$errors->newItem->first('facility_id')" />
                        </div>
                        <div class="col-sm-6">
                            <label for="item-stock" class="form-label">Rentable stock</label>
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

@if ($fromNew || ($editing && $view === 'inventory') || $view === 'rentals')
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                @if ($view === 'rentals')
                    const collectionModal = document.getElementById('equipment-collection-modal');
                    collectionModal?.addEventListener('show.bs.modal', function (event) {
                        const trigger = event.relatedTarget;
                        if (!trigger) return;
                        document.getElementById('equipment-collection-form').action = trigger.dataset.collectionUrl;
                        document.getElementById('collection-booking').textContent = trigger.dataset.collectionBooking;
                        document.getElementById('collection-member').textContent = trigger.dataset.collectionMember;
                        document.getElementById('collection-unit').textContent = trigger.dataset.collectionUnit;
                        const itemsList = document.getElementById('collection-items');
                        itemsList.replaceChildren();
                        JSON.parse(trigger.dataset.collectionItems || '[]').forEach(function (item) {
                            const row = document.createElement('li');
                            const name = document.createElement('span');
                            const quantity = document.createElement('span');
                            row.className = 'd-flex justify-content-between gap-3 py-1';
                            name.className = 'fw-medium';
                            name.textContent = item.name;
                            quantity.className = 'text-body-secondary text-nowrap';
                            quantity.textContent = '× ' + item.quantity;
                            row.append(name, quantity);
                            itemsList.append(row);
                        });
                    });

                    const rentalDetailsModal = document.getElementById('rental-details-modal');
                    rentalDetailsModal?.addEventListener('show.bs.modal', function (event) {
                        const trigger = event.relatedTarget;
                        if (!trigger) return;

                        document.getElementById('rental-details-subtitle').textContent = trigger.dataset.rentalBooking;
                        document.getElementById('rental-details-member').textContent = trigger.dataset.rentalMember;
                        document.getElementById('rental-details-facility').textContent = trigger.dataset.rentalFacilityUnit;
                        document.getElementById('rental-details-period').textContent = trigger.dataset.rentalPeriod;
                        document.getElementById('rental-details-booking-status').textContent = trigger.dataset.rentalBookingStatus;

                        const itemsContainer = document.getElementById('rental-details-items');
                        itemsContainer.replaceChildren();

                        function addDetail(list, label, value) {
                            const term = document.createElement('dt');
                            const description = document.createElement('dd');
                            term.className = 'col-sm-4 text-body-secondary';
                            description.className = 'col-sm-8 mb-2';
                            term.textContent = label;
                            description.textContent = value || '—';
                            list.append(term, description);
                        }

                        const invoiceGroups = new Map();
                        JSON.parse(trigger.dataset.rentalItems || '[]').forEach(function (item, index) {
                            const key = item.paymentId ? 'payment-' + item.paymentId : 'rental-' + index;
                            if (!invoiceGroups.has(key)) invoiceGroups.set(key, { ...item, items: [] });
                            invoiceGroups.get(key).items.push(item);
                        });

                        invoiceGroups.forEach(function (invoice) {
                            const card = document.createElement('article');
                            const header = document.createElement('div');
                            const title = document.createElement('h4');
                            const badge = document.createElement('span');
                            const equipmentList = document.createElement('div');
                            const paymentDetails = document.createElement('dl');
                            const refunds = (invoice.refunds || []).map(function (refund) {
                                return 'RM' + refund.amount + ' · ' + refund.status + (refund.reason ? ' · ' + refund.reason : '') + (refund.requestedAt ? ' · ' + refund.requestedAt : '');
                            }).join('; ') || 'None';

                            card.className = 'border rounded-3 p-3';
                            header.className = 'd-flex align-items-start justify-content-between gap-3 mb-3';
                            title.className = 'h5 mb-0';
                            title.textContent = 'Invoice · ' + (invoice.receipt || ('Payment #' + invoice.paymentId));
                            badge.className = 'badge rental-status-badge text-bg-' + (invoice.paymentStatus === 'Partially refunded' ? 'warning' : (invoice.paymentStatus === 'Paid' ? 'success' : 'secondary'));
                            badge.textContent = invoice.paymentStatus;
                            equipmentList.className = 'list-group list-group-flush mb-3';
                            paymentDetails.className = 'row small mb-0';
                            header.append(title, badge);
                            card.append(header, equipmentList, paymentDetails);

                            invoice.items.forEach(function (item) {
                                const line = document.createElement('div');
                                const lineHeader = document.createElement('div');
                                const name = document.createElement('span');
                                const itemBadge = document.createElement('span');
                                const summary = document.createElement('p');
                                const statusTone = item.status === 'Returned' ? 'success' : (item.status === 'Late' ? 'warning' : (item.status === 'Damaged' ? 'danger' : 'info'));
                                const penalty = item.penalty
                                    ? 'RM' + item.penalty.amount + ' · ' + item.penalty.reason + ' · ' + item.penalty.status + (item.penalty.endsAt ? ' · Ends ' + item.penalty.endsAt : '')
                                    : 'None';
                                const itemDetails = document.createElement('p');

                                line.className = 'list-group-item px-0';
                                lineHeader.className = 'd-flex align-items-start justify-content-between gap-3';
                                name.className = 'fw-semibold';
                                name.textContent = item.name;
                                itemBadge.className = 'badge rental-status-badge text-bg-' + statusTone;
                                itemBadge.textContent = item.status;
                                summary.className = 'small text-body-secondary mb-1';
                                summary.textContent = item.quantity + ' × RM' + item.unitPrice + ' each · Item total RM' + item.lineTotal;
                                itemDetails.className = 'small text-body-secondary mb-0';
                                itemDetails.textContent = 'Returned: ' + (item.returnedAt || '—') + ' · Deposit: RM' + item.deposit + ' · Penalty: ' + penalty;
                                lineHeader.append(name, itemBadge);
                                line.append(lineHeader, summary, itemDetails);
                                equipmentList.append(line);
                            });

                            addDetail(paymentDetails, 'Payment amount', invoice.paymentAmount ? 'RM' + invoice.paymentAmount : null);
                            addDetail(paymentDetails, 'Payment method', invoice.paymentMethod);
                            addDetail(paymentDetails, 'Paid at', invoice.paidAt);
                            addDetail(paymentDetails, 'Refunds', refunds);
                            itemsContainer.append(card);
                        });
                    });
                @endif
                @if ($fromNew || ($editing && $view === 'inventory'))
                    const itemModal = document.getElementById('{{ $fromNew ? 'item-modal' : 'edit-item-modal' }}');
                    if (itemModal) bootstrap.Modal.getOrCreateInstance(itemModal).show();
                @endif
                @if ($view === 'rentals' && request()->filled('return_booking'))
                    const returnModal = document.getElementById('equipment-return-modal');
                    if (returnModal) bootstrap.Modal.getOrCreateInstance(returnModal).show();
                @endif
            });
        </script>
    @endpush
@endif
