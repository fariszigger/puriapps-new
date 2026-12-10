<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                <span class="p-2 bg-blue-100 text-blue-700 rounded-xl text-base">📥</span>
                Antrian Persetujuan Evaluasi (Approval Queue)
            </h2>
            <p class="text-xs text-gray-500 mt-1">
                Daftar pengajuan evaluasi kredit berstatus <strong>Pending</strong> yang menunggu keputusan persetujuan.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('v2.evaluations.approvals.pipeline') }}"
                class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-all">
                📊 Lihat Pipeline Keseluruhan
            </a>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="bg-white/80 backdrop-blur-md rounded-2xl p-4 border border-gray-200 shadow-sm flex items-center justify-between gap-4">
        <div class="relative w-full max-w-md">
            <input type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari No. Pengajuan, Nama Debitur, atau Nama AO..."
                class="w-full text-xs rounded-xl border-gray-300 pl-9 pr-4 py-2 focus:border-blue-500 focus:ring-blue-500">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
        </div>
        <div class="text-xs text-gray-500 font-semibold whitespace-nowrap">
            Total Pending: <span class="text-blue-600 font-bold font-mono">{{ $evaluations->total() }}</span>
        </div>
    </div>

    <!-- Queue Table -->
    <div class="bg-white/90 backdrop-blur-md rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-gray-50/80 text-gray-500 uppercase tracking-wider text-[10px] font-bold border-b border-gray-200">
                        <th class="p-4">No. Pengajuan</th>
                        <th class="p-4">Debitur</th>
                        <th class="p-4">Petugas AO</th>
                        <th class="p-4">Permohonan Pinjaman</th>
                        <th class="p-4">Skor &amp; Agunan</th>
                        <th class="p-4">Waktu Dikirim</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($evaluations as $item)
                        <tr class="hover:bg-blue-50/40 transition-colors">
                            <td class="p-4 font-mono font-bold text-gray-900">
                                {{ $item->application_id }}
                            </td>
                            <td class="p-4">
                                <strong class="text-gray-900 block text-xs">{{ $item->customer?->name ?? 'N/A' }}</strong>
                                <span class="text-[11px] text-gray-400">{{ $item->customer?->identity_number }}</span>
                            </td>
                            <td class="p-4 text-gray-700">
                                {{ $item->user?->name ?? 'N/A' }}
                            </td>
                            <td class="p-4">
                                <strong class="text-blue-900 font-mono text-xs block">Rp {{ number_format($item->loan_amount, 0, ',', '.') }}</strong>
                                <span class="text-[11px] text-gray-500">{{ $item->loan_term_months }} bln • {{ $item->loan_scheme }}</span>
                            </td>
                            <td class="p-4">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">
                                        Skor: {{ number_format($item->final_score, 2) }}
                                    </span>
                                    <span class="text-[11px] text-gray-500">
                                        {{ $item->collaterals->count() }} Agunan
                                    </span>
                                </div>
                            </td>
                            <td class="p-4 text-[11px] text-gray-500">
                                {{ $item->submitted_at ? date('d/m/Y H:i', strtotime($item->submitted_at)) : '-' }}
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('v2.evaluations.show', $item) }}"
                                        class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-sm transition-all">
                                        Review &amp; Putuskan →
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-xs text-gray-400 italic">
                                Tidak ada antrian persetujuan evaluasi saat ini. Semua permohonan telah diproses!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($evaluations->hasPages())
            <div class="p-4 border-t border-gray-100">
                {{ $evaluations->links() }}
            </div>
        @endif
    </div>
</div>
