{{-- Module: Shared | Owner: whole team | Component: dropdown picker, use it instead of a native <select> (DS "Inputs and selection") --}}
{{-- Use: <x-dropdown label="Facility" name="facility" :options="['Badminton Hall', 'Futsal Court']" selected="Futsal Court" />
     or:  <x-dropdown label="Role" name="role" :options="['student' => 'Student', 'alumni' => 'Alumni']" selected="alumni" />
     options  = a list of texts (each text is also its value) or value => text pairs.
     selected = the picked value (default: the first option). id defaults to name.
     The hidden input sends the picked value with the form. Picking an item is handled in resources/js/app.js. --}}
@props(['label', 'name', 'options' => [], 'selected' => null, 'id' => null])
@php
    $id = $id ?? $name;
    // A plain list ['A', 'B'] becomes ['A' => 'A', 'B' => 'B'] so every option has a value and a text
    if (array_is_list($options)) {
        $options = array_combine($options, $options);
    }
    $selected = (string) ($selected ?? array_key_first($options));
@endphp
<div {{ $attributes->merge(['class' => 'dropdown form-dropdown']) }}>
    <label id="{{ $id }}-label" for="{{ $id }}" class="form-label">{{ $label }}</label>
    {{-- aria-labelledby reads "label + current value", e.g. "Facility, Futsal Court".
         form-select gives the button the same look as a Bootstrap input (border, chevron, lime focus ring). --}}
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
