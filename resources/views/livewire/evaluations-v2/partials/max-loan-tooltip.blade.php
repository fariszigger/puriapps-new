@php
    $details = $details ?? ($calc['maxLoanDetails'] ?? null);
@endphp

@if($details)
    <div x-data="{ open: false }"
         @mouseenter="open = true"
         @mouseleave="open = false"
         @click.away="open = false"
         class="relative inline-block {{ $wrapperClass ?? '' }}">

        <!-- Trigger element -->
        <div @click="open = !open"
             class="cursor-pointer inline-flex items-center gap-1.5 group select-none {{ $triggerClass ?? '' }}">
            {{ $slot ?? '' }}
            <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-purple-200/90 group-hover:bg-purple-300 text-purple-900 text-[10px] font-black transition-transform group-hover:scale-110 shadow-2xs"
                  title="Klik atau sorot untuk melihat cara perhitungan">
                ?
            </span>
        </div>

        <!-- Tooltip Popover -->
        <div x-show="open"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
             class="absolute z-50 {{ $positionClass ?? 'right-0 top-full mt-2' }} w-84 sm:w-96 p-4 bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-slate-700/80 text-left text-xs leading-relaxed pointer-events-auto">

            <!-- Arrow Indicator -->
            <div class="absolute {{ $arrowClass ?? '-top-1.5 right-6' }} w-3 h-3 bg-slate-900 rotate-45 border-l border-t border-slate-700/80"></div>

            <!-- Header -->
            <div class="flex items-start justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-700/80">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-purple-600/30 text-purple-300 border border-purple-500/30">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </span>
                    <div>
                        <h5 class="text-xs font-bold text-white tracking-wide">Cara Hitung Maksimum Pinjaman</h5>
                        <p class="text-[10px] text-purple-300">Formula Repayment Capacity (RPC)</p>
                    </div>
                </div>
                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-purple-900/90 text-purple-200 border border-purple-500/40">
                    {{ $details['formula_name'] ?? 'Flat' }}
                </span>
            </div>

            <!-- Steps -->
            <div class="space-y-2.5 text-[11px]">
                <!-- Step 1: Net Cash Flow & RPC Limit -->
                <div class="bg-slate-800/80 p-2.5 rounded-xl border border-slate-700/60">
                    <div class="flex items-center justify-between text-slate-300 font-semibold mb-1">
                        <span>1. Batas Angsuran Bulanan (RPC)</span>
                        <span class="text-purple-300 font-mono font-bold">{{ $details['rpc_ratio'] }}%</span>
                    </div>
                    <div class="space-y-0.5 text-slate-400">
                        <div class="flex justify-between">
                            <span>• Net Cash Flow (Realisasi):</span>
                            <span class="font-mono text-slate-200 font-medium">Rp {{ number_format($details['net_cash_flow'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>• Porsi RPC ({{ $details['rpc_ratio'] }}% × Kas Bersih):</span>
                            <span class="font-mono text-emerald-400 font-bold">Rp {{ number_format($details['monthly_capacity'], 0, ',', '.') }} / bln</span>
                        </div>
                    </div>
                    <p class="text-[10px] text-slate-400 italic mt-1 border-t border-slate-700/40 pt-1">
                        *Maksimal porsi kas bersih yang aman dialokasikan untuk angsuran pinjaman baru.
                    </p>
                </div>

                <!-- Step 2: Parameter Kredit -->
                <div class="bg-slate-800/80 p-2.5 rounded-xl border border-slate-700/60">
                    <span class="block text-slate-300 font-semibold mb-1">2. Parameter Kredit Dimohon</span>
                    <div class="grid grid-cols-2 gap-2 text-slate-400">
                        <div>
                            <span class="block text-[10px]">Jangka Waktu (Tenor):</span>
                            <span class="font-mono text-slate-200 font-bold">{{ $details['term_months'] }} Bulan</span>
                        </div>
                        <div>
                            <span class="block text-[10px]">Suku Bunga:</span>
                            <span class="font-mono text-slate-200 font-bold">{{ $details['annual_rate'] }}% p.a. <span class="text-[10px] font-normal text-slate-400">({{ $details['monthly_rate'] }}%/bln)</span></span>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Formula Result -->
                <div class="bg-purple-950/40 p-2.5 rounded-xl border border-purple-500/30">
                    <span class="block text-purple-200 font-semibold mb-1">3. Kalkulasi Plafon Maksimal</span>
                    @if(str_contains(strtolower($details['loan_type']), 'musiman'))
                        <p class="text-slate-300 font-mono text-[10px] mb-1">
                            Rumus Musiman = (Batas Angsuran × Tenor) ÷ (1 + (Bunga Bulanan × Tenor))
                        </p>
                        @if(($details['seasonal_revenue'] ?? 0) > 0)
                            <p class="text-amber-300 font-mono text-[10px] mb-1">
                                Plafon Maksimal = min(Kapasitas Panen, Omset Musiman)
                            </p>
                        @endif
                    @elseif(str_contains(strtolower($details['loan_type']), 'anuitas'))
                        <p class="text-slate-300 font-mono text-[10px] mb-1">
                            Rumus Anuitas = Batas Angsuran × PV Factor
                        </p>
                    @else
                        <p class="text-slate-300 font-mono text-[10px] mb-1">
                            Rumus Flat = (Batas Angsuran × Tenor) ÷ (1 + (Bunga Bulanan × Tenor))
                        </p>
                    @endif
                    @if(!empty($details['is_capped_by_seasonal']))
                        <div class="flex justify-between items-center text-slate-300">
                            <span>Batas Omset Musiman:</span>
                            <span class="font-mono text-amber-300 font-bold">Rp {{ number_format($details['seasonal_revenue'], 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center text-slate-300">
                        <span>Hasil Perhitungan:</span>
                        <span class="font-mono text-purple-300 font-bold">Rp {{ number_format($details['raw_max_loan'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-white mt-1 pt-1 border-t border-purple-500/20">
                        <span>Pembulatan ke bawah (jutaan):</span>
                        <span class="font-mono text-emerald-400 font-black text-xs">Rp {{ number_format($details['max_loan'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- Footer explanation -->
            <p class="text-[10px] text-slate-400 mt-2.5 text-center leading-tight">
                💡 Angka ini merefleksikan daya dukung arus kas debitur agar tidak terjadi resiko gagal bayar (defisit).
            </p>
        </div>
    </div>
@endif
