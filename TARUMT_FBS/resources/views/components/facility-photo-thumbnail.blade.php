{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@props(['src' => null, 'alt' => '', 'imageClass' => 'm2-thumb'])

<button type="button" {{ $attributes->class(['facility-photo-thumbnail btn p-0 border-0 rounded-3 overflow-hidden']) }} data-facility-photo aria-label="Enlarge {{ $alt }}">
    <img @if ($src) src="{{ $src }}" @endif alt="{{ $alt }}" class="{{ $imageClass }} d-block">
</button>
