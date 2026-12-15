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
        <div class="flex items-center">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">{{ $office->name }}</span>
        </div>
    </li>
@endsection

@section('content')
    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-3 mb-1">
                    <h1 class="text-2xl font-bold text-gray-900">{{ $office->name }}</h1>
                    @if ($office->type === 'Kantor Cabang')
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Kantor Cabang</span>
                    @else
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Kantor Kas</span>
                    @endif
                </div>
                <p class="text-sm text-gray-600">{{ $office->address }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('offices.input.index', $office) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Data
                </a>
                <a href="{{ route('offices.edit', $office) }}"
                    class="px-4 py-2 text-sm font-medium text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                    Edit Kantor
                </a>
                <a href="{{ route('offices.index') }}"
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

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- 1. Kredit -->
        <a href="{{ route('offices.credit', $office) }}"
            class="block p-6 bg-white/70 backdrop-blur-md rounded-xl border border-white/50 shadow-lg hover:shadow-xl hover:border-blue-300 transition-all duration-200 transform hover:-translate-y-1 group">
            <div class="flex items-center justify-between mb-4">
                <h5 class="text-xl font-bold text-gray-900 group-hover:text-blue-700">Kredit</h5>
                <div class="p-3 bg-blue-100 rounded-full text-blue-600">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-sm text-gray-600">Hasil monitoring kredit bulanan per AO (Grafik, Jml Debitur, Baki Debet, Nominal NPL).</p>
        </a>

        <!-- 2. Simpanan -->
        <a href="{{ route('offices.saving', $office) }}"
            class="block p-6 bg-white/70 backdrop-blur-md rounded-xl border border-white/50 shadow-lg hover:shadow-xl hover:border-emerald-300 transition-all duration-200 transform hover:-translate-y-1 group">
            <div class="flex items-center justify-between mb-4">
                <h5 class="text-xl font-bold text-gray-900 group-hover:text-emerald-700">Simpanan</h5>
                <div class="p-3 bg-emerald-100 rounded-full text-emerald-600">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>
            <p class="text-sm text-gray-600">Hasil monitoring Tabungan &amp; Deposito bulanan per produk.</p>
        </a>

        <!-- 3. Pendapatan dan Pengeluaran -->
        <a href="{{ route('offices.financial', $office) }}"
            class="block p-6 bg-white/70 backdrop-blur-md rounded-xl border border-white/50 shadow-lg hover:shadow-xl hover:border-indigo-300 transition-all duration-200 transform hover:-translate-y-1 group">
            <div class="flex items-center justify-between mb-4">
                <h5 class="text-xl font-bold text-gray-900 group-hover:text-indigo-700">Pendapatan dan Pengeluaran</h5>
                <div class="p-3 bg-indigo-100 rounded-full text-indigo-600">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
            </div>
            <p class="text-sm text-gray-600">Hasil laporan pendapatan, biaya/pengeluaran, dan laba/rugi bulanan kantor.</p>
        </a>

        <!-- 4. Rincian -->
        <a href="{{ route('offices.summary', $office) }}"
            class="block p-6 bg-white/70 backdrop-blur-md rounded-xl border border-white/50 shadow-lg hover:shadow-xl hover:border-amber-300 transition-all duration-200 transform hover:-translate-y-1 group">
            <div class="flex items-center justify-between mb-4">
                <h5 class="text-xl font-bold text-gray-900 group-hover:text-amber-700">Rincian</h5>
                <div class="p-3 bg-amber-100 rounded-full text-amber-600">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <p class="text-sm text-gray-600">Laporan kinerja lengkap seluruh komponen (Kredit, Simpanan, Pendapatan, Pengeluaran, dan Laba/Rugi Bersih).</p>
        </a>
    </div>
@endsection
