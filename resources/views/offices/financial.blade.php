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
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">{{ $title }}</span>
        </div>
    </li>
@endsection

@section('content')
    @php
        $viewRoute = $category === 'revenue' ? 'offices.revenue' : 'offices.cost';
        $pdfRoute = $category === 'revenue' ? 'offices.revenue.pdf' : 'offices.cost.pdf';
        $xlsRoute = $category === 'revenue' ? 'offices.revenue.xls' : 'offices.cost.xls';
        $accentBtn = $category === 'revenue' ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-rose-600 hover:bg-rose-700';
        $accentHead = $category === 'revenue' ? 'bg-indigo-50 text-indigo-900' : 'bg-rose-50 text-rose-900';
    @endphp

    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 uppercase">MONITORING {{ $title }} — {{ $office->name }}</h1>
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
    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-md p-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h2 class="text-sm font-bold text-gray-800 uppercase">Laporan {{ $title }} Bulanan</h2>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route($viewRoute, $office) }}" method="GET" class="flex flex-wrap items-center gap-2">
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
                    class="px-3.5 py-1.5 text-sm font-semibold text-white {{ $accentBtn }} rounded-lg transition-colors">
                    Terapkan
                </button>
            </form>
            <div class="relative">
                <button id="downloadFinBtn" data-dropdown-toggle="downloadFinMenu" type="button"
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
                <div id="downloadFinMenu"
                    class="hidden z-30 w-40 bg-white rounded-lg shadow-lg border border-gray-200 divide-y divide-gray-100">
                    <ul class="py-1 text-sm text-gray-700">
                        <li>
                            <a href="{{ route($pdfRoute, ['office' => $office, 'from_month' => $fromMonth, 'to_month' => $toMonth]) }}"
                                class="flex items-center gap-2 px-4 py-2 hover:bg-red-50 hover:text-red-700 font-medium">
                                <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                PDF (.pdf)
                            </a>
                        </li>
                        <li>
                            <a href="{{ route($xlsRoute, ['office' => $office, 'from_month' => $fromMonth, 'to_month' => $toMonth]) }}"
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

    <div class="bg-white rounded-xl border border-gray-200 shadow-xl overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="bg-gray-800 text-white">
                    <th class="px-4 py-2.5 border border-gray-600 sticky left-0 bg-gray-800 z-10 min-w-[220px]">KOMPONEN {{ strtoupper($title) }}</th>
                    @foreach ($periods as $p)
                        <th class="px-3 py-2.5 border border-gray-600 text-right font-bold whitespace-nowrap">{{ $p['label'] }}</th>
                    @endforeach
                    <th class="px-4 py-2.5 border border-gray-600 text-right font-bold whitespace-nowrap bg-gray-900">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @php $grandTotal = 0.0; @endphp
                @foreach ($distinctItemNames as $itemName)
                    @php $rowSum = 0.0; @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2.5 border border-gray-300 font-semibold text-gray-900 sticky left-0 bg-white z-10">{{ $itemName }}</td>
                        @foreach ($periods as $p)
                            @php
                                $val = (float) ($groupedMatrix[$itemName]["{$p['year']}-{$p['month']}"] ?? 0);
                                $rowSum += $val;
                            @endphp
                            <td class="px-3 py-2.5 border border-gray-300 text-right font-mono whitespace-nowrap">
                                {{ $val > 0 ? number_format($val, 0, ',', '.') : '-' }}
                            </td>
                        @endforeach
                        @php $grandTotal += $rowSum; @endphp
                        <td class="px-4 py-2.5 border border-gray-300 text-right font-mono font-bold whitespace-nowrap bg-gray-50">
                            {{ number_format($rowSum, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="{{ $accentHead }} font-bold">
                    <td class="px-4 py-2.5 border border-gray-300 sticky left-0 {{ $accentHead }} z-10">TOTAL {{ strtoupper($title) }}</td>
                    @foreach ($periods as $p)
                        @php
                            $colSum = 0.0;
                            foreach ($distinctItemNames as $itemName) {
                                $colSum += (float) ($groupedMatrix[$itemName]["{$p['year']}-{$p['month']}"] ?? 0);
                            }
                        @endphp
                        <td class="px-3 py-2.5 border border-gray-300 text-right font-mono whitespace-nowrap">
                            {{ number_format($colSum, 0, ',', '.') }}
                        </td>
                    @endforeach
                    <td class="px-4 py-2.5 border border-gray-300 text-right font-mono whitespace-nowrap">
                        {{ number_format($grandTotal, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection
