{{-- Author: TAR UMT FBS team (M1-M4) --}}
@props(['name', 'label', 'id' => null, 'value' => '', 'min' => null, 'max' => null, 'required' => false, 'error' => null, 'inline' => false])
@php
    $id = $id ?? $name;
    $value = (string) $value;
    $hasError = is_string($error) && $error !== '';
    $isDate = $value !== '' && \Illuminate\Support\Carbon::canBeCreatedFromFormat($value, 'Y-m-d');
    $shown = $isDate ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $value)->format($inline ? 'D, j M' : 'D j M Y') : $value;
@endphp
<div {{ $attributes->merge(['class' => 'dropdown picker date-picker']) }} data-date-picker @if ($min) data-min="{{ $min }}" @endif @if ($max) data-max="{{ $max }}" @endif>
    <label id="{{ $id }}-label" for="{{ $id }}-toggle" @class(['form-label', 'visually-hidden' => $inline])>{{ $label }}</label>
    <button type="button" id="{{ $id }}-toggle" @class(['form-select form-dropdown-toggle text-start', 'picker-inline-toggle' => $inline, 'is-invalid' => $hasError]) data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-haspopup="dialog"
            aria-labelledby="{{ $id }}-label {{ $id }}-toggle" @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        @if ($inline)<span class="form-dropdown-label" aria-hidden="true">{{ $label }}</span>@endif
        <span @class(['form-dropdown-text', 'text-body-secondary' => $shown === ''])>{{ $shown === '' ? 'Pick a date' : $shown }}</span>
    </button>
    <div class="dropdown-menu form-dropdown-menu picker-menu" role="dialog" aria-label="Choose {{ strtolower($label) }}"></div>
    <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" class="picker-value" tabindex="-1" aria-hidden="true" autocomplete="off" data-error="Pick a date." @required($required)>
    @if ($hasError)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
    @endif
</div>
