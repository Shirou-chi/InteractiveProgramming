{{-- Author: TAR UMT FBS team (M1-M4) --}}
@props(['value', 'size' => 160])
<div {{ $attributes->merge(['class' => 'ticket-qr']) }} data-qr="{{ $value }}" data-qr-size="{{ $size }}"></div>
@once
    @push('scripts')
        <script src="{{ asset('js/qrcode.min.js') }}"></script>
        <script>
            document.querySelectorAll('[data-qr]:not([data-qr-drawn])').forEach(function (el) {
                var size = parseInt(el.dataset.qrSize, 10) || 160;
                new QRCode(el, { text: el.dataset.qr, width: size, height: size });
                el.dataset.qrDrawn = '1';
            });
        </script>
    @endpush
@endonce
