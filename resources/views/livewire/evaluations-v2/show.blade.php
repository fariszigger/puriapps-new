<div x-data="{
        showMpkModal: false,
        iframeLoading: true,
        isBrowserFullscreen: false,
        switchingStage: false,
        async switchToStage(stageKey) {
            if (this.switchingStage) return;
            const current = ($wire && $wire.activeStage) ? $wire.activeStage : '{{ $activeStage }}';
            if (stageKey === current) return;

            if (document.activeElement && typeof document.activeElement.blur === 'function') {
                document.activeElement.blur();
            }

            this.switchingStage = true;

            const watchdog = setTimeout(() => {
                this.switchingStage = false;
            }, 5000);

            try {
                // Allow blur / flush events to update Livewire component properties first
                await new Promise(r => setTimeout(r, 80));

                const container = document.getElementById('active-stage-container');
                let childEl = container ? container.querySelector('[wire\\:id]') : null;

                let autoSaveDone = false;
                if (childEl && window.Livewire) {
                    const childComponent = window.Livewire.find(childEl.getAttribute('wire:id'));
                    if (childComponent) {
                        if (typeof childComponent.call === 'function') {
                            await childComponent.call('autoSave', stageKey);
                            autoSaveDone = true;
                        } else if (childComponent.$wire && typeof childComponent.$wire.autoSave === 'function') {
                            await childComponent.$wire.autoSave(stageKey);
                            autoSaveDone = true;
                        } else if (childComponent.$wire && typeof childComponent.$wire.call === 'function') {
                            await childComponent.$wire.call('autoSave', stageKey);
                            autoSaveDone = true;
                        }
                    }
                }

                if (!autoSaveDone) {
                    await $wire.setActiveStage(stageKey);
                }
            } catch (err) {
                console.warn('AutoSave error, fallback to setActiveStage:', err);
                try {
                    await $wire.setActiveStage(stageKey);
                } catch (e) {}
            } finally {
                clearTimeout(watchdog);
                setTimeout(() => {
                    this.switchingStage = false;
                }, 150);
            }
        },
        reloadIframe() {
            this.iframeLoading = true;
            const iframe = this.$refs.mpkIframe;
            if (iframe) {
                iframe.src = iframe.src;
            }
        },
        printIframe() {
            const iframe = this.$refs.mpkIframe;
            if (iframe && iframe.contentWindow) {
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch(e) {
                    window.open('{{ route('v2.evaluations.print', $evaluation) }}', '_blank');
                }
            } else {
                window.open('{{ route('v2.evaluations.print', $evaluation) }}', '_blank');
            }
        },
        toggleFullscreen() {
            const container = this.$refs.mpkModalContainer || document.documentElement;
            if (!document.fullscreenElement) {
                if (container.requestFullscreen) {
                    container.requestFullscreen().catch(() => {});
                }
                this.isBrowserFullscreen = true;
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen().catch(() => {});
                }
                this.isBrowserFullscreen = false;
            }
        },
        closeMpkModal() {
            if (document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
            this.isBrowserFullscreen = false;
            this.showMpkModal = false;
            document.body.classList.remove('overflow-hidden');
        }
    }" x-init="$watch('showMpkModal', value => document.body.classList.toggle('overflow-hidden', value))"
    @keydown.escape.window="closeMpkModal()"
    @fullscreenchange.window="isBrowserFullscreen = !!document.fullscreenElement"
    @stage-saved.window="if (showMpkModal) { reloadIframe(); }"
    @stage-switched.window="setTimeout(() => { switchingStage = false; }, 500)"
    class="w-full p-6 md:p-8 bg-white/40 backdrop-blur-md rounded-xl border border-white/50 shadow-xl mt-6 mb-8 space-y-8">
    <!-- Header with Meta & Status -->
    <div
        class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white/80 p-6 rounded-xl border border-gray-200/80 shadow-sm">
        <div>
            <div class="flex items-center gap-3">
                <span
                    class="text-xs font-mono font-bold px-2.5 py-1 bg-gray-100 text-gray-800 rounded border border-gray-300">
                    {{ $evaluation->application_id }}
                </span>
                @php
                    $statusBadge = match ($evaluation->approval_status) {
                        'approved' => 'bg-green-100 text-green-800 border-green-300',
                        'rejected' => 'bg-red-100 text-red-800 border-red-300',
                        'pending' => 'bg-amber-100 text-amber-800 border-amber-300',
                        default => 'bg-gray-100 text-gray-800 border-gray-300'
                    };
                @endphp
                <span
                    class="text-xs font-semibold px-2.5 py-1 rounded-full border {{ $statusBadge }} uppercase tracking-wider">
                    Status: {{ $evaluation->approval_status }}
                </span>
                @if($isReadOnly)
                    <span
                        class="text-xs font-medium px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">
                        🔒 Mode Hanya-Baca
                    </span>
                @endif
            </div>

            <h1 class="text-2xl font-extrabold text-gray-900 mt-2">
                {{ $evaluation->customer?->name }}
            </h1>
            <p class="text-sm text-gray-600">
                Disurvei oleh AO: <span class="font-semibold text-gray-800">{{ $evaluation->user?->name }}</span>
                ({{ $evaluation->user?->code ?? '-' }}) |
                Tanggal: <span class="text-gray-800">{{ $evaluation->evaluation_date?->format('d/m/Y') }}</span>
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" @click="showMpkModal = true; iframeLoading = true;" id="btn-lihat-mpk"
                class="inline-flex items-center px-4 py-2.5 text-sm font-semibold text-blue-700 bg-white border border-blue-200 rounded-lg hover:bg-blue-50 shadow-xs hover:shadow-sm transition-all cursor-pointer">
                <svg class="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span class="sr-only">Lihat Memorandum Analisa Kredit</span>
                <span aria-hidden="true">Lihat</span>
            </button>

            <a href="{{ route('v2.evaluations.index') }}"
                class="inline-flex items-center px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all">
                Kembali
            </a>
        </div>
    </div>

    <!-- Session Flash Message -->
    @if(session()->has('success'))
        <div
            class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs flex items-center gap-2">
            <span>✓</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session()->has('message'))
        <div class="p-3 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl text-xs flex items-center gap-2">
            <span>ℹ️</span>
            <span>{{ session('message') }}</span>
        </div>
    @endif

    <!-- Kembalikan Banner (if Draft with Return Note) -->
    @if($evaluation->approval_status === 'draft' && $evaluation->approval_note)
        <div class="p-4 bg-amber-50 border-l-4 border-amber-500 rounded-xl flex items-start gap-3 shadow-sm">
            <span class="text-xl">⚠️</span>
            <div class="space-y-1">
                <span class="font-bold text-amber-950 text-sm">Catatan Pengembalian Evaluasi (Perlu Perbaikan):</span>
                <p class="text-xs text-amber-900 leading-relaxed font-medium">{{ $evaluation->approval_note }}</p>
                <p class="text-[11px] text-amber-700 italic">Silakan periksa dan perbaiki tahapan terkait di bawah, kemudian
                    kirimkan ulang setelah selesai.</p>
            </div>
        </div>
    @endif

    <!-- Pending Status Notification & Pull Back -->
    @if($evaluation->approval_status === 'pending')
        <div
            class="p-4 bg-amber-50 border border-amber-200 rounded-xl flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div class="flex items-center gap-2">
                <span class="p-2 bg-amber-100 text-amber-800 rounded-lg text-sm">⏳</span>
                <div>
                    <span class="font-bold text-amber-950 text-xs">Evaluasi Sedang Menunggu Persetujuan Supervisor
                        (Pending)</span>
                    <p class="text-[11px] text-amber-700">Dikirim pada:
                        {{ $evaluation->submitted_at ? date('d/m/Y H:i', strtotime($evaluation->submitted_at)) : '-' }}</p>
                </div>
            </div>
            @can('pullBack', $evaluation)
                <button type="button" wire:click="pullBack"
                    wire:confirm="Yakin ingin menarik kembali evaluasi ini ke status Draft? Evaluasi akan dapat diedit kembali."
                    class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold shadow-sm transition-all whitespace-nowrap">
                    ↺ Tarik Kembali ke Draft
                </button>
            @endcan
        </div>
    @endif

    <!-- Approved / Rejected Decision Banner -->
    @if(in_array($evaluation->approval_status, ['approved', 'rejected']))
        <div
            class="p-4 {{ $evaluation->approval_status === 'approved' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }} border rounded-xl flex justify-between items-center">
            <div>
                <span class="font-bold text-xs uppercase">Keputusan:
                    {{ $evaluation->approval_status === 'approved' ? 'Disetujui' : 'Ditolak' }}</span>
                @if($evaluation->approval_status === 'approved')
                    <span class="block text-xs mt-0.5 font-mono font-bold">Plafond Disetujui: Rp
                        {{ number_format($evaluation->approved_amount ?? $evaluation->loan_amount, 0, ',', '.') }}
                        ({{ $evaluation->approved_tenor ?? $evaluation->loan_term_months }} bln •
                        {{ $evaluation->approved_interest_rate ?? $evaluation->loan_interest_rate }}%)</span>
                @endif
                @if($evaluation->approval_note)
                    <span class="block text-[11px] italic mt-0.5">"{{ $evaluation->approval_note }}"</span>
                @endif
                <span class="block text-[10px] text-gray-500 mt-0.5">Diputuskan oleh
                    {{ $evaluation->approvalUser?->name ?? 'Supervisor' }} pada
                    {{ $evaluation->decided_at ? date('d/m/Y H:i', strtotime($evaluation->decided_at)) : '-' }}</span>
            </div>
        </div>
    @endif

    <!-- Supervisor Decision Panel (if authorized to decide or revoke) -->
    @if(auth()->user()->can('decide', $evaluation) || auth()->user()->can('revokeDecision', $evaluation))
        <livewire:evaluations-v2.approvals.decision-form :evaluation="$evaluation"
            :wire:key="'decision-form-'.$evaluation->id" />
    @endif

    <!-- Renewal Notification if applicable -->
    @if($evaluation->renewed_from_id)
        <div class="p-4 bg-purple-50 border border-purple-200 rounded-xl flex items-center gap-3 text-sm text-purple-900">
            <svg class="w-5 h-5 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z"
                    clip-rule="evenodd" />
            </svg>
            <div>
                <span class="font-bold">Evaluasi Perpanjangan:</span> Dibuat dari evaluasi sebelumnya No.
                <strong>{{ $evaluation->renewedFrom?->application_id ?? '#' . $evaluation->renewed_from_id }}</strong>. Data
                sebelumnya telah disalin untuk diverifikasi ulang.
            </div>
        </div>
    @endif

    <!-- Sequential Reveal Step Navigation -->
    <div class="grid grid-cols-2 sm:grid-cols-3 {{ count($stages) === 5 ? 'md:grid-cols-5' : 'md:grid-cols-6' }} gap-3">
        @foreach($stages as $stageKey)
            @php
                $status = $evaluation->getStageStatus($stageKey);
                $isCurrent = ($activeStage === $stageKey);

                $cardBg = match ($status) {
                    'completed' => ($isCurrent ? 'bg-blue-600 text-white shadow-md' : 'bg-green-50 text-green-900 border-green-200'),
                    'warning' => ($isCurrent ? 'bg-amber-600 text-white shadow-md' : 'bg-amber-50 text-amber-900 border-amber-300'),
                    'open' => ($isCurrent ? 'bg-blue-600 text-white shadow-md' : 'bg-blue-50 text-blue-900 border-blue-200'),
                    'locked' => 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed',
                };

                $icon = match ($status) {
                    'completed' => '✓',
                    'warning' => '⚠️',
                    'open' => '→',
                    'locked' => '🔒',
                };
            @endphp

            <button type="button" @click="switchToStage('{{ $stageKey }}')"
                :disabled="switchingStage || {{ ($status === 'locked' && !$isReadOnly) ? 'true' : 'false' }}"
                :class="{ 'opacity-50 cursor-wait': switchingStage }"
                class="flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all {{ $cardBg }}">
                <span class="text-sm font-bold">{{ $icon }} {{ $labels[$stageKey] }}</span>
                <span class="text-[11px] opacity-80 capitalize mt-0.5">
                    @if($status === 'warning') Perlu Review @else {{ $status }} @endif
                </span>
            </button>
        @endforeach
    </div>

    <!-- Collapsed Summaries of Completed Stages (shown if not currently editing that stage) -->
    <div class="space-y-4">
        <!-- 1. Data Summary Card -->
        @if($evaluation->isStageCompleted('data') && $activeStage !== 'data')
            @php
                $dataSummary = $evaluation->stage_summaries['data'] ?? [];
            @endphp
            <div
                class="bg-white/90 border border-gray-200 rounded-xl p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-sm hover:border-blue-300 transition-all">
                <div class="flex items-start sm:items-center gap-3">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-full bg-green-100 text-green-700 font-bold text-sm shrink-0">✓</span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="font-bold text-gray-900 text-base">Data &amp; Pinjaman Dimohon</h4>
                            @if(!empty($dataSummary['entrepreneurship_status']) && $dataSummary['entrepreneurship_status'] === 'Wirausaha' && !empty($dataSummary['employment_status']) && $dataSummary['employment_status'] !== 'Bukan Karyawan')
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-100 text-purple-800">
                                    💼 Karyawan + 🏪 Wirausaha
                                </span>
                            @elseif(!empty($dataSummary['entrepreneurship_status']) && $dataSummary['entrepreneurship_status'] === 'Wirausaha')
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800">
                                    🏪 Wirausaha
                                </span>
                            @elseif(!empty($dataSummary['employment_status']) && $dataSummary['employment_status'] !== 'Bukan Karyawan')
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800">
                                    💼 {{ $dataSummary['employment_status'] }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-600 mt-0.5">
                            Plafon: <strong class="text-gray-900">Rp
                                {{ number_format($evaluation->loan_amount, 0, ',', '.') }}</strong> |
                            Tenor: <strong class="text-gray-900">{{ $evaluation->loan_term_months }} bln</strong> |
                            Bunga: <strong class="text-gray-900">{{ $evaluation->loan_interest_rate }}%</strong> |
                            Skema: <strong class="text-gray-900">{{ $evaluation->loan_scheme }}</strong>
                        </p>
                        @if(!empty($dataSummary['business_name']) || !empty($dataSummary['company_name']) || !empty($dataSummary['path_distance']))
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500 mt-1">
                                @if(!empty($dataSummary['business_name']))
                                    <span>Usaha: <strong class="text-gray-800">{{ $dataSummary['business_name'] }}</strong></span>
                                @endif
                                @if(!empty($dataSummary['company_name']))
                                    <span>Instansi: <strong class="text-gray-800">{{ $dataSummary['company_name'] }}</strong></span>
                                @endif
                                @if(!empty($dataSummary['path_distance']))
                                    <span class="inline-flex items-center gap-1 font-semibold text-blue-700">
                                        📍 {{ $dataSummary['path_distance'] }} km dari
                                        {{ $evaluation->office_branch ?: 'Kantor Pusat' }}
                                    </span>
                                @endif
                                @if(!empty($dataSummary['photos_count']))
                                    <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                                        📷 {{ $dataSummary['photos_count'] }} Foto Tersimpan
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    @if($evaluation->business_legality_path)
                        <img src="{{ route('media.evaluations', ['type' => 'photos', 'filename' => $evaluation->business_legality_path]) }}"
                            alt="Foto Usaha"
                            class="w-12 h-10 object-cover rounded border border-gray-300 shadow-xs hidden sm:block">
                    @endif
                    <button type="button" @click="switchToStage('data')" :disabled="switchingStage"
                        class="text-xs font-semibold text-blue-600 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200 hover:bg-blue-100 transition-all disabled:opacity-50">
                        Buka / Edit
                    </button>
                </div>
            </div>
        @endif

        <!-- 2. SLIK Summary Card -->
        @if($evaluation->isStageCompleted('slik') && $activeStage !== 'slik')
            @php
                $slikSummary = $evaluation->stage_summaries['slik'] ?? [];
            @endphp
            <div
                class="bg-white/90 border border-gray-200 rounded-xl p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-sm hover:border-blue-300 transition-all">
                <div class="flex items-center gap-3">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-full bg-green-100 text-green-700 font-bold text-sm">✓</span>
                    <div>
                        <h4 class="font-bold text-gray-900 text-base">Riwayat Pinjaman / SLIK OJK</h4>
                        <p class="text-xs text-gray-600">
                            Jumlah Pinjaman: <strong
                                class="text-gray-900">{{ $slikSummary['loan_count'] ?? $evaluation->loans->count() }}
                                Pinjaman</strong> |
                            Total Baki Debet: <strong class="text-gray-900">Rp
                                {{ number_format($slikSummary['total_outstanding'] ?? $evaluation->loans->sum('outstanding_balance'), 0, ',', '.') }}</strong>
                            |
                            Kolektibilitas: <strong
                                class="text-gray-900">{{ $slikSummary['worst_collectibility'] ?? 'Lancar' }}</strong>
                        </p>
                    </div>
                </div>
                <button type="button" @click="switchToStage('slik')" :disabled="switchingStage"
                    class="text-xs font-semibold text-blue-600 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200 hover:bg-blue-100 transition-all disabled:opacity-50">
                    Buka / Edit
                </button>
            </div>
        @endif

        <!-- 3. Cash Flow Summary Card -->
        @if($evaluation->isStageCompleted('cashflow') && $activeStage !== 'cashflow')
            @php
                $cfSummary = $evaluation->stage_summaries['cashflow'] ?? [];
            @endphp
            <div
                class="bg-white/90 border border-gray-200 rounded-xl p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-sm hover:border-blue-300 transition-all">
                <div class="flex items-center gap-3">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-full bg-green-100 text-green-700 font-bold text-sm">✓</span>
                    <div>
                        <h4 class="font-bold text-gray-900 text-base">Analisis Arus Kas (Cash Flow)</h4>
                        <p class="text-xs text-gray-600">
                            Net Cash Flow: <strong class="text-gray-900">Rp
                                {{ number_format($cfSummary['net_cash_flow'] ?? $evaluation->cashflow?->net_cash_flow ?? 0, 0, ',', '.') }}</strong>
                            |
                            DSR: <strong
                                class="text-gray-900">{{ number_format($cfSummary['dsr'] ?? $evaluation->cashflow?->dsr ?? 0, 1) }}%</strong>
                            |
                            Maksimum Pinjaman: <strong class="text-gray-900">Rp
                                {{ number_format($cfSummary['max_loan'] ?? $evaluation->cashflow?->max_loan ?? 0, 0, ',', '.') }}</strong>
                        </p>
                    </div>
                </div>
                <button type="button" @click="switchToStage('cashflow')" :disabled="switchingStage"
                    class="text-xs font-semibold text-blue-600 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200 hover:bg-blue-100 transition-all disabled:opacity-50">
                    Buka / Edit
                </button>
            </div>
        @endif

        <!-- 4. Neraca Summary Card -->
        @if($evaluation->isWirausaha() && $evaluation->isStageCompleted('neraca') && $activeStage !== 'neraca')
            @php
                $neracaSummary = $evaluation->stage_summaries['neraca'] ?? [];
            @endphp
            <div
                class="bg-white/90 border border-gray-200 rounded-xl p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-sm hover:border-blue-300 transition-all">
                <div class="flex items-center gap-3">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-full bg-green-100 text-green-700 font-bold text-sm">✓</span>
                    <div>
                        <h4 class="font-bold text-gray-900 text-base">Posisi Keuangan &amp; Neraca</h4>
                        <p class="text-xs text-gray-600">
                            Total Aset: <strong class="text-gray-900">Rp
                                {{ number_format($neracaSummary['total_assets'] ?? $evaluation->balanceSheet?->total_assets ?? 0, 0, ',', '.') }}</strong>
                            |
                            Modal Usaha: <strong class="text-gray-900">Rp
                                {{ number_format($neracaSummary['modal_usaha'] ?? $evaluation->balanceSheet?->modal_usaha ?? 0, 0, ',', '.') }}</strong>
                            |
                            DAR: <strong
                                class="text-gray-900">{{ number_format($neracaSummary['dar'] ?? $evaluation->balanceSheet?->dar ?? 0, 1) }}%</strong>
                            |
                            DER: <strong
                                class="text-gray-900">{{ number_format($neracaSummary['der'] ?? $evaluation->balanceSheet?->der ?? 0, 1) }}%</strong>
                        </p>
                    </div>
                </div>
                <button type="button" @click="switchToStage('neraca')" :disabled="switchingStage"
                    class="text-xs font-semibold text-blue-600 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200 hover:bg-blue-100 transition-all disabled:opacity-50">
                    Buka / Edit
                </button>
            </div>
        @endif

        <!-- 5. Agunan Summary Card (if completed) -->
        @if($evaluation->isStageCompleted('agunan') && $activeStage !== 'agunan')
            @php
                $agunanSummary = $evaluation->stage_summaries['agunan'] ?? [];
            @endphp
            <div
                class="bg-white/90 border border-gray-200 rounded-xl p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-sm hover:border-blue-300 transition-all">
                <div class="flex items-center gap-3">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-full bg-green-100 text-green-700 font-bold text-sm">✓</span>
                    <div>
                        <h4 class="font-bold text-gray-900 text-base">Agunan Kredit (Collateral)</h4>
                        <p class="text-xs text-gray-600">
                            Jumlah Agunan: <strong
                                class="text-gray-900">{{ $agunanSummary['count'] ?? $evaluation->collaterals->count() }}
                                Agunan</strong> |
                            Total Nilai Bank: <strong class="text-gray-900">Rp
                                {{ number_format($agunanSummary['total_bank_value'] ?? 0, 0, ',', '.') }}</strong> |
                            Coverage: <strong
                                class="text-gray-900">{{ number_format($agunanSummary['coverage_ratio'] ?? 0, 1) }}%</strong>
                        </p>
                    </div>
                </div>
                <button type="button" @click="switchToStage('agunan')" :disabled="switchingStage"
                    class="text-xs font-semibold text-blue-600 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200 hover:bg-blue-100 transition-all disabled:opacity-50">
                    Buka / Edit
                </button>
            </div>
        @endif

        <!-- 6. Scoring Summary Card -->
        @if($evaluation->isStageCompleted('scoring') && $activeStage !== 'scoring')
            @php
                $scoringSummary = $evaluation->stage_summaries['scoring'] ?? [];
            @endphp
            <div
                class="bg-white/90 border border-gray-200 rounded-xl p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 shadow-sm hover:border-blue-300 transition-all">
                <div class="flex items-center gap-3">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-full bg-green-100 text-green-700 font-bold text-sm">✓</span>
                    <div>
                        <h4 class="font-bold text-gray-900 text-base">Analisis Scoring (5C)</h4>
                        <p class="text-xs text-gray-600">
                            @if(isset($scoringSummary['total_points']))
                                Skor 5C: <strong class="text-gray-900">{{ number_format($scoringSummary['total_points'], 1) }} / {{ $scoringSummary['max_points'] ?? 500 }} Poin ({{ number_format($scoringSummary['percentage'] ?? 0, 1) }}%)</strong> |
                                Grade: <strong class="text-indigo-700">{{ $scoringSummary['grade'] ?? '-' }}</strong> |
                            @endif
                            Skor Akhir: <strong
                                class="text-gray-900">{{ number_format($scoringSummary['final_score'] ?? $evaluation->final_score ?? 0, 2) }}
                                / 5.00</strong> |
                            Predikat: <strong
                                class="{{ ($scoringSummary['label'] ?? '') === 'Tidak Layak' ? 'text-rose-700' : 'text-blue-700' }} uppercase">{{ $scoringSummary['label'] ?? 'Layak' }}</strong>
                            @if(!empty($scoringSummary['has_knockout']) && !empty($scoringSummary['base_label']) && $scoringSummary['base_label'] !== ($scoringSummary['label'] ?? ''))
                                <span class="text-amber-700 font-semibold">(Layak dengan Perhatian!)</span>
                            @endif
                        </p>
                    </div>
                </div>
                <button type="button" @click="switchToStage('scoring')" :disabled="switchingStage"
                    class="text-xs font-semibold text-blue-600 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200 hover:bg-blue-100 transition-all disabled:opacity-50">
                    Buka / Edit
                </button>
            </div>
        @endif
    </div>

    <!-- Active Stage View -->
    <div id="active-stage-container" class="relative">
        <div x-show="switchingStage" x-cloak
            class="absolute inset-0 bg-white/70 backdrop-blur-xs z-30 flex items-center justify-center rounded-xl transition-opacity">
            <div
                class="inline-flex items-center px-4 py-2.5 bg-white shadow-lg rounded-xl border border-blue-100 text-sm font-semibold text-blue-700 gap-2.5">
                <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Menyimpan &amp; memuat tahapan...</span>
            </div>
        </div>
        @if($activeStage === 'data')
            <livewire:evaluations-v2.stages.data-stage :evaluation="$evaluation" :is-read-only="$isReadOnly"
                :wire:key="'stage-data-'.$evaluation->id" />
        @elseif($activeStage === 'slik')
            <livewire:evaluations-v2.stages.slik-stage :evaluation="$evaluation" :is-read-only="$isReadOnly"
                :wire:key="'stage-slik-'.$evaluation->id" />
        @elseif($activeStage === 'cashflow')
            <livewire:evaluations-v2.stages.cashflow-stage :evaluation="$evaluation" :is-read-only="$isReadOnly"
                :wire:key="'stage-cashflow-'.$evaluation->id" />
        @elseif($activeStage === 'neraca' && $evaluation->isWirausaha())
            <livewire:evaluations-v2.stages.neraca-stage :evaluation="$evaluation" :is-read-only="$isReadOnly"
                :wire:key="'stage-neraca-'.$evaluation->id" />
        @elseif($activeStage === 'agunan')
            <livewire:evaluations-v2.stages.agunan-stage :evaluation="$evaluation" :is-read-only="$isReadOnly"
                :wire:key="'stage-agunan-'.$evaluation->id" />
        @elseif($activeStage === 'scoring')
            <livewire:evaluations-v2.stages.scoring-stage :evaluation="$evaluation" :is-read-only="$isReadOnly"
                :wire:key="'stage-scoring-'.$evaluation->id" />
        @endif
    </div>

    <!-- Ready to Submit / Send for Approval Callout -->
    @can('send', $evaluation)
        @php
            $prudential = $evaluation->getPrudentialChecks();
        @endphp
        <div
            class="p-6 {{ $prudential['has_knockout'] ? 'bg-gradient-to-r from-amber-700 to-rose-700' : 'bg-gradient-to-r from-emerald-600 to-teal-700' }} text-white rounded-2xl shadow-lg flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h4 class="font-bold text-base flex items-center gap-2">
                    @if($prudential['has_knockout'])
                        <span>⚠️</span> Semua Tahapan Selesai (Catatan: Ada Peringatan Prudensial)
                    @else
                        <span>✓</span> Semua Tahapan Evaluasi Telah Selesai!
                    @endif
                </h4>
                <p class="text-xs text-white/90 mt-1">
                    @if($prudential['has_knockout'])
                        Evaluasi telah selesai diinput, namun memiliki catatan risiko/kehati-hatian BPR yang akan disertakan
                        dalam berkas pengajuan komite.
                    @else
                        Dokumen evaluasi kredit telah lengkap dan siap diajukan ke Komite Kredit / Supervisor untuk keputusan
                        persetujuan.
                    @endif
                </p>
            </div>
            <button type="button" wire:click="sendForApproval"
                wire:confirm="{{ $prudential['has_knockout'] ? 'Peringatan: Evaluasi memiliki indikator risiko prudensial. Tetap kirimkan untuk penelaahan komite?' : 'Kirim evaluasi ini sekarang untuk persetujuan supervisor?' }}"
                class="px-6 py-3 bg-white {{ $prudential['has_knockout'] ? 'text-rose-900' : 'text-emerald-800' }} hover:bg-emerald-50 rounded-xl text-xs font-black uppercase tracking-wider shadow-md hover:shadow-lg transition-all whitespace-nowrap cursor-pointer">
                Kirim untuk Persetujuan (Submit) →
            </button>
        </div>
    @endcan

    <!-- MPK Full-Screen Modal Canvas (Teleported to body to cover the entire page) -->
    <template x-teleport="body">
        <div x-show="showMpkModal" x-ref="mpkModalContainer" x-cloak style="display: none;"
            class="fixed inset-0 z-[99999] w-screen h-screen flex flex-col bg-slate-900 text-left overflow-hidden select-none m-0 p-0"
            role="dialog" aria-modal="true" aria-labelledby="mpk-modal-title" x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">

            <!-- Top Header Controls Bar (Slim, Edge-to-Edge) -->
            <div
                class="px-4 sm:px-6 py-2.5 bg-gradient-to-r from-gray-950 via-slate-900 to-gray-950 text-white flex justify-between items-center border-b border-gray-800 shadow-md flex-shrink-0 z-20">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="p-1.5 bg-blue-500/20 text-blue-400 rounded-lg border border-blue-400/30 flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 id="mpk-modal-title" class="font-bold text-sm tracking-wide text-white truncate">
                                Memorandum Analisa Kredit
                            </h3>
                            <span
                                class="text-[10px] font-mono px-2 py-0.5 rounded bg-gray-800 text-gray-300 border border-gray-700 flex-shrink-0">
                                {{ $evaluation->application_id }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-400 truncate">
                            Nasabah: <strong class="text-gray-100">{{ $evaluation->customer?->name }}</strong>
                        </p>
                    </div>
                </div>

                <!-- Action Controls -->
                <div class="flex items-center gap-2 flex-shrink-0">
                    <!-- Reload button -->
                    <button type="button" @click="reloadIframe()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-200 bg-gray-800/90 hover:bg-gray-700 hover:text-white rounded-lg border border-gray-700 transition-all cursor-pointer shadow-xs"
                        title="Perbarui tampilan dokumen">
                        <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': iframeLoading }" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span class="hidden sm:inline">Refresh</span>
                    </button>

                    <!-- Open New Tab button -->
                    <a href="{{ route('v2.evaluations.print', $evaluation) }}" target="_blank"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-200 bg-gray-800/90 hover:bg-gray-700 hover:text-white rounded-lg border border-gray-700 transition-all shadow-xs"
                        title="Buka dokumen di tab browser baru">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                        <span class="hidden md:inline">Tab Baru</span>
                    </a>

                    <!-- Fullscreen toggle -->
                    <button type="button" @click="toggleFullscreen()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-200 bg-gray-800/90 hover:bg-gray-700 hover:text-white rounded-lg border border-gray-700 transition-all cursor-pointer shadow-xs"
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
                        <span class="hidden lg:inline" x-text="isBrowserFullscreen ? 'Kecilkan' : 'Layar Penuh'">Layar
                            Penuh</span>
                    </button>

                    <!-- Print button -->
                    <button type="button" @click="printIframe()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 rounded-lg shadow-sm hover:shadow transition-all cursor-pointer"
                        title="Cetak langsung Memorandum Analisa Kredit">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak</span>
                    </button>

                    <div class="h-4 w-px bg-gray-700 mx-1"></div>

                    <!-- Close button -->
                    <button type="button" @click="closeMpkModal()"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-gray-300 hover:text-white hover:bg-red-600/80 rounded-lg transition-all cursor-pointer"
                        title="Tutup (Esc)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span class="hidden sm:inline">Tutup</span>
                    </button>
                </div>
            </div>

            <!-- Full-screen Document Canvas Area (Edge-to-Edge) -->
            <div class="flex-1 relative w-full h-full bg-[#525659] overflow-hidden">
                <!-- Loading Indicator -->
                <div x-show="iframeLoading"
                    class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-gray-900/60 backdrop-blur-xs transition-opacity">
                    <div class="flex items-center gap-3 p-4 bg-white rounded-xl shadow-2xl border border-gray-200">
                        <svg class="w-6 h-6 animate-spin text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <span class="text-sm font-semibold text-gray-800">Memuat Memorandum Analisa Kredit...</span>
                    </div>
                </div>

                <!-- MPK Iframe (Stretches full width & height of the canvas) -->
                <iframe x-ref="mpkIframe"
                    :src="showMpkModal ? '{{ route('v2.evaluations.print', $evaluation) }}?embedded=1' : ''"
                    @load="iframeLoading = false" class="w-full h-full border-0 block"
                    title="Pratinjau Memorandum Analisa Kredit">
                </iframe>
            </div>
        </div>
    </template>
</div>

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" />
    <style>
        .cropper-view-box,
        .cropper-face {
            border-radius: 0;
        }

        .collateral-custom-pin,
        .business-custom-pin {
            background: transparent !important;
            border: none !important;
        }

        .leaflet-marker-draggable {
            cursor: grab !important;
            cursor: -webkit-grab !important;
            pointer-events: auto !important;
        }

        .leaflet-marker-draggable:active,
        .leaflet-marker-dragging {
            cursor: grabbing !important;
            cursor: -webkit-grabbing !important;
        }

        .leaflet-pane.leaflet-marker-pane {
            z-index: 650 !important;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script>
        function photoCropperHandler(defaultTitle = 'Potong & Sesuaikan Foto Usaha', imgId = 'cropper-source-img') {
            return {
                showModal: false,
                modalTitle: defaultTitle,
                cropperImgId: imgId,
                aspectRatio: 16 / 9,
                isUploading: false,
                isReady: false,
                currentSlot: null,
                targetProperty: null,
                cropper: null,
                _initTimeout: null,

                init() {
                    this.$watch('showModal', (val) => {
                        if (val) {
                            document.body.classList.add('overflow-hidden');
                        } else {
                            document.body.classList.remove('overflow-hidden');
                        }
                    });
                },

                openCropper(event, slot, targetProperty = null, title = null) {
                    const input = event.target;
                    const files = input.files;
                    if (!files || !files.length) return;

                    const file = files[0];
                    this.currentSlot = slot;
                    this.targetProperty = targetProperty || (String(slot).startsWith('new_') ? slot : 'photo_' + slot);
                    this.modalTitle = title || defaultTitle;
                    this.isReady = false;

                    const reader = new FileReader();

                    reader.onload = (e) => {
                        this.showModal = true;
                        document.body.classList.add('overflow-hidden');

                        this.$nextTick(() => {
                            const img = this.$refs.cropperImg || document.getElementById(this.cropperImgId) || document.getElementById('cropper-source-img');
                            if (!img) {
                                console.error('cropper image element not found in DOM');
                                return;
                            }

                            if (this._initTimeout) {
                                clearTimeout(this._initTimeout);
                                this._initTimeout = null;
                            }

                            if (this.cropper) {
                                try { this.cropper.destroy(); } catch (err) { }
                                this.cropper = null;
                            }
                            if (img.cropper && typeof img.cropper.destroy === 'function') {
                                try { img.cropper.destroy(); } catch (err) { }
                            }

                            let initialized = false;
                            const startInit = () => {
                                if (initialized) return;
                                initialized = true;
                                img.onload = null;
                                img.onerror = null;
                                this.initCropperInstance(img);
                            };

                            img.onload = startInit;
                            img.onerror = () => {
                                img.onload = null;
                                img.onerror = null;
                                this.cancelCrop();
                                alert('Format gambar tidak didukung atau berkas rusak.');
                            };
                            img.src = e.target.result;
                            if (img.complete && img.naturalWidth > 0) {
                                startInit();
                            }
                        });
                    };

                    reader.onloadend = () => {
                        input.value = '';
                    };

                    reader.readAsDataURL(file);
                },

                initCropperInstance(img) {
                    if (typeof Cropper === 'undefined') {
                        if (!document.getElementById('cropper-cdn-script')) {
                            const script = document.createElement('script');
                            script.id = 'cropper-cdn-script';
                            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js';
                            script.onload = () => this.initCropperInstance(img);
                            document.head.appendChild(script);
                        } else {
                            setTimeout(() => this.initCropperInstance(img), 150);
                        }
                        return;
                    }

                    if (this._initTimeout) {
                        clearTimeout(this._initTimeout);
                        this._initTimeout = null;
                    }

                    if (this.cropper) {
                        try { this.cropper.destroy(); } catch (e) { }
                        this.cropper = null;
                    }
                    if (img.cropper && typeof img.cropper.destroy === 'function') {
                        try { img.cropper.destroy(); } catch (e) { }
                    }

                    this._initTimeout = setTimeout(() => {
                        try {
                            if (img.cropper && typeof img.cropper.destroy === 'function') {
                                try { img.cropper.destroy(); } catch (e) { }
                            }
                            this.cropper = new Cropper(img, {
                                aspectRatio: this.aspectRatio,
                                viewMode: 1,
                                autoCropArea: 0.95,
                                responsive: true,
                                restore: false,
                                checkCrossOrigin: false,
                                checkOrientation: true,
                                ready: () => {
                                    this.isReady = true;
                                    if (this.cropper) {
                                        this.cropper.resize();
                                    }
                                }
                            });
                        } catch (err) {
                            console.error('Cropper init error:', err);
                        }
                    }, 60);
                },

                rotate(deg) {
                    if (this.cropper) this.cropper.rotate(deg);
                },

                zoom(delta) {
                    if (this.cropper) this.cropper.zoom(delta);
                },

                setAspect(ratio) {
                    this.aspectRatio = ratio;
                    if (this.cropper) this.cropper.setAspectRatio(ratio);
                },

                resetCrop() {
                    if (this.cropper) this.cropper.reset();
                },

                cancelCrop() {
                    this.showModal = false;
                    document.body.classList.remove('overflow-hidden');
                    this.isReady = false;
                    if (this._initTimeout) {
                        clearTimeout(this._initTimeout);
                        this._initTimeout = null;
                    }
                    if (this.cropper) {
                        try { this.cropper.destroy(); } catch (e) { }
                        this.cropper = null;
                    }
                    this.currentSlot = null;
                    this.targetProperty = null;
                    const img = this.$refs.cropperImg || document.getElementById(this.cropperImgId) || document.getElementById('cropper-source-img');
                    if (img) {
                        if (img.cropper && typeof img.cropper.destroy === 'function') {
                            try { img.cropper.destroy(); } catch (e) { }
                        }
                        img.onload = null;
                        img.onerror = null;
                        img.src = '';
                    }
                },

                confirmCrop() {
                    if (!this.cropper || !this.currentSlot) return;

                    this.isUploading = true;

                    // Fail-safe canvas generation: try constrained 1600x1600 first, fallback to raw unconstrained
                    let canvas = null;
                    try {
                        canvas = this.cropper.getCroppedCanvas({
                            maxWidth: 1600,
                            maxHeight: 1600,
                            imageSmoothingQuality: 'high',
                        });
                    } catch (err) {
                        console.warn('Cropper getCroppedCanvas with constraints failed:', err);
                    }

                    if (!canvas) {
                        try {
                            canvas = this.cropper.getCroppedCanvas();
                        } catch (err) {
                            console.error('Cropper getCroppedCanvas unconstrained failed:', err);
                        }
                    }

                    if (!canvas) {
                        this.isUploading = false;
                        console.error('Cropper getCroppedCanvas completely failed. Cropper state:', {
                            ready: this.cropper ? this.cropper.ready : null,
                            cropped: this.cropper ? this.cropper.cropped : null,
                        });
                        alert('Gagal menghasilkan gambar potongan.');
                        return;
                    }

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            this.isUploading = false;
                            alert('Gagal memproses gambar potongan.');
                            return;
                        }

                        const filename = this.currentSlot + '_' + Date.now() + '.jpg';
                        const file = new File([blob], filename, { type: 'image/jpeg' });
                        const propertyName = this.targetProperty || ('photo_' + this.currentSlot);

                        const wire = this.$wire;
                        if (!wire || !wire.upload) {
                            this.isUploading = false;
                            alert('Komponen Livewire tidak terhubung untuk mengunggah foto.');
                            return;
                        }

                        wire.upload(propertyName, file,
                            () => {
                                this.isUploading = false;
                                this.cancelCrop();
                            },
                            (error) => {
                                this.isUploading = false;
                                document.body.classList.remove('overflow-hidden');
                                console.error('Upload error:', error);
                                alert('Gagal mengunggah foto potongan: ' + (error || 'Terjadi kesalahan'));
                            }
                        );
                    }, 'image/jpeg', 0.85);
                }
            };
        }

        function customerHouseMapHandler() {
            return {
                map: null,
                marker: null,
                isLocating: false,
                hasMarker: false,
                currentLatDisplay: '',
                currentLngDisplay: '',
                retryCount: 0,
                isSyncing: false,
                isDragging: false,

                // Search
                searchQuery: '',
                searchResults: [],
                isSearching: false,
                searchError: '',
                showSearchResults: false,
                searchTimeout: null,

                getMarkerIcon() {
                    return L.divIcon({
                        className: 'customer-house-custom-pin',
                        html: `
                                <div style="position: relative; cursor: grab; display: flex; flex-direction: column; align-items: center; -webkit-user-drag: none; user-select: none;">
                                    <div style="filter: drop-shadow(0 4px 6px rgba(0,0,0,0.35));">
                                        <svg width="34" height="42" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M12 0C7.58 0 4 3.58 4 8C4 13.54 12 24 12 24C12 24 20 13.54 20 8C20 3.58 16.42 0 12 0Z" fill="#2563EB" stroke="#FFFFFF" stroke-width="1.5"/>
                                            <circle cx="12" cy="8" r="3.5" fill="#FFFFFF"/>
                                        </svg>
                                    </div>
                                    <div style="background: rgba(30, 58, 138, 0.95); color: #EFF6FF; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 9999px; margin-top: -6px; white-space: nowrap; box-shadow: 0 2px 4px rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.3); pointer-events: none; user-select: none;">
                                        🏠 Geser Pin Rumah
                                    </div>
                                </div>
                            `,
                        iconSize: [34, 54],
                        iconAnchor: [17, 42],
                    });
                },

                init() {
                    this.initMap();
                    window.addEventListener('resize', () => {
                        if (this.map) this.map.invalidateSize();
                    });
                    this.$watch('$wire.customer_latitude', () => {
                        this.syncFromInputs(false);
                    });
                    this.$watch('$wire.customer_longitude', () => {
                        this.syncFromInputs(false);
                    });
                },

                initMap() {
                    this.$nextTick(() => {
                        const mapEl = document.getElementById('customer-house-map');
                        if (!mapEl) return;

                        if (typeof L === 'undefined') {
                            if (this.retryCount < 50) {
                                this.retryCount++;
                                setTimeout(() => this.initMap(), 100);
                            }
                            return;
                        }

                        if (this.map) {
                            try { this.map.remove(); } catch (e) { }
                            this.map = null;
                            this.marker = null;
                        }
                        if (mapEl._leaflet_id) {
                            delete mapEl._leaflet_id;
                            mapEl.innerHTML = '';
                        }

                        const wire = this.$wire;
                        let rawLat = wire ? (wire.get ? wire.get('customer_latitude') : wire.customer_latitude) : null;
                        let rawLng = wire ? (wire.get ? wire.get('customer_longitude') : wire.customer_longitude) : null;

                        const latInput = document.getElementById('customer_latitude');
                        if (latInput && latInput.value && (!rawLat || rawLat === '0' || rawLat === 0)) {
                            rawLat = latInput.value;
                        }
                        const lngInput = document.getElementById('customer_longitude');
                        if (lngInput && lngInput.value && (!rawLng || rawLng === '0' || rawLng === 0)) {
                            rawLng = lngInput.value;
                        }

                        const parsedLat = parseFloat(rawLat);
                        const parsedLng = parseFloat(rawLng);
                        const hasExisting = Boolean(!isNaN(parsedLat) && !isNaN(parsedLng) && parsedLat !== 0 && parsedLng !== 0 && parsedLat >= -90 && parsedLat <= 90 && parsedLng >= -180 && parsedLng <= 180);

                        const currentLat = hasExisting ? parsedLat : -7.472613;
                        const currentLng = hasExisting ? parsedLng : 112.438171;

                        try {
                            this.map = L.map(mapEl, {
                                center: [currentLat, currentLng],
                                zoom: hasExisting ? 16 : 13,
                                zoomControl: true,
                            });

                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 19,
                                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                            }).addTo(this.map);

                            if (hasExisting) {
                                this.setMarker(currentLat, currentLng, false, false);
                            }

                            this.map.on('click', (e) => {
                                this.setMarker(e.latlng.lat, e.latlng.lng, false, true);
                                this.reverseGeocode(e.latlng.lat, e.latlng.lng);
                            });

                            if (window.ResizeObserver) {
                                const ro = new ResizeObserver(() => {
                                    if (this.map) this.map.invalidateSize();
                                });
                                ro.observe(mapEl);
                            }

                            const invalidate = () => {
                                if (this.map) {
                                    this.map.invalidateSize();
                                    if (this.marker) this.marker.update();
                                }
                            };
                            setTimeout(invalidate, 100);
                            setTimeout(invalidate, 300);
                            setTimeout(invalidate, 600);
                            setTimeout(invalidate, 1000);
                        } catch (err) {
                            console.error('Error creating Leaflet map for customer house:', err);
                        }
                    });
                },

                setMarker(lat, lng, pan = false, syncLivewire = true) {
                    const fixedLat = parseFloat(lat.toFixed(8));
                    const fixedLng = parseFloat(lng.toFixed(8));

                    this.hasMarker = true;
                    this.currentLatDisplay = fixedLat.toFixed(6);
                    this.currentLngDisplay = fixedLng.toFixed(6);

                    const latInput = document.getElementById('customer_latitude');
                    const lngInput = document.getElementById('customer_longitude');
                    if (latInput && !this.isDragging) latInput.value = fixedLat.toFixed(8);
                    if (lngInput && !this.isDragging) lngInput.value = fixedLng.toFixed(8);

                    if (this.marker) {
                        if (!this.isDragging) {
                            this.marker.setLatLng([fixedLat, fixedLng]);
                        }
                        if (this.marker.dragging && !this.marker.dragging.enabled()) {
                            this.marker.dragging.enable();
                        }
                    } else if (this.map) {
                        this.marker = L.marker([fixedLat, fixedLng], {
                            draggable: true,
                            autoPan: true,
                            icon: this.getMarkerIcon()
                        }).addTo(this.map);

                        if (this.marker.dragging) {
                            this.marker.dragging.enable();
                        }

                        this.marker.on('dragstart', () => {
                            this.isDragging = true;
                        });

                        this.marker.on('drag', (e) => {
                            const pos = e.target.getLatLng();
                            this.currentLatDisplay = pos.lat.toFixed(6);
                            this.currentLngDisplay = pos.lng.toFixed(6);
                            const latIn = document.getElementById('customer_latitude');
                            const lngIn = document.getElementById('customer_longitude');
                            if (latIn) latIn.value = pos.lat.toFixed(8);
                            if (lngIn) lngIn.value = pos.lng.toFixed(8);
                        });

                        this.marker.on('dragend', (e) => {
                            this.isDragging = false;
                            const pos = e.target.getLatLng();
                            this.setMarker(pos.lat, pos.lng, false, true);
                            this.reverseGeocode(pos.lat, pos.lng);
                        });
                    }

                    if (pan && this.map) {
                        this.map.panTo([fixedLat, fixedLng]);
                    }

                    if (syncLivewire) {
                        this.isSyncing = true;
                        const wire = this.$wire;
                        if (wire) {
                            if (wire.set) {
                                wire.set('customer_latitude', fixedLat.toString());
                                wire.set('customer_longitude', fixedLng.toString());
                            } else {
                                wire.customer_latitude = fixedLat.toString();
                                wire.customer_longitude = fixedLng.toString();
                            }
                        }
                        this.updateDistance(fixedLat, fixedLng);
                        setTimeout(() => { this.isSyncing = false; }, 800);
                    }
                },

                syncFromInputs(pan = false) {
                    if (this.isSyncing || this.isDragging) return;
                    const wire = this.$wire;
                    let rawLat = wire ? (wire.get ? wire.get('customer_latitude') : wire.customer_latitude) : null;
                    let rawLng = wire ? (wire.get ? wire.get('customer_longitude') : wire.customer_longitude) : null;
                    if (!rawLat) {
                        const el = document.getElementById('customer_latitude');
                        if (el) rawLat = el.value;
                    }
                    if (!rawLng) {
                        const el = document.getElementById('customer_longitude');
                        if (el) rawLng = el.value;
                    }
                    const lat = parseFloat(rawLat);
                    const lng = parseFloat(rawLng);
                    if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                        const curLatLng = this.marker ? this.marker.getLatLng() : null;
                        if (!curLatLng || Math.abs(curLatLng.lat - lat) > 0.00001 || Math.abs(curLatLng.lng - lng) > 0.00001) {
                            this.setMarker(lat, lng, pan, false);
                        }
                    }
                },

                centerOnMarker() {
                    if (this.marker && this.map) {
                        this.map.invalidateSize();
                        this.map.setView(this.marker.getLatLng(), Math.max(this.map.getZoom(), 16));
                    }
                },

                updateDistance(lat, lng) {
                    const wire = this.$wire;
                    const branch = (wire ? (wire.get ? wire.get('office_branch') : wire.office_branch) : null) || 'Kantor Pusat';
                    const officeCoords = {
                        'Kantor Pusat': { lat: -7.487391381663846, lon: 112.44006721604295 },
                        'Kantor Kas Mojosari': { lat: -7.518635412777564, lon: 112.55732458220886 },
                    };
                    const activeOffice = officeCoords[branch] || officeCoords['Kantor Pusat'];
                    const dist = this.calcHaversine(lat, lng, activeOffice.lat, activeOffice.lon);
                    if (wire) {
                        if (wire.set) {
                            wire.set('customer_path_distance', dist);
                        } else {
                            wire.customer_path_distance = dist;
                        }
                    }
                },

                calcHaversine(lat1, lon1, lat2, lon2) {
                    const R = 6371;
                    const dLat = (lat2 - lat1) * Math.PI / 180;
                    const dLon = (lon2 - lon1) * Math.PI / 180;
                    const a =
                        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                        Math.sin(dLon / 2) * Math.sin(dLon / 2);
                    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                    return parseFloat((R * c).toFixed(2));
                },

                async reverseGeocode(lat, lng) {
                    try {
                        let data = null;
                        try {
                            const res = await fetch(`/geocoding/reverse?lat=${lat}&lon=${lng}`, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            if (res.ok) {
                                const contentType = res.headers.get('content-type') || '';
                                if (contentType.includes('application/json')) {
                                    data = await res.json();
                                }
                            }
                        } catch (serverErr) {
                            console.warn('Backend reverse geocode failed, attempting direct OSM fallback:', serverErr);
                        }

                        if (!data || !data.address) {
                            const osmRes = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`);
                            if (osmRes.ok) {
                                data = await osmRes.json();
                            }
                        }

                        if (!data || !data.address) return;

                        const addr = data.address;
                        const village = addr.village || addr.suburb || addr.hamlet || '';
                        const district = addr.city_district || addr.district || addr.suburb || '';
                        const regency = addr.city || addr.town || addr.county || '';
                        const province = addr.state || addr.region || '';

                        const wire = this.$wire;
                        if (wire) {
                            if (wire.set) {
                                if (village) wire.set('customer_village', village);
                                if (district) wire.set('customer_district', district);
                                if (regency) wire.set('customer_regency', regency);
                                if (province) wire.set('customer_province', province);
                            } else {
                                if (village) wire.customer_village = village;
                                if (district) wire.customer_district = district;
                                if (regency) wire.customer_regency = regency;
                                if (province) wire.customer_province = province;
                            }
                        }
                        const vEl = document.getElementById('customer_village'); if (vEl && village) vEl.value = village;
                        const dEl = document.getElementById('customer_district'); if (dEl && district) dEl.value = district;
                        const rEl = document.getElementById('customer_regency'); if (rEl && regency) rEl.value = regency;
                        const pEl = document.getElementById('customer_province'); if (pEl && province) pEl.value = province;
                    } catch (err) {
                        console.error('Reverse geocode error:', err);
                    }
                },

                getGPSLocation() {
                    if (!navigator.geolocation) {
                        alert('Browser Anda tidak mendukung deteksi lokasi GPS.');
                        return;
                    }

                    this.isLocating = true;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.isLocating = false;
                            const lat = pos.coords.latitude;
                            const lng = pos.coords.longitude;
                            this.setMarker(lat, lng, true, true);
                            this.reverseGeocode(lat, lng);
                        },
                        (err) => {
                            this.isLocating = false;
                            console.error('Geolocation error:', err);
                            alert('Gagal membaca sinyal GPS: ' + (err.message || 'Izin ditolak.'));
                        },
                        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                    );
                },

                // Search methods
                onSearchInput(event) {
                    if (this.searchTimeout) clearTimeout(this.searchTimeout);
                    const val = (event && event.target ? event.target.value : this.searchQuery) || '';
                    this.searchQuery = val;
                    if (val.trim().length < 3) {
                        this.searchResults = [];
                        this.showSearchResults = false;
                        this.searchError = '';
                        this.isSearching = false;
                        return;
                    }
                    this.showSearchResults = true;
                    this.isSearching = true;
                    this.searchError = '';
                    this.searchTimeout = setTimeout(() => {
                        this.searchLocation();
                    }, 400);
                },

                async searchLocation() {
                    const q = (this.searchQuery || '').trim();
                    if (!q) return;
                    this.isSearching = true;
                    this.searchError = '';
                    this.showSearchResults = true;
                    try {
                        let data = null;
                        // 1. Try local server endpoint
                        try {
                            const res = await fetch(`/geocoding/search?q=${encodeURIComponent(q)}`, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            if (res.ok) {
                                const contentType = res.headers.get('content-type') || '';
                                if (contentType.includes('application/json')) {
                                    data = await res.json();
                                }
                            }
                        } catch (serverErr) {
                            console.warn('Backend geocoding search failed, attempting direct OSM fallback:', serverErr);
                        }

                        // 2. Direct OSM fallback if local server returns error / empty / non-JSON
                        if (!data || !Array.isArray(data)) {
                            const osmRes = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&addressdetails=1&countrycodes=id&limit=5`);
                            if (osmRes.ok) {
                                data = await osmRes.json();
                            }
                        }

                        this.searchResults = Array.isArray(data) ? data : [];
                        if (this.searchResults.length === 0) {
                            this.searchError = `Lokasi "${q}" tidak ditemukan. Coba gunakan nama kota / kecamatan lain.`;
                        }
                    } catch (err) {
                        console.error('Search error:', err);
                        this.searchError = 'Gagal memuat rekomendasi lokasi. Periksa koneksi internet Anda.';
                    } finally {
                        this.isSearching = false;
                        this.showSearchResults = true;
                    }
                },

                selectSearchResult(item) {
                    const lat = parseFloat(item.lat);
                    const lng = parseFloat(item.lon);
                    if (isNaN(lat) || isNaN(lng)) return;

                    this.setMarker(lat, lng, true, true);
                    this.reverseGeocode(lat, lng);
                    if (this.map) {
                        this.map.setView([lat, lng], 17);
                    }
                    this.showSearchResults = false;
                    this.searchQuery = item.display_name.split(',')[0];
                },

                clearSearch() {
                    this.searchQuery = '';
                    this.searchResults = [];
                    this.showSearchResults = false;
                    this.searchError = '';
                    this.isSearching = false;
                    if (this.searchTimeout) clearTimeout(this.searchTimeout);
                }
            };
        }

        function businessMapHandler() {
            return {
                map: null,
                marker: null,
                isLocating: false,
                hasMarker: false,
                currentLatDisplay: '',
                currentLngDisplay: '',
                retryCount: 0,
                isSyncing: false,
                isDragging: false,

                // Search
                searchQuery: '',
                searchResults: [],
                isSearching: false,
                searchError: '',
                showSearchResults: false,
                searchTimeout: null,

                getMarkerIcon() {
                    return L.divIcon({
                        className: 'business-custom-pin',
                        html: `
                                <div style="position: relative; cursor: grab; display: flex; flex-direction: column; align-items: center; -webkit-user-drag: none; user-select: none;">
                                    <div style="filter: drop-shadow(0 4px 6px rgba(0,0,0,0.35));">
                                        <svg width="34" height="42" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M12 0C7.58 0 4 3.58 4 8C4 13.54 12 24 12 24C12 24 20 13.54 20 8C20 3.58 16.42 0 12 0Z" fill="#DC2626" stroke="#FFFFFF" stroke-width="1.5"/>
                                            <circle cx="12" cy="8" r="3.5" fill="#FFFFFF"/>
                                        </svg>
                                    </div>
                                    <div style="background: rgba(69, 10, 10, 0.9); color: #FEF2F2; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 9999px; margin-top: -6px; white-space: nowrap; box-shadow: 0 2px 4px rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.3); pointer-events: none; user-select: none;">
                                        📍 Geser Pin
                                    </div>
                                </div>
                            `,
                        iconSize: [34, 54],
                        iconAnchor: [17, 42],
                    });
                },

                init() {
                    this.initMap();
                    window.addEventListener('resize', () => {
                        if (this.map) this.map.invalidateSize();
                    });
                    window.addEventListener('business-location-updated', (e) => {
                        if (e.detail && e.detail.lat && e.detail.lng) {
                            this.setMarker(e.detail.lat, e.detail.lng, true, false);
                            if (this.map) {
                                this.map.setView([e.detail.lat, e.detail.lng], 17);
                            }
                        }
                    });
                    this.$watch('$wire.business_latitude', () => {
                        this.syncFromInputs(false);
                    });
                    this.$watch('$wire.business_longitude', () => {
                        this.syncFromInputs(false);
                    });
                },

                initMap() {
                    this.$nextTick(() => {
                        const mapEl = document.getElementById('business-map');
                        if (!mapEl) return;

                        if (typeof L === 'undefined') {
                            if (this.retryCount < 50) {
                                this.retryCount++;
                                setTimeout(() => this.initMap(), 100);
                            }
                            return;
                        }

                        if (this.map) {
                            try { this.map.remove(); } catch (e) { }
                            this.map = null;
                            this.marker = null;
                        }
                        if (mapEl._leaflet_id) {
                            delete mapEl._leaflet_id;
                            mapEl.innerHTML = '';
                        }

                        const wire = this.$wire;
                        let rawLat = wire ? (wire.get ? wire.get('business_latitude') : wire.business_latitude) : null;
                        let rawLng = wire ? (wire.get ? wire.get('business_longitude') : wire.business_longitude) : null;

                        const latInput = document.getElementById('business_latitude');
                        if (latInput && latInput.value && (!rawLat || rawLat === '0' || rawLat === 0)) {
                            rawLat = latInput.value;
                        }
                        const lngInput = document.getElementById('business_longitude');
                        if (lngInput && lngInput.value && (!rawLng || rawLng === '0' || rawLng === 0)) {
                            rawLng = lngInput.value;
                        }

                        const parsedLat = parseFloat(rawLat);
                        const parsedLng = parseFloat(rawLng);
                        const hasExisting = Boolean(!isNaN(parsedLat) && !isNaN(parsedLng) && parsedLat !== 0 && parsedLng !== 0 && parsedLat >= -90 && parsedLat <= 90 && parsedLng >= -180 && parsedLng <= 180);

                        const currentLat = hasExisting ? parsedLat : -7.472613;
                        const currentLng = hasExisting ? parsedLng : 112.438171;

                        try {
                            this.map = L.map(mapEl, {
                                center: [currentLat, currentLng],
                                zoom: hasExisting ? 16 : 13,
                                zoomControl: true,
                            });

                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 19,
                                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                            }).addTo(this.map);

                            if (hasExisting) {
                                this.setMarker(currentLat, currentLng, false, false);
                            }

                            this.map.on('click', (e) => {
                                this.setMarker(e.latlng.lat, e.latlng.lng, false, true);
                                this.reverseGeocode(e.latlng.lat, e.latlng.lng);
                            });

                            if (window.ResizeObserver) {
                                const ro = new ResizeObserver(() => {
                                    if (this.map) this.map.invalidateSize();
                                });
                                ro.observe(mapEl);
                            }

                            const invalidate = () => {
                                if (this.map) {
                                    this.map.invalidateSize();
                                    if (this.marker) this.marker.update();
                                }
                            };
                            setTimeout(invalidate, 100);
                            setTimeout(invalidate, 300);
                            setTimeout(invalidate, 600);
                            setTimeout(invalidate, 1000);
                        } catch (err) {
                            console.error('Error creating Leaflet map:', err);
                        }
                    });
                },

                setMarker(lat, lng, pan = false, syncLivewire = true) {
                    const fixedLat = parseFloat(lat.toFixed(8));
                    const fixedLng = parseFloat(lng.toFixed(8));

                    this.hasMarker = true;
                    this.currentLatDisplay = fixedLat.toFixed(6);
                    this.currentLngDisplay = fixedLng.toFixed(6);

                    const latInput = document.getElementById('business_latitude');
                    const lngInput = document.getElementById('business_longitude');
                    if (latInput && !this.isDragging) latInput.value = fixedLat.toFixed(8);
                    if (lngInput && !this.isDragging) lngInput.value = fixedLng.toFixed(8);

                    if (this.marker) {
                        if (!this.isDragging) {
                            this.marker.setLatLng([fixedLat, fixedLng]);
                        }
                        if (this.marker.dragging && !this.marker.dragging.enabled()) {
                            this.marker.dragging.enable();
                        }
                    } else if (this.map) {
                        this.marker = L.marker([fixedLat, fixedLng], {
                            draggable: true,
                            autoPan: true,
                            icon: this.getMarkerIcon()
                        }).addTo(this.map);

                        if (this.marker.dragging) {
                            this.marker.dragging.enable();
                        }

                        this.marker.on('dragstart', () => {
                            this.isDragging = true;
                        });

                        this.marker.on('drag', (e) => {
                            const pos = e.target.getLatLng();
                            this.currentLatDisplay = pos.lat.toFixed(6);
                            this.currentLngDisplay = pos.lng.toFixed(6);
                            const latIn = document.getElementById('business_latitude');
                            const lngIn = document.getElementById('business_longitude');
                            if (latIn) latIn.value = pos.lat.toFixed(8);
                            if (lngIn) lngIn.value = pos.lng.toFixed(8);
                        });

                        this.marker.on('dragend', (e) => {
                            this.isDragging = false;
                            const pos = e.target.getLatLng();
                            this.setMarker(pos.lat, pos.lng, false, true);
                            this.reverseGeocode(pos.lat, pos.lng);
                        });
                    }

                    if (pan && this.map) {
                        this.map.panTo([fixedLat, fixedLng]);
                    }

                    if (syncLivewire) {
                        this.isSyncing = true;
                        const wire = this.$wire;
                        if (wire) {
                            if (wire.set) {
                                wire.set('business_latitude', fixedLat.toString());
                                wire.set('business_longitude', fixedLng.toString());
                            } else {
                                wire.business_latitude = fixedLat.toString();
                                wire.business_longitude = fixedLng.toString();
                            }
                        }
                        this.updateDistance(fixedLat, fixedLng);
                        setTimeout(() => { this.isSyncing = false; }, 800);
                    }
                },

                syncFromInputs(pan = false) {
                    if (this.isSyncing || this.isDragging) return;
                    const wire = this.$wire;
                    let rawLat = wire ? (wire.get ? wire.get('business_latitude') : wire.business_latitude) : null;
                    let rawLng = wire ? (wire.get ? wire.get('business_longitude') : wire.business_longitude) : null;
                    if (!rawLat) {
                        const el = document.getElementById('business_latitude');
                        if (el) rawLat = el.value;
                    }
                    if (!rawLng) {
                        const el = document.getElementById('business_longitude');
                        if (el) rawLng = el.value;
                    }
                    const lat = parseFloat(rawLat);
                    const lng = parseFloat(rawLng);
                    if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                        const curLatLng = this.marker ? this.marker.getLatLng() : null;
                        if (!curLatLng || Math.abs(curLatLng.lat - lat) > 0.00001 || Math.abs(curLatLng.lng - lng) > 0.00001) {
                            this.setMarker(lat, lng, pan, false);
                        }
                    }
                },

                centerOnMarker() {
                    if (this.marker && this.map) {
                        this.map.invalidateSize();
                        this.map.setView(this.marker.getLatLng(), Math.max(this.map.getZoom(), 16));
                    }
                },

                updateDistance(lat, lng) {
                    const wire = this.$wire;
                    const branch = (wire ? (wire.get ? wire.get('office_branch') : wire.office_branch) : null) || 'Kantor Pusat';
                    const officeCoords = {
                        'Kantor Pusat': { lat: -7.487391381663846, lon: 112.44006721604295 },
                        'Kantor Kas Mojosari': { lat: -7.518635412777564, lon: 112.55732458220886 },
                    };
                    const activeOffice = officeCoords[branch] || officeCoords['Kantor Pusat'];
                    const dist = this.calcHaversine(lat, lng, activeOffice.lat, activeOffice.lon);
                    if (wire) {
                        if (wire.set) {
                            wire.set('path_distance', dist);
                        } else {
                            wire.path_distance = dist;
                        }
                    }
                },

                calcHaversine(lat1, lon1, lat2, lon2) {
                    const R = 6371;
                    const dLat = (lat2 - lat1) * Math.PI / 180;
                    const dLon = (lon2 - lon1) * Math.PI / 180;
                    const a =
                        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                        Math.sin(dLon / 2) * Math.sin(dLon / 2);
                    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                    return parseFloat((R * c).toFixed(2));
                },

                async reverseGeocode(lat, lng) {
                    try {
                        let data = null;
                        try {
                            const res = await fetch(`/geocoding/reverse?lat=${lat}&lon=${lng}`, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            if (res.ok) {
                                const contentType = res.headers.get('content-type') || '';
                                if (contentType.includes('application/json')) {
                                    data = await res.json();
                                }
                            }
                        } catch (serverErr) {
                            console.warn('Backend reverse geocode failed, attempting direct OSM fallback:', serverErr);
                        }

                        if (!data || !data.address) {
                            const osmRes = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`);
                            if (osmRes.ok) {
                                data = await osmRes.json();
                            }
                        }

                        if (!data || !data.address) return;

                        const addr = data.address;
                        const village = addr.village || addr.suburb || addr.hamlet || '';
                        const district = addr.city_district || addr.district || addr.suburb || '';
                        const regency = addr.city || addr.town || addr.county || '';
                        const province = addr.state || addr.region || '';

                        const wire = this.$wire;
                        if (wire) {
                            if (wire.set) {
                                if (village) wire.set('business_village', village);
                                if (district) wire.set('business_district', district);
                                if (regency) wire.set('business_regency', regency);
                                if (province) wire.set('business_province', province);
                            } else {
                                if (village) wire.business_village = village;
                                if (district) wire.business_district = district;
                                if (regency) wire.business_regency = regency;
                                if (province) wire.business_province = province;
                            }
                        }
                        const vEl = document.getElementById('business_village'); if (vEl && village) vEl.value = village;
                        const dEl = document.getElementById('business_district'); if (dEl && district) dEl.value = district;
                        const rEl = document.getElementById('business_regency'); if (rEl && regency) rEl.value = regency;
                        const pEl = document.getElementById('business_province'); if (pEl && province) pEl.value = province;
                    } catch (err) {
                        console.error('Reverse geocode error:', err);
                    }
                },

                getGPSLocation() {
                    if (!navigator.geolocation) {
                        alert('Browser Anda tidak mendukung deteksi lokasi GPS.');
                        return;
                    }

                    this.isLocating = true;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.isLocating = false;
                            const lat = pos.coords.latitude;
                            const lng = pos.coords.longitude;
                            this.setMarker(lat, lng, true, true);
                            this.reverseGeocode(lat, lng);
                        },
                        (err) => {
                            this.isLocating = false;
                            console.error('Geolocation error:', err);
                            alert('Gagal membaca sinyal GPS: ' + (err.message || 'Izin ditolak.'));
                        },
                        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                    );
                },

                // Search methods
                onSearchInput(event) {
                    if (this.searchTimeout) clearTimeout(this.searchTimeout);
                    const val = (event && event.target ? event.target.value : this.searchQuery) || '';
                    this.searchQuery = val;
                    if (val.trim().length < 3) {
                        this.searchResults = [];
                        this.showSearchResults = false;
                        this.searchError = '';
                        this.isSearching = false;
                        return;
                    }
                    this.showSearchResults = true;
                    this.isSearching = true;
                    this.searchError = '';
                    this.searchTimeout = setTimeout(() => {
                        this.searchLocation();
                    }, 400);
                },

                async searchLocation() {
                    const q = (this.searchQuery || '').trim();
                    if (!q) return;
                    this.isSearching = true;
                    this.searchError = '';
                    this.showSearchResults = true;
                    try {
                        let data = null;
                        // 1. Try local server endpoint
                        try {
                            const res = await fetch(`/geocoding/search?q=${encodeURIComponent(q)}`, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            if (res.ok) {
                                const contentType = res.headers.get('content-type') || '';
                                if (contentType.includes('application/json')) {
                                    data = await res.json();
                                }
                            }
                        } catch (serverErr) {
                            console.warn('Backend geocoding search failed, attempting direct OSM fallback:', serverErr);
                        }

                        // 2. Direct OSM fallback if local server returns error / empty / non-JSON
                        if (!data || !Array.isArray(data)) {
                            const osmRes = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&addressdetails=1&countrycodes=id&limit=5`);
                            if (osmRes.ok) {
                                data = await osmRes.json();
                            }
                        }

                        this.searchResults = Array.isArray(data) ? data : [];
                        if (this.searchResults.length === 0) {
                            this.searchError = `Lokasi "${q}" tidak ditemukan. Coba gunakan nama kota / kecamatan lain.`;
                        }
                    } catch (err) {
                        console.error('Search error:', err);
                        this.searchError = 'Gagal memuat rekomendasi lokasi. Periksa koneksi internet Anda.';
                    } finally {
                        this.isSearching = false;
                        this.showSearchResults = true;
                    }
                },

                selectSearchResult(item) {
                    const lat = parseFloat(item.lat);
                    const lng = parseFloat(item.lon);
                    if (isNaN(lat) || isNaN(lng)) return;

                    this.setMarker(lat, lng, true, true);
                    this.reverseGeocode(lat, lng);
                    if (this.map) {
                        this.map.setView([lat, lng], 17);
                    }
                    this.showSearchResults = false;
                    this.searchQuery = item.display_name.split(',')[0];
                },

                clearSearch() {
                    this.searchQuery = '';
                    this.searchResults = [];
                    this.showSearchResults = false;
                    this.searchError = '';
                    this.isSearching = false;
                    if (this.searchTimeout) clearTimeout(this.searchTimeout);
                },

                copyFromHouse() {
                    const wire = this.$wire;
                    let rawLat = wire ? (wire.get ? wire.get('customer_latitude') : wire.customer_latitude) : null;
                    let rawLng = wire ? (wire.get ? wire.get('customer_longitude') : wire.customer_longitude) : null;
                    if (!rawLat) {
                        const el = document.getElementById('customer_latitude');
                        if (el) rawLat = el.value;
                    }
                    if (!rawLng) {
                        const el = document.getElementById('customer_longitude');
                        if (el) rawLng = el.value;
                    }
                    const lat = parseFloat(rawLat);
                    const lng = parseFloat(rawLng);
                    if (isNaN(lat) || isNaN(lng) || lat === 0 || lng === 0) {
                        alert('Titik koordinat rumah nasabah belum ditentukan. Silakan tentukan pin lokasi rumah terlebih dahulu.');
                        return;
                    }

                    const village = (wire ? (wire.get ? wire.get('customer_village') : wire.customer_village) : null) || (document.getElementById('customer_village')?.value ?? '');
                    const district = (wire ? (wire.get ? wire.get('customer_district') : wire.customer_district) : null) || (document.getElementById('customer_district')?.value ?? '');
                    const regency = (wire ? (wire.get ? wire.get('customer_regency') : wire.customer_regency) : null) || (document.getElementById('customer_regency')?.value ?? '');
                    const province = (wire ? (wire.get ? wire.get('customer_province') : wire.customer_province) : null) || (document.getElementById('customer_province')?.value ?? '');

                    if (wire) {
                        if (wire.set) {
                            if (village) wire.set('business_village', village);
                            if (district) wire.set('business_district', district);
                            if (regency) wire.set('business_regency', regency);
                            if (province) wire.set('business_province', province);
                        } else {
                            if (village) wire.business_village = village;
                            if (district) wire.business_district = district;
                            if (regency) wire.business_regency = regency;
                            if (province) wire.business_province = province;
                        }
                    }

                    const vIn = document.getElementById('business_village'); if (vIn && village) vIn.value = village;
                    const dIn = document.getElementById('business_district'); if (dIn && district) dIn.value = district;
                    const rIn = document.getElementById('business_regency'); if (rIn && regency) rIn.value = regency;
                    const pIn = document.getElementById('business_province'); if (pIn && province) pIn.value = province;

                    this.setMarker(lat, lng, true, true);
                    if (this.map) {
                        this.map.setView([lat, lng], 17);
                    }
                }
            };
        }

        window.photoCropperHandler = photoCropperHandler;
        window.customerHouseMapHandler = customerHouseMapHandler;
        window.businessMapHandler = businessMapHandler;

        function collateralMapHandler(config = {}) {
            return {
                config: config,
                map: null,
                marker: null,
                isLocating: false,
                hasMarker: false,
                currentLatDisplay: '',
                currentLngDisplay: '',
                retryCount: 0,
                isSyncing: false,
                isDragging: false,

                // Search
                searchQuery: '',
                searchResults: [],
                isSearching: false,
                searchError: '',
                showSearchResults: false,
                searchTimeout: null,

                getMarkerIcon() {
                    return L.divIcon({
                        className: 'collateral-custom-pin',
                        html: `
                                <div style="position: relative; cursor: grab; display: flex; flex-direction: column; align-items: center; -webkit-user-drag: none; user-select: none;">
                                    <div style="filter: drop-shadow(0 4px 6px rgba(0,0,0,0.35));">
                                        <svg width="34" height="42" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M12 0C7.58 0 4 3.58 4 8C4 13.54 12 24 12 24C12 24 20 13.54 20 8C20 3.58 16.42 0 12 0Z" fill="#4F46E5" stroke="#FFFFFF" stroke-width="1.5"/>
                                            <circle cx="12" cy="8" r="3.5" fill="#FFFFFF"/>
                                        </svg>
                                    </div>
                                    <div style="background: rgba(30, 27, 75, 0.9); color: #EEF2FF; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 9999px; margin-top: -6px; white-space: nowrap; box-shadow: 0 2px 4px rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.3); pointer-events: none; user-select: none;">
                                        📍 Geser Pin
                                    </div>
                                </div>
                            `,
                        iconSize: [34, 54],
                        iconAnchor: [17, 42],
                    });
                },

                init() {
                    this.initMap();
                    window.addEventListener('resize', () => {
                        if (this.map) this.map.invalidateSize();
                    });
                    window.addEventListener('init-collateral-map', () => {
                        setTimeout(() => this.initMap(), 150);
                    });
                    window.addEventListener('collateral-location-updated', (e) => {
                        if (e.detail && e.detail.lat && e.detail.lng) {
                            this.setMarker(e.detail.lat, e.detail.lng, true, false);
                            if (this.map) {
                                this.map.setView([e.detail.lat, e.detail.lng], 17);
                            }
                        }
                    });
                    this.$watch('$wire.new_latitude', () => {
                        this.syncFromInputs(false);
                    });
                    this.$watch('$wire.new_longitude', () => {
                        this.syncFromInputs(false);
                    });
                },

                initMap() {
                    this.$nextTick(() => {
                        const mapEl = document.getElementById('collateral-map');
                        if (!mapEl) return;

                        if (typeof L === 'undefined') {
                            if (this.retryCount < 50) {
                                this.retryCount++;
                                setTimeout(() => this.initMap(), 100);
                            }
                            return;
                        }

                        if (this.map) {
                            try { this.map.remove(); } catch (e) { }
                            this.map = null;
                            this.marker = null;
                        }
                        if (mapEl._leaflet_id) {
                            delete mapEl._leaflet_id;
                            mapEl.innerHTML = '';
                        }

                        const wire = this.$wire;
                        let rawLat = wire ? (wire.get ? wire.get('new_latitude') : wire.new_latitude) : null;
                        let rawLng = wire ? (wire.get ? wire.get('new_longitude') : wire.new_longitude) : null;

                        const latInput = document.getElementById('new_latitude');
                        if (latInput && latInput.value && (!rawLat || rawLat === '0' || rawLat === 0)) {
                            rawLat = latInput.value;
                        }
                        const lngInput = document.getElementById('new_longitude');
                        if (lngInput && lngInput.value && (!rawLng || rawLng === '0' || rawLng === 0)) {
                            rawLng = lngInput.value;
                        }

                        const parsedLat = parseFloat(rawLat);
                        const parsedLng = parseFloat(rawLng);
                        const hasExisting = Boolean(!isNaN(parsedLat) && !isNaN(parsedLng) && parsedLat !== 0 && parsedLng !== 0 && parsedLat >= -90 && parsedLat <= 90 && parsedLng >= -180 && parsedLng <= 180);

                        const defaultCenterLat = -7.472613;
                        const defaultCenterLng = 112.438171;

                        const currentLat = hasExisting ? parsedLat : defaultCenterLat;
                        const currentLng = hasExisting ? parsedLng : defaultCenterLng;

                        try {
                            this.map = L.map(mapEl, {
                                center: [currentLat, currentLng],
                                zoom: hasExisting ? 16 : 14,
                                zoomControl: true,
                            });

                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 19,
                                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                            }).addTo(this.map);

                            // Always initialize draggable pin so user can immediately drag it
                            this.setMarker(currentLat, currentLng, false, hasExisting);

                            this.map.on('click', (e) => {
                                this.setMarker(e.latlng.lat, e.latlng.lng, false, true);
                                this.reverseGeocode(e.latlng.lat, e.latlng.lng);
                            });

                            if (window.ResizeObserver) {
                                const ro = new ResizeObserver(() => {
                                    if (this.map) this.map.invalidateSize();
                                });
                                ro.observe(mapEl);
                            }

                            const invalidate = () => {
                                if (this.map) {
                                    this.map.invalidateSize();
                                    if (this.marker) this.marker.update();
                                }
                            };
                            setTimeout(invalidate, 100);
                            setTimeout(invalidate, 300);
                            setTimeout(invalidate, 600);
                        } catch (err) {
                            console.error('Error creating Leaflet map for collateral:', err);
                        }
                    });
                },

                setMarker(lat, lng, pan = false, syncLivewire = true) {
                    const fixedLat = parseFloat(lat.toFixed(8));
                    const fixedLng = parseFloat(lng.toFixed(8));

                    this.hasMarker = true;
                    this.currentLatDisplay = fixedLat.toFixed(6);
                    this.currentLngDisplay = fixedLng.toFixed(6);

                    const latInput = document.getElementById('new_latitude');
                    const lngInput = document.getElementById('new_longitude');
                    if (latInput && !this.isDragging) latInput.value = fixedLat.toFixed(8);
                    if (lngInput && !this.isDragging) lngInput.value = fixedLng.toFixed(8);

                    if (this.marker) {
                        if (!this.isDragging) {
                            this.marker.setLatLng([fixedLat, fixedLng]);
                        }
                        if (this.marker.dragging && !this.marker.dragging.enabled()) {
                            this.marker.dragging.enable();
                        }
                    } else if (this.map) {
                        this.marker = L.marker([fixedLat, fixedLng], {
                            draggable: true,
                            autoPan: true,
                            icon: this.getMarkerIcon()
                        }).addTo(this.map);

                        if (this.marker.dragging) {
                            this.marker.dragging.enable();
                        }

                        this.marker.on('dragstart', () => {
                            this.isDragging = true;
                        });

                        this.marker.on('drag', (e) => {
                            const pos = e.target.getLatLng();
                            this.currentLatDisplay = pos.lat.toFixed(6);
                            this.currentLngDisplay = pos.lng.toFixed(6);
                            const latIn = document.getElementById('new_latitude');
                            const lngIn = document.getElementById('new_longitude');
                            if (latIn) latIn.value = pos.lat.toFixed(8);
                            if (lngIn) lngIn.value = pos.lng.toFixed(8);
                        });

                        this.marker.on('dragend', (e) => {
                            this.isDragging = false;
                            const pos = e.target.getLatLng();
                            this.setMarker(pos.lat, pos.lng, false, true);
                            this.reverseGeocode(pos.lat, pos.lng);
                        });
                    }

                    if (pan && this.map) {
                        this.map.panTo([fixedLat, fixedLng]);
                    }

                    if (syncLivewire) {
                        this.isSyncing = true;
                        const wire = this.$wire;
                        if (wire) {
                            if (wire.set) {
                                wire.set('new_latitude', fixedLat);
                                wire.set('new_longitude', fixedLng);
                            } else {
                                wire.new_latitude = fixedLat;
                                wire.new_longitude = fixedLng;
                            }
                        }
                        this.updateDistance(fixedLat, fixedLng);
                        setTimeout(() => { this.isSyncing = false; }, 800);
                    }
                },

                syncFromInputs(pan = false) {
                    if (this.isSyncing || this.isDragging) return;
                    const wire = this.$wire;
                    let rawLat = wire ? (wire.get ? wire.get('new_latitude') : wire.new_latitude) : null;
                    let rawLng = wire ? (wire.get ? wire.get('new_longitude') : wire.new_longitude) : null;
                    if (!rawLat) {
                        const el = document.getElementById('new_latitude');
                        if (el) rawLat = el.value;
                    }
                    if (!rawLng) {
                        const el = document.getElementById('new_longitude');
                        if (el) rawLng = el.value;
                    }
                    const lat = parseFloat(rawLat);
                    const lng = parseFloat(rawLng);
                    if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                        const curLatLng = this.marker ? this.marker.getLatLng() : null;
                        if (!curLatLng || Math.abs(curLatLng.lat - lat) > 0.00001 || Math.abs(curLatLng.lng - lng) > 0.00001) {
                            this.setMarker(lat, lng, pan, false);
                        }
                    }
                },

                centerOnMarker() {
                    if (this.marker && this.map) {
                        this.map.invalidateSize();
                        this.map.panTo(this.marker.getLatLng());
                    }
                },

                updateDistance(lat, lng) {
                    const wire = this.$wire;
                    const officeCoords = {
                        'Kantor Pusat': { lat: -7.487391381663846, lon: 112.44006721604295 },
                        'Kantor Kas Mojosari': { lat: -7.518635412777564, lon: 112.55732458220886 },
                    };
                    const branch = 'Kantor Pusat';
                    const activeOffice = officeCoords[branch] || officeCoords['Kantor Pusat'];
                    const dist = this.calcHaversine(lat, lng, activeOffice.lat, activeOffice.lon);
                    if (wire) {
                        if (wire.set) {
                            wire.set('new_path_distance', dist);
                        } else {
                            wire.new_path_distance = dist;
                        }
                    }
                },

                calcHaversine(lat1, lon1, lat2, lon2) {
                    const R = 6371;
                    const dLat = (lat2 - lat1) * Math.PI / 180;
                    const dLon = (lon2 - lon1) * Math.PI / 180;
                    const a =
                        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                        Math.sin(dLon / 2) * Math.sin(dLon / 2);
                    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                    return parseFloat((R * c).toFixed(2));
                },

                async reverseGeocode(lat, lng) {
                    try {
                        let data = null;
                        try {
                            const res = await fetch(`/geocoding/reverse?lat=${lat}&lon=${lng}`, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            if (res.ok) {
                                const contentType = res.headers.get('content-type') || '';
                                if (contentType.includes('application/json')) {
                                    data = await res.json();
                                }
                            }
                        } catch (serverErr) {
                            console.warn('Backend reverse geocode failed, attempting direct OSM fallback:', serverErr);
                        }

                        if (!data || !data.address) {
                            const osmRes = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`);
                            if (osmRes.ok) {
                                data = await osmRes.json();
                            }
                        }

                        if (!data || !data.address) return;

                        const addr = data.address;
                        const village = addr.village || addr.suburb || addr.hamlet || '';
                        const district = addr.city_district || addr.district || addr.suburb || '';
                        const regency = addr.city || addr.town || addr.county || '';
                        const province = addr.state || addr.region || '';

                        const wire = this.$wire;
                        if (wire) {
                            if (wire.set) {
                                if (village) wire.set('new_village', village);
                                if (district) wire.set('new_district', district);
                                if (regency) wire.set('new_regency', regency);
                                if (province) wire.set('new_province', province);
                            } else {
                                if (village) wire.new_village = village;
                                if (district) wire.new_district = district;
                                if (regency) wire.new_regency = regency;
                                if (province) wire.new_province = province;
                            }
                        }
                    } catch (err) {
                        console.error('Reverse geocode error:', err);
                    }
                },

                getGPSLocation() {
                    if (!navigator.geolocation) {
                        alert('Browser Anda tidak mendukung deteksi lokasi GPS.');
                        return;
                    }

                    this.isLocating = true;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.isLocating = false;
                            const lat = pos.coords.latitude;
                            const lng = pos.coords.longitude;
                            this.setMarker(lat, lng, true, true);
                            this.reverseGeocode(lat, lng);
                        },
                        (err) => {
                            this.isLocating = false;
                            console.error('Geolocation error:', err);
                            alert('Gagal membaca sinyal GPS: ' + (err.message || 'Izin ditolak.'));
                        },
                        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                    );
                },

                // Search methods
                onSearchInput(event) {
                    if (this.searchTimeout) clearTimeout(this.searchTimeout);
                    const val = (event && event.target ? event.target.value : this.searchQuery) || '';
                    this.searchQuery = val;
                    if (val.trim().length < 3) {
                        this.searchResults = [];
                        this.showSearchResults = false;
                        this.searchError = '';
                        this.isSearching = false;
                        return;
                    }
                    this.showSearchResults = true;
                    this.isSearching = true;
                    this.searchError = '';
                    this.searchTimeout = setTimeout(() => {
                        this.searchLocation();
                    }, 400);
                },

                async searchLocation() {
                    const q = (this.searchQuery || '').trim();
                    if (!q) return;
                    this.isSearching = true;
                    this.searchError = '';
                    this.showSearchResults = true;
                    try {
                        let data = null;
                        // 1. Try local server endpoint
                        try {
                            const res = await fetch(`/geocoding/search?q=${encodeURIComponent(q)}`, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            if (res.ok) {
                                const contentType = res.headers.get('content-type') || '';
                                if (contentType.includes('application/json')) {
                                    data = await res.json();
                                }
                            }
                        } catch (serverErr) {
                            console.warn('Backend geocoding search failed, attempting direct OSM fallback:', serverErr);
                        }

                        // 2. Direct OSM fallback if local server returns error / empty / non-JSON
                        if (!data || !Array.isArray(data)) {
                            const osmRes = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&addressdetails=1&countrycodes=id&limit=5`);
                            if (osmRes.ok) {
                                data = await osmRes.json();
                            }
                        }

                        this.searchResults = Array.isArray(data) ? data : [];
                        if (this.searchResults.length === 0) {
                            this.searchError = `Lokasi "${q}" tidak ditemukan. Coba gunakan nama kota / kecamatan lain.`;
                        }
                    } catch (err) {
                        console.error('Search error:', err);
                        this.searchError = 'Gagal memuat rekomendasi lokasi. Periksa koneksi internet Anda.';
                    } finally {
                        this.isSearching = false;
                        this.showSearchResults = true;
                    }
                },

                selectSearchResult(item) {
                    const lat = parseFloat(item.lat);
                    const lng = parseFloat(item.lon);
                    if (isNaN(lat) || isNaN(lng)) return;

                    this.setMarker(lat, lng, true, true);
                    this.reverseGeocode(lat, lng);
                    if (this.map) {
                        this.map.setView([lat, lng], 17);
                    }
                    this.showSearchResults = false;
                    this.searchQuery = item.display_name.split(',')[0];
                },

                clearSearch() {
                    this.searchQuery = '';
                    this.searchResults = [];
                    this.showSearchResults = false;
                    this.searchError = '';
                    this.isSearching = false;
                    if (this.searchTimeout) clearTimeout(this.searchTimeout);
                },

                copyFromHouse() {
                    const cust = this.config?.customer || {};
                    let rawLat = cust.latitude;
                    let rawLng = cust.longitude;
                    const lat = parseFloat(rawLat);
                    const lng = parseFloat(rawLng);
                    if (isNaN(lat) || isNaN(lng) || lat === 0 || lng === 0) {
                        alert('Data lokasi rumah nasabah belum memiliki koordinat GPS.');
                        return;
                    }

                    const wire = this.$wire;
                    if (wire) {
                        if (wire.set) {
                            if (cust.address) {
                                wire.set('new_property_address', cust.address);
                                wire.set('new_location_address', cust.address);
                            }
                            if (cust.village) wire.set('new_village', cust.village);
                            if (cust.district) wire.set('new_district', cust.district);
                            if (cust.regency) wire.set('new_regency', cust.regency);
                            if (cust.province) wire.set('new_province', cust.province);
                        } else {
                            if (cust.address) {
                                wire.new_property_address = cust.address;
                                wire.new_location_address = cust.address;
                            }
                            if (cust.village) wire.new_village = cust.village;
                            if (cust.district) wire.new_district = cust.district;
                            if (cust.regency) wire.new_regency = cust.regency;
                            if (cust.province) wire.new_province = cust.province;
                        }
                    }

                    const vIn = document.getElementById('new_village'); if (vIn && cust.village) vIn.value = cust.village;
                    const dIn = document.getElementById('new_district'); if (dIn && cust.district) dIn.value = cust.district;
                    const rIn = document.getElementById('new_regency'); if (rIn && cust.regency) rIn.value = cust.regency;
                    const pIn = document.getElementById('new_province'); if (pIn && cust.province) pIn.value = cust.province;

                    this.setMarker(lat, lng, true, true);
                    if (this.map) {
                        this.map.setView([lat, lng], 17);
                    }
                },

                copyFromBusiness() {
                    const biz = this.config?.business || {};
                    let rawLat = biz.latitude;
                    let rawLng = biz.longitude;
                    const lat = parseFloat(rawLat);
                    const lng = parseFloat(rawLng);
                    if (isNaN(lat) || isNaN(lng) || lat === 0 || lng === 0) {
                        alert('Data lokasi tempat usaha belum memiliki koordinat GPS.');
                        return;
                    }

                    const wire = this.$wire;
                    if (wire) {
                        if (wire.set) {
                            if (biz.village) wire.set('new_village', biz.village);
                            if (biz.district) wire.set('new_district', biz.district);
                            if (biz.regency) wire.set('new_regency', biz.regency);
                            if (biz.province) wire.set('new_province', biz.province);
                        } else {
                            if (biz.village) wire.new_village = biz.village;
                            if (biz.district) wire.new_district = biz.district;
                            if (biz.regency) wire.new_regency = biz.regency;
                            if (biz.province) wire.new_province = biz.province;
                        }
                    }

                    const vIn = document.getElementById('new_village'); if (vIn && biz.village) vIn.value = biz.village;
                    const dIn = document.getElementById('new_district'); if (dIn && biz.district) dIn.value = biz.district;
                    const rIn = document.getElementById('new_regency'); if (rIn && biz.regency) rIn.value = biz.regency;
                    const pIn = document.getElementById('new_province'); if (pIn && biz.province) pIn.value = biz.province;

                    this.setMarker(lat, lng, true, true);
                    if (this.map) {
                        this.map.setView([lat, lng], 17);
                    }
                }
            };
        }

        window.collateralMapHandler = collateralMapHandler;

        const registerAlpineComponents = () => {
            if (window.Alpine) {
                window.Alpine.data('photoCropperHandler', photoCropperHandler);
                window.Alpine.data('customerHouseMapHandler', customerHouseMapHandler);
                window.Alpine.data('businessMapHandler', businessMapHandler);
                window.Alpine.data('collateralMapHandler', (config = {}) => collateralMapHandler(config));
            }
        };

        if (window.Alpine) {
            registerAlpineComponents();
        } else {
            document.addEventListener('alpine:init', registerAlpineComponents);
        }
    </script>
@endpush