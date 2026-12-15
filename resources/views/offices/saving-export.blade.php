<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Monitoring Saving - {{ $office->name }}</title>
    <style>
        @page { margin: 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color: #111827; }
        h2 { margin: 0 0 2px 0; font-size: 13px; text-transform: uppercase; }
        p.sub { margin: 0 0 8px 0; font-size: 9px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 12px; table-layout: fixed; }
        th, td { border: 1px solid #374151; padding: 3px 4px; word-wrap: break-word; }
        th { background-color: #1f2937; color: #ffffff; text-align: center; font-weight: bold; }
        .subhead { background-color: #e5e7eb; color: #111827; font-weight: bold; text-align: center; font-size: 8px; }
        .section-row { background-color: #d1d5db; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bg-up { background-color: #dcfce7; color: #14532d; }
        .bg-down { background-color: #ffedd5; color: #7f1d1d; }
        .bg-flat { background-color: #dbeafe; color: #1e3a8a; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @php
        $periodChunks = !empty($isPdf) ? array_chunk($periods, 6) : [$periods];
        $baselinePeriod = $periods[0] ?? ['year' => $year, 'month' => 1, 'label' => "JANUARI {$year}"];
    @endphp

    @foreach ($periodChunks as $chunkIdx => $chunkPeriods)
        <h2>MONITORING SAVING — {{ $office->name }}</h2>
        <p class="sub">{{ $office->type }} | {{ $office->address }} | Periode: {{ $fromMonth }} s/d {{ $toMonth }}@if(count($periodChunks) > 1) (Bagian {{ $chunkIdx + 1 }}/{{ count($periodChunks) }})@endif</p>

        <table>
            <thead>
                <tr>
                    <th style="width: 150px; text-align: left; background-color: #1e3a8a;">TOTAL SALDO SIMPANAN</th>
                    @foreach ($chunkPeriods as $p)
                        <th style="background-color: #1e3a8a;">{{ $p['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>TOTAL REKENING</strong></td>
                    @foreach ($chunkPeriods as $p)
                        @php
                            $gIdx = ($chunkIdx * 6) + $loop->index;
                            $tCnt = $totalSavingSeries[0]['account_count'][$gIdx] ?? null;
                        @endphp
                        <td class="text-right"><strong>{{ $tCnt !== null ? number_format($tCnt, 0, ',', '.') : '-' }}</strong></td>
                    @endforeach
                </tr>
                <tr>
                    <td><strong>TOTAL SALDO SIMPANAN</strong></td>
                    @foreach ($chunkPeriods as $p)
                        @php
                            $gIdx = ($chunkIdx * 6) + $loop->index;
                            $tAmt = $totalSavingSeries[0]['amount'][$gIdx] ?? null;
                        @endphp
                        <td class="text-right"><strong>{{ $tAmt !== null ? number_format($tAmt, 0, ',', '.') : '-' }}</strong></td>
                    @endforeach
                </tr>
            </tbody>
        </table>

        @foreach ($products as $prod)
            <table>
                <thead>
                    <tr>
                        <th style="width: 150px; text-align: left;">{{ strtoupper($prod->name) }}</th>
                        @foreach ($chunkPeriods as $p)
                            <th>{{ $p['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>JUMLAH REKENING</strong></td>
                        @foreach ($chunkPeriods as $p)
                            @php $r = $reports->get("{$p['year']}-{$p['month']}-{$prod->name}"); @endphp
                            <td class="text-right">{{ $r ? number_format($r->account_count, 0, ',', '.') : '-' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td><strong>NOMINAL TABUNGAN</strong></td>
                        @foreach ($chunkPeriods as $p)
                            @php $r = $reports->get("{$p['year']}-{$p['month']}-{$prod->name}"); @endphp
                            <td class="text-right">{{ $r ? number_format($r->amount, 0, ',', '.') : '-' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td colspan="{{ 1 + count($chunkPeriods) }}" class="section-row">PERKEMBANGAN DARI BULAN SEBELUMNYA</td>
                    </tr>
                    @foreach ([
                        ['key' => 'account_count', 'label' => 'JUMLAH REKENING'],
                        ['key' => 'amount', 'label' => 'NOMINAL TABUNGAN'],
                    ] as $metric)
                        <tr>
                            <td><strong>{{ $metric['label'] }}</strong></td>
                            @foreach ($chunkPeriods as $p)
                                @php $globalIdx = ($chunkIdx * 6) + $loop->index; @endphp
                                @if ($p['is_baseline'] || $globalIdx === 0)
                                    <td class="text-center">-</td>
                                @else
                                    @php
                                        $curr = $reports->get("{$p['year']}-{$p['month']}-{$prod->name}");
                                        $prevP = $periods[$globalIdx - 1];
                                        $prev = $reports->get("{$prevP['year']}-{$prevP['month']}-{$prod->name}");
                                        $hasBoth = $curr && $prev;
                                        $diff = $hasBoth ? ((float) $curr->{$metric['key']} - (float) $prev->{$metric['key']}) : null;
                                        $cls = $hasBoth ? ($diff > 0 ? 'bg-up' : ($diff < 0 ? 'bg-down' : 'bg-flat')) : '';
                                    @endphp
                                    <td class="text-right {{ $cls }}">{{ $hasBoth ? number_format($diff, 0, ',', '.') : '-' }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="{{ 1 + count($chunkPeriods) }}" class="section-row">PERKEMBANGAN DARI {{ $baselinePeriod['label'] }}</td>
                    </tr>
                    @foreach ([
                        ['key' => 'account_count', 'label' => 'JUMLAH REKENING'],
                        ['key' => 'amount', 'label' => 'NOMINAL TABUNGAN'],
                    ] as $metric)
                        <tr>
                            <td><strong>{{ $metric['label'] }}</strong></td>
                            @foreach ($chunkPeriods as $p)
                                @if ($p['is_baseline'])
                                    <td class="text-center">-</td>
                                @else
                                    @php
                                        $curr = $reports->get("{$p['year']}-{$p['month']}-{$prod->name}");
                                        $base = $reports->get("{$baselinePeriod['year']}-{$baselinePeriod['month']}-{$prod->name}");
                                        $hasBoth = $curr && $base;
                                        $diff = $hasBoth ? ((float) $curr->{$metric['key']} - (float) $base->{$metric['key']}) : null;
                                        $cls = $hasBoth ? ($diff > 0 ? 'bg-up' : ($diff < 0 ? 'bg-down' : 'bg-flat')) : '';
                                    @endphp
                                    <td class="text-right {{ $cls }}">{{ $hasBoth ? number_format($diff, 0, ',', '.') : '-' }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>
