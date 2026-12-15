<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Monitoring {{ $title }} - {{ $office->name }}</title>
    <style>
        @page { margin: 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color: #111827; }
        h2 { margin: 0 0 2px 0; font-size: 13px; text-transform: uppercase; }
        p.sub { margin: 0 0 8px 0; font-size: 9px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; table-layout: fixed; }
        th, td { border: 1px solid #374151; padding: 4px 5px; word-wrap: break-word; }
        th { background-color: #1f2937; color: #ffffff; text-align: center; font-weight: bold; }
        .tot-row { background-color: #e5e7eb; font-weight: bold; }
        .text-right { text-align: right; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @php
        $periodChunks = !empty($isPdf) ? array_chunk($periods, 6) : [$periods];
    @endphp

    @foreach ($periodChunks as $chunkIdx => $chunkPeriods)
        <h2>MONITORING {{ strtoupper($title) }} — {{ $office->name }}</h2>
        <p class="sub">{{ $office->type }} | {{ $office->address }} | Periode: {{ $fromMonth }} s/d {{ $toMonth }}@if(count($periodChunks) > 1) (Bagian {{ $chunkIdx + 1 }}/{{ count($periodChunks) }})@endif</p>

        <table>
            <thead>
                <tr>
                    <th style="width: 180px; text-align: left;">KOMPONEN</th>
                    @foreach ($chunkPeriods as $p)
                        <th>{{ $p['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($distinctItemNames as $itemName)
                    <tr>
                        <td><strong>{{ $itemName }}</strong></td>
                        @foreach ($chunkPeriods as $p)
                            @php $val = (float) ($groupedMatrix[$itemName]["{$p['year']}-{$p['month']}"] ?? 0); @endphp
                            <td class="text-right">{{ $val > 0 ? number_format($val, 0, ',', '.') : '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="tot-row">
                    <td>TOTAL {{ strtoupper($title) }}</td>
                    @foreach ($chunkPeriods as $p)
                        @php
                            $colSum = 0.0;
                            foreach ($distinctItemNames as $itemName) {
                                $colSum += (float) ($groupedMatrix[$itemName]["{$p['year']}-{$p['month']}"] ?? 0);
                            }
                        @endphp
                        <td class="text-right">{{ number_format($colSum, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>
