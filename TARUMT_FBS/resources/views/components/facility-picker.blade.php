{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
@props(['id', 'facilities', 'selected' => null, 'error' => null, 'name' => 'facility_id'])

@php
    $facilityOptions = $facilities->mapWithKeys(fn ($facility) => [$facility->id => $facility->name . ' · ' . $facility->building]);
    $duplicateLabels = $facilityOptions->duplicates();
    $facilityOptions = $facilityOptions->map(fn ($label, $id) => $duplicateLabels->contains($label) ? $label . ' (#' . $id . ')' : $label);
@endphp

<div {{ $attributes }} data-facility-picker>
    <label for="{{ $id }}" class="form-label">Facility</label>
    <input type="text" id="{{ $id }}" class="form-control @if ($error) is-invalid @endif" value="{{ $facilityOptions->get((int) $selected) }}" placeholder="Search by facility or building" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $id }}-options" required @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    <input type="hidden" name="{{ $name }}" value="{{ $facilityOptions->has((int) $selected) ? (int) $selected : '' }}" class="picker-value facility-picker-value">
    @if ($error)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
    @endif
    <div class="position-relative">
        <div id="{{ $id }}-menu" class="dropdown-menu w-100 p-0 mt-1 overflow-auto shadow" style="max-height: 16rem">
            <div id="{{ $id }}-options" class="list-group list-group-flush" role="listbox" aria-label="Matching facilities">
                @foreach ($facilities as $facility)
                    <button type="button" id="{{ $id }}-{{ $facility->id }}" class="list-group-item list-group-item-action py-2" role="option" aria-selected="false" tabindex="-1" data-id="{{ $facility->id }}" data-label="{{ $facilityOptions[$facility->id] }}">
                        <span class="d-block fw-semibold">{{ $facility->name }}</span>
                        <span class="d-block small opacity-75">{{ $facility->building }}@if ($duplicateLabels->contains($facility->name . ' · ' . $facility->building)) · #{{ $facility->id }}@endif</span>
                    </button>
                @endforeach
            </div>
            <p id="{{ $id }}-empty" class="small text-body-secondary px-3 py-2 mb-0 d-none" role="status">No matching facilities.</p>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-facility-picker]').forEach((picker) => {
                const facilitySearch = picker.querySelector('[role="combobox"]');
                const facilityId = picker.querySelector('input[type="hidden"]');
                const menu = picker.querySelector('.dropdown-menu');
                const options = [...menu.querySelectorAll('[role="option"]')];
                const noFacilities = menu.querySelector('[role="status"]');
                let matches = [];
                let activeIndex = -1;

                function syncSelection() {
                    const selected = facilityId.value !== '';
                    facilitySearch.setCustomValidity(facilitySearch.value && !selected ? 'Select a facility from the suggestions.' : '');

                    if (selected) {
                        facilitySearch.classList.remove('is-invalid');
                        facilitySearch.removeAttribute('aria-invalid');
                        facilitySearch.removeAttribute('aria-describedby');
                        picker.querySelector('.invalid-feedback')?.remove();
                    }

                    facilityId.dispatchEvent(new Event('change', { bubbles: true }));
                }

                function highlightFacility(index, scroll = false) {
                    const previous = matches[activeIndex];
                    previous?.classList.remove('active');
                    previous?.setAttribute('aria-selected', 'false');
                    activeIndex = index;
                    const option = matches[index];

                    if (!option) {
                        facilitySearch.removeAttribute('aria-activedescendant');
                        return;
                    }

                    option.classList.add('active');
                    option.setAttribute('aria-selected', 'true');
                    facilitySearch.setAttribute('aria-activedescendant', option.id);
                    if (scroll) option.scrollIntoView({ block: 'nearest' });
                }

                function showFacilities() {
                    highlightFacility(-1);
                    const terms = facilityId.value ? [] : facilitySearch.value.toLowerCase().trim().split(/\s+/);
                    matches = options.filter((option) => {
                        const visible = terms.every((term) => option.dataset.label.toLowerCase().includes(term));
                        option.classList.toggle('d-none', !visible);
                        return visible;
                    });
                    menu.scrollTop = 0;
                    menu.classList.add('show');
                    noFacilities.classList.toggle('d-none', matches.length > 0);
                    facilitySearch.setAttribute('aria-expanded', 'true');
                }

                function hideFacilities() {
                    highlightFacility(-1);
                    menu.classList.remove('show');
                    facilitySearch.setAttribute('aria-expanded', 'false');
                }

                function pickFacility(option) {
                    facilityId.value = option.dataset.id;
                    facilitySearch.value = option.dataset.label;
                    syncSelection();
                    hideFacilities();
                }

                facilitySearch.addEventListener('focus', showFacilities);
                facilitySearch.addEventListener('click', () => {
                    if (!menu.classList.contains('show')) showFacilities();
                });
                facilitySearch.addEventListener('input', () => {
                    facilityId.value = '';
                    syncSelection();
                    showFacilities();
                });
                facilitySearch.addEventListener('keydown', (event) => {
                    if (event.isComposing) return;
                    const open = menu.classList.contains('show');

                    if (event.key === 'Tab' || (event.key === 'Escape' && open)) {
                        if (event.key === 'Escape') {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        hideFacilities();
                    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        event.preventDefault();
                        if (!open) showFacilities();
                        if (matches.length === 0) return;

                        const direction = event.key === 'ArrowDown' ? 1 : -1;
                        const start = activeIndex < 0 && direction === -1 ? 0 : activeIndex;
                        highlightFacility((start + direction + matches.length) % matches.length, true);
                    } else if (event.key === 'Enter' && open && matches.length > 0) {
                        event.preventDefault();
                        if (activeIndex >= 0 || matches.length === 1) {
                            pickFacility(matches[Math.max(activeIndex, 0)]);
                        } else {
                            highlightFacility(0, true);
                        }
                    }
                });

                menu.addEventListener('mousedown', (event) => {
                    if (event.target.closest('[role="option"]')) event.preventDefault();
                });
                menu.addEventListener('click', (event) => {
                    const option = event.target.closest('[role="option"]');
                    if (option) pickFacility(option);
                });
                document.addEventListener('pointerdown', (event) => {
                    if (!picker.contains(event.target)) hideFacilities();
                });
                picker.closest('.modal')?.addEventListener('hide.bs.modal', hideFacilities);
            });
        </script>
    @endpush
@endonce
