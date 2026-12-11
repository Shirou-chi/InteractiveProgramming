{{-- Author: Ching Yong Le (M2 Facility & Schedule) --}}
<dialog class="facility-photo-dialog rounded-4 border shadow bg-body text-body p-3" aria-label="Photo preview" data-facility-photo-viewer>
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
        <p class="fw-semibold mb-0" data-facility-photo-label></p>
        <button type="button" class="btn-close flex-shrink-0" aria-label="Close photo preview" data-facility-photo-close autofocus></button>
    </div>
    <img alt="" class="img-fluid d-block mx-auto rounded-3">
</dialog>

@once
    @push('scripts')
        <script>
            document.addEventListener('click', (event) => {
                const thumbnail = event.target.closest('[data-facility-photo]');
                const dialog = thumbnail?.closest('[data-facility-photo-scope]')?.querySelector('[data-facility-photo-viewer]')
                    || document.querySelector('[data-facility-photo-viewer]');
                if (thumbnail && dialog) {
                    const source = thumbnail.querySelector('img');
                    const preview = dialog.querySelector('img');
                    preview.src = source.currentSrc || source.src;
                    preview.alt = source.alt;
                    dialog.querySelector('[data-facility-photo-label]').textContent = thumbnail.getAttribute('aria-label') || 'Photo preview';
                    dialog.showModal();
                    return;
                }
                if (event.target.closest('[data-facility-photo-close]')) {
                    event.target.closest('[data-facility-photo-viewer]')?.close();
                }
            });
            document.querySelectorAll('[data-facility-photo-viewer]').forEach((dialog) => {
                dialog.addEventListener('click', (event) => {
                    if (event.target === event.currentTarget) event.currentTarget.close();
                });
            });
        </script>
    @endpush
@endonce
