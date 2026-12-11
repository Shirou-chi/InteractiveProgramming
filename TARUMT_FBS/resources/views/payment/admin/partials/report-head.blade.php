{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
<div class="d-flex flex-wrap justify-content-between align-items-center column-gap-3 mb-3">
    <h2 id="{{ $id }}" class="section-mark"><span class="section-mark-num">{{ $num }}</span>{{ $title }}</h2>
    @isset($csv)
        <a href="{{ $csv }}" class="csv-link" aria-label="Download {{ $csvName }} CSV">CSV <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
    @endisset
</div>
