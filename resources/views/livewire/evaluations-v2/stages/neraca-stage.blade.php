<div class="space-y-6">
    @include('livewire.evaluations-v2.partials.money-input-script')
    @php
        $totalPasiva = (float)$calc['totalKewajiban'] + (float)$calc['modalUsaha'] + (float)$calc['labaBerjalan'];
        $totalAktiva = (float)$calc['totalAssets'];
        $selisih = abs($totalAktiva - $totalPasiva);
        $isBalance = $selisih < 1;
    @endphp

    <!-- Header with Warning Alert & Action -->
    <div class="bg-white/80 p-6 rounded-xl border border-gray-200/80 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                    Tahap 4
                </span>
                <h2 class="text-xl font-bold text-gray-900">Posisi Keuangan &amp; Neraca</h2>
                @if($evaluation->hasStageWarning('neraca'))
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                        ⚠️ Data upstream berubah — Mohon review ulang
                    </span>
                @endif
            </div>
            <p class="text-xs text-gray-500 mt-1">
                Struktur aset (aktiva lancar &amp; tetap), kewajiban hutang (termasuk baki debet SLIK), ekuitas modal usaha, serta rasio solvabilitas DAR dan DER.
            </p>
        </div>

        @if(!$isReadOnly)
            <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md hover:shadow-lg transition-all">
                <span wire:loading.remove wire:target="save">Simpan &amp; Lanjut ke Scoring →</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        @endif
    </div>

    <!-- Key Metrics Highlight Ribbon: Total Aktiva & Total Pasiva on the Exact Same Line -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Box 1: Total Aktiva (Aset) -->
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200 p-4 rounded-xl shadow-xs flex flex-col justify-between">
            <div class="flex justify-between items-start">
                <span class="text-xs font-semibold text-blue-700 uppercase tracking-wider block">Total Aktiva (Aset)</span>
                <span class="text-[10px] font-bold text-blue-600 bg-blue-100/80 px-1.5 py-0.5 rounded">Debit</span>
            </div>
            <span class="text-xl font-black text-gray-900 mt-1 block ">
                Rp {{ number_format($totalAktiva, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-gray-500 block mt-0.5 truncate">
                Lancar: {{ number_format($calc['totalAktivaLancar'], 0, ',', '.') }} | Tetap: {{ number_format($calc['totalCustomAssets'], 0, ',', '.') }}@if(!empty($calc['totalOtherAssets']) && (float)$calc['totalOtherAssets'] > 0) | Lainnya: {{ number_format($calc['totalOtherAssets'], 0, ',', '.') }}@endif
            </span>
        </div>

        <!-- Box 2: Total Pasiva (Kewajiban & Modal) -->
        <div class="bg-gradient-to-br from-emerald-50 to-teal-50 border border-emerald-200 p-4 rounded-xl shadow-xs flex flex-col justify-between">
            <div class="flex justify-between items-start">
                <span class="text-xs font-semibold text-emerald-700 uppercase tracking-wider block">Total Pasiva (Hutang &amp; Modal)</span>
                <span class="text-[10px] font-bold text-emerald-600 bg-emerald-100/80 px-1.5 py-0.5 rounded">Kredit</span>
            </div>
            <span class="text-xl font-black text-gray-900 mt-1 block ">
                Rp {{ number_format($totalPasiva, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-emerald-700 font-medium block mt-0.5 truncate">
                Hutang: {{ number_format($calc['totalKewajiban'], 0, ',', '.') }} | Modal: {{ number_format($calc['modalUsaha'], 0, ',', '.') }}
            </span>
        </div>

        <!-- Box 3: Status Keseimbangan & Modal Usaha Bersih -->
        <div class="bg-gradient-to-br from-slate-50 to-gray-50 border border-gray-200 p-4 rounded-xl shadow-xs flex flex-col justify-between">
            <div class="flex justify-between items-start">
                <span class="text-xs font-semibold text-gray-700 uppercase tracking-wider block">Status Neraca</span>
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $isBalance ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                    {{ $isBalance ? '✓ Seimbang' : '⚠️ Selisih' }}
                </span>
            </div>
            <span class="text-xl font-black text-gray-900 mt-1 block ">
                Rp {{ number_format($calc['modalUsaha'], 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-gray-500 block mt-0.5">
                Modal Usaha (Total Aset - Kewajiban)
            </span>
        </div>

        <!-- Box 4: Rasio Solvabilitas (DAR & DER) -->
        <div class="bg-gradient-to-br from-purple-50 to-pink-50 border border-purple-200 p-4 rounded-xl shadow-xs flex flex-col justify-between">
            <span class="text-xs font-semibold text-purple-700 uppercase tracking-wider block">Rasio Solvabilitas</span>
            <div class="flex items-center gap-3 mt-1">
                <div>
                    <span class="text-[11px] text-gray-500 block">DAR</span>
                    <span class="text-lg font-black text-gray-900">{{ number_format($calc['dar'], 2) }}%</span>
                </div>
                <div class="h-6 w-px bg-gray-300"></div>
                <div>
                    <span class="text-[11px] text-gray-500 block">DER</span>
                    <span class="text-lg font-black text-gray-900">{{ number_format($calc['der'], 2) }}%</span>
                </div>
            </div>
            <span class="text-[11px] text-gray-500 block mt-0.5">Batas: DAR &lt; 50% | DER &lt; 250%</span>
        </div>
    </div>

    <!-- Main Form Grid: Assets vs Liabilities -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- LEFT COLUMN: AKTIVA / ASET -->
        <div class="space-y-6">
            <!-- A. Aktiva Lancar -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                <div class="bg-blue-50 px-6 py-3 border-b border-blue-200 flex justify-between items-center">
                    <h3 class="font-bold text-blue-900 text-sm uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        A. Aktiva Lancar
                    </h3>
                    <span class="text-xs font-bold text-blue-800">
                        Rp {{ number_format($calc['totalAktivaLancar'], 0, ',', '.') }}
                    </span>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <div class="flex justify-between items-center">
                            <label class="block text-xs font-semibold text-gray-700">Kas &amp; Bank (Rp)</label>
                            @if((float)$kas_usaha > 0)
                                <span class="text-[11px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                                    Rp {{ number_format((float)$kas_usaha, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'kas_usaha')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold" />
                    </div>

                    <div>
                        <div class="flex justify-between items-center">
                            <label class="block text-xs font-semibold text-gray-700">Piutang Usaha / Dagang (Rp)</label>
                            @if((float)$piutang_usaha > 0)
                                <span class="text-[11px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                                    Rp {{ number_format((float)$piutang_usaha, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'piutang_usaha')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold" />
                    </div>

                    <div>
                        <div class="flex justify-between items-center">
                            <label class="block text-xs font-semibold text-gray-700">Persediaan Barang Dagangan / Bahan Baku (Rp)</label>
                            @if((float)$persediaan > 0)
                                <span class="text-[11px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                                    Rp {{ number_format((float)$persediaan, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'persediaan')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold" />
                    </div>

                    <div class="pt-3 border-t border-gray-200 flex justify-between items-center text-sm font-bold text-blue-900">
                        <span>Subtotal Aktiva Lancar:</span>
                        <span class="text-base">
                            Rp {{ number_format($calc['totalAktivaLancar'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- B. Aktiva Tetap / Inventaris (Custom Assets Repeater) -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                <div class="bg-indigo-50 px-6 py-3 border-b border-indigo-200 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                        <h3 class="font-bold text-indigo-900 text-sm uppercase tracking-wider">B. Aktiva Tetap &amp; Inventaris</h3>
                    </div>
                    @if(!$isReadOnly)
                        <button type="button" wire:click="addCustomAsset"
                            class="text-xs font-semibold text-indigo-700 bg-white border border-indigo-300 hover:bg-indigo-100 px-2.5 py-1 rounded-lg transition-all shadow-2xs">
                            + Tambah Aset
                        </button>
                    @endif
                </div>
                <div class="p-6 space-y-4">
                    @forelse($custom_assets as $index => $asset)
                        <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-bold text-gray-700 flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
                                    Aset #{{ $index + 1 }}
                                </span>
                                <div class="flex items-center gap-2">
                                    @if(!empty($asset['estimated_price']) && (float)$asset['estimated_price'] > 0)
                                        <span class="text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                                            Rp {{ number_format((float)$asset['estimated_price'], 0, ',', '.') }}
                                        </span>
                                    @endif
                                    @if(!$isReadOnly && count($custom_assets) > 1)
                                        <button type="button" wire:click="removeCustomAsset({{ $index }})"
                                            class="text-xs text-red-600 hover:text-red-800 font-semibold" title="Hapus Aset">
                                            ✕ Hapus
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div class="sm:col-span-1">
                                    <input type="text" wire:model.live.debounce.400ms="custom_assets.{{ $index }}.name"
                                        placeholder="Nama Aset (mis: Ruko, Mobil)" @disabled($isReadOnly)
                                        class="w-full text-xs rounded-lg border-gray-300" />
                                </div>
                                <div>
                                    <select wire:model.live.debounce.400ms="custom_assets.{{ $index }}.type" @disabled($isReadOnly)
                                        class="w-full text-xs rounded-lg border-gray-300">
                                        <option value="Properti">Properti / Tanah</option>
                                        <option value="Kendaraan">Kendaraan</option>
                                        <option value="Mesin/Peralatan">Mesin / Peralatan</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                                <div>
                                    <input type="text" inputmode="numeric"
                                        x-data="moneyInput($wire, 'custom_assets.{{ $index }}.estimated_price', { initial: {{ (int)($asset['estimated_price'] ?? 0) }} })"
                                        x-model="display" @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()"
                                        placeholder="0" @disabled($isReadOnly)
                                        class="w-full text-right text-xs rounded-lg border-gray-300 font-semibold" />
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 italic">Belum ada aktiva tetap ditambahkan.</p>
                    @endforelse

                    <div class="pt-3 border-t border-gray-200 flex justify-between items-center text-sm font-bold text-indigo-900">
                        <span>Subtotal Aktiva Tetap:</span>
                        <span class="text-base">
                            Rp {{ number_format($calc['totalCustomAssets'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- C. Aset / Aktiva Lainnya (Other Assets Repeater) -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                <div class="bg-slate-50 px-6 py-3 border-b border-slate-200 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-slate-600"></span>
                        <h3 class="font-bold text-slate-900 text-sm uppercase tracking-wider">C. Aset / Aktiva Lainnya</h3>
                    </div>
                    @if(!$isReadOnly)
                        <button type="button" wire:click="addOtherAsset"
                            class="text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 px-2.5 py-1 rounded-lg transition-all shadow-2xs">
                            + Tambah Aset
                        </button>
                    @endif
                </div>
                <div class="p-6 space-y-4">
                    @forelse($other_assets as $index => $asset)
                        <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-bold text-gray-700 flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    Aset Lainnya #{{ $index + 1 }}
                                </span>
                                <div class="flex items-center gap-2">
                                    @if(!empty($asset['estimated_price']) && (float)$asset['estimated_price'] > 0)
                                        <span class="text-[10px] font-bold text-slate-700 bg-white px-2 py-0.5 rounded border border-slate-200">
                                            Rp {{ number_format((float)$asset['estimated_price'], 0, ',', '.') }}
                                        </span>
                                    @endif
                                    @if(!$isReadOnly && count($other_assets) > 1)
                                        <button type="button" wire:click="removeOtherAsset({{ $index }})"
                                            class="text-xs text-red-600 hover:text-red-800 font-semibold" title="Hapus Aset">
                                            ✕ Hapus
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div class="sm:col-span-1">
                                    <input type="text" wire:model.live.debounce.400ms="other_assets.{{ $index }}.name"
                                        placeholder="Nama Aset (mis: Logam Mulia, Piutang)" @disabled($isReadOnly)
                                        class="w-full text-xs rounded-lg border-gray-300" />
                                </div>
                                <div>
                                    <select wire:model.live.debounce.400ms="other_assets.{{ $index }}.type" @disabled($isReadOnly)
                                        class="w-full text-xs rounded-lg border-gray-300">
                                        <option value="Logam Mulia">Logam Mulia / Emas</option>
                                        <option value="Piutang">Piutang Lainnya</option>
                                        <option value="Simpanan">Simpanan / Deposito</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                                <div>
                                    <input type="text" inputmode="numeric"
                                        x-data="moneyInput($wire, 'other_assets.{{ $index }}.estimated_price', { initial: {{ (int)($asset['estimated_price'] ?? 0) }} })"
                                        x-model="display" @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()"
                                        placeholder="0" @disabled($isReadOnly)
                                        class="w-full text-right text-xs rounded-lg border-gray-300 font-semibold" />
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 italic">Belum ada aset lainnya ditambahkan.</p>
                    @endforelse

                    <div class="pt-3 border-t border-gray-200 flex justify-between items-center text-sm font-bold text-slate-800">
                        <span>Subtotal Aset Lainnya:</span>
                        <span class="text-base">
                            Rp {{ number_format($calc['totalOtherAssets'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: PASIVA & MODAL -->
        <div class="space-y-6">
            <!-- A. Kewajiban / Hutang -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                <div class="bg-amber-50 px-6 py-3 border-b border-amber-200 flex justify-between items-center">
                    <h3 class="font-bold text-amber-900 text-sm uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                        A. Kewajiban (Hutang)
                    </h3>
                    <span class="text-xs font-bold text-amber-800">
                        Rp {{ number_format($calc['totalKewajiban'], 0, ',', '.') }}
                    </span>
                </div>
                <div class="p-6 space-y-4">
                    <!-- SLIK Auto-sum -->
                    <div class="p-3.5 bg-blue-50/70 border border-blue-200 rounded-xl space-y-1">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-bold text-blue-900 flex items-center gap-1.5">
                                <span>🏦</span> Pinjaman Bank Lain (SLIK OJK Otomatis):
                            </span>
                            <span class="font-bold text-blue-900 text-sm">
                                Rp {{ number_format($calc['totalExternalLoans'], 0, ',', '.') }}
                            </span>
                        </div>
                        <span class="text-[11px] text-blue-700 block">
                            Total baki debet tersinkron otomatis dari {{ $evaluation->loans->count() }} fasilitas kredit di SLIK.
                        </span>
                    </div>

                    <div>
                        <div class="flex justify-between items-center">
                            <label class="block text-xs font-semibold text-gray-700">Kewajiban Lancar / Hutang Dagang (Rp)</label>
                            @if((float)$kewajiban_lancar > 0)
                                <span class="text-[11px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-100">
                                    Rp {{ number_format((float)$kewajiban_lancar, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'kewajiban_lancar')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full text-right rounded-lg border-gray-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-semibold" />
                    </div>

                    <div>
                        <div class="flex justify-between items-center">
                            <label class="block text-xs font-semibold text-gray-700">Hutang Jangka Panjang (Rp)</label>
                            @if((float)$kewajiban_jangka_panjang > 0)
                                <span class="text-[11px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-100">
                                    Rp {{ number_format((float)$kewajiban_jangka_panjang, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'kewajiban_jangka_panjang')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full text-right rounded-lg border-gray-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-semibold" />
                    </div>

                    <div class="pt-3 border-t border-gray-200 flex justify-between items-center text-sm font-bold text-amber-900">
                        <span>Total Kewajiban (Hutang):</span>
                        <span class="text-base">
                            Rp {{ number_format($calc['totalKewajiban'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- B. Ekuitas & Modal Usaha -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                <div class="bg-emerald-50 px-6 py-3 border-b border-emerald-200 flex justify-between items-center">
                    <h3 class="font-bold text-emerald-900 text-sm uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        B. Ekuitas &amp; Modal Usaha
                    </h3>
                    <span class="text-xs font-bold text-emerald-800">
                        Rp {{ number_format($calc['modalUsaha'] + $calc['labaBerjalan'], 0, ',', '.') }}
                    </span>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <div class="flex justify-between items-center">
                            <label class="block text-xs font-semibold text-gray-700">Modal Sendiri / Disetor (Rp)</label>
                            @if((float)$equity_own_before > 0)
                                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100">
                                    Rp {{ number_format((float)$equity_own_before, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'equity_own_before')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full text-right rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500 font-semibold" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <div class="flex justify-between items-center">
                                <label class="block text-xs font-semibold text-gray-700">Laba Ditahan / Masa Lalu</label>
                            </div>
                            <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'profit_past_before')" x-model="display"
                                @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                @disabled($isReadOnly)
                                class="mt-1 w-full text-right rounded-lg border-gray-300 text-sm font-semibold" />
                            @if((float)$profit_past_before > 0)
                                <span class="text-[10px] font-bold text-emerald-700 block mt-0.5 text-right">
                                    Rp {{ number_format((float)$profit_past_before, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Laba Berjalan (Rp)</label>
                            <input type="text" disabled value="Rp {{ number_format($calc['labaBerjalan'], 0, ',', '.') }}"
                                class="mt-1 w-full text-right rounded-lg border-gray-200 bg-gray-50 text-sm font-semibold text-gray-700" />
                            <span class="text-[10px] text-gray-400 mt-0.5 block">Otomatis dari laba usaha Cash Flow</span>
                        </div>
                    </div>

                    <div class="p-4 bg-emerald-50/70 border border-emerald-200 rounded-xl space-y-2">
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-gray-700 font-medium">Perhitungan Modal Usaha Bersih:</span>
                            <span class="text-[11px] text-emerald-700 font-bold">Otomatis (Rumus Neraca)</span>
                        </div>
                        <div class="flex justify-between items-center text-sm font-extrabold text-emerald-900">
                            <span>MODAL USAHA:</span>
                            <span class="text-lg">
                                Rp {{ number_format($calc['modalUsaha'], 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-500">
                            Rumus: Total Aset - (Total Kewajiban + Laba Berjalan).
                        </p>
                    </div>

                    <div class="pt-3 border-t border-gray-200 flex justify-between items-center text-sm font-bold text-emerald-900">
                        <span>Subtotal Modal &amp; Ekuitas:</span>
                        <span class="text-base">
                            Rp {{ number_format($calc['modalUsaha'] + $calc['labaBerjalan'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- GRAND RECONCILIATION ROW: TOTAL AKTIVA & TOTAL PASIVA IN THE SAME LINE -->
    <div class="space-y-4 pt-2">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
            <!-- Left Box: TOTAL AKTIVA (ASET) -->
            <div class="bg-gradient-to-br from-blue-900 via-indigo-950 to-blue-950 p-6 rounded-2xl border-2 border-blue-500/70 text-white shadow-xl flex flex-col justify-between space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-300 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-400"></span>
                        TOTAL AKTIVA (ASET)
                    </span>
                    <span class="text-xs font-semibold bg-blue-500/20 text-blue-200 border border-blue-400/30 px-3 py-1 rounded-full">
                        Sisi Kiri (Aset)
                    </span>
                </div>
                <div>
                    <span class="text-3xl sm:text-4xl font-black tracking-tight text-white block">
                        Rp {{ number_format($totalAktiva, 0, ',', '.') }}
                    </span>
                    <span class="text-xs text-blue-200/80 mt-1 block">
                        Jumlah keseluruhan aktiva lancar, tetap/inventaris, dan aset lainnya.
                    </span>
                </div>
                <div class="pt-3 border-t border-blue-800/80 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="bg-white/5 rounded-lg p-2">
                        <span class="text-blue-300 text-[10px] uppercase block font-semibold">Lancar</span>
                        <strong class="text-white text-xs block mt-0.5">Rp {{ number_format($calc['totalAktivaLancar'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="bg-white/5 rounded-lg p-2">
                        <span class="text-blue-300 text-[10px] uppercase block font-semibold">Tetap</span>
                        <strong class="text-white text-xs block mt-0.5">Rp {{ number_format($calc['totalCustomAssets'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="bg-white/5 rounded-lg p-2">
                        <span class="text-blue-300 text-[10px] uppercase block font-semibold">Lainnya</span>
                        <strong class="text-white text-xs block mt-0.5">Rp {{ number_format($calc['totalOtherAssets'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>

            <!-- Right Box: TOTAL PASIVA (KEWAJIBAN & MODAL) -->
            <div class="bg-gradient-to-br from-emerald-900 via-teal-950 to-emerald-950 p-6 rounded-2xl border-2 border-emerald-500/70 text-white shadow-xl flex flex-col justify-between space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-300 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                        TOTAL PASIVA (KEWAJIBAN &amp; MODAL)
                    </span>
                    <span class="text-xs font-semibold bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 px-3 py-1 rounded-full">
                        Sisi Kanan (Pasiva)
                    </span>
                </div>
                <div>
                    <span class="text-3xl sm:text-4xl font-black tracking-tight text-white block">
                        Rp {{ number_format($totalPasiva, 0, ',', '.') }}
                    </span>
                    <span class="text-xs text-emerald-200/80 mt-1 block">
                        Jumlah keseluruhan kewajiban hutang, modal usaha, dan laba berjalan.
                    </span>
                </div>
                <div class="pt-3 border-t border-emerald-800/80 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="bg-white/5 rounded-lg p-2">
                        <span class="text-emerald-300 text-[10px] uppercase block font-semibold">Kewajiban</span>
                        <strong class="text-white text-xs block mt-0.5">Rp {{ number_format($calc['totalKewajiban'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="bg-white/5 rounded-lg p-2">
                        <span class="text-emerald-300 text-[10px] uppercase block font-semibold">Modal</span>
                        <strong class="text-white text-xs block mt-0.5">Rp {{ number_format($calc['modalUsaha'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="bg-white/5 rounded-lg p-2">
                        <span class="text-emerald-300 text-[10px] uppercase block font-semibold">Laba</span>
                        <strong class="text-white text-xs block mt-0.5">Rp {{ number_format($calc['labaBerjalan'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Balance Status Confirmation Banner & Action Footer -->
        <div class="p-4 rounded-2xl border-2 {{ $isBalance ? 'bg-emerald-50/80 border-emerald-200 text-emerald-950' : 'bg-rose-50/80 border-rose-300 text-rose-950' }} flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-xs">
            <div class="flex items-center gap-3">
                <span class="flex items-center justify-center w-10 h-10 rounded-xl {{ $isBalance ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }} text-lg font-bold shadow-sm">
                    {{ $isBalance ? '✓' : '⚠️' }}
                </span>
                <div>
                    <h4 class="text-sm font-bold flex items-center gap-2">
                        <span>{{ $isBalance ? 'Neraca Seimbang (Aktiva = Pasiva)' : 'Perhatian: Neraca Belum Seimbang!' }}</span>
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold {{ $isBalance ? 'bg-emerald-200/70 text-emerald-900 border border-emerald-300' : 'bg-rose-200 text-rose-900 border border-rose-300' }}">
                            Selisih: Rp {{ number_format($selisih, 0, ',', '.') }}
                        </span>
                    </h4>
                    <p class="text-xs {{ $isBalance ? 'text-emerald-700' : 'text-rose-700' }} mt-0.5">
                        @if($isBalance)
                            Kedua sisi neraca telah selaras pada nominal <strong class="">Rp {{ number_format($totalAktiva, 0, ',', '.') }}</strong>. Perhitungan posisi keuangan valid dan siap dilanjutkan ke tahap scoring.
                        @else
                            Terdapat perbedaan nilai sebesar <strong class="">Rp {{ number_format($selisih, 0, ',', '.') }}</strong> antara Total Aktiva dan Total Pasiva. Mohon periksa kembali input nilai aset atau hutang.
                        @endif
                    </p>
                </div>
            </div>
            @if(!$isReadOnly)
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                    class="px-6 py-2.5 rounded-xl text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md hover:shadow-lg transition-all flex items-center gap-2 shrink-0">
                    <span wire:loading.remove wire:target="save">Simpan &amp; Lanjut ke Scoring →</span>
                    <span wire:loading wire:target="save" class="flex items-center gap-1.5">
                        <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        Menyimpan...
                    </span>
                </button>
            @endif
        </div>
    </div>
</div>
