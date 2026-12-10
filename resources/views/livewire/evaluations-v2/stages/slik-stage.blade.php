<div class="bg-white/80 backdrop-blur-md rounded-xl p-6 border border-gray-200/80 shadow-sm space-y-6">
    @include('livewire.evaluations-v2.partials.money-input-script')
    @if (session()->has('slik_success'))
        <div class="p-4 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200 flex items-center gap-2">
            <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                    clip-rule="evenodd" />
            </svg>
            {{ session('slik_success') }}
        </div>
    @endif

    @if (session()->has('stage_success'))
        <div class="p-4 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200 flex items-center gap-2">
            <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                    clip-rule="evenodd" />
            </svg>
            {{ session('stage_success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 text-sm text-red-800 rounded-lg bg-red-100 border border-red-200">
            <div class="font-bold mb-1">Perhatian:</div>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header & Action -->
    <div
        class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-gray-200 pb-4">
        <div>
            <h3 class="text-xl font-bold text-gray-900">Riwayat Fasilitas Kredit / SLIK OJK</h3>
            <p class="text-sm text-gray-600 mt-0.5">Catatan pinjaman debitur di lembaga keuangan lain.</p>
        </div>
        @if(!$isReadOnly && !$showForm)
            <div class="flex items-center gap-2">
                <button type="button" wire:click="openImportModal"
                    class="inline-flex items-center px-3.5 py-2.5 text-sm font-semibold text-blue-700 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 shadow-sm transition-all">
                    <svg class="w-4 h-4 mr-1.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    Import SLIK
                </button>
                <button type="button" wire:click="openCreateForm"
                    class="inline-flex items-center px-4 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-md hover:shadow-blue-500/20 transition-all">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah SLIK
                </button>
            </div>
        @endif
    </div>

    <!-- Inline Form for Create / Edit Loan -->
    @if($showForm && !$isReadOnly)
        <div class="bg-gray-50/90 border border-blue-200 rounded-xl p-6 shadow-inner space-y-4">
            <div class="flex justify-between items-center border-b border-gray-200 pb-3">
                <h4 class="text-base font-bold text-gray-900">
                    {{ $editingLoanId ? 'Edit Pinjaman SLIK' : 'Tambah Pinjaman SLIK Baru' }}
                </h4>
                <div class="flex items-center gap-2">
                    @if(!$editingLoanId)
                        <button type="button" wire:click="openImportModal"
                            class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 transition-all">
                            <svg class="w-3.5 h-3.5 mr-1 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            Isi dari File SLIK (.txt/.json)
                        </button>
                    @endif
                    <button type="button" wire:click="resetLoanForm" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Bank / Lembaga <span
                            class="text-red-500">*</span></label>
                    <input type="text" wire:model="bank_name" placeholder="Contoh: Bank BRI / BCA / Adira"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Plafon Awal (Rp) <span
                            class="text-red-500">*</span></label>
                    <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'original_amount')" x-model="display"
                        @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()"
                        placeholder="0"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-semibold text-gray-900">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Baki Debet / Outstanding (Rp) <span
                            class="text-red-500">*</span></label>
                    <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'outstanding_balance')"
                        x-model="display" @input="update($event)" @blur="flush()"
                        @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-semibold text-gray-900">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Kolektibilitas <span
                            class="text-red-500">*</span></label>
                    <select wire:model="collectibility"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="Lancar">1 - Lancar</option>
                        <option value="DPK">2 - Dalam Perhatian Khusus (DPK)</option>
                        <option value="Kurang Lancar">3 - Kurang Lancar</option>
                        <option value="Diragukan">4 - Diragukan</option>
                        <option value="Macet">5 - Macet</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Suku Bunga (% p.a)</label>
                    <input type="number" step="0.01" wire:model.live.debounce.300ms="interest_rate"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Metode Bunga</label>
                    <select wire:model.live="interest_method"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="Flat">Flat</option>
                        <option value="Efektif">Efektif</option>
                        <option value="Anuitas">Anuitas</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tgl Realisasi</label>
                    <input type="date" wire:model.live="realization_date"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tgl Jatuh Tempo</label>
                    <input type="date" wire:model.live="maturity_date"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Jangka Waktu (Bulan)</label>
                    <input type="number" wire:model.live.debounce.300ms="term_months" min="0"
                        class="w-full p-2.5 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div class="md:col-span-3 bg-white p-4 rounded-xl border border-gray-200">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                        <label class="text-xs font-bold text-gray-800 flex items-center gap-1.5">
                            <span>Angsuran per Bulan (Rp) <span class="text-red-500">*</span></span>
                            @if($installmentHint > 0 && ($installment_amount == $installmentHint || empty($installment_amount)))
                                <span
                                    class="text-[10px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full font-semibold border border-emerald-200">
                                    ✓ Otomatis terhitung
                                </span>
                            @endif
                        </label>
                        @if($installmentHint > 0)
                            <button type="button" wire:click="useHint"
                                class="text-xs text-blue-600 hover:text-blue-800 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                Gunakan Hasil Hitung: Rp {{ number_format($installmentHint, 0, ',', '.') }}
                            </button>
                        @endif
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-center">
                        <div>
                            <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'installment_amount')"
                                x-model="display" @input="update($event)" @blur="flush()"
                                @focus="if (display === '0' || !display) $el.select()"
                                placeholder="Otomatis terhitung dari bunga &amp; tenor"
                                class="w-full p-2.5 text-base bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 font-bold text-gray-900">
                        </div>
                        <p class="text-xs text-gray-500">
                            Apabila dikosongkan atau diisi 0, sistem akan otomatis menyimpan hasil kalkulasi bunga &amp;
                            tenor (Rp {{ number_format($installmentHint, 0, ',', '.') }}).
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200">
                <button type="button" wire:click="resetLoanForm"
                    class="px-4 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-all">
                    Batal
                </button>
                <button type="button" wire:click="saveLoan"
                    class="px-5 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-all shadow-sm">
                    {{ $editingLoanId ? 'Simpan Perubahan' : 'Tambahkan Pinjaman' }}
                </button>
            </div>
        </div>
    @endif

    <!-- Table of Loans -->
    <div class="overflow-x-auto rounded-lg border border-gray-200 shadow-sm">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3 text-left">Bank / Lembaga</th>
                    <th class="px-4 py-3 text-right">Plafon Awal</th>
                    <th class="px-4 py-3 text-right">Baki Debet</th>
                    <th class="px-4 py-3 text-center">Kol</th>
                    <th class="px-4 py-3 text-center">Bunga / Tenor</th>
                    <th class="px-4 py-3 text-right">Angsuran / Bln</th>
                    @if(!$isReadOnly)
                        <th class="px-4 py-3 text-center">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                @forelse($loans as $loan)
                    <tr wire:key="slik-loan-{{ $loan->id }}" class="hover:bg-gray-50/80 transition-colors">
                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $loan->bank_name }}</td>
                        <td class="px-4 py-3 text-right text-gray-600">Rp
                            {{ number_format($loan->original_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-gray-900">Rp
                            {{ number_format($loan->outstanding_balance, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            @php
                                $badgeClass = match ($loan->collectibility) {
                                    'Lancar' => 'bg-green-100 text-green-800 border-green-200',
                                    'DPK' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                    'Kurang Lancar' => 'bg-orange-100 text-orange-800 border-orange-200',
                                    default => 'bg-red-100 text-red-800 border-red-200'
                                };
                            @endphp
                            <span
                                class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full border {{ $badgeClass }}">
                                {{ $loan->collectibility }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center text-xs text-gray-600">
                            {{ $loan->interest_rate }}% ({{ $loan->interest_method }})<br>
                            {{ $loan->term_months }} bln
                        </td>
                        <td class="px-4 py-3 text-right font-medium text-gray-900">
                            Rp {{ number_format($loan->installment_amount, 0, ',', '.') }}
                        </td>
                        @if(!$isReadOnly)
                            <td class="px-4 py-3 text-center space-x-1 whitespace-nowrap">
                                <button type="button" wire:click="editLoan({{ $loan->id }})" title="Edit Pinjaman"
                                    class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded transition-colors cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                <button type="button" @click="
                                                                Swal.fire({
                                                                    title: 'Hapus Pinjaman?',
                                                                    text: 'Apakah Anda yakin ingin menghapus data pinjaman {{ addslashes($loan->bank_name) }}?',
                                                                    icon: 'warning',
                                                                    showCancelButton: true,
                                                                    confirmButtonColor: '#dc2626',
                                                                    cancelButtonColor: '#6b7280',
                                                                    confirmButtonText: 'Ya, Hapus',
                                                                    cancelButtonText: 'Batal'
                                                                }).then((result) => {
                                                                    if (result.isConfirmed) {
                                                                        $wire.deleteLoan({{ $loan->id }});
                                                                    }
                                                                })
                                                            " title="Hapus Pinjaman"
                                    class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded transition-colors cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $isReadOnly ? 6 : 7 }}" class="px-4 py-8 text-center text-gray-500 italic">
                            Belum ada fasilitas pinjaman SLIK yang dicatat untuk evaluasi ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($loans->isNotEmpty())
                <tfoot class="bg-gray-50 font-semibold text-xs border-t border-gray-200">
                    <tr>
                        <td class="px-4 py-3">Total ({{ $loans->count() }} Pinjaman)</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($loans->sum('original_amount'), 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900">Rp
                            {{ number_format($loans->sum('outstanding_balance'), 0, ',', '.') }}
                        </td>
                        <td colspan="2"></td>
                        <td class="px-4 py-3 text-right text-gray-900">Rp
                            {{ number_format($loans->sum('installment_amount'), 0, ',', '.') }}
                        </td>
                        @if(!$isReadOnly)
                            <td></td>
                        @endif
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <!-- Complete Stage Action -->
    @if(!$isReadOnly)
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 pt-4 border-t border-gray-200">
            <button type="button" wire:click="completeStage"
                class="inline-flex items-center px-6 py-3 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-md hover:shadow-blue-500/30 transition-all">
                Simpan & Lanjut ke Cash Flow
                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
            </button>
        </div>
    @endif

    <!-- Modal Import SLIK (.txt / .json) - Fullscreen Canvas Teleported to Body -->
    <template x-teleport="body">
        <div x-data="slikFileImporter()" x-show="$wire.showImportModal" x-cloak style="display: none;"
            @keydown.escape.window="if ($wire.showImportModal) closeModal()"
            class="fixed inset-0 z-[100] w-screen h-screen flex flex-col bg-slate-50 text-gray-900 overflow-hidden"
            role="dialog" aria-modal="true" aria-labelledby="slik-import-modal-title"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">

            <!-- Fullscreen Header Bar -->
            <header
                class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between shrink-0 shadow-xs z-20">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div
                        class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center shadow-md shadow-blue-500/20 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 id="slik-import-modal-title"
                                class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                                Import Fasilitas Pinjaman dari File SLIK
                            </h3>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                OJK / iDeb Parser
                            </span>
                            <span class="text-xs text-gray-400 hidden sm:inline">•</span>
                            <span class="text-xs text-gray-600 font-medium hidden sm:inline">
                                Debitur: <strong
                                    class="text-gray-900">{{ $evaluation->customer?->name ?? 'Nasabah' }}</strong>
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5 truncate">
                            Mendukung file teks (.txt) atau format JSON hasil cetak / ekspor Sistem Layanan Informasi
                            Keuangan (SLIK) OJK
                        </p>
                    </div>
                </div>

                <!-- Right Controls -->
                <div class="flex items-center gap-3 shrink-0">
                    <span
                        class="hidden md:inline-flex items-center gap-1 text-[11px] font-medium text-gray-400 bg-gray-100 px-2.5 py-1 rounded-lg border border-gray-200">
                        <kbd class="font-sans font-semibold">Esc</kbd> untuk menutup
                    </span>
                    <button type="button" @click="closeModal()"
                        class="p-2 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-xl transition-all cursor-pointer"
                        title="Tutup Modal (Esc)">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </header>

            <!-- Fullscreen Scrollable Body Area -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-slate-50/70">
                <div class="max-w-5xl mx-auto space-y-6">

                    <!-- Mode Workspace Card -->
                    <div class="bg-white border border-gray-200/90 rounded-2xl shadow-xs overflow-hidden">
                        <!-- Tabs Navigation -->
                        <div
                            class="border-b border-gray-200 bg-gray-50/70 px-6 py-2.5 flex items-center justify-between flex-wrap gap-2">
                            <nav class="flex gap-2" aria-label="Tabs">
                                <button type="button" @click="activeTab = 'file'"
                                    :class="activeTab === 'file' ? 'bg-white text-blue-700 shadow-sm border-gray-200 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60 border-transparent font-medium'"
                                    class="px-4 py-2 rounded-xl text-xs flex items-center gap-2 border transition-all cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                    </svg>
                                    <span>Unggah File SLIK (.txt / .json)</span>
                                </button>
                                <button type="button" @click="activeTab = 'paste'"
                                    :class="activeTab === 'paste' ? 'bg-white text-blue-700 shadow-sm border-gray-200 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-white/60 border-transparent font-medium'"
                                    class="px-4 py-2 rounded-xl text-xs flex items-center gap-2 border transition-all cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Tempel Teks JSON iDeb</span>
                                </button>
                            </nav>

                            <div class="text-[11px] text-gray-500 font-medium">
                                <span x-show="activeTab === 'file'">Format didukung: <strong>.txt, .json</strong></span>
                                <span x-show="activeTab === 'paste'">Format: <strong>JSON Array / Object
                                        SLIK</strong></span>
                            </div>
                        </div>

                        <div class="p-6 md:p-8">
                            <!-- TAB 1: File Upload -->
                            <div x-show="activeTab === 'file'" class="space-y-4">
                                <!-- Dropzone when no file selected -->
                                <template x-if="!fileName">
                                    <div @dragover.prevent="isDragging = true" @dragleave.prevent="isDragging = false"
                                        @drop.prevent="handleDrop($event)"
                                        :class="isDragging ? 'border-blue-500 bg-blue-50/60 ring-4 ring-blue-500/10' : 'border-gray-300 hover:border-blue-400 bg-slate-50/50 hover:bg-blue-50/20'"
                                        class="border-2 border-dashed rounded-2xl p-10 md:p-14 text-center cursor-pointer transition-all flex flex-col items-center justify-center group"
                                        @click="$refs.fileInput.click()">
                                        <input type="file" x-ref="fileInput" @change="handleFileSelect($event)"
                                            accept=".txt,.json" class="hidden">

                                        <div
                                            class="w-16 h-16 rounded-2xl bg-blue-100/80 text-blue-600 flex items-center justify-center mb-4 group-hover:scale-110 group-hover:bg-blue-600 group-hover:text-white transition-all shadow-sm">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                            </svg>
                                        </div>

                                        <h4 class="text-base font-bold text-gray-800">
                                            Klik untuk memilih file, atau drag &amp; drop file ke sini
                                        </h4>
                                        <p class="text-xs text-gray-500 mt-1 max-w-md">
                                            Pilih file <span class="font-bold text-blue-700">.txt</span> atau <span
                                                class="font-bold text-blue-700">.json</span> hasil ekspor dari aplikasi
                                            SLIK OJK / iDeb Viewer.
                                        </p>

                                        <div class="mt-4 flex items-center gap-2">
                                            <span
                                                class="px-4 py-2 bg-white text-blue-600 border border-blue-200 rounded-xl text-xs font-bold shadow-xs group-hover:bg-blue-600 group-hover:text-white group-hover:border-blue-600 transition-all">
                                                Pilih File SLIK
                                            </span>
                                        </div>
                                    </div>
                                </template>

                                <!-- Selected File Information Card -->
                                <template x-if="fileName">
                                    <div class="space-y-4">
                                        <div
                                            class="bg-emerald-50/60 border border-emerald-200 rounded-2xl p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                            <div class="flex items-center gap-3.5">
                                                <div
                                                    class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                                    <svg class="w-6 h-6" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                </div>
                                                <div>
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <h5 class="text-sm font-bold text-gray-900" x-text="fileName">
                                                        </h5>
                                                        <span
                                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                            Siap Diproses
                                                        </span>
                                                    </div>
                                                    <p class="text-xs text-gray-600 mt-0.5">
                                                        Ukuran: <strong x-text="fileSize"></strong>
                                                        <span class="mx-1.5">•</span>
                                                        Panjang Karakter: <strong
                                                            x-text="fileContent ? fileContent.length.toLocaleString() : '0'"></strong>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-2 shrink-0">
                                                <input type="file" x-ref="changeFileInput"
                                                    @change="handleFileSelect($event)" accept=".txt,.json"
                                                    class="hidden">
                                                <button type="button" @click="$refs.changeFileInput.click()"
                                                    class="px-3.5 py-2 text-xs font-semibold text-blue-700 bg-white border border-blue-200 rounded-xl hover:bg-blue-50 transition-all cursor-pointer">
                                                    Ganti File
                                                </button>
                                                <button type="button" @click="removeFile()"
                                                    class="px-3.5 py-2 text-xs font-semibold text-red-600 bg-white border border-red-200 rounded-xl hover:bg-red-50 transition-all cursor-pointer">
                                                    Hapus File
                                                </button>
                                            </div>
                                        </div>

                                        <!-- File Content Snippet Preview -->
                                        <div
                                            class="border border-gray-200 rounded-2xl overflow-hidden bg-white shadow-xs">
                                            <div
                                                class="bg-gray-100/80 px-4 py-2.5 border-b border-gray-200 flex items-center justify-between text-xs text-gray-600">
                                                <span class="font-semibold flex items-center gap-1.5">
                                                    <span>📄 Pratinjau Isi File (Snippet Awal)</span>
                                                </span>
                                                <span class="font-mono text-[11px] text-gray-400">500 Karakter
                                                    Pertama</span>
                                            </div>
                                            <pre class="p-4 text-xs font-mono text-gray-700 bg-gray-50/50 overflow-x-auto max-h-48 leading-relaxed whitespace-pre-wrap select-text"
                                                x-text="previewSnippet || 'Memuat pratinjau...'"></pre>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- TAB 2: Paste JSON -->
                            <div x-show="activeTab === 'paste'" class="space-y-3">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                                        Teks JSON SLIK / iDeb
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="pasteFromClipboard()"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-200 rounded-xl hover:bg-blue-100 transition-all cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                            </svg>
                                            Tempel dari Clipboard
                                        </button>
                                        <button type="button" @click="pasteText = ''" x-show="pasteText"
                                            class="px-3 py-1.5 text-xs font-semibold text-red-600 bg-red-50 border border-red-200 rounded-xl hover:bg-red-100 transition-all cursor-pointer">
                                            Bersihkan Teks
                                        </button>
                                    </div>
                                </div>

                                <textarea x-model="pasteText" rows="14"
                                    placeholder="Tempel seluruh isi teks JSON SLIK di sini...&#10;Contoh format JSON SLIK:&#10;{&#10;  &quot;fasilitas&quot;: [ ... ]&#10;}"
                                    class="w-full p-4 text-xs font-mono bg-white border border-gray-300 rounded-2xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 leading-relaxed shadow-inner select-text"></textarea>

                                <div class="flex items-center justify-between text-xs text-gray-500 px-1">
                                    <span>Pastikan teks berformat JSON lengkap dari kurung buka <code
                                            class="text-blue-600 font-bold">{</code> sampai kurung tutup <code
                                            class="text-blue-600 font-bold">}</code></span>
                                    <span x-show="pasteText" class="font-mono text-gray-600">
                                        Panjang: <strong x-text="pasteText.length.toLocaleString()"></strong> karakter
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            <!-- Sticky Fullscreen Footer -->
            <footer
                class="bg-white border-t border-gray-200 px-6 sm:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-4 shrink-0 shadow-xs z-20">
                <div class="flex items-center gap-2 text-xs text-gray-500">
                    <span class="w-2.5 h-2.5 rounded-full"
                        :class="(activeTab === 'file' ? fileName : pasteText.trim()) ? 'bg-emerald-500 ring-2 ring-emerald-200' : 'bg-gray-300'"></span>
                    <template x-if="activeTab === 'file'">
                        <span
                            x-text="fileName ? 'File siap diproses: ' + fileName + ' (' + fileSize + ')' : 'Silakan pilih atau jatuhkan file SLIK (.txt / .json) di atas'"></span>
                    </template>
                    <template x-if="activeTab === 'paste'">
                        <span
                            x-text="pasteText.trim() ? 'Teks JSON terisi (' + pasteText.length.toLocaleString() + ' karakter)' : 'Silakan tempel teks JSON SLIK pada area di atas'"></span>
                    </template>
                </div>

                <div class="flex items-center gap-3">
                    <button type="button" @click="closeModal()"
                        class="px-5 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="submitImport()"
                        :disabled="isProcessing || (activeTab === 'file' ? !fileContent : !pasteText.trim())"
                        class="inline-flex items-center px-6 py-2.5 text-xs font-bold text-white bg-blue-600 rounded-xl hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-md hover:shadow-blue-500/25 cursor-pointer">
                        <svg x-show="isProcessing" class="w-4 h-4 mr-2 animate-spin" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <span x-text="isProcessing ? 'Memproses File SLIK...' : 'Proses & Masukkan ke SLIK'"></span>
                        <svg x-show="!isProcessing" class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </div>
            </footer>
        </div>
    </template>

    <script>
        function slikFileImporter() {
            return {
                activeTab: 'file',
                isDragging: false,
                isProcessing: false,
                fileContent: '',
                fileName: '',
                fileSize: '',
                pasteText: '',
                previewSnippet: '',

                init() {
                    this.$watch('$wire.showImportModal', (value) => {
                        if (value) {
                            this.activeTab = 'file';
                            this.resetData();
                        }
                    });
                },

                closeModal() {
                    this.$wire.closeImportModal();
                    this.resetData();
                },

                resetData() {
                    this.fileContent = '';
                    this.fileName = '';
                    this.fileSize = '';
                    this.pasteText = '';
                    this.previewSnippet = '';
                    this.isProcessing = false;
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.value = '';
                    }
                    if (this.$refs.changeFileInput) {
                        this.$refs.changeFileInput.value = '';
                    }
                },

                handleFileSelect(event) {
                    const file = event.target.files[0];
                    if (file) this.loadFile(file);
                },

                handleDrop(event) {
                    this.isDragging = false;
                    const file = event.dataTransfer.files[0];
                    if (file) this.loadFile(file);
                },

                loadFile(file) {
                    this.fileName = file.name;
                    this.fileSize = (file.size / 1024).toFixed(1) + ' KB';
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.fileContent = e.target.result;
                        this.previewSnippet = (this.fileContent || '').slice(0, 500);
                    };
                    reader.readAsText(file);
                },

                removeFile() {
                    this.fileName = '';
                    this.fileSize = '';
                    this.fileContent = '';
                    this.previewSnippet = '';
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.value = '';
                    }
                    if (this.$refs.changeFileInput) {
                        this.$refs.changeFileInput.value = '';
                    }
                },

                async pasteFromClipboard() {
                    try {
                        const text = await navigator.clipboard.readText();
                        if (text) {
                            this.pasteText = text;
                        }
                    } catch (err) {
                        console.warn('Clipboard read error:', err);
                    }
                },

                submitImport() {
                    if (this.activeTab === 'file') {
                        if (!this.fileContent) {
                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'File Belum Dipilih',
                                    text: 'Silakan pilih file .txt atau .json terlebih dahulu.',
                                });
                            } else {
                                alert('Silakan pilih file .txt atau .json terlebih dahulu.');
                            }
                            return;
                        }
                        this.isProcessing = true;
                        this.$wire.importSlikContent(this.fileContent).finally(() => {
                            this.isProcessing = false;
                        });
                    } else {
                        const text = (this.pasteText || '').trim();
                        if (!text) {
                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Teks Kosong',
                                    text: 'Silakan tempel teks JSON SLIK terlebih dahulu.',
                                });
                            } else {
                                alert('Silakan tempel teks JSON SLIK terlebih dahulu.');
                            }
                            return;
                        }
                        this.isProcessing = true;
                        this.$wire.importSlikContent(text).finally(() => {
                            this.isProcessing = false;
                        });
                    }
                }
            };
        }
    </script>
</div>