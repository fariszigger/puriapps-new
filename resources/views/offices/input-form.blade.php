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
        <a href="{{ route('offices.input.index', ['office' => $office, 'year' => $year]) }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            Add Data Bulanan
        </a>
    </li>
    <li class="inline-flex items-center">
        <div class="flex items-center">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">{{ $monthName }} {{ $year }}</span>
        </div>
    </li>
@endsection

@section('content')
    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-2xl font-bold text-gray-900">Form Data Bulanan — {{ $monthName }} {{ $year }}</h1>
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $hasAnyData ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                        {{ $hasAnyData ? 'Sudah Ada Data' : 'Data Baru' }}
                    </span>
                </div>
                <p class="text-sm text-gray-600 mt-1">{{ $office->name }} — {{ $office->address }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($hasAnyData)
                    <form action="{{ route('offices.input.destroy', ['office' => $office, 'year' => $year, 'month' => $month]) }}" method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus seluruh data bulan {{ $monthName }} {{ $year }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="px-3.5 py-2 text-sm font-medium text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 rounded-lg transition-colors">
                            Hapus Bulan Ini
                        </button>
                    </form>
                @endif
                <a href="{{ route('offices.input.index', ['office' => $office, 'year' => $year]) }}"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 rounded-lg transition-colors">
                    Kembali ke Daftar Bulan
                </a>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 p-4 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200" role="alert">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 text-sm text-red-800 rounded-lg bg-red-100 border border-red-200" role="alert">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('offices.input.store', ['office' => $office, 'year' => $year, 'month' => $month]) }}" method="POST" class="space-y-6">
        @csrf

        <!-- 1. CREDIT (PER AO) -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-blue-50 border-b border-blue-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-blue-900 uppercase">1. Credit (Per Account Officer)</h2>
                    <p class="text-xs text-blue-700">Input jumlah debitur, baki debet, dan nominal NPL masing-masing AO pada bulan {{ $monthName }} {{ $year }}.</p>
                </div>
            </div>
            <div class="p-6">
                @if ($aos->isEmpty())
                    <div class="p-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg text-sm">
                        Belum ada user dengan role <strong>AO</strong> yang memiliki <code>office_branch</code> sama dengan <strong>{{ $office->name }}</strong>.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left border-collapse">
                            <thead class="text-xs uppercase bg-gray-50 text-gray-700 border-b border-gray-200">
                                <tr>
                                    <th class="px-4 py-3">Nama Account Officer (AO)</th>
                                    <th class="px-4 py-3 w-44">Jml Debitur</th>
                                    <th class="px-4 py-3 w-64">Baki Debet (Rp)</th>
                                    <th class="px-4 py-3 w-64">Nominal NPL (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($aos as $ao)
                                    @php $cRow = $creditData->get($ao->id); @endphp
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $ao->name }}</td>
                                        <td class="px-4 py-2.5">
                                            <input type="number" min="0" step="1"
                                                name="credit[{{ $ao->id }}][customer_count]"
                                                value="{{ old("credit.{$ao->id}.customer_count", $cRow ? $cRow->customer_count : 0) }}"
                                                class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-mono text-right">
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <input type="number" min="0" step="1"
                                                name="credit[{{ $ao->id }}][bakidebet]"
                                                value="{{ old("credit.{$ao->id}.bakidebet", $cRow ? (int) round((float) $cRow->bakidebet) : 0) }}"
                                                class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-mono text-right">
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <input type="number" min="0" step="1"
                                                name="credit[{{ $ao->id }}][npl_amount]"
                                                value="{{ old("credit.{$ao->id}.npl_amount", $cRow ? (int) round((float) $cRow->npl_amount) : 0) }}"
                                                class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-mono text-right">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <!-- 2. SAVING (PER PRODUK) -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-emerald-50 border-b border-emerald-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-emerald-900 uppercase">2. Saving (Tabungan &amp; Deposito)</h2>
                    <p class="text-xs text-emerald-700">Input jumlah rekening dan nominal saldo untuk setiap jenis produk saving pada bulan {{ $monthName }} {{ $year }}.</p>
                </div>
            </div>
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead class="text-xs uppercase bg-gray-50 text-gray-700 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3">Jenis Produk Saving</th>
                                <th class="px-4 py-3 w-52">Jumlah Rekening</th>
                                <th class="px-4 py-3 w-72">Nominal Saldo (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($products as $idx => $prod)
                                @php $sRow = $savingData->get($prod->name); @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-semibold text-gray-900">
                                        {{ $prod->name }}
                                        <input type="hidden" name="saving[{{ $idx }}][product_name]" value="{{ $prod->name }}">
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="number" min="0" step="1"
                                            name="saving[{{ $idx }}][account_count]"
                                            value="{{ old("saving.{$idx}.account_count", $sRow ? $sRow->account_count : 0) }}"
                                            class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 font-mono text-right">
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="number" min="0" step="1"
                                            name="saving[{{ $idx }}][amount]"
                                            value="{{ old("saving.{$idx}.amount", $sRow ? (int) round((float) $sRow->amount) : 0) }}"
                                            class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 font-mono text-right">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. PENDAPATAN & BEBAN BUNGA (DPK) & 4. BEBAN DILUAR DPK (GAJI & JENIS BEBAN) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 3. PENDAPATAN & BEBAN BUNGA -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-md overflow-hidden">
                <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-100">
                    <h2 class="text-base font-bold text-indigo-900 uppercase">3. Pendapatan &amp; Beban Bunga (Bulan {{ $monthName }} {{ $year }})</h2>
                    <p class="text-xs text-indigo-700">Input nilai riil bulan {{ $monthName }} {{ $year }} (akumulatif dihitung otomatis).</p>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label for="pendapatan_bunga" class="block mb-1 text-xs font-semibold text-gray-700">Pendapatan Bunga (Rp)</label>
                        <input type="number" min="0" step="1" id="pendapatan_bunga" name="pendapatan_bunga"
                            value="{{ old('pendapatan_bunga', (int) round((float) $pendapatanBunga)) }}"
                            class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 font-mono text-right">
                    </div>
                    <div>
                        <label for="beban_bunga_tabungan" class="block mb-1 text-xs font-semibold text-gray-700">Beban Bunga Tabungan (Rp)</label>
                        <input type="number" min="0" step="1" id="beban_bunga_tabungan" name="beban_bunga_tabungan"
                            value="{{ old('beban_bunga_tabungan', (int) round((float) $bebanBungaTabungan)) }}"
                            class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 font-mono text-right">
                    </div>
                    <div>
                        <label for="beban_bunga_deposito" class="block mb-1 text-xs font-semibold text-gray-700">Beban Bunga Deposito (Rp)</label>
                        <input type="number" min="0" step="1" id="beban_bunga_deposito" name="beban_bunga_deposito"
                            value="{{ old('beban_bunga_deposito', (int) round((float) $bebanBungaDeposito)) }}"
                            class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 font-mono text-right">
                    </div>
                    <div class="pt-3 border-t border-gray-100">
                        <label for="gaji_karyawan" class="block mb-1 text-xs font-semibold text-gray-700">Gaji Karyawan — Beban Diluar DPK (Rp)</label>
                        <input type="number" min="0" step="1" id="gaji_karyawan" name="gaji_karyawan"
                            value="{{ old('gaji_karyawan', (int) round((float) $gajiKaryawan)) }}"
                            class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500 font-mono text-right">
                    </div>
                </div>
            </div>

            <!-- 4. RINCIAN JENIS BEBAN (BIAYA LAIN-LAIN) -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-md overflow-hidden">
                <div class="px-6 py-4 bg-rose-50 border-b border-rose-100 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-rose-900 uppercase">4. Rincian Jenis Beban (Biaya Lain-Lain)</h2>
                        <p class="text-xs text-rose-700">Total seluruh rincian di bawah otomatis menjadi Biaya Lain-Lain bulan {{ $monthName }} {{ $year }}.</p>
                    </div>
                    <button type="button" onclick="addExpenseRow()"
                        class="px-3 py-1.5 text-xs font-semibold text-rose-700 bg-white border border-rose-200 hover:bg-rose-100 rounded-lg transition-colors whitespace-nowrap">
                        + Tambah Jenis Beban
                    </button>
                </div>
                <div class="p-6 space-y-3" id="expensesContainer">
                    @foreach ($expenseTypes as $eIdx => $et)
                        @php $eVal = (float) ($expenseMap[strtolower(trim($et->name))] ?? 0); @endphp
                        <div class="flex items-center gap-3">
                            <input type="hidden" name="expenses[{{ $eIdx }}][item_name]" value="{{ $et->name }}">
                            <label class="flex-1 text-xs font-semibold text-gray-700">{{ $et->name }}</label>
                            <input type="number" min="0" step="1" name="expenses[{{ $eIdx }}][amount]"
                                value="{{ old("expenses.{$eIdx}.amount", (int) round($eVal)) }}"
                                class="w-48 px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500 font-mono text-right">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="bg-white/80 backdrop-blur-md rounded-xl border border-gray-200 shadow-lg p-5 flex items-center justify-end gap-3">
            <a href="{{ route('offices.input.index', ['office' => $office, 'year' => $year]) }}"
                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 rounded-lg transition-colors">
                Batal
            </a>
            <button type="submit"
                class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition-colors">
                Simpan Data {{ $monthName }} {{ $year }}
            </button>
        </div>
    </form>

    <script>
        let expenseRowCounter = 1000;
        function addExpenseRow() {
            const container = document.getElementById('expensesContainer');
            if (!container) return;
            const idx = expenseRowCounter++;
            const row = document.createElement('div');
            row.className = 'flex items-center gap-2 custom-exp-row pt-1';
            row.innerHTML = `
                <input type="text" name="expenses[${idx}][item_name]" placeholder="Nama jenis beban baru..."
                    class="flex-1 px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg">
                <input type="number" min="0" step="1" name="expenses[${idx}][amount]" value="0" placeholder="Nominal (Rp)"
                    class="w-48 px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg font-mono text-right">
                <button type="button" onclick="this.closest('.custom-exp-row').remove()"
                    class="px-2.5 py-2 text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 rounded-lg">&times;</button>
            `;
            container.appendChild(row);
        }
    </script>
@endsection
