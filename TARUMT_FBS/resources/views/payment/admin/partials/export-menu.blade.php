{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
<div class="dropdown">
    <button type="button" class="btn btn-secondary" data-bs-toggle="dropdown" aria-expanded="false" @disabled($disabled ?? false)>Export CSV / PDF</button>
    <div class="dropdown-menu dropdown-menu-end form-dropdown-menu export-menu">
        <a href="{{ $csv }}" class="dropdown-item" @isset($csvBase) data-export="{{ $csvBase }}" @endisset>Download CSV <span class="font-monospace text-body-secondary">.csv</span></a>
        <a href="{{ $pdf }}" class="dropdown-item" target="_blank" rel="noopener" @isset($pdfBase) data-export="{{ $pdfBase }}" @endisset>Download PDF <span class="font-monospace text-body-secondary">.pdf</span></a>
        <p class="small text-body-secondary px-2 pt-2 mb-1">Uses your current filters.</p>
    </div>
</div>
