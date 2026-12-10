<div class="bg-white/95 backdrop-blur-md rounded-2xl p-6 border-2 border-indigo-200 shadow-md space-y-4">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 pb-3 border-b border-gray-100">
        <div class="flex items-center gap-2">
            <span class="p-2 bg-indigo-100 text-indigo-700 rounded-lg text-sm">⚖️</span>
            <div>
                <h4 class="font-bold text-gray-900 text-sm">Panel Keputusan Komite Kredit / Supervisor</h4>
                <p class="text-[11px] text-gray-500">Status evaluasi saat ini: <strong class="uppercase text-indigo-900">{{ $evaluation->approval_status }}</strong></p>
            </div>
        </div>

        @if($canCancel)
            <button type="button"
                wire:click="cancelDecision"
                wire:confirm="Yakin ingin membatalkan keputusan ini? Status evaluasi akan kembali ke status Pending."
                class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-bold shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                <span>↺</span> Batalkan Keputusan (Kembalikan ke Pending)
            </button>
        @elseif($canRevoke)
            <button type="button"
                wire:click="revokeDecision"
                wire:confirm="Yakin ingin membatalkan keputusan ini? Evaluasi akan kembali ke status pending (hanya dapat dilakukan dalam 24 jam)."
                class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
                <span>↺</span> Batalkan Keputusan (≤24 Jam)
            </button>
        @endif
    @php
        $prudential = $evaluation->getPrudentialChecks();
    @endphp

    @if($prudential['has_knockout'])
        <div class="p-3 bg-rose-50 border border-rose-300 rounded-xl flex items-start gap-2.5 text-xs text-rose-950">
            <span class="text-base">⛔</span>
            <div>
                <strong class="font-bold">PERINGATAN PRUDENSIAL (KNOCK-OUT TERDETEKSI):</strong>
                <p class="text-[11px] mt-0.5 text-rose-800">
                    Evaluasi ini memicu indikator risiko batas kredit (knock-out). Menyetujui pinjaman ini memerlukan telaah risiko mendalam atau eskalasi wewenang Direksi.
                </p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    @foreach($prudential['rules'] as $r)
                        @if($r['status'] === 'knockout')
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-200 text-rose-900 border border-rose-300">
                                ⛔ {{ $r['name'] }}: {{ $r['value'] }}
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @elseif($prudential['has_warning'])
        <div class="p-3 bg-amber-50 border border-amber-300 rounded-xl flex items-start gap-2.5 text-xs text-amber-950">
            <span class="text-base">⚠️</span>
            <div>
                <strong class="font-bold">PERHATIAN MITIGASI RISIKO BPR:</strong>
                <p class="text-[11px] mt-0.5 text-amber-800">
                    Terdapat parameter kredit yang berada di zona waspada. Pastikan syarat persetujuan komite mencakup mitigasi yang memadai.
                </p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    @foreach($prudential['rules'] as $r)
                        @if($r['status'] === 'warning')
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-200 text-amber-900 border border-amber-300">
                                ⚠️ {{ $r['name'] }}: {{ $r['value'] }}
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if($canDecide)
        <!-- Decision Buttons Group -->
        @if(!$action)
            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button type="button" wire:click="selectAction('approve')"
                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-2">
                    <span>✓</span> Setujui Pinjaman
                </button>
                <button type="button" wire:click="selectAction('return')"
                    class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-2">
                    <span>↩</span> Kembalikan ke AO
                </button>
                <button type="button" wire:click="selectAction('reject')"
                    class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-2">
                    <span>✕</span> Tolak Pinjaman
                </button>
            </div>
        @endif

        <!-- Action Form: Approve -->
        @if($action === 'approve')
            <form wire:submit.prevent="submitApprove" class="p-4 bg-emerald-50/50 rounded-xl border border-emerald-200 space-y-4 animate-in fade-in duration-150">
                <div class="flex justify-between items-center">
                    <h5 class="font-bold text-emerald-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <span>✓</span> Form Persetujuan Pinjaman (Approval)
                    </h5>
                    <button type="button" wire:click="cancelAction" class="text-xs text-gray-400 hover:text-gray-600">Batal</button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Plafond Disetujui (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" wire:model="approved_amount" class="w-full text-xs font-mono font-bold rounded-xl border-gray-300">
                        @error('approved_amount') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jangka Waktu (Bulan) <span class="text-red-500">*</span></label>
                        <input type="number" wire:model="approved_tenor" class="w-full text-xs font-mono font-bold rounded-xl border-gray-300">
                        @error('approved_tenor') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Suku Bunga (% p.a) <span class="text-red-500">*</span></label>
                        <input type="number" step="0.01" wire:model="approved_interest_rate" class="w-full text-xs font-mono font-bold rounded-xl border-gray-300">
                        @error('approved_interest_rate') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan / Syarat Persetujuan Komite</label>
                    <textarea wire:model="approval_note" rows="2" class="w-full text-xs rounded-xl border-gray-300" placeholder="Tambahkan catatan persyaratan pencairan atau rekomendasi..."></textarea>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="cancelAction" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow">
                        Konfirmasi Setujui Pinjaman
                    </button>
                </div>
            </form>
        @endif

        <!-- Action Form: Return (Kembalikan) -->
        @if($action === 'return')
            <form wire:submit.prevent="submitReturn" class="p-4 bg-amber-50/60 rounded-xl border border-amber-200 space-y-4 animate-in fade-in duration-150">
                <div class="flex justify-between items-center">
                    <h5 class="font-bold text-amber-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <span>↩</span> Form Pengembalian ke AO (Kembalikan untuk Perbaikan)
                    </h5>
                    <button type="button" wire:click="cancelAction" class="text-xs text-gray-400 hover:text-gray-600">Batal</button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan Instruksi Perbaikan untuk Petugas AO <span class="text-red-500">*</span></label>
                    <textarea wire:model="return_note" rows="3" class="w-full text-xs rounded-xl border-gray-300" placeholder="Tuliskan bagian data mana yang perlu diperbaiki / diverifikasi ulang oleh AO..."></textarea>
                    @error('return_note') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="cancelAction" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold shadow">
                        Kembalikan ke Draft AO
                    </button>
                </div>
            </form>
        @endif

        <!-- Action Form: Reject -->
        @if($action === 'reject')
            <form wire:submit.prevent="submitReject" class="p-4 bg-rose-50/60 rounded-xl border border-rose-200 space-y-4 animate-in fade-in duration-150">
                <div class="flex justify-between items-center">
                    <h5 class="font-bold text-rose-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <span>✕</span> Form Penolakan Pinjaman (Rejection)
                    </h5>
                    <button type="button" wire:click="cancelAction" class="text-xs text-gray-400 hover:text-gray-600">Batal</button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Alasan Standar Penolakan</label>
                    <select wire:model="rejection_reason" class="w-full text-xs rounded-xl border-gray-300">
                        <option value="">-- Pilih Alasan Penolakan (Opsional) --</option>
                        <option value="kredit_buruk">Riwayat kredit buruk (SLIK)</option>
                        <option value="arus_kas">Arus kas tidak mendukung angsuran</option>
                        <option value="agunan_kurang">Agunan tidak mencukupi / tidak marketable</option>
                        <option value="dokumen">Dokumen persyaratan tidak lengkap / tidak valid</option>
                        <option value="usaha">Kelayakan usaha dinilai berisiko tinggi</option>
                        <option value="bmpk">Melebihi BMPK</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Alasan &amp; Analisis Penolakan Komite <span class="text-red-500">*</span></label>
                    <textarea wire:model="approval_note" rows="3" class="w-full text-xs rounded-xl border-gray-300" placeholder="Jelaskan alasan penolakan permohonan pinjaman ini..."></textarea>
                    @error('approval_note') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="cancelAction" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold shadow">
                        Konfirmasi Tolak Pinjaman
                    </button>
                </div>
            </form>
        @endif
    @endif
</div>
