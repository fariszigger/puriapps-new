<div class="w-full p-8 bg-white/40 backdrop-blur-md rounded-xl border border-white/50 shadow-xl mt-8 mb-8">
    <div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">Daftar Survei Agunan</h1>
            <p class="text-sm text-gray-600 mt-1">Kelola dan telusuri hasil survei agunan lapangan oleh Account Officer.</p>
        </div>
        <div class="flex items-center gap-2">
            @can('create evaluations')
                <a href="{{ route('v2.collaterals.create') }}"
                    class="inline-flex items-center px-5 py-2.5 text-sm font-medium text-center text-white bg-blue-700 rounded-lg hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 transition-all shadow-lg hover:shadow-blue-500/30">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Survei Agunan Baru
                </a>
            @endcan
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200" role="alert">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6">
        <div class="w-full md:w-1/2">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 20 20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m19 19-4-4m0-7A7 7 0 1 1 1 8a7 7 0 0 1 14 0Z" />
                    </svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="search" id="collateral-search"
                    class="block w-full p-3 pl-10 text-sm text-gray-900 border border-gray-300 rounded-lg bg-white/50 focus:ring-blue-500 focus:border-blue-500 backdrop-blur-sm transition-all"
                    placeholder="Cari Pemilik, Bukti Hak, Surveyor (AO), Wilayah...">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 w-full md:w-auto">
            <div class="flex items-center gap-2">
                <label for="typeFilter" class="text-sm font-medium text-gray-700 whitespace-nowrap">Tipe:</label>
                <select wire:model.live="typeFilter" id="typeFilter"
                    class="bg-white/50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 backdrop-blur-sm transition-all">
                    <option value="">Semua Tipe</option>
                    <option value="certificate">Sertifikat (Tanah / Bangunan)</option>
                    <option value="vehicle">Kendaraan Bermotor</option>
                    <option value="deposit">Bilyet Deposito</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <label for="perPage" class="text-sm font-medium text-gray-700 whitespace-nowrap">Show:</label>
                <select wire:model.live="perPage" id="perPage"
                    class="bg-white/50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 backdrop-blur-sm transition-all">
                    <option value="10">10</option>
                    <option value="20">20</option>
                    <option value="50">50</option>
                </select>
            </div>
        </div>
    </div>

    <div class="relative overflow-x-auto shadow-md sm:rounded-lg border border-white/40">
        <table class="w-full text-sm text-left text-gray-500">
            <thead class="text-xs text-gray-700 uppercase bg-gray-50/50 backdrop-blur-sm">
                <tr>
                    <th scope="col" class="px-6 py-3">Foto</th>
                    <th scope="col" class="px-6 py-3">Tipe & Pemilik</th>
                    <th scope="col" class="px-6 py-3">Bukti Hak</th>
                    <th scope="col" class="px-6 py-3">Nilai Pasar & Bank</th>
                    <th scope="col" class="px-6 py-3">Surveyor & Tanggal</th>
                    <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($collaterals as $c)
                    @php
                        $firstPhoto = $c->photos->first();
                        $thumbUrl = null;
                        if ($firstPhoto) {
                            $thumbFilename = basename($firstPhoto->thumbnail_path ?: $firstPhoto->path);
                            $thumbUrl = route('media.collaterals', ['collateral' => $c->id, 'filename' => $thumbFilename]);
                        }
                    @endphp
                    <tr wire:key="collateral-{{ $c->id }}"
                        class="bg-white/40 border-b border-white/40 hover:bg-white/60 transition-colors">
                        <td class="px-6 py-4">
                            @if($thumbUrl)
                                <img src="{{ $thumbUrl }}" alt="Foto Agunan"
                                    class="w-16 h-16 object-cover rounded-lg border border-gray-200 shadow-sm" />
                            @else
                                <div class="w-16 h-16 bg-gray-100 rounded-lg flex items-center justify-center text-gray-400 border border-gray-200">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-gray-900">{{ $c->owner_name }}</div>
                            <div class="text-xs inline-flex items-center px-2 py-0.5 mt-1 rounded-full font-semibold {{ $c->type === 'certificate' ? 'bg-emerald-100 text-emerald-800' : ($c->type === 'vehicle' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ $c->type === 'certificate' ? 'Sertifikat' : ($c->type === 'vehicle' ? 'Kendaraan' : ucfirst($c->type)) }}
                            </div>
                            @if($c->property_address || $c->location_address)
                                <div class="text-xs text-gray-500 mt-1 line-clamp-1">
                                    {{ $c->property_address ?: $c->location_address }}
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900">{{ $c->proof_type ?? '-' }}</div>
                            <div class="text-xs text-gray-500 font-mono">{{ $c->proof_number ?? '-' }}</div>
                            @if($c->vehicle_plate_number)
                                <div class="text-xs text-gray-700 font-bold mt-0.5">Plat: {{ $c->vehicle_plate_number }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-xs text-gray-500">Pasar: <span class="font-semibold text-gray-900">Rp {{ number_format($c->market_value, 0, ',', '.') }}</span></div>
                            <div class="text-xs text-gray-500 mt-0.5">Bank: <span class="font-bold text-blue-700">Rp {{ number_format($c->bank_value, 0, ',', '.') }}</span></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-xs font-medium text-gray-900">
                                Disurvei oleh: <span class="font-bold text-gray-900">{{ $c->surveyor->name ?? 'AO' }}</span>
                            </div>
                            <div class="text-xs text-gray-500">
                                Tanggal: {{ $c->survey_date ? $c->survey_date->format('d/m/Y') : '-' }}
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @can('update', $c)
                                    <a href="{{ route('v2.collaterals.edit', $c->id) }}"
                                        class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg transition-all"
                                        title="Edit">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </a>
                                @endcan

                                @can('delete', $c)
                                    <button wire:click="delete({{ $c->id }})"
                                        wire:confirm="Yakin ingin menghapus survei agunan ini?"
                                        class="p-2 text-red-600 hover:bg-red-100 rounded-lg transition-all"
                                        title="Hapus">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                            Belum ada data agunan yang cocok dengan pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $collaterals->links() }}
    </div>
</div>
