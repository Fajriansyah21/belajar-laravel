<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
        h1 { text-align: center; font-size: 16px; margin: 0 0 5px; }
        .subtitle { text-align: center; margin: 0 0 8px; }
        .meta { text-align: right; font-size: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #555; padding: 5px; vertical-align: top; }
        th { background: #eaeaea; font-weight: bold; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    @if (!empty($subtitle))
        <p class="subtitle">{{ $subtitle }}</p>
    @endif
    <p class="meta">Dicetak oleh: {{ $printedBy ?? '-' }} | {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
    <table>
        <thead>
            <tr>
                @foreach ($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) }}">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
