{{-- Author: Low Jwen Siong (M3 Booking & Queue) --}}
@props(['id', 'action', 'title', 'text', 'keep' => 'Keep booking', 'confirm' => 'Cancel booking'])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-text" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" action="{{ $action }}" method="post">
            @csrf
            <div class="modal-header px-4">
                <h2 class="modal-title fs-3" id="{{ $id }}-title">{{ $title }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <p class="modal-body p-4 mb-0" id="{{ $id }}-text">{{ $text }}</p>
            <div class="modal-footer px-4">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ $keep }}</button>
                <button type="submit" class="btn btn-danger" data-busy-label="Cancelling…">{{ $confirm }}</button>
            </div>
        </form>
    </div>
</div>
