@props(['label', 'name', 'options' => [], 'selected' => null, 'id' => null])
@php
    $id = $id ?? $name;
    if (array_is_list($options)) {
        $options = array_combine($options, $options);
    }
    $selected = (string) ($selected ?? array_key_first($options));
@endphp
<div {{ $attributes->merge(['class' => 'dropdown form-dropdown']) }}>
    <label id="{{ $id }}-label" for="{{ $id }}" class="form-label">{{ $label }}</label>
    <button type="button" id="{{ $id }}" class="form-select form-dropdown-toggle text-start" data-bs-toggle="dropdown" aria-expanded="false"
            aria-labelledby="{{ $id }}-label {{ $id }}">
        <span class="form-dropdown-text">{{ $options[$selected] ?? '' }}</span>
    </button>
    <ul class="dropdown-menu form-dropdown-menu w-100">
        @foreach ($options as $value => $text)
            @php $isPicked = (string) $value === $selected; @endphp
            <li>
                <button type="button" class="dropdown-item {{ $isPicked ? 'active' : '' }}" data-value="{{ $value }}"
                        aria-current="{{ $isPicked ? 'true' : 'false' }}">
                    {{ $text }} <i class="bi bi-check-lg" aria-hidden="true"></i>
                </button>
            </li>
        @endforeach
    </ul>
    <input type="hidden" name="{{ $name }}" value="{{ $selected }}">
</div>
