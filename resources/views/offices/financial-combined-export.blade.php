<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pendapatan dan Pengeluaran - {{ $office->name }}</title>
    <style>
        @page { margin: 8mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8px; color: #111827; }
        h2 { margin: 0 0 2px 0; font-size: 12px; text-transform: uppercase; }
        p.sub { margin: 0 0 8px 0; font-size: 8.5px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; table-layout: fixed; }
        th, td { border: 1px solid #374151; padding: 2.5px 3.5px; word-wrap: break-word; }
        th { background-color: #374151; color: #ffffff; text-align: center; font-weight: bold; }
        .sec { background-color: #e5e7eb; font-weight: bold; }
        .subrow { background-color: #f3f4f6; }
        .netrow { background-color: #dbeafe; font-weight: bold; }
        .orange { background-color: #fed7aa; font-weight: bold; }
        .green-tot { background-color: #059669; color: #ffffff; font-weight: bold; }
        .yellow-hdr { background-color: #fde047; font-weight: bold; }
        .up { background-color: #16a34a; color: #ffffff; font-weight: bold; text-align: center; }
        .down { background-color: #dc2626; color: #ffffff; font-weight: bold; text-align: center; }
        .flat { background-color: #2563eb; color: #ffffff; font-weight: bold; text-align: center; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @php
        $periodChunks = !empty($isPdf) ? array_chunk($periods, 6) : [$periods];
    @endphp

    @foreach ($periodChunks as $chunkIdx => $chunkPeriods)
        <h2>PENDAPATAN DAN PENGELUARAN — {{ $office->name }}</h2>
        <p class="sub">{{ $office->type }} | {{ $office->address }} | Periode: {{ $fromMonth }} s/d {{ $toMonth }}@if(count($periodChunks) > 1) (Bagian {{ $chunkIdx + 1 }}/{{ count($periodChunks) }})@endif</p>

        <table>
            <thead>
                <tr>
                    <th style="width: 190px; text-align: left;">BULAN</th>
                    @foreach ($chunkPeriods as $p)
                        <th>{{ $p['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr class="sec"><td colspan="{{ 1 + count($chunkPeriods) }}">PENDAPATAN DAN BEBAN AKUMULATIF</td></tr>
                @foreach ([
                    ['key' => 'pendapatan_bunga', 'label' => 'PENDAPATAN BUNGA', 'cls' => 'subrow'],
                    ['key' => 'beban_bunga_tabungan', 'label' => 'BEBAN BUNGA TABUNGAN', 'cls' => ''],
                    ['key' => 'beban_bunga_deposito', 'label' => 'BEBAN BUNGA DEPOSITO', 'cls' => ''],
                    ['key' => 'pendapatan_bunga_bersih', 'label' => 'PENDAPATAN BUNGA BERSIH', 'cls' => 'netrow'],
                ] as $rDef)
                    <tr class="{{ $rDef['cls'] }}">
                        <td><strong>{{ $rDef['label'] }}</strong></td>
                        @foreach ($chunkPeriods as $p)
                            <td class="text-right">{{ number_format((float) ($accumByYm["{$p['year']}-{$p['month']}"][$rDef['key']] ?? 0), 0, ',', '.') }}</td>
                        @endforeach
                    </tr>
                @endforeach

                <tr class="sec"><td colspan="{{ 1 + count($chunkPeriods) }}">PENDAPATAN BUNGA DAN BEBAN RIIL PER BULAN</td></tr>
                @foreach ([
                    ['key' => 'pendapatan_bunga', 'label' => 'PENDAPATAN BUNGA', 'cls' => 'subrow'],
                    ['key' => 'beban_bunga_tabungan', 'label' => 'BEBAN BUNGA TABUNGAN', 'cls' => ''],
                    ['key' => 'beban_bunga_deposito', 'label' => 'BEBAN BUNGA DEPOSITO', 'cls' => ''],
                    ['key' => 'pendapatan_bunga_bersih', 'label' => 'PENDAPATAN BUNGA BERSIH', 'cls' => 'netrow'],
                ] as $rDef)
                    <tr class="{{ $rDef['cls'] }}">
                        <td><strong>{{ $rDef['label'] }}</strong></td>
                        @foreach ($chunkPeriods as $p)
                            <td class="text-right">{{ number_format((float) ($monthlyByYm["{$p['year']}-{$p['month']}"][$rDef['key']] ?? 0), 0, ',', '.') }}</td>
                        @endforeach
                    </tr>
                @endforeach

                <tr class="sec"><td colspan="{{ 1 + count($chunkPeriods) }}">BEBAN DILUAR BEBAN DANA PIHAK KETIGA (DPK)</td></tr>
                <tr>
                    <td><strong>GAJI KARYAWAN</strong></td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['gaji_karyawan'] ?? 0), 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="orange">
                    <td>BIAYA LAIN LAIN</td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['biaya_lain_lain'] ?? 0), 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="subrow">
                    <td><strong>TOTAL BEBAN BULANAN</strong></td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right"><strong>{{ number_format((float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['total_beban_bulanan'] ?? 0), 0, ',', '.') }}</strong></td>
                    @endforeach
                </tr>
                <tr class="sec">
                    <td>TOTAL BEBAN AKUMULATIF</td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($accumByYm["{$p['year']}-{$p['month']}"]['total_beban_akumulatif'] ?? 0), 0, ',', '.') }}</td>
                    @endforeach
                </tr>

                <tr class="sec"><td colspan="{{ 1 + count($chunkPeriods) }}">LABA / RUGI BULANAN</td></tr>
                <tr>
                    <td><strong>PENDAPATAN BUNGA BERSIH PER BULAN</strong></td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['pendapatan_bunga_bersih'] ?? 0), 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td><strong>BEBAN PER BULAN</strong></td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['total_beban_bulanan'] ?? 0), 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="subrow">
                    <td><strong>LABA / RUGI</strong></td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right"><strong>{{ number_format((float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['laba_rugi_bulanan'] ?? 0), 0, ',', '.') }}</strong></td>
                    @endforeach
                </tr>
                <tr>
                    <td class="yellow-hdr">PERKEMBANGAN LABA DIBANDING BULAN SEBELUMNYA</td>
                    @foreach ($chunkPeriods as $p)
                        @php $gIdx = ($chunkIdx * 6) + $loop->index; @endphp
                        @if ($gIdx === 0)
                            <td class="text-center">-</td>
                        @else
                            @php
                                $prevP = $periods[$gIdx - 1];
                                $diff = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['laba_rugi_bulanan'] ?? 0)
                                      - (float) ($monthlyByYm["{$prevP['year']}-{$prevP['month']}"]['laba_rugi_bulanan'] ?? 0);
                            @endphp
                            @if ($diff > 0)
                                <td class="up">NAIK</td>
                            @elseif ($diff < 0)
                                <td class="down">TURUN</td>
                            @else
                                <td class="flat">TETAP</td>
                            @endif
                        @endif
                    @endforeach
                </tr>

                <tr class="sec"><td colspan="{{ 1 + count($chunkPeriods) }}">LABA / RUGI AKUMULATIF</td></tr>
                <tr>
                    <td><strong>PENDAPATAN BUNGA BERSIH</strong></td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($accumByYm["{$p['year']}-{$p['month']}"]['pendapatan_bunga_bersih'] ?? 0), 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td><strong>BEBAN</strong></td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($accumByYm["{$p['year']}-{$p['month']}"]['total_beban_akumulatif'] ?? 0), 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="green-tot">
                    <td>LABA / RUGI</td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($accumByYm["{$p['year']}-{$p['month']}"]['laba_rugi_akumulatif'] ?? 0), 0, ',', '.') }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th style="width: 190px; text-align: left;">JENIS BEBAN (BIAYA LAIN-LAIN)</th>
                    @foreach ($chunkPeriods as $p)
                        <th>{{ $p['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($expenseNames as $eName)
                    <tr>
                        <td>{{ $eName }}</td>
                        @foreach ($chunkPeriods as $p)
                            @php $val = (float) ($expenseMatrix[$eName]["{$p['year']}-{$p['month']}"] ?? 0); @endphp
                            <td class="text-right">{{ $val > 0 ? number_format($val, 0, ',', '.') : '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="orange">
                    <td>TOTAL BIAYA LAIN-LAIN</td>
                    @foreach ($chunkPeriods as $p)
                        <td class="text-right">{{ number_format((float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['biaya_lain_lain'] ?? 0), 0, ',', '.') }}</td>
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
