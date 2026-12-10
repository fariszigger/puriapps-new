<div>
    @if($evaluation->shouldShowDraftWatermark())
        <!-- Watermark DRAFT (Plafon >= Rp 50 Jt & Status Belum Approved) -->
        <div class="draft-watermark" aria-hidden="true">
            <div class="draft-watermark-text">DRAFT</div>
        </div>
    @endif

    @if(!request()->boolean('embedded'))
        <!-- Top Header Controls Bar (Matching Modal Preview in Show Page) -->
        <div
            class="no-print standalone-top-bar px-4 sm:px-6 py-2.5 bg-gradient-to-r from-gray-950 via-slate-900 to-gray-950 text-white flex justify-between items-center border-b border-gray-800 shadow-md fixed top-0 left-0 w-full z-[100000] flex-shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="p-1.5 bg-blue-500/20 text-blue-400 rounded-lg border border-blue-400/30 flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="font-bold text-sm tracking-wide text-white truncate">
                            Memorandum Analisa Kredit
                        </h3>
                        <span
                            class="text-[10px] font-mono px-2 py-0.5 rounded bg-gray-800 text-gray-300 border border-gray-700 flex-shrink-0">
                            {{ $evaluation->application_id }}
                        </span>
                        @if($evaluation->shouldShowDraftWatermark())
                            <span
                                class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30 flex-shrink-0">
                                DRAFT
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-gray-400 truncate">
                        Nasabah: <strong class="text-gray-100">{{ $evaluation->customer?->name }}</strong>
                    </p>
                </div>
            </div>

            <!-- Action Controls -->
            <div class="flex items-center gap-2 flex-shrink-0">
                <!-- Print Page Setup Hint -->
                <div
                    class="hidden xl:flex items-center gap-1.5 text-[11px] text-gray-400 mr-2 border-r border-gray-800 pr-3">
                    <svg class="w-3.5 h-3.5 text-blue-400 flex-shrink-0" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Aktifkan <b class="text-gray-200">"Headers and footers"</b> di opsi print untuk nomor
                        halaman</span>
                </div>

                <!-- Reload / Refresh button -->
                <button type="button" onclick="window.location.reload()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-200 bg-gray-800/90 hover:bg-gray-700 hover:text-white rounded-lg border border-gray-700 transition-all cursor-pointer shadow-xs"
                    title="Perbarui tampilan dokumen">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span class="hidden sm:inline">Refresh</span>
                </button>

                <!-- Fullscreen toggle -->
                <button type="button" id="btn-toggle-fullscreen" onclick="toggleFullscreenStandalone()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-200 bg-gray-800/90 hover:bg-gray-700 hover:text-white rounded-lg border border-gray-700 transition-all cursor-pointer shadow-xs"
                    title="Layar Penuh (F11)">
                    <svg id="fullscreen-icon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                    </svg>
                    <span class="hidden lg:inline" id="fullscreen-text">Layar Penuh</span>
                </button>

                <!-- Print button -->
                <button type="button" onclick="window.printDocument ? window.printDocument() : window.print()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 rounded-lg shadow-sm hover:shadow transition-all cursor-pointer"
                    title="Cetak langsung Memorandum Analisa Kredit">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Dokumen</span>
                </button>

                <div class="h-4 w-px bg-gray-700 mx-1"></div>

                <!-- Kembali ke Evaluasi -->
                <a href="{{ route('v2.evaluations.show', $evaluation) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-300 hover:text-white hover:bg-gray-800 rounded-lg border border-gray-700 transition-all cursor-pointer shadow-xs"
                    title="Kembali ke lembar kerja evaluasi">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span class="hidden sm:inline">Kembali</span>
                </a>
            </div>
        </div>
    @endif

    <div
        class="content-container {{ request()->boolean('embedded') ? 'my-6' : 'mt-[65px] mb-8' }} print:mt-0 print:my-0">
        <table class="w-full select-auto">
            <!-- HEADER (Repeats on every printed page) -->
            <thead class="print-header">
                <tr>
                    <td class="pt-4 print:pt-0">
                        <!-- Document Header Area -->
                        <div class="flex items-center justify-between border-b-2 border-black pb-2 mb-4 mt-2">
                            <div class="flex items-center gap-2">
                                <img src="{{ asset('build/assets/logobpr.png') }}" alt="BPR Puri Logo"
                                    class="h-10 w-auto object-contain">
                            </div>
                            <div class="text-[11px] text-right italic font-normal text-gray-500">
                                {{ $evaluation->application_id ?? '' }}
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-b-2 border-black pb-2 mb-4 relative">
                            <div class="w-full text-center">
                                <h1 class="text-lg font-bold uppercase tracking-wider">MEMORANDUM ANALISA KREDIT
                                </h1>
                            </div>
                            @if($evaluation->office_branch)
                                <div class="absolute right-0 top-0 text-[9px] text-right leading-tight">
                                    <div class="border border-gray-800 px-2 py-1 rounded">
                                        <div class="text-[7px] text-gray-500 uppercase tracking-wider"></div>
                                        <div class="font-bold text-[10px]">{{ $evaluation->office_branch }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            </thead>

            <!-- MAIN CONTENT -->
            <tbody>
                <tr>
                    <td>
                        <!-- Info To/From -->
                        <div class="mb-4 text-xs flex justify-between items-start">
                            <div class="flex-1">
                                <table class="w-full ml-10">
                                    <tr>
                                        <td class="font-bold w-48 pb-1">Kepada</td>
                                        <td class="w-4 pb-1">:</td>
                                        <td class="pb-1">Komite Kredit</td>
                                    </tr>
                                    <tr>
                                        <td class="font-bold pb-1">Dari</td>
                                        <td class="w-4 pb-1">:</td>
                                        <td class="pb-1"><span
                                                class="font-bold">{{ $evaluation->user->name ?? ' ' }}</span> (Account
                                            Officer)</td>
                                    </tr>
                                    <tr>
                                        <td class="font-bold pb-1">Perihal</td>
                                        <td class="w-4 pb-1">:</td>
                                        <td class="pb-1">Pengajuan Kredit Atas Nama <span
                                                class="font-bold">{{ $evaluation->customer->name }}</span></td>
                                    </tr>
                                    <tr>
                                        <td class="font-bold pb-1">Register Evaluasi</td>
                                        <td class="w-4 pb-1">:</td>
                                        <td class="pb-1"><b>{{ $evaluation->application_id ?? 'NULL' }}</b></td>
                                    </tr>
                                </table>

                                <p class="ml-10 mt-1 text-[12px] text-justify">Sehubungan dengan Pengajuan kredit diatas
                                    dan setelah kami lakukan peninjauan lapangan serta analisa dari berbagai aspek, kami
                                    mohon dilakukan penilaian untuk selanjutnya mohon persetujuan.</p>
                            </div>

                            <!-- Foto Nasabah -->
                            @if($evaluation->customer->photo_path)
                                <div class="flex-shrink-0 ml-4 border border-gray-400 bg-white p-[2px]"
                                    style="width: 3cm; height: 4cm; margin-right: 1.5rem;">
                                    <img src="{{ route('media.customers', ['type' => 'photos', 'filename' => basename($evaluation->customer->photo_path)]) }}"
                                        alt="Foto Nasabah" class="w-full h-full object-cover">
                                </div>
                            @endif
                        </div>

                        <!-- SECTION A -->
                        <h2 class="font-bold text-lg mb-2">A. IDENTITAS DEBITUR</h2>

                        <!-- Tbl Identitas -->
                        <table class="mpk-table mb-0 border-b-0 text-[10px]">
                            <tr>
                                <td class="mpk-header-bg w-1/4 text-xs uppercase" style="width: 25%;">IDENTITAS DIRI
                                </td>
                                <td class="mpk-header-bg text-xs uppercase border-l-2 border-r-2 border-black"
                                    style="width: 25%;"></td>
                                <td class="mpk-header-bg text-xs uppercase" style="width: 25%;">GOLONGAN DEBITUR</td>
                                <td class="mpk-header-bg font-bold text-xs border-l-0" style="width: 25%;">:
                                    {{ $evaluation->non_bank_third_party_code ?? '9000' }}
                                </td>
                            </tr>
                        </table>

                        <table class="mpk-table text-[10px] border-t-0">
                            <tr>
                                <td class="w-[25%] border-r-0 pb-2">Nama Calon Debitur</td>
                                <td class="w-[25%] pb-2">: {{ $evaluation->customer->name }}</td>

                                @php
                                    $birthDate = $evaluation->customer->dob ? \Carbon\Carbon::parse($evaluation->customer->dob) : null;
                                    $age = $birthDate ? $birthDate->age : 0;
                                @endphp

                                <td class="w-[25%] border-r-0 border-l border-gray-600 pb-2 pl-2">Usia</td>
                                <td class="w-[25%] pb-2">: {{ $age }} Tahun</td>
                            </tr>

                            <tr>
                                <td class="border-r-0 pb-1">Tempat, Tanggal Lahir</td>
                                <td class="pb-1">: {{ $evaluation->customer->pob }},
                                    {{ $birthDate ? $birthDate->format('d-M-Y') : '-' }}
                                </td>
                                <td class="border-r-0 border-l border-gray-600 pb-1">Pendidikan Terakhir</td>
                                <td class="pb-1">: {{ $evaluation->customer->education ?? ' ' }}</td>
                            </tr>
                            <tr>
                                <td class="border-r-0 pb-1">Nomor KTP</td>
                                <td class="pb-1">: {{ $evaluation->customer->identity_number }}</td>
                                <td class="border-r-0 border-l border-gray-600 pb-1">Status Perkawinan</td>
                                <td class="pb-1">: {{ $evaluation->customer->marital_status ?? ' ' }}</td>
                            </tr>
                            <tr>
                                <td class="border-r-0 pb-1">Nomor Telepon</td>
                                <td class="pb-1">: {{ $evaluation->customer->phone_number }}</td>
                                <td class="border-r-0 border-l border-gray-600 pb-1">Status Debitur / Tanggungan</td>
                                <td class="pb-1">: {{ $evaluation->customer_status ?? 'Nasabah Baru' }} /
                                    {{ $evaluation->customer_dependents ?? 0 }} Orang
                                </td>
                            </tr>
                            <tr>
                            <tr>
                                <td class="border-r-0 pb-1">Kontak Darurat</td>
                                <td class="pb-1">: {{ $evaluation->customer->emergency_contact ?? '-' }}</td>
                                <td class="border-r-0 border-l border-gray-600 pb-1">Jenis Kelamin</td>
                                <td class="pb-1">: {{ $evaluation->customer->gender ?? 'Laki-Laki' }}</td>
                            </tr>
                            <tr>
                                <td class="border-r-0 pb-1">Pekerjaan</td>
                                <td class="pb-1">: {{ $evaluation->customer->job ?? '-' }}</td>
                                <td class="border-r-0 border-l border-gray-600 pb-1">Nama Ibu Kandung</td>
                                <td class="pb-1">: {{ $evaluation->customer->mother_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="border-r-0 pb-1">Keterangan</td>
                                <td colspan="3" class="pb-1">: {{ $evaluation->customer_profile ?? '-' }}</td>
                            </tr>
                            @if($evaluation->customer->marital_status == 'Menikah')
                                <!-- DATA ISTRI -->
                                <tr>
                                    <td colspan="4"
                                        class="mpk-header-bg text-xs uppercase py-1 border-t-2 border-b-2 border-gray-600">
                                        DATA @if($evaluation->customer->gender == 'Laki-Laki') SUAMI @else ISTRI @endif</td>
                                </tr>

                                @php
                                    $spouseBirthDate = $evaluation->customer->spouse_dob ? \Carbon\Carbon::parse($evaluation->customer->spouse_dob) : null;
                                    $spouseAge = $spouseBirthDate ? $spouseBirthDate->age : 0;
                                @endphp

                                <tr>
                                    <td class="border-r-0 pb-1">Nama @if($evaluation->customer->gender == 'Laki-Laki') Suami
                                    @else Istri @endif</td>
                                    <td class="pb-1">: {{ $evaluation->customer->spouse_name ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Usia</td>
                                    <td class="pb-1">: {{ $spouseAge ? $spouseAge . ' Tahun' : '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Tempat, Tanggal Lahir</td>
                                    <td class="pb-1">: {{ $evaluation->customer->spouse_pob ?? '-' }},
                                        {{ $spouseBirthDate ? $spouseBirthDate->format('d-M-Y') : '-' }}
                                    </td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Nomor KTP</td>
                                    <td class="pb-1">: {{ $evaluation->customer->spouse_identity_number ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Pendidikan Terakhir</td>
                                    <td class="pb-1">: {{ $evaluation->customer->spouse_education ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Nomor Telepon</td>
                                    <td class="pb-1">: {{ $evaluation->customer->spouse_notelp ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Pekerjaan</td>
                                    <td class="pb-1">: {{ $evaluation->customer->spouse_job ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Keterangan</td>
                                    <td class="pb-1">: {{ $evaluation->customer->spouse_description ?? '-' }}</td>
                                </tr>
                            @else

                            @endif
                            <!-- FASILITAS KREDIT DIMOHON -->
                            <tr>
                                <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-t-2 border-gray-600">
                                    FASILITAS KREDIT DIMOHON</td>
                            </tr>
                            @php
                                // Inputs
                                $P = $evaluation->loan_amount ?? 0; // principal
                                $n = $evaluation->loan_term_months ?? 0; // term in months
                                $annualRate = $evaluation->loan_interest_rate ?? 0; // percent per year

                                // Normalize type (case-insensitive)
                                $typeRaw = $evaluation->loan_type ?? '';
                                $type = strtolower(trim($typeRaw));

                                // Convert annual percent to monthly decimal
                                $monthlyRate = ($annualRate / 100) / 12;
                                $formula = 0;

                                if ($P > 0 && $n > 0) {
                                    if (str_contains($type, 'angsuran')) {
                                        if ($monthlyRate > 0) {
                                            $formula = ($P * $monthlyRate) + ($P / $n);
                                        } else {
                                            $formula = $P / $n;
                                        }
                                    } elseif (str_contains($type, 'musiman')) {
                                        $formula = $P * $monthlyRate;
                                    } else {
                                        $formula = ($P * $monthlyRate) + ($P / $n);
                                    }
                                }
                            @endphp
                            <tr>
                                <td colspan="4" class="p-0 border-0">
                                    <table class="w-full text-[10px] m-0 border-0 border-collapse nested-table">
                                        <tr>
                                            <td class="w-[25%] border-b-0 border-l-0 border-t-0 border-r-0 py-2 pl-2">
                                                Jumlah Kredit</td>
                                            <td class="w-[25%] border-b-0 border-l-0 border-t-0 border-r-0 py-2">: <span
                                                    class="font-bold">Rp
                                                    {{ number_format($evaluation->loan_amount ?? 0, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="w-[20%] border-b-0 border-l-0 border-t-0 border-r-0 py-2">Jangka
                                                Waktu / Bunga</td>
                                            <td class="w-[30%] border-b-0 border-l-0 border-t-0 border-r-0 py-2">: <span
                                                    class="font-bold">{{ $evaluation->loan_term_months ?? 0 }} Bulan /
                                                    {{ $evaluation->loan_interest_rate ?? 0 }} % (p.a)</span></td>
                                        </tr>
                                        <tr>
                                            <td class="w-[25%] border-0 py-1 pl-2">Angsuran</td>
                                            <td class="border-0 py-1">: <span class="font-bold">Rp
                                                    {{ is_numeric($formula) ? number_format((float) $formula, 0, ',', '.') : $formula }}</span>
                                            </td>
                                            <td class="border-0 py-1">Sifat Pinjaman</td>
                                            <td class="border-0 py-1">: {{ $evaluation->loan_type ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="w-[25%] border-0 py-1 pl-2 pb-2">Tujuan
                                                {{$evaluation->loan_scheme ?? '-'}}
                                            </td>
                                            <td class="border-0 py-1 pb-2">: {{ $evaluation->loan_purpose ?? '-' }}</td>
                                            @if(str_contains(strtolower($evaluation->loan_type ?? ''), 'musiman'))
                                                <td class="border-0 py-1">Sumber Pelunasan</td>
                                                <td class="border-0 py-1">:
                                                    {{ $evaluation->seasonal_loan_repayment_source ?? $evaluation->loan_repayment_source ?? '-' }}
                                                </td>
                                            @endif
                                        </tr>
                                        @if($evaluation->loan_scheme === 'Investasi')
                                            <tr>
                                                <td class="w-[25%] border-0 py-1 pl-2">Rencana Biaya Investasi</td>
                                                <td class="border-0 py-1">: Rp
                                                    {{ number_format($evaluation->investment_plan_cost ?? 0, 0, ',', '.') }}
                                                </td>
                                                <td class="border-0 py-1">Dana Tersedia Saat Ini</td>
                                                <td class="border-0 py-1">: Rp
                                                    {{ number_format($evaluation->investment_available_funds ?? 0, 0, ',', '.') }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="w-[25%] border-0 py-1 pl-2 pb-2">Dana yang Dibutuhkan</td>
                                                <td colspan="3" class="border-0 py-1 pb-2">: <span class="font-bold">Rp
                                                        {{ number_format($evaluation->investment_required_funds ?? max(0, ($evaluation->investment_plan_cost ?? 0) - ($evaluation->investment_available_funds ?? 0)), 0, ',', '.') }}</span>
                                                </td>
                                            </tr>
                                        @endif
                                    </table>
                                </td>
                            </tr>

                            @if(($evaluation->customer_status ?? '') === 'Nasabah Lama')
                                <!-- FASILITAS KREDIT YANG PERNAH DITERIMA -->
                                <tr>
                                    <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-gray-600">FASILITAS
                                        KREDIT YANG PERNAH DITERIMA</td>
                                </tr>
                                @php
                                    $prevLoansList = is_array($evaluation->previous_loans) && count($evaluation->previous_loans) > 0
                                        ? $evaluation->previous_loans
                                        : (isset($evaluation->old_loan_amount) ? [
                                            [
                                                'loan_scheme' => $evaluation->old_loan_scheme ?? 'Modal Kerja',
                                                'loan_type' => $evaluation->old_loan_type ?? 'Pinjaman Angsuran',
                                                'loan_amount' => $evaluation->old_loan_amount,
                                                'loan_term_months' => $evaluation->old_loan_term_months,
                                                'loan_interest_rate' => $evaluation->old_loan_interest_rate,
                                                'loan_purpose' => $evaluation->old_loan_purpose,
                                                'seasonal_loan_repayment_source' => $evaluation->old_loan_repayment_source ?? '',
                                            ]
                                        ] : []);
                                @endphp
                                @foreach($prevLoansList as $idx => $pLoan)
                                    @php
                                        $P_old = (float) ($pLoan['loan_amount'] ?? 0);
                                        $n_old = (int) ($pLoan['loan_term_months'] ?? 0);
                                        $annualRate_old = (float) ($pLoan['loan_interest_rate'] ?? 0);
                                        $type_old = strtolower(trim($pLoan['loan_type'] ?? ''));
                                        $monthlyRate_old = ($annualRate_old / 100) / 12;
                                        $formula_old = 0;
                                        if ($P_old > 0 && $n_old > 0) {
                                            if (str_contains($type_old, 'angsuran')) {
                                                $formula_old = $monthlyRate_old > 0 ? (($P_old * $monthlyRate_old) + ($P_old / $n_old)) : ($P_old / $n_old);
                                            } elseif (str_contains($type_old, 'musiman')) {
                                                $formula_old = $P_old * $monthlyRate_old;
                                            } else {
                                                $formula_old = ($P_old * $monthlyRate_old) + ($P_old / $n_old);
                                            }
                                        }
                                    @endphp
                                    <tr>
                                        <td colspan="4" class="p-0 border-0">
                                            <table class="w-full text-[10px] m-0 border-0 border-collapse nested-table">
                                                <tr>
                                                    <td class="w-[25%] border-b-0 border-l-0 border-t-0 border-r-0 py-2 pl-2">
                                                        Pinjaman Sebelumnya
                                                        {{ count($prevLoansList) > 1 ? '#' . ($idx + 1) : '' }}
                                                    </td>
                                                    <td class="w-[25%] border-b-0 border-l-0 border-t-0 border-r-0 py-2">: <span
                                                            class="font-bold">Rp
                                                            {{ number_format($P_old, 0, ',', '.') }}</span>
                                                    </td>
                                                    <td class="w-[20%] border-b-0 border-l-0 border-t-0 border-r-0 py-2">Jangka
                                                        Waktu / Bunga</td>
                                                    <td class="w-[30%] border-b-0 border-l-0 border-t-0 border-r-0 py-2">: <span
                                                            class="font-bold">{{ $pLoan['loan_term_months'] ?? '-' }}
                                                            Bulan / {{ $pLoan['loan_interest_rate'] ?? '-' }} %
                                                            (p.a)</span></td>
                                                </tr>
                                                <tr>
                                                    <td class="w-[25%] border-0 py-1 pl-2">Angsuran</td>
                                                    <td class="w-[25%] border-0 py-1">: <span class="font-bold">Rp
                                                            {{ is_numeric($formula_old) ? number_format((float) $formula_old, 0, ',', '.') : $formula_old }}</span>
                                                    </td>
                                                    <td class="w-[20%] border-0 py-1">Sifat Pinjaman</td>
                                                    <td class="w-[30%] border-0 py-1">: {{ $pLoan['loan_type'] ?? '-' }}
                                                        ({{ $pLoan['loan_scheme'] ?? '-' }})
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="w-[25%] border-0 py-1 pl-2">Tujuan Penggunaan</td>
                                                    <td class="border-0 py-1"
                                                        colspan="{{ empty($pLoan['seasonal_loan_repayment_source']) ? 3 : 1 }}">
                                                        : {{ $pLoan['loan_purpose'] ?? '-' }}
                                                    </td>
                                                    @if(!empty($pLoan['seasonal_loan_repayment_source']))
                                                        <td class="border-0 py-1">Sumber Pelunasan</td>
                                                        <td class="border-0 py-1">:
                                                            {{ $pLoan['seasonal_loan_repayment_source'] }}
                                                        </td>
                                                    @endif
                                                </tr>
                                                @if(!empty($pLoan['repayment_record']))
                                                    <tr>
                                                        <td class="w-[25%] border-0 py-1 pl-2 pb-2">Catatan Pembayaran</td>
                                                        <td class="border-0 py-1 pb-2 font-semibold text-gray-800" colspan="3">:
                                                            {{ $pLoan['repayment_record'] }}
                                                        </td>
                                                    </tr>
                                                @endif
                                            </table>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif

                            <!-- LOKASI USAHA / RUMAH -->
                            @if($evaluation->customer->location_image_path || ($evaluation->customer->latitude && $evaluation->customer->longitude) || $evaluation->customer->address)
                                <tr>
                                    <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-t-2 border-gray-600">
                                        LOKASI RUMAH</td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="p-2 border-0">
                                        <div class="flex gap-4 items-start w-full">
                                            <!-- Map Details -->
                                            <div class="flex-1 text-[10px]">
                                                <table class="w-full text-left nested-table m-0">
                                                    @if($evaluation->customer->address)
                                                        <tr>
                                                            <td class="w-[30%] py-1 pl-2 font-bold align-top">Alamat Rumah</td>
                                                            <td class="py-1">: {{ $evaluation->customer->address }}</td>
                                                        </tr>
                                                    @endif
                                                    <tr>
                                                        <td class="w-[30%] py-1 pl-2 font-bold">Koordinat</td>
                                                        <td class="py-1">: {{ $evaluation->customer->latitude ?? '-' }},
                                                            {{ $evaluation->customer->longitude ?? '-' }} (Jarak dari
                                                            {{ $evaluation->office_branch ?? 'Kantor Pusat' }} :
                                                            {{ $evaluation->customer->path_distance ?? '-' }} km)
                                                        </td>
                                                    </tr>
                                                    @if($evaluation->customer->village || $evaluation->customer->district || $evaluation->customer->regency || $evaluation->customer->province)
                                                        <tr>
                                                            <td class="w-[30%] py-1 pl-2 font-bold align-top">Wilayah Rumah</td>
                                                            <td class="py-1">:
                                                                Desa/Kel: {{ $evaluation->customer->village ?? '-' }}, Kec:
                                                                {{ $evaluation->customer->district ?? '-' }}<br>
                                                                &nbsp; Kab/Kota: {{ $evaluation->customer->regency ?? '-' }},
                                                                Prov:
                                                                {{ $evaluation->customer->province ?? '-' }}
                                                            </td>
                                                        </tr>
                                                    @endif
                                                    @if($evaluation->customer->latitude && $evaluation->customer->longitude)
                                                        <tr>
                                                            <td class="w-[30%] py-1 pl-2 font-bold align-top">Tautan Peta</td>
                                                            <td class="py-1">: <span
                                                                    class="text-blue-600 break-all text-[8px]">https://www.google.com/maps/search/?api=1&query={{ $evaluation->customer->latitude }},{{ $evaluation->customer->longitude }}</span>
                                                            </td>
                                                        </tr>
                                                    @endif
                                                </table>
                                            </div>

                                            <!-- Map Image & QR Code (Compact) -->
                                            <div class="flex gap-2 items-start">
                                                @if($evaluation->customer->latitude && $evaluation->customer->longitude)
                                                    <div class="border border-gray-600 bg-white overflow-hidden relative z-0 isolate shadow-sm"
                                                        style="width: 250px; height: 130px;">
                                                        <div id="print-customer-map" style="width: 250px; height: 130px;"
                                                            class="w-full h-full bg-gray-100 relative z-0"></div>
                                                    </div>
                                                @elseif($evaluation->customer->location_image_path)
                                                    <div
                                                        class="border border-gray-400 p-[2px] bg-white w-48 h-24 overflow-hidden relative">
                                                        <img src="{{ route('media.customers', ['type' => 'map', 'filename' => basename($evaluation->customer->location_image_path)]) }}"
                                                            alt="Peta Lokasi" class="w-full h-full object-cover">
                                                    </div>
                                                @endif

                                                @if($evaluation->customer->latitude && $evaluation->customer->longitude)
                                                    <div
                                                        class="border border-gray-400 p-[2px] bg-white w-24 h-24 flex-shrink-0 text-center">
                                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ urlencode('https://www.google.com/maps/search/?api=1&query=' . $evaluation->customer->latitude . ',' . $evaluation->customer->longitude) }}"
                                                            alt="QR Code Lokasi" class="w-full h-full object-contain">
                                                        <span class="text-[7px] text-gray-500 block leading-tight mt-[1px]">Scan
                                                            Navigasi</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif

                            <!-- PINJAMAN DI BANK LAIN (SLIK) -->
                            <tr>
                                <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-gray-600">PINJAMAN DI
                                    BANK LAIN</td>
                            </tr>
                        </table>

                        <table class="mpk-table text-[9px] text-center border-t-0 mt-0">
                            <tr class="bg-gray-50 font-bold">
                                <td class="py-1">No.</td>
                                <td class="py-1">Nama Bank</td>
                                <td class="py-1">Kol</td>
                                <td class="py-1">Baki Debet</td>
                                <td class="py-1">Realisasi</td>
                                <td class="py-1">Jatuh Tempo</td>
                                <td class="py-1">Angsuran</td>
                            </tr>

                            @php
                                $totalBakiDebet = 0;
                                $totalAngsuran = 0;
                            @endphp

                            @forelse ($evaluation->externalLoans ?? [] as $index => $loan)
                                @php
                                    $totalBakiDebet += (float) $loan->outstanding_balance;
                                    $totalAngsuran += (float) $loan->installment_amount;

                                    $realDate = $loan->realization_date ? \Carbon\Carbon::parse($loan->realization_date)->format('d M Y') : '-';
                                    $matDate = $loan->maturity_date ? \Carbon\Carbon::parse($loan->maturity_date)->format('d M Y') : '-';

                                    $kolClass = '';
                                    $kol = 'L'; // default
                                    if (stripos($loan->collectibility, 'Macet') !== false || stripos($loan->collectibility, 'Diragukan') !== false || stripos($loan->collectibility, 'Kurang Lancar') !== false) {
                                        $kol = 'M';
                                        $kolClass = 'text-red-500 font-bold';
                                    } elseif (stripos($loan->collectibility, 'Lancar') !== false) {
                                        $kol = 'L';
                                    } else {
                                        $kol = substr($loan->collectibility, 0, 1) ?: '-';
                                    }
                                @endphp
                                <tr>
                                    <td class="py-1">{{ $index + 1 }}</td>
                                    <td class="py-1 text-left">{{ $loan->bank_name ?? '-' }}</td>
                                    <td class="py-1 {{ $kolClass }}">{{ $kol }}</td>
                                    <td class="py-1 text-right">Rp
                                        {{ number_format($loan->outstanding_balance ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1">{{ $realDate }}</td>
                                    <td class="py-1">{{ $matDate }}</td>
                                    <td class="py-1 text-right">Rp
                                        {{ number_format($loan->installment_amount ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-4 text-center text-gray-500 italic">Tidak ada data pinjaman di
                                        bank lain.</td>
                                </tr>
                            @endforelse

                            <tr class="font-bold bg-white">
                                <td colspan="3" class="py-2 text-center">Total Bakidebet</td>
                                <td class="py-2 text-right">Rp {{ number_format($totalBakiDebet, 0, ',', '.') }}</td>
                                <td colspan="2" class="py-2 text-center">Total Angsuran</td>
                                <td class="py-2 text-right">Rp {{ number_format($totalAngsuran, 0, ',', '.') }}</td>
                            </tr>
                        </table>

                        <!-- PAGE BREAK after Pinjaman Bank Lain -->
                        <div class="page-break"></div>

                        <!-- DATA USAHA (Entrepreneurs Data) -->
                        <h2 class="font-bold text-lg mb-2 mt-4">B. DATA USAHA &amp; PEKERJAAN DEBITUR</h2>

                        <table class="mpk-table text-[10px] mb-0">
                            <tr>
                                <td colspan="4" class="mpk-header-bg text-xs uppercase py-1">DATA PEKERJAAN</td>
                            </tr>
                            <tr>
                                <td class="w-[25%] border-r-0 pb-1">Status Usaha</td>
                                <td class="w-[25%] pb-1">: {{ $evaluation->customer_entrepreneurship_status ?? '-' }}
                                </td>
                                <td class="w-[25%] border-r-0 border-l border-gray-600 pb-1">Status Kepegawaian</td>
                                <td class="w-[25%] pb-1">: {{ $evaluation->customer_employment_status ?? '-' }}
                                    @if($evaluation->customer_company_name)
                                        ({{ $evaluation->customer_company_name }})
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="border-r-0 pb-1">Profil Singkat</td>
                                <td colspan="3" class="pb-1 text-justify">: {{ $evaluation->customer_profile ?? '-' }}
                                </td>
                            </tr>

                            @if($evaluation->customer_entrepreneurship_status === 'Wirausaha')
                                <!-- LEGALITAS & DETAIL USAHA -->
                                <tr>
                                    <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-t-2 border-gray-600">
                                        LEGALITAS & DETAIL USAHA</td>
                                </tr>
                                <tr>
                                    <td class="w-[25%] border-r-0 pb-1">Legalitas</td>
                                    <td class="w-[25%] pb-1">: {{ $evaluation->customer_entreprenuership_legality ?? '-' }}
                                    </td>
                                    <td class="w-[25%] border-r-0 border-l border-gray-600 pb-1">Kepemilikan</td>
                                    <td class="w-[25%] pb-1">: {{ $evaluation->customer_entreprenuership_ownership ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Nama Usaha</td>
                                    <td class="pb-1">: {{ $evaluation->customer_entreprenuership_name ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Jenis Usaha</td>
                                    <td class="pb-1">: {{ $evaluation->customer_entreprenuership_type ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Tahun Berdiri</td>
                                    <td class="pb-1">: {{ $evaluation->customer_entreprenuership_year ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Produk yang Dijual</td>
                                    <td class="pb-1 text-justify">:
                                        {{ $evaluation->customer_entreprenuership_products ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Jumlah Karyawan</td>
                                    <td class="pb-1">: {{ $evaluation->customer_entreprenuership_employee_count ?? '-' }}
                                    </td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Status Tempat</td>
                                    <td class="pb-1">: {{ $evaluation->customer_entreprenuership_place_status ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Nomor Telepon</td>
                                    <td class="pb-1">: {{ $evaluation->customer_entreprenuership_phone ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Deskripsi Usaha</td>
                                    <td class="pb-1 text-justify">:
                                        {{ $evaluation->customer_entreprenuership_description ?? '-' }}
                                    </td>
                                </tr>

                                @if($evaluation->customer_entreprenuership_legality === 'Berbadan Usaha')
                                    <tr>
                                        <td class="border-r-0 pb-1">NPWP</td>
                                        <td class="pb-1">: {{ $evaluation->customer_entreprenuership_tax_id ?? '-' }}</td>
                                        <td class="border-r-0 border-l border-gray-600 pb-1">Surat Izin Usaha</td>
                                        <td class="pb-1">: {{ $evaluation->customer_entreprenuership_legality_id ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="border-r-0 pb-1">Tanda Daftar Usaha</td>
                                        <td colspan="3" class="pb-1">:
                                            {{ $evaluation->customer_entreprenuership_legality_register_id ?? '-' }}
                                        </td>
                                    </tr>
                                @endif

                                <!-- FOTO USAHA -->
                                @php
                                    $bizPhotos = [];
                                    if (!empty($evaluation->business_legality_path)) {
                                        $bizPhotos[] = [
                                            'path' => $evaluation->business_legality_path,
                                            'label' => 'Foto Usaha 1',
                                            'alt' => 'Foto Legalitas Usaha',
                                        ];
                                    }
                                    if (!empty($evaluation->business_detail_1_path)) {
                                        $bizPhotos[] = [
                                            'path' => $evaluation->business_detail_1_path,
                                            'label' => 'Foto Usaha 2',
                                            'alt' => 'Foto Detail Usaha 1',
                                        ];
                                    }
                                    if (!empty($evaluation->business_detail_2_path)) {
                                        $bizPhotos[] = [
                                            'path' => $evaluation->business_detail_2_path,
                                            'label' => 'Foto Usaha 3',
                                            'alt' => 'Foto Detail Usaha 2',
                                        ];
                                    }
                                    if (!empty($evaluation->business_detail_3_path)) {
                                        $bizPhotos[] = [
                                            'path' => $evaluation->business_detail_3_path,
                                            'label' => 'Foto Usaha 4',
                                            'alt' => 'Foto Detail Usaha 3',
                                        ];
                                    }
                                    $bizPhotosCount = count($bizPhotos);
                                @endphp
                                @if($bizPhotosCount > 0)
                                    <tr>
                                        <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-t-2 border-gray-600">
                                            FOTO USAHA</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="p-2">
                                            @if($bizPhotosCount >= 4)
                                                <div class="grid grid-cols-2 gap-3 justify-items-center mx-auto w-fit"
                                                    style="width: fit-content;">
                                            @else
                                                    <div class="flex gap-3 justify-center">
                                                @endif
                                                    @foreach($bizPhotos as $bPhoto)
                                                        <div class="text-center">
                                                            <div
                                                                class="border border-gray-400 p-[2px] bg-white w-[335px] h-[210px] overflow-hidden flex items-center justify-center">
                                                                <img src="{{ route('media.evaluations', ['type' => 'photos', 'filename' => $bPhoto['path']]) }}"
                                                                    alt="{{ $bPhoto['label'] }}" class="w-full h-full object-cover">
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                        </td>
                                    </tr>
                                @endif

                                <!-- LOKASI USAHA -->
                                @if($evaluation->business_location_image_path || ($evaluation->business_latitude && $evaluation->business_longitude))
                                    <tr>
                                        <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-t-2 border-gray-600">
                                            LOKASI TEMPAT USAHA</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="p-2 border-0">
                                            <div class="flex gap-4 items-start w-full">
                                                <div class="flex-1 text-[10px]">
                                                    <table class="w-full text-left nested-table m-0">
                                                        <tr>
                                                            <td class="w-[30%] py-1 pl-2 font-bold">Koordinat</td>
                                                            <td class="py-1">: {{ $evaluation->business_latitude ?? '-' }},
                                                                {{ $evaluation->business_longitude ?? '-' }} (Jarak dari
                                                                {{ $evaluation->office_branch ?? 'Kantor Pusat' }} :
                                                                {{ $evaluation->path_distance ?? '-' }} km)
                                                            </td>
                                                        </tr>
                                                        @if($evaluation->business_village || $evaluation->business_district || $evaluation->business_regency || $evaluation->business_province)
                                                            <tr>
                                                                <td class="w-[30%] py-1 pl-2 font-bold align-top">Lokasi</td>
                                                                <td class="py-1">:
                                                                    Desa/Kel: {{ $evaluation->business_village ?? '-' }}, Kec:
                                                                    {{ $evaluation->business_district ?? '-' }}<br>
                                                                    &nbsp; Kab/Kota: {{ $evaluation->business_regency ?? '-' }},
                                                                    Prov: {{ $evaluation->business_province ?? '-' }}
                                                                </td>
                                                            </tr>
                                                        @endif
                                                        @if($evaluation->business_latitude && $evaluation->business_longitude)
                                                            <tr>
                                                                <td class="w-[30%] py-1 pl-2 font-bold align-top">Tautan Peta</td>
                                                                <td class="py-1">: <span
                                                                        class="text-blue-600 break-all text-[8px]">https://www.google.com/maps/search/?api=1&query={{ $evaluation->business_latitude }},{{ $evaluation->business_longitude }}</span>
                                                                </td>
                                                            </tr>
                                                        @endif
                                                    </table>
                                                </div>

                                                <div class="flex gap-2 items-start">
                                                    @if($evaluation->business_latitude && $evaluation->business_longitude)
                                                        <div class="border border-gray-600 bg-white overflow-hidden relative z-0 isolate shadow-sm"
                                                            style="width: 250px; height: 130px;">
                                                            <div id="print-business-map" style="width: 250px; height: 130px;"
                                                                class="w-full h-full bg-gray-100 relative z-0"></div>
                                                        </div>
                                                    @elseif($evaluation->business_location_image_path)
                                                        <div
                                                            class="border border-gray-400 p-[2px] bg-white w-48 h-24 overflow-hidden relative">
                                                            <img src="{{ route('media.evaluations', ['type' => 'map', 'filename' => $evaluation->business_location_image_path]) }}"
                                                                alt="Peta Lokasi Usaha" class="w-full h-full object-cover">
                                                        </div>
                                                    @endif

                                                    @if($evaluation->business_latitude && $evaluation->business_longitude)
                                                        <div
                                                            class="border border-gray-400 p-[2px] bg-white w-24 h-24 flex-shrink-0 text-center">
                                                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ urlencode('https://www.google.com/maps/search/?api=1&query=' . $evaluation->business_latitude . ',' . $evaluation->business_longitude) }}"
                                                                alt="QR Code Lokasi Usaha" class="w-full h-full object-contain">
                                                            <span class="text-[7px] text-gray-500 block leading-tight mt-[1px]">Scan
                                                                Navigasi</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endif

                            <!-- DATA KEPEGAWAIAN (Employment Information) -->
                            @if($evaluation->customer_employment_status && $evaluation->customer_employment_status !== 'Bukan Karyawan')
                                <tr>
                                    <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-t-2 border-gray-600">
                                        DATA KEPEGAWAIAN / INSTANSI</td>
                                </tr>
                                <tr>
                                    <td class="w-[25%] border-r-0 pb-1">Nama Instansi/Perusahaan</td>
                                    <td colspan="3" class="pb-1">: {{ $evaluation->customer_company_name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Alamat Instansi/Perusahaan</td>
                                    <td colspan="3" class="pb-1">: {{ $evaluation->customer_company_address ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Jabatan</td>
                                    <td class="pb-1">: {{ $evaluation->customer_company_position ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Lama Bekerja</td>
                                    <td class="pb-1">: {{ $evaluation->customer_company_years ?? '-' }} Tahun</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Status Kepegawaian</td>
                                    <td class="pb-1">: {{ $evaluation->customer_employee_status ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Jumlah Karyawan</td>
                                    <td class="pb-1">: {{ $evaluation->customer_company_employee_count ?? '-' }} Orang</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Sektor Usaha</td>
                                    <td class="pb-1 text-justify">: {{ $evaluation->customer_company_sector ?? '-' }}</td>
                                    <td class="border-r-0 border-l border-gray-600 pb-1">Nomor Telepon Kantor</td>
                                    <td class="pb-1">: {{ $evaluation->customer_company_phone ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="border-r-0 pb-1">Tanggal Gajian</td>
                                    <td colspan="3" class="pb-1">:
                                        {{ $evaluation->customer_company_salary_frequency ?? '-' }}
                                        @if ($evaluation->customer_company_salary_frequency === 'Harian')

                                        @else
                                            setiap tanggal
                                            {{ $evaluation->customer_company_payday ? \Carbon\Carbon::parse($evaluation->customer_company_payday)->format('d') : '-' }}
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        </table>

                        @php
                            $isWirausaha = $evaluation->isWirausaha();
                            $isKaryawan = $evaluation->isKaryawan();
                            $isMusiman = $evaluation->isMusiman();
                            $isEmployeeWithoutBusiness = $isKaryawan && !$isWirausaha;
                            $showLabaRugi = !$isEmployeeWithoutBusiness;
                            $showNeraca = $isWirausaha;

                            $letterAgunan = match (true) {
                                $showLabaRugi && $showNeraca => 'F',
                                $showLabaRugi || $showNeraca => 'E',
                                default => 'D',
                            };
                            $letterRealisasi = chr(ord($letterAgunan) + 1);
                            $letterPenilaian = chr(ord($letterRealisasi) + 1);
                            $letterUsulan = chr(ord($letterPenilaian) + 1);
                            $letterTanggapan = chr(ord($letterUsulan) + 1);

                            $isModalKerja = method_exists($evaluation, 'isModalKerja')
                                ? $evaluation->isModalKerja()
                                : (strcasecmp(trim((string) ($evaluation->loan_scheme ?? '')), 'Modal Kerja') === 0);
                        @endphp

                        <!-- PAGE BREAK before Cashflow (Only if Wirausaha / Dual Income; if Karyawan without Wirausaha, keep on same page) -->
                        @if(!$isEmployeeWithoutBusiness)
                            <div class="page-break"></div>
                        @endif

                        <!-- SECTION C: CASHFLOW -->
                        <h2 class="font-bold text-lg mb-2 mt-4">C. ARUS KAS (CASHFLOW)</h2>

                        @php



                            // Cash In
                            $salaryBefore = $isKaryawan ? ($evaluation->cash_in_salary_before ?? 0) : 0;
                            $salaryAfter = $isKaryawan ? ($evaluation->cash_in_salary_after ?? 0) : 0;

                            $seasonalBefore = $evaluation->cash_in_seasonal_before ?? 0;
                            $seasonalAfter = $evaluation->cash_in_seasonal_after ?? 0;
                            $tenorDivisor = ($evaluation->loan_term_months ?? 0) > 0 ? (int) $evaluation->loan_term_months : 1;
                            $seasonalMonthlyBefore = $isMusiman ? (float) round($seasonalBefore / $tenorDivisor) : 0;
                            $seasonalMonthlyAfter = $isMusiman ? (float) round($seasonalAfter / $tenorDivisor) : 0;

                            if ($isMusiman) {
                                $businessInBefore = $isWirausaha ? $seasonalMonthlyBefore : 0;
                                $businessInAfter = $isWirausaha ? $seasonalMonthlyAfter : 0;
                            } else {
                                $businessInBefore = $isWirausaha ? ($evaluation->cash_in_business_before ?? 0) : 0;
                                $businessInAfter = $isWirausaha ? ($evaluation->cash_in_business_after ?? 0) : 0;
                            }

                            $otherInBefore = $evaluation->cash_in_other_before ?? 0;
                            $otherInAfter = $evaluation->cash_in_other_after ?? 0;
                            $capitalInjection = $isModalKerja ? (float) ($evaluation->loan_amount ?? $evaluation->capital_injection_amount ?? 0) : 0;

                            // Other incomes detail (JSON or array)
                            $rawDetails = $evaluation->cash_in_other_details ?? $evaluation->cashflow?->cash_in_other_details;
                            $rawIncomes = is_array($rawDetails) ? $rawDetails : ($rawDetails ? json_decode($rawDetails, true) : []);
                            $otherIncomesData = [];
                            if (is_array($rawIncomes)) {
                                foreach ($rawIncomes as $oi) {
                                    $name = trim((string) ($oi['name'] ?? ''));
                                    $b = (float) ($oi['before'] ?? 0);
                                    $a = (float) ($oi['after'] ?? 0);
                                    if ($name !== '' || $b > 0 || $a > 0) {
                                        $otherIncomesData[] = [
                                            'name' => $name !== '' ? $name : 'Pendapatan Lain',
                                            'before' => $b,
                                            'after' => $a,
                                        ];
                                    }
                                }
                            }

                            $cashInTotalBefore = $salaryBefore + $businessInBefore + $otherInBefore;
                            $cashInTotalAfter = $salaryAfter + $businessInAfter + $otherInAfter + $capitalInjection;

                            // Household Expenses
                            $hhFields = [
                                'Biaya Hidup' => 'hh_living',
                                'Listrik & Air' => 'hh_utilities',
                                'Pendidikan' => 'hh_education',
                                'Telekomunikasi' => 'hh_telecom',
                                'Transportasi' => 'hh_transport',
                                'Hiburan' => 'hh_entertainment',
                                'Sewa' => 'hh_rent',
                                'Lainnya' => 'hh_other',
                            ];
                            $hhTotalBefore = 0;
                            $hhTotalAfter = 0;
                            foreach ($hhFields as $label => $field) {
                                $hhTotalBefore += $evaluation->{$field . '_before'} ?? 0;
                                $hhTotalAfter += $evaluation->{$field . '_after'} ?? 0;
                            }

                            // Business Expenses (ignored if not wirausaha)
                            $bizFields = [
                                'HPP / Bahan Baku' => 'biz_hpp',
                                'Tenaga Kerja' => 'biz_labor',
                                'Telekomunikasi' => 'biz_telecom',
                                'Transportasi' => 'biz_transport',
                                'Listrik & Air' => 'biz_utilities',
                                'Sewa' => 'biz_rent',
                                'Lainnya' => 'biz_other',
                            ];
                            $bizSeasonalTotalBefore = 0;
                            $bizSeasonalTotalAfter = 0;
                            $bizTotalBefore = 0;
                            $bizTotalAfter = 0;
                            if ($isWirausaha) {
                                foreach ($bizFields as $label => $field) {
                                    $bizSeasonalTotalBefore += $evaluation->{$field . '_before'} ?? 0;
                                    $bizSeasonalTotalAfter += $evaluation->{$field . '_after'} ?? 0;
                                }
                                if ($isMusiman) {
                                    $bizTotalBefore = (float) round($bizSeasonalTotalBefore / $tenorDivisor);
                                    $bizTotalAfter = (float) round($bizSeasonalTotalAfter / $tenorDivisor);
                                } else {
                                    $bizTotalBefore = $bizSeasonalTotalBefore;
                                    $bizTotalAfter = $bizSeasonalTotalAfter;
                                }
                            }

                            $otherExpBefore = $evaluation->other_expenses_before ?? 0;
                            $otherExpAfter = $evaluation->other_expenses_after ?? 0;

                            // Bank installments from external loans
                            $bankInstallmentsBefore = $totalAngsuran ?? 0;
                            $bankInstallmentsAfter = $totalAngsuran ?? 0;

                            $cashOutTotalBefore = $bankInstallmentsBefore + $hhTotalBefore + $bizTotalBefore + $otherExpBefore;
                            $cashOutTotalAfter = $bankInstallmentsAfter + $hhTotalAfter + $bizTotalAfter + $otherExpAfter;

                            // Net Cash Flow & Surplus Kas
                            $bizMonthlyProfitBefore = $businessInBefore - $bizTotalBefore;
                            $bizMonthlyProfitAfter = $businessInAfter - $bizTotalAfter;

                            if ($isMusiman) {
                                $netCashFlowBefore = $bizMonthlyProfitBefore + $salaryBefore + $otherInBefore - $hhTotalBefore - $otherExpBefore;
                                $netCashFlowAfter = $bizMonthlyProfitAfter + $salaryAfter + $otherInAfter + $capitalInjection - $hhTotalAfter - $otherExpAfter;
                            } else {
                                $netCashFlowBefore = $cashInTotalBefore - $cashOutTotalBefore;
                                $netCashFlowAfter = $cashInTotalAfter - $cashOutTotalAfter;
                            }

                            $installmentPrint = $evaluation->installment_proposed_total ?? 0;
                            $netSurplusBefore = $netCashFlowBefore - $bankInstallmentsBefore;
                            $netSurplusAfter = $netCashFlowAfter - $bankInstallmentsAfter - $installmentPrint;



                            // RPC
                            $rpcRatio = $evaluation->rpc_ratio ?? 0;
                            $rpcTotalBefore = $rpcRatio > 0 ? round($netCashFlowBefore * $rpcRatio / 100) : 0;
                        @endphp

                        <table class="mpk-table text-[9px] mb-0">
                            <!-- Header -->
                            <tr>
                                <td class="mpk-header-bg text-xs py-1" style="width: 40%;">Keterangan Arus Kas</td>
                                <td class="mpk-header-bg text-xs py-1 text-center" style="width: 30%;">Realisasi
                                </td>
                                <td class="mpk-header-bg text-xs py-1 text-center" style="width: 30%;">Proyeksi
                                </td>
                            </tr>


                            <!-- Arus Kas Masuk -->
                            <tr class="font-bold bg-gray-100">
                                <td class="py-1 pl-2">a. Arus Kas Masuk (Income)</td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($cashInTotalBefore, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($cashInTotalAfter, 0, ',', '.') }}
                                </td>
                            </tr>
                            @if($isKaryawan)
                                <tr>
                                    <td class="py-1 pl-6">Gaji</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($salaryBefore, 0, ',', '.') }}</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($salaryAfter, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            @if($isWirausaha)
                                <tr>
                                    <td class="py-1 pl-6">Pendapatan Usaha</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($businessInBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($businessInAfter, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @if($isMusiman)
                                    <tr>
                                        <td class="py-1 pl-10 text-gray-600">Pendapatan Omset Musiman</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($seasonalBefore, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($seasonalAfter, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 pl-10 font-semibold text-gray-700">Pendapatan Omset Bulanan (÷
                                            {{ $evaluation->loan_term_months ?: 1 }} bln)
                                        </td>
                                        <td class="py-1 text-right pr-2 font-semibold">Rp
                                            {{ number_format($seasonalMonthlyBefore, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2 font-semibold">Rp
                                            {{ number_format($seasonalMonthlyAfter, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif
                            @endif
                            @if(!empty($otherIncomesData))
                                @foreach($otherIncomesData as $oi)
                                    <tr>
                                        <td class="py-1 pl-6">{{ !empty($oi['name']) ? $oi['name'] : 'Pendapatan Lain' }}</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($oi['before'] ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($oi['after'] ?? 0, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            @elseif($otherInBefore > 0 || $otherInAfter > 0)
                                <tr>
                                    <td class="py-1 pl-6">Pendapatan Lain</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($otherInBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($otherInAfter, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            @if($isModalKerja)
                                <tr>
                                    <td class="py-1 pl-6">Suntikan Modal</td>
                                    <td class="py-1 text-right pr-2"></td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($capitalInjection, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endif

                            <!-- Arus Kas Keluar -->
                            <tr class="font-bold bg-gray-100">
                                <td class="py-1 pl-2">b. Arus Kas Keluar</td>
                                <td class="py-1 text-right pr-2">Rp
                                    {{ number_format($cashOutTotalBefore, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($cashOutTotalAfter, 0, ',', '.') }}
                                </td>
                            </tr>

                            <!-- Angsuran Bank Lain -->
                            <tr>
                                <td class="py-1 pl-4 font-bold">Angsuran Bank Lain</td>
                                <td class="py-1 text-right pr-2">Rp
                                    {{ number_format($bankInstallmentsBefore, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2">Rp
                                    {{ number_format($bankInstallmentsAfter, 0, ',', '.') }}
                                </td>
                            </tr>

                            @if($isWirausaha)
                                <!-- Beban Usaha -->
                                <tr>
                                    <td class="py-1 pl-4 font-bold">Beban Usaha</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($bizTotalBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($bizTotalAfter, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @if($isMusiman)
                                    <tr>
                                        <td class="py-1 pl-8 text-gray-600">Pengeluaran Usaha Musiman</td>
                                        <td class="py-1 text-right pr-2">Rp
                                            {{ number_format($bizSeasonalTotalBefore, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2">Rp
                                            {{ number_format($bizSeasonalTotalAfter, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-1 pl-8 font-semibold text-gray-700">Pengeluaran Usaha Bulanan (÷
                                            {{ $evaluation->loan_term_months ?: 1 }} bln)
                                        </td>
                                        <td class="py-1 text-right pr-2 font-semibold">Rp
                                            {{ number_format($bizTotalBefore, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2 font-semibold">Rp
                                            {{ number_format($bizTotalAfter, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif
                                @foreach($bizFields as $label => $field)
                                    <tr>
                                        <td class="py-1 pl-8">{{ $label }}</td>
                                        <td class="py-1 text-right pr-2">Rp
                                            {{ number_format($evaluation->{$field . '_before'} ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2">Rp
                                            {{ number_format($evaluation->{$field . '_after'} ?? 0, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            @endif

                            <!-- Beban Rumah Tangga -->
                            <tr>
                                <td class="py-1 pl-4 font-bold">Beban Rumah Tangga</td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($hhTotalBefore, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($hhTotalAfter, 0, ',', '.') }}</td>
                            </tr>
                            @foreach($hhFields as $label => $field)
                                <tr>
                                    <td class="py-1 pl-8">{{ $label }}</td>
                                    <td class="py-1 text-right pr-2">Rp
                                        {{ number_format($evaluation->{$field . '_before'} ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp
                                        {{ number_format($evaluation->{$field . '_after'} ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach

                            <!-- Beban Lainnya -->
                            <tr>
                                <td class="py-1 pl-4 font-bold">Beban Lainnya</td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($otherExpBefore, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($otherExpAfter, 0, ',', '.') }}
                                </td>
                            </tr>

                            <!-- Arus Kas Bersih -->
                            <tr class="font-bold" style="background-color: #1f2937 !important; color: white;">
                                <td class="py-1.5 pl-2">c. Arus Kas Bersih (a - b)</td>
                                <td class="py-1.5 text-right pr-2 {{ $netCashFlowBefore < 0 ? 'text-red-300' : '' }}">
                                    Rp
                                    {{ $netCashFlowBefore < 0 ? '(' . number_format(abs($netCashFlowBefore), 0, ',', '.') . ')' : number_format($netCashFlowBefore, 0, ',', '.') }}
                                </td>
                                <td class="py-1.5 text-right pr-2 {{ $netCashFlowAfter < 0 ? 'text-red-300' : '' }}">
                                    Rp
                                    {{ $netCashFlowAfter < 0 ? '(' . number_format(abs($netCashFlowAfter), 0, ',', '.') . ')' : number_format($netCashFlowAfter, 0, ',', '.') }}
                                </td>
                            </tr>

                            @if($isMusiman)
                                <!-- Sisa Kas Bersih Bulanan (Setelah Angsuran SLIK & BPR) -->
                                <tr class="font-bold bg-green-50">
                                    <td class="py-1.5 pl-2 text-emerald-950 font-bold">
                                        Sisa Kas Bersih Bulanan (Setelah Angsuran SLIK &amp; BPR)
                                    </td>
                                    <td
                                        class="py-1.5 text-right pr-2 font-mono {{ $netSurplusBefore < 0 ? 'text-red-600' : 'text-emerald-900 font-bold' }}">
                                        Rp
                                        {{ $netSurplusBefore < 0 ? '(' . number_format(abs($netSurplusBefore), 0, ',', '.') . ')' : number_format($netSurplusBefore, 0, ',', '.') }}
                                    </td>
                                    <td
                                        class="py-1.5 text-right pr-2 font-mono {{ $netSurplusAfter < 0 ? 'text-red-600' : 'text-emerald-900 font-bold' }}">
                                        Rp
                                        {{ $netSurplusAfter < 0 ? '(' . number_format(abs($netSurplusAfter), 0, ',', '.') . ')' : number_format($netSurplusAfter, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endif



                            <!-- RPC -->
                            <tr class="font-bold">
                                <td class="py-1.5 pl-2">RPC (Repayment Capacity) {{ $rpcRatio }}%</td>
                                <td class="py-1.5 text-right pr-2">Rp {{ number_format($rpcTotalBefore, 0, ',', '.') }}
                                </td>
                                <td class="py-1.5 text-right pr-2"></td>
                            </tr>
                        </table>

                        <!-- LABA / RUGI (Income Statement) -->
                        @if($showLabaRugi)
                            @php
                                // a. Total Pendapatan (excluding capital injection / amortisasi)
                                $totalPendapatanBefore = $salaryBefore + $businessInBefore + $otherInBefore;
                                $totalPendapatanAfter = $salaryAfter + $businessInAfter + $otherInAfter;

                                // Realization cost (f1) - only before
                                $loanTotalCostPrint = $evaluation->loan_total_cost ?? 0;
                                // Installment (f3) - only after
                                $installmentPrint = $evaluation->installment_proposed_total ?? 0;

                                // b. Total Beban
                                $totalBebanBefore = $bizTotalBefore + $hhTotalBefore + $loanTotalCostPrint + 0 + $bankInstallmentsBefore + $otherExpBefore;
                                $totalBebanAfter = $bizTotalAfter + $hhTotalAfter + 0 + $installmentPrint + $bankInstallmentsAfter + $otherExpAfter;

                                // c. Laba Berjalan
                                $labaBerjalanBefore = $totalPendapatanBefore - $totalBebanBefore;
                                $labaBerjalanAfter = $totalPendapatanAfter - $totalBebanAfter;
                            @endphp

                            <h2 class="font-bold text-lg mb-2 mt-6">D. LAPORAN LABA / RUGI</h2>

                            <table class="mpk-table text-[9px] mb-0">
                                <!-- Header -->
                                <tr>
                                    <td class="mpk-header-bg text-xs py-1" style="width: 40%;">Keterangan Neraca</td>
                                    <td class="mpk-header-bg text-xs py-1 text-center" style="width: 30%;">Realisasi
                                    </td>
                                    <td class="mpk-header-bg text-xs py-1 text-center" style="width: 30%;">Proyeksi
                                    </td>
                                </tr>

                                <!-- a. Total Pendapatan -->
                                <tr class="font-bold bg-gray-100">
                                    <td class="py-1 pl-2">a. Total Pendapatan</td>
                                    <td class="py-1 text-right pr-2">Rp
                                        {{ number_format($totalPendapatanBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp
                                        {{ number_format($totalPendapatanAfter, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @if($isKaryawan)
                                    <tr>
                                        <td class="py-1 pl-6">Gaji</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($salaryBefore, 0, ',', '.') }}</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($salaryAfter, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                @if($isWirausaha)
                                    <tr>
                                        <td class="py-1 pl-6">Pendapatan Usaha (Omzet Penjualan)</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($businessInBefore, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($businessInAfter, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @if($isMusiman)
                                        <tr>
                                            <td class="py-1 pl-10 text-gray-600">Pendapatan Omset Musiman</td>
                                            <td class="py-1 text-right pr-2">Rp {{ number_format($seasonalBefore, 0, ',', '.') }}
                                            </td>
                                            <td class="py-1 text-right pr-2">Rp {{ number_format($seasonalAfter, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="py-1 pl-10 font-semibold text-gray-700">Pendapatan Omset Bulanan (÷
                                                {{ $evaluation->loan_term_months ?: 1 }} bln)
                                            </td>
                                            <td class="py-1 text-right pr-2 font-semibold">Rp
                                                {{ number_format($seasonalMonthlyBefore, 0, ',', '.') }}
                                            </td>
                                            <td class="py-1 text-right pr-2 font-semibold">Rp
                                                {{ number_format($seasonalMonthlyAfter, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endif
                                @endif
                                @if(!empty($otherIncomesData))
                                    @foreach($otherIncomesData as $oi)
                                        <tr>
                                            <td class="py-1 pl-6">{{ $oi['name'] }}</td>
                                            <td class="py-1 text-right pr-2">Rp {{ number_format($oi['before'], 0, ',', '.') }}
                                            </td>
                                            <td class="py-1 text-right pr-2">Rp {{ number_format($oi['after'], 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @elseif($otherInBefore > 0 || $otherInAfter > 0)
                                    <tr>
                                        <td class="py-1 pl-6">Pendapatan Lainnya</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($otherInBefore, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($otherInAfter, 0, ',', '.') }}</td>
                                    </tr>
                                @endif

                                <!-- b. Total Beban -->
                                <tr class="font-bold bg-gray-100">
                                    <td class="py-1 pl-2">b. Total Beban</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($totalBebanBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($totalBebanAfter, 0, ',', '.') }}
                                    </td>
                                </tr>

                                @if($isWirausaha)
                                    <!-- Beban Usaha -->
                                    <tr class="font-bold">
                                        <td class="py-1 pl-4">Beban Usaha</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($bizTotalBefore, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($bizTotalAfter, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @if($isMusiman)
                                        <tr>
                                            <td class="py-1 pl-8 text-gray-600">Pengeluaran Usaha Musiman</td>
                                            <td class="py-1 text-right pr-2">Rp
                                                {{ number_format($bizSeasonalTotalBefore, 0, ',', '.') }}
                                            </td>
                                            <td class="py-1 text-right pr-2">Rp
                                                {{ number_format($bizSeasonalTotalAfter, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="py-1 pl-8 font-semibold text-gray-700">Pengeluaran Usaha Bulanan (÷
                                                {{ $evaluation->loan_term_months ?: 1 }} bln)
                                            </td>
                                            <td class="py-1 text-right pr-2 font-semibold">Rp
                                                {{ number_format($bizTotalBefore, 0, ',', '.') }}
                                            </td>
                                            <td class="py-1 text-right pr-2 font-semibold">Rp
                                                {{ number_format($bizTotalAfter, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endif
                                    @foreach($bizFields as $label => $field)
                                        <tr>
                                            <td class="py-1 pl-8">Beban {{ $label }}</td>
                                            <td class="py-1 text-right pr-2">Rp
                                                {{ number_format($evaluation->{$field . '_before'} ?? 0, 0, ',', '.') }}
                                            </td>
                                            <td class="py-1 text-right pr-2">Rp
                                                {{ number_format($evaluation->{$field . '_after'} ?? 0, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif

                                <!-- Beban Rumah Tangga -->
                                <tr class="font-bold">
                                    <td class="py-1 pl-4">Beban Rumah Tangga</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($hhTotalBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($hhTotalAfter, 0, ',', '.') }}</td>
                                </tr>
                                @foreach($hhFields as $label => $field)
                                    <tr>
                                        <td class="py-1 pl-8">Beban {{ $label }}</td>
                                        <td class="py-1 text-right pr-2">Rp
                                            {{ number_format($evaluation->{$field . '_before'} ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td class="py-1 text-right pr-2">Rp
                                            {{ number_format($evaluation->{$field . '_after'} ?? 0, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach

                                <!-- Beban Realisasi Kredit -->
                                <tr style="background-color: #f3e8ff;">
                                    <td class="py-1 pl-4 font-bold">Beban Realisasi Kredit / Pembiayaan (Arus Kas f1)</td>
                                    <td class="py-1 text-right pr-2">Rp
                                        {{ number_format($loanTotalCostPrint, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp 0</td>
                                </tr>

                                <!-- Beban Angsuran Kredit -->
                                <tr style="background-color: #fce7f3;">
                                    <td class="py-1 pl-4 font-bold">Beban Angsuran Kredit / Pembiayaan (Arus Kas f3)</td>
                                    <td class="py-1 text-right pr-2">Rp 0</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($installmentPrint, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <!-- Beban Angsuran Hutang Bank Lain -->
                                <tr>
                                    <td class="py-1 pl-4 font-bold">Beban Angsuran Hutang Bank Lain</td>
                                    <td class="py-1 text-right pr-2">Rp
                                        {{ number_format($bankInstallmentsBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp
                                        {{ number_format($bankInstallmentsAfter, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <!-- Beban Lainnya -->
                                <tr>
                                    <td class="py-1 pl-4 font-bold">Beban Lainnya</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($otherExpBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($otherExpAfter, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <!-- c. Laba Berjalan -->
                                <tr class="font-bold" style="background-color: #fef3c7;">
                                    <td class="py-1.5 pl-2">c. Laba Berjalan / Selisih Pendapatan dan Beban (a - b)</td>
                                    <td class="py-1.5 text-right pr-2 {{ $labaBerjalanBefore < 0 ? 'text-red-600' : '' }}">
                                        Rp
                                        {{ $labaBerjalanBefore < 0 ? '(' . number_format(abs($labaBerjalanBefore), 0, ',', '.') . ')' : number_format($labaBerjalanBefore, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1.5 text-right pr-2 {{ $labaBerjalanAfter < 0 ? 'text-red-600' : '' }}">
                                        Rp
                                        {{ $labaBerjalanAfter < 0 ? '(' . number_format(abs($labaBerjalanAfter), 0, ',', '.') . ')' : number_format($labaBerjalanAfter, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>
                        @endif

                        <!-- NERACA (Balance Sheet) - Only for Wirausaha -->
                        @if($showNeraca)
                            @php
                                $kasUsaha = $evaluation->kas_usaha ?? 0;
                                $piutangUsaha = $evaluation->piutang_usaha ?? 0;
                                $persediaan = $evaluation->persediaan ?? 0;
                                $totalAktivaLancar = $kasUsaha + $piutangUsaha + $persediaan;
                                $pendapatanUsaha = $isMusiman ? $businessInBefore : ($evaluation->cash_in_business_before ?? 0);
                                $bebanUsaha = $isMusiman ? $bizTotalBefore : ($evaluation->biz_total_before ?? 0);

                                $totalLabaBerjalan = $pendapatanUsaha - $bebanUsaha;
                                $pinjamanBankLain = $totalBakiDebet ?? 0;
                                $kewajibanLancar = $evaluation->kewajiban_lancar ?? 0;
                                $totalKewajibanLancarNeraca = $pinjamanBankLain + $kewajibanLancar;

                                // Custom Assets
                                $customAssets = $evaluation->customAssets ?? collect();
                                $totalCustomAssets = $customAssets->sum(function ($a) {
                                    return (int) $a->estimated_price;
                                });

                                // Other Assets (Section C)
                                $rawOtherAssets = $evaluation->balanceSheet?->other_assets_details ?? [];
                                $otherAssets = collect(is_array($rawOtherAssets) ? $rawOtherAssets : []);
                                $totalOtherAssets = $otherAssets->sum(function ($a) {
                                    return (float) ($a['estimated_price'] ?? 0);
                                });
                                if ($totalOtherAssets == 0 && ($evaluation->balanceSheet?->other_assets_before ?? 0) > 0) {
                                    $totalOtherAssets = (float) $evaluation->balanceSheet->other_assets_before;
                                }

                                $totalAssetNeraca = $totalAktivaLancar + $totalCustomAssets + $totalOtherAssets;

                                // Modal side
                                $kewajibanJangkaPanjang = $evaluation->kewajiban_jangka_panjang ?? 0;
                                $labaBerjalan = $totalLabaBerjalan ?? 0;
                                $modalUsahaNeraca = $evaluation->modal_usaha ?? 0;
                                $totalKewajibanDanModal = $totalKewajibanLancarNeraca + $kewajibanJangkaPanjang + $labaBerjalan + $modalUsahaNeraca;
                            @endphp

                            <h2 class="font-bold text-lg mb-2 mt-6">{{ $showLabaRugi ? 'E' : 'D' }}. NERACA</h2>

                            <table class="mpk-table text-[9px] mb-0">
                                <!-- AKTIVA LANCAR & KEWAJIBAN Headers -->
                                <tr>
                                    <td class="mpk-header-bg font-bold py-1 pl-2" style="width: 35%;">AKTIVA LANCAR</td>
                                    <td class="mpk-header-bg py-1" style="width: 15%;"></td>
                                    <td class="mpk-header-bg font-bold py-1 pl-2" style="width: 35%;">KEWAJIBAN</td>
                                    <td class="mpk-header-bg py-1" style="width: 15%;"></td>
                                </tr>

                                <!-- Row 1: Kas Usaha | Pinjaman Bank Lain -->
                                <tr>
                                    <td class="py-1 pl-2">Kas Usaha</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($kasUsaha, 0, ',', '.') }}</td>
                                    <td class="py-1 pl-2">Pinjaman di Bank Lain / Pihak Lain</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($pinjamanBankLain, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <!-- Row 2: Piutang Usaha | Kewajiban Lancar -->
                                <tr>
                                    <td class="py-1 pl-2">Piutang Usaha</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($piutangUsaha, 0, ',', '.') }}</td>
                                    <td class="py-1 pl-2">Kewajiban Lancar / Hutang Dagang</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($kewajibanLancar, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <!-- Row 3: Persediaan -->
                                <tr>
                                    <td class="py-1 pl-2">Persediaan</td>
                                    <td class="py-1 text-right pr-2">Rp {{ number_format($persediaan, 0, ',', '.') }}</td>
                                    <td class="py-1 pl-2"></td>
                                    <td class="py-1 pr-2"></td>
                                </tr>

                                <!-- TOTAL AKTIVA LANCAR | TOTAL KEWAJIBAN LANCAR -->
                                <tr class="font-bold bg-gray-50">
                                    <td class="py-1.5 pl-2 text-center">TOTAL AKTIVA LANCAR</td>
                                    <td class="py-1.5 text-right pr-2">Rp
                                        {{ number_format($totalAktivaLancar, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1.5 pl-2 text-center">TOTAL KEWAJIBAN LANCAR</td>
                                    <td class="py-1.5 text-right pr-2">Rp
                                        {{ number_format($totalKewajibanLancarNeraca, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <!-- ASET & MODAL Headers -->
                                <tr>
                                    <td class="mpk-subheader-bg font-bold py-1 pl-2">ASET</td>
                                    <td class="mpk-subheader-bg py-1"></td>
                                    <td class="mpk-subheader-bg font-bold py-1 pl-2">MODAL</td>
                                    <td class="mpk-subheader-bg py-1"></td>
                                </tr>

                                <!-- Assets & Modal Rows -->
                                @php
                                    $assetIndex = 0;
                                    $combinedAssets = collect();
                                    foreach ($customAssets as $asset) {
                                        $combinedAssets->push([
                                            'name' => $asset->name,
                                            'price' => (float) $asset->estimated_price,
                                        ]);
                                    }
                                    foreach ($otherAssets as $asset) {
                                        $p = (float) ($asset['estimated_price'] ?? 0);
                                        $n = trim((string) ($asset['name'] ?? ''));
                                        if ($n !== '' || $p > 0) {
                                            $combinedAssets->push([
                                                'name' => ($n ?: 'Aset Lainnya') . (!empty($asset['type']) ? ' (' . $asset['type'] . ')' : ''),
                                                'price' => $p,
                                            ]);
                                        }
                                    }
                                @endphp
                                @foreach($combinedAssets as $asset)
                                    <tr>
                                        <td class="py-1 pl-2">{{ $asset['name'] ?? 'Aset ' . ($assetIndex + 1) }}</td>
                                        <td class="py-1 text-right pr-2">Rp
                                            {{ number_format($asset['price'] ?? 0, 0, ',', '.') }}
                                        </td>
                                        @if($assetIndex === 0)
                                            <td class="py-1 pl-2">Kewajiban Jangka Panjang</td>
                                            <td class="py-1 text-right pr-2">Rp
                                                {{ number_format($kewajibanJangkaPanjang, 0, ',', '.') }}
                                            </td>
                                        @elseif($assetIndex === 1)
                                            <td class="py-1 pl-2">Laba Berjalan</td>
                                            <td class="py-1 text-right pr-2">Rp {{ number_format($labaBerjalan, 0, ',', '.') }}</td>
                                        @elseif($assetIndex === 2)
                                            <td class="py-1 pl-2">Modal Usaha</td>
                                            <td class="py-1 text-right pr-2">Rp {{ number_format($modalUsahaNeraca, 0, ',', '.') }}
                                            </td>
                                        @else
                                            <td class="py-1 pl-2"></td>
                                            <td class="py-1 pr-2"></td>
                                        @endif
                                    </tr>
                                    @php $assetIndex++; @endphp
                                @endforeach

                                {{-- If fewer than 3 assets, show remaining modal rows --}}
                                @if($combinedAssets->count() < 1)
                                    <tr>
                                        <td class="py-1 pl-2"></td>
                                        <td class="py-1 pr-2"></td>
                                        <td class="py-1 pl-2">Kewajiban Jangka Panjang</td>
                                        <td class="py-1 text-right pr-2">Rp
                                            {{ number_format($kewajibanJangkaPanjang, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif
                                @if($combinedAssets->count() < 2)
                                    <tr>
                                        <td class="py-1 pl-2"></td>
                                        <td class="py-1 pr-2"></td>
                                        <td class="py-1 pl-2">Laba Berjalan</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($labaBerjalan, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                @if($combinedAssets->count() < 3)
                                    <tr>
                                        <td class="py-1 pl-2"></td>
                                        <td class="py-1 pr-2"></td>
                                        <td class="py-1 pl-2">Modal Usaha</td>
                                        <td class="py-1 text-right pr-2">Rp {{ number_format($modalUsahaNeraca, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif

                                <!-- TOTAL ASSET | TOTAL KEWAJIBAN DAN MODAL -->
                                <tr class="font-bold bg-gray-50">
                                    <td class="py-1.5 pl-2 text-center">TOTAL AKTIVA LANCAR DAN ASET</td>
                                    <td class="py-1.5 text-right pr-2">Rp
                                        {{ number_format($totalAssetNeraca, 0, ',', '.') }}
                                    </td>
                                    <td class="py-1.5 pl-2 text-center">TOTAL KEWAJIBAN DAN MODAL</td>
                                    <td class="py-1.5 text-right pr-2">Rp
                                        {{ number_format($totalKewajibanDanModal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>
                        @endif

                        <!-- SECTION E: DATA AGUNAN (Collateral) -->
                        @if($evaluation->collaterals && $evaluation->collaterals->count() > 0)
                            <div class="page-break"></div>

                            <h2 class="font-bold text-lg mb-2 mt-4">{{ $letterAgunan }}. DATA AGUNAN</h2>

                            @php
                                $totalMarketValue = $evaluation->collaterals->sum('market_value');
                                $totalBankValue = $evaluation->collaterals->sum('bank_value');
                            @endphp

                            @foreach($evaluation->collaterals as $colIndex => $collateral)
                                @if($colIndex > 0)
                                    <div class="page-break"></div>
                                @endif
                                <table class="mpk-table text-[9px] mb-3">
                                    <tr>
                                        <td colspan="4" class="mpk-header-bg text-xs py-1">
                                            <div class="flex justify-between items-center px-1 font-bold w-full">
                                                <span class="uppercase">
                                                    AGUNAN #{{ $colIndex + 1 }}
                                                    {{ $collateral->type === 'certificate' ? 'SERTIFIKAT (TANAH/BANGUNAN)' : 'KENDARAAN BERMOTOR (BPKB)' }}
                                                </span>
                                                <span class="normal-case">
                                                    Tanggal Survei:
                                                    {{ $collateral->survey_date ? \Carbon\Carbon::parse($collateral->survey_date)->format('d/m/Y') : '-' }}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="w-[25%] border-r-0 pb-1">Nama Pemilik</td>
                                        <td class="w-[25%] pb-1">: {{ $collateral->owner_name ?? '-' }}</td>
                                        <td class="w-[25%] border-r-0 border-l border-gray-600 pb-1">No. KTP Pemilik</td>
                                        <td class="w-[25%] pb-1">: {{ $collateral->owner_ktp ?? '-' }}</td>
                                    </tr>
                                    @if($collateral->owner_phone || $collateral->owner_address)
                                        <tr>
                                            <td class="border-r-0 pb-1">No. Telp Pemilik</td>
                                            <td class="pb-1">: {{ $collateral->owner_phone ?? '-' }}</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Alamat Pemilik</td>
                                            <td class="pb-1">: {{ $collateral->owner_address ?? '-' }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td class="border-r-0 pb-1">Jenis Bukti</td>
                                        <td class="pb-1">: {{ $collateral->proof_type ?? '-' }}</td>
                                        <td class="border-r-0 border-l border-gray-600 pb-1">No.
                                            {{ $collateral->type === 'certificate' ? ($collateral->proof_type === 'Sertifikat Elektronik' ? 'NIB' : 'SHM/SHGB') : 'BPKB' }}
                                        </td>
                                        <td class="pb-1">: {{ $collateral->proof_number ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="border-r-0 pb-1">Nilai Pasar (Estimasi)</td>
                                        <td class="pb-1 font-bold">: Rp
                                            {{ number_format($collateral->market_value ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td class="border-r-0 border-l border-gray-600 pb-1">Nilai Taksasi Bank
                                            @php
                                                $mv = (float) ($collateral->market_value ?? 0);
                                                $bv = (float) ($collateral->bank_value ?? 0);
                                                $ratio = $collateral->liquidation_ratio ?? ($mv > 0 ? round(($bv / $mv) * 100, 1) : null);
                                            @endphp
                                            @if($ratio)
                                                ({{ $ratio }}%)
                                            @endif
                                        </td>
                                        <td class="pb-1 font-bold">: Rp
                                            {{ number_format($collateral->bank_value ?? 0, 0, ',', '.') }}
                                        </td>
                                    </tr>

                                    @if($collateral->type === 'certificate')
                                        {{-- Property-specific fields --}}
                                        <tr>
                                            <td colspan="4"
                                                class="mpk-header-bg text-[9px] uppercase py-1 border-t border-gray-600">KONDISI
                                                TANAH DAN BANGUNAN</td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">Luas Tanah</td>
                                            <td class="pb-1">: {{ $collateral->property_surface_area ?? '-' }} m²</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Luas Bangunan</td>
                                            <td class="pb-1">: {{ $collateral->property_building_area ?? '-' }} m²</td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">Peruntukan Tanah</td>
                                            <td class="pb-1">: {{ $collateral->peruntukan_tanah ?? '-' }}</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Lebar Jalan</td>
                                            <td class="pb-1">: {{ $collateral->lebar_jalan ?? '-' }} m</td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">Kondisi Bangunan</td>
                                            <td class="pb-1">: {{ $collateral->kondisi_bangunan ?? '-' }}</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Material Pondasi</td>
                                            <td class="pb-1">: {{ $collateral->material_pondasi ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">Material Tembok</td>
                                            <td class="pb-1">: {{ $collateral->material_tembok ?? '-' }}</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Material Atap</td>
                                            <td class="pb-1">: {{ $collateral->material_atap ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">Material Kusen</td>
                                            <td class="pb-1">: {{ $collateral->material_kusen ?? '-' }}</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Mat. Daun Pintu</td>
                                            <td class="pb-1">: {{ $collateral->material_daun_pintu ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">Batas Utara</td>
                                            <td class="pb-1">: {{ $collateral->batas_utara ?? '-' }}</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Batas Selatan</td>
                                            <td class="pb-1">: {{ $collateral->batas_selatan ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">Batas Timur</td>
                                            <td class="pb-1">: {{ $collateral->batas_timur ?? '-' }}</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Batas Barat</td>
                                            <td class="pb-1">: {{ $collateral->batas_barat ?? '-' }}</td>
                                        </tr>
                                        @if($collateral->collateral_condition)
                                            <tr>
                                                <td class="border-r-0 pb-1 align-top">Deskripsi Kondisi</td>
                                                <td colspan="3" class="pb-1 text-justify">: {{ $collateral->collateral_condition }}</td>
                                            </tr>
                                        @endif
                                    @else
                                        {{-- Vehicle-specific fields --}}
                                        @if($collateral->vehicle_type || $collateral->vehicle_ownership_status || $collateral->vehicle_current_user)
                                            <tr>
                                                <td class="border-r-0 pb-1">Jenis Kendaraan</td>
                                                <td class="pb-1 font-semibold">: {{ $collateral->vehicle_type ?? '-' }}</td>
                                                <td class="border-r-0 border-l border-gray-600 pb-1">Status Kepemilikan</td>
                                                <td class="pb-1">: {{ $collateral->vehicle_ownership_status ?? '-' }}</td>
                                            </tr>
                                            <tr>
                                                <td class="border-r-0 pb-1">Pengguna Saat Ini</td>
                                                <td colspan="3" class="pb-1">: {{ $collateral->vehicle_current_user ?? '-' }}</td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <td class="border-r-0 pb-1">Merk / Model</td>
                                            <td class="pb-1">: {{ $collateral->vehicle_brand ?? '-' }}
                                                {{ $collateral->vehicle_model ?? '' }}
                                            </td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">Tahun / Warna</td>
                                            <td class="pb-1">: {{ $collateral->vehicle_year ?? '-' }} /
                                                {{ $collateral->vehicle_color ?? '-' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">No. Polisi</td>
                                            <td class="pb-1">: {{ $collateral->vehicle_plate_number ?? '-' }}</td>
                                            <td class="border-r-0 border-l border-gray-600 pb-1">No. Rangka</td>
                                            <td class="pb-1">: {{ $collateral->vehicle_frame_number ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="border-r-0 pb-1">No. Mesin</td>
                                            <td colspan="3" class="pb-1">: {{ $collateral->vehicle_engine_number ?? '-' }}</td>
                                        </tr>
                                        @if($collateral->collateral_condition)
                                            <tr>
                                                <td class="border-r-0 pb-1 align-top">Deskripsi Kondisi</td>
                                                <td colspan="3" class="pb-1 text-justify">: {{ $collateral->collateral_condition }}</td>
                                            </tr>
                                        @endif
                                    @endif

                                    @if(!($collateral->latitude && $collateral->longitude) && ($collateral->location_address || $collateral->village))
                                        <tr>
                                            <td class="border-r-0 pb-1">Alamat Agunan</td>
                                            <td colspan="3" class="pb-1">: {{ $collateral->location_address ?? '-' }}
                                                @if($collateral->village || $collateral->district)
                                                    <br>&nbsp; Desa/Kel: {{ $collateral->village ?? '-' }}, Kec:
                                                    {{ $collateral->district ?? '-' }}, Kab: {{ $collateral->regency ?? '-' }}, Prov:
                                                    {{ $collateral->province ?? '-' }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endif

                                    <!-- LOKASI AGUNAN -->
                                    @if($collateral->latitude && $collateral->longitude)
                                        <tr>
                                            <td colspan="4" class="mpk-header-bg text-xs uppercase py-1 border-t-2 border-gray-600">
                                                LOKASI AGUNAN</td>
                                        </tr>
                                        <tr>
                                            <td colspan="4" class="p-2 border-0">
                                                <div class="flex gap-4 items-start w-full">
                                                    <div class="flex-1 text-[10px]">
                                                        <table class="w-full text-left nested-table m-0">
                                                            @if($collateral->location_address)
                                                                <tr>
                                                                    <td class="w-[30%] py-1 pl-2 font-bold align-top">Alamat Agunan</td>
                                                                    <td class="py-1">: {{ $collateral->location_address }}</td>
                                                                </tr>
                                                            @endif
                                                            <tr>
                                                                <td class="w-[30%] py-1 pl-2 font-bold">Koordinat</td>
                                                                <td class="py-1">: {{ $collateral->latitude ?? '-' }},
                                                                    {{ $collateral->longitude ?? '-' }} (Jarak dari
                                                                    {{ $evaluation->office_branch ?? 'Kantor Pusat' }} :
                                                                    {{ $collateral->path_distance ? number_format($collateral->path_distance, 1) : '-' }}
                                                                    km)
                                                                </td>
                                                            </tr>
                                                            @if($collateral->village || $collateral->district || $collateral->regency || $collateral->province)
                                                                <tr>
                                                                    <td class="w-[30%] py-1 pl-2 font-bold align-top">Wilayah Agunan
                                                                    </td>
                                                                    <td class="py-1">:
                                                                        Desa/Kel: {{ $collateral->village ?? '-' }}, Kec:
                                                                        {{ $collateral->district ?? '-' }}<br>
                                                                        &nbsp; Kab/Kota: {{ $collateral->regency ?? '-' }}, Prov:
                                                                        {{ $collateral->province ?? '-' }}
                                                                    </td>
                                                                </tr>
                                                            @endif
                                                            @if($collateral->latitude && $collateral->longitude)
                                                                <tr>
                                                                    <td class="w-[30%] py-1 pl-2 font-bold align-top">Tautan Peta</td>
                                                                    <td class="py-1">: <span
                                                                            class="text-blue-600 break-all text-[8px]">https://www.google.com/maps/search/?api=1&query={{ $collateral->latitude }},{{ $collateral->longitude }}</span>
                                                                    </td>
                                                                </tr>
                                                            @endif
                                                        </table>
                                                    </div>

                                                    <div class="flex gap-2 items-start">
                                                        <div class="border border-gray-600 bg-white overflow-hidden relative z-0 isolate shadow-sm"
                                                            style="width: 250px; height: 130px;">
                                                            <div id="print-collateral-map-{{ $collateral->id }}"
                                                                style="width: 250px; height: 130px;"
                                                                class="w-full h-full bg-gray-100 relative z-0"></div>
                                                        </div>

                                                        <div
                                                            class="border border-gray-400 p-[2px] bg-white w-24 h-24 flex-shrink-0 text-center">
                                                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ urlencode('https://www.google.com/maps/search/?api=1&query=' . $collateral->latitude . ',' . $collateral->longitude) }}"
                                                                alt="QR Code Lokasi Agunan" class="w-full h-full object-contain">
                                                            <span class="text-[7px] text-gray-500 block leading-tight mt-[1px]">Scan
                                                                Navigasi</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif

                                    <!-- Foto Dokumen Agunan -->
                                    @php
                                        $colPhotos = $collateral->photos;
                                        $hasPhotos = $colPhotos && $colPhotos->isNotEmpty();
                                        $colPhotosCount = $hasPhotos ? $colPhotos->count() : 0;
                                    @endphp
                                    @if($hasPhotos)
                                        <tr>
                                            <td colspan="4"
                                                class="mpk-header-bg text-[9px] uppercase py-1 border-t border-gray-600">FOTO
                                                DOKUMEN AGUNAN</td>
                                        </tr>
                                        <tr>
                                            <td colspan="4" class="p-2">
                                                @if($colPhotosCount >= 4)
                                                    <div class="grid grid-cols-2 gap-3 justify-items-center mx-auto w-fit"
                                                        style="width: fit-content;">
                                                @else
                                                        <div class="flex gap-3 justify-center">
                                                    @endif
                                                        @foreach($colPhotos as $index => $photo)
                                                            @php
                                                                $pFilename = basename($photo->path);
                                                            @endphp
                                                            <div class="text-center">
                                                                <div
                                                                    class="border border-gray-400 p-[2px] bg-white w-[335px] h-[210px] overflow-hidden flex items-center justify-center">
                                                                    <img src="{{ route('media.collaterals', [$collateral->id, $pFilename]) }}"
                                                                        alt="Foto Agunan" class="w-full h-full object-cover">
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                            </td>
                                        </tr>
                                    @endif
                                </table>

                                <!-- Signature block for AO and Kabag -->
                                <div class="mt-8 flex justify-between px-20 text-[10px] w-full"
                                    style="page-break-inside: avoid;">
                                    <div class="text-center">
                                        <p class="mb-16">Disurvei Oleh,</p>
                                        <p class="font-bold">({{ $evaluation->user->name }})</p>
                                        <p>Account Officer (AO)</p>
                                    </div>
                                    <div class="text-center">
                                        <p class="mb-16">Mengetahui,</p>
                                        <p class="font-bold">(Moch. Arif Priyadi)</p>
                                        <p>Kabag. Kredit</p>
                                    </div>
                                </div>
                            @endforeach

                            <!-- Total Agunan -->
                            <table class="mpk-table text-[9px] mb-0 mt-6">
                                <tr class="font-bold bg-gray-100">
                                    <td class="py-1.5 pl-2" style="width: 50%;">Total Nilai Pasar</td>
                                    <td class="py-1.5 text-right pr-2" style="width: 50%;">Rp
                                        {{ number_format($totalMarketValue, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr class="font-bold bg-gray-100">
                                    <td class="py-1.5 pl-2">Total Nilai Taksasi Bank</td>
                                    <td class="py-1.5 text-right pr-2">Rp {{ number_format($totalBankValue, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>
                        @endif

                        <!-- PAGE BREAK before Realisasi Kredit -->
                        <div class="page-break"></div>

                        <!-- SECTION F: REALISASI KREDIT / PEMBIAYAAN -->
                        <h2 class="font-bold text-lg mb-2 mt-4">{{ $letterRealisasi }}. REALISASI KREDIT / PEMBIAYAAN
                        </h2>

                        @php
                            // Loan details
                            $loanAmount = $evaluation->loan_amount ?? 0;
                            $interestRate = $evaluation->loan_interest_rate ?? 0;
                            $tenor = $evaluation->loan_term_months ?? 0;

                            // Installments
                            $monthlyInterest = $evaluation->installment_proposed_interest ?? 0;
                            $monthlyPrincipal = $evaluation->installment_proposed_principal ?? 0;
                            $monthlyInstallment = $evaluation->installment_proposed_total ?? 0;

                            // Rekomendasi max using latest formula from LoanCalculatorService
                            $loanCalcService = app(\App\Services\LoanCalculatorService::class);
                            $seasonalRev = (float) ($evaluation->cashflow?->cash_in_seasonal_before ?? $evaluation->cash_in_seasonal_before ?? 0);
                            $maxLoanLimit = (float) ($evaluation->cashflow?->max_loan ?? 0);
                            if ($maxLoanLimit <= 0) {
                                $maxLoanLimit = $loanCalcService->calculateMaxLoan(
                                    (float) ($evaluation->net_cash_flow_before ?? $evaluation->cashflow?->net_cash_flow_before ?? 0),
                                    (float) ($evaluation->rpc_ratio ?? $evaluation->cashflow?->rpc_ratio ?? 70),
                                    (int) ($evaluation->loan_term_months ?? 0),
                                    (float) ($evaluation->loan_interest_rate ?? 0),
                                    (string) ($evaluation->loan_type ?? 'Pinjaman Angsuran'),
                                    $seasonalRev
                                );
                            }

                            // Rekomendasi installment using LoanCalculatorService
                            $recInstallmentData = $loanCalcService->calculateInstallment(
                                $maxLoanLimit,
                                (float) $interestRate,
                                (int) $tenor,
                                (string) ($evaluation->loan_type ?? 'Pinjaman Angsuran')
                            );
                            $recMonthlyInterest = $recInstallmentData['interest'];
                            $recMonthlyPrincipal = $recInstallmentData['principal'];
                            $recMonthlyInstallment = $recInstallmentData['installment'];

                            // Costs
                            $loanProvisionCost = $evaluation->loan_provision_cost ?? 0;
                            $loanAdminCost = $evaluation->loan_administration_cost ?? 0;
                            $loanStampDuty = $evaluation->loan_duty_stamp_cost ?? 0;
                            $loanNotary = $evaluation->loan_notary_public_cost ?? 0;
                            $loanInsurance = $evaluation->loan_insurance_cost ?? 0;
                            $loanOtherCost = $evaluation->loan_other_cost ?? 0;
                            $loanTotalCost = $evaluation->loan_total_cost ?? ($loanProvisionCost + $loanAdminCost + $loanStampDuty + $loanNotary + $loanInsurance + $loanOtherCost);

                            $provisionRate = $evaluation->loan_provision_rate ?? 0;
                            $adminRate = $evaluation->loan_admin_rate ?? 0;

                            // Rekomendasi costs followed by plafond rekomendasi maks pencairan ($maxLoanLimit) instead of realisasi
                            $rekProvision = round($maxLoanLimit * ($provisionRate / 100));
                            $rekAdmin = round($maxLoanLimit * ($adminRate / 100));
                            $rekStamp = $loanStampDuty;
                            $rekNotary = $loanNotary;
                            $rekInsurance = $loanInsurance;
                            $rekOther = $loanOtherCost;
                            $rekTotalCost = $rekProvision + $rekAdmin + $rekStamp + $rekNotary + $rekInsurance + $rekOther;

                            // Final balances
                            $cashBankTotalBefore = $evaluation->cash_bank_total_before ?? 0;
                            $cashBankTotalAfter = $evaluation->cash_bank_total_after ?? 0;
                            $loanRemBefore = $evaluation->loan_rem_balance_before ?? 0;
                            $loanRemAfter = $evaluation->loan_rem_balance_after ?? 0;
                        @endphp

                        <table class="mpk-table text-[9px] mb-0">
                            <!-- Header -->
                            <tr>
                                <td class="mpk-header-bg text-xs py-1" style="width: 40%;">Realisasi Kredit / Pembiayaan
                                </td>
                                <td class="mpk-header-bg text-xs py-1 text-center" style="width: 30%;">Kredit yang
                                    Diusulkan</td>
                                <td class="mpk-header-bg text-xs py-1 text-center" style="width: 30%;">Rekomendasi Maks.
                                    Pencairan</td>
                            </tr>

                            <!-- Realisasi BPR -->
                            <tr class="font-bold bg-amber-50">
                                <td colspan="3" class="py-1 pl-2">Realisasi Kredit / Pembiayaan dari BPR</td>
                            </tr>

                            <!-- Plafond -->
                            <tr class="bg-green-50">
                                <td class="py-1 pl-4 font-bold">Plafond Realisasi</td>
                                <td class="py-1 text-right pr-2 font-bold">Rp
                                    {{ number_format($loanAmount, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2 font-bold">Rp
                                    {{ number_format($maxLoanLimit, 0, ',', '.') }}
                                </td>
                            </tr>

                            <!-- Beban Realisasi -->
                            <tr>
                                <td class="py-1 pl-4 font-bold">Beban Realisasi</td>
                                <td class="py-1 text-right pr-2 font-bold">Rp
                                    {{ number_format($loanTotalCost, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2 font-bold">Rp
                                    {{ number_format($rekTotalCost, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr>
                                <td class="py-1 pl-8">Beban Provisi ({{ $provisionRate }}%)</td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($loanProvisionCost, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($rekProvision, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="py-1 pl-8">Beban Administrasi ({{ $adminRate }}%)</td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($loanAdminCost, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2">Rp {{ number_format($rekAdmin, 0, ',', '.') }}</td>
                            </tr>
                            @if (($loanStampDuty ?? 0) > 0 || ($rekStamp ?? 0) > 0)
                                <tr>
                                    <td class="py-1 pl-8">Biaya Materai</td>
                                    <td class="py-1 text-right pr-2">
                                        {{ ($loanStampDuty ?? 0) > 0 ? 'Rp ' . number_format($loanStampDuty, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-1 text-right pr-2">
                                        {{ ($rekStamp ?? 0) > 0 ? 'Rp ' . number_format($rekStamp, 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td class="py-1 pl-8">Biaya Notaris</td>
                                <td class="py-1 text-right pr-2">
                                    {{ ($loanNotary ?? 0) > 0 ? 'Rp ' . number_format($loanNotary, 0, ',', '.') : 'Sesuai Tarif Notaris' }}
                                </td>
                                <td class="py-1 text-right pr-2">
                                    {{ ($rekNotary ?? 0) > 0 ? 'Rp ' . number_format($rekNotary, 0, ',', '.') : 'Sesuai Tarif Notaris' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="py-1 pl-8">Biaya Asuransi</td>
                                <td class="py-1 text-right pr-2">
                                    {{ ($loanInsurance ?? 0) > 0 ? 'Rp ' . number_format($loanInsurance, 0, ',', '.') : 'Sesuai Tarif Asuransi' }}
                                </td>
                                <td class="py-1 text-right pr-2">
                                    {{ ($rekInsurance ?? 0) > 0 ? 'Rp ' . number_format($rekInsurance, 0, ',', '.') : 'Sesuai Tarif Asuransi' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="py-1 pl-8">Biaya Lainnya</td>
                                <td class="py-1 text-right pr-2">
                                    {{ ($loanOtherCost ?? 0) > 0 ? 'Rp ' . number_format($loanOtherCost, 0, ',', '.') : 'Tidak Ada' }}
                                </td>
                                <td class="py-1 text-right pr-2">
                                    {{ ($rekOther ?? 0) > 0 ? 'Rp ' . number_format($rekOther, 0, ',', '.') : 'Tidak Ada' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="py-1 pl-4 font-bold">Tenor (Bulan)</td>
                                <td colspan="2" class="py-1 text-center font-bold">{{ $tenor }} Bulan</td>
                            </tr>
                            <tr class="font-bold bg-slate-100 border-t border-slate-300">
                                <td class="py-1 pl-4 font-bold">Total Pencairan Bersih</td>
                                <td class="py-1 text-right pr-2 font-bold">
                                    Rp {{ number_format($loanAmount - $loanTotalCost, 0, ',', '.') }}
                                </td>
                                <td class="py-1 text-right pr-2 font-bold">
                                    Rp {{ number_format($maxLoanLimit - $rekTotalCost, 0, ',', '.') }}
                                </td>
                            </tr>
                        </table>

                        <!-- Rasio Keuangan -->
                        @php
                            // Calculate Ratios (preferring stored Stage 3 Cashflow & Stage 4 Neraca ratios)
                            $totalAssetsPrint = (float) ($evaluation->balanceSheet?->total_assets ?? ($totalAssetNeraca ?? 0));
                            if ($totalAssetsPrint <= 0 && isset($evaluation->customAssets)) {
                                foreach ($evaluation->customAssets as $asset) {
                                    $totalAssetsPrint += floatval(preg_replace('/[^0-9]/', '', $asset->estimated_price) ?: 0);
                                }
                            }

                            $totalExtLoansPrint = 0;
                            $extInstallmentsPrint = 0;
                            if (isset($evaluation->externalLoans)) {
                                foreach ($evaluation->externalLoans as $loanExt) {
                                    $totalExtLoansPrint += floatval($loanExt->outstanding_balance ?? 0);
                                    $extInstallmentsPrint += floatval($loanExt->installment_amount ?? 0);
                                }
                            }

                            $installmentTotPrint = (float) ($evaluation->cashflow?->installment_proposed_total ?? $evaluation->installment_proposed_total ?? 0);
                            $netCashFlowPrint = (float) ($evaluation->cashflow?->net_cash_flow_before ?? $evaluation->net_cash_flow_before ?? 0);
                            $bankInstPrint = (float) ($evaluation->other_bank_installments_before ?? 0);

                            if ($evaluation->cashflow && $evaluation->cashflow->dsr !== null) {
                                $dsrRatioPrint = (float) $evaluation->cashflow->dsr;
                            } else {
                                $dsrRatioPrint = $netCashFlowPrint > 0 ? ((($installmentTotPrint + $bankInstPrint) / $netCashFlowPrint) * 100) : 0;
                            }

                            if (!$evaluation->isWirausaha()) {
                                $darRatioPrint = 0;
                            } elseif ($evaluation->balanceSheet && $evaluation->balanceSheet->dar !== null) {
                                $darRatioPrint = (float) $evaluation->balanceSheet->dar;
                            } else {
                                $darRatioPrint = $totalAssetsPrint > 0 ? (($totalExtLoansPrint / $totalAssetsPrint) * 100) : 0;
                            }

                            $totalEquityPrint = (float) ($evaluation->balanceSheet?->modal_usaha ?? $evaluation->modal_usaha ?? 0);
                            if (!$evaluation->isWirausaha()) {
                                $derRatioPrint = 0;
                            } elseif ($evaluation->balanceSheet && $evaluation->balanceSheet->der !== null) {
                                $derRatioPrint = (float) $evaluation->balanceSheet->der;
                            } else {
                                $derRatioPrint = $totalEquityPrint > 0 ? (($totalExtLoansPrint / $totalEquityPrint) * 100) : 0;
                            }

                            $totalIncomePrint = (float) ($evaluation->cashflow?->cash_in_total_before ?? $evaluation->cash_in_total_before ?? 0);
                            $dtiRatioPrint = $totalIncomePrint > 0 ? (($extInstallmentsPrint / $totalIncomePrint) * 100) : 0;
                            $rpcRatioPrint = (float) ($evaluation->cashflow?->rpc_ratio ?? $evaluation->rpc_ratio ?? 70);
                        @endphp

                        <table class="mpk-table text-[9px] mb-0 mt-3">
                            <tr>
                                <td class="mpk-header-bg text-xs py-1 text-center font-bold" colspan="5">Rasio Keuangan
                                </td>
                            </tr>
                            <tr class="font-bold bg-gray-100 text-center">
                                <td class="py-1.5" style="width: 20%;">DSR</td>
                                <td class="py-1.5" style="width: 20%;">DAR
                                    {{ !$evaluation->isWirausaha() ? '(N/A)' : '' }}
                                </td>
                                <td class="py-1.5" style="width: 20%;">DER
                                    {{ !$evaluation->isWirausaha() ? '(N/A)' : '' }}
                                </td>
                                <td class="py-1.5" style="width: 20%;">DTI</td>
                                <td class="py-1.5" style="width: 20%;">RCP</td>
                            </tr>
                            <tr class="text-center font-bold text-[10px]">
                                <td
                                    class="py-2 {{ $dsrRatioPrint > 50 ? 'text-red-600' : ($dsrRatioPrint > 35 ? 'text-yellow-600' : 'text-green-600') }}">
                                    {{ number_format($dsrRatioPrint, 2, ',', '.') }}%
                                </td>
                                <td
                                    class="py-2 {{ !$evaluation->isWirausaha() ? 'text-gray-400' : ($darRatioPrint < 50 ? 'text-green-600' : 'text-yellow-600') }}">
                                    {{ !$evaluation->isWirausaha() ? '-' : number_format($darRatioPrint, 2, ',', '.') . '%' }}
                                </td>
                                <td
                                    class="py-2 {{ !$evaluation->isWirausaha() ? 'text-gray-400' : ($derRatioPrint < 100 ? 'text-green-600' : ($derRatioPrint < 200 ? 'text-yellow-600' : 'text-red-600')) }}">
                                    {{ !$evaluation->isWirausaha() ? '-' : number_format($derRatioPrint, 2, ',', '.') . '%' }}
                                </td>
                                <td
                                    class="py-2 {{ $dtiRatioPrint > 50 ? 'text-red-600' : ($dtiRatioPrint > 40 ? 'text-yellow-600' : 'text-green-600') }}">
                                    {{ number_format($dtiRatioPrint, 2, ',', '.') }}%
                                </td>
                                <td class="py-2 text-blue-600">{{ number_format($rpcRatioPrint, 2, ',', '.') }}%</td>
                            </tr>
                        </table>

                        <!-- Analisis Kredit Skoring -->
                        @php
                            // Assign sub-item variables for display (fallback to auto-calculated scores if scoring stage not yet saved)
                            $charBureau = (int) ($evaluation->char_credit_bureau ?? 0);
                            $charInfo = (int) ($evaluation->char_info_consistency ?? 0);
                            $charRel = (int) ($evaluation->char_relationship ?? 0);
                            $charStab = (int) ($evaluation->char_stability ?? 0);
                            $charRep = (int) ($evaluation->char_reputation ?? 0);

                            $capRpc = (int) ($evaluation->cap_rpc ?? 0);
                            $capLama = (int) ($evaluation->cap_lama_usaha ?? 0);
                            $capUsia = (int) ($evaluation->cap_usia ?? 0);
                            $capPeng = (int) ($evaluation->cap_pengelolaan ?? 0);

                            $capitalDar = (int) ($scoringResult['capital']['dar_score'] ?? $evaluation->capital_dar ?? 0);
                            $capitalDer = (int) ($scoringResult['capital']['der_score'] ?? $evaluation->capital_der ?? 0);

                            $condLokasi = (int) ($evaluation->cond_lokasi ?? 0);
                            $condProfit = (int) ($evaluation->cond_profit ?? 0);
                            $condDscr = (int) ($evaluation->cond_dscr ?? 0);

                            $colKep = (int) ($evaluation->col_kepemilikan ?? 0);
                            $colPer = (int) ($evaluation->col_peruntukan ?? 0);
                            $colJalan = (int) ($evaluation->col_lebar_jalan ?? 0);
                            $colCov = (int) ($evaluation->col_coverage ?? 0);
                            $colMark = (int) ($evaluation->col_marketable ?? 0);

                            // Sync from V2 scenario answers or auto scores if legacy fields in DB are 0
                            $scAnswers = $scoringResult['answers'] ?? [];
                            $stageAuto = new \App\Livewire\EvaluationsV2\Stages\ScoringStage();
                            $stageAuto->evaluation = $evaluation;
                            $autoScores = $stageAuto->computeAutoScores();

                            if ($charBureau <= 0)
                                $charBureau = $scAnswers['CH1'] ?? $autoScores['char_credit_bureau'] ?? 0;
                            if ($charInfo <= 0)
                                $charInfo = $scAnswers['CH2'] ?? 0;
                            if ($charRel <= 0)
                                $charRel = $autoScores['char_relationship'] ?? ($scAnswers['CH3'] ? min(2, (int) $scAnswers['CH3']) : 0);
                            if ($charStab <= 0)
                                $charStab = $scAnswers['CH4'] ?? 0;
                            if ($charRep <= 0)
                                $charRep = $scAnswers['CH5'] ?? 0;

                            if ($capRpc <= 0)
                                $capRpc = $scAnswers['CP1'] ?? $autoScores['cap_rpc'] ?? 0;
                            if ($capLama <= 0)
                                $capLama = $scAnswers['WR1'] ?? $scAnswers['KR1'] ?? $scAnswers['MS1'] ?? $autoScores['cap_lama_usaha'] ?? 0;
                            if ($capUsia <= 0)
                                $capUsia = $scAnswers['CP2'] ?? $autoScores['cap_usia'] ?? 0;
                            if ($capPeng <= 0)
                                $capPeng = $scAnswers['WR2'] ?? $scAnswers['KR2'] ?? $scAnswers['MS2'] ?? 0;

                            if (($scoringResult['capital']['applicable'] ?? true) === false) {
                                $capitalDar = null;
                                $capitalDer = null;
                            } else {
                                if ($capitalDar <= 0)
                                    $capitalDar = $autoScores['capital_dar'] ?? 0;
                                if ($capitalDer <= 0)
                                    $capitalDer = $autoScores['capital_der'] ?? 0;
                            }

                            if ($condLokasi <= 0)
                                $condLokasi = $scAnswers['CO1'] ?? $autoScores['cond_lokasi'] ?? 0;
                            if ($condProfit <= 0)
                                $condProfit = $scAnswers['CO2'] ?? $autoScores['cond_profit'] ?? 0;
                            if ($condDscr <= 0)
                                $condDscr = $autoScores['cond_dscr'] ?? 0;

                            if ($colKep <= 0)
                                $colKep = $scAnswers['CL2'] ?? $autoScores['col_kepemilikan'] ?? 0;
                            if ($colPer <= 0)
                                $colPer = $scAnswers['SH2'] ?? $autoScores['col_peruntukan'] ?? 0;
                            if ($colJalan <= 0)
                                $colJalan = $scAnswers['SH3'] ?? $autoScores['col_lebar_jalan'] ?? 0;
                            if ($colCov <= 0)
                                $colCov = $scAnswers['CL1'] ?? $autoScores['col_coverage'] ?? 0;
                            if ($colMark <= 0)
                                $colMark = $scAnswers['CL3'] ?? 0;

                            // Load totals/scales/status directly from backend ScenarioScoringService
                            $charNilai = $scoringResult['character']['nilai'];
                            $charSkala = $scoringResult['character']['skala'];
                            $charTotal100 = $scoringResult['character']['total100'];
                            $charStatus = $scoringResult['character']['status'];

                            $capNilai = $scoringResult['capacity']['nilai'];
                            $capSkala = $scoringResult['capacity']['skala'];
                            $capTotal100 = $scoringResult['capacity']['total100'];
                            $capStatus = $scoringResult['capacity']['status'];

                            $capitalNilai = $scoringResult['capital']['nilai'];
                            $capitalSkala = $scoringResult['capital']['skala'];
                            $capitalTotal100 = $scoringResult['capital']['total100'];
                            $capitalStatus = $scoringResult['capital']['status'];

                            $condNilai = $scoringResult['condition']['nilai'];
                            $condSkala = $scoringResult['condition']['skala'];
                            $condTotal100 = $scoringResult['condition']['total100'];
                            $condStatus = $scoringResult['condition']['status'];

                            $colNilai = $scoringResult['collateral']['nilai'];
                            $colSkala = $scoringResult['collateral']['skala'];
                            $colTotal100 = $scoringResult['collateral']['total100'];
                            $colStatus = $scoringResult['collateral']['status'];

                            $printFinalScore = $scoringResult['final_score'];
                            $kelayakan = $scoringResult['kelayakan'];
                            $questionsConfigPrint = config('scoring_v2.questions', []);

                            // Aspect notes from scores relation or legacy fields
                            $scoresByComponent = $evaluation->relationLoaded('scores')
                                ? $evaluation->scores->keyBy('component')
                                : $evaluation->scores()->get()->keyBy('component');

                            $aspectNotes = [
                                'character' => trim((string) ($scoresByComponent['character']->notes ?? $evaluation->character_notes ?? '')),
                                'capacity' => trim((string) ($scoresByComponent['capacity']->notes ?? $evaluation->capacity_notes ?? '')),
                                'capital' => trim((string) ($scoresByComponent['capital']->notes ?? $evaluation->capital_notes ?? '')),
                                'condition' => trim((string) ($scoresByComponent['condition']->notes ?? $evaluation->condition_notes ?? '')),
                                'collateral' => trim((string) ($scoresByComponent['collateral']->notes ?? $evaluation->collateral_notes ?? '')),
                            ];

                            $formatV2ItemKeterangan = function (string $code, array $item) use ($questionsConfigPrint, $evaluation) {
                                $score = (int) ($item['score'] ?? 0);
                                $metric = trim((string) ($item['metric'] ?? ''));
                                $optRaw = $questionsConfigPrint[$code]['options'][$score] ?? '';
                                $optClean = trim((string) preg_replace('/^[1-5]\s*—\s*/u', '', (string) $optRaw));

                                if ($score <= 0) {
                                    return $metric !== '' ? $metric : 'Belum Dinilai / Belum Terdata (Skor 0)';
                                }

                                $parts = [];
                                if ($optClean !== '') {
                                    $parts[] = $optClean;
                                }
                                if ($metric !== '' && !str_contains(strtolower($optClean), strtolower($metric))) {
                                    $parts[] = $metric;
                                }
                                if ($code === 'CH3' && $evaluation->old_loan_amount) {
                                    $parts[] = 'Pinjaman Sebelumnya: Rp ' . number_format((float) $evaluation->old_loan_amount, 0, ',', '.')
                                        . ', Tenor: ' . ($evaluation->old_loan_term_months ?? '-') . ' Bln'
                                        . ', Bunga: ' . ($evaluation->old_loan_interest_rate ?? '-') . '%';
                                }

                                return !empty($parts) ? implode(' — ', $parts) : '-';
                            };
                        @endphp

                        <h2 class="font-bold text-lg mb-2 mt-6">{{ $letterPenilaian }}. Hasil Penilaian dan Aspek
                            Analisis Kredit</h2>

                        @if(!empty($scoringResult['profile']['label']))
                            <div class="text-[10px] font-bold text-gray-700 mb-1">
                                Skenario Scoring: {{ $scoringResult['profile']['label'] }}
                                @if(!empty($scoringResult['has_bonus']))
                                    <span class="text-green-700 ml-2 font-black">(+0.20 Bonus Dual Income)</span>
                                @endif
                            </div>
                        @endif
                        @if(!empty($scoringResult['has_knockout']))
                            <div class="p-1.5 mb-2 bg-amber-50 border border-amber-300 text-amber-900 text-[9px] font-bold">
                                ⚠️ PERHATIAN / CATATAN KHUSUS (KNOCK-OUT TERDETEKSI):
                                @foreach($scoringResult['knockouts'] ?? [] as $ko)
                                    {{ $ko['name'] }} ({{ $ko['reason'] }});
                                @endforeach
                            </div>
                        @endif

                        <table class="mpk-table text-[9px] mb-0">
                            <tr>
                                <td class="mpk-header-bg text-xs py-1 text-center" style="width: 5%;">#</td>
                                <td class="mpk-header-bg text-xs py-1" style="width: 35%;">Indikator Penilaian</td>
                                <td class="mpk-header-bg text-xs py-1 text-center" style="width: 10%;">Bobot</td>
                                <td class="mpk-header-bg text-xs py-1 text-center" style="width: 10%;">Nilai</td>
                                <td class="mpk-header-bg text-xs py-1 text-center" style="width: 10%;">Skala</td>
                                <td class="mpk-header-bg text-xs py-1" style="width: 30%;">Keterangan</td>
                            </tr>

                            <!-- 1. Character -->
                            <tr class="bg-gray-100 font-bold">
                                <td class="py-1 text-center">1</td>
                                <td class="py-1 pl-2" colspan="5">Character (Watak)</td>
                            </tr>
                            @if(!empty($scoringResult['character']['items']))
                                @php
                                    $charItems = $scoringResult['character']['items'];
                                    $charWeightSum = collect($charItems)->sum('weight') ?: 100;
                                    $cIdx = 1;
                                @endphp
                                @foreach($charItems as $cCode => $cItem)
                                    @php
                                        $normWeight = ($cItem['weight'] / $charWeightSum) * 100;
                                        $itemPoints = (float) ($cItem['points'] ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="py-1 text-center text-gray-400">1.{{ $cIdx++ }}</td>
                                        <td class="py-1 pl-4">{{ $cItem['label'] }}</td>
                                        <td class="py-1 text-center">
                                            {{ rtrim(rtrim(number_format($normWeight, 1, ',', '.'), '0'), ',') }}%
                                        </td>
                                        <td class="py-1 text-center">{{ $cItem['score'] }}</td>
                                        <td class="py-1 text-center">{{ number_format($itemPoints, 2) }}</td>
                                        <td class="py-1 pl-2 text-gray-600">{{ $formatV2ItemKeterangan($cCode, $cItem) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="py-1 text-center text-gray-400">1.1</td>
                                    <td class="py-1 pl-4">SLIK</td>
                                    <td class="py-1 text-center">25%</td>
                                    <td class="py-1 text-center">{{ $charBureau }}</td>
                                    <td class="py-1 text-center">{{ number_format($charBureau / 5 * 25 / 100 * 5, 1) }}</td>
                                    <td class="py-1 pl-2 text-gray-600">-</td>
                                </tr>
                            @endif
                            <tr class="font-bold" style="background-color: #eef2ff;">
                                <td class="py-1" colspan="2"><em class="pl-4">Nilai Character (Watak)</em></td>
                                <td class="py-1 text-center font-bold">
                                    {{ $scoringResult['character']['max_points'] ?? 100 }} Poin
                                    ({{ $scoringResult['character']['weight'] ?? 20 }}%)
                                </td>
                                <td class="py-1 text-center">{{ number_format($charNilai, 1) }}<br><em
                                        class="text-[7px]">{{ $charStatus }}</em></td>
                                <td class="py-1 text-center">{{ number_format($charSkala, 2) }}</td>
                                <td class="py-1"></td>
                            </tr>
                            @if(!empty($aspectNotes['character']))
                                <tr class="bg-amber-50/40 text-[8px]">
                                    <td class="py-1 text-center text-amber-700 font-semibold italic">Catatan</td>
                                    <td class="py-1 pl-4 text-gray-700 italic" colspan="5">
                                        <strong class="text-gray-900 not-italic">Catatan / Analisis Aspek Karakter:</strong>
                                        {{ $aspectNotes['character'] }}
                                    </td>
                                </tr>
                            @endif

                            <!-- 2. Capacity -->
                            <tr class="bg-gray-100 font-bold">
                                <td class="py-1 text-center">2</td>
                                <td class="py-1 pl-2" colspan="5">Capacity (Kemampuan)</td>
                            </tr>
                            @if(!empty($scoringResult['capacity']['items']))
                                @php
                                    $capItems = $scoringResult['capacity']['items'];
                                    $capWeightSum = collect($capItems)->sum('weight') ?: 100;
                                    $cpIdx = 1;
                                @endphp
                                @foreach($capItems as $cpCode => $cpItem)
                                    @php
                                        $normWeight = ($cpItem['weight'] / $capWeightSum) * 100;
                                        $itemPoints = (float) ($cpItem['points'] ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="py-1 text-center text-gray-400">2.{{ $cpIdx++ }}</td>
                                        <td class="py-1 pl-4">{{ $cpItem['label'] }}</td>
                                        <td class="py-1 text-center">
                                            {{ rtrim(rtrim(number_format($normWeight, 1, ',', '.'), '0'), ',') }}%
                                        </td>
                                        <td class="py-1 text-center">{{ $cpItem['score'] }}</td>
                                        <td class="py-1 text-center">{{ number_format($itemPoints, 2) }}</td>
                                        <td class="py-1 pl-2 text-gray-600">{{ $formatV2ItemKeterangan($cpCode, $cpItem) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="py-1 text-center text-gray-400">2.1</td>
                                    <td class="py-1 pl-4">Repayment Capacity (RPC)</td>
                                    <td class="py-1 text-center">40%</td>
                                    <td class="py-1 text-center">{{ $capRpc }}</td>
                                    <td class="py-1 text-center">{{ number_format($capRpc / 5 * 40 / 100 * 5, 1) }}</td>
                                    <td class="py-1 pl-2 text-gray-600">DSR:
                                        {{ number_format($dsrRatioPrint, 2, ',', '.') }}%
                                    </td>
                                </tr>
                            @endif
                            <tr class="font-bold" style="background-color: #ecfdf5;">
                                <td class="py-1" colspan="2"><em class="pl-4">Nilai Capacity (Kemampuan)</em></td>
                                <td class="py-1 text-center font-bold">
                                    {{ $scoringResult['capacity']['max_points'] ?? 150 }} Poin
                                    ({{ $scoringResult['capacity']['weight'] ?? 30 }}%)
                                </td>
                                <td class="py-1 text-center">{{ number_format($capNilai, 1) }}<br><em
                                        class="text-[7px]">{{ $capStatus }}</em></td>
                                <td class="py-1 text-center">{{ number_format($capSkala, 2) }}</td>
                                <td class="py-1"></td>
                            </tr>
                            @if(!empty($aspectNotes['capacity']))
                                <tr class="bg-amber-50/40 text-[8px]">
                                    <td class="py-1 text-center text-amber-700 font-semibold italic">Catatan</td>
                                    <td class="py-1 pl-4 text-gray-700 italic" colspan="5">
                                        <strong class="text-gray-900 not-italic">Catatan / Analisis Aspek
                                            Kapasitas:</strong> {{ $aspectNotes['capacity'] }}
                                    </td>
                                </tr>
                            @endif

                            <!-- 3. Capital (Modal) -->
                            <tr class="bg-gray-100 font-bold">
                                <td class="py-1 text-center">3</td>
                                <td class="py-1 pl-2" colspan="5">Capital (Modal)</td>
                            </tr>
                            @if(!empty($scoringResult['capital']['items']))
                                @php
                                    $capitalItems = $scoringResult['capital']['items'];
                                    $capitalWeightSum = collect($capitalItems)->sum('weight') ?: 100;
                                    $caIdx = 1;
                                @endphp
                                @foreach($capitalItems as $caCode => $caItem)
                                    @php
                                        $normWeight = ($caItem['weight'] / $capitalWeightSum) * 100;
                                        $itemPoints = (float) ($caItem['points'] ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="py-1 text-center text-gray-400">3.{{ $caIdx++ }}</td>
                                        <td class="py-1 pl-4">{{ $caItem['label'] }}</td>
                                        <td class="py-1 text-center">
                                            {{ rtrim(rtrim(number_format($normWeight, 1, ',', '.'), '0'), ',') }}%
                                        </td>
                                        <td class="py-1 text-center">{{ $caItem['score'] }}</td>
                                        <td class="py-1 text-center">{{ number_format($itemPoints, 2) }}</td>
                                        <td class="py-1 pl-2 text-gray-600">{{ $formatV2ItemKeterangan($caCode, $caItem) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="font-bold" style="background-color: #eff6ff;">
                                    <td class="py-1" colspan="2"><em class="pl-4">Nilai Capital (Modal)</em></td>
                                    <td class="py-1 text-center font-bold">
                                        {{ $scoringResult['capital']['max_points'] ?? 100 }} Poin
                                        ({{ $scoringResult['capital']['weight'] ?? 20 }}%)
                                    </td>
                                    <td class="py-1 text-center">{{ number_format($capitalNilai ?? 0, 1) }}<br><em
                                            class="text-[7px]">{{ $capitalStatus }}</em></td>
                                    <td class="py-1 text-center">{{ number_format($capitalSkala ?? 0, 2) }}</td>
                                    <td class="py-1"></td>
                                </tr>
                            @elseif(($scoringResult['capital']['applicable'] ?? true) === false)
                                <tr>
                                    <td class="py-1.5 text-center text-gray-400 italic text-[8px]">-</td>
                                    <td class="py-1.5 pl-4 italic text-gray-600 bg-gray-50/60" colspan="5">
                                        Aspek permodalan (DAR/DER Neraca) <strong>tidak berlaku</strong> untuk debitur
                                        berpenghasilan tetap tanpa kegiatan usaha. Analisis kelayakan difokuskan pada
                                        Kapasitas (RPC/DSR, riwayat kerja) dan Agunan.
                                    </td>
                                </tr>
                                <tr class="font-bold" style="background-color: #eff6ff;">
                                    <td class="py-1" colspan="2"><em class="pl-4">Nilai Capital (Modal)</em></td>
                                    <td class="py-1 text-center font-bold">0% (N/A)</td>
                                    <td class="py-1 text-center text-gray-500 font-normal italic">-<br><em
                                            class="text-[7px]">Tidak Berlaku</em></td>
                                    <td class="py-1 text-center text-gray-500 font-normal italic">-</td>
                                    <td class="py-1 pl-2 text-[8px] font-normal italic text-gray-500">
                                        Tidak diperhitungkan dalam skenario Karyawan (Bobot dialokasikan ke Kapasitas
                                        {{ $scoringResult['capacity']['weight'] ?? 45 }}% &amp; Agunan
                                        {{ $scoringResult['collateral']['weight'] ?? 15 }}%)
                                    </td>
                                </tr>
                            @else
                                <tr>
                                    <td class="py-1 text-center text-gray-400">3.1</td>
                                    <td class="py-1 pl-4">
                                        Rasio hutang dibandingkan aset (DAR Neraca)
                                    </td>
                                    <td class="py-1 text-center">40%</td>
                                    <td class="py-1 text-center">{{ $capitalDar }}</td>
                                    <td class="py-1 text-center">{{ number_format($capitalDar / 5 * 40 / 100 * 5, 2) }}</td>
                                    <td class="py-1 pl-2 text-gray-600">
                                        @php
                                            $darLabel = match ($capitalDar) {
                                                5 => 'Sangat Sehat (≤ 20%)',
                                                4 => 'Sehat (20,1% - 30%)',
                                                3 => 'Cukup (30,1% - 40%)',
                                                2 => 'Kurang Baik (40,1% - 50%)',
                                                1 => 'Tinggi (> 50%)',
                                                default => 'Belum Terdata',
                                            };
                                        @endphp
                                        DAR:
                                        {{ $evaluation->balanceSheet?->dar !== null ? number_format((float) $evaluation->balanceSheet->dar, 2, ',', '.') . '% — ' . $darLabel : 'Belum Terdata' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-1 text-center text-gray-400">3.2</td>
                                    <td class="py-1 pl-4">
                                        Rasio hutang dibandingkan modal (DER Neraca)
                                    </td>
                                    <td class="py-1 text-center">60%</td>
                                    <td class="py-1 text-center">{{ $capitalDer }}</td>
                                    <td class="py-1 text-center">{{ number_format($capitalDer / 5 * 60 / 100 * 5, 2) }}</td>
                                    <td class="py-1 pl-2 text-gray-600">
                                        @php
                                            $derLabel = match ($capitalDer) {
                                                5 => 'Sangat Sehat (≤ 100%)',
                                                4 => 'Sehat (100,1% - 150%)',
                                                3 => 'Cukup (150,1% - 200%)',
                                                2 => 'Kurang Baik (200,1% - 250%)',
                                                1 => 'Tinggi (> 250%)',
                                                default => 'Belum Terdata',
                                            };
                                        @endphp
                                        DER:
                                        {{ $evaluation->balanceSheet?->der !== null ? number_format((float) $evaluation->balanceSheet->der, 2, ',', '.') . '% — ' . $derLabel : 'Belum Terdata' }}
                                    </td>
                                </tr>
                                <tr class="font-bold" style="background-color: #eff6ff;">
                                    <td class="py-1" colspan="2"><em class="pl-4">Nilai Capital (Modal)</em></td>
                                    <td class="py-1 text-center font-bold">
                                        {{ ($scoringResult['capital']['weight'] ?? 0) > 0 ? $scoringResult['capital']['weight'] . '%' : '0% (Info)' }}
                                    </td>
                                    <td class="py-1 text-center">{{ number_format($capitalNilai ?? 0, 1) }}<br><em
                                            class="text-[7px]">{{ $capitalStatus }}</em></td>
                                    <td class="py-1 text-center">{{ number_format($capitalSkala ?? 0, 2) }}</td>
                                    <td class="py-1 pl-2 text-[8px] font-normal italic text-gray-500">
                                        @if(($scoringResult['capital']['weight'] ?? 0) == 0)
                                            Indikator rasio neraca (Bobot skenario dialokasikan ke Kapasitas
                                            {{ $scoringResult['capacity']['weight'] ?? 40 }}% &amp; Agunan
                                            {{ $scoringResult['collateral']['weight'] ?? 20 }}%)
                                        @endif
                                    </td>
                                </tr>
                            @endif
                            @if(!empty($aspectNotes['capital']))
                                <tr class="bg-amber-50/40 text-[8px]">
                                    <td class="py-1 text-center text-amber-700 font-semibold italic">Catatan</td>
                                    <td class="py-1 pl-4 text-gray-700 italic" colspan="5">
                                        <strong class="text-gray-900 not-italic">Catatan / Analisis Aspek Modal:</strong>
                                        {{ $aspectNotes['capital'] }}
                                    </td>
                                </tr>
                            @endif

                            <!-- 4. Condition -->
                            <tr class="bg-gray-100 font-bold">
                                <td class="py-1 text-center">4</td>
                                <td class="py-1 pl-2" colspan="5">Condition of Economic (Prospek Usaha Debitur)</td>
                            </tr>
                            @if(!empty($scoringResult['condition']['items']))
                                @php
                                    $condItems = $scoringResult['condition']['items'];
                                    $condWeightSum = collect($condItems)->sum('weight') ?: 100;
                                    $coIdx = 1;
                                @endphp
                                @foreach($condItems as $coCode => $coItem)
                                    @php
                                        $normWeight = ($coItem['weight'] / $condWeightSum) * 100;
                                        $itemPoints = (float) ($coItem['points'] ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="py-1 text-center text-gray-400">4.{{ $coIdx++ }}</td>
                                        <td class="py-1 pl-4">{{ $coItem['label'] }}</td>
                                        <td class="py-1 text-center">
                                            {{ rtrim(rtrim(number_format($normWeight, 1, ',', '.'), '0'), ',') }}%
                                        </td>
                                        <td class="py-1 text-center">{{ $coItem['score'] }}</td>
                                        <td class="py-1 text-center">{{ number_format($itemPoints, 2) }}</td>
                                        <td class="py-1 pl-2 text-gray-600">{{ $formatV2ItemKeterangan($coCode, $coItem) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="py-1 text-center text-gray-400">4.1</td>
                                    <td class="py-1 pl-4">Lokasi Usaha &amp; Akses Monitoring Petugas (GPS)</td>
                                    <td class="py-1 text-center">50%</td>
                                    <td class="py-1 text-center">{{ $condLokasi }}</td>
                                    <td class="py-1 text-center">{{ number_format($condLokasi / 5 * 50 / 100 * 5, 2) }}</td>
                                    <td class="py-1 pl-2 text-gray-600">-</td>
                                </tr>
                            @endif
                            <tr class="font-bold" style="background-color: #faf5ff;">
                                <td class="py-1" colspan="2"><em class="pl-4">Nilai Condition of Economic (Prospek Usaha
                                        Debitur)</em></td>
                                <td class="py-1 text-center font-bold">
                                    {{ $scoringResult['condition']['max_points'] ?? 75 }} Poin
                                    ({{ $scoringResult['condition']['weight'] ?? 15 }}%)
                                </td>
                                <td class="py-1 text-center">{{ number_format($condNilai, 1) }}<br><em
                                        class="text-[7px]">{{ $condStatus }}</em></td>
                                <td class="py-1 text-center">{{ number_format($condSkala, 2) }}</td>
                                <td class="py-1"></td>
                            </tr>
                            @if(!empty($aspectNotes['condition']))
                                <tr class="bg-amber-50/40 text-[8px]">
                                    <td class="py-1 text-center text-amber-700 font-semibold italic">Catatan</td>
                                    <td class="py-1 pl-4 text-gray-700 italic" colspan="5">
                                        <strong class="text-gray-900 not-italic">Catatan / Analisis Aspek Kondisi
                                            Ekonomi:</strong> {{ $aspectNotes['condition'] }}
                                    </td>
                                </tr>
                            @endif

                            <!-- 5. Collateral -->
                            <tr class="bg-gray-100 font-bold">
                                <td class="py-1 text-center">5</td>
                                <td class="py-1 pl-2" colspan="5">Collateral (Agunan)</td>
                            </tr>
                            @if(!empty($scoringResult['collateral']['items']))
                                @php
                                    $colItems = $scoringResult['collateral']['items'];
                                    $colWeightSum = collect($colItems)->sum('weight') ?: 100;
                                    $clIdx = 1;
                                @endphp
                                @foreach($colItems as $clCode => $clItem)
                                    @php
                                        $normWeight = ($clItem['weight'] / $colWeightSum) * 100;
                                        $itemPoints = (float) ($clItem['points'] ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="py-1 text-center text-gray-400">5.{{ $clIdx++ }}</td>
                                        <td class="py-1 pl-4">{{ $clItem['label'] }}</td>
                                        <td class="py-1 text-center">
                                            {{ rtrim(rtrim(number_format($normWeight, 1, ',', '.'), '0'), ',') }}%
                                        </td>
                                        <td class="py-1 text-center">{{ $clItem['score'] }}</td>
                                        <td class="py-1 text-center">{{ number_format($itemPoints, 2) }}</td>
                                        <td class="py-1 pl-2 text-gray-600">{{ $formatV2ItemKeterangan($clCode, $clItem) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="py-1 text-center text-gray-400">5.1</td>
                                    <td class="py-1 pl-4">Nilai Agunan (Collateral Coverage)</td>
                                    <td class="py-1 text-center">30%</td>
                                    <td class="py-1 text-center">{{ $colCov }}</td>
                                    <td class="py-1 text-center">{{ number_format($colCov / 5 * 30 / 100 * 5, 1) }}</td>
                                    <td class="py-1 pl-2 text-gray-600">-</td>
                                </tr>
                            @endif
                            <tr class="font-bold" style="background-color: #fff7ed;">
                                <td class="py-1" colspan="2"><em class="pl-4">Nilai Collateral (Agunan)</em></td>
                                <td class="py-1 text-center font-bold">
                                    {{ $scoringResult['collateral']['max_points'] ?? 75 }} Poin
                                    ({{ $scoringResult['collateral']['weight'] ?? 15 }}%)
                                </td>
                                <td class="py-1 text-center">{{ number_format($colNilai, 1) }}<br><em
                                        class="text-[7px]">{{ $colStatus }}</em></td>
                                <td class="py-1 text-center">{{ number_format($colSkala, 2) }}</td>
                                <td class="py-1"></td>
                            </tr>
                            @if(!empty($aspectNotes['collateral']))
                                <tr class="bg-amber-50/40 text-[8px]">
                                    <td class="py-1 text-center text-amber-700 font-semibold italic">Catatan</td>
                                    <td class="py-1 pl-4 text-gray-700 italic" colspan="5">
                                        <strong class="text-gray-900 not-italic">Catatan / Analisis Aspek Agunan:</strong>
                                        {{ $aspectNotes['collateral'] }}
                                    </td>
                                </tr>
                            @endif

                            <!-- Kesimpulan Nilai -->
                            <tr class="font-bold" style="background-color: #fef3c7; border-top: 2px solid #9ca3af;">
                                <td class="py-1.5" colspan="3">
                                    <strong class="pl-2 text-[10px]">Kesimpulan Nilai Credit Scoring (5C)</strong>
                                    @if(isset($scoringResult['total_points']))
                                        <span class="block pl-2 text-[8px] font-normal text-gray-700">
                                            Total Poin: <strong>{{ number_format($scoringResult['total_points'], 1) }} /
                                                {{ $scoringResult['max_points'] ?? 500 }}</strong>
                                            ({{ number_format($scoringResult['percentage'] ?? 0, 2) }}%) —
                                            <strong>Grade {{ $scoringResult['final_grade'] ?? '-' }}
                                                ({{ $scoringResult['grade_info']['category'] ?? '-' }})</strong>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-1.5 text-center text-[11px]" colspan="2">
                                    {{ number_format($scoringResult['total_points'] ?? 0, 1) }} / {{ $scoringResult['max_points'] ?? 500 }}<br><strong
                                        class="text-[8px]">({{ (!empty($scoringResult['has_knockout']) && !empty($scoringResult['base_kelayakan']) && $scoringResult['base_kelayakan'] !== $kelayakan) ? 'Layak dengan Perhatian!' : $kelayakan }})</strong>
                                </td>
                                <td class="py-1.5 pl-2 text-[8px]">
                                    @if(!empty($scoringResult['policy_recommendation']['typical_decision']))
                                        {{ $scoringResult['policy_recommendation']['typical_decision'] }}
                                    @endif
                                </td>
                            </tr>
                        </table>

                        <!-- Rentang Skala Nilai Kelayakan (500-Point Risk Grade A-E) -->
                        <h4 class="font-bold text-[9px] mt-3 mb-1">Rentang Skala Nilai Kelayakan &amp; Risk Grade (500 Poin)</h4>
                        <table class="mpk-table text-[8px] mb-0" style="width: 360px;">
                            <tr style="background-color: #fde68a;">
                                <td class="py-0.5 text-center font-bold" style="width: 15%;">Grade</td>
                                <td class="py-0.5 font-bold" style="width: 35%;">Kelayakan</td>
                                <td class="py-0.5 font-bold" style="width: 25%;">Skor (%)</td>
                                <td class="py-0.5 font-bold" style="width: 25%;">Poin (500)</td>
                            </tr>
                            <tr>
                                <td class="py-0.5 text-center font-bold">A</td>
                                <td class="py-0.5" style="color: #15803d;">Sangat Layak (Excellent)</td>
                                <td class="py-0.5">85% s/d 100%</td>
                                <td class="py-0.5">425 – 500</td>
                            </tr>
                            <tr>
                                <td class="py-0.5 text-center font-bold">B</td>
                                <td class="py-0.5" style="color: #1d4ed8;">Layak (Good)</td>
                                <td class="py-0.5">70% s/d 84,99%</td>
                                <td class="py-0.5">350 – 424,99</td>
                            </tr>
                            <tr>
                                <td class="py-0.5 text-center font-bold">C</td>
                                <td class="py-0.5" style="color: #a16207;">Cukup Layak (Acceptable)</td>
                                <td class="py-0.5">55% s/d 69,99%</td>
                                <td class="py-0.5">275 – 349,99</td>
                            </tr>
                            <tr>
                                <td class="py-0.5 text-center font-bold">D</td>
                                <td class="py-0.5" style="color: #c2410c;">Layak dengan Perhatian! (Weak)</td>
                                <td class="py-0.5">40% s/d 54,99%</td>
                                <td class="py-0.5">200 – 274,99</td>
                            </tr>
                            <tr>
                                <td class="py-0.5 text-center font-bold">E</td>
                                <td class="py-0.5" style="color: #dc2626;">Tidak Layak (Poor)</td>
                                <td class="py-0.5">&lt; 40%</td>
                                <td class="py-0.5">&lt; 200</td>
                            </tr>
                        </table>


                        <!-- PAGE BREAK before Usulan -->
                        <div class="page-break"></div>

                        <!-- SECTION D: USULAN DAN PERSETUJUAN KREDIT -->
                        <h2 class="font-bold text-lg mb-2 mt-4">{{ $letterUsulan }}. USULAN KREDIT</h2>

                        @php
                            // Determine collateral type label and binding type
                            $collateralTypeLabel = '-';
                            $collateralBindingType = '-';
                            if (isset($evaluation->collaterals) && $evaluation->collaterals->count() > 0) {
                                $certCount = 0;
                                $bpkbCount = 0;

                                foreach ($evaluation->collaterals as $col) {
                                    if ($col->type === 'certificate') {
                                        $certCount++;
                                    } else {
                                        // Assuming non-certificate is vehicle/BPKB
                                        $bpkbCount++;
                                    }
                                }

                                $labels = [];
                                if ($certCount > 0) {
                                    $labels[] = ($certCount == 1 ? 'Sertifikat' : $certCount . ' Sertifikat');
                                    $collateralBindingType = 'APHT';
                                }
                                if ($bpkbCount > 0) {
                                    $labels[] = ($bpkbCount == 1 ? 'BPKB' : $bpkbCount . ' BPKB');
                                    if ($collateralBindingType === '-') {
                                        $collateralBindingType = 'Fidusia';
                                    } else {
                                        $collateralBindingType = 'APHT dan Fidusia';
                                    }
                                }

                                if (count($labels) > 0) {
                                    $collateralTypeLabel = implode(' dan ', $labels);
                                }

                                // Override with Gate G1 binding policy matrix if available
                                if (!empty($scoringResult['profile']['binding']['required_binding']) && $scoringResult['profile']['binding']['required_binding'] !== '-') {
                                    $collateralBindingType = $scoringResult['profile']['binding']['required_binding'];
                                }
                            }

                            // Proposed Limit based on rule
                            $proposedLimit = ($maxLoanLimit > $loanAmount) ? $loanAmount : $maxLoanLimit;

                            // Terbilang helper (pure PHP, no intl extension needed)
                            $terbilangAmount = '';
                            $amt = (int) ($proposedLimit ?? 0);
                            if ($amt > 0) {
                                $terbilangFn = function ($n) use (&$terbilangFn) {
                                    $words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
                                    if ($n < 12)
                                        return $words[$n];
                                    if ($n < 20)
                                        return $terbilangFn($n - 10) . ' Belas';
                                    if ($n < 100)
                                        return $terbilangFn(intdiv($n, 10)) . ' Puluh' . ($n % 10 ? ' ' . $terbilangFn($n % 10) : '');
                                    if ($n < 200)
                                        return 'Seratus' . ($n - 100 ? ' ' . $terbilangFn($n - 100) : '');
                                    if ($n < 1000)
                                        return $terbilangFn(intdiv($n, 100)) . ' Ratus' . ($n % 100 ? ' ' . $terbilangFn($n % 100) : '');
                                    if ($n < 2000)
                                        return 'Seribu' . ($n - 1000 ? ' ' . $terbilangFn($n - 1000) : '');
                                    if ($n < 1000000)
                                        return $terbilangFn(intdiv($n, 1000)) . ' Ribu' . ($n % 1000 ? ' ' . $terbilangFn($n % 1000) : '');
                                    if ($n < 1000000000)
                                        return $terbilangFn(intdiv($n, 1000000)) . ' Juta' . ($n % 1000000 ? ' ' . $terbilangFn($n % 1000000) : '');
                                    if ($n < 1000000000000)
                                        return $terbilangFn(intdiv($n, 1000000000)) . ' Miliar' . ($n % 1000000000 ? ' ' . $terbilangFn($n % 1000000000) : '');
                                    return $terbilangFn(intdiv($n, 1000000000000)) . ' Triliun' . ($n % 1000000000000 ? ' ' . $terbilangFn($n % 1000000000000) : '');
                                };
                                $terbilangAmount = $terbilangFn($amt) . ' Rupiah';
                            }

                            // Maturity date
                            $maturityDate = null;
                            if ($evaluation->evaluation_date && $evaluation->loan_term_months) {
                                $maturityDate = \Carbon\Carbon::parse($evaluation->evaluation_date)
                                    ->addMonths($evaluation->loan_term_months)
                                    ->translatedFormat('d-M-Y');
                            }
                            // Calculate new installment recommendation based on the proposed limit
                            $calcMonthlyInterest = round(($proposedLimit * ($interestRate / 100)) / 12);
                            if ($evaluation->loan_type === 'Pinjaman Musiman') {
                                $calcMonthlyPrincipal = 0;
                            } else {
                                $calcMonthlyPrincipal = round($proposedLimit / ($tenor > 0 ? $tenor : 1));
                            }
                            $calcMonthlyInstallment = round($calcMonthlyInterest + $calcMonthlyPrincipal);
                        @endphp

                        <p class="mt-1 text-[11px] text-justify">Berdasarkan data diatas, Permohonan Kredit atas Nama
                            <b>{{ $evaluation->customer->name ?? '-' }}</b> di Usulkan untuk dapat dipertimbangkan
                            dengan fasilitas sebagai berikut :
                        </p>

                        <table class="mpk-table text-[10px] mb-0 mt-2">
                            <tr>
                                <td class="pb-1 border-r-0" style="width:25%;">Usulan Pinjaman</td>
                                <td class="pb-1" style="width:25%;">: Rp
                                    {{ number_format($proposedLimit, 0, ',', '.') }}
                                </td>
                                <td class="pb-1 border-r-0 border-l border-gray-600 font-bold italic" colspan="2">
                                    {{ $terbilangAmount }}
                                </td>
                            </tr>
                            <tr>
                                <td class="pb-1 border-r-0">Tujuan Penggunaan</td>
                                <td class="pb-1">: {{ $evaluation->loan_purpose ?? '-' }}</td>
                                <td class="pb-1 border-r-0 border-l border-gray-600" style="width:25%;">Bunga</td>
                                <td class="pb-1 text-right" style="width:25%;">
                                    {{ number_format($evaluation->loan_interest_rate ?? 0, 2) }}% p.a.
                                </td>
                            </tr>
                            <tr>
                                <td class="pb-1 border-r-0">Jenis Kredit</td>
                                <td class="pb-1">: {{ $evaluation->loan_type ?? '-' }}</td>
                                <td class="pb-1 border-r-0 border-l border-gray-600">Denda Keterlambatan</td>
                                <td class="pb-1 text-right">0,001%</td>
                            </tr>
                            <tr>
                                <td class="pb-1 border-r-0">Angsuran Perbulan</td>
                                <td colspan="3" class="pb-1">: Rp
                                    {{ number_format($calcMonthlyInstallment, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr>
                                <td class="pb-1 border-r-0">Sektor Ekonomi</td>
                                <td class="pb-1">: {{ $evaluation->economic_sector ?? '-' }}
                                    ({{ $evaluation->economic_sector_code ?? '-' }})</td>
                                <td class="pb-1 border-r-0 border-l border-gray-600">Jenis Agunan</td>
                                <td class="pb-1">: {{ $collateralTypeLabel }}</td>
                            </tr>
                            <tr>
                                <td class="pb-1 border-r-0">Jangka Waktu</td>
                                <td class="pb-1">: {{ $evaluation->loan_term_months ?? '-' }} Bulan</td>
                                <td class="pb-1 border-r-0 border-l border-gray-600">Jatuh Tempo</td>
                                <td class="pb-1">: {{ $maturityDate ?? '-' }}</td>
                            </tr>
                            @if(str_contains(strtolower($evaluation->loan_type ?? ''), 'musiman'))
                                <tr>
                                    <td class="pb-1 border-r-0">Sumber Pelunasan Jatuh Tempo</td>
                                    <td class="pb-1" colspan="3">: {{ $evaluation->seasonal_loan_repayment_source ?? '-' }}
                                    </td>
                                </tr>
                            @endif
                        </table>

                        <!-- Pertimbangan -->
                        <p class="mt-3 text-[11px] text-justify">
                            Beberapa pertimbangan yang mendasari pengusulan permohonan kredit Atas Nama
                            <b>{{ $evaluation->customer->name ?? '-' }}</b>, dengan <b>Nomor KTP
                                {{ $evaluation->customer->identity_number ?? '-' }}</b>,
                            dengan Alamat {{ $evaluation->customer->address ?? '-' }}
                            @if($evaluation->customer->village), Desa/Kelurahan
                            {{ $evaluation->customer->village }}@endif
                            @if($evaluation->customer->district), Kecamatan {{ $evaluation->customer->district }}@endif
                            @if($evaluation->customer->regency), Kabupaten {{ $evaluation->customer->regency }}@endif
                            @if($evaluation->customer->province), Provinsi {{ $evaluation->customer->province }}@endif
                            @if($evaluation->customer->postal_code), Kodepos
                            {{ $evaluation->customer->postal_code }}@endif
                            adalah sebagai berikut :
                        </p>

                        <table class="mpk-table text-[10px] mb-0 mt-2">
                            <tr>
                                <td class="pb-1 border-r-0" style="width:20%;">Kelayakan</td>
                                <td class="pb-1" style="width:30%;">: {{ number_format($printFinalScore, 2) }}
                                    ({{ (!empty($scoringResult['has_knockout']) && !empty($scoringResult['base_kelayakan']) && $scoringResult['base_kelayakan'] !== $kelayakan) ? 'Layak dengan Perhatian!' : $kelayakan }})
                                </td>
                                <td class="pb-1 border-r-0 border-l border-gray-600" style="width:20%;">Kondisi Usaha
                                </td>
                                <td class="pb-1" style="width:30%;">: {{ $condStatus }}</td>
                            </tr>
                            <tr>
                                <td class="pb-1 border-r-0">Kemampuan Bayar</td>
                                <td class="pb-1">: Rp {{ number_format($rpcTotalBefore, 0, ',', '.') }} / Bulan
                                    ({{ $rpcTotalBefore < $calcMonthlyInstallment ? 'Tidak Memadai' : 'Memadai' }})
                                </td>
                                <td class="pb-1 border-r-0 border-l border-gray-600">Permodalan</td>
                                <td class="pb-1">: Modal Cukup Menunjang</td>
                            </tr>
                            <tr>
                                <td class="pb-1 border-r-0">Nilai Agunan</td>
                                @php
                                    $totalCollateralValue = isset($evaluation->collaterals) ? $evaluation->collaterals->sum('bank_value') : 0;
                                @endphp
                                <td class="pb-1">: Rp {{ number_format($totalCollateralValue, 0, ',', '.') }}
                                    ({{ $totalCollateralValue < $evaluation->loan_amount ? 'Tidak Mengcover' : 'Mengcover' }})
                                </td>
                                <td class="pb-1 border-r-0 border-l border-gray-600">Pengikatan</td>
                                <td class="pb-1">: {{ $collateralBindingType }}</td>
                            </tr>
                        </table>

                        <!-- Biaya -->
                        <table class="mpk-table text-[10px] mb-0 mt-3">
                            <tr>
                                <td class="mpk-subheader-bg font-bold py-1" style="width:50%;">Biaya di Potong BPR
                                    Puriseger Sentosa</td>
                                <td class="mpk-subheader-bg font-bold py-1 border-l border-gray-600" style="width:50%;">
                                    Biaya di Bebankan kepada debitur</td>
                            </tr>
                            <tr>
                                <td class="pb-1">Biaya Provisi
                                    <span class="float-right">: Rp
                                        {{ number_format($evaluation->loan_provision_cost ?? 0, 0, ',', '.') }}</span>
                                </td>
                                <td class="pb-1 border-l border-gray-600">Biaya Asuransi Jiwa
                                    <span class="float-right">: Sesuai Tarif Asuransi</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="pb-1">Biaya Administrasi
                                    <span class="float-right">: Rp
                                        {{ number_format($evaluation->loan_administration_cost ?? 0, 0, ',', '.') }}</span>
                                </td>
                                <td class="pb-1 border-l border-gray-600">Biaya Pengikatan dan Notaris
                                    <span class="float-right">: Sesuai Tarif Notaris</span>
                                </td>
                            </tr>
                        </table>

                        <!-- Customer & Guarantor Signature Table -->
                        <div class="mt-4" style="page-break-inside: avoid;">
                            <p class="font-bold text-[10px] mb-2">Nama Calon Debitur & Pasangan / Penjamin:</p>
                            @php
                                $signers = [];
                                // 1. Customer (Pemohon)
                                $signers[] = ['name' => $evaluation->customer->name ?? '-', 'role' => 'Pemohon'];
                                // 2. Spouse (if married)
                                if ($evaluation->customer->marital_status === 'Menikah' && $evaluation->customer->spouse_name) {
                                    $signers[] = ['name' => $evaluation->customer->spouse_name, 'role' => 'Suami / Istri'];
                                }
                                // 3. Guarantors (Penjamin)
                                if (isset($evaluation->guarantors) && $evaluation->guarantors->count() > 0) {
                                    foreach ($evaluation->guarantors as $guarantor) {
                                        $signers[] = ['name' => $guarantor->name, 'role' => 'Penjamin (' . ($guarantor->relationship ?? '-') . ')'];
                                    }
                                }
                            @endphp
                            <table class="mpk-table text-[9px] mb-0">
                                <tr>
                                    <td class="mpk-header-bg text-center font-bold py-1" style="width: 5%;">#</td>
                                    <td class="mpk-header-bg font-bold py-1" style="width: 55%;">Nama</td>
                                    <td class="mpk-header-bg font-bold py-1" style="width: 40%;">Sebagai</td>
                                </tr>
                                @foreach($signers as $idx => $signer)
                                    <tr>
                                        <td class="py-1 text-center">{{ $idx + 1 }}</td>
                                        <td class="py-1 pl-2 font-bold">{{ $signer['name'] }}</td>
                                        <td class="py-1 pl-2">{{ $signer['role'] }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>

                        <!-- AO Signature -->
                        <div class="mt-8 flex justify-center text-[10px]" style="page-break-inside: avoid;">
                            <div class="text-center">
                                <p class="mb-2 font-bold">Diajukan oleh</p>
                                <div
                                    style="width: 180px; height: 100px; #4b5563; display: flex; align-items: flex-start; justify-content: center; padding-top: 4px;">
                                    <span class="text-[9px] text-gray-500">Mojokerto,
                                        {{ \Carbon\Carbon::parse($evaluation->evaluation_date)->translatedFormat('d F Y') }}</span>
                                </div>
                                <p class="mt-2 font-bold">{{ $evaluation->user->name }}</p>
                                <p class="font-bold">Account Officer (AO)</p>
                            </div>
                        </div>

                        <!-- PAGE BREAK before Form Acceptance -->
                        <div class="page-break"></div>

                        <h2 class="font-bold text-lg mb-2 mt-4">{{ $letterTanggapan }}. Tanggapan dan Keputusan</h2>

                        <!-- Komite 1 (Kabag Kredit) -->
                        <div class="border border-gray-600 p-2 mb-2 h-[160px] relative text-[10px] w-full">
                            <p class="font-bold">Hasil Review dan Tanggapan Kepala Bagian Kredit:</p>
                            @if(in_array($evaluation->approval_status, ['approved', 'rejected']))
                                <div class="mt-1 text-[9px] text-justify max-w-[80%]">
                                    <span
                                        class="font-bold text-{{ $evaluation->approval_status === 'approved' ? 'green' : 'red' }}-600">
                                        {{ $evaluation->approval_status === 'approved' ? 'DISETUJUI' : 'DITOLAK' }}
                                    </span>
                                    @if($evaluation->approval_status === 'approved' && $evaluation->approved_amount)
                                        - Plafon: Rp {{ number_format($evaluation->approved_amount, 0, ',', '.') }},
                                        Tenor: {{ $evaluation->approved_tenor }} Bulan,
                                        Bunga: {{ $evaluation->approved_interest_rate }}%
                                    @endif
                                    <br>
                                    <span class="text-gray-700 italic">
                                        Catatan: {!! strip_tags($evaluation->approval_note) ?? '-' !!}
                                    </span>
                                </div>
                            @endif
                            <div class="absolute bottom-3 right-8 text-center" style="width: 160px;">
                                <div class="border-b border-dashed border-gray-500 mb-2 h-8"></div>
                                @if($evaluation->approvalUser)
                                    <p class="font-bold text-[10px]">{{ $evaluation->approvalUser->name }}</p>
                                @else
                                    <p class="text-[9px]"></p>
                                @endif
                                <p class="text-[9px] text-gray-600">Kepala Bagian Kredit</p>
                            </div>
                        </div>

                        <!-- Komite 2 -->
                        <div class="border border-gray-600 p-2 mb-2 h-[160px] relative text-[10px] w-full">
                            <p class="font-bold">Hasil Review dan Tanggapan Direktur:</p>
                            <div class="absolute bottom-3 right-8 text-center" style="width: 160px;">
                                <div class="border-b border-dashed border-gray-500 mb-2 h-8"></div>
                                <p class="text-[9px]">Direktur</p>
                            </div>
                        </div>

                        @if($proposedLimit > 100000000)
                            <!-- Komite 3 -->
                            <div class="border border-gray-600 p-2 mb-2 h-[160px] relative text-[10px] w-full">
                                <p class="font-bold">Hasil Review dan Tanggapan Komisaris:</p>
                                <div class="absolute bottom-3 right-8 text-center" style="width: 160px;">
                                    <div class="border-b border-dashed border-gray-500 mb-2 h-8"></div>
                                    <p class="text-[9px]">Komisaris</p>
                                </div>
                            </div>
                        @else

                        @endif

                        <h2 class="font-bold text-lg mb-2 mt-4">KEPUTUSAN KOMITE</h2>

                        <table class="mpk-table text-[10px] mb-0 w-full border border-black"
                            style="border-collapse: collapse;">
                            <thead>
                                <tr class="bg-gray-400">
                                    <th class="border border-black py-1 px-2 font-bold w-1/4">Komite Kredit</th>
                                    <th class="border border-black py-1 px-2 font-bold w-1/4">Komite I</th>
                                    <th class="border border-black py-1 px-2 font-bold w-1/4">Komite II</th>
                                    <th class="border border-black py-1 px-2 font-bold w-1/4"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="border border-black py-1 px-2">Tanggal Persetujuan</td>
                                    <td class="border border-black py-1 px-2 text-left text-[9px]">
                                        {{ in_array($evaluation->approval_status, ['approved', 'rejected']) && $evaluation->updated_at ? \Carbon\Carbon::parse($evaluation->updated_at)->translatedFormat('d-m-Y') : '' }}
                                    </td>
                                    <td class="border border-black py-1 px-2"></td>
                                    <td class="border border-black py-1 px-2"></td>
                                </tr>
                                <tr>
                                    <td class="border border-black py-1 px-2">Maksimum Kredit</td>
                                    <td class="border border-black py-1 px-2 text-left text-[9px]">
                                        @if($evaluation->approval_status === 'approved' && $evaluation->approved_amount)
                                            Rp {{ number_format($evaluation->approved_amount, 0, ',', '.') }}
                                        @endif
                                    </td>
                                    <td class="border border-black py-1 px-2">Rp</td>
                                    <td class="border border-black py-1 px-2"></td>
                                </tr>
                                <tr>
                                    <td class="border border-black py-1 px-2">Jangka Waktu</td>
                                    <td class="border border-black py-1 px-2 text-left text-[9px]">
                                        @if($evaluation->approval_status === 'approved' && $evaluation->approved_tenor)
                                            {{ $evaluation->approved_tenor }} Bulan
                                        @else
                                            Bulan
                                        @endif
                                    </td>
                                    <td class="border border-black py-1 px-2">Bulan</td>
                                    <td class="border border-black py-1 px-2"></td>
                                </tr>
                                <tr>
                                    <td class="border border-black py-1 px-2">Bunga pm</td>
                                    <td class="border border-black py-1 px-2 text-left text-[9px]">
                                        @if($evaluation->approval_status === 'approved' && $evaluation->approved_interest_rate)
                                            {{ $evaluation->approved_interest_rate }} % Flat/Efektif *)
                                        @else
                                            % Flat/Efektif *)
                                        @endif
                                    </td>
                                    <td class="border border-black py-1 px-2">% Flat/Efektif *)</td>
                                    <td class="border border-black py-1 px-2"></td>
                                </tr>
                                <tr>
                                    <td class="border border-black py-1 px-2">Denda</td>
                                    <td class="border border-black py-1 px-2 text-left text-[9px]">‰ dari tunggakan</td>
                                    <td class="border border-black py-1 px-2"> ‰ dari tunggakan</td>
                                    <td class="border border-black py-1 px-2"></td>
                                </tr>
                                <tr>
                                    <td class="border border-black py-1 px-2">Dicairkan pada Tanggal</td>
                                    <td class="border border-black py-1 px-2"></td>
                                    <td class="border border-black py-1 px-2"></td>
                                    <td class="border border-black py-1 px-2"></td>
                                </tr>
                                <tr class="bg-gray-400">
                                    <th class="border border-black py-1 px-2 font-bold text-center">Menyetujui</th>
                                    <th class="border border-black py-1 px-2 font-bold text-center">Kabag. Kredit</th>
                                    <th class="border border-black py-1 px-2 font-bold text-center">Direktur</th>
                                    <th class="border border-black py-1 px-2 font-bold text-center"></th>
                                </tr>
                                <tr>
                                    <td class="border border-black h-20 p-0">
                                        <div class="flex justify-center h-full w-full py-1 px-2">
                                            Tanda Tangan
                                        </div>
                                    </td>
                                    <td class="border border-black h-20 p-0">
                                        <div class="flex items-end justify-center h-full w-full py-1 px-2">
                                            {{ $evaluation->approvalUser ? $evaluation->approvalUser->name : '' }}
                                        </div>
                                    </td>
                                    <td class="border border-black h-20 p-0">
                                        <div class="flex items-end justify-center h-full w-full py-1 px-2">
                                            H. Sucipto
                                        </div>
                                    </td>
                                    <td class="border border-black h-20 p-0">
                                        <div class="flex items-end justify-center h-full w-full py-1 px-2">
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    function initPrintMaps() {
        if (typeof L === 'undefined') {
            setTimeout(initPrintMaps, 100);
            return;
        }

        // 1. Business Location Map (Lokasi Tempat Usaha)
        const bizMapEl = document.getElementById('print-business-map');
        if (bizMapEl && !bizMapEl._leaflet_id) {
            const bizLat = parseFloat("{{ $evaluation->business_latitude ?? '' }}");
            const bizLng = parseFloat("{{ $evaluation->business_longitude ?? '' }}");

            if (!isNaN(bizLat) && !isNaN(bizLng) && bizLat !== 0 && bizLng !== 0 && bizLat >= -90 && bizLat <= 90 && bizLng >= -180 && bizLng <= 180) {
                try {
                    const bizMap = L.map(bizMapEl, {
                        center: [bizLat, bizLng],
                        zoom: 17,
                        zoomControl: false,
                        attributionControl: false,
                        dragging: false,
                        scrollWheelZoom: false,
                        doubleClickZoom: false,
                        boxZoom: false,
                        fadeAnimation: false,
                        markerZoomAnimation: false
                    });

                    L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
                        maxZoom: 20,
                        subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
                    }).addTo(bizMap);

                    const bizPin = L.divIcon({
                        className: 'custom-business-pin',
                        html: `<div style="display:flex;align-items:center;justify-content:center;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.6));">
                                <svg width="28" height="36" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12 0C7.58 0 4 3.58 4 8C4 13.54 12 24 12 24C12 24 20 13.54 20 8C20 3.58 16.42 0 12 0Z" fill="#DC2626" stroke="#FFFFFF" stroke-width="1.2"/>
                                    <circle cx="12" cy="8" r="3.5" fill="#FFFFFF"/>
                                </svg>
                            </div>`,
                        iconSize: [28, 36],
                        iconAnchor: [14, 36]
                    });

                    L.marker([bizLat, bizLng], { icon: bizPin }).addTo(bizMap);

                    window.printBizMap = bizMap;

                    setTimeout(() => bizMap.invalidateSize(), 200);
                    setTimeout(() => bizMap.invalidateSize(), 600);
                    setTimeout(() => bizMap.invalidateSize(), 1200);
                } catch (e) {
                    console.error('Error initializing business map:', e);
                }
            }
        }

        // 2. Customer Home Map (Lokasi Rumah)
        const custMapEl = document.getElementById('print-customer-map');
        if (custMapEl && !custMapEl._leaflet_id) {
            const custLat = parseFloat("{{ $evaluation->customer?->latitude ?? '' }}");
            const custLng = parseFloat("{{ $evaluation->customer?->longitude ?? '' }}");

            if (!isNaN(custLat) && !isNaN(custLng) && custLat !== 0 && custLng !== 0 && custLat >= -90 && custLat <= 90 && custLng >= -180 && custLng <= 180) {
                try {
                    const custMap = L.map(custMapEl, {
                        center: [custLat, custLng],
                        zoom: 17,
                        zoomControl: false,
                        attributionControl: false,
                        dragging: false,
                        scrollWheelZoom: false,
                        doubleClickZoom: false,
                        boxZoom: false,
                        fadeAnimation: false,
                        markerZoomAnimation: false
                    });

                    L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
                        maxZoom: 20,
                        subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
                    }).addTo(custMap);

                    const custPin = L.divIcon({
                        className: 'custom-customer-pin',
                        html: `<div style="display:flex;align-items:center;justify-content:center;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.6));">
                                <svg width="28" height="36" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12 0C7.58 0 4 3.58 4 8C4 13.54 12 24 12 24C12 24 20 13.54 20 8C20 3.58 16.42 0 12 0Z" fill="#2563EB" stroke="#FFFFFF" stroke-width="1.2"/>
                                    <circle cx="12" cy="8" r="3.5" fill="#FFFFFF"/>
                                </svg>
                            </div>`,
                        iconSize: [28, 36],
                        iconAnchor: [14, 36]
                    });

                    L.marker([custLat, custLng], { icon: custPin }).addTo(custMap);

                    window.printCustMap = custMap;

                    setTimeout(() => custMap.invalidateSize(), 200);
                    setTimeout(() => custMap.invalidateSize(), 600);
                    setTimeout(() => custMap.invalidateSize(), 1200);
                } catch (e) {
                    console.error('Error initializing customer map:', e);
                }
            }
        }
        // 3. Collateral Maps (Lokasi Agunan)
        window.printColMaps = window.printColMaps || [];
        @if($evaluation->collaterals && $evaluation->collaterals->count() > 0)
            @foreach($evaluation->collaterals as $collateral)
                @if($collateral->latitude && $collateral->longitude)
                    (function () {
                        const colMapEl = document.getElementById('print-collateral-map-{{ $collateral->id }}');
                        if (colMapEl && !colMapEl._leaflet_id) {
                            const colLat = parseFloat("{{ $collateral->latitude }}");
                            const colLng = parseFloat("{{ $collateral->longitude }}");

                            if (!isNaN(colLat) && !isNaN(colLng) && colLat !== 0 && colLng !== 0 && colLat >= -90 && colLat <= 90 && colLng >= -180 && colLng <= 180) {
                                try {
                                    const colMap = L.map(colMapEl, {
                                        center: [colLat, colLng],
                                        zoom: 17,
                                        zoomControl: false,
                                        attributionControl: false,
                                        dragging: false,
                                        scrollWheelZoom: false,
                                        doubleClickZoom: false,
                                        boxZoom: false,
                                        fadeAnimation: false,
                                        markerZoomAnimation: false
                                    });

                                    L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
                                        maxZoom: 20,
                                        subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
                                    }).addTo(colMap);

                                    const colPin = L.divIcon({
                                        className: 'custom-collateral-pin',
                                        html: `<div style="display:flex;align-items:center;justify-content:center;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.6));">
                                                                            <svg width="28" height="36" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                                <path d="M12 0C7.58 0 4 3.58 4 8C4 13.54 12 24 12 24C12 24 20 13.54 20 8C20 3.58 16.42 0 12 0Z" fill="#10B981" stroke="#FFFFFF" stroke-width="1.2"/>
                                                                                <circle cx="12" cy="8" r="3.5" fill="#FFFFFF"/>
                                                                            </svg>
                                                                        </div>`,
                                        iconSize: [28, 36],
                                        iconAnchor: [14, 36]
                                    });

                                    L.marker([colLat, colLng], { icon: colPin }).addTo(colMap);

                                    window.printColMaps.push(colMap);

                                    setTimeout(() => colMap.invalidateSize(), 200);
                                    setTimeout(() => colMap.invalidateSize(), 600);
                                    setTimeout(() => colMap.invalidateSize(), 1200);
                                } catch (e) {
                                    console.error('Error initializing collateral map {{ $collateral->id }}:', e);
                                }
                            }
                        }
                    })();
                @endif
            @endforeach
        @endif
        }

    window.printDocument = function () {
        if (window.printBizMap) window.printBizMap.invalidateSize();
        if (window.printCustMap) window.printCustMap.invalidateSize();
        if (window.printColMaps && window.printColMaps.length > 0) {
            window.printColMaps.forEach(m => {
                try { m.invalidateSize(); } catch (e) { }
            });
        }
        setTimeout(function () {
            window.print();
        }, 150);
    };

    document.addEventListener("DOMContentLoaded", function () {
        // Estimate total pages for the screen preview
        const container = document.querySelector('.content-container');
        if (container) {
            const pageHeightInPixels = 1040;
            const totalHeight = container.scrollHeight;
            const totalPages = Math.ceil(totalHeight / pageHeightInPixels);
            const screenTotalPagesEl = document.getElementById('screen-total-pages');
            if (screenTotalPagesEl) {
                screenTotalPagesEl.textContent = totalPages > 0 ? totalPages : 1;
            }
        }

        initPrintMaps();
        window.addEventListener('beforeprint', function () {
            if (window.printBizMap) window.printBizMap.invalidateSize();
            if (window.printCustMap) window.printCustMap.invalidateSize();
            if (window.printColMaps && window.printColMaps.length > 0) {
                window.printColMaps.forEach(m => {
                    try { m.invalidateSize(); } catch (e) { }
                });
            }
        });
    });

    function toggleFullscreenStandalone() {
        const btnText = document.getElementById('fullscreen-text');
        const icon = document.getElementById('fullscreen-icon');
        if (!document.fullscreenElement) {
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => { });
            }
            if (btnText) btnText.textContent = 'Kecilkan';
            if (icon) {
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9L4 4m0 0h4m-4 0v4m11 5l5 5m0 0h-4m4 0v-4m-5-11l5-5m0 0h-4m4 0v4M4 20l5-5m-5 5h4m-4 0v-4"/>';
            }
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen().catch(() => { });
            }
            if (btnText) btnText.textContent = 'Layar Penuh';
            if (icon) {
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>';
            }
        }
    }
    document.addEventListener('fullscreenchange', function () {
        const btnText = document.getElementById('fullscreen-text');
        const icon = document.getElementById('fullscreen-icon');
        const isFull = !!document.fullscreenElement;
        if (btnText) btnText.textContent = isFull ? 'Kecilkan' : 'Layar Penuh';
        if (icon) {
            icon.innerHTML = isFull
                ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9L4 4m0 0h4m-4 0v4m11 5l5 5m0 0h-4m4 0v-4m-5-11l5-5m0 0h-4m4 0v4M4 20l5-5m-5 5h4m-4 0v-4"/>'
                : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>';
        }
    });

    if (document.readyState === "complete" || document.readyState === "interactive") {
        setTimeout(initPrintMaps, 100);
    }
</script>
</div>