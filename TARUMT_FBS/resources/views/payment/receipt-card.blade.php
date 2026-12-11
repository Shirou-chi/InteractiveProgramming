{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
<style>
    @media print {
        .app-rail-col, .status-strip, .bottom-nav, .btn, .page-heading, .booking-column,
        .app-main > header, body > a {
            display: none !important;
        }
        body {
            background: #fff !important;
        }
        .receipt-column {
            width: 100% !important;
        }
    }
</style>

<div class="col-lg-5 receipt-column">
    <section class="card h-100 bg-light text-dark border-0 receipt" aria-label="Receipt preview">
        <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                <span class="d-flex align-items-center gap-2"><span class="brand-mark">T</span>TAR UMT</span>
                <span class="text-end">
                    <span class="small d-block">Official receipt</span>
                    <span class="font-monospace small">{{ $receipt['number'] }}</span>
                </span>
            </div>
            <dl class="small mb-0 flex-grow-1 d-flex flex-column">
                @foreach ($receipt['info'] as $row)
                    <div class="money-row py-2 border-bottom border-dark border-opacity-10">
                        <dt class="fw-normal">{{ $row['label'] }}</dt>
                        <dd class="text-end mb-0">{{ $row['value'] }}</dd>
                    </div>
                @endforeach
                @foreach ($receipt['lines'] as $line)
                    <div class="money-row py-2 border-bottom border-dark border-opacity-10">
                        <dt class="fw-normal">{{ $line['label'] }}</dt>
                        <dd class="money-row-amount mb-0">{{ $line['amount'] }}</dd>
                    </div>
                @endforeach
                <div class="money-row pt-3 mt-auto">
                    <dt class="fw-semibold fs-6">Total paid</dt>
                    <dd class="money-row-amount fs-3 mb-0">{{ $receipt['total'] }}</dd>
                </div>
            </dl>
            <p class="small mt-3 mb-0">{{ $receipt['paidWith'] }}</p>
            @if (! empty($receipt['reference']))
                <p class="font-monospace small opacity-75 mb-0">Reference: {{ $receipt['reference'] }}</p>
            @endif
        </div>
        <div class="card-footer bg-transparent border-dark border-opacity-10 px-4 py-3">
            @if (! empty($receipt['printUrl']))
                <a href="{{ $receipt['printUrl'] }}" target="_blank" rel="noopener" class="btn btn-outline-dark w-100" data-print-frame><i class="bi bi-printer me-2" aria-hidden="true"></i>Print or save PDF</a>
            @endif
            <p class="small mt-2 mb-0">TAR UMT, Jalan Genting Kelang, 53300 KL</p>
        </div>
    </section>
</div>

<script>
    document.querySelectorAll('[data-print-frame]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            document.getElementById('print-frame')?.remove();

            const frame = document.createElement('iframe');
            frame.id = 'print-frame';
            frame.style.cssText = 'position:absolute;width:0;height:0;border:0;';
            frame.setAttribute('aria-hidden', 'true');
            frame.tabIndex = -1;
            frame.addEventListener('load', () => {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            });
            frame.src = link.href;
            document.body.append(frame);
        });
    });
</script>
