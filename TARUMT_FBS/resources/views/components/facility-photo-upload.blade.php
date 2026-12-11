{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@props(['id', 'label', 'error' => null, 'firstPhotoCover' => false, 'maxPhotos' => \App\Models\Facility::MAX_PHOTOS])

<label for="{{ $id }}" class="form-label">{{ $label }}</label>
<input type="file" id="{{ $id }}" name="photos[]" accept=".jpg,.jpeg,.png,.webp" multiple
       @class(['form-control', 'is-invalid' => $error]) data-facility-photo-input="{{ $maxPhotos }}"
       data-max-bytes="{{ \App\Services\PhotoUpload::MAX_KILOBYTES * 1024 }}" @if ($firstPhotoCover) data-first-photo-cover @endif @disabled($maxPhotos === 0)
       aria-describedby="{{ $id }}-hint {{ $id }}-error" @if ($error) aria-invalid="true" @endif>
<p id="{{ $id }}-hint" class="form-text mb-0">
    Add up to {{ $maxPhotos }} JPG, PNG or WebP photos per save, up to 2 MB each. You can select them in batches. {{ $slot }}
</p>
<p id="{{ $id }}-error" class="small text-danger mb-0" data-facility-photo-error role="status">{{ $error }}</p>
<div class="d-flex flex-wrap align-items-start gap-2 mt-2">
    {{ $savedPhotos ?? '' }}
    <div class="d-flex flex-wrap gap-2" data-facility-photo-previews></div>
</div>
<template data-facility-photo-template>
    <div class="d-flex flex-column align-items-center gap-1">
        <x-facility-photo-thumbnail />
        <span class="small text-body-secondary" data-facility-cover-label>Cover</span>
        <button type="button" class="btn btn-sm btn-secondary" data-remove-facility-photo>Remove</button>
    </div>
</template>
