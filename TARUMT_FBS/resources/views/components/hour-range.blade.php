{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
@props(['id', 'label' => 'Time', 'fromName' => 'hour_from', 'toName' => 'hour_to', 'from' => '', 'to' => '', 'error' => null, 'note' => null])
@php
    $from = (string) $from;
    $to = (string) $to;
    $hasError = is_string($error) && $error !== '';
    $hourText = fn ($hour) => sprintf('%02d:00', (int) $hour);

    if ($from === '' && $to === '') {
        $shown = 'Any time';
    } else {
        $shown = ($from === '' ? '00:00' : $hourText($from)) . ' – ' . ($to === '' ? '24:00' : $hourText($to));
    }

    $columns = [
        ['title' => 'From', 'name' => 'from', 'value' => $from, 'hours' => range(0, 23)],
        ['title' => 'To', 'name' => 'to', 'value' => $to, 'hours' => range(1, 24)],
    ];
@endphp
<div {{ $attributes->merge(['class' => 'dropdown picker hour-range']) }} data-hour-range>
    <label id="{{ $id }}-label" for="{{ $id }}-toggle" class="visually-hidden">{{ $label }}</label>
    <button type="button" id="{{ $id }}-toggle" @class(['form-select form-dropdown-toggle text-start', 'is-invalid' => $hasError]) data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
            aria-labelledby="{{ $id }}-label {{ $id }}-toggle" @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        <span class="form-dropdown-label" aria-hidden="true">{{ $label }}</span>
        <span class="form-dropdown-text">{{ $shown }}</span>
    </button>
    <div class="dropdown-menu form-dropdown-menu picker-menu hour-range-menu">
        <div class="picker-columns">
            @foreach ($columns as $column)
                <ul class="picker-column list-unstyled mb-0" aria-label="{{ $column['title'] }}" data-hour-column="{{ $column['name'] }}">
                    <li class="hour-range-title" aria-hidden="true">{{ $column['title'] }}</li>
                    <li><button type="button" @class(['dropdown-item', 'active' => $column['value'] === '']) data-hour="" aria-current="{{ $column['value'] === '' ? 'true' : 'false' }}">Any</button></li>
                    @foreach ($column['hours'] as $hour)
                        @php $picked = $column['value'] !== '' && (int) $column['value'] === $hour; @endphp
                        <li><button type="button" @class(['dropdown-item', 'active' => $picked]) data-hour="{{ $hour }}" aria-current="{{ $picked ? 'true' : 'false' }}">{{ $hourText($hour) }}</button></li>
                    @endforeach
                </ul>
            @endforeach
        </div>
        @if ($note)
            <p class="hour-range-note small text-body-secondary mb-0">{{ $note }}</p>
        @endif
    </div>
    <input type="hidden" name="{{ $fromName }}" value="{{ $from }}" data-hour-input="from">
    <input type="hidden" name="{{ $toName }}" value="{{ $to }}" data-hour-input="to">
    @if ($hasError)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
    @endif
</div>
