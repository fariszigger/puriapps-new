@extends('layouts.dashboard')

@section('breadcrumb-items')
    <li class="inline-flex items-center">
        <a href="{{ route('offices.index') }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            Monitoring Kantor
        </a>
    </li>
    <li class="inline-flex items-center">
        <a href="{{ route('offices.show', $office) }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            {{ $office->name }}
        </a>
    </li>
    <li class="inline-flex items-center">
        <div class="flex items-center">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Rincian</span>
        </div>
    </li>
@endsection

@section('content')
    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6 mb-6">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <h1 class="text-xl font-bold text-gray-900 uppercase">LAPORAN KINERJA {{ $office->name }} PER {{ strtoupper($currEndDateTitle) }}</h1>
                <p class="text-sm text-gray-600 uppercase">DENGAN PEMBANDING PER {{ strtoupper($compEndDateTitle) }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('offices.summary', $office) }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-1.5">
                        <label for="curr_month" class="text-xs font-semibold text-gray-700">Periode:</label>
                        <input type="month" id="curr_month" name="curr_month" value="{{ $currMonth }}"
                            class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label for="comp_month" class="text-xs font-semibold text-gray-700">Pembanding:</label>
                        <input type="month" id="comp_month" name="comp_month" value="{{ $compMonth }}"
                            class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg">
                    </div>
                    <button type="submit"
                        class="px-3.5 py-1.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">
                        Terapkan
                    </button>
                </form>
                <div class="relative">
                    <button id="downloadSummaryBtn" data-dropdown-toggle="downloadSummaryMenu" type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-sm font-semibold text-white bg-gray-800 hover:bg-gray-900 rounded-lg shadow-sm transition-colors">
                        Download
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div id="downloadSummaryMenu"
                        class="hidden z-30 w-40 bg-white rounded-lg shadow-lg border border-gray-200 divide-y divide-gray-100">
                        <ul class="py-1 text-sm text-gray-700">
                            <li>
                                <a href="{{ route('offices.summary.pdf', ['office' => $office, 'curr_month' => $currMonth, 'comp_month' => $compMonth]) }}"
                                    class="flex items-center gap-2 px-4 py-2 hover:bg-red-50 hover:text-red-700 font-medium">
                                    <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                    PDF (.pdf)
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('offices.summary.xls', ['office' => $office, 'curr_month' => $currMonth, 'comp_month' => $compMonth]) }}"
                                    class="flex items-center gap-2 px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 font-medium">
                                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                    Excel (.xls)
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
                <a href="{{ route('offices.show', $office) }}"
                    class="px-4 py-1.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 rounded-lg transition-colors">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    @php
        $statusText = function ($diff, $invert = false) {
            if ($diff > 0) return ['label' => 'Meningkat', 'cls' => $invert ? 'text-red-600' : 'text-green-600'];
            if ($diff < 0) return ['label' => 'Menurun', 'cls' => $invert ? 'text-green-600' : 'text-red-600'];
            return ['label' => 'Tetap', 'cls' => 'text-blue-600'];
        };

        $totSavCurrCnt = $savingCurr->sum('account_count');
        $totSavCurrAmt = (float) $savingCurr->sum('amount');
        $totSavCompCnt = $savingComp->sum('account_count');
        $totSavCompAmt = (float) $savingComp->sum('amount');
        $totSavDiffCnt = $totSavCurrCnt - $totSavCompCnt;
        $totSavDiffAmt = $totSavCurrAmt - $totSavCompAmt;
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- LEFT COLUMN: DATA SIMPANAN -->
        <div class="lg:col-span-5 space-y-4">
            <div class="bg-white rounded-xl border border-gray-300 shadow-md overflow-hidden">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-emerald-200 text-gray-900 font-bold">
                            <th class="px-3 py-2 border border-gray-400 text-left">DATA SIMPANAN</th>
                            <th class="px-3 py-2 border border-gray-400 text-center w-24">JML NASABAH</th>
                            <th class="px-3 py-2 border border-gray-400 text-center w-32">NOMINAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- TOTAL SIMPANAN -->
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="3" class="px-3 py-1.5 border border-gray-400">TOTAL SIMPANAN</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1.5 border border-gray-300">{{ $currLabel }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono font-bold">{{ number_format($totSavCurrCnt, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono font-bold">{{ number_format($totSavCurrAmt, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1.5 border border-gray-300">{{ $compLabel }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($totSavCompCnt, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($totSavCompAmt, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="bg-gray-200 font-bold">
                            <td class="px-3 py-1.5 border border-gray-400">Selisih</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totSavDiffCnt, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totSavDiffAmt, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1 border border-gray-300">Jumlah nasabah simpanan</td>
                            <td colspan="2" class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($totSavDiffCnt)['cls'] }}">{{ $statusText($totSavDiffCnt)['label'] }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1 border border-gray-300">Total Simpanan</td>
                            <td colspan="2" class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($totSavDiffAmt)['cls'] }}">{{ $statusText($totSavDiffAmt)['label'] }}</td>
                        </tr>

                        <!-- PER PRODUCT -->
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
                            <tr class="bg-gray-100 font-bold">
                                <td colspan="3" class="px-3 py-1.5 border border-gray-400 uppercase">{{ $prod->name }}</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-1.5 border border-gray-300">{{ $prod->name }} {{ $currLabel }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($cCnt, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($cAmt, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-1.5 border border-gray-300">{{ $prod->name }} {{ $compLabel }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pCnt, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pAmt, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="bg-gray-200 font-bold">
                                <td class="px-3 py-1.5 border border-gray-400">{{ $prod->name }} selisih</td>
                                <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($dCnt, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($dAmt, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-1 border border-gray-300">Jumlah nasabah {{ $prod->name }}</td>
                                <td colspan="2" class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($dCnt)['cls'] }}">{{ $statusText($dCnt)['label'] }}</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-1 border border-gray-300">Total Nominal {{ $prod->name }}</td>
                                <td colspan="2" class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($dAmt)['cls'] }}">{{ $statusText($dAmt)['label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RIGHT COLUMN: DATA KREDIT & LABA RUGI -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white rounded-xl border border-gray-300 shadow-md overflow-hidden">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-orange-200 text-gray-900 font-bold">
                            <th class="px-3 py-2 border border-gray-400 text-left">DATA KREDIT</th>
                            <th class="px-3 py-2 border border-gray-400 text-center w-32">{{ $compShort }}</th>
                            <th class="px-3 py-2 border border-gray-400 text-center w-32">{{ $currShort }}</th>
                            <th class="px-3 py-2 border border-gray-400 text-center w-32">+/-</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totDebComp = $creditComp->sum('customer_count');
                            $totDebCurr = $creditCurr->sum('customer_count');
                            $totBakiComp = (float) $creditComp->sum('bakidebet');
                            $totBakiCurr = (float) $creditCurr->sum('bakidebet');
                            $totNplComp = (float) $creditComp->sum('npl_amount');
                            $totNplCurr = (float) $creditCurr->sum('npl_amount');
                        @endphp

                        <!-- JUMLAH DEBITUR -->
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="4" class="px-3 py-1.5 border border-gray-400">JUMLAH DEBITUR</td>
                        </tr>
                        @foreach ($aos as $ao)
                            @php
                                $vComp = (int) ($creditComp->get($ao->id)->customer_count ?? 0);
                                $vCurr = (int) ($creditCurr->get($ao->id)->customer_count ?? 0);
                            @endphp
                            <tr>
                                <td class="px-3 py-1.5 border border-gray-300">{{ $ao->name }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vComp, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vCurr, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vCurr - $vComp, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-200 font-bold">
                            <td class="px-3 py-1.5 border border-gray-400">Jumlah Debitur</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totDebComp, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totDebCurr, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totDebCurr - $totDebComp, 0, ',', '.') }}</td>
                        </tr>

                        <!-- BAKI DEBET -->
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="4" class="px-3 py-1.5 border border-gray-400">BAKI DEBET</td>
                        </tr>
                        @foreach ($aos as $ao)
                            @php
                                $vComp = (float) ($creditComp->get($ao->id)->bakidebet ?? 0);
                                $vCurr = (float) ($creditCurr->get($ao->id)->bakidebet ?? 0);
                            @endphp
                            <tr>
                                <td class="px-3 py-1.5 border border-gray-300">{{ $ao->name }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vComp, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vCurr, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vCurr - $vComp, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-200 font-bold">
                            <td class="px-3 py-1.5 border border-gray-400">Total Baki Debet</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totBakiComp, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totBakiCurr, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totBakiCurr - $totBakiComp, 0, ',', '.') }}</td>
                        </tr>

                        <!-- NOMINAL NPL -->
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="4" class="px-3 py-1.5 border border-gray-400">NOMINAL NPL</td>
                        </tr>
                        @foreach ($aos as $ao)
                            @php
                                $vComp = (float) ($creditComp->get($ao->id)->npl_amount ?? 0);
                                $vCurr = (float) ($creditCurr->get($ao->id)->npl_amount ?? 0);
                            @endphp
                            <tr>
                                <td class="px-3 py-1.5 border border-gray-300">{{ $ao->name }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vComp, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vCurr, 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($vCurr - $vComp, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-200 font-bold">
                            <td class="px-3 py-1.5 border border-gray-400">Total NPL</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totNplComp, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totNplCurr, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($totNplCurr - $totNplComp, 0, ',', '.') }}</td>
                        </tr>

                        <!-- Credit Status Summary -->
                        <tr>
                            <td class="px-3 py-1 border border-gray-300">Jumlah Debitur Kredit</td>
                            <td colspan="3" class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($totDebCurr - $totDebComp)['cls'] }}">{{ $statusText($totDebCurr - $totDebComp)['label'] }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1 border border-gray-300">Jumlah Baki Debet</td>
                            <td colspan="3" class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($totBakiCurr - $totBakiComp)['cls'] }}">{{ $statusText($totBakiCurr - $totBakiComp)['label'] }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1 border border-gray-300">Nominal NPL</td>
                            <td colspan="3" class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($totNplCurr - $totNplComp, true)['cls'] }}">{{ $statusText($totNplCurr - $totNplComp, true)['label'] }}</td>
                        </tr>

                        <!-- LABA RUGI AKUMULATIF -->
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="4" class="px-3 py-1.5 border border-gray-400">LABA RUGI AKUMULATIF</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1.5 border border-gray-300">Pendapatan Bunga</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlComp['pendapatan_bunga'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['pendapatan_bunga'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['pendapatan_bunga'] - $pnlComp['pendapatan_bunga'], 0, ',', '.') }}</td>
                        </tr>
                        @if (($pnlComp['pendapatan_lainnya'] ?? 0) > 0 || ($pnlCurr['pendapatan_lainnya'] ?? 0) > 0)
                            <tr>
                                <td class="px-3 py-1.5 border border-gray-300">Pendapatan Lainnya</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlComp['pendapatan_lainnya'], 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['pendapatan_lainnya'], 0, ',', '.') }}</td>
                                <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['pendapatan_lainnya'] - $pnlComp['pendapatan_lainnya'], 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="px-3 py-1.5 border border-gray-300">Beban Bunga Tabungan</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlComp['beban_bunga_tabungan'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['beban_bunga_tabungan'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['beban_bunga_tabungan'] - $pnlComp['beban_bunga_tabungan'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1.5 border border-gray-300">Beban Bunga Deposito</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlComp['beban_bunga_deposito'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['beban_bunga_deposito'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['beban_bunga_deposito'] - $pnlComp['beban_bunga_deposito'], 0, ',', '.') }}</td>
                        </tr>
                        <tr class="bg-gray-50 font-semibold">
                            <td class="px-3 py-1.5 border border-gray-300">Pendapatan Bunga Bersih</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlComp['pendapatan_bunga_bersih'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['pendapatan_bunga_bersih'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['pendapatan_bunga_bersih'] - $pnlComp['pendapatan_bunga_bersih'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1.5 border border-gray-300">Beban Non Bunga</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlComp['beban_non_bunga'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['beban_non_bunga'], 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono">{{ number_format($pnlCurr['beban_non_bunga'] - $pnlComp['beban_non_bunga'], 0, ',', '.') }}</td>
                        </tr>
                        <tr class="bg-gray-200 font-bold">
                            <td class="px-3 py-1.5 border border-gray-400">Laba Rugi Komulatif</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($netComp, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($netCurr, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 border border-gray-400 text-right font-mono">{{ number_format($netCurr - $netComp, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1 border border-gray-300">Pendapatan Bunga</td>
                            <td class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($pnlCurr['pendapatan_bunga'] - $pnlComp['pendapatan_bunga'])['cls'] }}">{{ $statusText($pnlCurr['pendapatan_bunga'] - $pnlComp['pendapatan_bunga'])['label'] }}</td>
                            <td class="px-3 py-1 border border-gray-300">Beban lain</td>
                            <td class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($pnlCurr['beban_non_bunga'] - $pnlComp['beban_non_bunga'], true)['cls'] }}">{{ $statusText($pnlCurr['beban_non_bunga'] - $pnlComp['beban_non_bunga'], true)['label'] }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-1 border border-gray-300">Beban bunga</td>
                            <td class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($pnlCurr['total_beban_bunga'] - $pnlComp['total_beban_bunga'], true)['cls'] }}">{{ $statusText($pnlCurr['total_beban_bunga'] - $pnlComp['total_beban_bunga'], true)['label'] }}</td>
                            <td class="px-3 py-1 border border-gray-300">Laba Rugi</td>
                            <td class="px-3 py-1 border border-gray-300 font-semibold {{ $statusText($netCurr - $netComp)['cls'] }}">{{ $statusText($netCurr - $netComp)['label'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="text-xs italic text-gray-600">* Beban adalah beban murni {{ strtolower($office->type) }} belum termasuk beban yang ditanggung Pusat.</p>

            <div class="mt-6 flex justify-end">
                <div class="text-sm text-gray-800 pr-12">
                    <div>{{ $signCity }}, {{ $currEndDateTitle }}</div>
                    <div class="h-14"></div>
                    <div class="font-bold uppercase">{{ $headUser->name ?? '........................' }}</div>
                    <div class="text-xs text-gray-600">Kepala {{ $office->name }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
