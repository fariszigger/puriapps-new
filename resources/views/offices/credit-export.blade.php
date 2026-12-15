<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Monitoring Kredit Bulanan - {{ $office->name }}</title>
    <style>
        @page { margin: 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5px; color: #111827; }
        h2 { margin: 0 0 2px 0; font-size: 13px; text-transform: uppercase; }
        p.sub { margin: 0 0 8px 0; font-size: 9px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; table-layout: fixed; }
        th, td { border: 1px solid #374151; padding: 3px 4px; word-wrap: break-word; }
        th { background-color: #1f2937; color: #ffffff; text-align: center; font-weight: bold; }
        .subhead { background-color: #e5e7eb; color: #111827; font-weight: bold; text-align: center; font-size: 7.5px; }
        .section-row { background-color: #d1d5db; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge-green { background-color: #16a34a; color: #ffffff; font-weight: bold; text-align: center; padding: 1px 3px; font-size: 7.5px; }
        .badge-red { background-color: #dc2626; color: #ffffff; font-weight: bold; text-align: center; padding: 1px 3px; font-size: 7.5px; }
        .badge-blue { background-color: #2563eb; color: #ffffff; font-weight: bold; text-align: center; padding: 1px 3px; font-size: 7.5px; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @php
        $periodChunks = !empty($isPdf) ? array_chunk($periods, 6) : [$periods];
        $baselinePeriod = $periods[0] ?? ['year' => $prevYear, 'month' => 12];
    @endphp

    @foreach ($periodChunks as $chunkIdx => $chunkPeriods)
        <h2>MONITORING KREDIT BULANAN — {{ $office->name }}</h2>
        <p class="sub">{{ $office->type }} | {{ $office->address }} | Periode: {{ $fromMonth }} s/d {{ $toMonth }}@if(count($periodChunks) > 1) (Bagian {{ $chunkIdx + 1 }}/{{ count($periodChunks) }})@endif</p>

        <table>
            <thead>
                <tr>
                    <th style="width: 110px;">BULAN</th>
                    @foreach ($chunkPeriods as $p)
                        <th colspan="{{ max(1, $aos->count()) }}">{{ $p['label'] }}</th>
                    @endforeach
                </tr>
                <tr>
                    <th class="subhead">NAMA AO</th>
                    @foreach ($chunkPeriods as $p)
                        @foreach ($aos as $ao)
                            <th class="subhead">{{ strtoupper($ao->name) }}</th>
                        @endforeach
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>JML DEBITUR</strong></td>
                    @foreach ($chunkPeriods as $p)
                        @foreach ($aos as $ao)
                            @php $r = $reports->get("{$p['year']}-{$p['month']}-{$ao->id}"); @endphp
                            <td class="text-right">{{ $r ? number_format($r->customer_count, 0, ',', '.') : '-' }}</td>
                        @endforeach
                    @endforeach
                </tr>
                <tr>
                    <td><strong>BAKI DEBET</strong></td>
                    @foreach ($chunkPeriods as $p)
                        @foreach ($aos as $ao)
                            @php $r = $reports->get("{$p['year']}-{$p['month']}-{$ao->id}"); @endphp
                            <td class="text-right">{{ $r ? number_format($r->bakidebet, 0, ',', '.') : '-' }}</td>
                        @endforeach
                    @endforeach
                </tr>
                <tr>
                    <td><strong>NOMINAL NPL</strong></td>
                    @foreach ($chunkPeriods as $p)
                        @foreach ($aos as $ao)
                            @php $r = $reports->get("{$p['year']}-{$p['month']}-{$ao->id}"); @endphp
                            <td class="text-right">{{ $r ? number_format($r->npl_amount, 0, ',', '.') : '-' }}</td>
                        @endforeach
                    @endforeach
                </tr>

                <tr>
                    <td colspan="{{ 1 + (count($chunkPeriods) * max(1, $aos->count())) }}" class="section-row">
                        PERKEMBANGAN DARI BULAN SEBELUMNYA
                    </td>
                </tr>
                @foreach ([
                    ['key' => 'customer_count', 'label' => 'JML DEBITUR', 'upLabel' => 'Bertambah', 'downLabel' => 'Berkurang', 'invertColor' => false],
                    ['key' => 'bakidebet', 'label' => 'BAKI DEBET', 'upLabel' => 'Naik', 'downLabel' => 'Turun', 'invertColor' => false],
                    ['key' => 'npl_amount', 'label' => 'NOMINAL NPL', 'upLabel' => 'Naik', 'downLabel' => 'Turun', 'invertColor' => true],
                ] as $metric)
                    <tr>
                        <td><strong>{{ $metric['label'] }}</strong></td>
                        @foreach ($chunkPeriods as $p)
                            @php
                                $globalIdx = ($chunkIdx * 6) + $loop->index;
                            @endphp
                            @foreach ($aos as $ao)
                                @if ($p['is_baseline'] || $globalIdx === 0)
                                    <td class="text-center">-</td>
                                @else
                                    @php
                                        $curr = $reports->get("{$p['year']}-{$p['month']}-{$ao->id}");
                                        $prevP = $periods[$globalIdx - 1];
                                        $prev = $reports->get("{$prevP['year']}-{$prevP['month']}-{$ao->id}");
                                        $hasBoth = $curr && $prev;
                                        $diff = $hasBoth ? ((float) $curr->{$metric['key']} - (float) $prev->{$metric['key']}) : null;
                                    @endphp
                                    <td class="text-right">
                                        @if ($hasBoth)
                                            <div>{{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 0, ',', '.') }}</div>
                                            @if ($diff > 0)
                                                <div class="{{ $metric['invertColor'] ? 'badge-red' : 'badge-green' }}">{{ $metric['upLabel'] }}</div>
                                            @elseif ($diff < 0)
                                                <div class="{{ $metric['invertColor'] ? 'badge-green' : 'badge-red' }}">{{ $metric['downLabel'] }}</div>
                                            @else
                                                <div class="badge-blue">Tetap</div>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endif
                            @endforeach
                        @endforeach
                    </tr>
                @endforeach

                <tr>
                    <td colspan="{{ 1 + (count($chunkPeriods) * max(1, $aos->count())) }}" class="section-row">
                        PERKEMBANGAN DARI {{ $periods[0]['label'] ?? '' }}
                    </td>
                </tr>
                @foreach ([
                    ['key' => 'customer_count', 'label' => 'JML DEBITUR', 'upLabel' => 'Bertambah', 'downLabel' => 'Berkurang', 'invertColor' => false],
                    ['key' => 'bakidebet', 'label' => 'BAKI DEBET', 'upLabel' => 'Bertambah', 'downLabel' => 'Berkurang', 'invertColor' => false],
                    ['key' => 'npl_amount', 'label' => 'NOMINAL NPL', 'upLabel' => 'Bertambah', 'downLabel' => 'Berkurang', 'invertColor' => true],
                ] as $metric)
                    <tr>
                        <td><strong>{{ $metric['label'] }}</strong></td>
                        @foreach ($chunkPeriods as $p)
                            @foreach ($aos as $ao)
                                @if ($p['is_baseline'])
                                    <td class="text-center">-</td>
                                @else
                                    @php
                                        $curr = $reports->get("{$p['year']}-{$p['month']}-{$ao->id}");
                                        $base = $reports->get("{$baselinePeriod['year']}-{$baselinePeriod['month']}-{$ao->id}");
                                        $hasBoth = $curr && $base;
                                        $diff = $hasBoth ? ((float) $curr->{$metric['key']} - (float) $base->{$metric['key']}) : null;
                                    @endphp
                                    <td class="text-right">
                                        @if ($hasBoth)
                                            <div>{{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 0, ',', '.') }}</div>
                                            @if ($diff > 0)
                                                <div class="{{ $metric['invertColor'] ? 'badge-red' : 'badge-green' }}">{{ $metric['upLabel'] }}</div>
                                            @elseif ($diff < 0)
                                                <div class="{{ $metric['invertColor'] ? 'badge-green' : 'badge-red' }}">{{ $metric['downLabel'] }}</div>
                                            @else
                                                <div class="badge-blue">Tetap</div>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endif
                            @endforeach
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>
