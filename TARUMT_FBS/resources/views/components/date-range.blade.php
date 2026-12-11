{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@props(['id', 'label' => 'Dates', 'fromName' => 'from', 'toName' => 'to', 'from' => '', 'to' => '', 'error' => null])
@php
    $from = (string) $from;
    $to = (string) $to;
    $hasError = is_string($error) && $error !== '';
    $toDate = fn ($value) => \Illuminate\Support\Carbon::canBeCreatedFromFormat($value, 'Y-m-d') ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $value) : null;
    $start = $from === '' ? null : $toDate($from);
    $end = $to === '' ? null : $toDate($to);

    if ($start && $end) {
        $shown = $start->format($start->year === $end->year ? 'j M' : 'j M Y') . ' – ' . $end->format('j M Y');
    } elseif ($start) {
        $shown = 'From ' . $start->format('j M Y');
    } elseif ($end) {
        $shown = 'Until ' . $end->format('j M Y');
    } else {
        $shown = 'Any date';
    }

    $presets = ['today' => 'Today', 'last-7' => 'Last 7 days', 'this-month' => 'This month', 'last-month' => 'Last month', 'custom' => 'Custom'];
@endphp
<div {{ $attributes->merge(['class' => 'dropdown picker date-range']) }} data-date-range>
    <label id="{{ $id }}-label" for="{{ $id }}-toggle" class="visually-hidden">{{ $label }}</label>
    <button type="button" id="{{ $id }}-toggle" @class(['form-select form-dropdown-toggle text-start', 'is-invalid' => $hasError]) data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-haspopup="dialog"
            aria-labelledby="{{ $id }}-label {{ $id }}-toggle" @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        <span class="form-dropdown-label" aria-hidden="true">{{ $label }}</span>
        <span class="form-dropdown-text">{{ $shown }}</span>
    </button>
    <div class="dropdown-menu form-dropdown-menu picker-menu date-range-menu" role="dialog" aria-label="Choose {{ strtolower($label) }}">
        <ul class="date-range-presets list-unstyled mb-0">
            @foreach ($presets as $value => $text)
                <li><button type="button" class="dropdown-item" data-preset="{{ $value }}" aria-current="false">{{ $text }} <i class="bi bi-check-lg" aria-hidden="true"></i></button></li>
            @endforeach
        </ul>
        <div class="date-range-calendar">
            <div class="picker-head">
                <button type="button" class="btn btn-secondary btn-sm" data-step="-1" aria-label="Previous month"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <div class="picker-title" aria-live="polite"></div>
                <button type="button" class="btn btn-secondary btn-sm" data-step="1" aria-label="Next month"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            </div>
            <div class="picker-grid" role="grid"></div>
            <div class="date-range-foot">
                <span class="small text-body-secondary me-auto" data-range-text aria-live="polite"></span>
                <button type="button" class="btn btn-link btn-sm" data-range-clear>Clear</button>
                <button type="button" class="btn btn-primary btn-sm" data-range-apply>Apply</button>
            </div>
        </div>
    </div>
    <input type="hidden" name="{{ $fromName }}" value="{{ $from }}" class="picker-value" data-range-from>
    <input type="hidden" name="{{ $toName }}" value="{{ $to }}" class="picker-value" data-range-to>
    @if ($hasError)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
    @endif
</div>
