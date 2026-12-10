<div class="w-full p-8 bg-white/40 backdrop-blur-md rounded-xl border border-white/50 shadow-xl mt-8 mb-8">
    <div class="flex items-center justify-between pb-6 border-b border-gray-200">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">
                {{ $isEdit ? 'Edit Survei Agunan' : 'Survei Agunan Baru' }}
            </h1>
            <p class="text-sm text-gray-600 mt-1">Formulir survei agunan lapangan independen oleh Account Officer.</p>
        </div>
        <a href="{{ route('v2.collaterals.index') }}"
            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-all shadow-sm">
            Kembali ke Daftar
        </a>
    </div>

    @if (session()->has('photo_success'))
        <div class="p-4 mt-4 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200" role="alert">
            {{ session('photo_success') }}
        </div>
    @endif

    <form wire:submit="save" class="mt-6 space-y-8">
        <!-- 1. Tipe Agunan & Data Pemilik -->
        <div class="bg-white/60 p-6 rounded-xl border border-white/80 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <span class="w-7 h-7 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center text-sm font-bold">1</span>
                Informasi Kepemilikan & Tipe Agunan
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Tipe Agunan *</label>
                    <select wire:model.live="type"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="certificate">Sertifikat (Tanah / Bangunan)</option>
                        <option value="vehicle">Kendaraan Bermotor (BPKB)</option>
                        <option value="deposit">Bilyet Deposito</option>
                    </select>
                    @error('type') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Pemilik Agunan *</label>
                    <input type="text" wire:model="owner_name"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Nama sesuai sertifikat / BPKB">
                    @error('owner_name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">No. KTP Pemilik</label>
                    <input type="text" wire:model="owner_ktp"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        placeholder="16 digit NIK pemilik">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">No. Telepon Pemilik Agunan *</label>
                    <input type="text" wire:model="owner_phone"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Contoh: 081234567890">
                    @error('owner_phone') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat Pemilik Agunan *</label>
                    <textarea wire:model="owner_address" rows="2"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Alamat lengkap tempat tinggal pemilik agunan"></textarea>
                    @error('owner_address') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-2">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Jenis Bukti Hak</label>
                    <select wire:model.live="proof_type"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Pilih Bukti Hak</option>
                        <option value="SHM">SHM (Sertifikat Hak Milik)</option>
                        <option value="Sertifikat Elektronik">Sertifikat Elektronik</option>
                        <option value="SHGB">SHGB (Hak Guna Bangunan)</option>
                        <option value="AJB">AJB / Letter C</option>
                        <option value="BPKB">BPKB</option>
                        <option value="Bilyet Deposito">Bilyet Deposito</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nomor Bukti Hak</label>
                    <input type="text" wire:model="proof_number"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        placeholder="{{ $proof_type === 'Sertifikat Elektronik' ? 'No. NIB' : 'Nomor sertifikat / BPKB' }}">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nomor Surat Ukur / Dokumen 2</label>
                    <input type="text" wire:model="proof_number_2"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Nomor surat ukur (jika ada)">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Terbit Bukti Hak</label>
                    <input type="date" wire:model="proof_date"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
        </div>

        <!-- 2. Nilai Taksasi Agunan (Auto Bank Value with editable ratio) -->
        <div class="bg-white/60 p-6 rounded-xl border border-white/80 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <span class="w-7 h-7 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center text-sm font-bold">2</span>
                Nilai Taksasi Pasar & Taksasi Bank
            </h2>
            <p class="text-xs text-gray-500">
                Nilai taksasi bank dihitung otomatis berdasarkan rasio standar BPR: <strong>80% untuk Sertifikat</strong> dan <strong>50% untuk Kendaraan</strong>. Anda dapat menyesuaikan rasio secara manual jika diperlukan.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nilai Pasar (Market Value) *</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-500 text-sm font-bold">Rp</span>
                        <input type="number" wire:model.live.debounce.300ms="market_value"
                            class="w-full pl-10 p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-bold"
                            placeholder="0">
                    </div>
                    @error('market_value') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">
                        Rasio Taksasi (%)
                    </label>
                    <div class="relative">
                        <input type="number" step="0.1" wire:model.live.debounce.300ms="liquidation_ratio"
                            class="w-full pr-8 p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-semibold"
                            placeholder="{{ $type === 'certificate' ? '80' : ($type === 'vehicle' ? '50' : '100') }}">
                        <span class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-gray-400 text-xs font-bold">%</span>
                    </div>
                    <span class="text-[11px] text-gray-400">Default: {{ $type === 'certificate' ? '80%' : ($type === 'vehicle' ? '50%' : '100%') }}</span>
                    @error('liquidation_ratio') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nilai Taksasi Bank (Auto)</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-blue-700 text-sm font-bold">Rp</span>
                        <input type="text" readonly
                            value="{{ number_format((float)$bank_value, 0, ',', '.') }}"
                            class="w-full pl-10 p-2.5 text-sm bg-gray-100 border border-gray-300 rounded-lg text-blue-800 font-extrabold cursor-not-allowed">
                    </div>
                </div>

                <div class="md:col-span-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Survei *</label>
                    <input type="date" wire:model="survey_date"
                        class="w-full md:w-1/3 p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    @error('survey_date') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- 3. Detail Khusus (Sertifikat / Kendaraan) -->
        @if($type === 'certificate')
            <div class="bg-white/60 p-6 rounded-xl border border-white/80 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <span class="w-7 h-7 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center text-sm font-bold">3</span>
                    Spesifikasi Fisik Properti & Tanah
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat Lengkap Properti</label>
                        <input type="text" wire:model="property_address"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Alamat lokasi tanah / bangunan">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Peruntukan Tanah</label>
                        <input type="text" wire:model="peruntukan_tanah"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Perumahan / Pertanian / Usaha">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Luas Tanah (m²)</label>
                        <input type="number" step="0.01" wire:model="property_surface_area"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="0">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Luas Bangunan (m²)</label>
                        <input type="number" step="0.01" wire:model="property_building_area"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="0">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Lebar Jalan (m)</label>
                        <input type="number" step="0.01" wire:model="lebar_jalan"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="0">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Kondisi Bangunan</label>
                        <input type="text" wire:model="kondisi_bangunan"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Baik / Cukup / Renovasi">
                    </div>
                </div>

                <!-- Batas-Batas Tanah -->
                <div class="bg-gray-50/80 p-4 rounded-lg border border-gray-200">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Batas-Batas Tanah & Bangunan</label>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Batas Utara</label>
                            <input type="text" wire:model="batas_utara"
                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Contoh: Rumah Bpk Ahmad / Jalan">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Batas Selatan</label>
                            <input type="text" wire:model="batas_selatan"
                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Contoh: Saluran Air / Tanah Kas Desa">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Batas Timur</label>
                            <input type="text" wire:model="batas_timur"
                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Contoh: Kebun Ibu Siti">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Batas Barat</label>
                            <input type="text" wire:model="batas_barat"
                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Contoh: Gang / Jalan Desa">
                        </div>
                    </div>
                </div>

                <!-- Deskripsi Kondisi Agunan Properti -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Kondisi Agunan Properti</label>
                    <textarea wire:model="collateral_condition" rows="3"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Deskripsikan kondisi fisik tanah, bangunan, lingkungan sekitar, akses jalan, potensi banjir, dsb..."></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Kelurahan / Desa</label>
                        <input type="text" wire:model="village"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Kecamatan</label>
                        <input type="text" wire:model="district"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Kota / Kabupaten</label>
                        <input type="text" wire:model="regency"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>
        @elseif($type === 'vehicle')
            <div class="bg-white/60 p-6 rounded-xl border border-white/80 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <span class="w-7 h-7 bg-amber-100 text-amber-600 rounded-lg flex items-center justify-center text-sm font-bold">3</span>
                    Spesifikasi Kendaraan Bermotor
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Jenis Kendaraan *</label>
                        <input type="text" wire:model="vehicle_type"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-semibold"
                            placeholder="Sepeda Motor / Mobil / Truk">
                        @error('vehicle_type') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Status Kepemilikan Agunan *</label>
                        <input type="text" wire:model="vehicle_ownership_status"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Milik Sendiri / Atas Nama Orang Lain">
                        @error('vehicle_ownership_status') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Pengguna Saat Ini *</label>
                        <input type="text" wire:model="vehicle_current_user"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Pemohon Sendiri / Istri / Anak / Usaha">
                        @error('vehicle_current_user') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Nomor Polisi (Plat)</label>
                        <input type="text" wire:model="vehicle_plate_number"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 uppercase font-mono"
                            placeholder="Contoh: S 1234 AB">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Merk / Brand</label>
                        <input type="text" wire:model="vehicle_brand"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Toyota / Honda">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Tipe / Model</label>
                        <input type="text" wire:model="vehicle_model"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Avanza / Vario 125">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Tahun Pembuatan</label>
                        <input type="text" wire:model="vehicle_year"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            placeholder="2020">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Warna</label>
                        <input type="text" wire:model="vehicle_color"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Kapasitas Mesin (CC)</label>
                        <input type="number" wire:model="vehicle_cc"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Nomor Rangka</label>
                        <input type="text" wire:model="vehicle_frame_number"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-mono">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Nomor Mesin</label>
                        <input type="text" wire:model="vehicle_engine_number"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-mono">
                    </div>
                </div>

                <!-- Deskripsi Kondisi Agunan Kendaraan -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Kondisi Kendaraan (BPKB)</label>
                    <textarea wire:model="collateral_condition" rows="3"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Deskripsikan kondisi fisik kendaraan, bodi, mesin, pajak STNK, kelayakan jalan, dsb..."></textarea>
                </div>
            </div>
        @endif

        <!-- 4. Foto Dokumentasi Survei -->
        <div class="bg-white/60 p-6 rounded-xl border border-white/80 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <span class="w-7 h-7 bg-purple-100 text-purple-600 rounded-lg flex items-center justify-center text-sm font-bold">4</span>
                Foto Dokumentasi Survei Lapangan
            </h2>
            <p class="text-xs text-gray-500">
                Unggah foto fisik agunan, dokumen bukti hak, dan titik lokasi. Disimpan di disk privat dengan thumbnail otomatis.
            </p>

            @if(!empty($existingPhotos))
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700">Foto Tersimpan</label>
                    <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
                        @foreach($existingPhotos as $ep)
                            @php
                                $thumbFilename = basename($ep['thumbnail_path'] ?: $ep['path']);
                                $photoUrl = route('media.collaterals', ['collateral' => $ep['collateral_v2_id'], 'filename' => $thumbFilename]);
                            @endphp
                            <div class="relative group border border-gray-200 rounded-lg overflow-hidden shadow-sm bg-white">
                                <img src="{{ $photoUrl }}" class="w-full h-24 object-cover" alt="Foto">
                                <button type="button" wire:click="deletePhoto({{ $ep['id'] }})"
                                    wire:confirm="Hapus foto ini?"
                                    class="absolute top-1 right-1 p-1 bg-red-600 text-white rounded-md opacity-80 hover:opacity-100 transition-opacity">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Unggah Foto Baru (Bisa pilih beberapa sekaligus)</label>
                <input type="file" wire:model="photos" multiple accept="image/*"
                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                @error('photos.*') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <!-- Preview new uploads -->
            @if ($photos)
                <div class="pt-2">
                    <span class="text-xs font-semibold text-gray-500">Preview Unggahan:</span>
                    <div class="grid grid-cols-2 md:grid-cols-6 gap-3 mt-2">
                        @foreach ($photos as $photo)
                            <div class="border border-gray-200 rounded-lg overflow-hidden shadow-sm">
                                <img src="{{ $photo->temporaryUrl() }}" class="w-full h-24 object-cover">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- 5. Catatan Tambahan -->
        <div class="bg-white/60 p-6 rounded-xl border border-white/80 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <span class="w-7 h-7 bg-gray-100 text-gray-600 rounded-lg flex items-center justify-center text-sm font-bold">5</span>
                Catatan Lapangan & Kesimpulan Surveyor
            </h2>

            <div>
                <textarea wire:model="notes" rows="3"
                    class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                    placeholder="Catatan akses jalan, kondisi lingkungan, potensi marketabilitas agunan..."></textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4">
            <a href="{{ route('v2.collaterals.index') }}"
                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-all shadow-sm">
                Batal
            </a>
            <button type="submit"
                class="px-6 py-2.5 text-sm font-medium text-white bg-blue-700 rounded-lg hover:bg-blue-800 focus:ring-4 focus:ring-blue-300 transition-all shadow-lg hover:shadow-blue-500/30">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Survei Agunan' }}
            </button>
        </div>
    </form>
</div>
