{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@php
    $descriptionError = $showErrors ? $errors->first('description') : '';
    $photoError = $showErrors ? $errors->first('photo') : '';
@endphp
<div class="mb-3">
    <label for="{{ $prefix }}description" class="form-label">Describe it</label>
    <textarea id="{{ $prefix }}description" name="description" @class(['form-control', 'is-invalid' => $descriptionError]) rows="4" maxlength="255" placeholder="e.g. Net is torn near the left post, about 30 cm."
              @if ($descriptionError) aria-invalid="true" aria-describedby="{{ $prefix }}description-error" @endif>{{ $showErrors ? old('description') : '' }}</textarea>
    @if ($descriptionError)
        <div id="{{ $prefix }}description-error" class="invalid-feedback">{{ $descriptionError }}</div>
    @endif
</div>

<p class="form-label">Photo (optional, JPG, PNG or WebP, up to 2 MB)</p>
<div class="d-flex flex-wrap gap-3 mb-2">
    <label class="dropzone m2-file d-flex flex-column align-items-center justify-content-center gap-1 small text-body-secondary">
        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="visually-hidden" data-damage-photo
               @if ($photoError) aria-invalid="true" aria-describedby="{{ $prefix }}photo-error" @endif>
        <i class="bi bi-upload fs-5 text-body" aria-hidden="true"></i><span class="text-truncate mw-100 px-2" data-photo-name>Add photo</span>
    </label>
</div>
@if ($photoError)
    <div id="{{ $prefix }}photo-error" class="text-danger small">{{ $photoError }}</div>
@endif
