<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                <span class="p-2 bg-indigo-100 text-indigo-700 rounded-xl text-base">📊</span>
                Pipeline &amp; Status Evaluasi Kredit V2
            </h2>
            <p class="text-xs text-gray-500 mt-1">
                Ikhtisar komprehensif seluruh pengajuan evaluasi kredit dan tahapan progres di sistem.
            </p>
        </div>

        <div class="flex items-center gap-3">
            @can('approve evaluations')
                <a href="{{ route('v2.evaluations.approvals.queue') }}"
                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-2">
                    <span>📥</span> Buka Antrian Persetujuan
                    @if($counts['pending'] > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-white text-blue-700 text-[10px] font-black">{{ $counts['pending'] }}</span>
                    @endif
                </a>
            @endcan
        </div>
    </div>

    <!-- Metric Tabs -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <button type="button" wire:click="$set('statusFilter', 'all')"
            class="p-4 rounded-xl border text-left transition-all {{ $statusFilter === 'all' ? 'bg-indigo-50 border-indigo-300 ring-2 ring-indigo-400' : 'bg-white border-gray-200 hover:border-gray-300' }}">
            <span class="text-xs text-gray-500 block font-medium">Semua Evaluasi</span>
            <span class="text-lg font-black text-gray-900 font-mono">{{ $counts['all'] }}</span>
        </button>
        <button type="button" wire:click="$set('statusFilter', 'draft')"
            class="p-4 rounded-xl border text-left transition-all {{ $statusFilter === 'draft' ? 'bg-gray-100 border-gray-400 ring-2 ring-gray-400' : 'bg-white border-gray-200 hover:border-gray-300' }}">
            <span class="text-xs text-gray-500 block font-medium">Draft (Petugas AO)</span>
            <span class="text-lg font-black text-gray-700 font-mono">{{ $counts['draft'] }}</span>
        </button>
        <button type="button" wire:click="$set('statusFilter', 'pending')"
            class="p-4 rounded-xl border text-left transition-all {{ $statusFilter === 'pending' ? 'bg-amber-50 border-amber-300 ring-2 ring-amber-400' : 'bg-white border-gray-200 hover:border-gray-300' }}">
            <span class="text-xs text-amber-700 block font-medium">Pending Persetujuan</span>
            <span class="text-lg font-black text-amber-800 font-mono">{{ $counts['pending'] }}</span>
        </button>
        <button type="button" wire:click="$set('statusFilter', 'approved')"
            class="p-4 rounded-xl border text-left transition-all {{ $statusFilter === 'approved' ? 'bg-emerald-50 border-emerald-300 ring-2 ring-emerald-400' : 'bg-white border-gray-200 hover:border-gray-300' }}">
            <span class="text-xs text-emerald-700 block font-medium">Disetujui</span>
            <span class="text-lg font-black text-emerald-800 font-mono">{{ $counts['approved'] }}</span>
        </button>
        <button type="button" wire:click="$set('statusFilter', 'rejected')"
            class="p-4 rounded-xl border text-left transition-all {{ $statusFilter === 'rejected' ? 'bg-rose-50 border-rose-300 ring-2 ring-rose-400' : 'bg-white border-gray-200 hover:border-gray-300' }}">
            <span class="text-xs text-rose-700 block font-medium">Ditolak</span>
            <span class="text-lg font-black text-rose-800 font-mono">{{ $counts['rejected'] }}</span>
        </button>
    </div>

    <!-- Search Bar -->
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
            Menampilkan: <span class="text-blue-600 font-bold font-mono">{{ $evaluations->total() }}</span> data
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white/90 backdrop-blur-md rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-gray-50/80 text-gray-500 uppercase tracking-wider text-[10px] font-bold border-b border-gray-200">
                        <th class="p-4">No. Pengajuan</th>
                        <th class="p-4">Debitur</th>
                        <th class="p-4">Petugas AO</th>
                        <th class="p-4">Permohonan Pinjaman</th>
                        <th class="p-4">Tahapan Progres</th>
                        <th class="p-4">Status &amp; Keputusan</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($evaluations as $item)
                        @php
                            $status = $item->approval_status;
                            $statusBadgeClass = match($status) {
                                'approved' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                'rejected' => 'bg-rose-100 text-rose-800 border-rose-300',
                                'pending' => 'bg-amber-100 text-amber-800 border-amber-300',
                                default => 'bg-gray-100 text-gray-700 border-gray-300',
                            };
                        @endphp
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
                                <div class="flex items-center gap-1">
                                    @foreach($item->getStages() as $stg)
                                        @php
                                            $stgStatus = $item->getStageStatus($stg);
                                            $dotColor = match($stgStatus) {
                                                'completed' => 'bg-emerald-500',
                                                'warning' => 'bg-amber-500 animate-pulse',
                                                'open' => 'bg-blue-500',
                                                default => 'bg-gray-200',
                                            };
                                        @endphp
                                        <span class="w-2.5 h-2.5 rounded-full {{ $dotColor }}" title="{{ \App\Models\EvaluationV2::STAGE_LABELS[$stg] }}: {{ $stgStatus }}"></span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="p-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $statusBadgeClass }}">
                                    {{ $status }}
                                </span>
                                @if($item->approvalUser)
                                    <span class="block text-[10px] text-gray-400 mt-0.5">Oleh: {{ $item->approvalUser->name }}</span>
                                @endif
                            </td>
                            <td class="p-4 text-right">
                                <a href="{{ route('v2.evaluations.show', $item) }}"
                                    class="text-blue-600 hover:text-blue-800 font-bold text-xs">
                                    Detail →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-xs text-gray-400 italic">
                                Tidak ada data evaluasi yang sesuai filter.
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
