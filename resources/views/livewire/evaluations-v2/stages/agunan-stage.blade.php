<div class="space-y-6">
    @include('livewire.evaluations-v2.partials.money-input-script')
    <!-- Warning Banner if stage invalidated by upstream edits -->
    @if($evaluation->hasStageWarning('agunan'))
        <div class="p-4 bg-amber-50 border-l-4 border-amber-500 rounded-xl flex items-start gap-3 shadow-sm">
            <span class="text-amber-600 text-xl font-bold">⚠️</span>
            <div class="text-xs text-amber-900 leading-relaxed">
                <strong>Perhatian: Data Agunan Perlu Diverifikasi Ulang!</strong><br>
                Perubahan pada data pinjaman atau tahap sebelumnya memengaruhi kalkulasi coverage ratio agunan. Silakan tinjau kembali agunan yang dipasangkan dan klik tombol simpan untuk memperbarui status.
            </div>
        </div>
    @endif

    <!-- Flash message -->
    @if(session()->has('message'))
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs flex items-center gap-2">
            <span>✓</span>
            <span>{{ session('message') }}</span>
        </div>
    @endif
    @if(session()->has('error'))
        <div class="p-3 bg-red-50 border border-red-200 text-red-800 rounded-xl text-xs flex items-center gap-2">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Header & Action Bar -->
    <div class="bg-white/90 backdrop-blur-md rounded-2xl p-6 border border-gray-200 shadow-sm space-y-4">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <span class="p-2 bg-blue-100 text-blue-700 rounded-lg text-sm">🏛️</span>
                    Tahap 5: Agunan Kredit (Collateral)
                </h3>
                <p class="text-xs text-gray-500 mt-1">
                    Cari dan pasangkan agunan hasil survei independen ke evaluasi ini, atau input survei agunan baru.
                </p>
            </div>

            @if(!$isReadOnly && !$showCreateForm)
                <button type="button" wire:click="openCreateForm"
                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    + Tambah Agunan
                </button>
            @endif
        </div>

        <!-- Search Collaterals Box -->
        @if(!$isReadOnly)
            <div class="relative pt-2 border-t border-gray-100">
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    Cari Agunan Hasil Survei:
                </label>
                <div class="relative">
                    <input type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Ketik nama pemilik, no. bukti (SHM/BPKB), nomor polisi, atau alamat..."
                        class="w-full text-xs rounded-xl border-gray-300 focus:border-blue-500 focus:ring-blue-500 pl-9 pr-4 py-2 bg-gray-50/50">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    @if($search)
                        <button type="button" wire:click="$set('search', '')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs text-gray-400 hover:text-gray-600">
                            ✕
                        </button>
                    @endif
                </div>

                <!-- Search Results Dropdown/Panel -->
                @if(strlen(trim($search)) >= 2)
                    <div class="mt-2 bg-white rounded-xl border border-gray-200 shadow-lg divide-y divide-gray-100 max-h-72 overflow-y-auto z-20">
                        @forelse($searchResults as $item)
                            <div class="p-3 hover:bg-blue-50/50 flex flex-col md:flex-row justify-between items-start md:items-center gap-3 transition-colors">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-md {{ $item->type === 'vehicle' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                            {{ $item->proof_type ?: $item->type }}
                                        </span>
                                        <span class="text-xs font-bold text-gray-900">{{ $item->proof_number ?: 'Tanpa Nomor' }}</span>
                                        <span class="text-[11px] text-gray-500">• Pemilik: <strong class="text-gray-700">{{ $item->owner_name }}</strong></span>
                                    </div>
                                    <div class="text-[11px] text-gray-600 flex flex-wrap gap-x-4">
                                        @if($item->type === 'vehicle')
                                            <span>Kendaraan: {{ $item->vehicle_type ? $item->vehicle_type.' - ' : '' }}{{ $item->vehicle_brand }} {{ $item->vehicle_model }} ({{ $item->vehicle_plate_number }})</span>
                                        @else
                                            <span>Lokasi: {{ Str::limit($item->property_address ?: $item->location_address, 45) }}</span>
                                        @endif
                                        <span>Taksasi Survei: <strong>Rp {{ number_format($item->market_value, 0, ',', '.') }}</strong></span>
                                        <span>Petugas: {{ $item->surveyor?->name ?? 'Staff' }} ({{ $item->survey_date?->format('d/m/Y') }})</span>
                                    </div>
                                </div>
                                <button type="button" wire:click="attach({{ $item->id }})"
                                    class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-sm whitespace-nowrap">
                                    Pilih &amp; Pasangkan
                                </button>
                            </div>
                        @empty
                            <div class="p-4 text-center text-xs text-gray-500 italic">
                                Tidak ada data agunan yang sesuai dengan kata kunci "{{ $search }}". Anda dapat menggunakan tombol <strong>+ Tambah Agunan</strong> di atas.
                            </div>
                        @endforelse
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Inline Form (Similar to SLIK) --}}
    @if($showCreateForm && !$isReadOnly)
        <div class="bg-gray-50/90 border-2 border-blue-200 rounded-2xl p-6 shadow-inner space-y-6 animate-in fade-in duration-150">
            <div class="flex justify-between items-center border-b border-gray-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <span class="p-2 bg-blue-100 text-blue-700 rounded-xl text-sm">📝</span>
                    <div>
                        <h4 class="text-base font-bold text-gray-900">
                            {{ $editing_collateral_id ? 'Edit Data Agunan: ' . $new_proof_type . ' ' . $new_proof_number : 'Tambah Agunan Baru' }}
                        </h4>
                        <p class="text-xs text-gray-500">
                            {{ $editing_collateral_id ? 'Perbarui data survei dan spesifikasi agunan ini.' : 'Input data survei agunan secara lengkap dan pasangkan langsung ke evaluasi ini.' }}
                        </p>
                    </div>
                </div>
                <button type="button" wire:click="closeCreateForm" class="p-1.5 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-200 transition-colors" title="Tutup Form">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit.prevent="saveNewCollateral" class="space-y-6 text-xs">
                <!-- 1. Tipe Agunan & Bukti Kepemilikan -->
                <div class="bg-white p-5 rounded-2xl border border-gray-200 space-y-4 shadow-2xs">
                    <h5 class="text-xs font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        1. Identifikasi &amp; Tipe Agunan
                    </h5>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Jenis Agunan <span class="text-red-500">*</span></label>
                            <select wire:model.live="new_type" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                                <option value="certificate">Sertifikat Tanah / Bangunan (SHM/SHGB)</option>
                                <option value="vehicle">Kendaraan Bermotor (BPKB)</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Bukti Kepemilikan <span class="text-red-500">*</span></label>
                            <select wire:model.live="new_proof_type" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                                @if($new_type === 'vehicle')
                                    <option value="BPKB">BPKB</option>
                                @else
                                    <option value="SHM">SHM (Sertifikat Hak Milik)</option>
                                    <option value="Sertifikat Elektronik">Sertifikat Elektronik</option>
                                    <option value="SHGB">SHGB (Hak Guna Bangunan)</option>
                                    <option value="Petok D">Petok D / Letter C</option>
                                    <option value="AJB">AJB (Akta Jual Beli)</option>
                                    <option value="Lainnya">Lainnya</option>
                                @endif
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Nomor Bukti Kepemilikan <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="new_proof_number" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500 font-semibold text-gray-900"
                                placeholder="{{ $new_proof_type === 'Sertifikat Elektronik' ? 'No. NIB' : ($new_type === 'vehicle' ? 'No. BPKB' : 'No. Sertifikat / No. BPKB') }}">
                            @error('new_proof_number') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">Nama Pemilik Agunan <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="new_owner_name" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Nama sesuai bukti kepemilikan">
                            @error('new_owner_name') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">NIK / KTP Pemilik</label>
                            <input type="text" wire:model="new_owner_ktp" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="16 digit NIK">
                        </div>

                        <div>
                            <label class="block font-semibold text-gray-700 mb-1">No. Telepon Pemilik Agunan <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="new_owner_phone" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500 font-semibold" placeholder="Contoh: 081234567890">
                            @error('new_owner_phone') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-semibold text-gray-700 mb-1">Alamat Pemilik Agunan <span class="text-red-500">*</span></label>
                            <textarea wire:model="new_owner_address" rows="2" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Alamat lengkap tempat tinggal pemilik agunan (Jalan, RT/RW, Dusun/Desa, Kecamatan)"></textarea>
                            @error('new_owner_address') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block font-semibold text-gray-700">Taksasi Nilai Pasar (Rp) <span class="text-red-500">*</span></label>
                                <label class="block font-semibold text-gray-700 text-[11px]">Rasio (%)</label>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="relative flex-1">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs text-gray-500 font-bold pointer-events-none">Rp</span>
                                    <input type="text" inputmode="numeric"
                                        x-data="moneyInput($wire, 'new_market_value')"
                                        x-model="display"
                                        @input="update($event)"
                                        @blur="flush()"
                                        @focus="if (display === '0' || !display) $el.select()"
                                        class="w-full text-xs font-mono font-bold rounded-xl border-gray-300 pl-9 py-2 focus:ring-blue-500 focus:border-blue-500 text-right"
                                        placeholder="0">
                                </div>
                                <div class="relative w-20">
                                    <input type="number" step="0.1" min="1" max="100"
                                        wire:model.live="new_liquidation_ratio"
                                        class="w-full text-xs font-mono font-bold rounded-xl border-gray-300 pr-6 py-2 focus:ring-blue-500 focus:border-blue-500 text-right"
                                        placeholder="{{ $new_type === 'vehicle' ? '50' : '80' }}"
                                        title="Rasio taksasi bank (%)">
                                    <span class="absolute inset-y-0 right-0 pr-2 flex items-center text-xs text-gray-500 font-bold pointer-events-none">%</span>
                                </div>
                            </div>
                            <div class="flex justify-between items-center mt-1 text-[11px] text-gray-500">
                                <span>Taksasi Bank:</span>
                                @php
                                    $rawMv = (float) str_replace(['.', ','], '', (string) $new_market_value);
                                    $appliedRatio = (float) ($new_liquidation_ratio ?: ($new_type === 'vehicle' ? 50 : 80));
                                    $estBv = round($rawMv * ($appliedRatio / 100));
                                @endphp
                                <span class="font-mono font-bold text-blue-700">Rp {{ number_format($estBv, 0, ',', '.') }}</span>
                            </div>
                            @error('new_market_value') <span class="text-red-500 text-[10px] block">{{ $message }}</span> @enderror
                            @error('new_liquidation_ratio') <span class="text-red-500 text-[10px] block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- 2. Spesifikasi Objek (Sertifikat vs Kendaraan) -->
                @if($new_type === 'certificate')
                    <div class="bg-blue-50/50 p-5 rounded-2xl border border-blue-200 space-y-4 shadow-2xs">
                        <h5 class="text-xs font-bold text-blue-900 uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                            2. Spesifikasi Tanah &amp; Bangunan
                        </h5>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-3">
                                <label class="block font-semibold text-gray-700 mb-1">Alamat Objek Agunan</label>
                                <textarea wire:model="new_property_address" rows="2" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Jalan, RT/RW, Dusun/Kelurahan, Patokan lokasi"></textarea>
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Luas Tanah (m²)</label>
                                <input type="number" step="0.1" wire:model="new_property_surface_area" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: 120">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Luas Bangunan (m²)</label>
                                <input type="number" step="0.1" wire:model="new_property_building_area" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: 80">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Peruntukan Tanah</label>
                                <input type="text" wire:model="new_peruntukan_tanah" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Perumahan / Pertanian / Usaha">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Lebar Jalan Akses (m)</label>
                                <input type="number" step="0.1" wire:model="new_lebar_jalan" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: 4.5">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Kondisi Bangunan</label>
                                <select wire:model="new_kondisi_bangunan" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Pilih Kondisi</option>
                                    <option value="Sangat Baik">Sangat Baik (Baru / Terawat)</option>
                                    <option value="Baik">Baik (Layak Huni)</option>
                                    <option value="Cukup">Cukup (Perlu Renovasi Ringan)</option>
                                    <option value="Kurang">Kurang (Rusak Sebagian)</option>
                                    <option value="Tanah Kosong">Tanah Kosong (Tanpa Bangunan)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Alokasi / Penggunaan</label>
                                <input type="text" wire:model="new_allocation" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Dihuni Sendiri / Disewakan">
                            </div>

                            <!-- Batas Tanah & Bangunan -->
                            <div class="md:col-span-3 pt-3 border-t border-blue-200/60">
                                <span class="block text-xs font-bold text-blue-900 uppercase tracking-wider mb-2">Batas Tanah &amp; Bangunan</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                                    <div>
                                        <label class="block font-semibold text-gray-700 mb-1">Batas Utara</label>
                                        <input type="text" wire:model="new_batas_utara" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: Jalan / Rumah...">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-gray-700 mb-1">Batas Selatan</label>
                                        <input type="text" wire:model="new_batas_selatan" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: Tanah Bpk...">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-gray-700 mb-1">Batas Timur</label>
                                        <input type="text" wire:model="new_batas_timur" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: Saluran Air...">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-gray-700 mb-1">Batas Barat</label>
                                        <input type="text" wire:model="new_batas_barat" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Contoh: Rumah Ibu...">
                                    </div>
                                </div>
                            </div>

                            <!-- Deskripsi Kondisi Agunan (Tanah & Bangunan) -->
                            <div class="md:col-span-3 pt-1">
                                <label class="block font-semibold text-gray-700 mb-1">Deskripsi Kondisi Agunan (Tanah &amp; Bangunan)</label>
                                <textarea wire:model="new_collateral_condition" rows="2" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Jelaskan kondisi fisik objek agunan secara rinci (misal: fisik bangunan terawat dan kokoh, baru direnovasi, pondasi batu kali, akses jalan aspal mudah, bebas banjir, dsb.)"></textarea>
                            </div>
                        </div>
                    </div>
                @endif

                @if($new_type === 'vehicle')
                    <div class="bg-purple-50/50 p-5 rounded-2xl border border-purple-200 space-y-4 shadow-2xs">
                        <h5 class="text-xs font-bold text-purple-900 uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-purple-600"></span>
                            2. Spesifikasi Kendaraan Bermotor (BPKB)
                        </h5>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Jenis Kendaraan <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="new_vehicle_type" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500 font-semibold" placeholder="Sepeda Motor / Mobil / Truk">
                                @error('new_vehicle_type') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Status Kepemilikan Agunan <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="new_vehicle_ownership_status" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="Milik Sendiri / Atas Nama Orang Lain">
                                @error('new_vehicle_ownership_status') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="block font-semibold text-gray-700 mb-1">Pengguna Saat Ini <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="new_vehicle_current_user" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="Pemohon Sendiri / Istri / Anak / Usaha">
                                @error('new_vehicle_current_user') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Merk / Brand</label>
                                <input type="text" wire:model="new_vehicle_brand" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="Honda / Toyota / Yamaha">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Model / Tipe</label>
                                <input type="text" wire:model="new_vehicle_model" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="Vario 160 / Avanza Veloz">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Nomor Polisi</label>
                                <input type="text" wire:model="new_vehicle_plate_number" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500 font-bold" placeholder="S 1234 XY">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Tahun Pembuatan</label>
                                <input type="text" wire:model="new_vehicle_year" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="2022">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Warna Kendaraan</label>
                                <input type="text" wire:model="new_vehicle_color" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="Hitam / Putih">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Nomor Rangka</label>
                                <input type="text" wire:model="new_vehicle_frame_number" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="No. Rangka">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Nomor Mesin</label>
                                <input type="text" wire:model="new_vehicle_engine_number" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="No. Mesin">
                            </div>

                            <div>
                                <label class="block font-semibold text-gray-700 mb-1">Kapasitas Mesin (CC)</label>
                                <input type="number" wire:model="new_vehicle_cc" class="w-full text-xs rounded-xl border-gray-300 focus:ring-purple-500 focus:border-purple-500" placeholder="Contoh: 1500">
                            </div>

                            <!-- Deskripsi Kondisi Agunan Kendaraan -->
                            <div class="md:col-span-4 pt-1">
                                <label class="block font-semibold text-gray-700 mb-1">Deskripsi Kondisi Agunan Kendaraan</label>
                                <textarea wire:model="new_collateral_condition" rows="2" class="w-full text-xs rounded-xl border-purple-300 focus:ring-purple-500 focus:border-purple-500" placeholder="Jelaskan kondisi fisik kendaraan secara rinci (misal: bodi mulus tanpa penyok, mesin kering dan halus, ban 85%, kelistrikan normal, siap pakai, dsb.)"></textarea>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- 3. Geolocation & Geotagging (ONLY FOR SERTIFIKAT, NOT FOR BPKB!) -->
                @if($new_type === 'certificate')
                    <div x-data="collateralMapHandler({
                        customer: {
                            latitude: '{{ $evaluation->customer?->latitude }}',
                            longitude: '{{ $evaluation->customer?->longitude }}',
                            address: '{{ addslashes($evaluation->customer?->address ?? '') }}',
                            village: '{{ addslashes($evaluation->customer?->village ?? '') }}',
                            district: '{{ addslashes($evaluation->customer?->district ?? '') }}',
                            regency: '{{ addslashes($evaluation->customer?->regency ?? '') }}',
                            province: '{{ addslashes($evaluation->customer?->province ?? '') }}',
                            path_distance: {{ $evaluation->customer?->path_distance ?? 'null' }}
                        },
                        business: {
                            latitude: '{{ $evaluation->business_latitude }}',
                            longitude: '{{ $evaluation->business_longitude }}',
                            village: '{{ addslashes($evaluation->business_village ?? '') }}',
                            district: '{{ addslashes($evaluation->business_district ?? '') }}',
                            regency: '{{ addslashes($evaluation->business_regency ?? '') }}',
                            province: '{{ addslashes($evaluation->business_province ?? '') }}',
                            path_distance: {{ $evaluation->path_distance ?? 'null' }}
                        }
                    })" class="p-5 bg-gradient-to-br from-indigo-50/50 via-white to-blue-50/30 border border-indigo-200/80 rounded-2xl shadow-xs space-y-4">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-indigo-100 pb-3">
                            <div>
                                <h5 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                                    <span class="flex items-center justify-center w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold">📍</span>
                                    Lokasi &amp; Geotagging Objek Agunan (Sertifikat)
                                </h5>
                                <p class="text-[11px] text-indigo-800 mt-0.5">
                                    Klik pada peta, geser pin, atau cari lokasi untuk menetapkan pinpoint lokasi tanah/bangunan.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <!-- Interactive Map Area (7 Cols) -->
                            <div class="lg:col-span-7 space-y-2">
                                <!-- Location Search Input -->
                                <div class="relative z-[1050]" @click.outside="showSearchResults = false">
                                    <div class="relative flex items-center">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                            </svg>
                                        </div>
                                        <input type="text"
                                            x-model="searchQuery"
                                            @input="onSearchInput($event)"
                                            @keydown.enter.prevent="searchLocation()"
                                            @keydown.escape="showSearchResults = false"
                                            @focus="if(searchResults.length > 0) showSearchResults = true"
                                            placeholder="🔍 Cari nama lokasi / jalan / kelurahan agunan..."
                                            class="w-full pl-9 pr-44 py-2 text-xs bg-white border border-gray-300 rounded-xl shadow-xs focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 placeholder-gray-400 text-gray-800">

                                        <div class="absolute inset-y-0 right-0 pr-1.5 flex items-center gap-1">
                                            <button x-show="searchQuery" @click="clearSearch()" type="button" class="p-1 text-gray-400 hover:text-gray-600 rounded-full hover:bg-gray-100" title="Bersihkan">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                            <button type="button" @click="searchLocation()" :disabled="isSearching" class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-lg text-[11px] font-semibold flex items-center gap-1 shadow-xs transition-all">
                                                <span x-show="!isSearching">Cari</span>
                                                <span x-show="isSearching" class="animate-spin text-[10px]">⌛</span>
                                            </button>
                                            @if($evaluation->customer && ($evaluation->customer->latitude || $evaluation->customer->address))
                                                <button type="button" @click="copyFromHouse()" wire:click="copyLocationFromHouse"
                                                    class="w-7 h-7 flex items-center justify-center bg-indigo-50 hover:bg-indigo-100 active:scale-95 text-indigo-700 border border-indigo-200 rounded-lg text-xs shadow-xs transition-all"
                                                    title="Salin dari Lokasi Rumah">
                                                    📋
                                                </button>
                                            @endif
                                            @if($evaluation->business_latitude)
                                                <button type="button" @click="copyFromBusiness()" wire:click="copyLocationFromBusiness"
                                                    class="w-7 h-7 flex items-center justify-center bg-blue-50 hover:bg-blue-100 active:scale-95 text-blue-700 border border-blue-200 rounded-lg text-xs shadow-xs transition-all"
                                                    title="Salin dari Lokasi Usaha">
                                                    🏢
                                                </button>
                                            @endif
                                            <button type="button" @click="getGPSLocation()" :disabled="isLocating"
                                                class="w-7 h-7 flex items-center justify-center bg-emerald-50 hover:bg-emerald-100 active:scale-95 text-emerald-700 border border-emerald-200 rounded-lg text-xs shadow-xs transition-all disabled:opacity-50"
                                                title="Baca Lokasi GPS Saat Ini">
                                                <span x-show="!isLocating">📍</span>
                                                <span x-show="isLocating" class="animate-spin text-[10px]">⌛</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Search Results Dropdown -->
                                    <div x-show="showSearchResults && (isSearching || searchResults.length > 0 || searchError)"
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 transform -translate-y-2"
                                        x-transition:enter-end="opacity-100 transform translate-y-0"
                                        class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl max-h-64 overflow-y-auto divide-y divide-gray-100 z-[1060]">
                                        <!-- Loading indicator -->
                                        <div x-show="isSearching" class="px-4 py-3 flex items-center justify-center gap-2 text-xs text-indigo-600 bg-indigo-50/60">
                                            <svg class="w-4 h-4 animate-spin text-indigo-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                            <span class="font-medium">Mencari rekomendasi lokasi...</span>
                                        </div>
                                        <template x-if="!isSearching">
                                            <div>
                                                <template x-for="(item, index) in searchResults" :key="index">
                                                    <button type="button" @click="selectSearchResult(item)"
                                                        class="w-full px-3.5 py-2.5 text-left hover:bg-indigo-50/80 transition-colors flex items-start gap-2.5 group">
                                                        <span class="text-indigo-600 text-sm mt-0.5 group-hover:scale-110 transition-transform">📍</span>
                                                        <div class="flex-1 min-w-0">
                                                            <p class="text-xs font-semibold text-gray-900 truncate" x-text="item.display_name.split(',')[0]"></p>
                                                            <p class="text-[11px] text-gray-500 line-clamp-1" x-text="item.display_name"></p>
                                                        </div>
                                                    </button>
                                                </template>
                                            </div>
                                        </template>
                                        <div x-show="!isSearching && searchError && searchResults.length === 0" class="px-4 py-3 text-xs text-gray-500 text-center italic bg-gray-50/50" x-text="searchError"></div>
                                    </div>
                                </div>

                                <div class="relative w-full rounded-xl overflow-hidden border border-gray-300 shadow-inner">
                                    <div id="collateral-map" wire:ignore class="w-full h-80"></div>
                                    <div class="absolute bottom-3 left-3 z-10 bg-white/95 backdrop-blur-sm px-3 py-1.5 rounded-lg border border-gray-200 shadow-sm text-[11px] text-gray-700 flex items-center gap-1.5 pointer-events-none select-none">
                                        <span>📍 Klik peta atau geser pin untuk menentukan titik agunan</span>
                                    </div>
                                </div>

                                <!-- Pinpoint Status & Action Bar -->
                                <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 bg-indigo-50/70 border border-indigo-200/80 rounded-xl text-xs text-indigo-900">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold">Status Pinpoint:</span>
                                        <span class="text-indigo-800 font-mono text-[11px]" x-show="hasMarker" x-text="'(' + currentLatDisplay + ', ' + currentLngDisplay + ')'"></span>
                                        <span class="text-indigo-800 text-[11px]" x-show="!hasMarker">Belum ditentukan (klik peta atau GPS)</span>
                                    </div>
                                    <div class="flex items-center gap-2" x-show="hasMarker">
                                        <button type="button" @click="centerOnMarker()"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-white border border-indigo-300 text-indigo-700 hover:bg-indigo-50 rounded-lg text-[11px] font-semibold shadow-xs">
                                            🎯 Pusatkan ke Pin
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Coordinates & Address Info (5 Cols) -->
                            <div class="lg:col-span-5 space-y-3">
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Latitude</label>
                                        <input type="text" wire:model.live.debounce.500ms="new_latitude" id="new_latitude"
                                            placeholder="-7.472613"
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono text-gray-800 focus:ring-indigo-500 focus:border-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Longitude</label>
                                        <input type="text" wire:model.live.debounce.500ms="new_longitude" id="new_longitude"
                                            placeholder="112.438171"
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono text-gray-800 focus:ring-indigo-500 focus:border-indigo-500">
                                    </div>
                                </div>

                                <!-- Distance Calculation Badge -->
                                <div class="p-2.5 rounded-xl border {{ ($new_path_distance ?? 0) <= 12 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : (($new_path_distance ?? 0) <= 40 ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-red-50 border-red-200 text-red-900') }}">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold">Jarak dari Kantor:</span>
                                        <span class="text-xs font-extrabold">{{ $new_path_distance ? $new_path_distance . ' km' : 'Belum dihitung' }}</span>
                                    </div>
                                    <span class="text-[10px] block mt-0.5 opacity-85">
                                        @if(($new_path_distance ?? 0) <= 12)
                                            ✓ Jarak Aman Operasional (&lt; 12 km)
                                        @elseif(($new_path_distance ?? 0) <= 40)
                                            ⚠️ Jarak Cukup Jauh (12 - 40 km)
                                        @else
                                            🚨 Jarak Jauh / Berisiko (&gt; 40 km)
                                        @endif
                                    </span>
                                </div>

                                <!-- Administrative Address Details -->
                                <div class="space-y-2.5 pt-1 border-t border-gray-200">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-0.5">Desa / Kelurahan</label>
                                        <input type="text" wire:model="new_village" id="new_village"
                                            placeholder="Nama Desa / Kelurahan"
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-0.5">Kecamatan</label>
                                        <input type="text" wire:model="new_district" id="new_district"
                                            placeholder="Nama Kecamatan"
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-0.5">Kabupaten / Kota</label>
                                            <input type="text" wire:model="new_regency" id="new_regency"
                                                placeholder="Kabupaten / Kota"
                                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-0.5">Provinsi</label>
                                            <input type="text" wire:model="new_province" id="new_province"
                                                placeholder="Provinsi"
                                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                                        </div>
                                    </div>
                                </div>

                                @if($new_latitude && $new_longitude)
                                    <div class="pt-1">
                                        <a href="https://www.google.com/maps/search/?api=1&query={{ $new_latitude }},{{ $new_longitude }}" target="_blank"
                                            class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 hover:text-blue-900 hover:underline">
                                            <span>🌐 Buka Koordinat di Google Maps ↗</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <!-- 4. Upload Foto Agunan (Min. 2 Foto, Maks. 4 Foto) dengan Fitur CROP -->
                <div x-data="photoCropperHandler('Potong &amp; Sesuaikan Foto Agunan', 'cropper-source-img-agunan')" class="p-6 bg-gradient-to-br from-blue-50/40 via-white to-blue-50/20 border border-blue-200/80 rounded-2xl shadow-xs space-y-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-blue-100 pb-3">
                        <div>
                            <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                                <span class="flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-bold">4</span>
                                Upload Foto Agunan (Minimal 2 Foto Wajib) <span class="text-red-500">*</span>
                            </h4>
                            <p class="text-xs text-blue-800 mt-0.5">
                                Wajib minimal <strong>2 foto</strong> (Foto 1 &amp; Foto 2). Maksimal 4 foto. Dilengkapi alat crop interaktif otomatis untuk merapikan orientasi foto agunan.
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @php
                                $slot1Filled = !empty($new_photo_1) || !empty($existing_photos[1]);
                                $slot2Filled = !empty($new_photo_2) || !empty($existing_photos[2]);
                                $slot3Filled = !empty($new_photo_3) || !empty($existing_photos[3]);
                                $slot4Filled = !empty($new_photo_4) || !empty($existing_photos[4]);
                                $agunanPhotosCount = ($slot1Filled ? 1 : 0) + ($slot2Filled ? 1 : 0) + ($slot3Filled ? 1 : 0) + ($slot4Filled ? 1 : 0);
                            @endphp
                            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $agunanPhotosCount >= 2 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                                {{ $agunanPhotosCount }}/4 Foto (Min. 2)
                            </span>
                        </div>
                    </div>

                    @error('photos')
                        <div class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-xs font-semibold flex items-center gap-2">
                            <span>⚠️</span>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror

                    <!-- 4 Photo Slots Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        <!-- Slot 1: Foto Agunan 1 (Wajib) -->
                        <div class="p-4 bg-white border-2 {{ ($new_photo_1 || !empty($existing_photos[1])) ? 'border-emerald-300' : 'border-dashed border-gray-300' }} rounded-xl flex flex-col justify-between h-76 relative group hover:border-emerald-400 transition-all shadow-xs">
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-xs font-bold text-gray-800 flex items-center gap-1">
                                        <span>📸 Foto Agunan 1</span>
                                        <span class="text-red-500">*</span>
                                    </span>
                                </div>

                                @if($new_photo_1 && method_exists($new_photo_1, 'temporaryUrl'))
                                    <div class="w-full h-48 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                        <img src="{{ $new_photo_1->temporaryUrl() }}" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 bg-emerald-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Baru Ditambahkan</span>
                                    </div>
                                @elseif(!empty($existing_photos[1]))
                                    @php
                                        $p1 = $existing_photos[1];
                                        $p1Filename = basename($p1['path']);
                                        $p1Thumb = !empty($p1['thumbnail_path']) ? basename($p1['thumbnail_path']) : $p1Filename;
                                    @endphp
                                    <div class="w-full h-48 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                        <img src="{{ route('media.collaterals', [$p1['collateral_v2_id'] ?? $editing_collateral_id, $p1Thumb]) }}" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Foto Tersimpan</span>
                                    </div>
                                @else
                                    <label class="w-full h-48 border border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-blue-50/50 transition-colors p-3 text-center">
                                        <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                        <span class="text-xs font-bold text-gray-700">Pilih / Ambil Foto 1</span>
                                        <span class="text-[10px] text-gray-400 mt-0.5">Crop terbuka otomatis</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '1', 'new_photo_1', 'Potong &amp; Sesuaikan Foto Agunan 1')">
                                    </label>
                                @endif
                                <div wire:loading wire:target="new_photo_1" class="text-[10px] text-blue-600 font-semibold animate-pulse mt-1">Mengunggah Foto 1...</div>
                                @error('new_photo_1') <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                                @if($new_photo_1)
                                    <label class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '1', 'new_photo_1', 'Potong &amp; Sesuaikan Foto Agunan 1')">
                                    </label>
                                    <button type="button" wire:click="removePhoto(1)" class="text-[11px] font-bold text-red-600 hover:text-red-800 cursor-pointer">
                                        🗑️ Hapus
                                    </button>
                                @elseif(!empty($existing_photos[1]))
                                    <label class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '1', 'new_photo_1', 'Potong &amp; Sesuaikan Foto Agunan 1')">
                                    </label>
                                    <button type="button"
                                        wire:click="deleteExistingPhoto({{ $existing_photos[1]['id'] }})"
                                        wire:confirm="Yakin ingin menghapus foto agunan 1 ini?"
                                        class="text-[11px] font-bold text-red-600 hover:text-red-800 cursor-pointer flex items-center gap-0.5">
                                        🗑️ Hapus
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-400 italic">Slot Wajib Diisi</span>
                                @endif
                            </div>
                        </div>

                        <!-- Slot 2: Foto Agunan 2 (Wajib) -->
                        <div class="p-4 bg-white border-2 {{ ($new_photo_2 || !empty($existing_photos[2])) ? 'border-emerald-300' : 'border-dashed border-gray-300' }} rounded-xl flex flex-col justify-between h-76 relative group hover:border-emerald-400 transition-all shadow-xs">
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-xs font-bold text-gray-800 flex items-center gap-1">
                                        <span>📸 Foto Agunan 2</span>
                                        <span class="text-red-500">*</span>
                                    </span>
                                </div>

                                @if($new_photo_2 && method_exists($new_photo_2, 'temporaryUrl'))
                                    <div class="w-full h-48 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                        <img src="{{ $new_photo_2->temporaryUrl() }}" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 bg-emerald-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Baru Ditambahkan</span>
                                    </div>
                                @elseif(!empty($existing_photos[2]))
                                    @php
                                        $p2 = $existing_photos[2];
                                        $p2Filename = basename($p2['path']);
                                        $p2Thumb = !empty($p2['thumbnail_path']) ? basename($p2['thumbnail_path']) : $p2Filename;
                                    @endphp
                                    <div class="w-full h-48 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                        <img src="{{ route('media.collaterals', [$p2['collateral_v2_id'] ?? $editing_collateral_id, $p2Thumb]) }}" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Foto Tersimpan</span>
                                    </div>
                                @else
                                    <label class="w-full h-48 border border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-blue-50/50 transition-colors p-3 text-center">
                                        <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                        <span class="text-xs font-bold text-gray-700">Pilih / Ambil Foto 2</span>
                                        <span class="text-[10px] text-gray-400 mt-0.5">Crop terbuka otomatis</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '2', 'new_photo_2', 'Potong &amp; Sesuaikan Foto Agunan 2')">
                                    </label>
                                @endif
                                <div wire:loading wire:target="new_photo_2" class="text-[10px] text-blue-600 font-semibold animate-pulse mt-1">Mengunggah Foto 2...</div>
                                @error('new_photo_2') <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                                @if($new_photo_2)
                                    <label class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '2', 'new_photo_2', 'Potong &amp; Sesuaikan Foto Agunan 2')">
                                    </label>
                                    <button type="button" wire:click="removePhoto(2)" class="text-[11px] font-bold text-red-600 hover:text-red-800 cursor-pointer">
                                        🗑️ Hapus
                                    </button>
                                @elseif(!empty($existing_photos[2]))
                                    <label class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '2', 'new_photo_2', 'Potong &amp; Sesuaikan Foto Agunan 2')">
                                    </label>
                                    <button type="button"
                                        wire:click="deleteExistingPhoto({{ $existing_photos[2]['id'] }})"
                                        wire:confirm="Yakin ingin menghapus foto agunan 2 ini?"
                                        class="text-[11px] font-bold text-red-600 hover:text-red-800 cursor-pointer flex items-center gap-0.5">
                                        🗑️ Hapus
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-400 italic">Slot Wajib Diisi</span>
                                @endif
                            </div>
                        </div>

                        <!-- Slot 3: Foto Agunan 3 (Opsional) -->
                        <div class="p-4 bg-white border-2 {{ ($new_photo_3 || !empty($existing_photos[3])) ? 'border-emerald-300' : 'border-dashed border-gray-300' }} rounded-xl flex flex-col justify-between h-76 relative group hover:border-emerald-400 transition-all shadow-xs">
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-xs font-bold text-gray-800 flex items-center gap-1">
                                        <span>📸 Foto Agunan 3</span>
                                        <span class="text-gray-400 text-[10px]">(Opsional)</span>
                                    </span>
                                </div>

                                @if($new_photo_3 && method_exists($new_photo_3, 'temporaryUrl'))
                                    <div class="w-full h-48 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                        <img src="{{ $new_photo_3->temporaryUrl() }}" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 bg-emerald-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Baru Ditambahkan</span>
                                    </div>
                                @elseif(!empty($existing_photos[3]))
                                    @php
                                        $p3 = $existing_photos[3];
                                        $p3Filename = basename($p3['path']);
                                        $p3Thumb = !empty($p3['thumbnail_path']) ? basename($p3['thumbnail_path']) : $p3Filename;
                                    @endphp
                                    <div class="w-full h-48 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                        <img src="{{ route('media.collaterals', [$p3['collateral_v2_id'] ?? $editing_collateral_id, $p3Thumb]) }}" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Foto Tersimpan</span>
                                    </div>
                                @else
                                    <label class="w-full h-48 border border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-blue-50/50 transition-colors p-3 text-center">
                                        <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                        <span class="text-xs font-bold text-gray-700">Pilih / Ambil Foto 3</span>
                                        <span class="text-[10px] text-gray-400 mt-0.5">Crop terbuka otomatis</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '3', 'new_photo_3', 'Potong &amp; Sesuaikan Foto Agunan 3')">
                                    </label>
                                @endif
                                <div wire:loading wire:target="new_photo_3" class="text-[10px] text-blue-600 font-semibold animate-pulse mt-1">Mengunggah Foto 3...</div>
                                @error('new_photo_3') <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                                @if($new_photo_3)
                                    <label class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '3', 'new_photo_3', 'Potong &amp; Sesuaikan Foto Agunan 3')">
                                    </label>
                                    <button type="button" wire:click="removePhoto(3)" class="text-[11px] font-bold text-red-600 hover:text-red-800 cursor-pointer">
                                        🗑️ Hapus
                                    </button>
                                @elseif(!empty($existing_photos[3]))
                                    <label class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '3', 'new_photo_3', 'Potong &amp; Sesuaikan Foto Agunan 3')">
                                    </label>
                                    <button type="button"
                                        wire:click="deleteExistingPhoto({{ $existing_photos[3]['id'] }})"
                                        wire:confirm="Yakin ingin menghapus foto agunan 3 ini?"
                                        class="text-[11px] font-bold text-red-600 hover:text-red-800 cursor-pointer flex items-center gap-0.5">
                                        🗑️ Hapus
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-400 italic">Slot Opsional</span>
                                @endif
                            </div>
                        </div>

                        <!-- Slot 4: Foto Agunan 4 (Opsional) -->
                        <div class="p-4 bg-white border-2 {{ ($new_photo_4 || !empty($existing_photos[4])) ? 'border-emerald-300' : 'border-dashed border-gray-300' }} rounded-xl flex flex-col justify-between h-76 relative group hover:border-emerald-400 transition-all shadow-xs">
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-xs font-bold text-gray-800 flex items-center gap-1">
                                        <span>📸 Foto Agunan 4</span>
                                        <span class="text-gray-400 text-[10px]">(Opsional)</span>
                                    </span>
                                </div>

                                @if($new_photo_4 && method_exists($new_photo_4, 'temporaryUrl'))
                                    <div class="w-full h-48 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                        <img src="{{ $new_photo_4->temporaryUrl() }}" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 bg-emerald-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Baru Ditambahkan</span>
                                    </div>
                                @elseif(!empty($existing_photos[4]))
                                    @php
                                        $p4 = $existing_photos[4];
                                        $p4Filename = basename($p4['path']);
                                        $p4Thumb = !empty($p4['thumbnail_path']) ? basename($p4['thumbnail_path']) : $p4Filename;
                                    @endphp
                                    <div class="w-full h-48 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                        <img src="{{ route('media.collaterals', [$p4['collateral_v2_id'] ?? $editing_collateral_id, $p4Thumb]) }}" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Foto Tersimpan</span>
                                    </div>
                                @else
                                    <label class="w-full h-48 border border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-blue-50/50 transition-colors p-3 text-center">
                                        <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                        <span class="text-xs font-bold text-gray-700">Pilih / Ambil Foto 4</span>
                                        <span class="text-[10px] text-gray-400 mt-0.5">Crop terbuka otomatis</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '4', 'new_photo_4', 'Potong &amp; Sesuaikan Foto Agunan 4')">
                                    </label>
                                @endif
                                <div wire:loading wire:target="new_photo_4" class="text-[10px] text-blue-600 font-semibold animate-pulse mt-1">Mengunggah Foto 4...</div>
                                @error('new_photo_4') <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                                @if($new_photo_4)
                                    <label class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '4', 'new_photo_4', 'Potong &amp; Sesuaikan Foto Agunan 4')">
                                    </label>
                                    <button type="button" wire:click="removePhoto(4)" class="text-[11px] font-bold text-red-600 hover:text-red-800 cursor-pointer">
                                        🗑️ Hapus
                                    </button>
                                @elseif(!empty($existing_photos[4]))
                                    <label class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden" @change="openCropper($event, '4', 'new_photo_4', 'Potong &amp; Sesuaikan Foto Agunan 4')">
                                    </label>
                                    <button type="button"
                                        wire:click="deleteExistingPhoto({{ $existing_photos[4]['id'] }})"
                                        wire:confirm="Yakin ingin menghapus foto agunan 4 ini?"
                                        class="text-[11px] font-bold text-red-600 hover:text-red-800 cursor-pointer flex items-center gap-0.5">
                                        🗑️ Hapus
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-400 italic">Slot Opsional</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Global Interactive Cropper Modal for Collateral Photos (Fullscreen & Scroll-Locked) -->
                    <template x-teleport="body">
                        <div x-show="showModal" x-cloak
                            class="fixed inset-0 z-50 w-screen h-screen bg-gray-950/95 backdrop-blur-md flex flex-col justify-between overflow-hidden p-3 sm:p-5 select-none"
                            @keydown.escape.window="cancelCrop()">
                            
                            <!-- Top Navigation & Header Bar -->
                            <div class="flex items-center justify-between bg-gray-900/90 border border-gray-800 px-5 py-3 rounded-2xl text-white shadow-xl shrink-0 mb-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-blue-500/20 text-blue-400 font-bold">✂️</span>
                                    <div>
                                        <h5 class="text-sm sm:text-base font-bold text-white flex items-center gap-2" x-text="modalTitle">
                                            Potong &amp; Sesuaikan Foto Agunan
                                        </h5>
                                        <p class="text-[11px] text-gray-400 hidden sm:block">
                                            Mode layar penuh: Geser kotak pemotong atau gunakan alat di bawah untuk menyesuaikan orientasi dan rasio foto agunan.
                                        </p>
                                    </div>
                                </div>

                                <!-- Close Button -->
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="cancelCrop()" 
                                        class="p-2 text-gray-400 hover:text-white hover:bg-gray-800 rounded-xl transition-all"
                                        title="Tutup / Batal (Esc)">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Fullscreen Image Workspace Area -->
                            <div class="flex-1 min-h-0 w-full bg-black/90 rounded-2xl overflow-hidden flex items-center justify-center relative border border-gray-800/80 shadow-2xl p-2">
                                <img id="cropper-source-img-agunan" x-ref="cropperImg" class="max-h-full max-w-full block">
                            </div>

                            <!-- Bottom Floating Control & Action Bar -->
                            <div class="mt-3 bg-gray-900/95 border border-gray-800 px-4 py-3 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-2xl shrink-0">
                                <!-- Transform Tools (Rotate & Zoom & Reset) -->
                                <div class="flex items-center gap-1.5 bg-gray-800/80 p-1 rounded-xl border border-gray-700/60">
                                    <button type="button" @click="rotate(-90)" title="Putar Kiri 90°" class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all flex items-center gap-1">
                                        <span>↺</span> <span class="hidden sm:inline">Kiri</span> 90°
                                    </button>
                                    <button type="button" @click="rotate(90)" title="Putar Kanan 90°" class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all flex items-center gap-1">
                                        <span>↻</span> <span class="hidden sm:inline">Kanan</span> 90°
                                    </button>
                                    <button type="button" @click="zoom(0.1)" title="Perbesar (Zoom In)" class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all">
                                        🔍+
                                    </button>
                                    <button type="button" @click="zoom(-0.1)" title="Perkecil (Zoom Out)" class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all">
                                        🔍-
                                    </button>
                                    <button type="button" @click="resetCrop()" title="Reset Potongan" class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all">
                                        Reset
                                    </button>
                                </div>

                                <!-- Aspect Ratio Selector -->
                                <div class="flex items-center gap-1.5 bg-gray-800/80 p-1 rounded-xl border border-gray-700/60">
                                    <span class="text-xs font-semibold text-gray-400 px-2 hidden md:inline">Rasio:</span>
                                    <button type="button" @click="setAspect(16/9)" :class="aspectRatio === (16/9) ? 'bg-blue-600 text-white font-bold shadow-sm' : 'text-gray-300 hover:bg-gray-700'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all">16:9</button>
                                    <button type="button" @click="setAspect(4/3)" :class="aspectRatio === (4/3) ? 'bg-blue-600 text-white font-bold shadow-sm' : 'text-gray-300 hover:bg-gray-700'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all">4:3</button>
                                    <button type="button" @click="setAspect(1/1)" :class="aspectRatio === 1 ? 'bg-blue-600 text-white font-bold shadow-sm' : 'text-gray-300 hover:bg-gray-700'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all">1:1</button>
                                    <button type="button" @click="setAspect(NaN)" :class="isNaN(aspectRatio) ? 'bg-blue-600 text-white font-bold shadow-sm' : 'text-gray-300 hover:bg-gray-700'" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all">Bebas</button>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center gap-3">
                                    <button type="button" @click="cancelCrop()" class="px-4 py-2 text-xs font-semibold text-gray-300 hover:text-white hover:bg-gray-800 rounded-xl transition-all">
                                        Batal
                                    </button>
                                    <button type="button" @click="confirmCrop()" :disabled="isUploading || !isReady" class="px-5 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 active:scale-95 disabled:opacity-50 rounded-xl shadow-lg shadow-blue-900/30 flex items-center gap-2 transition-all">
                                        <span x-show="!isUploading">✓ Terapkan &amp; Simpan Foto</span>
                                        <span x-show="isUploading" class="flex items-center gap-2">
                                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                            Mengunggah Foto...
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- 5. Tanggal Survei & Catatan Tambahan -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-white p-5 rounded-2xl border border-gray-200 shadow-2xs">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Tanggal Survei Lapangan</label>
                        <input type="date" wire:model="new_survey_date" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Catatan Tambahan Petugas Survei</label>
                        <input type="text" wire:model="new_notes" class="w-full text-xs rounded-xl border-gray-300 focus:ring-blue-500 focus:border-blue-500" placeholder="Kondisi akses, lingkungan, legalitas, dll.">
                    </div>
                </div>

                <!-- Inline Form Actions -->
                <div class="flex justify-end items-center gap-3 pt-2">
                    <button type="button" wire:click="closeCreateForm"
                        class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-all">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md transition-all flex items-center gap-2">
                        <span wire:loading.remove wire:target="saveNewCollateral">
                            ✓ {{ $editing_collateral_id ? 'Simpan Perubahan Agunan' : 'Simpan & Pasangkan Otomatis' }}
                        </span>
                        <span wire:loading wire:target="saveNewCollateral" class="flex items-center gap-1.5">
                            <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            Menyimpan Agunan...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Attached Collaterals List -->
    <div class="bg-white/90 backdrop-blur-md rounded-2xl p-6 border border-gray-200 shadow-sm space-y-4">
        <div class="flex justify-between items-center">
            <h4 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <span>📋</span>
                Daftar Agunan Terpasang ({{ $evaluation->collaterals->count() }})
            </h4>
            <span class="text-xs text-gray-500">Nilai pasar evaluasi dapat disesuaikan tanpa mengubah data survei asli.</span>
        </div>

        @if($evaluation->collaterals->isEmpty())
            <div class="p-8 text-center border-2 border-dashed border-gray-200 rounded-xl space-y-2">
                <span class="text-3xl text-gray-300">🏢</span>
                <p class="text-xs font-semibold text-gray-600">Belum ada agunan yang dipasangkan ke evaluasi ini.</p>
                <p class="text-[11px] text-gray-400">Gunakan kolom pencarian di atas untuk memasangkan agunan, atau klik "+ Tambah Agunan".</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($evaluation->collaterals as $collateral)
                    @php
                        $isVehicle = $collateral->type === 'vehicle';
                        $bankRate = $collateral->liquidation_ratio !== null ? ((float)$collateral->liquidation_ratio / 100) : ($isVehicle ? 0.50 : 0.80);
                        $curPivotMv = $pivotMarketValues[$collateral->id] ?? $collateral->pivot->market_value ?? $collateral->market_value ?? 0;
                        $curPivotBv = $collateral->pivot->bank_value ?? round($curPivotMv * $bankRate);
                    @endphp
                    <div wire:key="attached-collateral-{{ $collateral->id }}"
                        class="p-4 rounded-xl border border-gray-200 bg-gray-50/70 hover:border-blue-200 transition-all space-y-3">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-lg {{ $isVehicle ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ $collateral->proof_type ?: $collateral->type }}
                                </span>
                                <span class="font-bold text-gray-900 text-sm">
                                    No. {{ $collateral->proof_number ?: '-' }}
                                </span>
                                <span class="text-xs text-gray-600">
                                    a.n. <strong class="text-gray-900">{{ $collateral->owner_name }}</strong>
                                    @if($collateral->owner_phone)
                                        <span class="text-gray-500">• Telp: <strong class="text-gray-700">{{ $collateral->owner_phone }}</strong></span>
                                    @endif
                                </span>
                            </div>

                            @if(!$isReadOnly)
                                @php
                                    $isAdmin = rescue(fn() => auth()->user()?->hasRole('Admin'), false);
                                    $canEditCollateral = ($evaluation->user_id == $collateral->surveyed_by || $isAdmin);
                                @endphp
                                <div class="flex items-center gap-2">
                                    @if($canEditCollateral)
                                        <button type="button"
                                            wire:click="editCollateral({{ $collateral->id }})"
                                            class="inline-flex items-center px-2.5 py-1 text-xs text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg font-semibold transition-all cursor-pointer"
                                            title="Edit data survei agunan">
                                            <svg class="w-3.5 h-3.5 mr-1 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            Edit Agunan
                                        </button>
                                    @endif

                                    <button type="button"
                                        @click="
                                            if (typeof Swal !== 'undefined') {
                                                Swal.fire({
                                                    title: 'Lepas Agunan?',
                                                    text: 'Apakah Anda yakin ingin melepas agunan {{ addslashes($collateral->proof_type) }} ({{ addslashes($collateral->proof_number) }}) dari evaluasi ini?',
                                                    icon: 'warning',
                                                    showCancelButton: true,
                                                    confirmButtonColor: '#dc2626',
                                                    cancelButtonColor: '#6b7280',
                                                    confirmButtonText: 'Ya, Lepas',
                                                    cancelButtonText: 'Batal'
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        $wire.detach({{ $collateral->id }});
                                                    }
                                                });
                                            } else {
                                                if (confirm('Yakin ingin melepas agunan {{ addslashes($collateral->proof_type) }} ({{ addslashes($collateral->proof_number) }})?')) {
                                                    $wire.detach({{ $collateral->id }});
                                                }
                                            }
                                        "
                                        class="px-2.5 py-1 text-xs text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 rounded-lg font-semibold transition-all cursor-pointer">
                                        Lepas Agunan
                                    </button>
                                </div>
                            @endif
                        </div>

                        <!-- Details Row -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs bg-white p-3 rounded-lg border border-gray-100">
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase font-bold">Keterangan / Spesifikasi:</span>
                                @if($isVehicle)
                                    <span class="text-gray-800 font-semibold">{{ $collateral->vehicle_brand }} {{ $collateral->vehicle_model }}</span>
                                    @if($collateral->vehicle_type)
                                        <span class="text-purple-700 text-[11px] font-bold block">Jenis: {{ $collateral->vehicle_type }}</span>
                                    @endif
                                    <span class="text-gray-500 block">Plat: {{ $collateral->vehicle_plate_number ?: '-' }} | Thn: {{ $collateral->vehicle_year ?: '-' }}</span>
                                    @if($collateral->vehicle_ownership_status || $collateral->vehicle_current_user)
                                        <span class="text-gray-600 text-[11px] block">Kepemilikan: {{ $collateral->vehicle_ownership_status ?: '-' }} | Pengguna: {{ $collateral->vehicle_current_user ?: '-' }}</span>
                                    @endif
                                    @if($collateral->owner_address)
                                        <span class="text-gray-500 text-[11px] block mt-0.5"><strong class="text-gray-600">Alamat Pemilik:</strong> {{ Str::limit($collateral->owner_address, 60) }}</span>
                                    @endif
                                    @if($collateral->collateral_condition)
                                        <span class="text-purple-700 text-[11px] block mt-0.5"><strong class="text-gray-600">Kondisi:</strong> {{ Str::limit($collateral->collateral_condition, 60) }}</span>
                                    @endif
                                @else
                                    <span class="text-gray-800 font-semibold">{{ Str::limit($collateral->property_address ?: $collateral->location_address, 40) }}</span>
                                    <span class="text-gray-500 block">Luas Tanah: {{ $collateral->property_surface_area ? $collateral->property_surface_area.' m²' : '-' }}</span>
                                    @if($collateral->owner_address)
                                        <span class="text-gray-500 text-[11px] block mt-0.5"><strong class="text-gray-600">Alamat Pemilik:</strong> {{ Str::limit($collateral->owner_address, 60) }}</span>
                                    @endif
                                    @if($collateral->collateral_condition)
                                        <span class="text-blue-700 text-[11px] block mt-0.5"><strong class="text-gray-600">Kondisi:</strong> {{ Str::limit($collateral->collateral_condition, 60) }}</span>
                                    @endif
                                @endif
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase font-bold">Data Survei Asli:</span>
                                <span class="text-gray-700">Taksasi Survei: <strong>Rp {{ number_format($collateral->market_value, 0, ',', '.') }}</strong></span>
                                <span class="text-gray-500 block text-[11px]">Disurvei oleh: {{ $collateral->surveyor?->name ?? 'Petugas' }} ({{ $collateral->survey_date?->format('d/m/Y') }})</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[10px] uppercase font-bold">Foto Agunan:</span>
                                @if($collateral->photos->isNotEmpty())
                                    <div class="flex items-center gap-1.5 mt-1 overflow-x-auto">
                                        @foreach($collateral->photos->take(3) as $photo)
                                            @php
                                                $photoFilename = basename($photo->path);
                                                $photoThumb = $photo->thumbnail_path ? basename($photo->thumbnail_path) : $photoFilename;
                                            @endphp
                                            <a href="{{ route('media.collaterals', [$collateral->id, $photoFilename]) }}" target="_blank" class="block w-9 h-9 rounded border border-gray-200 overflow-hidden shrink-0">
                                                <img src="{{ route('media.collaterals', [$collateral->id, $photoThumb]) }}" class="w-full h-full object-cover">
                                            </a>
                                        @endforeach
                                        @if($collateral->photos->count() > 3)
                                            <span class="text-[10px] text-gray-400">+{{ $collateral->photos->count() - 3 }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-gray-400 italic text-[11px]">Belum ada foto</span>
                                @endif
                            </div>
                        </div>

                        <!-- Valuation Controls -->
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pt-2 border-t border-gray-200/60">
                            <div class="flex items-center gap-3">
                                <label class="text-xs font-bold text-gray-700 whitespace-nowrap">
                                    Nilai Pasar Evaluasi:
                                </label>
                                @if($isReadOnly)
                                    <span class="font-mono font-bold text-gray-900 text-sm">
                                        Rp {{ number_format($curPivotMv, 0, ',', '.') }}
                                    </span>
                                @else
                                    <div class="relative w-44">
                                        <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-xs text-gray-500 pointer-events-none">Rp</span>
                                        <input type="text"
                                            inputmode="numeric"
                                            x-data="moneyInput($wire, null, {
                                                initial: {{ (int)$curPivotMv }},
                                                setter: (val) => $wire.updateMarketValue({{ $collateral->id }}, val)
                                            })"
                                            x-model="display"
                                            @input="update($event)"
                                            @blur="flush()"
                                            @focus="if (display === '0' || !display) $el.select()"
                                            class="w-full text-xs font-mono font-bold rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500 pl-8 pr-2 py-1.5 bg-white text-right"
                                            placeholder="0">
                                    </div>
                                @endif
                            </div>

                            <div class="flex items-center gap-4 text-xs">
                                <div>
                                    <span class="text-gray-500 text-[11px]">Rasio Likuidasi Bank:</span>
                                    <span class="font-bold text-gray-800 ml-1">{{ $collateral->liquidation_ratio !== null ? $collateral->liquidation_ratio . '%' : ($isVehicle ? '50% (Kendaraan)' : '80% (Sertifikat)') }}</span>
                                </div>
                                <div class="bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200">
                                    <span class="text-gray-600 text-[11px]">Nilai Bank (Taksasi):</span>
                                    <strong class="font-mono text-sm text-blue-900 ml-1">Rp {{ number_format($curPivotBv, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Summary Bar (Collateral Coverage vs Loan) -->
    <div class="bg-gradient-to-r from-slate-900 to-blue-950 text-white rounded-2xl p-6 shadow-md">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 items-center">
            <div>
                <span class="text-xs text-blue-300 block font-medium">Plafond Permohonan Pinjaman</span>
                <span class="text-base md:text-xl font-black font-mono">
                    Rp {{ number_format($loanAmount, 0, ',', '.') }}
                </span>
            </div>
            <div>
                <span class="text-xs text-blue-300 block font-medium">Total Nilai Pasar Agunan</span>
                <span class="text-base md:text-xl font-bold font-mono text-amber-300">
                    Rp {{ number_format($totalMarketValue, 0, ',', '.') }}
                </span>
            </div>
            <div>
                <span class="text-xs text-blue-300 block font-medium">Total Nilai Bank (Taksasi)</span>
                <span class="text-base md:text-xl font-black font-mono text-emerald-300">
                    Rp {{ number_format($totalBankValue, 0, ',', '.') }}
                </span>
            </div>
            <div class="flex flex-col items-start md:items-end">
                <span class="text-xs text-blue-300 block font-medium">Coverage Ratio Agunan</span>
                <div class="flex items-center gap-2 mt-0.5">
                    <span class="text-xl md:text-2xl font-black font-mono {{ $coverageRatio >= 100 ? 'text-emerald-400' : 'text-amber-400' }}">
                        {{ number_format($coverageRatio, 1) }}%
                    </span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $coverageRatio >= 100 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-amber-500/20 text-amber-300 border border-amber-500/40' }}">
                        {{ $coverageRatio >= 100 ? 'Memenuhi' : 'Kurang' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Save & Advance Action Button -->
    <div class="flex justify-end gap-3 pt-2">
        <button type="button"
            wire:click="saveAndComplete"
            @if($isReadOnly) disabled @endif
            class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-bold shadow-md transition-all flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
            <span>Simpan &amp; Lanjut ke Scoring</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </button>
    </div>
</div>
