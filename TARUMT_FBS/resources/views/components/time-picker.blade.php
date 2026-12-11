{{-- Author: TAR UMT FBS team (M1-M4) --}}
@props(['name', 'label', 'id' => null, 'value' => '', 'mode' => 'venue', 'opens' => '09:00', 'closes' => '21:00', 'end' => false, 'step' => 5, 'required' => false, 'error' => null, 'inline' => false])
@php
    $id = $id ?? $name;
    $value = (string) $value;
    $hasError = is_string($error) && $error !== '';
    $isVenue = $mode === 'venue';
    $opens = substr($opens, 0, 5);
    $closes = substr($closes, 0, 5);
    $clock = fn ($time) => date('g:i A', strtotime($time));

    $hours = [];
    foreach (range(0, 23) as $hour) {
        $time = sprintf('%02d:00', $hour);
        $inList = $end ? $time > $opens && $time <= $closes : $time >= $opens && $time < $closes;
        if ($inList) {
            $hours[$time] = $clock($time);
        }
    }

    $pickedHour = substr($value, 0, 2);
    $pickedMinute = substr($value, 3, 2);
    $shown = $value === '' ? '' : ($isVenue ? ($hours[$value] ?? $value) : $value);
@endphp
<div {{ $attributes->merge(['class' => 'dropdown picker time-picker']) }} data-time-picker data-mode="{{ $mode }}" @if ($inline) data-inline @endif @if ($isVenue) data-opens="{{ $opens }}" data-closes="{{ $closes }}" @if ($end) data-end @endif @endif>
    <label id="{{ $id }}-label" for="{{ $id }}-toggle" @class(['form-label', 'visually-hidden' => $inline])>{{ $label }}</label>
    <button type="button" id="{{ $id }}-toggle" @class(['form-select form-dropdown-toggle text-start', 'picker-inline-toggle' => $inline, 'is-invalid' => $hasError]) data-bs-toggle="dropdown" @unless ($isVenue) data-bs-auto-close="outside" @endunless aria-expanded="false"
            aria-labelledby="{{ $id }}-label {{ $id }}-toggle" @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        @if ($inline)<span class="form-dropdown-label" aria-hidden="true">{{ $label }}</span>@endif
        <span @class(['form-dropdown-text', 'text-body-secondary' => $shown === ''])>{{ $shown === '' ? 'Pick a time' : $shown }}</span>
    </button>
    <div class="dropdown-menu form-dropdown-menu picker-menu" aria-label="Choose {{ strtolower($label) }}">
        @if ($isVenue)
            <ul class="picker-column list-unstyled mb-0">
                @foreach ($hours as $time => $text)
                    <li><button type="button" @class(['dropdown-item', 'active' => $time === $value]) data-value="{{ $time }}" aria-current="{{ $time === $value ? 'true' : 'false' }}">{{ $text }} <i class="bi bi-check-lg" aria-hidden="true"></i></button></li>
                @endforeach
            </ul>
        @else
            <div class="picker-columns">
                <ul class="picker-column list-unstyled mb-0" aria-label="Hour">
                    @foreach (range(0, 23) as $hour)
                        @php $text = sprintf('%02d', $hour); @endphp
                        <li><button type="button" @class(['dropdown-item', 'active' => $text === $pickedHour]) data-hour="{{ $text }}" aria-current="{{ $text === $pickedHour ? 'true' : 'false' }}">{{ $text }}</button></li>
                    @endforeach
                </ul>
                <ul class="picker-column list-unstyled mb-0" aria-label="Minute">
                    @foreach (range(0, 59, (int) $step) as $minute)
                        @php $text = sprintf('%02d', $minute); @endphp
                        <li><button type="button" @class(['dropdown-item', 'active' => $text === $pickedMinute]) data-minute="{{ $text }}" aria-current="{{ $text === $pickedMinute ? 'true' : 'false' }}">{{ $text }}</button></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
    <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" class="picker-value" tabindex="-1" aria-hidden="true" autocomplete="off" data-error="Pick a time." @required($required)>
    @if ($hasError)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
    @endif
</div>
