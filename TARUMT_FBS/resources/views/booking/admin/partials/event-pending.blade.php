{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
<h2 id="pending-title" class="h3 mb-3">Pending · {{ $requests->total() }}</h2>
<div class="list-group">
    @forelse ($requests as $item)
        @php $isPicked = $item->id === $picked?->id; @endphp
        <a href="{{ route('booking.admin.event-approval', ['booking' => $item->id, 'page' => $requests->currentPage()]) }}"
           class="list-group-item list-group-item-action bg-transparent py-3 {{ $isPicked ? 'border-primary' : '' }}"
           @if ($isPicked) aria-current="true" @endif>
            <span class="d-block fw-medium">{{ $item->purpose }}</span>
            <small class="text-body-secondary">{{ $item->starts_at->format('D j M') }} · {{ $item->unit->facility->name }}</small>
        </a>
    @empty
        <p class="text-body-secondary mb-0">Nothing to review.</p>
    @endforelse
</div>
@if ($requests->hasPages())
    @php $requests->appends(array_filter(['booking' => $picked?->id])); @endphp
    <nav class="d-flex align-items-center gap-2 mt-3" aria-label="Pending pages">
        <span class="small text-body-secondary me-auto">{{ $requests->firstItem() }}–{{ $requests->lastItem() }} of {{ $requests->total() }}</span>
        @if ($requests->onFirstPage()) <span class="btn btn-secondary btn-sm disabled">Previous</span>
        @else <a href="{{ $requests->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a> @endif
        @if ($requests->hasMorePages()) <a href="{{ $requests->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
        @else <span class="btn btn-secondary btn-sm disabled">Next</span> @endif
    </nav>
@endif
