{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · TAR UMT</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1a1a1a; background: #fff; margin: 24px; font-size: 13px; }
        .receipt { max-width: 480px; margin: 0 auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; }
        .head strong { font-size: 16px; }
        .head div { text-align: right; }
        dl { margin: 0; }
        .row { display: flex; justify-content: space-between; gap: 16px; padding: 6px 0; border-bottom: 1px solid #ddd; }
        .row dt, .row dd { margin: 0; }
        .row dd { text-align: right; }
        .total { font-size: 16px; font-weight: bold; border-bottom: 0; padding-top: 12px; }
        .mono { font-family: monospace; }
        p { margin: 8px 0 0; }
        .back { display: inline-block; margin-top: 16px; }
        @media print { .back { display: none; } }
    </style>
</head>
<body>
    <main class="receipt">
        <div class="head">
            <strong>TAR UMT</strong>
            <div>
                <div>Official receipt</div>
                <div class="mono">{{ $receipt['number'] }}</div>
            </div>
        </div>
        <dl>
            @foreach ($receipt['info'] as $row)
                <div class="row">
                    <dt>{{ $row['label'] }}</dt>
                    <dd>{{ $row['value'] }}</dd>
                </div>
            @endforeach
            @foreach ($receipt['lines'] as $line)
                <div class="row">
                    <dt>{{ $line['label'] }}</dt>
                    <dd>{{ $line['amount'] }}</dd>
                </div>
            @endforeach
            <div class="row total">
                <dt>Total paid</dt>
                <dd>{{ $receipt['total'] }}</dd>
            </div>
        </dl>
        <p>{{ $receipt['paidWith'] }}</p>
        @if (! empty($receipt['reference']))
            <p class="mono">Reference: {{ $receipt['reference'] }}</p>
        @endif
        <p>TAR UMT, Jalan Genting Kelang, 53300 KL</p>
        <a href="#" class="back" onclick="window.print(); return false;">Print this page</a>
    </main>
</body>
</html>
