{{-- Author: TAR UMT FBS team (M1-M4) --}}
@props(['label', 'name', 'options' => [], 'selected' => null, 'id' => null, 'placeholder' => null, 'error' => null, 'filters' => [], 'filterBy' => null, 'optionData' => [], 'inline' => false])
@php
    $id = $id ?? $name;
    if (array_is_list($options)) {
        $options = array_combine($options, $options);
    }
    if ($placeholder !== null) {
        $selected = array_key_exists((string) $selected, $options) ? (string) $selected : '';
    } else {
        $selected = (string) ($selected ?? array_key_first($options));
    }
    $showPlaceholder = $placeholder !== null && $selected === '';
    $hasError = is_string($error) && $error !== '';
@endphp
<div {{ $attributes->merge(['class' => 'dropdown form-dropdown']) }} @if ($filterBy) data-filter-by="{{ $filterBy }}" @endif @if ($placeholder !== null) data-placeholder="{{ $placeholder }}" @endif>
    <label id="{{ $id }}-label" for="{{ $id }}" @class(['form-label', 'visually-hidden' => $inline])>{{ $label }}</label>
    <button type="button" id="{{ $id }}" @class(['form-select form-dropdown-toggle text-start', 'is-invalid' => $hasError]) data-bs-toggle="dropdown" aria-expanded="false"
            aria-labelledby="{{ $id }}-label {{ $id }}" @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        @if ($inline)
            <span class="form-dropdown-label" aria-hidden="true">{{ $label }}</span>
        @endif
        <span @class(['form-dropdown-text', 'text-body-secondary' => $showPlaceholder])>{{ $showPlaceholder ? $placeholder : $options[$selected] ?? '' }}</span>
    </button>
    <ul class="dropdown-menu form-dropdown-menu w-100">
        @foreach ($options as $value => $text)
            @php $isPicked = (string) $value === $selected && ! $showPlaceholder; @endphp
            <li>
                <button type="button" class="dropdown-item {{ $isPicked ? 'active' : '' }}" data-value="{{ $value }}"
                        aria-current="{{ $isPicked ? 'true' : 'false' }}" @isset($filters[$value]) data-filter="{{ $filters[$value] }}" @endisset
                        @foreach ($optionData[$value] ?? [] as $dataKey => $dataValue) data-{{ $dataKey }}="{{ $dataValue }}" @endforeach>
                    {{ $text }} <i class="bi bi-check-lg" aria-hidden="true"></i>
                </button>
            </li>
        @endforeach
    </ul>
    <input type="hidden" name="{{ $name }}" value="{{ $selected }}">
    @if ($hasError)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
    @endif
</div>
