<?php

namespace App\Livewire\EvaluationsV2\Stages;

use App\Http\Requests\EvaluationV2\SaveDataRequest;
use App\Models\EconomicSector;
use App\Models\EvaluationV2;
use App\Models\NonBankThirdParty;
use App\Services\Evaluations\DataStageService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class DataStage extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public EvaluationV2 $evaluation;
    public bool $isReadOnly = false;

    // Loan details
    public string $office_branch = 'Kantor Pusat';
    public ?string $evaluation_date = null;
    public string $loan_type = 'Pinjaman Angsuran';
    public $loan_amount = 0;
    public ?int $loan_term_months = 0;
    public $loan_interest_rate = 0;
    public string $loan_scheme = 'Modal Kerja';
    public string $loan_purpose = '';
    public string $seasonal_loan_repayment_source = '';

    // Investment scheme details
    public $investment_plan_cost = 0;
    public $investment_available_funds = 0;
    public $investment_required_funds = 0;

    // Old loan details
    public $old_loan_amount = null;
    public ?int $old_loan_term_months = null;
    public $old_loan_interest_rate = null;
    public ?string $old_loan_type = '';
    public ?string $old_loan_purpose = '';
    public ?string $old_seasonal_loan_repayment_source = '';

    // Multiple previous loans (for Nasabah Lama)
    public array $previous_loans = [];

    // Customer profile & demographic
    public string $customer_type = 'Perorangan';
    public string $customer_status = 'Nasabah Baru';
    public string $customer_profile = '';
    public $customer_dependents = 0;
    public string $economic_sector = '';
    public string $economic_sector_code = '';
    public string $non_bank_third_party = 'Perseorangan (Penduduk)';
    public string $non_bank_third_party_code = '9000';

    // Employment
    public string $customer_employment_status = '';
    public string $customer_employee_status = '';
    public string $customer_company_name = '';
    public string $customer_company_address = '';
    public string $customer_company_phone = '';
    public string $customer_company_position = '';
    public string $customer_company_years = '';
    public string $customer_company_sector = '';
    public string $customer_company_employee_count = '';
    public string $customer_company_salary_frequency = 'Bulanan';
    public ?string $customer_company_payday = null;

    // Dual Status / Primary Income Source
    public string $primary_income_source = 'Usaha';

    // Entrepreneurship / Business
    public string $customer_entrepreneurship_status = '';
    public string $customer_entreprenuership_type = '';
    public string $customer_entreprenuership_name = '';
    public string $customer_entreprenuership_legality = 'Tidak Berbadan Usaha';
    public string $customer_entreprenuership_ownership = 'Milik Sendiri';
    public ?int $customer_entreprenuership_year = null;
    public string $customer_entreprenuership_tax_id = '';
    public string $customer_entreprenuership_legality_id = '';
    public string $customer_entreprenuership_legality_register_id = '';
    public string $customer_entreprenuership_description = '';
    public string $customer_entreprenuership_products = '';
    public string $customer_entreprenuership_place_status = 'Milik Sendiri';
    public string $customer_entreprenuership_phone = '';
    public string $customer_entreprenuership_employee_count = '';

    // Location
    public string $business_latitude = '';
    public string $business_longitude = '';
    public string $business_village = '';
    public string $business_district = '';
    public string $business_regency = '';
    public string $business_province = '';
    public ?float $path_distance = null;

    // Customer House Address & Location
    public string $customer_address = '';
    public string $customer_village = '';
    public string $customer_district = '';
    public string $customer_regency = '';
    public string $customer_province = '';
    public string $customer_latitude = '';
    public string $customer_longitude = '';
    public ?float $customer_path_distance = null;

    // Existing saved photo filenames
    public ?string $business_legality_path = null;
    public ?string $business_detail_1_path = null;
    public ?string $business_detail_2_path = null;
    public ?string $business_detail_3_path = null;
    public ?string $business_location_image_path = null;

    // Livewire Temporary Uploaded Files
    public $photo_legality = null;
    public $photo_detail_1 = null;
    public $photo_detail_2 = null;
    public $photo_detail_3 = null;
    public $photo_location_map = null;

    // Guarantors
    public array $guarantors = [];

    // Document checklist
    public array $document_checklist = [];

    public function mount(EvaluationV2 $evaluation, bool $isReadOnly = false): void
    {
        $this->evaluation = $evaluation->load(['customer', 'user', 'guarantors']);
        $this->isReadOnly = $isReadOnly;

        $this->office_branch = $this->evaluation->office_branch ?? 'Kantor Pusat';
        $this->evaluation_date = $this->evaluation->evaluation_date?->format('Y-m-d') ?? now()->format('Y-m-d');
        $this->loan_type = $this->evaluation->loan_type ?? 'Pinjaman Angsuran';
        $this->loan_amount = $this->evaluation->loan_amount ?? 0;
        $this->loan_term_months = (int) ($this->evaluation->loan_term_months ?? 0);
        $this->loan_interest_rate = (float) ($this->evaluation->loan_interest_rate ?? 0);
        if (!$this->evaluation->isStageCompleted('data') && $this->loan_amount == 0 && $this->loan_term_months == 12 && $this->loan_interest_rate == 12) {
            $this->loan_term_months = 0;
            $this->loan_interest_rate = 0;
        }
        $this->loan_scheme = $this->evaluation->loan_scheme ?: 'Modal Kerja';
        $this->loan_purpose = (string) $this->evaluation->loan_purpose;
        $this->seasonal_loan_repayment_source = (string) $this->evaluation->seasonal_loan_repayment_source;

        $this->investment_plan_cost = $this->evaluation->investment_plan_cost ?? 0;
        $this->investment_available_funds = $this->evaluation->investment_available_funds ?? 0;
        $this->investment_required_funds = $this->evaluation->investment_required_funds ?? 0;

        if ($this->loan_scheme === 'Investasi') {
            if ($this->investment_plan_cost > 0 || $this->investment_available_funds > 0) {
                $this->investment_required_funds = max(0, ((float) $this->investment_plan_cost) - ((float) $this->investment_available_funds));
            } elseif ($this->loan_amount > 0 && $this->investment_required_funds == 0) {
                $this->investment_required_funds = $this->loan_amount;
            }
        }

        $this->old_loan_amount = $this->evaluation->old_loan_amount;
        $this->old_loan_term_months = $this->evaluation->old_loan_term_months;
        $this->old_loan_interest_rate = $this->evaluation->old_loan_interest_rate;
        $this->old_loan_type = (string) $this->evaluation->old_loan_type;
        $this->old_loan_purpose = (string) $this->evaluation->old_loan_purpose;
        $this->old_seasonal_loan_repayment_source = (string) $this->evaluation->old_seasonal_loan_repayment_source;

        $this->customer_type = $this->evaluation->customer_type ?? 'Perorangan';
        $this->customer_status = $this->evaluation->customer_status ?? 'Nasabah Baru';

        if (!empty($this->evaluation->previous_loans) && is_array($this->evaluation->previous_loans)) {
            $this->previous_loans = array_values(array_map(function ($p) {
                if (!isset($p['repayment_record']) || trim((string) $p['repayment_record']) === '') {
                    $p['repayment_record'] = 'Lancar, tidak pernah terlambat';
                }
                return $p;
            }, $this->evaluation->previous_loans));
        } elseif ($this->customer_status === 'Nasabah Lama' && ($this->old_loan_amount || $this->old_loan_type)) {
            $this->previous_loans = [
                [
                    'loan_scheme' => 'Modal Kerja',
                    'loan_type' => $this->old_loan_type ?: 'Pinjaman Angsuran',
                    'loan_amount' => $this->old_loan_amount,
                    'loan_term_months' => $this->old_loan_term_months ?? 0,
                    'loan_interest_rate' => $this->old_loan_interest_rate ?? 0,
                    'loan_purpose' => $this->old_loan_purpose,
                    'seasonal_loan_repayment_source' => $this->old_seasonal_loan_repayment_source,
                    'repayment_record' => 'Lancar, tidak pernah terlambat',
                ]
            ];
        } elseif ($this->customer_status === 'Nasabah Lama') {
            $this->previous_loans = [
                [
                    'loan_scheme' => 'Modal Kerja',
                    'loan_type' => 'Pinjaman Angsuran',
                    'loan_amount' => 0,
                    'loan_term_months' => 0,
                    'loan_interest_rate' => 0,
                    'loan_purpose' => '',
                    'seasonal_loan_repayment_source' => '',
                    'repayment_record' => 'Lancar, tidak pernah terlambat',
                ]
            ];
        } else {
            $this->previous_loans = [];
        }
        $this->customer_profile = (string) $this->evaluation->customer_profile;
        $this->customer_dependents = $this->evaluation->customer_dependents !== null ? (int) $this->evaluation->customer_dependents : 0;
        $this->economic_sector = (string) $this->evaluation->economic_sector;
        $this->economic_sector_code = (string) $this->evaluation->economic_sector_code;
        $this->non_bank_third_party = (string) ($this->evaluation->non_bank_third_party ?: 'Perseorangan (Penduduk)');
        $this->non_bank_third_party_code = (string) ($this->evaluation->non_bank_third_party_code ?: '9000');

        $this->customer_employment_status = (string) ($this->evaluation->customer_employment_status ?? '');
        $this->customer_employee_status = (string) $this->evaluation->customer_employee_status;
        $this->customer_company_name = (string) $this->evaluation->customer_company_name;
        $this->customer_company_address = (string) $this->evaluation->customer_company_address;
        $this->customer_company_phone = (string) $this->evaluation->customer_company_phone;
        $this->customer_company_position = (string) $this->evaluation->customer_company_position;
        $this->customer_company_years = (string) $this->evaluation->customer_company_years;
        $this->customer_company_sector = (string) $this->evaluation->customer_company_sector;
        $this->customer_company_employee_count = (string) $this->evaluation->customer_company_employee_count;
        $this->customer_company_salary_frequency = $this->evaluation->customer_company_salary_frequency ?? 'Bulanan';
        $this->customer_company_payday = $this->evaluation->customer_company_payday?->format('Y-m-d');

        $this->primary_income_source = (string) ($this->evaluation->primary_income_source ?: 'Usaha');

        $this->customer_entrepreneurship_status = (string) ($this->evaluation->customer_entrepreneurship_status ?? '');
        $this->customer_entreprenuership_type = (string) $this->evaluation->customer_entreprenuership_type;
        $this->customer_entreprenuership_name = (string) $this->evaluation->customer_entreprenuership_name;
        $this->customer_entreprenuership_legality = $this->evaluation->customer_entreprenuership_legality ?: 'Tidak Berbadan Usaha';
        $this->customer_entreprenuership_ownership = $this->evaluation->customer_entreprenuership_ownership ?: 'Milik Sendiri';
        $this->customer_entreprenuership_year = $this->evaluation->customer_entreprenuership_year;
        $this->customer_entreprenuership_tax_id = (string) $this->evaluation->customer_entreprenuership_tax_id;
        $this->customer_entreprenuership_legality_id = (string) $this->evaluation->customer_entreprenuership_legality_id;
        $this->customer_entreprenuership_legality_register_id = (string) $this->evaluation->customer_entreprenuership_legality_register_id;
        $this->customer_entreprenuership_description = (string) $this->evaluation->customer_entreprenuership_description;
        $this->customer_entreprenuership_products = (string) $this->evaluation->customer_entreprenuership_products;
        $this->customer_entreprenuership_place_status = $this->evaluation->customer_entreprenuership_place_status ?: 'Milik Sendiri';
        $this->customer_entreprenuership_phone = (string) $this->evaluation->customer_entreprenuership_phone;
        $this->customer_entreprenuership_employee_count = (string) $this->evaluation->customer_entreprenuership_employee_count;

        $this->business_latitude = (string) $this->evaluation->business_latitude;
        $this->business_longitude = (string) $this->evaluation->business_longitude;
        $this->business_village = (string) $this->evaluation->business_village;
        $this->business_district = (string) $this->evaluation->business_district;
        $this->business_regency = (string) $this->evaluation->business_regency;
        $this->business_province = (string) $this->evaluation->business_province;
        $this->path_distance = $this->evaluation->path_distance ? (float) $this->evaluation->path_distance : null;

        $this->business_legality_path = $this->evaluation->business_legality_path;
        $this->business_detail_1_path = $this->evaluation->business_detail_1_path;
        $this->business_detail_2_path = $this->evaluation->business_detail_2_path;
        $this->business_detail_3_path = $this->evaluation->business_detail_3_path;
        $this->business_location_image_path = $this->evaluation->business_location_image_path;

        $this->guarantors = $this->evaluation->guarantors->map(fn($g) => [
            'name' => $g->name,
            'relationship' => $g->relationship ?? '',
        ])->toArray();

        $this->document_checklist = (array) ($this->evaluation->document_checklist ?? []);

        // Initialize customer house address & location
        $customer = $this->evaluation->customer;
        if ($customer) {
            $this->customer_address = (string) ($customer->address ?? '');
            $this->customer_village = (string) ($customer->village ?? '');
            $this->customer_district = (string) ($customer->district ?? '');
            $this->customer_regency = (string) ($customer->regency ?? '');
            $this->customer_province = (string) ($customer->province ?? '');
            $this->customer_latitude = (string) ($customer->latitude ?? '');
            $this->customer_longitude = (string) ($customer->longitude ?? '');
            $this->customer_path_distance = $customer->path_distance !== null ? (float) $customer->path_distance : null;
            if ($this->customer_path_distance === null && !empty($this->customer_latitude) && !empty($this->customer_longitude)) {
                $this->calculateCustomerDistance();
            }
        }
    }

    public function updatedInvestmentPlanCost($value): void
    {
        $this->recalculateInvestmentFunds();
    }

    public function updatedInvestmentAvailableFunds($value): void
    {
        $this->recalculateInvestmentFunds();
    }

    public function updatedLoanScheme($value): void
    {
        if ($value === 'Investasi') {
            $this->recalculateInvestmentFunds();
        }
    }

    public function recalculateInvestmentFunds(): void
    {
        if ($this->loan_scheme !== 'Investasi') {
            return;
        }

        $cost = (float) str_replace(['.', ','], '', (string) ($this->investment_plan_cost ?? 0));
        $avail = (float) str_replace(['.', ','], '', (string) ($this->investment_available_funds ?? 0));
        $needed = max(0, $cost - $avail);

        $this->investment_required_funds = $needed;
        if ($cost > 0 || $avail > 0) {
            $this->loan_amount = $needed;
        }
        $this->dispatch('money-inputs-refresh');
    }

    public function removePhoto(string $slot): void
    {
        if ($this->isReadOnly) return;

        switch ($slot) {
            case 'legality':
                $this->photo_legality = null;
                $this->business_legality_path = null;
                break;
            case 'detail_1':
                $this->photo_detail_1 = null;
                $this->business_detail_1_path = null;
                break;
            case 'detail_2':
                $this->photo_detail_2 = null;
                $this->business_detail_2_path = null;
                break;
            case 'detail_3':
                $this->photo_detail_3 = null;
                $this->business_detail_3_path = null;
                break;
            case 'map':
                $this->photo_location_map = null;
                $this->business_location_image_path = null;
                break;
        }
    }

    public function addGuarantor(): void
    {
        $this->guarantors[] = ['name' => '', 'relationship' => ''];
    }

    public function removeGuarantor(int $index): void
    {
        unset($this->guarantors[$index]);
        $this->guarantors = array_values($this->guarantors);
    }

    public function updatedEconomicSector(string $val): void
    {
        $sec = EconomicSector::where('name', $val)->first();
        $this->economic_sector_code = $sec ? $sec->code : '';
    }

    public function updatedNonBankThirdParty(string $val): void
    {
        $tp = NonBankThirdParty::where('name', $val)->first();
        $this->non_bank_third_party_code = $tp ? $tp->code : '';
    }

    public function updatedCustomerStatus(string $val): void
    {
        if ($val === 'Nasabah Lama' && empty($this->previous_loans)) {
            $this->addPreviousLoan();
        }
    }

    public function addPreviousLoan(): void
    {
        $this->previous_loans[] = [
            'loan_scheme' => 'Modal Kerja',
            'loan_type' => 'Pinjaman Angsuran',
            'loan_amount' => 0,
            'loan_term_months' => 0,
            'loan_interest_rate' => 0,
            'loan_purpose' => '',
            'seasonal_loan_repayment_source' => '',
            'repayment_record' => 'Lancar, tidak pernah terlambat',
        ];
    }

    public function removePreviousLoan(int $index): void
    {
        unset($this->previous_loans[$index]);
        $this->previous_loans = array_values($this->previous_loans);
    }

    public function updatedCustomerLatitude(): void
    {
        $this->calculateCustomerDistance();
    }

    public function updatedCustomerLongitude(): void
    {
        $this->calculateCustomerDistance();
    }

    public function calculateCustomerDistance(): void
    {
        if (!empty($this->customer_latitude) && !empty($this->customer_longitude)) {
            $branch = $this->office_branch ?: 'Kantor Pusat';
            $officeCoords = [
                'Kantor Pusat' => ['lat' => -7.487391381663846, 'lon' => 112.44006721604295],
                'Kantor Kas Mojosari' => ['lat' => -7.518635412777564, 'lon' => 112.55732458220886],
            ];
            $coords = $officeCoords[$branch] ?? $officeCoords['Kantor Pusat'];
            $this->customer_path_distance = DataStageService::calculateDistance(
                (float) $this->customer_latitude,
                (float) $this->customer_longitude,
                $coords['lat'],
                $coords['lon']
            );
        }
    }

    public function copyLocationFromHouse(): void
    {
        if (empty($this->customer_latitude) || empty($this->customer_longitude)) {
            $this->dispatch('swal:modal', [
                'icon' => 'warning',
                'title' => 'Perhatian',
                'text' => 'Titik koordinat rumah nasabah belum ditentukan.',
            ]);
            return;
        }

        $this->business_latitude = $this->customer_latitude;
        $this->business_longitude = $this->customer_longitude;
        if (!empty($this->customer_village)) $this->business_village = $this->customer_village;
        if (!empty($this->customer_district)) $this->business_district = $this->customer_district;
        if (!empty($this->customer_regency)) $this->business_regency = $this->customer_regency;
        if (!empty($this->customer_province)) $this->business_province = $this->customer_province;
        $this->path_distance = $this->customer_path_distance;

        $this->dispatch('business-location-updated', [
            'lat' => (float) $this->business_latitude,
            'lng' => (float) $this->business_longitude,
        ]);

        $this->dispatch('swal:toast', [
            'icon' => 'success',
            'title' => 'Lokasi usaha berhasil disalin dari alamat rumah',
        ]);
    }

    public function getPreviousLoanInstallment(array $loan): array
    {
        $calculator = app(\App\Services\LoanCalculatorService::class);
        $principal = (float) str_replace(['.', ','], '', (string) ($loan['loan_amount'] ?? 0));
        $rate = (float) str_replace(',', '.', (string) ($loan['loan_interest_rate'] ?? 0));
        $term = (int) ($loan['loan_term_months'] ?? 1);
        $type = (string) ($loan['loan_type'] ?? 'Pinjaman Angsuran');

        return $calculator->calculateInstallment($principal, $rate, $term, $type);
    }

    public function save(): void
    {
        $this->performSave(markCompleted: true);
        session()->flash('stage_success', 'Tahap Data & Pinjaman berhasil disimpan.');
        $this->dispatch('stage-saved', stage: 'data');
    }

    public function autoSave(string $targetStage): void
    {
        if (!$this->isReadOnly) {
            try {
                $this->performSave(markCompleted: false);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('DataStage autoSave error: ' . $e->getMessage());
            }
        }
        $this->dispatch('stage-switched', targetStage: $targetStage);
    }

    protected function performSave(bool $markCompleted = true): void
    {
        $this->authorize('update', $this->evaluation);
        $this->resetErrorBag();
        $this->resetValidation();

        // Auto-fill sector and non bank third party codes if empty
        if ($this->economic_sector && empty($this->economic_sector_code)) {
            $sec = EconomicSector::where('name', $this->economic_sector)->first();
            if ($sec) {
                $this->economic_sector_code = $sec->code;
            }
        }
        if ($this->non_bank_third_party && empty($this->non_bank_third_party_code)) {
            $tp = NonBankThirdParty::where('name', $this->non_bank_third_party)->first();
            if ($tp) {
                $this->non_bank_third_party_code = $tp->code;
            }
        }

        // Sanitize numeric fields
        $cleanLoanAmount = ($this->loan_amount !== null && $this->loan_amount !== '') ? (float) str_replace(['.', ','], '', (string) $this->loan_amount) : null;
        $cleanInterestRate = ($this->loan_interest_rate !== null && $this->loan_interest_rate !== '') ? (float) str_replace(',', '.', (string) $this->loan_interest_rate) : null;
        $cleanLoanTerm = ($this->loan_term_months !== null && $this->loan_term_months !== '') ? (int) $this->loan_term_months : null;
        $cleanDependents = ($this->customer_dependents !== null && $this->customer_dependents !== '') ? (int) $this->customer_dependents : null;

        $cleanInvestmentPlanCost = ($this->loan_scheme === 'Investasi' && $this->investment_plan_cost !== null && $this->investment_plan_cost !== '') ? (float) str_replace(['.', ','], '', (string) $this->investment_plan_cost) : null;
        $cleanInvestmentAvailableFunds = ($this->loan_scheme === 'Investasi' && $this->investment_available_funds !== null && $this->investment_available_funds !== '') ? (float) str_replace(['.', ','], '', (string) $this->investment_available_funds) : null;
        $cleanInvestmentRequiredFunds = ($this->loan_scheme === 'Investasi') ? max(0, ($cleanInvestmentPlanCost ?? 0) - ($cleanInvestmentAvailableFunds ?? 0)) : null;

        if ($this->loan_scheme === 'Investasi' && $cleanInvestmentRequiredFunds !== null && $cleanInvestmentRequiredFunds > 0 && ($cleanLoanAmount === null || $cleanLoanAmount <= 0)) {
            $cleanLoanAmount = $cleanInvestmentRequiredFunds;
            $this->loan_amount = $cleanLoanAmount;
        }

        $validationErrors = [];

        // Investment scheme validation
        if ($this->loan_scheme === 'Investasi') {
            if ($cleanInvestmentPlanCost === null || $cleanInvestmentPlanCost <= 0) {
                $validationErrors['investment_plan_cost'] = 'rencana biaya yang dibutuhkan tidak boleh 0 atau kosong';
            }
            if ($cleanInvestmentAvailableFunds === null || $cleanInvestmentAvailableFunds < 0) {
                $validationErrors['investment_available_funds'] = 'dana yang tersedia saat ini tidak boleh kosong';
            }
        }

        // 1. Plafond Pinjaman
        if ($cleanLoanAmount === null || $cleanLoanAmount <= 0) {
            $validationErrors['loan_amount'] = 'plafond pinjaman tidak boleh 0 atau kosong';
        }

        // 2. Jangka Waktu
        if ($cleanLoanTerm === null || $cleanLoanTerm <= 0) {
            $validationErrors['loan_term_months'] = 'jangka waktu pinjaman tidak boleh 0 atau kosong';
        }

        // 3. Suku Bunga
        if ($cleanInterestRate === null || $cleanInterestRate <= 0) {
            $validationErrors['loan_interest_rate'] = 'suku bunga tidak boleh 0 atau kosong';
        }

        // 4. Tujuan Penggunaan
        if (empty(trim((string) $this->loan_purpose))) {
            $validationErrors['loan_purpose'] = 'tujuan penggunaan tidak boleh kosong';
        }

        // 5. Status Wirausaha or/and Status Kepegawaian must be selected at least one of them
        $isWirausaha = ($this->customer_entrepreneurship_status === 'Wirausaha');
        $isKaryawan = (!empty($this->customer_employment_status) && $this->customer_employment_status !== 'Bukan Karyawan');

        if (!$isWirausaha && !$isKaryawan) {
            $validationErrors['customer_entrepreneurship_status'] = 'status wirausaha atau status kepegawaian harus dipilih minimal salah satu';
        }

        // 6. Sektor Ekonomi
        if (empty(trim((string) $this->economic_sector))) {
            $validationErrors['economic_sector'] = 'sektor ekonomi tidak boleh kosong';
        }

        // 7. Golongan Debitur
        if (empty(trim((string) $this->non_bank_third_party))) {
            $validationErrors['non_bank_third_party'] = 'golongan debitur tidak boleh kosong';
        }

        // 8. Status Kepegawaian and Status Usaha must be filled according to the input
        if ($isKaryawan) {
            if (empty(trim((string) $this->customer_company_name))) {
                $validationErrors['customer_company_name'] = 'nama instansi / perusahaan tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_company_position))) {
                $validationErrors['customer_company_position'] = 'jabatan / posisi tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_company_address))) {
                $validationErrors['customer_company_address'] = 'alamat instansi / perusahaan tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_company_phone))) {
                $validationErrors['customer_company_phone'] = 'nomor telepon kantor tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_employee_status))) {
                $validationErrors['customer_employee_status'] = 'status kepegawaian tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_company_years))) {
                $validationErrors['customer_company_years'] = 'lama bekerja tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_company_sector))) {
                $validationErrors['customer_company_sector'] = 'sektor usaha perusahaan tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_company_employee_count))) {
                $validationErrors['customer_company_employee_count'] = 'jumlah karyawan instansi tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_company_salary_frequency))) {
                $validationErrors['customer_company_salary_frequency'] = 'frekuensi pembayaran gaji tidak boleh kosong';
            }
            if ($this->customer_company_salary_frequency !== 'Harian' && empty($this->customer_company_payday)) {
                $validationErrors['customer_company_payday'] = 'tanggal gajian tidak boleh kosong';
            }
        }

        if ($isWirausaha) {
            if (empty(trim((string) $this->customer_entreprenuership_name))) {
                $validationErrors['customer_entreprenuership_name'] = 'nama tempat usaha tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_entreprenuership_type))) {
                $validationErrors['customer_entreprenuership_type'] = 'bidang / jenis usaha tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_entreprenuership_legality))) {
                $validationErrors['customer_entreprenuership_legality'] = 'legalitas usaha tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_entreprenuership_ownership))) {
                $validationErrors['customer_entreprenuership_ownership'] = 'status kepemilikan usaha tidak boleh kosong';
            }
            if (empty($this->customer_entreprenuership_year) || (int) $this->customer_entreprenuership_year < 1900 || (int) $this->customer_entreprenuership_year > (int) date('Y')) {
                $validationErrors['customer_entreprenuership_year'] = 'tahun mulai beroperasi usaha tidak boleh kosong atau tidak valid';
            }
            if (empty(trim((string) $this->customer_entreprenuership_products))) {
                $validationErrors['customer_entreprenuership_products'] = 'produk / barang yang dijual tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_entreprenuership_place_status))) {
                $validationErrors['customer_entreprenuership_place_status'] = 'status tempat usaha tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_entreprenuership_phone))) {
                $validationErrors['customer_entreprenuership_phone'] = 'nomor telepon tempat usaha tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_entreprenuership_employee_count))) {
                $validationErrors['customer_entreprenuership_employee_count'] = 'jumlah karyawan usaha tidak boleh kosong';
            }
            if (empty(trim((string) $this->customer_entreprenuership_description))) {
                $validationErrors['customer_entreprenuership_description'] = 'deskripsi singkat aktivitas usaha tidak boleh kosong';
            }

            if ($this->customer_entreprenuership_legality === 'Berbadan Usaha') {
                if (empty(trim((string) $this->customer_entreprenuership_tax_id))) {
                    $validationErrors['customer_entreprenuership_tax_id'] = 'NPWP badan usaha tidak boleh kosong';
                }
                if (empty(trim((string) $this->customer_entreprenuership_legality_id))) {
                    $validationErrors['customer_entreprenuership_legality_id'] = 'NIB / SIUP badan usaha tidak boleh kosong';
                }
                if (empty(trim((string) $this->customer_entreprenuership_legality_register_id))) {
                    $validationErrors['customer_entreprenuership_legality_register_id'] = 'TDP / Akta pendirian badan usaha tidak boleh kosong';
                }
            }

            // Enforce Minimum 2 Photos for Wirausaha
            $hasPhoto1 = !empty($this->photo_legality) || !empty($this->business_legality_path);
            $hasPhoto2 = !empty($this->photo_detail_1) || !empty($this->business_detail_1_path);
            $hasPhoto3 = !empty($this->photo_detail_2) || !empty($this->business_detail_2_path);
            $hasPhoto4 = !empty($this->photo_detail_3) || !empty($this->business_detail_3_path);

            $totalPhotos = ($hasPhoto1 ? 1 : 0) + ($hasPhoto2 ? 1 : 0) + ($hasPhoto3 ? 1 : 0) + ($hasPhoto4 ? 1 : 0);

            if ($totalPhotos < 2) {
                $validationErrors['photos'] = 'foto usaha wajib diunggah minimal 2 foto';
            }

            // Lokasi Geotagging
            if (empty($this->business_latitude) || empty($this->business_longitude)) {
                $validationErrors['business_latitude'] = 'titik koordinat lokasi usaha tidak boleh kosong';
            }
        }

        if (!empty($validationErrors)) {
            if ($markCompleted) {
                $firstMessage = reset($validationErrors);
                $this->dispatch('swal:modal', [
                    'icon' => 'warning',
                    'title' => 'Perhatian',
                    'text' => $firstMessage,
                ]);
            }
            throw ValidationException::withMessages($validationErrors);
        }

        // Process File Uploads to disk 'local'
        if ($this->photo_legality) {
            $filename = time() . '_legality_' . uniqid() . '.' . $this->photo_legality->getClientOriginalExtension();
            $this->photo_legality->storeAs('evaluations/photos', $filename, 'local');
            $this->business_legality_path = $filename;
            $this->photo_legality = null;
        }
        if ($this->photo_detail_1) {
            $filename = time() . '_detail1_' . uniqid() . '.' . $this->photo_detail_1->getClientOriginalExtension();
            $this->photo_detail_1->storeAs('evaluations/photos', $filename, 'local');
            $this->business_detail_1_path = $filename;
            $this->photo_detail_1 = null;
        }
        if ($this->photo_detail_2) {
            $filename = time() . '_detail2_' . uniqid() . '.' . $this->photo_detail_2->getClientOriginalExtension();
            $this->photo_detail_2->storeAs('evaluations/photos', $filename, 'local');
            $this->business_detail_2_path = $filename;
            $this->photo_detail_2 = null;
        }
        if ($this->photo_detail_3) {
            $filename = time() . '_detail3_' . uniqid() . '.' . $this->photo_detail_3->getClientOriginalExtension();
            $this->photo_detail_3->storeAs('evaluations/photos', $filename, 'local');
            $this->business_detail_3_path = $filename;
            $this->photo_detail_3 = null;
        }
        if ($this->photo_location_map) {
            $filename = 'map_' . time() . '_' . uniqid() . '.' . $this->photo_location_map->getClientOriginalExtension();
            $this->photo_location_map->storeAs('evaluations/map', $filename, 'local');
            $this->business_location_image_path = $filename;
            $this->photo_location_map = null;
        }

        // Adjust primary income source automatically if single source
        if ($this->customer_entrepreneurship_status === 'Wirausaha' && $this->customer_employment_status === 'Bukan Karyawan') {
            $this->primary_income_source = 'Usaha';
        } elseif ($this->customer_entrepreneurship_status === 'Bukan Wirausaha' && $this->customer_employment_status !== 'Bukan Karyawan') {
            $this->primary_income_source = 'Gaji';
        }

        // Clear hidden form fields when status is false/hidden
        if ($this->customer_entrepreneurship_status !== 'Wirausaha') {
            $this->business_latitude = '';
            $this->business_longitude = '';
            $this->business_village = '';
            $this->business_district = '';
            $this->business_regency = '';
            $this->business_province = '';
            $this->path_distance = null;
            $this->business_legality_path = null;
            $this->business_detail_1_path = null;
            $this->business_detail_2_path = null;
            $this->business_detail_3_path = null;
            $this->business_location_image_path = null;
            $this->customer_entreprenuership_name = '';
            $this->customer_entreprenuership_type = '';
            $this->customer_entreprenuership_year = null;
            $this->customer_entreprenuership_products = '';
            $this->customer_entreprenuership_phone = '';
            $this->customer_entreprenuership_employee_count = '';
            $this->customer_entreprenuership_description = '';
            $this->customer_entreprenuership_tax_id = '';
            $this->customer_entreprenuership_legality_id = '';
            $this->customer_entreprenuership_legality_register_id = '';
        }

        if (empty($this->customer_employment_status) || $this->customer_employment_status === 'Bukan Karyawan') {
            $this->customer_company_name = '';
            $this->customer_company_position = '';
            $this->customer_company_address = '';
            $this->customer_company_phone = '';
            $this->customer_employee_status = '';
            $this->customer_company_years = '';
            $this->customer_company_sector = '';
            $this->customer_company_employee_count = '';
            $this->customer_company_salary_frequency = 'Bulanan';
            $this->customer_company_payday = null;
        }

        // Process previous loans for Nasabah Lama
        $cleanPreviousLoans = [];
        if ($this->customer_status === 'Nasabah Lama') {
            foreach ($this->previous_loans as $pLoan) {
                $amt = (isset($pLoan['loan_amount']) && $pLoan['loan_amount'] !== '') ? (float) str_replace(['.', ','], '', (string) $pLoan['loan_amount']) : null;
                $rate = (isset($pLoan['loan_interest_rate']) && $pLoan['loan_interest_rate'] !== '') ? (float) str_replace(',', '.', (string) $pLoan['loan_interest_rate']) : null;
                $term = (isset($pLoan['loan_term_months']) && $pLoan['loan_term_months'] !== '') ? (int) $pLoan['loan_term_months'] : null;
                $purpose = isset($pLoan['loan_purpose']) && trim((string) $pLoan['loan_purpose']) !== '' ? trim((string) $pLoan['loan_purpose']) : null;
                $seasonSource = isset($pLoan['seasonal_loan_repayment_source']) && trim((string) $pLoan['seasonal_loan_repayment_source']) !== '' ? trim((string) $pLoan['seasonal_loan_repayment_source']) : null;
                $repaymentRecord = isset($pLoan['repayment_record'])
                    ? (trim((string) $pLoan['repayment_record']) !== '' ? trim((string) $pLoan['repayment_record']) : null)
                    : 'Lancar, tidak pernah terlambat';
                $cleanPreviousLoans[] = [
                    'loan_scheme' => $pLoan['loan_scheme'] ?? 'Modal Kerja',
                    'loan_type' => $pLoan['loan_type'] ?? 'Pinjaman Angsuran',
                    'loan_amount' => $amt,
                    'loan_term_months' => $term,
                    'loan_interest_rate' => $rate,
                    'loan_purpose' => $purpose,
                    'seasonal_loan_repayment_source' => $seasonSource,
                    'repayment_record' => $repaymentRecord,
                ];
            }
        } else {
            $this->previous_loans = [];
            $this->old_loan_amount = null;
            $this->old_loan_term_months = null;
            $this->old_loan_interest_rate = null;
            $this->old_loan_type = '';
            $this->old_loan_purpose = '';
            $this->old_seasonal_loan_repayment_source = '';
        }

        // Sync legacy columns with the first previous loan for backwards compatibility
        $firstPrev = $cleanPreviousLoans[0] ?? null;
        if ($firstPrev) {
            $this->old_loan_amount = $firstPrev['loan_amount'];
            $this->old_loan_term_months = $firstPrev['loan_term_months'];
            $this->old_loan_interest_rate = $firstPrev['loan_interest_rate'];
            $this->old_loan_type = $firstPrev['loan_type'];
            $this->old_loan_purpose = $firstPrev['loan_purpose'] ?? '';
            $this->old_seasonal_loan_repayment_source = $firstPrev['seasonal_loan_repayment_source'] ?? '';
        } elseif ($this->customer_status !== 'Nasabah Lama') {
            $this->old_loan_amount = null;
            $this->old_loan_term_months = null;
            $this->old_loan_interest_rate = null;
            $this->old_loan_type = '';
            $this->old_loan_purpose = '';
            $this->old_seasonal_loan_repayment_source = '';
        }

        $payload = [
            'customer_id' => $this->evaluation->customer_id,
            'user_id' => $this->evaluation->user_id,
            'evaluation_date' => $this->evaluation_date,
            'loan_type' => $this->loan_type,
            'loan_amount' => $cleanLoanAmount,
            'loan_term_months' => $cleanLoanTerm,
            'loan_interest_rate' => $cleanInterestRate,
            'loan_scheme' => $this->loan_scheme,
            'loan_purpose' => trim((string) $this->loan_purpose) !== '' ? trim((string) $this->loan_purpose) : null,
            'seasonal_loan_repayment_source' => trim((string) $this->seasonal_loan_repayment_source) !== '' ? trim((string) $this->seasonal_loan_repayment_source) : null,
            'investment_plan_cost' => $cleanInvestmentPlanCost,
            'investment_available_funds' => $cleanInvestmentAvailableFunds,
            'investment_required_funds' => $cleanInvestmentRequiredFunds,
            'office_branch' => $this->office_branch ?: 'Kantor Pusat',

            'old_loan_amount' => $this->old_loan_amount ? (float) str_replace(['.', ','], '', (string) $this->old_loan_amount) : null,
            'old_loan_term_months' => $this->old_loan_term_months ? (int) $this->old_loan_term_months : null,
            'old_loan_interest_rate' => ($this->old_loan_interest_rate !== null && $this->old_loan_interest_rate !== '') ? (float) str_replace(',', '.', (string) $this->old_loan_interest_rate) : null,
            'old_loan_type' => $this->old_loan_type ?: null,
            'old_loan_purpose' => $this->old_loan_purpose ?: null,
            'old_seasonal_loan_repayment_source' => $this->old_seasonal_loan_repayment_source ?: null,
            'previous_loans' => !empty($cleanPreviousLoans) ? $cleanPreviousLoans : null,

            'customer_type' => $this->customer_type,
            'customer_status' => $this->customer_status,
            'customer_profile' => $this->customer_profile ?: null,
            'customer_dependents' => $cleanDependents,
            'economic_sector' => $this->economic_sector ?: null,
            'economic_sector_code' => $this->economic_sector_code ?: null,
            'non_bank_third_party' => $this->non_bank_third_party ?: null,
            'non_bank_third_party_code' => $this->non_bank_third_party_code ?: null,

            'customer_employment_status' => $this->customer_employment_status ?: null,
            'customer_employee_status' => $this->customer_employee_status ?: null,
            'customer_company_name' => $this->customer_company_name ?: null,
            'customer_company_address' => $this->customer_company_address ?: null,
            'customer_company_phone' => $this->customer_company_phone ?: null,
            'customer_company_position' => $this->customer_company_position ?: null,
            'customer_company_years' => $this->customer_company_years ?: null,
            'customer_company_sector' => $this->customer_company_sector ?: null,
            'customer_company_employee_count' => $this->customer_company_employee_count ?: null,
            'customer_company_salary_frequency' => $this->customer_company_salary_frequency ?: 'Bulanan',
            'customer_company_payday' => $this->customer_company_payday ?: null,

            'primary_income_source' => $this->primary_income_source ?: null,

            'customer_entrepreneurship_status' => $this->customer_entrepreneurship_status ?: null,
            'customer_entreprenuership_type' => $this->customer_entreprenuership_type ?: null,
            'customer_entreprenuership_name' => $this->customer_entreprenuership_name ?: null,
            'customer_entreprenuership_legality' => $this->customer_entreprenuership_legality ?: null,
            'customer_entreprenuership_ownership' => $this->customer_entreprenuership_ownership ?: null,
            'customer_entreprenuership_year' => $this->customer_entreprenuership_year ? (int) $this->customer_entreprenuership_year : null,
            'customer_entreprenuership_tax_id' => $this->customer_entreprenuership_tax_id ?: null,
            'customer_entreprenuership_legality_id' => $this->customer_entreprenuership_legality_id ?: null,
            'customer_entreprenuership_legality_register_id' => $this->customer_entreprenuership_legality_register_id ?: null,
            'customer_entreprenuership_description' => $this->customer_entreprenuership_description ?: null,
            'customer_entreprenuership_products' => $this->customer_entreprenuership_products ?: null,
            'customer_entreprenuership_place_status' => $this->customer_entreprenuership_place_status ?: null,
            'customer_entreprenuership_phone' => $this->customer_entreprenuership_phone ?: null,
            'customer_entreprenuership_employee_count' => $this->customer_entreprenuership_employee_count ?: null,

            'business_latitude' => $this->business_latitude ?: null,
            'business_longitude' => $this->business_longitude ?: null,
            'business_village' => $this->business_village ?: null,
            'business_district' => $this->business_district ?: null,
            'business_regency' => $this->business_regency ?: null,
            'business_province' => $this->business_province ?: null,
            'path_distance' => $this->path_distance ?: null,

            'customer_address' => $this->customer_address ?: null,
            'customer_village' => $this->customer_village ?: null,
            'customer_district' => $this->customer_district ?: null,
            'customer_regency' => $this->customer_regency ?: null,
            'customer_province' => $this->customer_province ?: null,
            'customer_latitude' => $this->customer_latitude ?: null,
            'customer_longitude' => $this->customer_longitude ?: null,
            'customer_path_distance' => $this->customer_path_distance ?: null,

            'business_legality_path' => $this->business_legality_path ?: null,
            'business_detail_1_path' => $this->business_detail_1_path ?: null,
            'business_detail_2_path' => $this->business_detail_2_path ?: null,
            'business_detail_3_path' => $this->business_detail_3_path ?: null,
            'business_location_image_path' => $this->business_location_image_path ?: null,

            'guarantors' => array_filter($this->guarantors, fn($g) => !empty($g['name'])),
            'document_checklist' => $this->document_checklist,
        ];

        // Validate via SaveDataRequest rules
        $saveRequest = new SaveDataRequest();
        $saveRequest->merge($payload);
        $rules = $saveRequest->rules($payload);
        try {
            $validated = validator($payload, $rules, $saveRequest->messages(), $saveRequest->attributes())->validate();
        } catch (ValidationException $e) {
            if ($markCompleted) {
                $firstMessage = collect($e->validator->errors()->all())->first();
                $this->dispatch('swal:modal', [
                    'icon' => 'warning',
                    'title' => 'Perhatian',
                    'text' => $firstMessage,
                ]);
            }
            throw $e;
        }

        $service = app(DataStageService::class);
        $result = $service->save($this->evaluation, $validated, markCompleted: $markCompleted);

        $this->evaluation = $result->evaluation;
        $this->path_distance = $this->evaluation->path_distance ? (float) $this->evaluation->path_distance : null;
        if ($this->evaluation->customer) {
            $this->customer_path_distance = $this->evaluation->customer->path_distance !== null ? (float) $this->evaluation->customer->path_distance : null;
        }
    }

    /**
     * Compute real-time installment calculations based on officer input.
     */
    public function getInstallmentCalculationProperty(): array
    {
        $calculator = app(\App\Services\LoanCalculatorService::class);
        $principal = (float) str_replace(['.', ','], '', (string) ($this->loan_amount ?: 0));
        $rate = (float) ($this->loan_interest_rate ?: 0);
        $term = (int) ($this->loan_term_months ?: 0);

        return $calculator->calculateInstallment($principal, $rate, $term, $this->loan_type ?: 'Pinjaman Angsuran');
    }

    public function render()
    {
        return view('livewire.evaluations-v2.stages.data-stage', [
            'economicSectors' => EconomicSector::all(),
            'nonBankThirdParties' => NonBankThirdParty::all(),
            'availableBranches' => ['Kantor Pusat', 'Kantor Cabang', 'Kantor Kas Mojosari'],
            'installmentCalc' => $this->installmentCalculation,
        ]);
    }
}
