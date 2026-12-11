{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
    <h2 id="today-title" class="h3 mb-0">Today · {{ today()->format('D j M') }}</h2>
    @if ($lateCount)
        <button type="button" class="btn btn-secondary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#no-show-modal">Mark {{ $lateCount }} {{ Str::plural('no-show', $lateCount) }}…</button>
    @else
        <span class="small text-body-secondary">No late bookings</span>
    @endif
</div>
<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th scope="col" class="text-body-secondary">Time</th>
                <th scope="col" class="text-body-secondary">Member</th>
                <th scope="col" class="text-body-secondary d-none d-md-table-cell">Court</th>
                <th scope="col" class="text-body-secondary text-end d-none d-md-table-cell">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($today as $booking)
                <tr>
                    <td class="font-monospace">{{ $booking->starts_at->format('H:i') }}</td>
                    <td>
                        <span class="d-flex flex-wrap align-items-center column-gap-2">
                            {{ $booking->member->user->name }}
                            <x-status-badge :type="str_replace('_', '-', $booking->status)" class="d-md-none" />
                        </span>
                        <span class="d-block small text-body-secondary">
                            <span class="font-monospace text-nowrap">BK-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</span>
                            <span class="d-md-none">· {{ $booking->unit->facility->name }} {{ $booking->unit->name }}</span>
                        </span>
                    </td>
                    <td class="text-nowrap d-none d-md-table-cell">{{ $booking->unit->facility->name }} {{ $booking->unit->name }}</td>
                    <td class="text-end d-none d-md-table-cell"><x-status-badge :type="str_replace('_', '-', $booking->status)" /></td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-body-secondary">No bookings today.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($today->hasPages())
    <nav class="d-flex align-items-center gap-2 mt-3" aria-label="Today pages">
        <span class="small text-body-secondary me-auto">{{ $today->firstItem() }}–{{ $today->lastItem() }} of {{ $today->total() }}</span>
        @if ($today->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
        @else <a href="{{ $today->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
        @if ($today->hasMorePages()) <a href="{{ $today->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
        @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
    </nav>
@endif

@if ($lateCount)
    <div class="modal fade" id="no-show-modal" tabindex="-1" aria-labelledby="no-show-title" aria-describedby="no-show-text" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('booking.admin.no-shows') }}" method="post">
                @csrf
                <div class="modal-header px-4">
                    <h2 class="modal-title fs-3" id="no-show-title">Mark {{ $lateCount }} {{ Str::plural('booking', $lateCount) }} as no-show?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <p class="modal-body p-4 mb-0" id="no-show-text">{{ $lateCount === 1 ? 'This booking was' : 'These bookings were' }} not scanned within 15 minutes of the start. Processing releases the court and creates a booking ban (12 hours, then 24 hours, then 2 days) for {{ $lateCount === 1 ? 'the booker' : 'each booker' }}.</p>
                <div class="modal-footer px-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep waiting</button>
                    <button type="submit" class="btn btn-danger" data-busy-label="Marking…">Mark {{ $lateCount }} {{ Str::plural('no-show', $lateCount) }}</button>
                </div>
            </form>
        </div>
    </div>
@endif
