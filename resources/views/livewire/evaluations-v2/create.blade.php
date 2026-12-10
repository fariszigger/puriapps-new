<div
    class="w-full max-w-5xl mx-auto p-6 md:p-8 bg-white/40 backdrop-blur-md rounded-xl border border-white/50 shadow-xl mt-6 mb-8 space-y-6">
    <div class="flex items-center justify-between border-b border-gray-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Buat Evaluasi Kredit Baru (V2)</h1>
            <p class="text-sm text-gray-600 mt-1">Pilih nasabah dan Account Officer (AO) yang ditugaskan untuk membuat
                draft evaluasi.</p>
        </div>
        <a href="{{ route('v2.evaluations.index') }}"
            class="px-4 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-all shadow-sm">
            Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 text-sm text-red-800 rounded-lg bg-red-100 border border-red-200">
            <div class="font-bold mb-1">Periksa kembali data berikut:</div>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form wire:submit.prevent="createEvaluation" x-data="{ showConfirmModal: false }" class="space-y-6">
        <!-- 1. Customer Selection Card -->
        <div class="bg-white/90 p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <span
                    class="flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-bold">1</span>
                Nama Nasabah
            </h3>

            @if($selectedCustomer)
                <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl flex justify-between items-center">
                    <div>
                        <span class="text-xs font-semibold text-blue-700 uppercase tracking-wider">Nasabah Terpilih:</span>
                        <h4 class="text-lg font-bold text-gray-900 mt-0.5">{{ $selectedCustomer->name }}</h4>
                        <p class="text-xs text-gray-600">No. Identitas: <span
                                class="font-medium text-gray-900">{{ $selectedCustomer->identity_number }}</span> | Telp:
                            {{ $selectedCustomer->phone_number ?: '-' }}
                        </p>
                    </div>
                    <button type="button" wire:click="$set('customer_id', null)"
                        class="text-xs font-semibold text-red-600 hover:text-red-800 bg-white px-3 py-1.5 rounded-lg border border-red-200 hover:bg-red-50">
                        Ganti Nasabah
                    </button>
                </div>
            @else
                <div x-data="{
                            query: '',
                            results: [],
                            isLoading: false,
                            isOpen: false,
                            searchTimeout: null,
                            search() {
                                if (this.query.trim().length < 1) {
                                    this.results = [];
                                    this.isOpen = false;
                                    return;
                                }
                                clearTimeout(this.searchTimeout);
                                this.searchTimeout = setTimeout(() => {
                                    this.isLoading = true;
                                    fetch(`{{ route('v2.evaluations.customers.search') }}?q=${encodeURIComponent(this.query)}`, {
                                        headers: { 'Accept': 'application/json' }
                                    })
                                    .then(res => res.json())
                                    .then(data => {
                                        this.results = data;
                                        this.isOpen = true;
                                        this.isLoading = false;
                                    })
                                    .catch(err => {
                                        console.error('Error fetching customers:', err);
                                        this.isLoading = false;
                                    });
                                }, 200);
                            },
                            select(customer) {
                                $wire.selectCustomer(customer.id);
                                this.isOpen = false;
                                this.query = '';
                            }
                        }" @click.outside="isOpen = false" class="relative">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Cari Nama Nasabah / KTP / Telepon</label>
                    <div class="relative">
                        <input type="text" x-model="query" @input="search()"
                            @focus="if (query.trim().length > 0) isOpen = true"
                            placeholder="Mulai ketik nama nasabah untuk melihat saran..."
                            class="w-full p-2.5 pr-10 text-sm bg-white border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                            autocomplete="off">

                        <!-- Loading spinner -->
                        <div x-show="isLoading"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                                </circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                        </div>
                    </div>

                    <!-- JSON Auto-suggestions Dropdown -->
                    <div x-show="isOpen && query.trim().length > 0" x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="absolute z-50 w-full mt-1.5 bg-white rounded-xl shadow-2xl border border-gray-200 overflow-hidden max-h-72 overflow-y-auto divide-y divide-gray-100">

                        <template x-for="customer in results" :key="customer.id">
                            <div @click="select(customer)"
                                class="p-3 hover:bg-blue-50 cursor-pointer flex justify-between items-center transition-colors group">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-bold text-gray-900 group-hover:text-blue-600"
                                            x-text="customer.name"></p>
                                        <span class="text-[10px] font-mono px-1.5 py-0.5 bg-gray-100 text-gray-600 rounded"
                                            x-show="customer.identity_number"
                                            x-text="'KTP: ' + customer.identity_number"></span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        <span x-show="customer.phone_number"
                                            x-text="'HP: ' + customer.phone_number + ' • '"></span>
                                        <span x-text="customer.address || 'Alamat belum diisi'"></span>
                                    </p>
                                </div>
                                <span
                                    class="text-xs font-semibold text-blue-600 bg-blue-50 group-hover:bg-blue-600 group-hover:text-white px-3 py-1.5 rounded-lg transition-all">
                                    Pilih
                                </span>
                            </div>
                        </template>

                        <div x-show="!isLoading && results.length === 0"
                            class="p-4 text-center text-xs text-gray-500 italic">
                            Tidak ada nasabah yang cocok dengan "<span x-text="query"
                                class="font-semibold text-gray-700"></span>"
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- 2. Assignment & Details -->
        <div class="bg-white/90 p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <span
                    class="flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-bold">2</span>
                Penugasan Account Officer & Detail Awal
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama AO <span
                            class="text-red-500">*</span></label>
                    <select wire:model="user_id" disabled
                        class="w-full p-2.5 text-sm bg-gray-100 border border-gray-300 rounded-lg text-gray-700 cursor-not-allowed">
                        <option value="">-- Pilih Account Officer --</option>
                        @foreach($aoUsers as $ao)
                            <option value="{{ $ao->id }}">{{ $ao->name }} ({{ $ao->code ?? 'AO' }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Office Branch <span
                            class="text-red-500">*</span></label>
                    <select wire:model="office_branch" disabled
                        class="w-full p-2.5 text-sm bg-gray-100 border border-gray-300 rounded-lg text-gray-700 cursor-not-allowed">
                        @foreach($availableBranches as $branch)
                            <option value="{{ $branch }}">{{ $branch }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
            <a href="{{ route('v2.evaluations.index') }}"
                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                Batal
            </a>
            <button type="button" @click="showConfirmModal = true" @disabled(!$customer_id || !$user_id)
                class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-md hover:shadow-blue-500/20 transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Buat Draft & Buka Evaluasi
            </button>
        </div>

        <!-- Confirmation Modal: "Apakah data sudah benar?" -->
        <template x-teleport="body">
            <div x-show="showConfirmModal" x-cloak
                class="fixed inset-0 z-[100] w-screen h-screen overflow-y-auto flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-md"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">

                <div @click.outside="showConfirmModal = false"
                    class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full p-6 md:p-8 space-y-6 border border-gray-100 relative z-10"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-2">

                    <!-- Header -->
                    <div class="flex items-start gap-4">
                        <div
                            class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 shadow-sm border border-blue-100">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                </path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-gray-900">Apakah Data Sudah Benar?</h3>
                            <p class="text-sm text-gray-500 mt-1">Pastikan seluruh informasi nasabah dan detail evaluasi
                                di bawah sudah sesuai sebelum membuka draft evaluasi.</p>
                        </div>
                    </div>

                    <!-- Customer Details Card in Modal -->
                    @if($selectedCustomer)
                        <div
                            class="bg-gradient-to-br from-blue-50/50 via-gray-50 to-indigo-50/30 rounded-2xl p-5 border border-blue-100 shadow-sm space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-gray-200/80">
                                <span
                                    class="text-xs font-bold uppercase tracking-wider text-blue-800 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                    Informasi Nasabah
                                </span>
                                <span
                                    class="px-2.5 py-1 bg-blue-100 text-blue-700 font-semibold rounded-full text-xs flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                                    Terverifikasi
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                <div class="bg-white/80 p-3 rounded-xl border border-gray-100">
                                    <span class="text-xs text-gray-500 block mb-0.5">Nama Nasabah:</span>
                                    <span
                                        class="font-extrabold text-gray-900 text-base">{{ $selectedCustomer->name }}</span>
                                </div>
                                <div class="bg-white/80 p-3 rounded-xl border border-gray-100">
                                    <span class="text-xs text-gray-500 block mb-0.5">No. KTP / Identitas:</span>
                                    <span
                                        class="font-mono font-bold text-gray-900 text-sm tracking-wide">{{ $selectedCustomer->identity_number }}</span>
                                </div>
                                <div class="bg-white/80 p-3 rounded-xl border border-gray-100">
                                    <span class="text-xs text-gray-500 block mb-0.5">Nomor Telepon:</span>
                                    <span
                                        class="font-semibold text-gray-800">{{ $selectedCustomer->phone_number ?: '-' }}</span>
                                </div>
                                <div class="bg-white/80 p-3 rounded-xl border border-gray-100">
                                    <span class="text-xs text-gray-500 block mb-0.5">Alamat:</span>
                                    <span
                                        class="font-medium text-gray-800 leading-relaxed truncate block">{{ $selectedCustomer->address ?: '-' }}</span>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-gray-200/80 grid grid-cols-2 gap-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="text-gray-500">Office Branch :</span>
                                    <span
                                        class="font-bold text-gray-900 bg-white px-2.5 py-1 rounded-lg border border-gray-200">{{ $office_branch }}</span>
                                </div>
                                <div class="flex items-center gap-2 justify-end">
                                    <span class="text-gray-500">Account Officer:</span>
                                    <span
                                        class="font-bold text-gray-900 bg-white px-2.5 py-1 rounded-lg border border-gray-200">{{ auth()->user()->name ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Actions -->
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="showConfirmModal = false"
                            class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-all shadow-sm">
                            Periksa Kembali
                        </button>
                        <button type="button" wire:click="createEvaluation"
                            class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-xl hover:bg-blue-700 shadow-lg hover:shadow-blue-500/25 transition-all flex items-center gap-2">
                            <span>Ya, Data Sudah Benar</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </form>
</div>