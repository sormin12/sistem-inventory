<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <title>{{ $title }} - {{ $organizationName }}</title>
        <style>
            * { box-sizing: border-box; }
            body {
                font-family: DejaVu Sans, sans-serif;
                font-size: 9.5px;
                color: #0F172A;
                margin: 0;
                padding: 16px;
            }
            .header {
                border-bottom: 2px solid #0F172A;
                padding-bottom: 10px;
                margin-bottom: 12px;
            }
            .org {
                font-size: 13px;
                font-weight: bold;
                color: #0F172A;
            }
            .org-addr {
                font-size: 8.5px;
                color: #475569;
                margin-top: 2px;
            }
            .title {
                font-size: 12px;
                font-weight: bold;
                color: #1D4ED8;
                margin-top: 8px;
            }
            .meta-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 12px;
            }
            .meta-table td {
                padding: 3px 6px 3px 0;
                font-size: 8.5px;
                color: #334155;
            }
            .data-table {
                width: 100%;
                border-collapse: collapse;
            }
            .data-table th {
                background-color: #F1F5F9;
                color: #0F172A;
                font-weight: bold;
                text-align: left;
                border: 1px solid #CBD5E1;
                padding: 6px;
                font-size: 8.5px;
            }
            .data-table td {
                border: 1px solid #E2E8F0;
                padding: 5px 6px;
                font-size: 8.5px;
                vertical-align: top;
            }
            .text-right {
                text-align: right;
            }
            .footer {
                margin-top: 14px;
                font-size: 8px;
                color: #475569;
                border-top: 1px solid #CBD5E1;
                padding-top: 6px;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="org">{{ $organizationName }}</div>
            @if ($organizationAddress !== '')
                <div class="org-addr">{{ $organizationAddress }}</div>
            @endif
            <div class="title">{{ $title }}</div>
        </div>

        <table class="meta-table">
            <tr>
                @php $chunks = array_chunk($filterLabels, 3, true); @endphp
                @foreach ($chunks[0] ?? [] as $k => $v)
                    <td><strong>{{ $k }}:</strong> {{ $v }}</td>
                @endforeach
                <td><strong>Total Baris:</strong> {{ number_format($summary['row_count'] ?? count($rows)) }}</td>
            </tr>
            @if (count($chunks) > 1)
                <tr>
                    @foreach (array_slice($chunks, 1) as $chunk)
                        @foreach ($chunk as $k => $v)
                            <td><strong>{{ $k }}:</strong> {{ $v }}</td>
                        @endforeach
                    @endforeach
                </tr>
            @endif
        </table>

        @if (empty($rows))
            <p style="padding: 16px; border: 1px solid #CBD5E1; background: #F8FAFC;">
                Tidak ada data yang cocok dengan filter laporan ini.
            </p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        @foreach ($headings as $heading)
                            <th>{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td class="{{ is_int($cell) || is_float($cell) ? 'text-right' : '' }}">
                                    @if (is_int($cell) || is_float($cell))
                                        {{ number_format((float) $cell, 2, ',', '.') }}
                                    @else
                                        {{ $cell }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="footer">
            Dicetak oleh {{ $generatedBy }} pada {{ $generatedAt }}
        </div>
    </body>
</html>
