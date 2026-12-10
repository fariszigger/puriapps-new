<div class="bg-white/80 backdrop-blur-md rounded-xl p-6 border border-gray-200/80 shadow-sm">
    @if (session()->has('stage_success'))
        <div
            class="p-4 mb-6 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200 flex items-center gap-2">
            <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                    clip-rule="evenodd" />
            </svg>
            {{ session('stage_success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 mb-6 text-sm text-red-800 rounded-lg bg-red-100 border border-red-200">
            <div class="font-bold mb-1">Terdapat kesalahan pengisian:</div>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($evaluation->renewed_from_id)
        <div
            class="p-4 mb-6 text-sm text-blue-900 rounded-xl bg-blue-50 border border-blue-200 flex items-start gap-3 shadow-sm">
            <span class="text-xl">📋</span>
            <div>
                <div class="font-bold text-blue-950">Evaluasi Perpanjangan</div>
                <p class="text-blue-800 mt-0.5">
                    Data disalin dari evaluasi sebelumnya
                    ({{ $evaluation->renewedFrom?->evaluation_date?->format('M Y') ?? 'sebelumnya' }}). Periksa dan perbarui
                    sebelum melanjutkan.
                </p>
            </div>
        </div>
    @endif

    <form wire:submit.prevent="save" class="space-y-8">
        @php
            $sectionNum = 1;
        @endphp
        <!-- 1. Customer Summary Card -->
        <div class="bg-blue-50/60 border border-blue-200/80 rounded-xl p-5">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <span
                        class="text-xs font-semibold uppercase tracking-wider text-blue-700 bg-blue-100 px-2 py-0.5 rounded">Data
                        Nasabah</span>
                    <h3 class="text-xl font-bold text-gray-900 mt-1">{{ $evaluation->customer?->name }}</h3>
                    <p class="text-sm text-gray-600">No. Identitas (KTP): <span
                            class="font-semibold text-gray-800">{{ $evaluation->customer?->identity_number }}</span> |
                        No. HP: {{ $evaluation->customer?->phone_number ?: '-' }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $customer_address ?: $evaluation->customer?->address }},
                        {{ $customer_district ?: $evaluation->customer?->district }},
                        {{ $customer_regency ?: $evaluation->customer?->regency }}
                    </p>
                </div>
                <div class="text-right text-xs text-gray-600 bg-white/70 p-3 rounded-lg border border-blue-100">
                    <p>Nama AO: <span class="font-bold text-gray-900">{{ $evaluation->user?->name }}</span></p>
                    <p>No. Pengajuan: <span
                            class="font-mono font-medium text-blue-800">{{ $evaluation->application_id }}</span></p>
                </div>
            </div>
        </div>

        <!-- Alamat & Lokasi Rumah Tinggal Debitur (Dapat Diperbarui Langsung Tanpa Membuka Data Nasabah) -->
        <div x-data="customerHouseMapHandler()"
            class="p-6 bg-gradient-to-br from-blue-50/40 via-white to-blue-50/20 border border-blue-200/80 rounded-2xl shadow-xs space-y-6">
            <div
                class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 border-b border-blue-100 pb-3">
                <div>
                    <h4 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <span
                            class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">🏠</span>
                        Alamat &amp; Lokasi Rumah Tinggal Debitur
                    </h4>
                    <p class="text-xs text-blue-800 mt-0.5">
                        Data tempat tinggal debitur. Petugas dapat memperbarui alamat, administratif, dan titik
                        koordinat rumah langsung di sini tanpa perlu membuka menu data nasabah.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Interactive Map Area (7 Cols) -->
                <div class="lg:col-span-7 space-y-3">
                    <!-- Location Search Input -->
                    <div class="relative z-[1050]" @click.outside="showSearchResults = false">
                        <div class="relative flex items-center">
                            <div
                                class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input type="text" x-model="searchQuery" @input="onSearchInput($event)"
                                @keydown.enter.prevent="searchLocation()" @keydown.escape="showSearchResults = false"
                                @focus="if(searchResults.length > 0) showSearchResults = true"
                                placeholder="🔍 Cari nama lokasi / jalan / kelurahan rumah..."
                                class="w-full pl-9 pr-28 py-2 text-xs bg-white border border-gray-300 rounded-xl shadow-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 placeholder-gray-400 text-gray-800">

                            <div class="absolute inset-y-0 right-0 pr-1.5 flex items-center gap-1">
                                <button x-show="searchQuery" @click="clearSearch()" type="button"
                                    class="p-1 text-gray-400 hover:text-gray-600 rounded-full hover:bg-gray-100"
                                    title="Bersihkan">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                                <button type="button" @click="searchLocation()" :disabled="isSearching"
                                    class="px-2.5 py-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded-lg text-[11px] font-semibold flex items-center gap-1 shadow-xs transition-all">
                                    <span x-show="!isSearching">Cari</span>
                                    <span x-show="isSearching" class="animate-spin text-[10px]">⌛</span>
                                </button>
                                @if(!$isReadOnly)
                                    <button type="button" @click="getGPSLocation()" :disabled="isLocating"
                                        class="w-7 h-7 flex items-center justify-center bg-blue-50 hover:bg-blue-100 active:scale-95 text-blue-700 border border-blue-200 rounded-lg text-xs shadow-xs transition-all disabled:opacity-50"
                                        title="Baca Lokasi GPS Rumah Saat Ini">
                                        <span x-show="!isLocating">📍</span>
                                        <span x-show="isLocating" class="animate-spin text-[10px]">⌛</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Search Results Dropdown -->
                        <div x-show="showSearchResults && (isSearching || searchResults.length > 0 || searchError)"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 transform -translate-y-2"
                            x-transition:enter-end="opacity-100 transform translate-y-0"
                            class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl max-h-64 overflow-y-auto divide-y divide-gray-100 z-[1060]">
                            <!-- Loading indicator -->
                            <div x-show="isSearching"
                                class="px-4 py-3 flex items-center justify-center gap-2 text-xs text-blue-600 bg-blue-50/60">
                                <svg class="w-4 h-4 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                    </path>
                                </svg>
                                <span class="font-medium">Mencari rekomendasi lokasi...</span>
                            </div>
                            <template x-if="!isSearching">
                                <div>
                                    <template x-for="(item, index) in searchResults" :key="index">
                                        <button type="button" @click="selectSearchResult(item)"
                                            class="w-full px-3.5 py-2.5 text-left hover:bg-blue-50/80 transition-colors flex items-start gap-2.5 group">
                                            <span
                                                class="text-blue-600 text-sm mt-0.5 group-hover:scale-110 transition-transform">📍</span>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs font-semibold text-gray-900 truncate"
                                                    x-text="item.display_name.split(',')[0]"></p>
                                                <p class="text-[11px] text-gray-500 line-clamp-1"
                                                    x-text="item.display_name"></p>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </template>
                            <div x-show="!isSearching && searchError && searchResults.length === 0"
                                class="px-4 py-3 text-xs text-gray-500 text-center italic bg-gray-50/50"
                                x-text="searchError"></div>
                        </div>
                    </div>

                    <div class="relative w-full rounded-xl overflow-hidden border border-gray-300 shadow-inner">
                        <div id="customer-house-map" wire:ignore class="w-full h-96"></div>

                        <!-- Map Floating Controls Info -->
                        <div
                            class="absolute bottom-3 left-3 z-10 bg-white/95 backdrop-blur-sm px-3 py-1.5 rounded-lg border border-gray-200 shadow-sm text-[11px] text-gray-700 flex items-center gap-2 pointer-events-none select-none">
                            <span>📍 Klik peta atau geser pin untuk menentukan titik rumah tinggal</span>
                        </div>
                    </div>

                    <!-- Pinpoint Status & Action Bar -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 p-3 bg-blue-50/70 border border-blue-200/80 rounded-xl text-xs text-blue-900">
                        <div class="flex items-center gap-2">
                            <span
                                class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-bold">📌</span>
                            <div>
                                <span class="font-bold">Status Pinpoint:</span>
                                <span class="text-blue-800 font-mono text-[11px]" x-show="hasMarker"
                                    x-text="'(' + currentLatDisplay + ', ' + currentLngDisplay + ')'"></span>
                                <span class="text-blue-800 text-[11px]" x-show="!hasMarker">Belum ditentukan (klik pada
                                    peta atau gunakan GPS)</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <template x-if="hasMarker">
                                <button type="button" @click="centerOnMarker()"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white border border-blue-300 text-blue-700 hover:bg-blue-50 rounded-lg text-xs font-semibold shadow-xs transition-all">
                                    🎯 Pusatkan ke Pin
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Geolocation Details & Address Fields (5 Cols) -->
                <div class="lg:col-span-5 space-y-4">
                    <!-- Coordinates Inputs -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Latitude Rumah</label>
                            <input type="text" wire:model.live.debounce.500ms="customer_latitude" id="customer_latitude"
                                @disabled($isReadOnly) placeholder="-7.472613"
                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono text-gray-800 focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Longitude Rumah</label>
                            <input type="text" wire:model.live.debounce.500ms="customer_longitude"
                                id="customer_longitude" @disabled($isReadOnly) placeholder="112.438171"
                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono text-gray-800 focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                        </div>
                    </div>

                    <!-- Distance Calculation Badge -->
                    <div
                        class="p-3 rounded-xl border {{ ($customer_path_distance ?? 0) <= 12 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : (($customer_path_distance ?? 0) <= 40 ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-red-50 border-red-200 text-red-900') }}">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold">Jarak Rumah dari
                                {{ $office_branch ?: 'Kantor Pusat' }}:</span>
                            <span
                                class="text-sm font-extrabold">{{ $customer_path_distance ? $customer_path_distance . ' km' : 'Belum dihitung' }}</span>
                        </div>
                        <span class="text-[11px] block mt-0.5 opacity-85">
                            @if(($customer_path_distance ?? 0) <= 12)
                                ✓ Jarak Aman Operasional (&lt; 12 km)
                            @elseif(($customer_path_distance ?? 0) <= 40)
                                ⚠️ Jarak Cukup Jauh (12 - 40 km)
                            @else
                                🚨 Jarak Jauh / Berisiko (&gt; 40 km)
                            @endif
                        </span>
                    </div>

                    <!-- Alamat Lengkap Jalan / Rumah -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Alamat Lengkap Rumah (Jalan / RT /
                            RW / No. Rumah)</label>
                        <textarea wire:model="customer_address" id="customer_address" rows="2" @disabled($isReadOnly)
                            placeholder="Contoh: Jl. Merdeka No. 45 RT 02 RW 03"
                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100"></textarea>
                    </div>

                    <!-- Reverse Geocoded Administrative Address -->
                    <div class="space-y-3 pt-1 border-t border-gray-200">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-0.5">Desa / Kelurahan</label>
                            <input type="text" wire:model="customer_village" id="customer_village"
                                @disabled($isReadOnly) placeholder="Nama Desa / Kelurahan"
                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-0.5">Kecamatan</label>
                            <input type="text" wire:model="customer_district" id="customer_district"
                                @disabled($isReadOnly) placeholder="Nama Kecamatan"
                                class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-0.5">Kabupaten / Kota</label>
                                <input type="text" wire:model="customer_regency" id="customer_regency"
                                    @disabled($isReadOnly) placeholder="Kabupaten / Kota"
                                    class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-0.5">Provinsi</label>
                                <input type="text" wire:model="customer_province" id="customer_province"
                                    @disabled($isReadOnly) placeholder="Provinsi"
                                    class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                            </div>
                        </div>
                    </div>

                    <!-- Direct Maps Link -->
                    @if($customer_latitude && $customer_longitude)
                        <div class="pt-2">
                            <a href="https://www.google.com/maps/search/?api=1&query={{ $customer_latitude }},{{ $customer_longitude }}"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 hover:text-blue-900 hover:underline">
                                <span>🌐 Buka Koordinat Rumah di Google Maps ↗</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- 2. Parameter Pinjaman Dimohon -->
        <div>
            <h4 class="text-lg font-semibold text-gray-900 border-b border-gray-200 pb-2 mb-4 flex items-center gap-2">
                <span
                    class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                Permohonan Pinjaman
            </h4>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Evaluasi <span
                            class="text-red-500">*</span></label>
                    <input type="date" wire:model="evaluation_date" @disabled($isReadOnly)
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Skema Pinjaman <span
                            class="text-red-500">*</span></label>
                    <select wire:model.live="loan_scheme" @disabled($isReadOnly)
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                        <option value="Modal Kerja">Modal Kerja</option>
                        <option value="Investasi">Investasi</option>
                        <option value="Konsumsi">Konsumsi</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Pinjaman <span
                            class="text-red-500">*</span></label>
                    <select wire:model.live="loan_type" @disabled($isReadOnly)
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                        <option value="Pinjaman Angsuran">Pinjaman Angsuran</option>
                        <option value="Pinjaman Musiman">Pinjaman Musiman</option>
                        <option value="Pinjaman Anuitas">Pinjaman Anuitas</option>
                    </select>
                </div>

                @if($loan_scheme === 'Investasi')
                    <div class="md:col-span-3 p-5 bg-gradient-to-br from-blue-50/80 via-indigo-50/40 to-white border border-blue-200/90 rounded-2xl shadow-xs space-y-4"
                        x-data="{
                            get costVal() {
                                let raw = $wire.investment_plan_cost;
                                if (raw === null || raw === undefined) return 0;
                                let clean = String(raw).replace(/\D/g, '');
                                return clean ? parseInt(clean, 10) : 0;
                            },
                            get availVal() {
                                let raw = $wire.investment_available_funds;
                                if (raw === null || raw === undefined) return 0;
                                let clean = String(raw).replace(/\D/g, '');
                                return clean ? parseInt(clean, 10) : 0;
                            },
                            get neededVal() {
                                return Math.max(0, this.costVal - this.availVal);
                            },
                            formatIdr(val) {
                                return new Intl.NumberFormat('id-ID').format(val || 0);
                            }
                        }">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-blue-100 pb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-blue-600 text-white shadow-xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </span>
                                <div>
                                    <h5 class="text-sm font-bold text-gray-900">Perhitungan Kebutuhan Pinjaman Investasi</h5>
                                    <p class="text-xs text-blue-700">Rincian rencana biaya, dana tersedia, dan kalkulasi dana yang dibutuhkan</p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                💼 Skema Investasi
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <!-- 1. Rencana Biaya yang Dibutuhkan -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Rencana Biaya yang Dibutuhkan (Rp) <span class="text-red-500">*</span>
                                </label>
                                <input type="text" inputmode="numeric"
                                    x-data="moneyInput($wire, 'investment_plan_cost', { allowZero: false })"
                                    x-model="display" @input="update($event)" @blur="flush()"
                                    @focus="if (display === '0' || !display) $el.select()"
                                    @disabled($isReadOnly)
                                    placeholder="0"
                                    class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-semibold text-gray-900 shadow-2xs">
                                <p class="text-[11px] text-gray-500 mt-1">Total estimasi biaya investasi / pengadaan aset</p>
                            </div>

                            <!-- 2. Dana yang Tersedia Saat Ini -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Dana yang Tersedia Saat Ini (Rp) <span class="text-red-500">*</span>
                                </label>
                                <input type="text" inputmode="numeric"
                                    x-data="moneyInput($wire, 'investment_available_funds', { allowZero: true })"
                                    x-model="display" @input="update($event)" @blur="flush()"
                                    @focus="if (display === '0' || !display) $el.select()"
                                    @disabled($isReadOnly)
                                    placeholder="0"
                                    class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-semibold text-gray-900 shadow-2xs">
                                <p class="text-[11px] text-gray-500 mt-1">Modal sendiri / dana tunai yang telah disiapkan</p>
                            </div>

                            <!-- 3. Dana yang Dibutuhkan (Calculation) -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Dana yang Dibutuhkan (Rp) <span class="text-[11px] font-normal text-blue-700">(Hasil Perhitungan)</span>
                                </label>
                                <div class="relative">
                                    <div class="w-full p-2.5 text-sm bg-blue-100/70 border border-blue-300 rounded-lg text-blue-950 font-bold flex items-center justify-between">
                                        <span x-text="'Rp ' + formatIdr(neededVal)"></span>
                                        <span class="text-[10px] uppercase font-bold tracking-wider text-blue-700 bg-white/80 px-2 py-0.5 rounded border border-blue-200">
                                            Kebutuhan Dana
                                        </span>
                                    </div>
                                </div>
                                <p class="text-[11px] text-blue-800 font-medium mt-1 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Rencana Biaya - Dana Tersedia (Otomatis mengisi Plafon Pinjaman)</span>
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Plafon Pinjaman Dimohon (Rp) <span
                            class="text-red-500">*</span></label>
                    <div>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'loan_amount')"
                            x-model="display" @input="update($event)" @blur="flush()"
                            @focus="if (display === '0' || !display) $el.select()" @disabled($isReadOnly)
                            placeholder="0"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-semibold text-gray-900">
                    </div>
                    @if($loan_scheme === 'Investasi')
                        <p class="text-[11px] text-blue-700 mt-1">Disesuaikan otomatis dari Dana yang Dibutuhkan</p>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jangka Waktu (Bulan) <span
                            class="text-red-500">*</span></label>
                    <input type="number" wire:model.live.debounce.300ms="loan_term_months" @disabled($isReadOnly)
                        min="0" placeholder="0"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-semibold text-gray-900">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Suku Bunga (% per tahun) <span
                            class="text-red-500">*</span></label>
                    <input type="number" step="0.01" wire:model.live.debounce.300ms="loan_interest_rate"
                        @disabled($isReadOnly) min="0" placeholder="0"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-semibold text-gray-900">
                </div>

                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tujuan Penggunaan Pinjaman <span
                            class="text-red-500">*</span></label>
                    <input type="text" wire:model="loan_purpose" @disabled($isReadOnly)
                        placeholder="Contoh: Tambahan modal kerja perdagangan sembako"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                </div>

                @if($loan_type === 'Pinjaman Musiman')
                    <div class="md:col-span-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sumber Pembayaran Pinjaman Musiman <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="seasonal_loan_repayment_source" @disabled($isReadOnly)
                            placeholder="Contoh: Hasil panen padi musim gadu / panen raya"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                    </div>
                @endif
            </div>

            <!-- Installment Calculations Card -->
            <div
                class="mt-6 bg-gradient-to-r from-blue-700 via-indigo-600 to-blue-800 rounded-2xl p-6 text-white shadow-lg relative overflow-hidden">
                <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-xl pointer-events-none">
                </div>
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 relative z-10">
                    <div class="flex items-center gap-4">
                        <div class="bg-white/20 p-3.5 rounded-2xl backdrop-blur-md shadow-inner">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z">
                                </path>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="text-blue-100 text-xs font-bold uppercase tracking-wider">Estimasi Angsuran
                                    Pinjaman</p>
                                <span
                                    class="bg-blue-900/60 text-blue-200 border border-blue-300/30 text-[10px] font-semibold px-2 py-0.5 rounded-full">
                                    {{ $loan_type ?: 'Pinjaman Angsuran' }}
                                </span>
                            </div>
                            <h3 class="text-3xl font-black tracking-tight mt-1">
                                Rp {{ number_format($installmentCalc['installment'], 0, ',', '.') }}
                                <span class="text-xs font-normal text-blue-200">/ bulan</span>
                            </h3>
                        </div>
                    </div>

                    <div class="w-full md:w-auto grid grid-cols-2 gap-3">
                        <div
                            class="bg-black/20 backdrop-blur-sm border border-white/15 px-4 py-2.5 rounded-xl text-left">
                            <span class="text-[11px] text-blue-200 block font-medium">Angsuran Pokok</span>
                            <span class="text-base font-bold text-white block mt-0.5">
                                Rp {{ number_format($installmentCalc['principal'], 0, ',', '.') }}
                            </span>
                            @if($loan_type === 'Pinjaman Musiman')
                                <span class="text-[10px] text-amber-200 block mt-0.5">*Dilunasi saat jatuh tempo</span>
                            @endif
                        </div>

                        <div
                            class="bg-black/20 backdrop-blur-sm border border-white/15 px-4 py-2.5 rounded-xl text-left">
                            <span class="text-[11px] text-blue-200 block font-medium">Bunga / Bulan</span>
                            <span class="text-base font-bold text-white block mt-0.5">
                                Rp {{ number_format($installmentCalc['interest'], 0, ',', '.') }}
                            </span>
                            <span class="text-[10px] text-blue-200/80 block mt-0.5">{{ $loan_interest_rate }}% per
                                tahun</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Profil & Karakteristik Debitur -->
        <div class="p-6 bg-white border border-gray-200 rounded-2xl shadow-xs space-y-6">
            <div class="border-b border-gray-100 pb-3">
                <h4 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <span
                        class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                    Profil &amp; Karakteristik Debitur
                </h4>
                <p class="text-xs text-gray-500 mt-1">Identifikasi tipe nasabah, status debitur, tanggungan, serta
                    status aktivitas pekerjaan dan usaha.</p>
            </div>

            <!-- Identifikasi Nasabah -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Nasabah <span
                            class="text-red-500">*</span></label>
                    <select wire:model="customer_type" @disabled($isReadOnly)
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                        <option value="Perorangan">Perorangan</option>
                        <option value="Badan Usaha">Badan Usaha</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Debitur <span
                            class="text-red-500">*</span></label>
                    <select wire:model.live="customer_status" @disabled($isReadOnly)
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-semibold text-gray-900">
                        <option value="Nasabah Baru">Nasabah Baru</option>
                        <option value="Nasabah Lama">Nasabah Lama</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Tanggungan (Orang) <span
                            class="text-red-500">*</span></label>
                    <input type="number" wire:model="customer_dependents" @disabled($isReadOnly) min="0"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                </div>
            </div>

            <!-- Status Pekerjaan & Usaha -->
            <div class="p-4 bg-gray-50/80 border border-gray-200/80 rounded-xl space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-semibold text-gray-800">Status Usaha / Wirausaha <span
                                    class="text-red-500">*</span></label>
                            @if($customer_entrepreneurship_status === 'Wirausaha')
                                <span
                                    class="text-[10px] font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full">Aktif
                                    Wirausaha</span>
                            @endif
                        </div>
                        <select wire:model.live="customer_entrepreneurship_status" @disabled($isReadOnly)
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-semibold text-gray-900">
                            <option value="">-- Pilih Status Usaha --</option>
                            <option value="Wirausaha">🏪 Wirausaha / Pemilik Usaha</option>
                            <option value="Bukan Wirausaha">Bukan Wirausaha</option>
                        </select>
                        <p class="text-[11px] text-gray-500 mt-1">Pilih "Wirausaha" jika debitur mengelola usaha
                            perdagangan, manufaktur, jasa, atau pertanian.</p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-semibold text-gray-800">Status Kepegawaian / Karyawan <span
                                    class="text-red-500">*</span></label>
                            @if(!empty($customer_employment_status) && $customer_employment_status !== 'Bukan Karyawan')
                                <span class="text-[10px] font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded-full">Aktif
                                    Karyawan</span>
                            @endif
                        </div>
                        <select wire:model.live="customer_employment_status" @disabled($isReadOnly)
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-semibold text-gray-900">
                            <option value="">-- Pilih Status Kepegawaian --</option>
                            <option value="Bukan Karyawan">Bukan Karyawan</option>
                            <option value="PNS">PNS / ASN</option>
                            <option value="TNI/Polri">TNI / Polri</option>
                            <option value="BUMN">BUMN / BUMD</option>
                            <option value="Swasta">Karyawan Swasta</option>
                        </select>
                        <p class="text-[11px] text-gray-500 mt-1">Pilih status kepegawaian debitur di instansi
                            pemerintah atau perusahaan swasta.</p>
                    </div>
                </div>

                @if($customer_entrepreneurship_status === 'Wirausaha' && !empty($customer_employment_status) && $customer_employment_status !== 'Bukan Karyawan')
                    <div
                        class="p-4 bg-purple-50 border border-purple-200 rounded-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-xs">
                        <div class="flex items-center gap-3">
                            <span class="text-2xl">💼🏪</span>
                            <div>
                                <h5 class="text-sm font-bold text-purple-950">Status Ganda Terdeteksi (Karyawan &amp;
                                    Wirausaha)</h5>
                                <p class="text-xs text-purple-700 mt-0.5">Tentukan sumber penghasilan utama debitur untuk
                                    memprioritaskan kalkulasi analisis kredit &amp; cashflow.</p>
                            </div>
                        </div>
                        <div class="w-full md:w-64">
                            <select wire:model.live="primary_income_source" @disabled($isReadOnly)
                                class="w-full p-2.5 text-xs font-bold bg-white border border-purple-300 rounded-lg focus:ring-purple-500 focus:border-purple-500 text-purple-900">
                                <option value="Usaha">Penghasilan Usaha (Sumber Utama)</option>
                                <option value="Gaji">Gaji Karyawan (Sumber Utama)</option>
                                <option value="Keduanya">Keduanya (Kombinasi Seimbang)</option>
                            </select>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Profil Singkat & Karakteristik Debitur -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Profil Singkat &amp; Karakteristik
                    Debitur</label>
                <textarea wire:model="customer_profile" rows="2" @disabled($isReadOnly)
                    placeholder="Contoh: Debitur mengelola toko grosir sembako sejak tahun 2015, memiliki hubungan baik dengan pemasok dan tinggal di rumah pribadi."
                    class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100"></textarea>
                <p class="text-[11px] text-gray-500 mt-1">Catatan ringkas mengenai latar belakang, karakter, hubungan
                    perbankan, dan kondisi tempat tinggal debitur.</p>
            </div>
        </div>

        <!-- 3. Sektor Ekonomi & Golongan Debitur (OJK) -->
        <div
            class="p-6 bg-gradient-to-br from-slate-50/60 via-white to-blue-50/20 border border-slate-200 rounded-2xl shadow-xs space-y-5">
            <div
                class="border-b border-slate-200/80 pb-3 flex flex-col sm:flex-row justify-between sm:items-center gap-2">
                <div>
                    <h4 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <span
                            class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                        Sektor Ekonomi &amp; Golongan Debitur (OJK)
                    </h4>
                    <p class="text-xs text-gray-500 mt-1">Klasifikasi resmi standar Otoritas Jasa Keuangan (OJK) untuk
                        pelaporan SLIK / SID dan pemetaan portofolio.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span
                        class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 flex items-center gap-1">
                        🏛️ Regulasi OJK / SID
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Sektor Ekonomi (OJK) -->
                <div class="p-4 bg-white border border-gray-200 rounded-xl shadow-2xs">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-semibold text-gray-800">Sektor Ekonomi (OJK) <span
                                class="text-red-500">*</span></label>
                        @if(!empty($economic_sector_code))
                            <span
                                class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-800 font-mono border border-blue-200">
                                Kode: {{ $economic_sector_code }}
                            </span>
                        @endif
                    </div>
                    <select wire:model.live="economic_sector" @disabled($isReadOnly)
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                        <option value="">-- Pilih Sektor Ekonomi --</option>
                        @foreach($economicSectors as $sec)
                            <option value="{{ $sec->name }}">{{ $sec->name }} ({{ $sec->code }})</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-500 mt-2">
                        Tentukan sektor ekonomi sesuai aktivitas usaha atau mata pencaharian utama debitur.
                    </p>
                </div>

                <!-- Golongan Debitur (OJK) -->
                <div class="p-4 bg-white border border-gray-200 rounded-xl shadow-2xs">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-semibold text-gray-800">Golongan Debitur (OJK) <span
                                class="text-red-500">*</span></label>
                        @if(!empty($non_bank_third_party_code))
                            <span
                                class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 text-emerald-800 font-mono border border-emerald-200">
                                Kode: {{ $non_bank_third_party_code }}
                            </span>
                        @endif
                    </div>
                    <select wire:model.live="non_bank_third_party" @disabled($isReadOnly)
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                        <option value="">-- Pilih Golongan Debitur --</option>
                        @foreach($nonBankThirdParties as $tp)
                            <option value="{{ $tp->name }}">{{ $tp->name }} ({{ $tp->code }})</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-gray-500 mt-2">
                        Default: <strong>Perseorangan (Penduduk)</strong> (Kode 9000) untuk debitur individu perorangan
                        penduduk Indonesia.
                    </p>
                </div>
            </div>

            <!-- Regulation Helper Banner -->
            <div
                class="p-3 bg-blue-50/50 border border-blue-100 rounded-xl flex items-start gap-2.5 text-xs text-blue-900">
                <span class="text-blue-600 text-sm mt-0.5">ℹ️</span>
                <div>
                    <span class="font-bold text-blue-950">Informasi Pelaporan OJK:</span>
                    <p class="text-[11px] text-blue-800 mt-0.5 leading-relaxed">
                        Data Sektor Ekonomi dan Golongan Debitur disinkronkan langsung ke pelaporan Sistem Informasi
                        Layanan Keuangan (SLIK / SID) Otoritas Jasa Keuangan.
                    </p>
                </div>
            </div>
        </div>

        {{-- Fasilitas Kredit Yang Pernah Diterima (Nasabah Lama) --}}
        @if($customer_status === 'Nasabah Lama')
            <div
                class="p-6 bg-gradient-to-br from-amber-50/50 via-white to-amber-50/20 border border-amber-200/80 rounded-2xl shadow-xs">
                <div
                    class="border-b border-amber-200/80 pb-3 mb-5 flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                    <div>
                        <h4 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                            <span
                                class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                            Fasilitas Kredit Yang Pernah Diterima (Nasabah Lama)
                        </h4>
                        <p class="text-xs text-amber-800 mt-1">Data riwayat fasilitas kredit atau pinjaman yang pernah
                            diterima debitur sebelumnya di BPR.</p>
                    </div>
                    @if(!$isReadOnly)
                        <button type="button" wire:click="addPreviousLoan"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            + Tambah Pinjaman Sebelumnya
                        </button>
                    @endif
                </div>

                @if(empty($previous_loans))
                    <div class="text-center py-6 border-2 border-dashed border-amber-200 rounded-xl bg-amber-50/30">
                        <p class="text-sm font-medium text-amber-800">Belum ada riwayat pinjaman lama yang ditambahkan.</p>
                        @if(!$isReadOnly)
                            <button type="button" wire:click="addPreviousLoan"
                                class="mt-2 text-xs font-bold text-amber-700 hover:text-amber-900 underline cursor-pointer">
                                Klik di sini untuk menambahkan riwayat pinjaman
                            </button>
                        @endif
                    </div>
                @else
                    <div class="space-y-6">
                        @foreach($previous_loans as $idx => $pLoan)
                            @php
                                $prevInstallment = $this->getPreviousLoanInstallment($pLoan);
                            @endphp
                            <div wire:key="prev-loan-{{ $idx }}"
                                class="p-5 bg-white border border-amber-200 rounded-xl shadow-xs relative">
                                <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                            Pinjaman Sebelumnya #{{ $idx + 1 }}
                                        </span>
                                        <span class="text-xs text-gray-500 font-medium">
                                            {{ $pLoan['loan_type'] ?? 'Pinjaman Angsuran' }} &bull;
                                            {{ $pLoan['loan_scheme'] ?? 'Modal Kerja' }}
                                        </span>
                                    </div>
                                    @if(!$isReadOnly && count($previous_loans) > 1)
                                        <button type="button" wire:click="removePreviousLoan({{ $idx }})"
                                            class="text-xs text-red-600 hover:text-red-800 font-semibold flex items-center gap-1 hover:underline cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Hapus
                                        </button>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Skema Pinjaman <span
                                                class="text-red-500">*</span></label>
                                        <select wire:model.live="previous_loans.{{ $idx }}.loan_scheme" @disabled($isReadOnly)
                                            class="w-full p-2.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                                            <option value="Modal Kerja">Modal Kerja</option>
                                            <option value="Investasi">Investasi</option>
                                            <option value="Konsumsi">Konsumsi</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Pinjaman <span
                                                class="text-red-500">*</span></label>
                                        <select wire:model.live="previous_loans.{{ $idx }}.loan_type" @disabled($isReadOnly)
                                            class="w-full p-2.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                                            <option value="Pinjaman Angsuran">Pinjaman Angsuran</option>
                                            <option value="Pinjaman Musiman">Pinjaman Musiman</option>
                                            <option value="Pinjaman Anuitas">Pinjaman Anuitas</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Plafon Pinjaman Lama (Rp)
                                            <span class="text-red-500">*</span></label>
                                        <div>
                                            <input type="text" inputmode="numeric"
                                                x-data="moneyInput($wire, 'previous_loans.{{ $idx }}.loan_amount')"
                                                x-model="display" @input="update($event)" @blur="flush()"
                                                @focus="if (display === '0' || !display) $el.select()" @disabled($isReadOnly)
                                                placeholder="0"
                                                class="w-full p-2.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100 font-semibold text-gray-900">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jangka Waktu (Bulan) <span
                                                class="text-red-500">*</span></label>
                                        <input type="number"
                                            wire:model.live.debounce.300ms="previous_loans.{{ $idx }}.loan_term_months"
                                            @disabled($isReadOnly) min="0" placeholder="0"
                                            class="w-full p-2.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100 font-semibold text-gray-900">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Suku Bunga (% per tahun) <span
                                                class="text-red-500">*</span></label>
                                        <input type="number" step="0.01"
                                            wire:model.live.debounce.300ms="previous_loans.{{ $idx }}.loan_interest_rate"
                                            @disabled($isReadOnly) min="0" placeholder="0"
                                            class="w-full p-2.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100 font-semibold text-gray-900">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tujuan Penggunaan Pinjaman
                                            <span class="text-red-500">*</span></label>
                                        <input type="text" wire:model="previous_loans.{{ $idx }}.loan_purpose"
                                            @disabled($isReadOnly) placeholder="Contoh: Tambahan modal usaha sembako"
                                            class="w-full p-2.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                                    </div>

                                    @if(($pLoan['loan_type'] ?? '') === 'Pinjaman Musiman')
                                        <div class="md:col-span-3">
                                            <label class="block text-xs font-semibold text-gray-700 mb-1">Sumber Pembayaran Pinjaman
                                                Musiman <span class="text-red-500">*</span></label>
                                            <input type="text" wire:model="previous_loans.{{ $idx }}.seasonal_loan_repayment_source"
                                                @disabled($isReadOnly) placeholder="Contoh: Hasil panen padi musim gadu / panen raya"
                                                class="w-full p-2.5 text-xs bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                                        </div>
                                    @endif
                                </div>

                                <!-- Installment Calculation Card for Previous Loan -->
                                <div
                                    class="mt-4 bg-gradient-to-r from-amber-600 via-amber-700 to-amber-800 rounded-xl p-4 text-white shadow-md relative overflow-hidden">
                                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                                        <div class="flex items-center gap-3">
                                            <div class="bg-white/20 p-2.5 rounded-xl backdrop-blur-md">
                                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z">
                                                    </path>
                                                </svg>
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <p class="text-amber-100 text-[11px] font-bold uppercase tracking-wider">
                                                        Estimasi Angsuran Pinjaman Sebelumnya</p>
                                                    <span
                                                        class="bg-amber-900/60 text-amber-200 border border-amber-300/30 text-[10px] font-semibold px-2 py-0.5 rounded-full">
                                                        {{ $pLoan['loan_type'] ?? 'Pinjaman Angsuran' }}
                                                    </span>
                                                </div>
                                                <h4 class="text-xl font-black tracking-tight mt-0.5">
                                                    Rp {{ number_format($prevInstallment['installment'], 0, ',', '.') }}
                                                    <span class="text-xs font-normal text-amber-200">/ bulan</span>
                                                </h4>
                                            </div>
                                        </div>

                                        <div class="w-full sm:w-auto grid grid-cols-2 gap-2 text-left">
                                            <div class="bg-black/20 backdrop-blur-sm border border-white/15 px-3 py-1.5 rounded-lg">
                                                <span class="text-[10px] text-amber-200 block font-medium">Angsuran Pokok</span>
                                                <span class="text-xs font-bold text-white block mt-0.5">
                                                    Rp {{ number_format($prevInstallment['principal'], 0, ',', '.') }}
                                                </span>
                                                @if(($pLoan['loan_type'] ?? '') === 'Pinjaman Musiman')
                                                    <span class="text-[9px] text-amber-200 block">*Saat jatuh tempo</span>
                                                @endif
                                            </div>
                                            <div class="bg-black/20 backdrop-blur-sm border border-white/15 px-3 py-1.5 rounded-lg">
                                                <span class="text-[10px] text-amber-200 block font-medium">Bunga / Bulan</span>
                                                <span class="text-xs font-bold text-white block mt-0.5">
                                                    Rp {{ number_format($prevInstallment['interest'], 0, ',', '.') }}
                                                </span>
                                                <span
                                                    class="text-[9px] text-amber-200/80 block">{{ $pLoan['loan_interest_rate'] ?? 0 }}%
                                                    p.a.</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Catatan Pembayaran Debitur (Wajib, Pilih Satu) -->
                                <div class="mt-4 pt-4 border-t border-amber-200/70">
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="block text-xs font-bold text-gray-800">
                                            Bagaimana catatan pembayaran debitur pada pinjaman ini?
                                            <span class="text-red-500 font-semibold">* (wajib, pilih satu)</span>
                                        </label>
                                        <span class="text-[11px] text-gray-500 hidden sm:inline">
                                            Riwayat angsuran di BPR
                                        </span>
                                    </div>

                                    @php
                                        $currentRecord = $pLoan['repayment_record'] ?? 'Lancar, tidak pernah terlambat';
                                        $recordOptions = [
                                            [
                                                'value' => 'Lancar, tidak pernah terlambat',
                                                'label' => 'Lancar, tidak pernah terlambat',
                                                'desc' => 'Selalu tepat waktu / sebelum jatuh tempo',
                                                'tag' => 'Lancar',
                                                'active_class' => 'border-emerald-500 bg-emerald-50/70 ring-1 ring-emerald-400',
                                            ],
                                            [
                                                'value' => 'Pernah terlambat, maksimal 7 hari',
                                                'label' => 'Pernah terlambat, maksimal 7 hari',
                                                'desc' => 'Keterlambatan minor (≤ 7 hari)',
                                                'tag' => 'Minor',
                                                'active_class' => 'border-blue-500 bg-blue-50/70 ring-1 ring-blue-400',
                                            ],
                                            [
                                                'value' => 'Pernah terlambat 8-30 hari',
                                                'label' => 'Pernah terlambat 8-30 hari',
                                                'desc' => 'Keterlambatan sedang (DPD 8-30 hari)',
                                                'tag' => 'DPD 8-30',
                                                'active_class' => 'border-amber-500 bg-amber-50/70 ring-1 ring-amber-400',
                                            ],
                                            [
                                                'value' => 'Terlambat lebih dari 30 hari',
                                                'label' => 'Terlambat lebih dari 30 hari',
                                                'desc' => 'Tunggakan signifikan (DPD > 30 hari)',
                                                'tag' => 'DPD > 30',
                                                'active_class' => 'border-orange-500 bg-orange-50/70 ring-1 ring-orange-400',
                                            ],
                                            [
                                                'value' => 'Menunggak lebih dari 90 hari',
                                                'label' => 'Menunggak lebih dari 90 hari',
                                                'desc' => 'Macet / NPL (Hard Knock-Out Reject)',
                                                'tag' => 'Macet',
                                                'active_class' => 'border-red-500 bg-red-50/70 ring-1 ring-red-400',
                                            ],
                                        ];
                                    @endphp

                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                        @foreach($recordOptions as $opt)
                                            @php
                                                $isSelected = ($currentRecord === $opt['value']);
                                            @endphp
                                            <label class="relative flex items-start p-3 rounded-xl border transition-all cursor-pointer shadow-xs {{ $isSelected ? $opt['active_class'] : 'border-gray-200 bg-white hover:bg-gray-50' }} {{ $isReadOnly ? 'pointer-events-none opacity-80' : '' }}">
                                                <div class="flex items-center h-5">
                                                    <input type="radio"
                                                        wire:model.live="previous_loans.{{ $idx }}.repayment_record"
                                                        value="{{ $opt['value'] }}"
                                                        name="previous_loans_{{ $idx }}_repayment_record"
                                                        @disabled($isReadOnly)
                                                        class="w-4 h-4 text-amber-600 border-gray-300 focus:ring-amber-500 focus:ring-2">
                                                </div>
                                                <div class="ml-2.5 text-xs">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="font-semibold text-gray-900">{{ $opt['label'] }}</span>
                                                    </div>
                                                    <span class="text-[11px] text-gray-500 block mt-0.5">{{ $opt['desc'] }}</span>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error("previous_loans.{$idx}.repayment_record")
                                        <p class="text-xs text-red-600 mt-1.5 font-medium flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                            </svg>
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <!-- 4. Data Kepegawaian & Instansi (Bagi Karyawan) -->
        @if(!empty($customer_employment_status) && $customer_employment_status !== 'Bukan Karyawan')
            <div
                class="p-6 bg-gradient-to-br from-blue-50/40 via-white to-blue-50/20 border border-blue-200/80 rounded-2xl shadow-xs">
                <h4
                    class="text-lg font-semibold text-gray-900 border-b border-blue-100 pb-3 mb-5 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <span
                            class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                        Data Kepegawaian &amp; Instansi
                    </span>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-100 text-blue-800">
                        {{ $customer_employment_status }}
                    </span>
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Instansi / Perusahaan <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_company_name" @disabled($isReadOnly)
                            placeholder="Contoh: PT. Sumber Makmur Sejahtera"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100 font-medium">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jabatan / Posisi <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_company_position" @disabled($isReadOnly)
                            placeholder="Contoh: Staf Keuangan / Supervisor"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat Instansi / Perusahaan <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_company_address" @disabled($isReadOnly)
                            placeholder="Contoh: Jl. Ahmad Yani No. 45, Mojokerto"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon Kantor <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_company_phone" @disabled($isReadOnly)
                            placeholder="Contoh: (0321) 321890"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status Kepegawaian <span
                                class="text-red-500">*</span></label>
                        <select wire:model="customer_employee_status" @disabled($isReadOnly)
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                            <option value="">-- Pilih Status --</option>
                            <option value="Pegawai Tetap">Pegawai Tetap</option>
                            <option value="Pegawai Kontrak">Pegawai Kontrak</option>
                            <option value="Pegawai Honorer">Pegawai Honorer</option>
                            <option value="Pegawai Paruh Waktu">Pegawai Paruh Waktu</option>
                            <option value="Pegawai Musiman">Pegawai Musiman</option>
                            <option value="Pegawai Lepas">Pegawai Lepas</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Lama Bekerja <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_company_years" @disabled($isReadOnly)
                            placeholder="Contoh: 5 Tahun"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sektor Usaha Perusahaan <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_company_sector" @disabled($isReadOnly)
                            placeholder="Contoh: Manufaktur / Perdagangan"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Karyawan Instansi <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_company_employee_count" @disabled($isReadOnly)
                            placeholder="Contoh: 50 Orang"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Frekuensi Pembayaran Gaji <span
                                class="text-red-500">*</span></label>
                        <select wire:model.live="customer_company_salary_frequency" @disabled($isReadOnly)
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                            <option value="Bulanan">Bulanan</option>
                            <option value="Mingguan">Mingguan</option>
                            <option value="Harian">Harian</option>
                        </select>
                    </div>

                    @if($customer_company_salary_frequency !== 'Harian')
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Gajian <span
                                    class="text-red-500">*</span></label>
                            <input type="date" wire:model="customer_company_payday" @disabled($isReadOnly)
                                class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- 5. Legalitas & Detail Usaha (Bagi Wirausaha) -->
        @if($customer_entrepreneurship_status === 'Wirausaha')
            <div
                class="p-6 bg-gradient-to-br from-amber-50/40 via-white to-amber-50/20 border border-amber-200/80 rounded-2xl shadow-xs space-y-6">
                <h4
                    class="text-lg font-semibold text-gray-900 border-b border-amber-100 pb-3 mb-5 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <span
                            class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                        Legalitas &amp; Detail Usaha
                    </span>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-900">
                        🏪 Usaha Debitur
                    </span>
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Tempat Usaha <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_entreprenuership_name" @disabled($isReadOnly)
                            placeholder="Contoh: Toko Sembako Berkah Jaya"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100 font-bold text-gray-900">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Bidang / Jenis Usaha <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_entreprenuership_type" @disabled($isReadOnly)
                            placeholder="Contoh: Perdagangan Sembako &amp; Kelontong"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Legalitas Usaha <span
                                class="text-red-500">*</span></label>
                        <select wire:model.live="customer_entreprenuership_legality" @disabled($isReadOnly)
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                            <option value="Tidak Berbadan Usaha">Tidak Berbadan Usaha (Perseorangan)</option>
                            <option value="Berbadan Usaha">Berbadan Usaha (CV / PT / UD / Koperasi)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status Kepemilikan Usaha <span
                                class="text-red-500">*</span></label>
                        <select wire:model="customer_entreprenuership_ownership" @disabled($isReadOnly)
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                            <option value="Milik Sendiri">Milik Sendiri</option>
                            <option value="Milik Keluarga">Milik Keluarga</option>
                            <option value="Usaha Patungan">Usaha Patungan</option>
                            <option value="Usaha Warisan">Usaha Warisan</option>
                            <option value="Kepemilikan Saham">Kepemilikan Saham</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tahun Mulai Beroperasi <span
                                class="text-red-500">*</span></label>
                        <input type="number" wire:model="customer_entreprenuership_year" @disabled($isReadOnly)
                            placeholder="Contoh: 2018" min="1950" max="{{ date('Y') }}"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Produk / Barang yang Dijual <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_entreprenuership_products" @disabled($isReadOnly)
                            placeholder="Contoh: Beras, Minyak Goreng, Gula, Telur"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status Tempat Usaha <span
                                class="text-red-500">*</span></label>
                        <select wire:model="customer_entreprenuership_place_status" @disabled($isReadOnly)
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                            <option value="Milik Sendiri">Milik Sendiri</option>
                            <option value="Sewa">Sewa / Kontrak</option>
                            <option value="Menumpang">Menumpang / Milik Keluarga</option>
                            <option value="Kios Pasar">Kios / Los Pasar</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon Tempat Usaha <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_entreprenuership_phone" @disabled($isReadOnly)
                            placeholder="Contoh: 081234567890"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Karyawan Usaha <span
                                class="text-red-500">*</span></label>
                        <input type="text" wire:model="customer_entreprenuership_employee_count" @disabled($isReadOnly)
                            placeholder="Contoh: 3 Orang"
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Singkat Aktivitas Usaha <span
                                class="text-red-500">*</span></label>
                        <textarea wire:model="customer_entreprenuership_description" rows="2" @disabled($isReadOnly)
                            placeholder="Jelaskan alur operasional, omzet harian/bulanan, dan karakteristik pelanggan usaha..."
                            class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500 disabled:bg-gray-100"></textarea>
                    </div>

                    @if($customer_entreprenuership_legality === 'Berbadan Usaha')
                        <div class="md:col-span-3 p-4 bg-amber-100/40 border border-amber-300 rounded-xl space-y-4">
                            <h5 class="text-xs font-bold text-amber-900 uppercase tracking-wider">Dokumen Legalitas Formal
                                (Badan Usaha)</h5>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nomor Pokok Wajib Pajak (NPWP)
                                        <span class="text-red-500">*</span></label>
                                    <input type="text" wire:model="customer_entreprenuership_tax_id" @disabled($isReadOnly)
                                        placeholder="Nomor NPWP Badan Usaha"
                                        class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">NIB / Surat Izin Usaha (SIUP)
                                        <span class="text-red-500">*</span></label>
                                    <input type="text" wire:model="customer_entreprenuership_legality_id" @disabled($isReadOnly)
                                        placeholder="Nomor NIB / SIUP"
                                        class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tanda Daftar Perusahaan (TDP)
                                        <span class="text-red-500">*</span></label>
                                    <input type="text" wire:model="customer_entreprenuership_legality_register_id"
                                        @disabled($isReadOnly) placeholder="Nomor TDP / Akta Pendirian"
                                        class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono">
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 6. Foto Usaha (Min. 2 Foto, Maks. 4 Foto) dengan Fitur CROP -->
            <div x-data="photoCropperHandler('Potong &amp; Sesuaikan Foto Usaha', 'cropper-source-img-usaha')"
                class="p-6 bg-gradient-to-br from-emerald-50/40 via-white to-emerald-50/20 border border-emerald-200/80 rounded-2xl shadow-xs space-y-6">
                <div
                    class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 border-b border-emerald-100 pb-3">
                    <div>
                        <h4 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                            <span
                                class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                            Dokumentasi Foto Usaha
                        </h4>
                        <p class="text-xs text-emerald-800 mt-0.5">
                            Wajib minimal <strong>2 foto</strong> (Foto 1 &amp; Foto 2). Maksimal 4 foto. Dilengkapi alat
                            crop otomatis untuk merapikan sudut pandang foto.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        @php
                            $savedPhotosCount = count(array_filter([
                                $photo_legality,
                                $business_legality_path,
                                $photo_detail_1,
                                $business_detail_1_path,
                                $photo_detail_2,
                                $business_detail_2_path,
                                $photo_detail_3,
                                $business_detail_3_path,
                            ]));
                        @endphp
                        <span
                            class="px-3 py-1 rounded-full text-xs font-bold {{ $savedPhotosCount >= 2 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-amber-100 text-amber-800 border border-amber-300' }}">
                            {{ $savedPhotosCount }}/4 Foto (Min. 2)
                        </span>
                    </div>
                </div>

                <!-- 4 Photo Slots Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <!-- Slot 1: Foto Usaha 1 (Wajib) -->
                    <div
                        class="p-4 bg-white border-2 {{ ($photo_legality || $business_legality_path) ? 'border-emerald-300' : 'border-dashed border-gray-300' }} rounded-xl flex flex-col justify-between h-72 relative group hover:border-emerald-400 transition-all shadow-xs">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-xs font-bold text-gray-800 flex items-center gap-1">
                                    <span>📸 Foto Usaha 1</span>
                                    <span class="text-red-500">*</span>
                                </span>
                                <span
                                    class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">Tampak
                                    Depan / Plang</span>
                            </div>

                            @if($photo_legality)
                                <div class="w-full h-44 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                    <img src="{{ $photo_legality->temporaryUrl() }}" class="w-full h-full object-cover">
                                    <span
                                        class="absolute top-2 left-2 bg-emerald-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Baru
                                        Ditambahkan</span>
                                </div>
                            @elseif($business_legality_path)
                                <div class="w-full h-44 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                    <img src="{{ route('media.evaluations', ['type' => 'photos', 'filename' => $business_legality_path]) }}"
                                        class="w-full h-full object-cover">
                                    <span
                                        class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Tersimpan</span>
                                </div>
                            @else
                                <label
                                    class="w-full h-44 border border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-emerald-50/50 transition-colors p-3 text-center">
                                    <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                    </svg>
                                    <span class="text-xs font-bold text-gray-700">Pilih / Ambil Foto</span>
                                    <span class="text-[10px] text-gray-400 mt-0.5">Crop terbuka otomatis</span>
                                    <input type="file" accept="image/*" class="hidden" @change="openCropper($event, 'legality', 'photo_legality', 'Potong &amp; Sesuaikan Foto Usaha 1')"
                                        @disabled($isReadOnly)>
                                </label>
                            @endif
                        </div>

                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            @if($photo_legality || $business_legality_path)
                                @if(!$isReadOnly)
                                    <label
                                        class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden"
                                            @change="openCropper($event, 'legality', 'photo_legality', 'Potong &amp; Sesuaikan Foto Usaha 1')">
                                    </label>
                                    <button type="button" wire:click="removePhoto('legality')"
                                        class="text-[11px] font-bold text-red-600 hover:text-red-800">
                                        🗑️ Hapus
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-500">Terkunci (Hanya-Baca)</span>
                                @endif
                            @else
                                <span class="text-[10px] text-gray-400 italic">Slot Wajib Diisi</span>
                            @endif
                        </div>
                    </div>

                    <!-- Slot 2: Foto Usaha 2 (Wajib) -->
                    <div
                        class="p-4 bg-white border-2 {{ ($photo_detail_1 || $business_detail_1_path) ? 'border-emerald-300' : 'border-dashed border-gray-300' }} rounded-xl flex flex-col justify-between h-72 relative group hover:border-emerald-400 transition-all shadow-xs">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-xs font-bold text-gray-800 flex items-center gap-1">
                                    <span>📸 Foto Usaha 2</span>
                                    <span class="text-red-500">*</span>
                                </span>
                                <span
                                    class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">Aktivitas
                                    / Layanan</span>
                            </div>

                            @if($photo_detail_1)
                                <div class="w-full h-44 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                    <img src="{{ $photo_detail_1->temporaryUrl() }}" class="w-full h-full object-cover">
                                    <span
                                        class="absolute top-2 left-2 bg-emerald-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Baru
                                        Ditambahkan</span>
                                </div>
                            @elseif($business_detail_1_path)
                                <div class="w-full h-44 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                    <img src="{{ route('media.evaluations', ['type' => 'photos', 'filename' => $business_detail_1_path]) }}"
                                        class="w-full h-full object-cover">
                                    <span
                                        class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Tersimpan</span>
                                </div>
                            @else
                                <label
                                    class="w-full h-44 border border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-emerald-50/50 transition-colors p-3 text-center">
                                    <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                    </svg>
                                    <span class="text-xs font-bold text-gray-700">Pilih / Ambil Foto</span>
                                    <span class="text-[10px] text-gray-400 mt-0.5">Crop terbuka otomatis</span>
                                    <input type="file" accept="image/*" class="hidden" @change="openCropper($event, 'detail_1', 'photo_detail_1', 'Potong &amp; Sesuaikan Foto Usaha 2')"
                                        @disabled($isReadOnly)>
                                </label>
                            @endif
                        </div>

                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            @if($photo_detail_1 || $business_detail_1_path)
                                @if(!$isReadOnly)
                                    <label
                                        class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden"
                                            @change="openCropper($event, 'detail_1', 'photo_detail_1', 'Potong &amp; Sesuaikan Foto Usaha 2')">
                                    </label>
                                    <button type="button" wire:click="removePhoto('detail_1')"
                                        class="text-[11px] font-bold text-red-600 hover:text-red-800">
                                        🗑️ Hapus
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-500">Terkunci (Hanya-Baca)</span>
                                @endif
                            @else
                                <span class="text-[10px] text-gray-400 italic">Slot Wajib Diisi</span>
                            @endif
                        </div>
                    </div>

                    <!-- Slot 3: Foto Usaha 3 (Opsional) -->
                    <div
                        class="p-4 bg-white border-2 {{ ($photo_detail_2 || $business_detail_2_path) ? 'border-emerald-300' : 'border-dashed border-gray-300' }} rounded-xl flex flex-col justify-between h-72 relative group hover:border-emerald-400 transition-all shadow-xs">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-xs font-bold text-gray-800 flex items-center gap-1">
                                    <span>📸 Foto Usaha 3</span>
                                    <span class="text-gray-400 text-[10px]">(Opsional)</span>
                                </span>
                                <span class="text-[10px] font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded">Stok /
                                    Barang</span>
                            </div>

                            @if($photo_detail_2)
                                <div class="w-full h-44 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                    <img src="{{ $photo_detail_2->temporaryUrl() }}" class="w-full h-full object-cover">
                                    <span
                                        class="absolute top-2 left-2 bg-emerald-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Baru
                                        Ditambahkan</span>
                                </div>
                            @elseif($business_detail_2_path)
                                <div class="w-full h-44 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                    <img src="{{ route('media.evaluations', ['type' => 'photos', 'filename' => $business_detail_2_path]) }}"
                                        class="w-full h-full object-cover">
                                    <span
                                        class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Tersimpan</span>
                                </div>
                            @else
                                <label
                                    class="w-full h-44 border border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-emerald-50/50 transition-colors p-3 text-center">
                                    <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                    </svg>
                                    <span class="text-xs font-bold text-gray-700">Pilih / Ambil Foto</span>
                                    <span class="text-[10px] text-gray-400 mt-0.5">Crop terbuka otomatis</span>
                                    <input type="file" accept="image/*" class="hidden" @change="openCropper($event, 'detail_2', 'photo_detail_2', 'Potong &amp; Sesuaikan Foto Usaha 3')"
                                        @disabled($isReadOnly)>
                                </label>
                            @endif
                        </div>

                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            @if($photo_detail_2 || $business_detail_2_path)
                                @if(!$isReadOnly)
                                    <label
                                        class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden"
                                            @change="openCropper($event, 'detail_2', 'photo_detail_2', 'Potong &amp; Sesuaikan Foto Usaha 3')">
                                    </label>
                                    <button type="button" wire:click="removePhoto('detail_2')"
                                        class="text-[11px] font-bold text-red-600 hover:text-red-800">
                                        🗑️ Hapus
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-500">Terkunci (Hanya-Baca)</span>
                                @endif
                            @else
                                <span class="text-[10px] text-gray-400 italic">Slot Opsional</span>
                            @endif
                        </div>
                    </div>

                    <!-- Slot 4: Foto Usaha 4 (Opsional) -->
                    <div
                        class="p-4 bg-white border-2 {{ ($photo_detail_3 || $business_detail_3_path) ? 'border-emerald-300' : 'border-dashed border-gray-300' }} rounded-xl flex flex-col justify-between h-72 relative group hover:border-emerald-400 transition-all shadow-xs">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-xs font-bold text-gray-800 flex items-center gap-1">
                                    <span>📸 Foto Usaha 4</span>
                                    <span class="text-gray-400 text-[10px]">(Opsional)</span>
                                </span>
                                <span
                                    class="text-[10px] font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded">Fasilitas
                                    / Kasir</span>
                            </div>

                            @if($photo_detail_3)
                                <div class="w-full h-44 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                    <img src="{{ $photo_detail_3->temporaryUrl() }}" class="w-full h-full object-cover">
                                    <span
                                        class="absolute top-2 left-2 bg-emerald-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Baru
                                        Ditambahkan</span>
                                </div>
                            @elseif($business_detail_3_path)
                                <div class="w-full h-44 rounded-lg overflow-hidden border border-gray-200 relative bg-gray-100">
                                    <img src="{{ route('media.evaluations', ['type' => 'photos', 'filename' => $business_detail_3_path]) }}"
                                        class="w-full h-full object-cover">
                                    <span
                                        class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow-xs">Tersimpan</span>
                                </div>
                            @else
                                <label
                                    class="w-full h-44 border border-dashed border-gray-300 rounded-lg flex flex-col items-center justify-center cursor-pointer hover:bg-emerald-50/50 transition-colors p-3 text-center">
                                    <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                    </svg>
                                    <span class="text-xs font-bold text-gray-700">Pilih / Ambil Foto</span>
                                    <span class="text-[10px] text-gray-400 mt-0.5">Crop terbuka otomatis</span>
                                    <input type="file" accept="image/*" class="hidden" @change="openCropper($event, 'detail_3', 'photo_detail_3', 'Potong &amp; Sesuaikan Foto Usaha 4')"
                                        @disabled($isReadOnly)>
                                </label>
                            @endif
                        </div>

                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            @if($photo_detail_3 || $business_detail_3_path)
                                @if(!$isReadOnly)
                                    <label
                                        class="text-[11px] font-bold text-blue-600 hover:text-blue-800 cursor-pointer flex items-center gap-1">
                                        <span>✂️ Ganti / Crop</span>
                                        <input type="file" accept="image/*" class="hidden"
                                            @change="openCropper($event, 'detail_3', 'photo_detail_3', 'Potong &amp; Sesuaikan Foto Usaha 4')">
                                    </label>
                                    <button type="button" wire:click="removePhoto('detail_3')"
                                        class="text-[11px] font-bold text-red-600 hover:text-red-800">
                                        🗑️ Hapus
                                    </button>
                                @else
                                    <span class="text-[10px] text-gray-500">Terkunci (Hanya-Baca)</span>
                                @endif
                            @else
                                <span class="text-[10px] text-gray-400 italic">Slot Opsional</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Global Interactive Cropper Modal (Fullscreen & Scroll-Locked) -->
                <template x-teleport="body">
                    <div x-show="showModal" x-cloak
                        class="fixed inset-0 z-50 w-screen h-screen bg-gray-950/95 backdrop-blur-md flex flex-col justify-between overflow-hidden p-3 sm:p-5 select-none"
                        @keydown.escape.window="cancelCrop()">

                        <!-- Top Navigation & Header Bar -->
                        <div
                            class="flex items-center justify-between bg-gray-900/90 border border-gray-800 px-5 py-3 rounded-2xl text-white shadow-xl shrink-0 mb-3">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 font-bold">✂️</span>
                                <div>
                                    <h5 class="text-sm sm:text-base font-bold text-white flex items-center gap-2" x-text="modalTitle">
                                        Potong &amp; Sesuaikan Foto Usaha
                                    </h5>
                                    <p class="text-[11px] text-gray-400 hidden sm:block">
                                        Mode layar penuh: Geser kotak pemotong atau gunakan alat di bawah untuk menyesuaikan
                                        orientasi dan rasio foto.
                                    </p>
                                </div>
                            </div>

                            <!-- Close Button -->
                            <div class="flex items-center gap-2">
                                <button type="button" @click="cancelCrop()"
                                    class="p-2 text-gray-400 hover:text-white hover:bg-gray-800 rounded-xl transition-all"
                                    title="Tutup / Batal (Esc)">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Fullscreen Image Workspace Area -->
                        <div
                            class="flex-1 min-h-0 w-full bg-black/90 rounded-2xl overflow-hidden flex items-center justify-center relative border border-gray-800/80 shadow-2xl p-2">
                            <img id="cropper-source-img-usaha" x-ref="cropperImg" class="max-h-full max-w-full block">
                        </div>

                        <!-- Bottom Floating Control & Action Bar -->
                        <div
                            class="mt-3 bg-gray-900/95 border border-gray-800 px-4 py-3 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-2xl shrink-0">
                            <!-- Transform Tools (Rotate & Zoom & Reset) -->
                            <div class="flex items-center gap-1.5 bg-gray-800/80 p-1 rounded-xl border border-gray-700/60">
                                <button type="button" @click="rotate(-90)" title="Putar Kiri 90°"
                                    class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all flex items-center gap-1">
                                    <span>↺</span> <span class="hidden sm:inline">Kiri</span> 90°
                                </button>
                                <button type="button" @click="rotate(90)" title="Putar Kanan 90°"
                                    class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all flex items-center gap-1">
                                    <span>↻</span> <span class="hidden sm:inline">Kanan</span> 90°
                                </button>
                                <button type="button" @click="zoom(0.1)" title="Perbesar (Zoom In)"
                                    class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all">
                                    🔍+
                                </button>
                                <button type="button" @click="zoom(-0.1)" title="Perkecil (Zoom Out)"
                                    class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all">
                                    🔍-
                                </button>
                                <button type="button" @click="resetCrop()" title="Reset Potongan"
                                    class="px-3 py-1.5 text-xs font-semibold bg-gray-700 hover:bg-gray-600 active:scale-95 text-gray-200 rounded-lg transition-all">
                                    Reset
                                </button>
                            </div>

                            <!-- Aspect Ratio Selector -->
                            <div class="flex items-center gap-1.5 bg-gray-800/80 p-1 rounded-xl border border-gray-700/60">
                                <span class="text-xs font-semibold text-gray-400 px-2 hidden md:inline">Rasio:</span>
                                <button type="button" @click="setAspect(16/9)"
                                    :class="aspectRatio === (16/9) ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-gray-300 hover:bg-gray-700'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all">16:9</button>
                                <button type="button" @click="setAspect(4/3)"
                                    :class="aspectRatio === (4/3) ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-gray-300 hover:bg-gray-700'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all">4:3</button>
                                <button type="button" @click="setAspect(1/1)"
                                    :class="aspectRatio === 1 ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-gray-300 hover:bg-gray-700'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all">1:1</button>
                                <button type="button" @click="setAspect(NaN)"
                                    :class="isNaN(aspectRatio) ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-gray-300 hover:bg-gray-700'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all">Bebas</button>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex items-center gap-3">
                                <button type="button" @click="cancelCrop()"
                                    class="px-4 py-2 text-xs font-semibold text-gray-300 hover:text-white hover:bg-gray-800 rounded-xl transition-all">
                                    Batal
                                </button>
                                <button type="button" @click="confirmCrop()" :disabled="isUploading || !isReady"
                                    class="px-5 py-2.5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 active:scale-95 disabled:opacity-50 rounded-xl shadow-lg shadow-emerald-900/30 flex items-center gap-2 transition-all">
                                    <span x-show="!isUploading">✓ Terapkan &amp; Simpan Foto</span>
                                    <span x-show="isUploading" class="flex items-center gap-2">
                                        <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor"
                                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                            </path>
                                        </svg>
                                        Mengunggah Foto...
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        @endif

        <!-- Lokasi & Geotagging (Hanya jika status usaha Wirausaha) -->
        @if($customer_entrepreneurship_status === 'Wirausaha')
            <div x-data="businessMapHandler()"
                class="p-6 bg-gradient-to-br from-indigo-50/40 via-white to-indigo-50/20 border border-indigo-200/80 rounded-2xl shadow-xs space-y-6">
                <div
                    class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 border-b border-indigo-100 pb-3">
                    <div>
                        <h4 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                            <span
                                class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                            Lokasi &amp; Geotagging Tempat Usaha
                        </h4>
                        <p class="text-xs text-indigo-800 mt-0.5">
                            Peta interaktif memuat titik koordinat lokasi tempat usaha debitur. Klik pada peta, geser pin,
                            atau gunakan GPS untuk menetapkan pinpoint.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Interactive Map Area (7 Cols) -->
                    <div class="lg:col-span-7 space-y-3">
                        <!-- Location Search Input -->
                        <div class="relative z-[1050]" @click.outside="showSearchResults = false">
                            <div class="relative flex items-center">
                                <div
                                    class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>
                                <input type="text" x-model="searchQuery" @input="onSearchInput($event)"
                                    @keydown.enter.prevent="searchLocation()" @keydown.escape="showSearchResults = false"
                                    @focus="if(searchResults.length > 0) showSearchResults = true"
                                    placeholder="🔍 Cari nama lokasi / jalan / kelurahan tempat usaha..."
                                    class="w-full pl-9 pr-36 py-2 text-xs bg-white border border-gray-300 rounded-xl shadow-xs focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 placeholder-gray-400 text-gray-800">

                                <div class="absolute inset-y-0 right-0 pr-1.5 flex items-center gap-1">
                                    <button x-show="searchQuery" @click="clearSearch()" type="button"
                                        class="p-1 text-gray-400 hover:text-gray-600 rounded-full hover:bg-gray-100"
                                        title="Bersihkan">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                    <button type="button" @click="searchLocation()" :disabled="isSearching"
                                        class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-lg text-[11px] font-semibold flex items-center gap-1 shadow-xs transition-all">
                                        <span x-show="!isSearching">Cari</span>
                                        <span x-show="isSearching" class="animate-spin text-[10px]">⌛</span>
                                    </button>
                                    @if(!$isReadOnly)
                                        <button type="button" @click="copyFromHouse()" wire:click="copyLocationFromHouse"
                                            class="w-7 h-7 flex items-center justify-center bg-indigo-50 hover:bg-indigo-100 active:scale-95 text-indigo-700 border border-indigo-200 rounded-lg text-xs shadow-xs transition-all"
                                            title="Salin dari Alamat Rumah">
                                            📋
                                        </button>
                                        <button type="button" @click="getGPSLocation()" :disabled="isLocating"
                                            class="w-7 h-7 flex items-center justify-center bg-blue-50 hover:bg-blue-100 active:scale-95 text-blue-700 border border-blue-200 rounded-lg text-xs shadow-xs transition-all disabled:opacity-50"
                                            title="Baca Lokasi GPS Saat Ini">
                                            <span x-show="!isLocating">📍</span>
                                            <span x-show="isLocating" class="animate-spin text-[10px]">⌛</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <!-- Search Results Dropdown -->
                            <div x-show="showSearchResults && (isSearching || searchResults.length > 0 || searchError)"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 transform -translate-y-2"
                                x-transition:enter-end="opacity-100 transform translate-y-0"
                                class="absolute left-0 right-0 mt-1.5 bg-white border border-gray-200 rounded-xl shadow-2xl max-h-64 overflow-y-auto divide-y divide-gray-100 z-[1060]">
                                <!-- Loading indicator -->
                                <div x-show="isSearching"
                                    class="px-4 py-3 flex items-center justify-center gap-2 text-xs text-indigo-600 bg-indigo-50/60">
                                    <svg class="w-4 h-4 animate-spin text-indigo-600" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                        </path>
                                    </svg>
                                    <span class="font-medium">Mencari rekomendasi lokasi...</span>
                                </div>
                                <template x-if="!isSearching">
                                    <div>
                                        <template x-for="(item, index) in searchResults" :key="index">
                                            <button type="button" @click="selectSearchResult(item)"
                                                class="w-full px-3.5 py-2.5 text-left hover:bg-indigo-50/80 transition-colors flex items-start gap-2.5 group">
                                                <span
                                                    class="text-indigo-600 text-sm mt-0.5 group-hover:scale-110 transition-transform">📍</span>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-xs font-semibold text-gray-900 truncate"
                                                        x-text="item.display_name.split(',')[0]"></p>
                                                    <p class="text-[11px] text-gray-500 line-clamp-1"
                                                        x-text="item.display_name"></p>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </template>
                                <div x-show="!isSearching && searchError && searchResults.length === 0"
                                    class="px-4 py-3 text-xs text-gray-500 text-center italic bg-gray-50/50"
                                    x-text="searchError"></div>
                            </div>
                        </div>

                        <div class="relative w-full rounded-xl overflow-hidden border border-gray-300 shadow-inner">
                            <div id="business-map" wire:ignore class="w-full h-96"></div>

                            <!-- Map Floating Controls Info -->
                            <div
                                class="absolute bottom-3 left-3 z-10 bg-white/95 backdrop-blur-sm px-3 py-1.5 rounded-lg border border-gray-200 shadow-sm text-[11px] text-gray-700 flex items-center gap-2 pointer-events-none select-none">
                                <span>📍 Klik peta atau geser pin untuk menentukan titik
                                    {{ $customer_entrepreneurship_status === 'Wirausaha' ? 'usaha' : 'lokasi' }}</span>
                            </div>
                        </div>

                        <!-- Pinpoint Status & Action Bar -->
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 p-3 bg-indigo-50/70 border border-indigo-200/80 rounded-xl text-xs text-indigo-900">
                            <div class="flex items-center gap-2">
                                <span
                                    class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold">📌</span>
                                <div>
                                    <span class="font-bold">Status Pinpoint:</span>
                                    <span class="text-indigo-800 font-mono text-[11px]" x-show="hasMarker"
                                        x-text="'(' + currentLatDisplay + ', ' + currentLngDisplay + ')'"></span>
                                    <span class="text-indigo-800 text-[11px]" x-show="!hasMarker">Belum ditentukan (klik
                                        pada peta atau gunakan GPS)</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <template x-if="hasMarker">
                                    <button type="button" @click="centerOnMarker()"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white border border-indigo-300 text-indigo-700 hover:bg-indigo-50 rounded-lg text-xs font-semibold shadow-xs transition-all">
                                        🎯 Pusatkan ke Pin
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Geolocation Details & Reverse Geocoded Fields (5 Cols) -->
                    <div class="lg:col-span-5 space-y-4">
                        <!-- Coordinates Inputs (Editable with live sync to map) -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Latitude <span
                                        class="text-red-500">*</span></label>
                                <input type="text" wire:model.live.debounce.500ms="business_latitude" id="business_latitude"
                                    @disabled($isReadOnly) placeholder="-7.472613"
                                    class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono text-gray-800 focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Longitude <span
                                        class="text-red-500">*</span></label>
                                <input type="text" wire:model.live.debounce.500ms="business_longitude"
                                    id="business_longitude" @disabled($isReadOnly) placeholder="112.438171"
                                    class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg font-mono text-gray-800 focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">
                            </div>
                        </div>

                        <!-- Distance Calculation Badge -->
                        <div
                            class="p-3 rounded-xl border {{ ($path_distance ?? 0) <= 12 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : (($path_distance ?? 0) <= 40 ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-red-50 border-red-200 text-red-900') }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold">Jarak dari {{ $office_branch ?: 'Kantor Pusat' }}:</span>
                                <span
                                    class="text-sm font-extrabold">{{ $path_distance ? $path_distance . ' km' : 'Belum dihitung' }}</span>
                            </div>
                            <span class="text-[11px] block mt-0.5 opacity-85">
                                @if(($path_distance ?? 0) <= 12)
                                    ✓ Jarak Aman Operasional (&lt; 12 km)
                                @elseif(($path_distance ?? 0) <= 40)
                                    ⚠️ Jarak Cukup Jauh (12 - 40 km, perhatikan biaya monitoring)
                                @else
                                    🚨 Jarak Jauh / Berisiko (&gt; 40 km, perlu mitigasi pengawasan)
                                @endif
                            </span>
                        </div>

                        <!-- Reverse Geocoded Administrative Address -->
                        <div class="space-y-3 pt-1 border-t border-gray-200">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-0.5">Desa / Kelurahan</label>
                                <input type="text" wire:model="business_village" id="business_village"
                                    @disabled($isReadOnly) placeholder="Nama Desa / Kelurahan"
                                    class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-0.5">Kecamatan</label>
                                <input type="text" wire:model="business_district" id="business_district"
                                    @disabled($isReadOnly) placeholder="Nama Kecamatan"
                                    class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-0.5">Kabupaten / Kota</label>
                                    <input type="text" wire:model="business_regency" id="business_regency"
                                        @disabled($isReadOnly) placeholder="Kabupaten / Kota"
                                        class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-0.5">Provinsi</label>
                                    <input type="text" wire:model="business_province" id="business_province"
                                        @disabled($isReadOnly) placeholder="Provinsi"
                                        class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg">
                                </div>
                            </div>
                        </div>

                        <!-- Direct Maps Link -->
                        @if($business_latitude && $business_longitude)
                            <div class="pt-2">
                                <a href="https://www.google.com/maps/search/?api=1&query={{ $business_latitude }},{{ $business_longitude }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 hover:text-blue-900 hover:underline">
                                    <span>🌐 Buka Koordinat di Google Maps ↗</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- Data Penjamin (Guarantors) -->
        <div>
            <div class="flex justify-between items-center border-b border-gray-200 pb-2 mb-4">
                <h4 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <span
                        class="flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold">{{ $sectionNum++ }}</span>
                    Data Penjamin (Guarantor)
                </h4>

                @if(!$isReadOnly)
                    <button type="button" wire:click="addGuarantor"
                        class="inline-flex items-center text-xs font-medium text-blue-600 hover:text-blue-800 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200 hover:bg-blue-100 transition-all">
                        + Tambah Penjamin
                    </button>
                @endif
            </div>

            @if(empty($guarantors))
                <p class="text-sm text-gray-500 italic p-3 bg-gray-50 rounded-lg border border-dashed border-gray-300">Belum
                    ada penjamin ditambahkan.</p>
            @else
                <div class="space-y-3">
                    @foreach($guarantors as $index => $guarantor)
                        <div class="flex items-center gap-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Nama Lengkap Penjamin <span
                                        class="font-bold text-blue-600">#{{ $index + 1 }}</span></label>
                                <input type="text" wire:model="guarantors.{{ $index }}.name" @disabled($isReadOnly)
                                    placeholder="Nama Penjamin"
                                    class="w-full p-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                            </div>
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Hubungan dengan Debitur</label>
                                <input type="text" wire:model="guarantors.{{ $index }}.relationship" @disabled($isReadOnly)
                                    placeholder="Contoh: Suami / Istri / Orang Tua"
                                    class="w-full p-2 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 disabled:bg-gray-100">
                            </div>
                            @if(!$isReadOnly)
                                <div class="pt-5">
                                    <button type="button" wire:click="removeGuarantor({{ $index }})"
                                        class="p-2 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-lg transition-colors">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Submit Action -->
        @if(!$isReadOnly)
            <div class="flex justify-end pt-4 border-t border-gray-200">
                <button type="submit"
                    class="inline-flex items-center px-6 py-3 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-md hover:shadow-blue-500/30 transition-all">
                    Simpan & Lanjut ke SLIK
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
        @endif
    </form>
</div>