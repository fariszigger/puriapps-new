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
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Tambah Kantor</span>
        </div>
    </li>
@endsection

@section('content')
    <div class="max-w-2xl mx-auto bg-white/60 backdrop-blur-md rounded-xl border border-white/50 shadow-xl p-6">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Tambah Kantor</h1>

        <form action="{{ route('offices.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="block mb-2 text-sm font-semibold text-gray-700">Nama Kantor <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required
                    placeholder="Contoh: Kantor Cabang Mojokerto"
                    class="w-full px-4 py-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="type" class="block mb-2 text-sm font-semibold text-gray-700">Jenis Kantor <span class="text-red-500">*</span></label>
                <select id="type" name="type" required
                    class="w-full px-4 py-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    <option value="">-- Pilih Jenis Kantor --</option>
                    @foreach (\App\Models\Office::TYPES as $type)
                        <option value="{{ $type }}" {{ old('type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
                @error('type')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="address" class="block mb-2 text-sm font-semibold text-gray-700">Alamat Lengkap <span class="text-red-500">*</span></label>
                <textarea id="address" name="address" rows="3" required
                    placeholder="Masukkan alamat lengkap kantor..."
                    class="w-full px-4 py-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">{{ old('address') }}</textarea>
                @error('address')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('offices.index') }}"
                    class="text-gray-900 bg-white border border-gray-300 hover:bg-gray-100 font-medium rounded-lg text-sm px-5 py-2.5 shadow-sm">
                    Batal
                </a>
                <button type="submit"
                    class="text-white bg-blue-600 hover:bg-blue-700 font-medium rounded-lg text-sm px-5 py-2.5 shadow-sm">
                    Simpan
                </button>
            </div>
        </form>
    </div>
@endsection
