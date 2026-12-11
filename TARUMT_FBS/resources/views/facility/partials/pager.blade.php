{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@if ($items->hasPages())
    <nav class="d-flex align-items-center gap-2 {{ $class ?? 'mt-3' }}" aria-label="{{ $label }}">
        <span class="small text-body-secondary me-auto">{{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ $items->total() }}</span>
        @if ($items->onFirstPage())
            <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $items->previousPageUrl() }}" class="btn btn-secondary btn-sm" rel="prev">Previous</a>
        @endif
        @if ($items->hasMorePages())
            <a href="{{ $items->nextPageUrl() }}" class="btn btn-secondary btn-sm" rel="next">Next</a>
        @else
            <span class="btn btn-secondary btn-sm disabled" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
