<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kinerja - {{ $office->name }}</title>
    <style>
        @page { margin: 8mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5px; color: #000000; }
        h2 { margin: 0 0 2px 0; font-size: 13px; text-transform: uppercase; font-weight: bold; }
        p.sub { margin: 0 0 8px 0; font-size: 9px; color: #111827; text-transform: uppercase; }
        .layout-table { width: 100%; border-collapse: collapse; border: none; }
        .layout-td { vertical-align: top; border: none; padding: 0; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { border: 1px solid #000000; padding: 2.5px 5px; }
        .head-simpanan { background-color: #a9d08e; font-weight: bold; text-align: center; color: #000000; }
        .head-kredit { background-color: #f8cbad; font-weight: bold; text-align: center; color: #000000; }
        .sec-title { background-color: #ffffff; font-weight: bold; border-left: none !important; border-right: none !important; padding-top: 5px !important; }
        .tot { background-color: #d9d9d9; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-green { color: #008000; font-weight: bold; }
        .text-red { color: #ff0000; font-weight: bold; }
        .text-blue { color: #0000ff; font-weight: bold; }
    </style>
</head>
<body>
    @php
        $statusText = function ($diff, $invert = false) {
            if ($diff > 0) return ['label' => 'Meningkat', 'cls' => $invert ? 'text-red' : 'text-green'];
            if ($diff < 0) return ['label' => 'Menurun', 'cls' => $invert ? 'text-green' : 'text-red'];
            return ['label' => 'Tetap', 'cls' => 'text-blue'];
        };
        $totSavCurrCnt = $savingCurr->sum('account_count');
        $totSavCurrAmt = (float) $savingCurr->sum('amount');
        $totSavCompCnt = $savingComp->sum('account_count');
        $totSavCompAmt = (float) $savingComp->sum('amount');
        $totSavDiffCnt = $totSavCurrCnt - $totSavCompCnt;
        $totSavDiffAmt = $totSavCurrAmt - $totSavCompAmt;

        $totDebComp = $creditComp->sum('customer_count');
        $totDebCurr = $creditCurr->sum('customer_count');
        $totBakiComp = (float) $creditComp->sum('bakidebet');
        $totBakiCurr = (float) $creditCurr->sum('bakidebet');
        $totNplComp = (float) $creditComp->sum('npl_amount');
        $totNplCurr = (float) $creditCurr->sum('npl_amount');
    @endphp

    <h2>LAPORAN KINERJA {{ strtoupper($office->name) }} PER {{ strtoupper($currEndDateTitle) }}</h2>
    <p class="sub">DENGAN PEMBANDING PER {{ strtoupper($compEndDateTitle) }}</p>

    <table class="layout-table">
        <tr>
            <!-- LEFT COLUMN: DATA SIMPANAN -->
            <td class="layout-td" style="width: 42%; padding-right: 12px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="head-simpanan" style="text-align: left;">DATA SIMPANAN</th>
                            <th class="head-simpanan" style="width: 65px;">JML NASABAH</th>
                            <th class="head-simpanan" style="width: 95px;">NOMINAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="3" class="sec-title">TOTAL SIMPANAN</td></tr>
                        <tr>
                            <td>{{ $currLabel }}</td>
                            <td class="text-right"><strong>{{ number_format($totSavCurrCnt, 0, ',', '.') }}</strong></td>
                            <td class="text-right"><strong>{{ $totSavCurrAmt > 0 ? number_format($totSavCurrAmt, 0, ',', '.') : '-' }}</strong></td>
                        </tr>
                        <tr>
                            <td>{{ $compLabel }}</td>
                            <td class="text-right">{{ number_format($totSavCompCnt, 0, ',', '.') }}</td>
                            <td class="text-right">{{ $totSavCompAmt > 0 ? number_format($totSavCompAmt, 0, ',', '.') : '-' }}</td>
                        </tr>
                        <tr class="tot">
                            <td>Meningkat</td>
                            <td class="text-right">{{ number_format($totSavDiffCnt, 0, ',', '.') }}</td>
                            <td class="text-right {{ $totSavDiffAmt < 0 ? 'text-red' : '' }}">{{ number_format($totSavDiffAmt, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Jumlah nasabah simpanan</td>
                            <td colspan="2" class="text-center {{ $statusText($totSavDiffCnt)['cls'] }}">{{ $statusText($totSavDiffCnt)['label'] }}</td>
                        </tr>
                        <tr>
                            <td>Total Simpanan</td>
                            <td colspan="2" class="text-center {{ $statusText($totSavDiffAmt)['cls'] }}">{{ $statusText($totSavDiffAmt)['label'] }}</td>
                        </tr>

                        @foreach ($products as $prod)
                            @php
                                $pCurr = $savingCurr->get($prod->name);
                                $pComp = $savingComp->get($prod->name);
                                $cCnt = $pCurr ? (int) $pCurr->account_count : 0;
                                $cAmt = $pCurr ? (float) $pCurr->amount : 0;
                                $pCnt = $pComp ? (int) $pComp->account_count : 0;
                                $pAmt = $pComp ? (float) $pComp->amount : 0;
                                $dCnt = $cCnt - $pCnt;
                                $dAmt = $cAmt - $pAmt;
                            @endphp
                            <tr><td colspan="3" class="sec-title">{{ strtoupper($prod->name) }}</td></tr>
                            <tr>
                                <td>{{ $prod->name }} {{ $currLabel }}</td>
                                <td class="text-right">{{ number_format($cCnt, 0, ',', '.') }}</td>
                                <td class="text-right">{{ $cAmt > 0 ? number_format($cAmt, 0, ',', '.') : '-' }}</td>
                            </tr>
                            <tr>
                                <td>{{ $prod->name }} {{ $compLabel }}</td>
                                <td class="text-right">{{ number_format($pCnt, 0, ',', '.') }}</td>
                                <td class="text-right">{{ $pAmt > 0 ? number_format($pAmt, 0, ',', '.') : '-' }}</td>
                            </tr>
                            <tr class="tot">
                                <td>{{ $prod->name }} meningkat</td>
                                <td class="text-right">{{ number_format($dCnt, 0, ',', '.') }}</td>
                                <td class="text-right {{ $dAmt < 0 ? 'text-red' : '' }}">{{ number_format($dAmt, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td>Jumlah nasabah {{ $prod->name }}</td>
                                <td colspan="2" class="text-center {{ $statusText($dCnt)['cls'] }}">{{ $statusText($dCnt)['label'] }}</td>
                            </tr>
                            <tr>
                                <td>Total Nominal {{ $prod->name }}</td>
                                <td colspan="2" class="text-center {{ $statusText($dAmt)['cls'] }}">{{ $statusText($dAmt)['label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p style="font-style: italic; font-size: 8px; margin-top: 6px;">
                    Beban adalah beban murni {{ strtolower($office->type) }} belum termasuk beban yang ditanggung Pusat
                </p>
            </td>

            <!-- RIGHT COLUMN: DATA KREDIT & LABA RUGI -->
            <td class="layout-td" style="width: 58%;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="head-kredit" style="text-align: left;">DATA KREDIT</th>
                            <th class="head-kredit" style="width: 90px;">{{ $compShort }}</th>
                            <th class="head-kredit" style="width: 90px;">{{ $currShort }}</th>
                            <th class="head-kredit" style="width: 90px;">+/-</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="4" class="sec-title">JUMLAH DEBITUR</td></tr>
                        @foreach ($aos as $ao)
                            @php
                                $vComp = (int) ($creditComp->get($ao->id)->customer_count ?? 0);
                                $vCurr = (int) ($creditCurr->get($ao->id)->customer_count ?? 0);
                            @endphp
                            <tr>
                                <td>{{ $ao->name }}</td>
                                <td class="text-right">{{ number_format($vComp, 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($vCurr, 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($vCurr - $vComp, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="tot">
                            <td>Jumlah Debitur</td>
                            <td class="text-right">{{ number_format($totDebComp, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($totDebCurr, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($totDebCurr - $totDebComp, 0, ',', '.') }}</td>
                        </tr>

                        <tr><td colspan="4" class="sec-title">BAKI DEBET</td></tr>
                        @foreach ($aos as $ao)
                            @php
                                $vComp = (float) ($creditComp->get($ao->id)->bakidebet ?? 0);
                                $vCurr = (float) ($creditCurr->get($ao->id)->bakidebet ?? 0);
                            @endphp
                            <tr>
                                <td>{{ $ao->name }}</td>
                                <td class="text-right">{{ $vComp > 0 ? number_format($vComp, 0, ',', '.') : '-' }}</td>
                                <td class="text-right">{{ $vCurr > 0 ? number_format($vCurr, 0, ',', '.') : '-' }}</td>
                                <td class="text-right">{{ number_format($vCurr - $vComp, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="tot">
                            <td>Total Baki Debet</td>
                            <td class="text-right">{{ $totBakiComp > 0 ? number_format($totBakiComp, 0, ',', '.') : '-' }}</td>
                            <td class="text-right">{{ $totBakiCurr > 0 ? number_format($totBakiCurr, 0, ',', '.') : '-' }}</td>
                            <td class="text-right">{{ number_format($totBakiCurr - $totBakiComp, 0, ',', '.') }}</td>
                        </tr>

                        <tr><td colspan="4" class="sec-title">NOMINAL NPL</td></tr>
                        @foreach ($aos as $ao)
                            @php
                                $vComp = (float) ($creditComp->get($ao->id)->npl_amount ?? 0);
                                $vCurr = (float) ($creditCurr->get($ao->id)->npl_amount ?? 0);
                                $dNpl = $vCurr - $vComp;
                            @endphp
                            <tr>
                                <td>{{ $ao->name }}</td>
                                <td class="text-right">{{ $vComp > 0 ? number_format($vComp, 0, ',', '.') : '-' }}</td>
                                <td class="text-right">{{ $vCurr > 0 ? number_format($vCurr, 0, ',', '.') : '-' }}</td>
                                <td class="text-right {{ $dNpl > 0 ? 'text-red' : ($dNpl < 0 ? 'text-green' : '') }}">{{ number_format($dNpl, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="tot">
                            <td>Total NPL</td>
                            <td class="text-right">{{ $totNplComp > 0 ? number_format($totNplComp, 0, ',', '.') : '-' }}</td>
                            <td class="text-right">{{ $totNplCurr > 0 ? number_format($totNplCurr, 0, ',', '.') : '-' }}</td>
                            <td class="text-right {{ ($totNplCurr - $totNplComp) > 0 ? 'text-red' : (($totNplCurr - $totNplComp) < 0 ? 'text-green' : '') }}">{{ number_format($totNplCurr - $totNplComp, 0, ',', '.') }}</td>
                        </tr>

                        <tr>
                            <td>Jumlah Debitur Kredit</td>
                            <td colspan="3" class="text-center {{ $statusText($totDebCurr - $totDebComp)['cls'] }}">{{ $statusText($totDebCurr - $totDebComp)['label'] }}</td>
                        </tr>
                        <tr>
                            <td>Jumlah Baki Debet</td>
                            <td colspan="3" class="text-center {{ $statusText($totBakiCurr - $totBakiComp)['cls'] }}">{{ $statusText($totBakiCurr - $totBakiComp)['label'] }}</td>
                        </tr>
                        <tr>
                            <td>Nominal NPL</td>
                            <td colspan="3" class="text-center {{ $statusText($totNplCurr - $totNplComp, true)['cls'] }}">{{ $statusText($totNplCurr - $totNplComp, true)['label'] }}</td>
                        </tr>

                        <tr><td colspan="4" class="sec-title">LABA RUGI AKUMULATIF</td></tr>
                        <tr>
                            <td>Pendapatan Bunga</td>
                            <td class="text-right">{{ number_format($pnlComp['pendapatan_bunga'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['pendapatan_bunga'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['pendapatan_bunga'] - $pnlComp['pendapatan_bunga'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Beban bunga tabungan</td>
                            <td class="text-right">{{ number_format($pnlComp['beban_bunga_tabungan'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['beban_bunga_tabungan'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['beban_bunga_tabungan'] - $pnlComp['beban_bunga_tabungan'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Beban bunga Deposito</td>
                            <td class="text-right">{{ number_format($pnlComp['beban_bunga_deposito'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['beban_bunga_deposito'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['beban_bunga_deposito'] - $pnlComp['beban_bunga_deposito'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Pendapatan bunga bersih</td>
                            <td class="text-right">{{ number_format($pnlComp['pendapatan_bunga_bersih'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['pendapatan_bunga_bersih'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['pendapatan_bunga_bersih'] - $pnlComp['pendapatan_bunga_bersih'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Beban Non bunga</td>
                            <td class="text-right">{{ number_format($pnlComp['beban_non_bunga'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['beban_non_bunga'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($pnlCurr['beban_non_bunga'] - $pnlComp['beban_non_bunga'], 0, ',', '.') }}</td>
                        </tr>
                        <tr class="tot">
                            <td>Laba Rugi Komulatif</td>
                            <td class="text-right">{{ number_format($netComp, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($netCurr, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($netCurr - $netComp, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Pendapatan Bunga</td>
                            <td class="{{ $statusText($pnlCurr['pendapatan_bunga'] - $pnlComp['pendapatan_bunga'])['cls'] }}">{{ $statusText($pnlCurr['pendapatan_bunga'] - $pnlComp['pendapatan_bunga'])['label'] }}</td>
                            <td>Beban lain</td>
                            <td class="{{ $statusText($pnlCurr['beban_non_bunga'] - $pnlComp['beban_non_bunga'], true)['cls'] }}">{{ $statusText($pnlCurr['beban_non_bunga'] - $pnlComp['beban_non_bunga'], true)['label'] }}</td>
                        </tr>
                        <tr>
                            <td>Beban bunga</td>
                            <td class="{{ $statusText($pnlCurr['total_beban_bunga'] - $pnlComp['total_beban_bunga'], true)['cls'] }}">{{ $statusText($pnlCurr['total_beban_bunga'] - $pnlComp['total_beban_bunga'], true)['label'] }}</td>
                            <td>Laba Rugi</td>
                            <td class="{{ $statusText($netCurr - $netComp)['cls'] }}">{{ $statusText($netCurr - $netComp)['label'] }}</td>
                        </tr>
                    </tbody>
                </table>

                <div style="margin-top: 18px; padding-left: 110px; font-size: 9px;">
                    <div>{{ $signCity }}, {{ $currEndDateTitle }}</div>
                    <div style="height: 45px;"></div>
                    <div style="font-weight: bold;">{{ strtoupper($headUser->name ?? '........................') }}</div>
                    <div>Kepala {{ $office->name }}</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
