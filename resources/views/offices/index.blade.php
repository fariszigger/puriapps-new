@extends('layouts.dashboard')

@section('breadcrumb-items')
    <li class="inline-flex items-center">
        <div class="flex items-center">
            <svg class="w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
            </svg>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Monitoring Kantor</span>
        </div>
    </li>
@endsection

@section('content')
    <div class="bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Monitoring Kantor</h1>
                <p class="text-sm text-gray-600 mt-1">Pilih kantor untuk melihat menu monitoring, atau kelola daftar Kantor Kas dan Kantor Cabang.</p>
            </div>
            <a href="{{ route('offices.create') }}"
                class="inline-flex items-center px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Kantor
            </a>
        </div>

        @if (session('success'))
            <div class="mb-4 p-4 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200" role="alert">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('offices.index') }}" method="GET" class="flex flex-col md:flex-row gap-3 mb-6">
            <div class="w-full md:w-1/3">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari nama atau alamat kantor..."
                    class="w-full px-4 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="w-full md:w-48">
                <select name="type"
                    class="w-full px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <option value="">Semua Jenis Kantor</option>
                    @foreach (\App\Models\Office::TYPES as $type)
                        <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit"
                    class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium rounded-lg transition-colors">
                    Filter
                </button>
                @if (request()->filled('search') || request()->filled('type'))
                    <a href="{{ route('offices.index') }}"
                        class="px-4 py-2 bg-white hover:bg-gray-100 text-gray-700 text-sm font-medium border border-gray-300 rounded-lg transition-colors">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($offices->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($offices as $office)
                    <div class="relative flex flex-col justify-between bg-white rounded-xl border border-gray-200 shadow-sm hover:shadow-lg hover:border-blue-300 transition-all duration-200 group">
                        <a href="{{ route('offices.show', $office) }}" class="block p-5 flex-1">
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div class="p-2.5 rounded-lg {{ $office->type === 'Kantor Cabang' ? 'bg-blue-50 text-blue-600' : 'bg-emerald-50 text-emerald-600' }}">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </div>
                                @if ($office->type === 'Kantor Cabang')
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                        Kantor Cabang
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">
                                        Kantor Kas
                                    </span>
                                @endif
                            </div>

                            <h3 class="text-lg font-bold text-gray-900 group-hover:text-blue-600 transition-colors mb-1.5">
                                {{ $office->name }}
                            </h3>
                            <p class="text-sm text-gray-600 flex items-start gap-1.5">
                                <svg class="w-4 h-4 text-gray-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>{{ $office->address }}</span>
                            </p>
                        </a>

                        <div class="px-5 py-3 bg-gray-50/80 border-t border-gray-100 rounded-b-xl flex items-center justify-between">
                            <a href="{{ route('offices.show', $office) }}"
                                class="text-xs font-semibold text-blue-600 hover:text-blue-800 inline-flex items-center gap-1">
                                Buka Menu
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('offices.edit', $office) }}"
                                    class="px-2.5 py-1 text-xs font-medium text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-md transition-colors">
                                    Edit
                                </a>
                                <form action="{{ route('offices.destroy', $office) }}" method="POST" class="inline-block"
                                    onsubmit="return confirm('Yakin ingin menghapus kantor ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-2.5 py-1 text-xs font-medium text-red-700 bg-red-50 hover:bg-red-100 rounded-md transition-colors">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-xl border border-gray-200 p-10 text-center text-gray-500">
                Belum ada data kantor. Klik <strong>Tambah Kantor</strong> untuk menambahkan.
            </div>
        @endif

        <div class="mt-6">
            {{ $offices->links() }}
        </div>
    </div>
@endsection
