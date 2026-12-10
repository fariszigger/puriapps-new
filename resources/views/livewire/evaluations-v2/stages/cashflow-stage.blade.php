<div class="space-y-6">
    @php
        $isWirausaha = $this->isWirausaha();
        $isKaryawan = $this->isKaryawan();
        $isMusiman = $this->isMusiman();
        $isModalKerja = $this->isModalKerja();
        $sectionNumber = 1;
    @endphp
    @include('livewire.evaluations-v2.partials.money-input-script')
    <!-- Header with Warning Alert -->
    <div class="bg-white/80 p-6 rounded-xl border border-gray-200/80 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                    Tahap 3
                </span>
                <h2 class="text-xl font-bold text-gray-900">Analisis Arus Kas (Cash Flow)</h2>
                @if($evaluation->hasStageWarning('cashflow'))
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                        ⚠️ Data upstream berubah — Mohon review ulang
                    </span>
                @endif
            </div>
            <p class="text-xs text-gray-500 mt-1">
                {{ $isWirausaha 
                    ? 'Pemasukan, pengeluaran rumah tangga & usaha, kewajiban angsuran bank, serta analisis DSR dan kapasitas pinjaman maksimal.' 
                    : 'Pemasukan, pengeluaran rumah tangga, kewajiban angsuran bank, serta analisis DSR dan kapasitas pinjaman maksimal.' }}
            </p>
        </div>

        @if(!$isReadOnly)
            <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md hover:shadow-lg transition-all">
                <span wire:loading.remove wire:target="save">{{ $isWirausaha ? 'Simpan & Lanjut ke Neraca →' : 'Simpan & Lanjut ke Agunan →' }}</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        @endif
    </div>

    <!-- Key Metrics Highlight Ribbon -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200 p-4 rounded-xl shadow-sm">
            <span class="text-xs font-semibold text-blue-700 uppercase tracking-wider block">Net Cash Flow (Realisasi)</span>
            <span class="text-xl font-black text-gray-900 mt-1 block">
                Rp {{ number_format($calc['netCashFlowBefore'], 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-gray-500 block mt-0.5">
                Proyeksi: Rp {{ number_format($calc['netCashFlowAfter'], 0, ',', '.') }}
            </span>
        </div>

        <div class="bg-gradient-to-br from-emerald-50 to-teal-50 border border-emerald-200 p-4 rounded-xl shadow-sm">
            <span class="text-xs font-semibold text-emerald-700 uppercase tracking-wider block">Angsuran Diusulkan</span>
            <span class="text-xl font-black text-gray-900 mt-1 block">
                Rp {{ number_format($calc['installment']['installment'], 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-emerald-700 font-medium block mt-0.5">
                Pokok: {{ number_format($calc['installment']['principal'], 0, ',', '.') }} | Bunga: {{ number_format($calc['installment']['interest'], 0, ',', '.') }}
            </span>
        </div>

        <div class="bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200 p-4 rounded-xl shadow-sm">
            <span class="text-xs font-semibold text-amber-700 uppercase tracking-wider block">DSR (Debt Service Ratio)</span>
            <div class="flex items-baseline gap-2 mt-1">
                <span class="text-xl font-black text-gray-900">{{ number_format($calc['dsr'], 2) }}%</span>
                @php
                    $dsrClass = match(true) {
                        $calc['dsr'] <= 35 => 'bg-green-100 text-green-800',
                        $calc['dsr'] <= 50 => 'bg-blue-100 text-blue-800',
                        $calc['dsr'] <= 70 => 'bg-amber-100 text-amber-800',
                        default => 'bg-red-100 text-red-800'
                    };
                @endphp
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $dsrClass }}">
                    @if($calc['dsr'] <= 35) Sangat Baik @elseif($calc['dsr'] <= 50) Baik @elseif($calc['dsr'] <= 70) Cukup @else Tinggi @endif
                </span>
            </div>
            <span class="text-[11px] text-gray-500 block mt-0.5">Total Angsuran / Net Cash Flow</span>
        </div>

        <div class="bg-gradient-to-br from-purple-50 to-pink-50 border border-purple-200 p-4 rounded-xl shadow-sm relative">
            <div class="flex justify-between items-start">
                <span class="text-xs font-semibold text-purple-700 uppercase tracking-wider">Maksimum Pinjaman</span>
                @include('livewire.evaluations-v2.partials.max-loan-tooltip', [
                    'details' => $calc['maxLoanDetails'],
                    'positionClass' => 'right-0 top-full mt-2',
                    'arrowClass' => '-top-1.5 right-3',
                ])
            </div>
            <span class="text-xl font-black text-gray-900 mt-1 block">
                Rp {{ number_format($calc['maxLoan'], 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-gray-500 block mt-0.5">Berdasarkan RPC {{ $rpc_ratio }}% &amp; Tenor {{ $evaluation->loan_term_months }} bln</span>
        </div>
    </div>

    <!-- Cash In (Pemasukan) Section -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
        <div class="bg-gray-50 px-6 py-3 border-b border-gray-200 flex justify-between items-center">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center">{{ $sectionNumber++ }}</span>
                <h3 class="font-bold text-gray-900 text-sm uppercase tracking-wider">Pemasukan Arus Kas (Cash In)</h3>
            </div>
            @if(!$isReadOnly)
                <button type="button" wire:click="copyBeforeToAfter('income')"
                    class="text-xs text-blue-600 hover:text-blue-800 font-semibold px-2 py-1 rounded bg-blue-50 border border-blue-200 hover:bg-blue-100 transition-all">
                    Salin Data dari Realisasi ke Proyeksi
                </button>
            @endif
        </div>

        <div class="p-6 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 uppercase border-b border-gray-200">
                        <th class="pb-3 w-1/2">Komponen Pemasukan</th>
                        <th class="pb-3 px-3 w-1/4">Realisasi (Rp)</th>
                        <th class="pb-3 px-3 w-1/4">Proyeksi (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">

                    @if($isKaryawan)
                        <tr>
                            <td class="py-3 text-gray-700">Pendapatan Gaji / Payroll Pemohon</td>
                            <td class="py-2 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'cash_in_salary_before')" x-model="display"
                                    @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                    @disabled($isReadOnly)
                                    class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold" />
                            </td>
                            <td class="py-2 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'cash_in_salary_after')" x-model="display"
                                    @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                    @disabled($isReadOnly)
                                    class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold" />
                            </td>
                        </tr>
                    @endif
                    @if($isWirausaha)
                        @if($isMusiman)
                            <tr class="bg-amber-50/40">
                                <td class="py-3 text-gray-800">
                                    <div class="font-medium text-amber-900">Pendapatan Omset Musiman</div>
                                    <div class="text-[11px] text-amber-700">Total omset usaha per musim / panen</div>
                                </td>
                                <td class="py-2 px-3">
                                    <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'cash_in_seasonal_before')" x-model="display"
                                        @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                        @disabled($isReadOnly)
                                        class="w-full text-right rounded-lg border-amber-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-semibold bg-white" />
                                </td>
                                <td class="py-2 px-3">
                                    <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'cash_in_seasonal_after')" x-model="display"
                                        @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                        @disabled($isReadOnly)
                                        class="w-full text-right rounded-lg border-amber-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-semibold bg-white" />
                                </td>
                            </tr>
                            <tr class="bg-amber-100/40 font-semibold border-b border-amber-200">
                                <td class="py-2.5 text-gray-900">
                                    <div class="flex items-center gap-1.5 text-amber-950 font-bold">
                                        <span>Pendapatan Omset Bulanan</span>
                                        <span class="text-[11px] font-normal text-amber-800">(Omset Musiman ÷ {{ $evaluation->loan_term_months ?: 1 }} bln)</span>
                                    </div>
                                    <div class="text-[10px] text-amber-700 font-normal">Hasil bagi digunakan untuk perhitungan arus kas</div>
                                </td>
                                <td class="py-2 px-3 text-right text-gray-900 font-mono text-base font-bold">
                                    Rp {{ number_format($calc['bizInBefore'], 0, ',', '.') }}
                                </td>
                                <td class="py-2 px-3 text-right text-gray-900 font-mono text-base font-bold">
                                    Rp {{ number_format($calc['bizInAfter'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @else
                            <tr>
                                <td class="py-3 text-gray-700">Pendapatan Omset Usaha</td>
                                <td class="py-2 px-3">
                                    <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'cash_in_business_before')" x-model="display"
                                        @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                        @disabled($isReadOnly)
                                        class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold" />
                                </td>
                                <td class="py-2 px-3">
                                    <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'cash_in_business_after')" x-model="display"
                                        @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                        @disabled($isReadOnly)
                                        class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold" />
                                </td>
                            </tr>
                        @endif
                    @endif
                    <!-- Pendapatan Lain-lain Section (Dynamic Repeater) -->
                    @if(count($other_incomes) > 0)
                        @foreach($other_incomes as $index => $income)
                            <tr wire:key="other-income-row-{{ $index }}" class="group hover:bg-gray-50/50 transition-colors">
                                <td class="py-2 pr-3">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1">
                                            @if($isReadOnly)
                                                <span class="text-gray-700 font-medium text-sm">
                                                    {{ !empty($income['name']) ? $income['name'] : 'Pendapatan Lain #' . ($index + 1) }}
                                                </span>
                                            @else
                                                <input type="text"
                                                    wire:model.live.debounce.400ms="other_incomes.{{ $index }}.name"
                                                    placeholder="Nama / Sumber Pendapatan Lain (mis: Sewa Ruko, Usaha Sampingan, dll)"
                                                    class="w-full text-sm rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500 py-1.5" />
                                            @endif
                                        </div>
                                        @if(!$isReadOnly)
                                            <button type="button" wire:click="removeOtherIncome({{ $index }})"
                                                class="text-red-500 hover:text-red-700 p-1.5 rounded-lg hover:bg-red-50 transition-colors flex-shrink-0"
                                                title="Hapus Sumber Pendapatan Ini">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-2 px-3">
                                    @if($isReadOnly)
                                        <div class="text-right font-semibold text-sm py-1.5">
                                            Rp {{ number_format((float)($income['before'] ?? 0), 0, ',', '.') }}
                                        </div>
                                    @else
                                        <input type="text"
                                            inputmode="numeric"
                                            x-data="moneyInput($wire, 'other_incomes.{{ $index }}.before', { initial: {{ (int)($income['before'] ?? 0) }} })"
                                            x-model="display"
                                            @input="update($event)"
                                            @blur="flush()"
                                            @focus="if (display === '0' || !display) $el.select()"
                                            placeholder="0"
                                            class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold py-1.5" />
                                    @endif
                                </td>
                                <td class="py-2 px-3">
                                    @if($isReadOnly)
                                        <div class="text-right font-semibold text-sm py-1.5">
                                            Rp {{ number_format((float)($income['after'] ?? 0), 0, ',', '.') }}
                                        </div>
                                    @else
                                        <input type="text"
                                            inputmode="numeric"
                                            x-data="moneyInput($wire, 'other_incomes.{{ $index }}.after', { initial: {{ (int)($income['after'] ?? 0) }} })"
                                            x-model="display"
                                            @input="update($event)"
                                            @blur="flush()"
                                            @focus="if (display === '0' || !display) $el.select()"
                                            placeholder="0"
                                            class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500 font-semibold py-1.5" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        @if(count($other_incomes) > 1)
                            <tr class="bg-gray-50/80 text-xs font-semibold text-gray-700">
                                <td class="py-2 pl-3 text-gray-600">
                                    Subtotal Pendapatan Lain ({{ count($other_incomes) }} sumber)
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-gray-800">
                                    Rp {{ number_format($calc['otherInTotalBefore'], 0, ',', '.') }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-gray-800">
                                    Rp {{ number_format($calc['otherInTotalAfter'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                    @else
                        <tr>
                            <td class="py-3 text-gray-700 font-medium">Pendapatan Lain-lain</td>
                            <td class="py-2 px-3 text-right text-gray-400 font-mono text-sm">-</td>
                            <td class="py-2 px-3 text-right text-gray-400 font-mono text-sm">-</td>
                        </tr>
                    @endif

                    @if(!$isReadOnly)
                        <tr class="bg-blue-50/20">
                            <td colspan="3" class="py-2 px-3">
                                <button type="button" wire:click="addOtherIncome"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-800 hover:bg-blue-100/70 border border-blue-200 bg-white px-3 py-1.5 rounded-lg shadow-2xs transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    + Tambah Sumber Pendapatan Lain
                                </button>
                            </td>
                        </tr>
                    @endif
                    @if($isModalKerja)
                        <tr class="bg-blue-50/20">
                            <td class="py-3 text-gray-700">
                                <div class="font-medium text-gray-900">Tambahan Modal Kerja / Pencairan Pinjaman</div>
                                <span class="text-xs text-blue-600 flex items-center gap-1 mt-0.5">
                                    <svg class="w-3.5 h-3.5 inline text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Sinkron otomatis dari Plafon Pinjaman Dimohon (Khusus proyeksi)
                                </span>
                            </td>
                            <td class="py-2 px-3 text-right text-gray-400 font-mono">-</td>
                            <td class="py-2 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'capital_injection_amount')" x-model="display"
                                    readonly
                                    placeholder="0"
                                    class="w-full text-right rounded-lg border-gray-200 bg-gray-50 text-sm focus:ring-0 focus:border-gray-200 font-semibold text-gray-700 cursor-not-allowed" />
                            </td>
                        </tr>
                    @endif
                    <tr class="bg-blue-50/60 font-bold border-t-2 border-blue-200">
                        <td class="py-3 text-blue-900">Total Pemasukan (Cash In)</td>
                        <td class="py-3 px-3 text-right text-blue-900 font-mono text-base">
                            Rp {{ number_format($calc['cashInTotalBefore'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-3 text-right text-blue-900 font-mono text-base">
                            Rp {{ number_format($calc['cashInTotalAfter'], 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    @if($isWirausaha)
        <!-- Business Expenses Section -->
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
            <div class="bg-gray-50 px-6 py-3 border-b border-gray-200 flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center">{{ $sectionNumber++ }}</span>
                    <h3 class="font-bold text-gray-900 text-sm uppercase tracking-wider">Pengeluaran Operasional Usaha (Business)</h3>
                    @if($isMusiman)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 border border-amber-300">
                            Musiman (Per Siklus / Musim)
                        </span>
                    @endif
                </div>
                @if(!$isReadOnly)
                    <button type="button" wire:click="copyBeforeToAfter('business')"
                        class="text-xs text-emerald-600 hover:text-emerald-800 font-semibold px-2 py-1 rounded bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 transition-all">
                        Salin Data dari Realisasi ke Proyeksi
                    </button>
                @endif
            </div>

            <div class="p-6 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold text-gray-500 uppercase border-b border-gray-200">
                            <th class="pb-3 w-1/2">
                                {{ $isMusiman ? 'Komponen Pengeluaran Usaha Musiman (Per Siklus / Musim)' : 'Komponen Pengeluaran Usaha' }}
                            </th>
                            <th class="pb-3 px-3 w-1/4">Realisasi (Rp)</th>
                            <th class="pb-3 px-3 w-1/4">Proyeksi (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php
                            $bizFields = [
                                ['label' => 'Harga Pokok Penjualan (HPP) / Belanja Dagang', 'before' => 'biz_hpp_before', 'after' => 'biz_hpp_after'],
                                ['label' => 'Gaji / Upah Karyawan & Tenaga Kerja', 'before' => 'biz_labor_before', 'after' => 'biz_labor_after'],
                                ['label' => 'Telepon / Internet Usaha', 'before' => 'biz_telecom_before', 'after' => 'biz_telecom_after'],
                                ['label' => 'Transportasi & Pengiriman Usaha', 'before' => 'biz_transport_before', 'after' => 'biz_transport_after'],
                                ['label' => 'Listrik, Air & Utilitas Usaha', 'before' => 'biz_utilities_before', 'after' => 'biz_utilities_after'],
                                ['label' => 'Sewa Tempat Usaha / Gudang', 'before' => 'biz_rent_before', 'after' => 'biz_rent_after'],
                                ['label' => 'Biaya Operasional Usaha Lainnya', 'before' => 'biz_other_before', 'after' => 'biz_other_after'],
                            ];
                        @endphp
                        @foreach($bizFields as $item)
                            <tr>
                                <td class="py-2 text-gray-700">{{ $item['label'] }}</td>
                                <td class="py-1 px-3">
                                    <input type="text" inputmode="numeric" x-data="moneyInput($wire, '{{ $item['before'] }}')" x-model="display"
                                        @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                        @disabled($isReadOnly)
                                        class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500 font-semibold" />
                                </td>
                                <td class="py-1 px-3">
                                    <input type="text" inputmode="numeric" x-data="moneyInput($wire, '{{ $item['after'] }}')" x-model="display"
                                        @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                        @disabled($isReadOnly)
                                        class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500 font-semibold" />
                                </td>
                            </tr>
                        @endforeach
                        @if($isMusiman)
                            <tr class="bg-amber-50/60 font-semibold border-t-2 border-amber-200">
                                <td class="py-2.5 text-amber-950 pl-2">
                                    <div class="font-bold">Total Pengeluaran Usaha Musiman</div>
                                    <div class="text-[11px] text-amber-700 font-normal">Total biaya operasional per musim / panen</div>
                                </td>
                                <td class="py-2.5 px-3 text-right text-amber-950 font-mono text-sm">
                                    Rp {{ number_format($calc['bizSeasonalTotalBefore'], 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-right text-amber-950 font-mono text-sm">
                                    Rp {{ number_format($calc['bizSeasonalTotalAfter'], 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr class="bg-emerald-50/60 font-bold border-t border-emerald-200">
                                <td class="py-2.5 text-emerald-950 pl-2">
                                    <div class="flex items-center gap-1.5 font-bold">
                                        <span>Pengeluaran Usaha Bulanan</span>
                                        <span class="text-[11px] font-normal text-emerald-800">(Pengeluaran Musiman ÷ {{ $evaluation->loan_term_months ?: 1 }} bln)</span>
                                    </div>
                                    <div class="text-[10px] text-emerald-700 font-normal">Hasil bagi pengeluaran yang diakui tiap bulan</div>
                                </td>
                                <td class="py-2.5 px-3 text-right text-emerald-900 font-mono text-base">
                                    Rp {{ number_format($calc['bizTotalBefore'], 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-right text-emerald-900 font-mono text-base">
                                    Rp {{ number_format($calc['bizTotalAfter'], 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr class="bg-teal-50 font-extrabold border-t border-teal-200">
                                <td class="py-3 text-teal-950 pl-2">
                                    <div class="font-black text-sm">Laba Berjalan Usaha Bulanan</div>
                                    <div class="text-[11px] text-teal-800 font-normal">(Omset Bulanan - Pengeluaran Usaha Bulanan)</div>
                                </td>
                                <td class="py-3 px-3 text-right text-teal-950 font-mono text-base">
                                    Rp {{ number_format($calc['bizMonthlyProfitBefore'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right text-teal-950 font-mono text-base">
                                    Rp {{ number_format($calc['bizMonthlyProfitAfter'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @else
                            <tr class="bg-emerald-50/60 font-bold border-t-2 border-emerald-200">
                                <td class="py-3 text-emerald-900">Total Pengeluaran Usaha</td>
                                <td class="py-3 px-3 text-right text-emerald-900 font-mono text-base">
                                    Rp {{ number_format($calc['bizTotalBefore'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right text-emerald-900 font-mono text-base">
                                    Rp {{ number_format($calc['bizTotalAfter'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Household Expenses Section -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
        <div class="bg-gray-50 px-6 py-3 border-b border-gray-200 flex justify-between items-center">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold flex items-center justify-center">{{ $sectionNumber++ }}</span>
                <h3 class="font-bold text-gray-900 text-sm uppercase tracking-wider">Pengeluaran Rumah Tangga (Household)</h3>
            </div>
            @if(!$isReadOnly)
                <button type="button" wire:click="copyBeforeToAfter('household')"
                    class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold px-2 py-1 rounded bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 transition-all">
                    Salin Data dari Realisasi ke Proyeksi
                </button>
            @endif
        </div>

        <div class="p-6 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 uppercase border-b border-gray-200">
                        <th class="pb-3 w-1/2">Komponen Pengeluaran</th>
                        <th class="pb-3 px-3 w-1/4">Realisasi (Rp)</th>
                        <th class="pb-3 px-3 w-1/4">Proyeksi (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @php
                        $hhFields = [
                            ['label' => 'Biaya Hidup & Konsumsi Sehari-hari', 'before' => 'hh_living_before', 'after' => 'hh_living_after'],
                            ['label' => 'Listrik, Air, & Gas', 'before' => 'hh_utilities_before', 'after' => 'hh_utilities_after'],
                            ['label' => 'Pendidikan Anak', 'before' => 'hh_education_before', 'after' => 'hh_education_after'],
                            ['label' => 'Telekomunikasi / Pulsa / Internet', 'before' => 'hh_telecom_before', 'after' => 'hh_telecom_after'],
                            ['label' => 'Transportasi & Bensin', 'before' => 'hh_transport_before', 'after' => 'hh_transport_after'],
                            ['label' => 'Hiburan / Rekreasi / Sosial', 'before' => 'hh_entertainment_before', 'after' => 'hh_entertainment_after'],
                            ['label' => 'Sewa / Kontrak Tempat Tinggal', 'before' => 'hh_rent_before', 'after' => 'hh_rent_after'],
                            ['label' => 'Pengeluaran Rumah Tangga Lainnya', 'before' => 'hh_other_before', 'after' => 'hh_other_after'],
                        ];
                    @endphp
                    @foreach($hhFields as $item)
                        <tr>
                            <td class="py-2 text-gray-700">{{ $item['label'] }}</td>
                            <td class="py-1 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, '{{ $item['before'] }}')" x-model="display"
                                    @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                    @disabled($isReadOnly)
                                    class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 font-semibold" />
                            </td>
                            <td class="py-1 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, '{{ $item['after'] }}')" x-model="display"
                                    @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                    @disabled($isReadOnly)
                                    class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 font-semibold" />
                            </td>
                        </tr>
                    @endforeach
                    <tr class="bg-indigo-50/60 font-bold border-t-2 border-indigo-200">
                        <td class="py-3 text-indigo-900">Total Pengeluaran Rumah Tangga</td>
                        <td class="py-3 px-3 text-right text-indigo-900 font-mono text-base">
                            Rp {{ number_format($calc['hhTotalBefore'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-3 text-right text-indigo-900 font-mono text-base">
                            Rp {{ number_format($calc['hhTotalAfter'], 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bank Installments & Cash Out Summary -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
        <div class="bg-gray-50 px-6 py-3 border-b border-gray-200">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-amber-600 text-white text-xs font-bold flex items-center justify-center">{{ $sectionNumber++ }}</span>
                <h3 class="font-bold text-gray-900 text-sm uppercase tracking-wider">
                    {{ $isMusiman ? 'Rekapitulasi Arus Kas & Sisa Kas Bersih (Musiman)' : 'Kewajiban Angsuran Bank & Rekapitulasi Arus Kas' }}
                </h3>
            </div>
        </div>

        <div class="p-6 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 uppercase border-b border-gray-200">
                        <th class="pb-3 w-1/2">Komponen</th>
                        <th class="pb-3 px-3 w-1/4">Realisasi (Rp)</th>
                        <th class="pb-3 px-3 w-1/4">Proyeksi (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @if($isMusiman)
                        <!-- Step 1: Laba Berjalan Usaha Bulanan -->
                        <tr class="bg-teal-50/50">
                            <td class="py-2.5 text-gray-800 font-medium pl-2">
                                <div class="font-bold text-teal-900">1. Laba Berjalan Usaha Bulanan</div>
                                <div class="text-[11px] text-teal-700">(Omset Musiman - Pengeluaran Usaha Musiman) ÷ {{ $evaluation->loan_term_months ?: 1 }} bln</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-semibold text-gray-900">
                                Rp {{ number_format($calc['bizMonthlyProfitBefore'], 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-semibold text-gray-900">
                                Rp {{ number_format($calc['bizMonthlyProfitAfter'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @if($isKaryawan && ($calc['salaryBefore'] > 0 || $calc['salaryAfter'] > 0))
                            <tr>
                                <td class="py-2 text-gray-700 pl-4">
                                    + Pendapatan / Gaji Payroll Pemohon
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-gray-700">
                                    Rp {{ number_format($calc['salaryBefore'], 0, ',', '.') }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-gray-700">
                                    Rp {{ number_format($calc['salaryAfter'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                        @if($calc['otherInTotalBefore'] > 0 || $calc['otherInTotalAfter'] > 0)
                            <tr>
                                <td class="py-2 text-gray-700 pl-4">
                                    + Pendapatan Lain-lain
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-gray-700">
                                    Rp {{ number_format($calc['otherInTotalBefore'], 0, ',', '.') }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-gray-700">
                                    Rp {{ number_format($calc['otherInTotalAfter'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                        <!-- Step 2: Dikurangi Beban Rumah Tangga -->
                        <tr class="text-rose-900">
                            <td class="py-2.5 text-gray-800 pl-2">
                                <div class="font-medium text-rose-900">2. Pengeluaran Rumah Tangga (Household)</div>
                                <div class="text-[11px] text-rose-700">Kebutuhan hidup & operasional keluarga per bulan</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-rose-700 font-semibold">
                                (Rp {{ number_format($calc['hhTotalBefore'], 0, ',', '.') }})
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-rose-700 font-semibold">
                                (Rp {{ number_format($calc['hhTotalAfter'], 0, ',', '.') }})
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2 text-gray-700 pl-2">
                                <div class="font-medium">3. Pengeluaran Lain-lain</div>
                                <div class="text-[11px] text-gray-500">Biaya lain di luar usaha dan rumah tangga</div>
                            </td>
                            <td class="py-1 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'other_expenses_before')" x-model="display"
                                    @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                    @disabled($isReadOnly)
                                    class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-semibold" />
                            </td>
                            <td class="py-1 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'other_expenses_after')" x-model="display"
                                    @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                    @disabled($isReadOnly)
                                    class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-semibold" />
                            </td>
                        </tr>
                        <!-- Step 3: Cashflow Bulanan (Net Cash Flow) -->
                        <tr class="bg-blue-600 text-white font-extrabold text-base border-t-2 border-b-2 border-blue-700">
                            <td class="py-3 px-3">
                                <div>CASHFLOW BULANAN (NET CASH FLOW)</div>
                                <div class="text-[11px] text-blue-100 font-normal">Dasar perhitungan kapasitas angsuran (RPC &amp; Maksimal Pinjaman)</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono">
                                Rp {{ number_format($calc['netCashFlowBefore'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono">
                                Rp {{ number_format($calc['netCashFlowAfter'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <!-- Step 4: Dikurangi Angsuran Pinjaman SLIK -->
                        <tr class="bg-gray-50/70">
                            <td class="py-2.5 text-gray-700 pl-2">
                                <div class="font-medium text-gray-900">4. Angsuran Pinjaman SLIK OJK</div>
                                <div class="text-[11px] text-gray-500">Kewajiban angsuran bank lain per bulan</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-gray-800">
                                Rp {{ number_format($calc['slikInstallmentTotal'], 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-gray-800">
                                Rp {{ number_format($calc['slikInstallmentTotal'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <!-- Step 5: Dikurangi Angsuran Bunga Pinjaman BPR -->
                        <tr class="bg-purple-50/50">
                            <td class="py-2.5 text-gray-700 pl-2">
                                <div class="font-medium text-purple-900">5. Angsuran BPR (Bunga Bulanan Pinjaman Musiman)</div>
                                <div class="text-[11px] text-purple-700">Pokok dilunasi saat jatuh tempo, bunga dibayar bulanan</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-gray-400">
                                -
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-semibold text-purple-900">
                                Rp {{ number_format($calc['installment']['installment'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <!-- Step 6: Sisa Kas Bersih Bulanan (Surplus Kas) -->
                        <tr class="bg-emerald-600 text-white font-extrabold text-base border-t-2 border-emerald-700">
                            <td class="py-3 px-3">
                                <div>SISA KAS BERSIH BULANAN (SURPLUS / DEFISIT KAS)</div>
                                <div class="text-[11px] text-emerald-100 font-normal">Setelah dipotong angsuran pinjaman SLIK &amp; BPR</div>
                            </td>
                            <td class="py-3 px-3 text-right font-mono {{ $calc['netSurplusBefore'] < 0 ? 'text-rose-200' : '' }}">
                                Rp {{ number_format($calc['netSurplusBefore'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-right font-mono {{ $calc['netSurplusAfter'] < 0 ? 'text-rose-200' : '' }}">
                                Rp {{ number_format($calc['netSurplusAfter'], 0, ',', '.') }}
                            </td>
                        </tr>

                    @else
                        <!-- Non-Musiman Standard Display -->
                        <tr class="bg-gray-50/50">
                            <td class="py-2.5 text-gray-700 font-medium">
                                Angsuran Pinjaman SLIK OJK (Otomatis dari Riwayat Pinjaman)
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-gray-900">
                                Rp {{ number_format($calc['slikInstallmentTotal'], 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-gray-900">
                                Rp {{ number_format($calc['slikInstallmentTotal'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2 text-gray-700">Pengeluaran Lain-lain</td>
                            <td class="py-1 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'other_expenses_before')" x-model="display"
                                    @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                    @disabled($isReadOnly)
                                    class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-semibold" />
                            </td>
                            <td class="py-1 px-3">
                                <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'other_expenses_after')" x-model="display"
                                    @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                                    @disabled($isReadOnly)
                                    class="w-full text-right rounded-lg border-gray-300 text-sm focus:ring-amber-500 focus:border-amber-500 font-semibold" />
                            </td>
                        </tr>
                        <tr class="bg-amber-50 font-bold border-t border-amber-200">
                            <td class="py-3 text-amber-900">Total Pengeluaran (Cash Out)</td>
                            <td class="py-3 px-3 text-right text-amber-900 font-mono text-base">
                                Rp {{ number_format($calc['cashOutTotalBefore'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-right text-amber-900 font-mono text-base">
                                Rp {{ number_format($calc['cashOutTotalAfter'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr class="bg-blue-600 text-white font-extrabold text-base border-t-2 border-blue-700">
                            <td class="py-4 px-3">SISA KAS BERSIH (NET CASH FLOW)</td>
                            <td class="py-4 px-3 text-right font-mono">
                                Rp {{ number_format($calc['netCashFlowBefore'], 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-3 text-right font-mono">
                                Rp {{ number_format($calc['netCashFlowAfter'], 0, ',', '.') }}
                            </td>
                        </tr>

                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- Realization Costs & Credit Parameters -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Biaya Realisasi Kredit -->
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
            <div class="bg-gray-50 px-6 py-3 border-b border-gray-200">
                <h3 class="font-bold text-gray-900 text-sm uppercase tracking-wider">Biaya Realisasi Kredit</h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Tarif Provisi (%)</label>
                        <input type="number" step="0.1" wire:model.live.debounce.400ms="loan_provision_rate" @disabled($isReadOnly)
                            placeholder="{{ $calc['costs']['provision_rate'] }}%"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Biaya Provisi (Rp)</label>
                        <input type="text" disabled value="Rp {{ number_format($calc['costs']['provision_cost'], 0, ',', '.') }}"
                            class="mt-1 w-full rounded-lg border-gray-200 bg-gray-50 text-sm font-mono text-right" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Tarif Administrasi (%)</label>
                        <input type="number" step="0.1" wire:model.live.debounce.400ms="loan_admin_rate" @disabled($isReadOnly)
                            placeholder="{{ $calc['costs']['admin_rate'] }}%"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Biaya Administrasi (Rp)</label>
                        <input type="text" disabled value="Rp {{ number_format($calc['costs']['admin_cost'], 0, ',', '.') }}"
                            class="mt-1 w-full rounded-lg border-gray-200 bg-gray-50 text-sm font-mono text-right" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Bea Materai (Rp)</label>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'loan_duty_stamp_cost')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm text-right font-semibold" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Notaris / APHT (Rp)</label>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'loan_notary_public_cost')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm text-right font-semibold" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Asuransi Jiwa/Kredit (Rp)</label>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'loan_insurance_cost')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm text-right font-semibold" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Biaya Lainnya (Rp)</label>
                        <input type="text" inputmode="numeric" x-data="moneyInput($wire, 'loan_other_cost')" x-model="display"
                            @input="update($event)" @blur="flush()" @focus="if (display === '0' || !display) $el.select()" placeholder="0"
                            @disabled($isReadOnly)
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm text-right font-semibold" />
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-200 flex justify-between items-center text-sm font-bold text-gray-900">
                    <span>Total Biaya Realisasi:</span>
                    <span class="text-base font-mono text-indigo-700">
                        Rp {{ number_format($calc['costs']['total_cost'], 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Analisis Kapasitas & RPC -->
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
            <div class="bg-gray-50 px-6 py-3 border-b border-gray-200">
                <h3 class="font-bold text-gray-900 text-sm uppercase tracking-wider">Kapasitas Pembayaran (RPC &amp; DSR)</h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">RPC Ratio Standar (%)</label>
                        <input type="number" step="1" wire:model.live.debounce.400ms="rpc_ratio" @disabled($isReadOnly)
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm font-semibold" />
                        <p class="text-[11px] text-gray-400 mt-1">Standar BPR: 70% dari Net Cash Flow untuk pinjaman modal kerja.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Nilai RPC (Rp)</label>
                        <input type="text" disabled
                            value="Rp {{ $calc['rpcNominal'] < 0 ? '(' . number_format(abs($calc['rpcNominal']), 0, ',', '.') . ')' : number_format($calc['rpcNominal'], 0, ',', '.') }}"
                            class="mt-1 w-full rounded-lg border text-sm font-mono text-right font-bold {{ $calc['isRpcDeficit'] ? 'border-rose-300 bg-rose-50/70 text-rose-700' : ($calc['rpcNominal'] < 0 ? 'border-gray-200 bg-gray-50 text-rose-600' : 'border-gray-200 bg-gray-50 text-gray-900') }}" />
                        <p class="text-[11px] text-gray-400 mt-1">Kapasitas angsuran per bulan ({{ (float)($rpc_ratio ?? 0) }}% &times; Net Cash Flow).</p>
                    </div>
                </div>

                @if($calc['isRpcDeficit'])
                    <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl flex items-start gap-3 text-rose-800 text-xs shadow-xs">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        <div class="space-y-1">
                            <div class="font-bold text-rose-900 text-sm flex items-center gap-2">
                                <span>Peringatan: Nilai RPC Lebih Kecil dari Angsuran Bulanan!</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-200 text-rose-900 uppercase">Defisit RPC</span>
                            </div>
                            <div class="text-rose-700 leading-relaxed">
                                Kapasitas angsuran bulanan pemohon (<strong>Rp {{ number_format($calc['rpcNominal'], 0, ',', '.') }}</strong>) tidak mencukupi untuk menutupi angsuran bulanan yang diusulkan (<strong>Rp {{ number_format($calc['installment']['installment'], 0, ',', '.') }}</strong>).
                                Terdapat kekurangan kapasitas sebesar <strong class="font-mono text-rose-950 font-bold">Rp {{ number_format($calc['rpcDeficitAmount'], 0, ',', '.') }}</strong> per bulan.
                            </div>
                        </div>
                    </div>
                @endif

                <div class="bg-gray-50 p-4 rounded-xl space-y-2 border border-gray-200">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-gray-600">Plafon Pinjaman:</span>
                        <span class="font-bold text-gray-900">Rp {{ number_format($evaluation->loan_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-gray-600">Jangka Waktu &amp; Suku Bunga:</span>
                        <span class="font-bold text-gray-900">{{ $evaluation->loan_term_months }} Bulan | {{ $evaluation->loan_interest_rate }}% p.a.</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-gray-600">Skema &amp; Jenis Pinjaman:</span>
                        <span class="font-bold text-gray-900">{{ $evaluation->loan_scheme }} ({{ $evaluation->loan_type }})</span>
                    </div>
                    <div class="pt-2 border-t border-gray-200 flex justify-between items-center text-sm font-bold text-gray-900">
                        <div class="flex items-center gap-2">
                            <span>Angsuran per Bulan:</span>
                            @if($calc['isRpcDeficit'])
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 border border-rose-300">
                                    Melebihi RPC
                                </span>
                            @endif
                        </div>
                        <span class="{{ $calc['isRpcDeficit'] ? 'text-rose-600' : 'text-emerald-700' }} font-mono text-base">
                            Rp {{ number_format($calc['installment']['installment'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <div class="pt-2">
                    <div class="p-3 bg-purple-50 border border-purple-200 rounded-lg relative">
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-bold text-purple-900">Maksimum Pinjaman yang Disarankan:</span>
                                @include('livewire.evaluations-v2.partials.max-loan-tooltip', [
                                    'details' => $calc['maxLoanDetails'],
                                    'positionClass' => 'left-0 bottom-full mb-2',
                                    'arrowClass' => '-bottom-1.5 left-6 rotate-45 border-r border-b border-slate-700/80 bg-slate-900',
                                ])
                            </div>
                            <span class="text-base font-black text-purple-700 font-mono">
                                Rp {{ number_format($calc['maxLoan'], 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="text-[11px] text-purple-600 mt-1">
                            @if($isMusiman && ($calc['maxLoanDetails']['is_capped_by_seasonal'] ?? false))
                                Dibatasi maksimal sebesar Omset Musiman: <span class="font-semibold text-purple-900">Rp {{ number_format($calc['maxLoanDetails']['seasonal_revenue'] ?? 0, 0, ',', '.') }}</span>.
                            @else
                                Berdasarkan RPC {{ $rpc_ratio }}% terhadap net cash flow Rp {{ number_format($calc['netCashFlowBefore'], 0, ',', '.') }}.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Save Button Footer -->
    @if(!$isReadOnly)
        <div class="flex justify-end pt-4">
            <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="inline-flex items-center px-6 py-3 rounded-xl text-base font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md hover:shadow-lg transition-all">
                <span wire:loading.remove wire:target="save">{{ $isWirausaha ? 'Simpan & Lanjut ke Neraca →' : 'Simpan & Lanjut ke Agunan →' }}</span>
                <span wire:loading wire:target="save">Menyimpan Tahap Cash Flow...</span>
            </button>
        </div>
    @endif
</div>
