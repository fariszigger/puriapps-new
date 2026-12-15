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
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Pendapatan dan Pengeluaran</span>
        </div>
    </li>
@endsection

@section('content')
    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 uppercase">PENDAPATAN DAN PENGELUARAN — {{ $office->name }}</h1>
                <p class="text-sm text-gray-600">{{ $office->address }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('offices.show', $office) }}"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 rounded-lg transition-colors">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Rentang Bulan & Download -->
    <div class="bg-white/70 backdrop-blur-md rounded-xl border border-white/60 shadow-md p-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h2 class="text-sm font-bold text-gray-800 uppercase">Laporan Pendapatan dan Pengeluaran</h2>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('offices.financial', $office) }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-1.5">
                    <label for="from_month" class="text-xs font-semibold text-gray-700">Dari:</label>
                    <input type="month" id="from_month" name="from_month" value="{{ $fromMonth }}"
                        class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg">
                </div>
                <div class="flex items-center gap-1.5">
                    <label for="to_month" class="text-xs font-semibold text-gray-700">Sampai:</label>
                    <input type="month" id="to_month" name="to_month" value="{{ $toMonth }}"
                        class="px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-lg">
                </div>
                <button type="submit"
                    class="px-3.5 py-1.5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors">
                    Terapkan
                </button>
            </form>
            <div class="relative">
                <button id="downloadFinCombBtn" data-dropdown-toggle="downloadFinCombMenu" type="button"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-sm font-semibold text-white bg-gray-800 hover:bg-gray-900 rounded-lg shadow-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Download
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div id="downloadFinCombMenu"
                    class="hidden z-30 w-40 bg-white rounded-lg shadow-lg border border-gray-200 divide-y divide-gray-100">
                    <ul class="py-1 text-sm text-gray-700">
                        <li>
                            <a href="{{ route('offices.financial.pdf', ['office' => $office, 'from_month' => $fromMonth, 'to_month' => $toMonth]) }}"
                                class="flex items-center gap-2 px-4 py-2 hover:bg-red-50 hover:text-red-700 font-medium">
                                <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                PDF (.pdf)
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('offices.financial.xls', ['office' => $office, 'from_month' => $fromMonth, 'to_month' => $toMonth]) }}"
                                class="flex items-center gap-2 px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 font-medium">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Excel (.xls)
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL 1: PENDAPATAN, BEBAN & LABA/RUGI (IMAGE 1) -->
    <div class="bg-white rounded-xl border border-gray-300 shadow-xl overflow-x-auto mb-8">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="bg-gray-200 font-bold text-gray-900">
                    <th colspan="{{ 1 + count($periods) }}" class="px-3 py-2 border border-gray-400 uppercase">
                        PENDAPATAN DAN BEBAN AKUMULATIF
                    </th>
                </tr>
                <tr class="bg-gray-600 text-white font-bold">
                    <th class="px-3 py-2 border border-gray-500 sticky left-0 bg-gray-600 z-10 min-w-[270px]">BULAN</th>
                    @foreach ($periods as $p)
                        <th class="px-3 py-2 border border-gray-500 text-right whitespace-nowrap">{{ $p['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <!-- 1. PENDAPATAN DAN BEBAN AKUMULATIF -->
                @foreach ([
                    ['key' => 'pendapatan_bunga', 'label' => 'PENDAPATAN BUNGA', 'rowCls' => 'bg-gray-100'],
                    ['key' => 'beban_bunga_tabungan', 'label' => 'BEBAN BUNGA TABUNGAN', 'rowCls' => 'bg-white'],
                    ['key' => 'beban_bunga_deposito', 'label' => 'BEBAN BUNGA DEPOSITO', 'rowCls' => 'bg-white'],
                    ['key' => 'pendapatan_bunga_bersih', 'label' => 'PENDAPATAN BUNGA BERSIH', 'rowCls' => 'bg-blue-100 font-bold'],
                ] as $rDef)
                    <tr class="{{ $rDef['rowCls'] }}">
                        <td class="px-3 py-1.5 border border-gray-300 font-semibold sticky left-0 {{ $rDef['rowCls'] }} z-10">{{ $rDef['label'] }}</td>
                        @foreach ($periods as $p)
                            @php $val = (float) ($accumByYm["{$p['year']}-{$p['month']}"][$rDef['key']] ?? 0); @endphp
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                        @endforeach
                    </tr>
                @endforeach

                <!-- 2. PENDAPATAN BUNGA DAN BEBAN RIIL PER BULAN -->
                <tr class="bg-gray-200 font-bold text-gray-900">
                    <td colspan="{{ 1 + count($periods) }}" class="px-3 py-2 border border-gray-400 uppercase">
                        PENDAPATAN BUNGA DAN BEBAN RIIL PER BULAN
                    </td>
                </tr>
                @foreach ([
                    ['key' => 'pendapatan_bunga', 'label' => 'PENDAPATAN BUNGA', 'rowCls' => 'bg-gray-100'],
                    ['key' => 'beban_bunga_tabungan', 'label' => 'BEBAN BUNGA TABUNGAN', 'rowCls' => 'bg-white'],
                    ['key' => 'beban_bunga_deposito', 'label' => 'BEBAN BUNGA DEPOSITO', 'rowCls' => 'bg-white'],
                    ['key' => 'pendapatan_bunga_bersih', 'label' => 'PENDAPATAN BUNGA BERSIH', 'rowCls' => 'bg-blue-100 font-bold'],
                ] as $rDef)
                    <tr class="{{ $rDef['rowCls'] }}">
                        <td class="px-3 py-1.5 border border-gray-300 font-semibold sticky left-0 {{ $rDef['rowCls'] }} z-10">{{ $rDef['label'] }}</td>
                        @foreach ($periods as $p)
                            @php $val = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"][$rDef['key']] ?? 0); @endphp
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                        @endforeach
                    </tr>
                @endforeach

                <!-- 3. BEBAN DILUAR BEBAN DANA PIHAK KETIGA (DPK) -->
                <tr class="bg-gray-200 font-bold text-gray-900">
                    <td colspan="{{ 1 + count($periods) }}" class="px-3 py-2 border border-gray-400 uppercase">
                        BEBAN DILUAR BEBAN DANA PIHAK KETIGA (DPK)
                    </td>
                </tr>
                <tr class="bg-white">
                    <td class="px-3 py-1.5 border border-gray-300 font-semibold sticky left-0 bg-white z-10">GAJI KARYAWAN</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['gaji_karyawan'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="bg-orange-200/80">
                    <td class="px-3 py-1.5 border border-gray-300 font-semibold sticky left-0 bg-orange-200/80 z-10">BIAYA LAIN LAIN</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['biaya_lain_lain'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="bg-gray-100 font-bold">
                    <td class="px-3 py-1.5 border border-gray-300 sticky left-0 bg-gray-100 z-10">TOTAL BEBAN BULANAN</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['total_beban_bulanan'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="bg-gray-200 font-bold">
                    <td class="px-3 py-1.5 border border-gray-300 sticky left-0 bg-gray-200 z-10">TOTAL BEBAN AKUMULATIF</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($accumByYm["{$p['year']}-{$p['month']}"]['total_beban_akumulatif'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>

                <!-- 4. LABA / RUGI BULANAN -->
                <tr class="bg-gray-200 font-bold text-gray-900">
                    <td colspan="{{ 1 + count($periods) }}" class="px-3 py-2 border border-gray-400 uppercase">
                        LABA / RUGI BULANAN
                    </td>
                </tr>
                <tr class="bg-white">
                    <td class="px-3 py-1.5 border border-gray-300 font-semibold sticky left-0 bg-white z-10">PENDAPATAN BUNGA BERSIH PER BULAN</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['pendapatan_bunga_bersih'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="bg-white">
                    <td class="px-3 py-1.5 border border-gray-300 font-semibold sticky left-0 bg-white z-10">BEBAN PER BULAN</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['total_beban_bulanan'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="bg-gray-100 font-bold">
                    <td class="px-3 py-1.5 border border-gray-300 sticky left-0 bg-gray-100 z-10">LABA / RUGI</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['laba_rugi_bulanan'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td class="px-3 py-1.5 border border-gray-300 font-bold bg-yellow-300 sticky left-0 z-10">PERKEMBANGAN LABA DIBANDING BULAN SEBELUMNYA</td>
                    @foreach ($periods as $pIdx => $p)
                        @if ($pIdx === 0)
                            <td class="px-3 py-1.5 border border-gray-300 text-center bg-gray-100 text-gray-500 font-semibold">-</td>
                        @else
                            @php
                                $prevP = $periods[$pIdx - 1];
                                $currLaba = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['laba_rugi_bulanan'] ?? 0);
                                $prevLaba = (float) ($monthlyByYm["{$prevP['year']}-{$prevP['month']}"]['laba_rugi_bulanan'] ?? 0);
                                $diff = $currLaba - $prevLaba;
                            @endphp
                            @if ($diff > 0)
                                <td class="px-3 py-1.5 border border-gray-300 text-center font-bold text-white bg-green-600">NAIK</td>
                            @elseif ($diff < 0)
                                <td class="px-3 py-1.5 border border-gray-300 text-center font-bold text-white bg-red-600">TURUN</td>
                            @else
                                <td class="px-3 py-1.5 border border-gray-300 text-center font-bold text-white bg-blue-600">TETAP</td>
                            @endif
                        @endif
                    @endforeach
                </tr>

                <!-- 5. LABA / RUGI AKUMULATIF -->
                <tr class="bg-gray-200 font-bold text-gray-900">
                    <td colspan="{{ 1 + count($periods) }}" class="px-3 py-2 border border-gray-400 uppercase">
                        LABA / RUGI AKUMULATIF
                    </td>
                </tr>
                <tr class="bg-white">
                    <td class="px-3 py-1.5 border border-gray-300 font-semibold sticky left-0 bg-white z-10">PENDAPATAN BUNGA BERSIH</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($accumByYm["{$p['year']}-{$p['month']}"]['pendapatan_bunga_bersih'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="bg-white">
                    <td class="px-3 py-1.5 border border-gray-300 font-semibold sticky left-0 bg-white z-10">BEBAN</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($accumByYm["{$p['year']}-{$p['month']}"]['total_beban_akumulatif'] ?? 0); @endphp
                        <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
                <tr class="bg-emerald-600 text-white font-bold">
                    <td class="px-3 py-2 border border-gray-400 sticky left-0 bg-emerald-600 z-10">LABA / RUGI</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($accumByYm["{$p['year']}-{$p['month']}"]['laba_rugi_akumulatif'] ?? 0); @endphp
                        <td class="px-3 py-2 border border-gray-400 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>

    <!-- TABEL 2: RINCIAN JENIS BEBAN (IMAGE 2) -->
    <div class="bg-white rounded-xl border border-gray-300 shadow-xl overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="bg-gray-600 text-white font-bold">
                    <th class="px-3 py-2 border border-gray-500 sticky left-0 bg-gray-600 z-10 min-w-[270px]">JENIS BEBAN (BIAYA LAIN-LAIN)</th>
                    @foreach ($periods as $p)
                        <th class="px-3 py-2 border border-gray-500 text-right whitespace-nowrap">{{ $p['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($expenseNames as $eName)
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-1.5 border border-gray-300 font-semibold text-gray-900 sticky left-0 bg-white z-10">{{ $eName }}</td>
                        @foreach ($periods as $p)
                            @php $val = (float) ($expenseMatrix[$eName]["{$p['year']}-{$p['month']}"] ?? 0); @endphp
                            <td class="px-3 py-1.5 border border-gray-300 text-right font-mono whitespace-nowrap">
                                {{ $val > 0 ? number_format($val, 0, ',', '.') : '-' }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-orange-200/80 font-bold text-gray-900">
                    <td class="px-3 py-2 border border-gray-400 sticky left-0 bg-orange-200/80 z-10">TOTAL BIAYA LAIN-LAIN</td>
                    @foreach ($periods as $p)
                        @php $val = (float) ($monthlyByYm["{$p['year']}-{$p['month']}"]['biaya_lain_lain'] ?? 0); @endphp
                        <td class="px-3 py-2 border border-gray-400 text-right font-mono whitespace-nowrap">{{ number_format($val, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
@endsection
