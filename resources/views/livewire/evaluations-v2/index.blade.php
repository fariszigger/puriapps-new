<div>
    <div class="w-full p-6 md:p-8 bg-white/40 backdrop-blur-md rounded-xl border border-white/50 shadow-xl mt-6 mb-8 space-y-6">
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">
                {{ $showTrash ? 'Sampah Evaluasi Kredit (V2)' : 'Daftar Evaluasi Kredit (V2)' }}
            </h1>
            <p class="text-sm text-gray-600 mt-1">
                Alur pengajuan dan evaluasi kelayakan kredit nasabah dengan arsitektur sequential reveal.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @can('restore', App\Models\EvaluationV2::class)
                <button type="button" wire:click="toggleTrash"
                    class="inline-flex items-center px-4 py-2.5 text-sm font-medium rounded-lg transition-all {{ $showTrash ? 'bg-gray-800 text-white' : 'bg-red-50 text-red-700 border border-red-200 hover:bg-red-100' }}">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    {{ $showTrash ? 'Kembali ke Daftar Utama' : 'Lihat Data Terhapus' }}
                </button>
            @endcan

            @can('create', App\Models\EvaluationV2::class)
                @if(!$showTrash)
                    <a href="{{ route('v2.evaluations.create') }}"
                        class="inline-flex items-center px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-md hover:shadow-blue-500/30 transition-all">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Buat Evaluasi Baru
                    </a>
                @endif
            @endcan
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 text-sm text-green-800 rounded-lg bg-green-100 border border-green-200 flex items-center gap-2">
            <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-4 text-sm text-amber-800 rounded-lg bg-amber-100 border border-amber-200 flex items-center gap-2">
            <svg class="w-5 h-5 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            {{ session('error') }}
        </div>
    @endif

    <!-- Supervisor / Kabag Portal KPI Cards -->
    @if(!$showTrash && auth()->user()->can('approve evaluations'))
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Card 1: Pending Approvals -->
            <button type="button" wire:click="setScope('pending_approval')"
                class="relative text-left p-4 rounded-xl border transition-all {{ $scopeFilter === 'pending_approval' ? 'bg-amber-50/90 border-amber-400 ring-2 ring-amber-400 shadow-md' : 'bg-white/80 hover:bg-amber-50/40 border-gray-200 shadow-sm' }}">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg {{ $counts['pending'] > 0 ? 'bg-amber-500 text-white' : 'bg-amber-100 text-amber-700' }} flex items-center justify-center font-bold text-lg">
                            ⏳
                        </div>
                        <div>
                            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Perlu Persetujuan</div>
                            <div class="text-2xl font-black text-gray-900">{{ $counts['pending'] }}</div>
                        </div>
                    </div>
                    @if($counts['pending'] > 0)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-amber-200 text-amber-800 animate-pulse">
                            Aksi Diperlukan
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-600 mt-2">
                    Evaluasi pinjaman yang menunggu keputusan persetujuan Kabag.
                </p>
            </button>

            <!-- Card 2: My Evaluations -->
            <button type="button" wire:click="setScope('mine')"
                class="relative text-left p-4 rounded-xl border transition-all {{ $scopeFilter === 'mine' ? 'bg-blue-50/90 border-blue-400 ring-2 ring-blue-400 shadow-md' : 'bg-white/80 hover:bg-blue-50/40 border-gray-200 shadow-sm' }}">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-lg">
                            ✍️
                        </div>
                        <div>
                            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Evaluasi Saya</div>
                            <div class="text-2xl font-black text-gray-900">{{ $counts['mine'] }}</div>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                        Mandiri
                    </span>
                </div>
                <p class="text-xs text-gray-600 mt-2">
                    Evaluasi yang Anda buat sendiri. Dapat diedit selama berstatus Draft.
                </p>
            </button>

            <!-- Card 3: All Evaluations -->
            <button type="button" wire:click="setScope('all')"
                class="relative text-left p-4 rounded-xl border transition-all {{ $scopeFilter === 'all' ? 'bg-indigo-50/90 border-indigo-400 ring-2 ring-indigo-400 shadow-md' : 'bg-white/80 hover:bg-indigo-50/40 border-gray-200 shadow-sm' }}">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-lg">
                            📁
                        </div>
                        <div>
                            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Semua Evaluasi</div>
                            <div class="text-2xl font-black text-gray-900">{{ $counts['all'] }}</div>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                        Seluruh
                    </span>
                </div>
                <p class="text-xs text-gray-600 mt-2">
                    Seluruh pengajuan kredit dari petugas AO di kantor Anda.
                </p>
            </button>
        </div>
    @endif

    <!-- Filters & Search -->
    <div class="flex flex-col md:flex-row items-center justify-between gap-4 bg-white/60 p-4 rounded-xl border border-white/80">
        <div class="w-full md:w-1/2 flex items-center gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="Cari Nasabah, No. Pengajuan, atau AO..."
                    class="w-full p-2.5 pl-10 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
            </div>

            @if(!$showTrash && auth()->user()->can('approve evaluations'))
                <div class="hidden lg:flex items-center bg-gray-100 p-1 rounded-lg text-xs font-medium">
                    <button type="button" wire:click="setScope('all')"
                        class="px-3 py-1.5 rounded-md transition-all {{ $scopeFilter === 'all' ? 'bg-white shadow text-gray-900 font-bold' : 'text-gray-600 hover:text-gray-900' }}">
                        Semua ({{ $counts['all'] }})
                    </button>
                    <button type="button" wire:click="setScope('pending_approval')"
                        class="px-3 py-1.5 rounded-md transition-all {{ $scopeFilter === 'pending_approval' ? 'bg-amber-500 text-white font-bold shadow' : 'text-gray-600 hover:text-amber-700' }}">
                        Pending ({{ $counts['pending'] }})
                    </button>
                    <button type="button" wire:click="setScope('mine')"
                        class="px-3 py-1.5 rounded-md transition-all {{ $scopeFilter === 'mine' ? 'bg-blue-600 text-white font-bold shadow' : 'text-gray-600 hover:text-blue-700' }}">
                        Saya ({{ $counts['mine'] }})
                    </button>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            @if(!$showTrash)
                @if(auth()->user()->can('approve evaluations') || auth()->user()->can('view all data'))
                    <select wire:model.live="aoFilter"
                        class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 py-2 px-3 pr-8">
                        <option value="">Semua AO</option>
                        @foreach($officers as $officer)
                            <option value="{{ $officer->id }}">
                                {{ $officer->name }}{{ $officer->code ? ' ('.$officer->code.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select wire:model.live="statusFilter"
                    class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 py-2 px-3 pr-8">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
            @endif

            <select wire:model.live="perPage"
                class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 py-2 px-3 pr-8">
                <option value="10">10 per halaman</option>
                <option value="25">25 per halaman</option>
                <option value="50">50 per halaman</option>
            </select>
        </div>
    </div>

    <!-- Table of Evaluations -->
    <div class="overflow-x-auto rounded-xl border border-gray-200/80 shadow-sm bg-white/90">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50/90 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3.5 text-left">No. Pengajuan</th>
                    <th class="px-4 py-3.5 text-left">AO</th>
                    <th class="px-4 py-3.5 text-left">Nasabah</th>
                    <th class="px-4 py-3.5 text-right">Plafon Dimohon</th>
                    <th class="px-4 py-3.5 text-center">Tenor</th>
                    <th class="px-4 py-3.5 text-center">Status</th>
                    @if(auth()->user()->can('approve evaluations'))
                        <th class="px-4 py-3.5 text-center">Memorandum</th>
                    @else
                        <th class="px-4 py-3.5 text-center">Progres Tahapan</th>
                    @endif
                    <th class="px-4 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                @forelse($evaluations as $item)
                    <tr class="hover:bg-gray-50/80 transition-colors">
                        <td class="px-4 py-3 font-mono font-medium text-xs text-blue-900 whitespace-nowrap">
                            <a href="{{ route('v2.evaluations.show', $item) }}" class="hover:underline">
                                {{ $item->application_id }}
                            </a>
                            <div class="text-[10px] text-gray-400">{{ $item->evaluation_date?->format('d/m/Y') }}</div>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                                <span class="font-medium text-gray-900">{{ $item->user?->name }}</span>
                                @if($item->user_id === auth()->id())
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700 border border-blue-200">
                                        Saya
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-gray-500">{{ $item->user?->code ?? '-' }}</div>
                        </td>

                        <td class="px-4 py-3">
                            <div class="font-bold text-gray-900">{{ $item->customer?->name }}</div>
                            <div class="text-xs text-gray-500 font-mono">{{ $item->customer?->identity_number }}</div>
                        </td>

                        <td class="px-4 py-3 text-right font-semibold text-gray-900 whitespace-nowrap">
                            Rp {{ number_format($item->loan_amount, 0, ',', '.') }}
                        </td>

                        <td class="px-4 py-3 text-center whitespace-nowrap text-xs text-gray-700">
                            {{ $item->loan_term_months }} bln
                        </td>

                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @php
                                $badge = match($item->approval_status) {
                                    'approved' => 'bg-green-100 text-green-800 border-green-200',
                                    'rejected' => 'bg-red-100 text-red-800 border-red-200',
                                    'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
                                    default => 'bg-gray-100 text-gray-800 border-gray-200'
                                };
                            @endphp
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full border {{ $badge }} uppercase">
                                {{ $item->approval_status }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if(auth()->user()->can('approve evaluations'))
                                {{-- For Kabag: Show "Review & Putuskan" for pending evaluations, or "Lihat" for decided/draft evaluations --}}
                                @if($item->approval_status === 'pending' && auth()->user()->can('decide', $item))
                                    <button type="button" wire:click="openPreviewModal({{ $item->id }})"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition-colors cursor-pointer"
                                        title="Buka Dokumen Memorandum untuk Evaluasi &amp; Keputusan">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Review &amp; Putuskan</span>
                                    </button>
                                @else
                                    <button type="button" wire:click="openPreviewModal({{ $item->id }})"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-blue-700 bg-blue-50 rounded-lg border border-blue-200 hover:bg-blue-100 hover:border-blue-300 shadow-2xs transition-all cursor-pointer"
                                        title="Buka Pratinjau Dokumen Memorandum Analisa Kredit">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Lihat</span>
                                    </button>
                                @endif
                            @else
                                <!-- Stage progress dropdown -->
                                <div x-data="{ open: false }" class="relative inline-block text-left">
                                    <button @click="open = !open" type="button"
                                        class="inline-flex items-center gap-1 bg-gray-50 hover:bg-gray-100 p-1.5 rounded-lg border border-gray-200 text-xs transition-colors">
                                        @foreach($item->getStages() as $stg)
                                            @php
                                                $stgStatus = $item->getStageStatus($stg);
                                                $icon = match($stgStatus) {
                                                    'completed' => '✓',
                                                    'warning' => '⚠️',
                                                    'open' => '→',
                                                    'locked' => '🔒',
                                                };
                                                $stgColor = match($stgStatus) {
                                                    'completed' => 'text-green-700 bg-green-100',
                                                    'warning' => 'text-amber-700 bg-amber-100',
                                                    'open' => 'text-blue-700 bg-blue-100',
                                                    'locked' => 'text-gray-400 bg-gray-100',
                                                };
                                            @endphp
                                            <span title="{{ $stageLabels[$stg] }}: {{ $stgStatus }}" class="inline-flex items-center justify-center w-5 h-5 rounded text-[10px] font-bold {{ $stgColor }}">
                                                {{ $icon }}
                                            </span>
                                        @endforeach
                                        <svg class="w-3.5 h-3.5 text-gray-500 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="open" @click.away="open = false" style="display: none;"
                                        class="origin-top-right absolute right-0 mt-2 w-56 rounded-xl shadow-lg bg-white ring-1 ring-black ring-opacity-5 divide-y divide-gray-100 focus:outline-none z-30 text-left">
                                        <div class="py-1">
                                            <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">Pilih Tahapan Evaluasi</div>
                                            @foreach($item->getStages() as $stg)
                                                @php
                                                    $stgStatus = $item->getStageStatus($stg);
                                                    $icon = match($stgStatus) {
                                                        'completed' => '✓',
                                                        'warning' => '⚠️',
                                                        'open' => '→',
                                                        'locked' => '🔒',
                                                    };
                                                    $stgColor = match($stgStatus) {
                                                        'completed' => 'text-green-700',
                                                        'warning' => 'text-amber-700 font-bold',
                                                        'open' => 'text-blue-700 font-bold',
                                                        'locked' => 'text-gray-400',
                                                    };
                                                @endphp
                                                <a href="{{ route('v2.evaluations.show', [$item, 'stage' => $stg]) }}"
                                                    class="group flex items-center justify-between px-3 py-2 text-xs hover:bg-gray-50 {{ $stgColor }}">
                                                    <span class="flex items-center gap-2">
                                                        <span>{{ $icon }}</span>
                                                        <span>{{ $stageLabels[$stg] }}</span>
                                                    </span>
                                                    <span class="text-[10px] capitalize opacity-70">{{ $stgStatus }}</span>
                                                </a>
                                            @endforeach
                                        </div>
                                        <div class="py-1">
                                            <a href="{{ route('v2.evaluations.print', $item) }}" target="_blank"
                                                class="flex items-center gap-2 px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 font-medium">
                                                <span>🖨️</span>
                                                <span>Cetak Memorandum Analisa Kredit</span>
                                            </a>
                                        </div>
                                        @can('renew', $item)
                                            <div class="py-1 border-t border-gray-100">
                                                <button type="button" wire:click="promptRenew({{ $item->id }})"
                                                    class="w-full text-left flex items-center gap-2 px-3 py-2 text-xs text-emerald-700 hover:bg-emerald-50 font-semibold">
                                                    <span>🔄</span>
                                                    <span>Perpanjang Pinjaman</span>
                                                </button>
                                            </div>
                                        @endcan
                                    </div>
                                </div>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-center whitespace-nowrap space-x-1">
                            @if($showTrash)
                                @can('restore', $item)
                                    <button type="button" wire:click="restore({{ $item->id }})"
                                        class="px-2.5 py-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 rounded border border-emerald-200 hover:bg-emerald-100 transition-colors">
                                        Pulihkan
                                    </button>
                                @endcan
                            @else
                                @php
                                    $hasExtraActions = false;
                                @endphp

                                {{-- Edit button (if owned draft) --}}
                                @if($item->user_id === auth()->id() && $item->approval_status === 'draft')
                                    @php $hasExtraActions = true; @endphp
                                    <a href="{{ route('v2.evaluations.show', $item) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 rounded-lg border border-blue-200 hover:bg-blue-100 transition-colors"
                                        title="Lanjutkan Pengisian Evaluasi Anda">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Edit
                                    </a>
                                @elseif(!auth()->user()->can('approve evaluations'))
                                    {{-- For non-Kabag (AO / Staff): Show Lihat & Cetak buttons --}}
                                    @php $hasExtraActions = true; @endphp
                                    <a href="{{ route('v2.evaluations.show', $item) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-700 bg-gray-50 rounded-lg border border-gray-200 hover:bg-gray-100 transition-colors"
                                        title="{{ $item->user_id !== auth()->id() ? 'Lihat Evaluasi (Read-only)' : 'Lihat Evaluasi' }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Lihat
                                    </a>

                                    <a href="{{ route('v2.evaluations.print', $item) }}" target="_blank"
                                        class="inline-flex items-center px-2 py-1.5 text-xs font-medium text-gray-700 bg-gray-50 rounded-lg border border-gray-200 hover:bg-gray-100 transition-colors"
                                        title="Cetak Memorandum Analisa Kredit">
                                        🖨️
                                    </a>
                                @endif

                                @can('renew', $item)
                                    @php $hasExtraActions = true; @endphp
                                    <button type="button" wire:click="promptRenew({{ $item->id }})"
                                        class="inline-flex items-center px-2 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 rounded-lg border border-emerald-200 hover:bg-emerald-100 transition-colors"
                                        title="Perpanjang Pinjaman">
                                        🔄
                                    </button>
                                @endcan

                                @can('cancelDecision', $item)
                                    @php $hasExtraActions = true; @endphp
                                    <button type="button" wire:click="cancelDecision({{ $item->id }})"
                                        wire:confirm="Yakin ingin membatalkan keputusan evaluasi ini? Status akan dikembalikan ke Pending."
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition-colors cursor-pointer"
                                        title="Batalkan Keputusan &amp; Kembalikan ke Pending">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                        <span>Batal Keputusan</span>
                                    </button>
                                @endcan

                                @can('delete', $item)
                                    @php $hasExtraActions = true; @endphp
                                    <button type="button" wire:click="delete({{ $item->id }})"
                                        wire:confirm="Yakin ingin menghapus evaluasi ini?"
                                        class="inline-flex items-center p-1.5 text-xs font-medium text-red-600 hover:text-red-800 hover:bg-red-50 rounded-lg transition-colors"
                                        title="Hapus">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                @endcan

                                @if(!$hasExtraActions)
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500 italic">
                            Tidak ada data evaluasi ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div>
        {{ $evaluations->links() }}
    </div>

    <!-- Job-type Guard Modal for Loan Renewal -->
    @if($renewingEvaluationId)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100 space-y-4">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-2xl mx-auto">
                    🔄
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-bold text-gray-900">Perpanjangan Pinjaman</h3>
                    <p class="text-sm text-gray-700 mt-2 font-medium">
                        Apakah status pekerjaan/usaha nasabah masih sama seperti evaluasi sebelumnya?
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        Jika status pekerjaan berubah (misal: karyawan beralih menjadi wirausaha), disarankan membuat evaluasi baru.
                    </p>
                </div>
                <div class="flex flex-col gap-2 pt-2">
                    <button type="button" wire:click="confirmRenew"
                        class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl text-sm shadow-md transition-all">
                        Ya, lanjutkan perpanjangan
                    </button>
                    <button type="button" wire:click="createFresh"
                        class="w-full py-2.5 px-4 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-xl text-sm transition-all">
                        Tidak, buat evaluasi baru
                    </button>
                    <button type="button" wire:click="cancelRenew"
                        class="w-full py-2 text-xs text-gray-400 hover:text-gray-600">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    @endif

    </div>

    <!-- Print Preview Iframe Modal for Kabag (Review & Decide) - Fullscreen Outside Card -->
    @if($previewEvaluationId && $previewEvaluation)
        <template x-teleport="body">
            <div wire:key="preview-modal-{{ $previewEvaluation->id }}"
                class="fixed inset-0 z-[99999] w-screen h-screen flex flex-col bg-gray-950 overflow-hidden m-0 p-0 select-none animate-in fade-in duration-150"
                x-data="{
                    iframeLoading: true,
                    hasScrolledToBottom: false,
                    isBrowserFullscreen: false,
                    init() {
                        this._msgHandler = (e) => {
                            if (e.data && e.data.type === 'IFRAME_SCROLLED_TO_BOTTOM') {
                                this.hasScrolledToBottom = true;
                            }
                        };
                        window.addEventListener('message', this._msgHandler);
                    },
                    destroy() {
                        if (this._msgHandler) {
                            window.removeEventListener('message', this._msgHandler);
                        }
                    },
                    onIframeLoad() {
                        this.iframeLoading = false;
                        this.attachScrollListener();
                    },
                    attachScrollListener() {
                        try {
                            const iframe = this.$refs.previewIframe;
                            if (!iframe || !iframe.contentWindow) return;
                            const win = iframe.contentWindow;
                            const doc = iframe.contentDocument || win.document;
                            
                            const onScroll = () => {
                                this.checkScroll();
                            };

                            win.addEventListener('scroll', onScroll, { passive: true });
                            if (doc) {
                                doc.addEventListener('scroll', onScroll, { passive: true });
                            }
                        } catch (e) {
                            // Do not force hasScrolledToBottom to true
                        }
                    },
                    checkScroll() {
                        if (this.hasScrolledToBottom) return;
                        try {
                            const iframe = this.$refs.previewIframe;
                            if (!iframe || !iframe.contentWindow) return;
                            const win = iframe.contentWindow;
                            const doc = iframe.contentDocument || win.document;
                            if (!doc) return;
                            
                            const scrollY = win.scrollY || (doc.documentElement && doc.documentElement.scrollTop) || 0;
                            const viewportHeight = win.innerHeight || (doc.documentElement && doc.documentElement.clientHeight) || 0;
                            const scrollHeight = Math.max(
                                doc.body ? doc.body.scrollHeight : 0,
                                doc.documentElement ? doc.documentElement.scrollHeight : 0
                            );

                            // Only consider at bottom when scrolled down (> 200px) and reached within 40px of document bottom
                            if (scrollY > 200 && scrollHeight > viewportHeight && (scrollY + viewportHeight >= scrollHeight - 40)) {
                                this.hasScrolledToBottom = true;
                            }
                        } catch (e) {
                            // Do not force hasScrolledToBottom to true
                        }
                    },
                    scrollToBottom() {
                        try {
                            const iframe = this.$refs.previewIframe;
                            if (iframe && iframe.contentWindow) {
                                const doc = iframe.contentDocument || iframe.contentWindow.document;
                                const scrollHeight = Math.max(
                                    doc.body ? doc.body.scrollHeight : 0,
                                    doc.documentElement ? doc.documentElement.scrollHeight : 0
                                );
                                iframe.contentWindow.scrollTo({
                                    top: scrollHeight,
                                    behavior: 'smooth'
                                });
                                setTimeout(() => {
                                    this.hasScrolledToBottom = true;
                                }, 700);
                            } else {
                                this.hasScrolledToBottom = true;
                            }
                        } catch (e) {
                            this.hasScrolledToBottom = true;
                        }
                    },
                reloadIframe() {
                    this.iframeLoading = true;
                    this.hasScrolledToBottom = false;
                    const iframe = this.$refs.previewIframe;
                    if (iframe) iframe.src = iframe.src;
                },
                printIframe() {
                    const iframe = this.$refs.previewIframe;
                    if (iframe && iframe.contentWindow) {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    }
                },
                toggleFullscreen() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen().catch(() => {});
                        this.isBrowserFullscreen = true;
                    } else {
                        if (document.exitFullscreen) {
                            document.exitFullscreen().catch(() => {});
                        }
                        this.isBrowserFullscreen = false;
                    }
                }
            }">
            <!-- Modal Top Header (Slim, Fullscreen Edge-to-Edge) -->
            <div class="bg-gray-900 text-white px-4 sm:px-6 py-2.5 flex items-center justify-between border-b border-gray-800 flex-shrink-0 z-20">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-blue-600/30 text-blue-400 flex items-center justify-center font-bold text-sm flex-shrink-0">
                        📄
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-bold text-white">Memorandum Analisa Kredit (MPK)</h3>
                            <span class="font-mono text-xs text-gray-400">{{ $previewEvaluation->application_id }}</span>
                            @php
                                $pBadge = match($previewEvaluation->approval_status) {
                                    'approved' => 'bg-emerald-900/60 text-emerald-300 border-emerald-700',
                                    'rejected' => 'bg-rose-900/60 text-rose-300 border-rose-700',
                                    'pending' => 'bg-amber-900/60 text-amber-300 border-amber-700',
                                    default => 'bg-gray-800 text-gray-300 border-gray-700'
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $pBadge }}">
                                {{ $previewEvaluation->approval_status }}
                            </span>
                            @if($previewEvaluation->approval_status === 'pending' && auth()->user()->can('decide', $previewEvaluation))
                                <template x-if="hasScrolledToBottom">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        ✓ Dokumen Ditinjau
                                    </span>
                                </template>
                            @endif
                        </div>
                        <p class="text-xs text-gray-400 truncate mt-0.5">
                            Nasabah: <strong class="text-gray-200">{{ $previewEvaluation->customer?->name }}</strong> • Plafon: Rp {{ number_format($previewEvaluation->loan_amount, 0, ',', '.') }} ({{ $previewEvaluation->loan_term_months }} bln) • AO: {{ $previewEvaluation->user?->name }}
                        </p>
                    </div>
                </div>

                <!-- Top Controls -->
                <div class="flex items-center gap-2 flex-shrink-0 ml-3">
                    <button type="button" @click="reloadIframe()"
                        class="px-2.5 py-1.5 text-xs text-gray-300 hover:text-white bg-gray-800 hover:bg-gray-700 rounded-lg border border-gray-700 transition-colors cursor-pointer inline-flex items-center gap-1"
                        title="Muat ulang pratinjau">
                        <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': iframeLoading }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span class="hidden sm:inline">Refresh</span>
                    </button>

                    <!-- Fullscreen Toggle (F11) -->
                    <button type="button" @click="toggleFullscreen()"
                        class="px-2.5 py-1.5 text-xs text-gray-300 hover:text-white bg-gray-800 hover:bg-gray-700 rounded-lg border border-gray-700 transition-colors cursor-pointer inline-flex items-center gap-1"
                        :title="isBrowserFullscreen ? 'Keluar Layar Penuh (F11)' : 'Layar Penuh (F11)'">
                        <template x-if="!isBrowserFullscreen">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                            </svg>
                        </template>
                        <template x-if="isBrowserFullscreen">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 9L4 4m0 0h4m-4 0v4m11 5l5 5m0 0h-4m4 0v-4m-5-11l5-5m0 0h-4m4 0v4M4 20l5-5m-5 5h4m-4 0v-4" />
                            </svg>
                        </template>
                        <span class="hidden md:inline" x-text="isBrowserFullscreen ? 'Kecilkan' : 'Layar Penuh'">Layar Penuh</span>
                    </button>

                    <a href="{{ route('v2.evaluations.print', $previewEvaluation) }}" target="_blank"
                        class="px-2.5 py-1.5 text-xs text-gray-300 hover:text-white bg-gray-800 hover:bg-gray-700 rounded-lg border border-gray-700 transition-colors hidden sm:inline-flex items-center gap-1"
                        title="Buka di tab browser baru">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span>Tab Baru</span>
                    </a>

                    <button type="button" @click="printIframe()"
                        class="px-3 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 rounded-lg shadow transition-colors inline-flex items-center gap-1 cursor-pointer"
                        title="Cetak Dokumen">
                        <span>🖨️</span>
                        <span>Cetak</span>
                    </button>

                    <button type="button" wire:click="closePreviewModal"
                        class="p-1.5 text-gray-400 hover:text-white hover:bg-gray-800 rounded-lg transition-colors cursor-pointer ml-1"
                        title="Tutup (Esc)">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <!-- Iframe Document Canvas (Scrollable, Fullscreen) -->
            <div class="flex-1 w-full bg-[#525659] relative overflow-hidden">
                <!-- Loading Indicator -->
                <div x-show="iframeLoading"
                    class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-gray-900/60 backdrop-blur-xs">
                    <div class="flex items-center gap-3 p-3 bg-white rounded-xl shadow-lg border border-gray-200">
                        <svg class="w-5 h-5 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span class="text-xs font-semibold text-gray-800">Memuat Dokumen Memorandum...</span>
                    </div>
                </div>

                <iframe x-ref="previewIframe"
                    src="{{ route('v2.evaluations.print', $previewEvaluation) }}?embedded=1"
                    @load="onIframeLoad()"
                    class="w-full h-full border-0 block"
                    title="Pratinjau Memorandum">
                </iframe>
            </div>

            <!-- MOST BOTTOM PART: Decision and Review Controls -->
            @if($previewEvaluation->approval_status === 'pending' && auth()->user()->can('decide', $previewEvaluation))
                <!-- Notice before scrolling to bottom -->
                <div x-show="!hasScrolledToBottom"
                    class="bg-gray-900 border-t border-gray-800 px-4 py-2.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-2xl flex-shrink-0 z-20">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold text-amber-400 uppercase tracking-wider">Verifikasi Kelayakan Dokumen:</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    Wajib Ditinjau Hingga Bagian Terbawah
                                </span>
                            </div>
                            <p class="text-xs text-gray-300 truncate mt-0.5">
                                Formulir keputusan persetujuan akan terbuka otomatis setelah Anda memeriksa dan menggulir dokumen hingga bagian paling bawah.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0 self-end sm:self-center">
                        <button type="button" @click="scrollToBottom()"
                            class="px-3.5 py-1.5 text-xs font-bold text-gray-900 bg-amber-400 hover:bg-amber-300 rounded-lg shadow transition-all flex items-center gap-1.5 cursor-pointer">
                            <span>Gulir ke Bawah</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <button type="button" wire:click="closePreviewModal"
                            class="px-3 py-1.5 text-xs font-semibold text-gray-300 hover:text-white bg-gray-800 hover:bg-gray-700 rounded-lg border border-gray-700 transition-colors cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>

                <!-- Approval Decision Form (Only shown when officer scrolled to bottom) -->
                <div x-show="hasScrolledToBottom"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 transform translate-y-4"
                    x-transition:enter-end="opacity-100 transform translate-y-0"
                    class="bg-white px-4 py-3 border-t border-gray-200 shadow-xl flex-shrink-0 z-20">
                    <div class="space-y-3">
                            <!-- Selector Row -->
                            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 pb-2 border-b border-gray-100">
                                <div>
                                    <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Keputusan Supervisor (Kabag):</span>
                                    <span class="text-xs text-gray-500 ml-1">Tentukan persetujuan setelah memeriksa dokumen di atas.</span>
                                </div>

                                <div class="flex items-center bg-gray-100 p-1 rounded-xl text-xs font-semibold w-full sm:w-auto">
                                    <button type="button" wire:click="setDecisionAction('approve')"
                                        class="flex-1 sm:flex-initial px-3.5 py-1.5 rounded-lg flex items-center justify-center gap-1.5 transition-all {{ $decisionAction === 'approve' ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'text-gray-600 hover:text-emerald-700' }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Setujui (Approve)
                                    </button>
                                    <button type="button" wire:click="setDecisionAction('reject')"
                                        class="flex-1 sm:flex-initial px-3.5 py-1.5 rounded-lg flex items-center justify-center gap-1.5 transition-all {{ $decisionAction === 'reject' ? 'bg-rose-600 text-white shadow-sm font-bold' : 'text-gray-600 hover:text-rose-700' }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Tolak (Reject)
                                    </button>
                                    <button type="button" wire:click="setDecisionAction('return')"
                                        class="flex-1 sm:flex-initial px-3.5 py-1.5 rounded-lg flex items-center justify-center gap-1.5 transition-all {{ $decisionAction === 'return' ? 'bg-amber-500 text-white shadow-sm font-bold' : 'text-gray-600 hover:text-amber-700' }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                        Kembalikan ke AO
                                    </button>
                                </div>
                            </div>

                            <!-- Action Input Form -->
                            @if($decisionAction === 'approve')
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 items-end">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Plafon Disetujui (Rp) <span class="text-red-500">*</span></label>
                                        <input type="number" wire:model="approved_amount"
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                                        @error('approved_amount') <span class="text-[10px] text-red-600 block">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Tenor (Bulan) <span class="text-red-500">*</span></label>
                                        <input type="number" wire:model="approved_tenor"
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                                        @error('approved_tenor') <span class="text-[10px] text-red-600 block">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Bunga (% p.a.) <span class="text-red-500">*</span></label>
                                        <input type="number" step="0.01" wire:model="approved_interest_rate"
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                                        @error('approved_interest_rate') <span class="text-[10px] text-red-600 block">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <button type="button" wire:click="submitDecision" wire:loading.attr="disabled"
                                            class="w-full py-2 px-3 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                                            <span wire:loading.remove wire:target="submitDecision">✓ Konfirmasi Setujui</span>
                                            <span wire:loading wire:target="submitDecision">Memproses...</span>
                                        </button>
                                    </div>
                                    <div class="sm:col-span-4">
                                        <input type="text" wire:model="approval_note"
                                            placeholder="Catatan persetujuan / syarat pencairan khusus (opsional)..."
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                                    </div>
                                </div>
                            @elseif($decisionAction === 'reject')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Alasan Penolakan</label>
                                        <select wire:model="rejection_reason"
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500">
                                            <option value="">-- Pilih Alasan Penolakan --</option>
                                            <option value="Kapasitas Pembayaran Tidak Memadai (DSR Melebihi Batas)">Kapasitas Pembayaran Tidak Memadai (DSR Melebihi Batas)</option>
                                            <option value="Riwayat Pembayaran SLIK Tidak Memenuhi Standar">Riwayat Pembayaran SLIK Tidak Memenuhi Standar</option>
                                            <option value="Nilai Pasar / Penilaian Agunan Kurang Memadai">Nilai Pasar / Penilaian Agunan Kurang Memadai</option>
                                            <option value="Karakter / Legalitas Usaha Tidak Memenuhi Kebijakan Kredit">Karakter / Legalitas Usaha Tidak Memenuhi Kebijakan Kredit</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Penjelasan Penolakan <span class="text-red-500">*</span></label>
                                        <input type="text" wire:model="approval_note"
                                            placeholder="Jelaskan alasan pertimbangan penolakan..."
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500">
                                        @error('approval_note') <span class="text-[10px] text-red-600 block">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <button type="button" wire:click="submitDecision" wire:loading.attr="disabled"
                                            class="w-full py-2 px-3 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                                            <span wire:loading.remove wire:target="submitDecision">✕ Konfirmasi Tolak</span>
                                            <span wire:loading wire:target="submitDecision">Memproses...</span>
                                        </button>
                                    </div>
                                </div>
                            @elseif($decisionAction === 'return')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end">
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Catatan Instruksi Perbaikan untuk Petugas AO <span class="text-red-500">*</span></label>
                                        <input type="text" wire:model="return_note"
                                            placeholder="Tuliskan bagian mana yang perlu diperbaiki AO (contoh: lengkapi foto agunan)..."
                                            class="w-full p-2 text-xs bg-white border border-gray-300 rounded-lg focus:ring-amber-500 focus:border-amber-500">
                                        @error('return_note') <span class="text-[10px] text-red-600 block">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <button type="button" wire:click="submitDecision" wire:loading.attr="disabled"
                                            class="w-full py-2 px-3 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-lg shadow transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                                            <span wire:loading.remove wire:target="submitDecision">↩ Kembalikan ke AO</span>
                                            <span wire:loading wire:target="submitDecision">Memproses...</span>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <!-- Already Decided or Draft Status Info -->
                <div class="bg-white px-4 py-3 border-t border-gray-200 shadow-xl flex-shrink-0 z-20">
                    <div class="flex items-center justify-between">
                        <div class="text-xs text-gray-700">
                            @if($previewEvaluation->approval_status === 'approved')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800 mr-2">Disetujui</span>
                                @if($previewEvaluation->approved_amount)
                                    Plafon Disetujui: <strong>Rp {{ number_format($previewEvaluation->approved_amount, 0, ',', '.') }}</strong> ({{ $previewEvaluation->approved_tenor }} bln, {{ $previewEvaluation->approved_interest_rate }}% p.a.)
                                @endif
                                @if($previewEvaluation->decided_at)
                                    pada {{ date('d/m/Y H:i', strtotime($previewEvaluation->decided_at)) }} oleh {{ $previewEvaluation->approvalUser?->name ?? 'Supervisor' }}
                                @endif
                            @elseif($previewEvaluation->approval_status === 'rejected')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-rose-100 text-rose-800 mr-2">Ditolak</span>
                                @if($previewEvaluation->rejection_reason)
                                    Alasan: {{ $previewEvaluation->rejection_reason }}
                                @endif
                            @elseif($previewEvaluation->approval_status === 'draft')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-gray-100 text-gray-800 mr-2">Draft</span>
                                @if($previewEvaluation->user_id === auth()->id())
                                    <a href="{{ route('v2.evaluations.show', $previewEvaluation) }}" class="text-blue-600 hover:underline font-bold">Lanjutkan Edit Evaluasi Anda →</a>
                                @endif
                            @endif
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            @can('cancelDecision', $previewEvaluation)
                                <button type="button" wire:click="cancelDecision({{ $previewEvaluation->id }})"
                                    wire:confirm="Yakin ingin membatalkan keputusan evaluasi ini? Status akan dikembalikan ke Pending."
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-300 rounded-lg shadow-2xs transition-all cursor-pointer"
                                    title="Batalkan keputusan dan kembalikan ke status Pending">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                    <span>Batalkan Keputusan (Kembalikan ke Pending)</span>
                                </button>
                            @endcan

                            <button type="button" wire:click="closePreviewModal"
                                class="px-4 py-1.5 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
        </template>
    @endif
</div>
