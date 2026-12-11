@if ($view === 'inventory')
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th scope="col">Item</th><th scope="col">Facility</th><th scope="col" class="text-end">Stock</th><th scope="col" class="text-end">Rental price</th><th scope="col" class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse ($equipment as $item)
                <tr>
                    <th scope="row" class="fw-medium">{{ $item->name }}</th>
                    <td>{{ $item->facility->name }}<span class="d-block small text-body-secondary">{{ $item->facility->building }}</span></td>
                    <td class="text-end fw-semibold">{{ $item->stock }}</td>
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
            <thead><tr><th scope="col">Booking</th><th scope="col">Member</th><th scope="col">Facility / unit</th><th scope="col">Equipment</th><th scope="col" class="text-end">Qty</th><th scope="col">Status</th><th scope="col">Date / time</th><th scope="col">Action</th></tr></thead>
            <tbody>
            @forelse ($rentals as $rentalBooking)
                @php
                    $bookingRentals = $rentalBooking->rentals;
                    $pickupRentals = $bookingRentals->filter(fn ($rental) => $rental->return_status === null && ! $rental->collected_at);
                    $holdingRentals = $bookingRentals->filter(fn ($rental) => $rental->return_status === null && $rental->collected_at);
                    $pastRentals = $bookingRentals->filter(fn ($rental) => in_array($rental->return_status, \App\Models\Rental::RETURN_STATUSES, true));
                    $hasPickup = $pickupRentals->isNotEmpty();
                    $hasHolding = $holdingRentals->isNotEmpty();
                    $hasPast = $pastRentals->isNotEmpty();
                    $canCollect = $hasPickup && $rentalBooking->status === 'checked_in' && $rentalBooking->starts_at->lte(now());
                    $bookingStatuses = collect()
                        ->when($hasPickup, fn ($statuses) => $statuses->push(['label' => 'Waiting', 'tone' => 'info']))
                        ->when($hasHolding, fn ($statuses) => $statuses->push(['label' => 'Current holding', 'tone' => 'primary']))
                        ->merge($pastRentals->pluck('return_status')->unique()->map(fn ($status) => [
                            'label' => ucfirst($status),
                            'tone' => $status === 'returned' ? 'success' : ($status === 'late' ? 'warning' : 'danger'),
                        ]));
                    $rentalDueAt = $rentalBooking->ends_at->copy()->addMinutes(\App\Models\Rental::RETURN_GRACE_MINUTES);
                    $rentalLate = $rentalDueAt->lt(now());
                @endphp
                <tr>
                    <th scope="row" class="fw-medium">BK-{{ str_pad($rentalBooking->id, 5, '0', STR_PAD_LEFT) }}</th>
                    <td>{{ $rentalBooking->member->user->name }}</td>
                    <td>{{ $rentalBooking->unit->facility->name }}<span class="d-block small text-body-secondary">{{ $rentalBooking->unit->name }}</span></td>
                    <td>
                        @foreach ($bookingRentals as $rental)
                            <span class="d-block">{{ $rental->equipment->name }} <span class="small text-body-secondary">× {{ $rental->quantity }}</span></span>
                        @endforeach
                    </td>
                    <td class="text-end">{{ $bookingRentals->sum('quantity') }}</td>
                    <td class="text-nowrap">
                        @foreach ($bookingStatuses as $bookingStatus)
                            <span class="badge text-bg-{{ $bookingStatus['tone'] }} d-block mb-1">{{ $bookingStatus['label'] }}</span>
                        @endforeach
                    </td>
                    <td class="small">
                        @if ($hasPickup)<span class="d-block">Starts {{ $rentalBooking->starts_at->format('d M Y, H:i') }}</span>@endif
                        @if ($hasHolding)<span class="d-block {{ $rentalLate ? 'text-warning' : '' }}">Due {{ $rentalDueAt->format('d M Y, H:i') }}{{ $rentalLate ? ' · Late' : '' }}</span>@endif
                        @if ($hasPast)<span class="d-block">Returned {{ $pastRentals->max('updated_at')->format('d M Y, H:i') }}</span>@endif
                    </td>
                    <td class="text-nowrap">
                        @if ($canCollect)
                            <button type="button" class="btn btn-sm btn-secondary mb-1"
                                    data-bs-toggle="modal" data-bs-target="#equipment-collection-modal"
                                    data-collection-url="{{ route('facility.admin.bookings.collect-rentals', $rentalBooking) }}"
                                    data-collection-booking="BK-{{ str_pad($rentalBooking->id, 5, '0', STR_PAD_LEFT) }}"
                                    data-collection-member="{{ $rentalBooking->member->user->name }}"
                                    data-collection-unit="{{ $rentalBooking->unit->facility->name }} · {{ $rentalBooking->unit->name }}"
                                    data-collection-items="{{ $bookingRentals->map(fn ($rental) => ['name' => $rental->equipment->name, 'quantity' => $rental->quantity])->values()->toJson() }}">
                                Confirm collected
                            </button>
                        @elseif ($hasPickup)
                            <span class="small text-body-secondary d-block mb-1">Collect after check-in and start time</span>
                        @endif
                        @if ($hasHolding)
                            <a href="{{ route('facility.admin.equipment', array_filter(['view' => 'rentals', 'rental_status' => 'current', 'return_booking' => $rentalBooking->id, 'page' => $rentals->currentPage(), 'search' => $search, 'building' => $selectedBuilding])) }}" class="btn btn-sm btn-secondary">Record return</a>
                        @endif
                        @if (! $hasPickup && ! $hasHolding)<span class="text-body-secondary">—</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-body-secondary">No rentals match the selected status and filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('facility.partials.pager', ['items' => $rentals, 'label' => 'Rental booking pages'])
@endif
