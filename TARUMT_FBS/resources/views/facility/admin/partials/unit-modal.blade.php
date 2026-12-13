{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@php
    $isEdit = $mode === 'edit';
    $modalId = $mode . '-unit-modal';
    $formId = $mode . '-unit-form';
    $idPrefix = $mode . '-unit';
    $unit = $isEdit ? $editingUnit : null;
    $action = $isEdit
        ? route('facility.admin.units.update', ['unit' => $unit, 'page' => $units->currentPage()] + $sortParams)
        : route('facility.admin.units.store', ['facility' => $selected] + $sortParams);
    $nameValue = $fromUnit ? old('name') : ($unit?->name ?? '');
    $floorValue = $fromUnit ? old('floor') : ($unit?->floor ?? $unitDefaults?->floor);
    $minValue = $fromUnit ? old('min_pax') : ($unit?->min_pax ?? $unitDefaults?->min_pax);
    $maxValue = $fromUnit ? old('max_pax') : ($unit?->max_pax ?? $unitDefaults?->max_pax);
    $activeValue = $fromUnit ? old('is_active') : ($unit?->is_active ?? true);
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="{{ $formId }}" method="post" action="{{ $action }}" data-focus-error>
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif
                <div class="modal-header px-4">
                    <div>
                        <h2 class="modal-title fs-4" id="{{ $modalId }}-title">{{ $isEdit ? 'Edit ' . $unit->name : 'Add a unit' }}</h2>
                        <p class="small text-body-secondary mb-0">{{ $selected->name }} · {{ $selected->building }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="{{ $idPrefix }}-name" class="form-label">Unit name</label>
                            <input id="{{ $idPrefix }}-name" name="name" class="form-control @error('name', 'unit') is-invalid @enderror" value="{{ $nameValue }}"
                                   @error('name', 'unit') aria-invalid="true" aria-describedby="{{ $idPrefix }}-name-error" @enderror>
                            @error('name', 'unit')
                                <div id="{{ $idPrefix }}-name-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <label for="{{ $idPrefix }}-floor" class="form-label">Floor</label>
                            <input id="{{ $idPrefix }}-floor" name="floor" class="form-control @error('floor', 'unit') is-invalid @enderror" value="{{ $floorValue }}"
                                   @error('floor', 'unit') aria-invalid="true" aria-describedby="{{ $idPrefix }}-floor-error" @enderror>
                            @error('floor', 'unit')
                                <div id="{{ $idPrefix }}-floor-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6">
                            <label for="{{ $idPrefix }}-min" class="form-label">Minimum people</label>
                            <input type="number" id="{{ $idPrefix }}-min" name="min_pax" min="1" class="form-control @error('min_pax', 'unit') is-invalid @enderror" value="{{ $minValue }}"
                                   @error('min_pax', 'unit') aria-invalid="true" aria-describedby="{{ $idPrefix }}-min-error" @enderror>
                            @error('min_pax', 'unit')
                                <div id="{{ $idPrefix }}-min-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6">
                            <label for="{{ $idPrefix }}-max" class="form-label">Maximum people</label>
                            <input type="number" id="{{ $idPrefix }}-max" name="max_pax" min="1" class="form-control @error('max_pax', 'unit') is-invalid @enderror" value="{{ $maxValue }}"
                                   @error('max_pax', 'unit') aria-invalid="true" aria-describedby="{{ $idPrefix }}-max-error" @enderror>
                            @error('max_pax', 'unit')
                                <div id="{{ $idPrefix }}-max-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="{{ $idPrefix }}-active" name="is_active" value="1" @checked($activeValue)>
                                <label class="form-check-label" for="{{ $idPrefix }}-active">Bookable</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer px-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    @unless ($isEdit)
                        <button type="button" class="btn btn-secondary" id="clear-unit-form">
                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Clear
                        </button>
                    @endunless
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save unit' : 'Add unit' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
