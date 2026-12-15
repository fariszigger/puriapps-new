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
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Add Data Bulanan</span>
        </div>
    </li>
@endsection

@section('content')
    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Input Data Bulanan — {{ $office->name }}</h1>
                <p class="text-sm text-gray-600 mt-1">Pilih bulan dan tahun untuk mengisi atau memperbarui data Credit, Saving, Revenue, dan Cost.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <form action="{{ route('offices.input.index', $office) }}" method="GET" class="flex items-center gap-1.5">
                    <label for="year" class="text-sm font-semibold text-gray-700 mr-1">Tahun:</label>
                    <a href="{{ route('offices.input.index', ['office' => $office, 'year' => max(2020, $year - 1)]) }}"
                        title="Tahun Sebelumnya"
                        class="px-2.5 py-2 text-sm font-bold text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 rounded-lg transition-colors">&lsaquo;</a>
                    <select id="year" name="year" onchange="this.form.submit()"
                        class="px-3.5 py-2 text-sm font-semibold bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        @for ($y = $minYear; $y <= $maxYear; $y++)
                            <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                    <a href="{{ route('offices.input.index', ['office' => $office, 'year' => min(2100, $year + 1)]) }}"
                        title="Tahun Berikutnya"
                        class="px-2.5 py-2 text-sm font-bold text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 rounded-lg transition-colors">&rsaquo;</a>
                </form>
                <a href="{{ route('offices.show', $office) }}"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-100 rounded-lg transition-colors">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 p-4 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200" role="alert">
            {{ session('success') }}
        </div>
    @endif

    <!-- Grid 12 Bulan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5 mb-6">
        @foreach ($months as $m)
            <a href="{{ route('offices.input.form', ['office' => $office, 'year' => $year, 'month' => $m['month']]) }}"
                class="flex flex-col justify-between p-5 bg-white rounded-xl border {{ $m['status'] === 'complete' ? 'border-emerald-300' : ($m['status'] === 'partial' ? 'border-amber-300' : 'border-gray-200') }} shadow-sm hover:shadow-lg hover:border-blue-400 transition-all duration-200 group">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Bulan {{ str_pad((string) $m['month'], 2, '0', STR_PAD_LEFT) }}</span>
                        @if ($m['status'] === 'complete')
                            <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-100 text-emerald-800">
                                {{ $m['status_label'] }}
                            </span>
                        @elseif ($m['status'] === 'partial')
                            <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-amber-100 text-amber-800">
                                {{ $m['status_label'] }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-gray-100 text-gray-600">
                                {{ $m['status_label'] }}
                            </span>
                        @endif
                    </div>

                    <h3 class="text-lg font-bold text-gray-900 group-hover:text-blue-600 transition-colors mb-3">
                        {{ $m['name'] }} {{ $year }}
                    </h3>

                    <div class="flex flex-wrap gap-1.5 mb-4">
                        <span class="px-2 py-0.5 text-[10px] font-semibold rounded {{ $m['has_credit'] ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-400' }}">
                            {{ $m['has_credit'] ? '✓' : '•' }} Credit
                        </span>
                        <span class="px-2 py-0.5 text-[10px] font-semibold rounded {{ $m['has_saving'] ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-400' }}">
                            {{ $m['has_saving'] ? '✓' : '•' }} Saving
                        </span>
                        <span class="px-2 py-0.5 text-[10px] font-semibold rounded {{ $m['has_revenue'] ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-400' }}">
                            {{ $m['has_revenue'] ? '✓' : '•' }} Revenue
                        </span>
                        <span class="px-2 py-0.5 text-[10px] font-semibold rounded {{ $m['has_cost'] ? 'bg-rose-100 text-rose-800' : 'bg-gray-100 text-gray-400' }}">
                            {{ $m['has_cost'] ? '✓' : '•' }} Cost
                        </span>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs font-semibold text-blue-600 group-hover:text-blue-800">
                    <span>{{ $m['status'] === 'empty' ? 'Input Data Bulanan' : 'Lihat / Edit Data' }}</span>
                    <svg class="w-4 h-4 transform group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </div>
            </a>
        @endforeach
    </div>

    <!-- Kelola Jenis Produk Saving & Jenis Beban -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-md p-5 flex flex-col justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-gray-900 uppercase">Kelola Jenis Produk Saving</h2>
                <p class="text-xs text-gray-500 mt-0.5">Daftar produk tabungan/deposito yang muncul pada form input bulanan.</p>
                <div class="flex flex-wrap gap-2 mt-2.5">
                    @foreach ($products as $prod)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            {{ $prod->name }}
                            <form action="{{ route('offices.saving.products.destroy', [$office, $prod]) }}" method="POST" class="inline"
                                onsubmit="return confirm('Hapus jenis saving {{ $prod->name }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-emerald-700 hover:text-red-600 font-bold leading-none">&times;</button>
                            </form>
                        </span>
                    @endforeach
                </div>
            </div>
            <form action="{{ route('offices.saving.products.store', $office) }}" method="POST" class="flex items-center gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Tambah produk (mis. Simade, Tarensa)..."
                    class="flex-1 px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                <button type="submit"
                    class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold rounded-lg transition-colors whitespace-nowrap">
                    + Tambah Produk
                </button>
            </form>
        </div>

        <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-md p-5 flex flex-col justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-gray-900 uppercase">Kelola Jenis Beban (Biaya)</h2>
                <p class="text-xs text-gray-500 mt-0.5">Daftar rincian jenis beban kantor yang dijumlahkan menjadi Biaya Lain-Lain.</p>
                <div class="flex flex-wrap gap-2 mt-2.5">
                    @foreach ($expenseTypes as $et)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 border border-rose-200">
                            {{ $et->name }}
                            <form action="{{ route('offices.expense.types.destroy', [$office, $et]) }}" method="POST" class="inline"
                                onsubmit="return confirm('Hapus jenis beban {{ $et->name }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-700 hover:text-red-600 font-bold leading-none">&times;</button>
                            </form>
                        </span>
                    @endforeach
                </div>
            </div>
            <form action="{{ route('offices.expense.types.store', $office) }}" method="POST" class="flex items-center gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Tambah jenis beban (mis. Biaya Internet)..."
                    class="flex-1 px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500">
                <button type="submit"
                    class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold rounded-lg transition-colors whitespace-nowrap">
                    + Tambah Beban
                </button>
            </form>
        </div>
    </div>
@endsection
