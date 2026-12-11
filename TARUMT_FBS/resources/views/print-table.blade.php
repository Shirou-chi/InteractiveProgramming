{{-- Author: Koh Kai Minn (M4 Payment & Reporting) --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · TAR UMT</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1a1a1a; background: #fff; margin: 24px; font-size: 13px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 20px 0 0; }
        p { margin: 0 0 4px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { text-align: left; padding: 6px 8px; border-bottom: 1px solid #ddd; vertical-align: top; }
        th { background: #f2f2f2; border-bottom: 2px solid #999; }
        .back { display: inline-block; margin-top: 12px; }
        @media print { .back { display: none; } }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>Printed {{ now()->format('j M Y, H:i') }}</p>
    @foreach ($filters as $filter)
        <p>{{ $filter }}</p>
    @endforeach
    <a href="#" class="back" onclick="window.print(); return false;">Print this page</a>

    @foreach ($tables as $table)
        @if ($table['title'] !== '')
            <h2>{{ $table['title'] }}</h2>
        @endif
        <table>
            <thead>
                <tr>
                    @foreach ($table['headings'] as $heading)
                        <th scope="col">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($table['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($table['headings']) }}">Nothing matches these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>
