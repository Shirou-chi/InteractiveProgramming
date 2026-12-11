{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
<h2 id="pending-title" class="h3 mb-3">Pending · {{ $requests->count() }}</h2>
<div class="list-group">
    @forelse ($requests as $item)
        @php $isPicked = $item->id === $picked?->id; @endphp
        <a href="{{ route('booking.admin.event-approval', ['booking' => $item->id]) }}"
           class="list-group-item list-group-item-action bg-transparent py-3 {{ $isPicked ? 'border-primary' : '' }}"
           @if ($isPicked) aria-current="true" @endif>
            <span class="d-block fw-medium">{{ $item->purpose }}</span>
            <small class="text-body-secondary">{{ $item->starts_at->format('D j M') }} · {{ $item->unit->facility->name }}</small>
        </a>
    @empty
        <p class="text-body-secondary mb-0">Nothing to review.</p>
    @endforelse
</div>
