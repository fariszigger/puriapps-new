<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Stages\DataStage;
use App\Models\Customer;
use App\Models\EconomicSector;
use App\Models\EvaluationV2;
use App\Models\NonBankThirdParty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2Stage1EntrepreneurTest extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = ['view evaluations', 'create evaluations', 'update evaluations'];
        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $aoRole->syncPermissions($permissions);

        $this->ao = User::factory()->create([
            'office_branch' => 'Kantor Pusat',
        ]);
        $this->ao->assignRole('AO');

        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'identity_number' => '3515081234567890',
            'phone_number' => '081234567890',
            'address' => 'Jl. Pahlawan No. 12, Mojokerto',
            'user_id' => $this->ao->id,
        ]);

        EconomicSector::firstOrCreate(['name' => 'Perdagangan Besar dan Eceran', 'code' => '5100']);
        NonBankThirdParty::firstOrCreate(['name' => 'Perseorangan (Penduduk)', 'code' => '9000']);
    }

    protected function applyValidDefaults($test)
    {
        return $test
            ->set('evaluation_date', '2026-10-05')
            ->set('loan_scheme', 'Modal Kerja')
            ->set('loan_type', 'Pinjaman Angsuran')
            ->set('loan_amount', '50.000.000')
            ->set('loan_term_months', 12)
            ->set('loan_interest_rate', 12)
            ->set('loan_purpose', 'Modal Kerja Usaha Toko')
            ->set('customer_dependents', 0)
            ->set('economic_sector', 'Perdagangan Besar dan Eceran')
            ->set('economic_sector_code', '5100')
            ->set('non_bank_third_party', 'Perseorangan (Penduduk)')
            ->set('non_bank_third_party_code', '9000')
            ->set('customer_employment_status', 'Bukan Karyawan');
    }

    public function test_wirausaha_requires_minimum_two_photos(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/ENT01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Toko Berkah')
            ->set('customer_entreprenuership_type', 'Perdagangan')
            ->set('customer_entreprenuership_year', 2020)
            ->set('customer_entreprenuership_products', 'Sembako')
            ->set('customer_entreprenuership_phone', '081234567890')
            ->set('customer_entreprenuership_employee_count', '2')
            ->set('customer_entreprenuership_description', 'Toko eceran')
            ->set('business_latitude', '-7.472613')
            ->set('business_longitude', '112.438171')
            ->call('save')
            ->assertHasErrors(['photos']);
    }

    public function test_wirausaha_saves_successfully_with_two_photos(): void
    {
        $this->actingAs($this->ao);
        Storage::fake('local');

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/ENT02',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 75000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
        ]);

        $photo1 = UploadedFile::fake()->image('depan_toko.jpg', 800, 600);
        $photo2 = UploadedFile::fake()->image('aktivitas_toko.jpg', 800, 600);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Toko Sembako Berkah')
            ->set('customer_entreprenuership_type', 'Perdagangan Bahan Pokok')
            ->set('customer_entreprenuership_legality', 'Tidak Berbadan Usaha')
            ->set('customer_entreprenuership_ownership', 'Milik Sendiri')
            ->set('customer_entreprenuership_year', 2019)
            ->set('customer_entreprenuership_products', 'Beras, Minyak, Gula')
            ->set('customer_entreprenuership_place_status', 'Milik Sendiri')
            ->set('customer_entreprenuership_phone', '081234567890')
            ->set('customer_entreprenuership_employee_count', '3 Orang')
            ->set('customer_entreprenuership_description', 'Penjualan kebutuhan pokok warga')
            ->set('business_latitude', '-7.472613')
            ->set('business_longitude', '112.438171')
            ->set('photo_legality', $photo1)
            ->set('photo_detail_1', $photo2)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('stage-saved', stage: 'data');

        $evaluation->refresh();

        $this->assertNotNull($evaluation->business_legality_path);
        $this->assertNotNull($evaluation->business_detail_1_path);
        Storage::disk('local')->assertExists('evaluations/photos/' . $evaluation->business_legality_path);
        Storage::disk('local')->assertExists('evaluations/photos/' . $evaluation->business_detail_1_path);
        $this->assertEquals('Toko Sembako Berkah', $evaluation->customer_entreprenuership_name);
        $this->assertEquals(2019, $evaluation->customer_entreprenuership_year);
    }

    public function test_dual_status_and_primary_income_source_are_persisted(): void
    {
        $this->actingAs($this->ao);
        Storage::fake('local');

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/ENT03',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 100000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
        ]);

        $photo1 = UploadedFile::fake()->image('depan.jpg');
        $photo2 = UploadedFile::fake()->image('layanan.jpg');

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Bengkel Motor Abadi')
            ->set('customer_entreprenuership_type', 'Jasa Perbengkelan')
            ->set('customer_entreprenuership_year', 2018)
            ->set('customer_entreprenuership_products', 'Jasa Servis & Sparepart')
            ->set('customer_entreprenuership_place_status', 'Milik Sendiri')
            ->set('customer_entreprenuership_phone', '081234567890')
            ->set('customer_entreprenuership_employee_count', '2')
            ->set('customer_entreprenuership_description', 'Servis sepeda motor')
            ->set('business_latitude', '-7.472613')
            ->set('business_longitude', '112.438171')
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Surya Gemilang')
            ->set('customer_company_position', 'Supervisor Logistik')
            ->set('customer_company_address', 'Jl. Raya Mojokerto No. 10')
            ->set('customer_company_phone', '0321321456')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '4 Tahun')
            ->set('customer_company_sector', 'Logistik')
            ->set('customer_company_employee_count', '50 Orang')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('primary_income_source', 'Keduanya')
            ->set('photo_legality', $photo1)
            ->set('photo_detail_1', $photo2)
            ->call('save')
            ->assertHasNoErrors();

        $evaluation->refresh();

        $this->assertEquals('Wirausaha', $evaluation->customer_entrepreneurship_status);
        $this->assertEquals('Swasta', $evaluation->customer_employment_status);
        $this->assertEquals('Keduanya', $evaluation->primary_income_source);
        $this->assertEquals('PT Surya Gemilang', $evaluation->customer_company_name);
        $this->assertEquals('Bengkel Motor Abadi', $evaluation->customer_entreprenuership_name);
    }

    public function test_coordinates_automatically_calculate_path_distance(): void
    {
        $this->actingAs($this->ao);
        Storage::fake('local');

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/ENT04',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
            'office_branch' => 'Kantor Pusat',
        ]);

        $photo1 = UploadedFile::fake()->image('depan.jpg');
        $photo2 = UploadedFile::fake()->image('layanan.jpg');

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Apotek Sehat Prima')
            ->set('customer_entreprenuership_type', 'Farmasi & Apotek')
            ->set('customer_entreprenuership_year', 2021)
            ->set('customer_entreprenuership_products', 'Obat-obatan')
            ->set('customer_entreprenuership_place_status', 'Milik Sendiri')
            ->set('customer_entreprenuership_phone', '081234567890')
            ->set('customer_entreprenuership_employee_count', '3')
            ->set('customer_entreprenuership_description', 'Apotek obat-obatan umum')
            ->set('business_latitude', '-7.47261300')
            ->set('business_longitude', '112.43817100')
            ->set('photo_legality', $photo1)
            ->set('photo_detail_1', $photo2)
            ->call('save')
            ->assertHasNoErrors();

        $evaluation->refresh();

        $this->assertNotNull($evaluation->path_distance);
        $this->assertGreaterThan(0, $evaluation->path_distance);
        $this->assertEquals('-7.47261300', $evaluation->business_latitude);
        $this->assertEquals('112.43817100', $evaluation->business_longitude);
    }

    public function test_permohonan_pinjaman_all_fields_mandatory_including_loan_purpose(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/MAND01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('loan_amount', 0)
            ->set('loan_term_months', 0)
            ->set('loan_interest_rate', 0)
            ->set('loan_purpose', '')
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Test')
            ->set('customer_company_position', 'Staff')
            ->set('customer_company_address', 'Jl Test')
            ->set('customer_company_phone', '123')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '1')
            ->set('customer_company_sector', 'IT')
            ->set('customer_company_employee_count', '10')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->call('save')
            ->assertHasErrors([
                'loan_amount',
                'loan_term_months',
                'loan_interest_rate',
                'loan_purpose',
            ]);
    }

    public function test_customer_dependents_defaults_to_zero_and_is_mandatory(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/DEP01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
        ]);

        $component = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->assertEquals(0, $component->get('customer_dependents'));

        // Setting it to null or empty string fails validation
        $this->applyValidDefaults($component)
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Test')
            ->set('customer_company_position', 'Staff')
            ->set('customer_company_address', 'Jl Test')
            ->set('customer_company_phone', '123')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '1')
            ->set('customer_company_sector', 'IT')
            ->set('customer_company_employee_count', '10')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->set('customer_dependents', '')
            ->call('save')
            ->assertHasErrors(['customer_dependents']);
    }

    public function test_sektor_ekonomi_and_golongan_debitur_are_mandatory(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/SEK01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Test')
            ->set('customer_company_position', 'Staff')
            ->set('customer_company_address', 'Jl Test')
            ->set('customer_company_phone', '123')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '1')
            ->set('customer_company_sector', 'IT')
            ->set('customer_company_employee_count', '10')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->set('economic_sector', '')
            ->set('economic_sector_code', '')
            ->set('non_bank_third_party', '')
            ->set('non_bank_third_party_code', '')
            ->call('save')
            ->assertHasErrors(['economic_sector', 'non_bank_third_party']);
    }

    public function test_fasilitas_kredit_yang_pernah_diterima_mandatory_when_nasabah_lama(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/LAMA01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('customer_status', 'Nasabah Lama')
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Test')
            ->set('customer_company_position', 'Staff')
            ->set('customer_company_address', 'Jl Test')
            ->set('customer_company_phone', '123')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '1')
            ->set('customer_company_sector', 'IT')
            ->set('customer_company_employee_count', '10')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->set('previous_loans', [
                [
                    'loan_scheme' => 'Modal Kerja',
                    'loan_type' => 'Pinjaman Angsuran',
                    'loan_amount' => 0,
                    'loan_term_months' => 0,
                    'loan_interest_rate' => 0,
                    'loan_purpose' => '',
                    'seasonal_loan_repayment_source' => '',
                ]
            ])
            ->call('save')
            ->assertHasErrors([
                'previous_loans.0.loan_amount',
                'previous_loans.0.loan_term_months',
                'previous_loans.0.loan_interest_rate',
                'previous_loans.0.loan_purpose',
            ]);
    }

    public function test_nasabah_lama_persists_multiple_previous_loans_and_syncs_legacy_fields(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/PREV02',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 100000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
            'customer_status' => 'Nasabah Baru',
            'customer_employment_status' => 'Swasta',
            'customer_company_name' => 'PT Sumber Rejeki',
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('customer_status', 'Nasabah Lama')
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Sumber Rejeki')
            ->set('customer_company_position', 'Staff')
            ->set('customer_company_address', 'Jl Test')
            ->set('customer_company_phone', '123')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '1')
            ->set('customer_company_sector', 'IT')
            ->set('customer_company_employee_count', '10')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->set('previous_loans', [
                [
                    'loan_scheme' => 'Modal Kerja',
                    'loan_type' => 'Pinjaman Angsuran',
                    'loan_amount' => 50000000,
                    'loan_term_months' => 12,
                    'loan_interest_rate' => 12,
                    'loan_purpose' => 'Modal Kerja Toko Lama',
                    'seasonal_loan_repayment_source' => '',
                ],
                [
                    'loan_scheme' => 'Investasi',
                    'loan_type' => 'Pinjaman Musiman',
                    'loan_amount' => 25000000,
                    'loan_term_months' => 6,
                    'loan_interest_rate' => 14,
                    'loan_purpose' => 'Pembelian Mesin Penggiling',
                    'seasonal_loan_repayment_source' => 'Panen Jagung',
                ],
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('stage-saved', stage: 'data');

        $evaluation->refresh();

        $this->assertEquals('Nasabah Lama', $evaluation->customer_status);
        $this->assertCount(2, $evaluation->previous_loans);
        $this->assertEquals(50000000, $evaluation->previous_loans[0]['loan_amount']);
        $this->assertEquals(25000000, $evaluation->previous_loans[1]['loan_amount']);
        $this->assertEquals('Panen Jagung', $evaluation->previous_loans[1]['seasonal_loan_repayment_source']);

        // Check legacy field backwards compatibility sync
        $this->assertEquals(50000000, $evaluation->old_loan_amount);
        $this->assertEquals(12, $evaluation->old_loan_term_months);
        $this->assertEquals(12, $evaluation->old_loan_interest_rate);
        $this->assertEquals('Pinjaman Angsuran', $evaluation->old_loan_type);
        $this->assertEquals('Modal Kerja Toko Lama', $evaluation->old_loan_purpose);
    }

    public function test_print_view_renders_previous_loans_table_for_nasabah_lama(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/PREV03',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 40000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
            'customer_status' => 'Nasabah Lama',
            'customer_employment_status' => 'Swasta',
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
            'previous_loans' => [
                [
                    'loan_scheme' => 'Modal Kerja',
                    'loan_type' => 'Pinjaman Angsuran',
                    'loan_amount' => 30000000,
                    'loan_term_months' => 10,
                    'loan_interest_rate' => 12,
                    'loan_purpose' => 'Renovasi Kios',
                    'seasonal_loan_repayment_source' => '',
                ],
            ],
        ]);

        Livewire::test(\App\Livewire\EvaluationsV2\PrintView::class, ['evaluation' => $evaluation])
            ->assertSee('Status Debitur / Tanggungan')
            ->assertSee('FASILITAS KREDIT YANG PERNAH DITERIMA')
            ->assertSee('Renovasi Kios')
            ->assertSee('30.000.000')
            ->assertDontSee('[Dual Status')
            ->assertDontSee('<div class="draft-watermark"', false);
    }

    public function test_default_tenor_and_interest_rate_is_zero_and_formatted_loan_amount(): void
    {
        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/TESTDEF',
            'office_branch' => 'Kantor Pusat',
            'evaluation_date' => now()->format('Y-m-d'),
            'approval_status' => 'draft',
            'loan_type' => 'Pinjaman Angsuran',
            'loan_scheme' => 'Modal Kerja',
            'loan_amount' => 0,
            'loan_term_months' => 0,
            'loan_interest_rate' => 0,
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Baru',
        ]);

        $component = Livewire::test(DataStage::class, ['evaluation' => $evaluation])
            ->assertSet('loan_term_months', 0)
            ->assertSet('loan_interest_rate', 0)
            ->assertSet('loan_amount', 0);

        // When formatted loan amount with dots is passed, calculation handles it cleanly
        $component->set('loan_amount', '50.000.000')
            ->set('loan_term_months', 12)
            ->set('loan_interest_rate', 12);

        $calc = $component->get('installmentCalculation');
        $this->assertGreaterThan(0, $calc['installment']);
    }

    public function test_data_stage_has_single_root_div_and_renders_cleanly_in_show(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/ROOT01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
        ]);

        Livewire::test(DataStage::class, ['evaluation' => $evaluation])
            ->assertSee('Permohonan Pinjaman')
            ->assertSee('Profil & Karakteristik Debitur')
            ->assertSee('Sektor Ekonomi & Golongan Debitur (OJK)');
    }
    public function test_status_kepegawaian_and_status_usaha_mandatory_when_true_nullable_when_hidden(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/COND01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
        ]);

        // Case A: When Status Kepegawaian is Swasta (TRUE), company fields are mandatory
        $testA = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($testA)
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->call('save')
            ->assertHasErrors([
                'customer_company_name',
                'customer_company_position',
                'customer_company_address',
                'customer_company_phone',
                'customer_employee_status',
                'customer_company_years',
                'customer_company_sector',
                'customer_company_employee_count',
            ]);

        // Case B: When Status Kepegawaian is Bukan Karyawan (HIDDEN), company fields are NOT mandatory
        $testB = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($testB)
            ->set('customer_employment_status', 'Bukan Karyawan')
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Toko Maju')
            ->set('customer_entreprenuership_type', 'Perdagangan')
            ->set('customer_entreprenuership_year', 2020)
            ->set('customer_entreprenuership_products', 'Sembako')
            ->set('customer_entreprenuership_phone', '081234567890')
            ->set('customer_entreprenuership_employee_count', '2')
            ->set('customer_entreprenuership_description', 'Toko sembako')
            ->set('business_latitude', '-7.472613')
            ->set('business_longitude', '112.438171')
            ->set('photo_legality', UploadedFile::fake()->image('p1.jpg'))
            ->set('photo_detail_1', UploadedFile::fake()->image('p2.jpg'))
            ->call('save')
            ->assertHasNoErrors();

        // Case C: When Status Usaha is Bukan Wirausaha (HIDDEN), entrepreneur & geotagging fields are NOT mandatory
        $testC = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($testC)
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Maju Terus')
            ->set('customer_company_position', 'Manager')
            ->set('customer_company_address', 'Jl. Sudirman 1')
            ->set('customer_company_phone', '032112345')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '3 Tahun')
            ->set('customer_company_sector', 'Perdagangan')
            ->set('customer_company_employee_count', '20')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_flexible_section_numbering_adapts_to_visible_forms(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/NUM01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'customer_status' => 'Nasabah Baru',
            'customer_employment_status' => 'Bukan Karyawan',
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
        ]);

        // When only default sections are visible:
        // 1. Permohonan Pinjaman
        // 2. Profil & Karakteristik Debitur
        // 3. Sektor Ekonomi & Golongan Debitur
        // 4. Data Penjamin (Guarantor)
        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $html = $test->html();

        // Verify Data Penjamin is section 4 when optional sections are hidden
        $this->assertStringContainsString('Permohonan Pinjaman', $html);
        $this->assertStringContainsString('Profil &amp; Karakteristik Debitur', $html);
        $this->assertStringContainsString('Sektor Ekonomi &amp; Golongan Debitur (OJK)', $html);
        $this->assertStringNotContainsString('Fasilitas Kredit Yang Pernah Diterima (Nasabah Lama)', $html);
        $this->assertStringNotContainsString('Data Kepegawaian &amp; Instansi', $html);
        $this->assertStringNotContainsString('Legalitas &amp; Detail Usaha', $html);
        $this->assertStringNotContainsString('Lokasi &amp; Geotagging Tempat Usaha', $html);

        // When customer becomes Nasabah Lama, Fasilitas Kredit is revealed
        $test->set('customer_status', 'Nasabah Lama');
        $htmlLama = $test->html();
        $this->assertStringContainsString('Fasilitas Kredit Yang Pernah Diterima (Nasabah Lama)', $htmlLama);

        // When customer has employment, Data Kepegawaian is revealed
        $test->set('customer_employment_status', 'Swasta');
        $htmlEmp = $test->html();
        $this->assertStringContainsString('Data Kepegawaian &amp; Instansi', $htmlEmp);

        // When customer is Wirausaha, Legalitas and Geotagging are revealed
        $test->set('customer_entrepreneurship_status', 'Wirausaha');
        $htmlEnt = $test->html();
        $this->assertStringContainsString('Legalitas &amp; Detail Usaha', $htmlEnt);
        $this->assertStringContainsString('Lokasi &amp; Geotagging Tempat Usaha', $htmlEnt);
    }

    public function test_stage_1_sweetalert_validations_all_8_requirements(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/SWAL01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
        ]);

        // 1. Plafond pinjaman = 0 / empty
        $t1 = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t1)
            ->set('loan_amount', 0)
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'plafond pinjaman tidak boleh 0 atau kosong';
            });

        // 2. Jangka waktu = 0 / empty
        $t2 = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t2)
            ->set('loan_term_months', 0)
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'jangka waktu pinjaman tidak boleh 0 atau kosong';
            });

        // 3. Suku bunga = 0 / empty
        $t3 = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t3)
            ->set('loan_interest_rate', 0)
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'suku bunga tidak boleh 0 atau kosong';
            });

        // 4. Tujuan penggunaan = empty
        $t4 = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t4)
            ->set('loan_purpose', '')
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'tujuan penggunaan tidak boleh kosong';
            });

        // 5. Status wirausaha & kepegawaian neither selected
        $t5 = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t5)
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->set('customer_employment_status', 'Bukan Karyawan')
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'status wirausaha atau status kepegawaian harus dipilih minimal salah satu';
            });

        // 6. Sektor ekonomi = empty
        $t6 = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t6)
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Surya')
            ->set('customer_company_position', 'Staff')
            ->set('customer_company_address', 'Jl Mojokerto')
            ->set('customer_company_phone', '032112345')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '3 Tahun')
            ->set('customer_company_sector', 'Manufaktur')
            ->set('customer_company_employee_count', '25 Orang')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('economic_sector', '')
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'sektor ekonomi tidak boleh kosong';
            });

        // 7. Golongan debitur = empty
        $t7 = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t7)
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Surya')
            ->set('customer_company_position', 'Staff')
            ->set('customer_company_address', 'Jl Mojokerto')
            ->set('customer_company_phone', '032112345')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '3 Tahun')
            ->set('customer_company_sector', 'Manufaktur')
            ->set('customer_company_employee_count', '25 Orang')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('non_bank_third_party', '')
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'golongan debitur tidak boleh kosong';
            });

        // 8a. Status kepegawaian active but incomplete input
        $t8a = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t8a)
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', '')
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'nama instansi / perusahaan tidak boleh kosong';
            });

        // 8b. Status usaha active but incomplete input (e.g. name empty)
        $t8b = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t8b)
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', '')
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'nama tempat usaha tidak boleh kosong';
            });

        // 8c. Status usaha active but photos < 2
        $t8c = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($t8c)
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Toko Berkah')
            ->set('customer_entreprenuership_type', 'Perdagangan')
            ->set('customer_entreprenuership_year', 2020)
            ->set('customer_entreprenuership_products', 'Sembako')
            ->set('customer_entreprenuership_phone', '081234567890')
            ->set('customer_entreprenuership_employee_count', '2')
            ->set('customer_entreprenuership_description', 'Toko sembako')
            ->set('business_latitude', '-7.472613')
            ->set('business_longitude', '112.438171')
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'foto usaha wajib diunggah minimal 2 foto';
            });

        // 8d. Status usaha active but geotagging empty
        $t8d = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $photo1 = UploadedFile::fake()->image('depan.jpg');
        $photo2 = UploadedFile::fake()->image('layanan.jpg');
        $this->applyValidDefaults($t8d)
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Toko Berkah')
            ->set('customer_entreprenuership_type', 'Perdagangan')
            ->set('customer_entreprenuership_year', 2020)
            ->set('customer_entreprenuership_products', 'Sembako')
            ->set('customer_entreprenuership_phone', '081234567890')
            ->set('customer_entreprenuership_employee_count', '2')
            ->set('customer_entreprenuership_description', 'Toko sembako')
            ->set('photo_legality', $photo1)
            ->set('photo_detail_1', $photo2)
            ->set('business_latitude', '')
            ->set('business_longitude', '')
            ->call('save')
            ->assertDispatched('swal:modal', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['text'] ?? null) === 'titik koordinat lokasi usaha tidak boleh kosong';
            });
    }

    public function test_customer_address_loads_into_stage1_and_persists_to_customer_model(): void
    {
        $this->actingAs($this->ao);
        $this->customer->update([
            'address' => 'Jl. Sudirman No. 45',
            'village' => 'Magersari',
            'district' => 'Magersari',
            'regency' => 'Kota Mojokerto',
            'province' => 'Jawa Timur',
            'latitude' => '-7.472613',
            'longitude' => '112.438171',
        ]);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/CUST01',
            'evaluation_date' => now()->toDateString(),
            'office_branch' => 'Kantor Pusat',
            'approval_status' => 'draft',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $test->assertSet('customer_address', 'Jl. Sudirman No. 45')
            ->assertSet('customer_village', 'Magersari')
            ->assertSet('customer_district', 'Magersari')
            ->assertSet('customer_latitude', '-7.472613')
            ->assertSet('customer_longitude', '112.438171');

        // Update customer home address from Stage 1
        $this->applyValidDefaults($test)
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->set('customer_employment_status', 'Karyawan Swasta')
            ->set('customer_employee_status', 'Karyawan Tetap')
            ->set('customer_company_name', 'PT Maju Bersama')
            ->set('customer_company_position', 'Staff Administrasi')
            ->set('customer_company_address', 'Jl. Gajah Mada No. 10')
            ->set('customer_company_phone', '0321123456')
            ->set('customer_company_years', '3 Tahun')
            ->set('customer_company_sector', 'Perdagangan')
            ->set('customer_company_employee_count', '25 Orang')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('customer_address', 'Jl. Hayam Wuruk No. 99, Mojokerto')
            ->set('customer_village', 'Sentanan')
            ->set('customer_latitude', '-7.466000')
            ->set('customer_longitude', '112.433000')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('stage-saved');

        $this->customer->refresh();
        $this->assertEquals('Jl. Hayam Wuruk No. 99, Mojokerto', $this->customer->address);
        $this->assertEquals('Sentanan', $this->customer->village);
        $this->assertEquals(-7.466, (float) $this->customer->latitude);
        $this->assertEquals(112.433, (float) $this->customer->longitude);
        $this->assertNotNull($this->customer->path_distance);
    }

    public function test_copy_location_from_house_copies_coordinates_and_address_to_business(): void
    {
        $this->actingAs($this->ao);
        $this->customer->update([
            'village' => 'Kranggan',
            'district' => 'Prajurit Kulon',
            'regency' => 'Kota Mojokerto',
            'province' => 'Jawa Timur',
            'latitude' => '-7.475000',
            'longitude' => '112.441000',
        ]);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/CUST02',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $test->call('copyLocationFromHouse');

        $this->assertEquals(-7.475, (float) $test->get('business_latitude'));
        $this->assertEquals(112.441, (float) $test->get('business_longitude'));

        $test->assertSet('business_village', 'Kranggan')
            ->assertSet('business_district', 'Prajurit Kulon')
            ->assertDispatched('business-location-updated', function ($event, $params) {
                $payload = $params[0] ?? $params;
                return ($payload['lat'] ?? null) == -7.475000 && ($payload['lng'] ?? null) == 112.441000;
            })
            ->assertDispatched('swal:toast');
    }

    public function test_investment_scheme_shows_cost_plan_available_funds_and_calculates_required_funds(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261020/INV001',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_scheme' => 'Modal Kerja',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);

        // Default Modal Kerja: Investment section hidden
        $test->assertDontSee('Perhitungan Kebutuhan Pinjaman Investasi')
            ->assertDontSee('Rencana Biaya yang Dibutuhkan')
            ->assertDontSee('Dana yang Tersedia Saat Ini');

        // Switch to Investasi
        $test->set('loan_scheme', 'Investasi')
            ->assertSee('Perhitungan Kebutuhan Pinjaman Investasi')
            ->assertSee('Rencana Biaya yang Dibutuhkan')
            ->assertSee('Dana yang Tersedia Saat Ini')
            ->assertSee('Dana yang Dibutuhkan');

        // Set Rencana Biaya 50.000.000 and Dana Tersedia 15.000.000
        $test->set('investment_plan_cost', 50000000)
            ->set('investment_available_funds', 15000000);

        // Required funds should calculate to 35.000.000 and auto-sync to loan_amount
        $this->assertEquals(35000000, (float) $test->get('investment_required_funds'));
        $this->assertEquals(35000000, (float) $test->get('loan_amount'));
    }

    public function test_investment_scheme_validation_requires_cost_plan_and_available_funds(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261020/INV002',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_scheme' => 'Investasi',
        ]);

        $file1 = UploadedFile::fake()->image('legality.jpg');
        $file2 = UploadedFile::fake()->image('detail1.jpg');

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation])
            ->set('loan_scheme', 'Investasi')
            ->set('loan_type', 'Pinjaman Angsuran')
            ->set('loan_term_months', 12)
            ->set('loan_interest_rate', 14)
            ->set('loan_purpose', 'Pembelian unit mesin produksi')
            ->set('customer_dependents', 1)
            ->set('economic_sector', 'PERDAGANGAN BESAR DAN ECERAN')
            ->set('economic_sector_code', 'G')
            ->set('non_bank_third_party', 'Perseorangan (Penduduk)')
            ->set('non_bank_third_party_code', '9000')
            ->set('customer_employment_status', 'Bukan Karyawan')
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Bengkel Las Mandiri')
            ->set('customer_entreprenuership_type', 'Jasa Fabrikasi')
            ->set('customer_entreprenuership_legality', 'Perorangan')
            ->set('customer_entreprenuership_ownership', 'Milik Sendiri')
            ->set('customer_entreprenuership_year', 2018)
            ->set('customer_entreprenuership_products', 'Pagar Besi & Kanopi')
            ->set('customer_entreprenuership_place_status', 'Milik Sendiri')
            ->set('customer_entreprenuership_phone', '08123456789')
            ->set('customer_entreprenuership_employee_count', '3 Orang')
            ->set('customer_entreprenuership_description', 'Bengkel pembuatan pagar dan kanopi')
            ->set('photo_legality', $file1)
            ->set('photo_detail_1', $file2)
            ->set('business_latitude', '-7.480000')
            ->set('business_longitude', '112.440000')
            ->set('investment_plan_cost', 0)
            ->set('investment_available_funds', null)
            ->call('save')
            ->assertHasErrors(['investment_plan_cost']);
    }

    public function test_investment_scheme_saves_and_renders_in_print_view(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261020/INV003',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_scheme' => 'Investasi',
        ]);

        $file1 = UploadedFile::fake()->image('legality.jpg');
        $file2 = UploadedFile::fake()->image('detail1.jpg');

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation])
            ->set('loan_scheme', 'Investasi')
            ->set('loan_type', 'Pinjaman Angsuran')
            ->set('loan_term_months', 24)
            ->set('loan_interest_rate', 15)
            ->set('loan_purpose', 'Ekspansi gudang penyimpanan')
            ->set('investment_plan_cost', 100000000)
            ->set('investment_available_funds', 30000000)
            ->set('customer_dependents', 2)
            ->set('economic_sector', 'PERDAGANGAN BESAR DAN ECERAN')
            ->set('economic_sector_code', 'G')
            ->set('non_bank_third_party', 'Perseorangan (Penduduk)')
            ->set('non_bank_third_party_code', '9000')
            ->set('customer_employment_status', 'Bukan Karyawan')
            ->set('customer_entrepreneurship_status', 'Wirausaha')
            ->set('customer_entreprenuership_name', 'Toko Bangunan Berkah')
            ->set('customer_entreprenuership_type', 'Perdagangan Material')
            ->set('customer_entreprenuership_legality', 'Perorangan')
            ->set('customer_entreprenuership_ownership', 'Milik Sendiri')
            ->set('customer_entreprenuership_year', 2015)
            ->set('customer_entreprenuership_products', 'Semen, Pasir, Besi')
            ->set('customer_entreprenuership_place_status', 'Milik Sendiri')
            ->set('customer_entreprenuership_phone', '081299998888')
            ->set('customer_entreprenuership_employee_count', '4 Orang')
            ->set('customer_entreprenuership_description', 'Toko material konstruksi dan bahan bangunan')
            ->set('photo_legality', $file1)
            ->set('photo_detail_1', $file2)
            ->set('business_latitude', '-7.480000')
            ->set('business_longitude', '112.440000')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('stage-saved', stage: 'data');

        $evaluation->refresh();

        $this->assertEquals(100000000, (float) $evaluation->investment_plan_cost);
        $this->assertEquals(30000000, (float) $evaluation->investment_available_funds);
        $this->assertEquals(70000000, (float) $evaluation->investment_required_funds);
        $this->assertEquals(70000000, (float) $evaluation->loan_amount);

        // Verify Print View displays investment breakdown
        $printTest = Livewire::test(\App\Livewire\EvaluationsV2\PrintView::class, ['evaluation' => $evaluation]);
        $printTest->assertSee('Rencana Biaya Investasi')
            ->assertSee('100.000.000')
            ->assertSee('Dana Tersedia Saat Ini')
            ->assertSee('30.000.000')
            ->assertSee('Dana yang Dibutuhkan')
            ->assertSee('70.000.000');
    }

    public function test_nasabah_lama_repayment_record_options_and_validation(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/REC01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
        ]);

        $test = Livewire::test(DataStage::class, ['evaluation' => $evaluation]);
        $this->applyValidDefaults($test)
            ->set('customer_status', 'Nasabah Lama')
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Test')
            ->set('customer_company_position', 'Staff')
            ->set('customer_company_address', 'Jl Test')
            ->set('customer_company_phone', '123')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '1')
            ->set('customer_company_sector', 'IT')
            ->set('customer_company_employee_count', '10')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->set('previous_loans', [
                [
                    'loan_scheme' => 'Modal Kerja',
                    'loan_type' => 'Pinjaman Angsuran',
                    'loan_amount' => 30000000,
                    'loan_term_months' => 12,
                    'loan_interest_rate' => 12,
                    'loan_purpose' => 'Modal dagang',
                    'seasonal_loan_repayment_source' => '',
                    'repayment_record' => '',
                ]
            ])
            ->call('save')
            ->assertHasErrors(['previous_loans.0.repayment_record']);

        // Set valid choice: Pernah terlambat 8-30 hari
        $test->set('previous_loans', [
            [
                'loan_scheme' => 'Modal Kerja',
                'loan_type' => 'Pinjaman Angsuran',
                'loan_amount' => 30000000,
                'loan_term_months' => 12,
                'loan_interest_rate' => 12,
                'loan_purpose' => 'Modal dagang',
                'seasonal_loan_repayment_source' => '',
                'repayment_record' => 'Pernah terlambat 8-30 hari',
            ]
        ])
            ->call('save')
            ->assertHasNoErrors();

        $evaluation->refresh();
        $this->assertEquals('Pernah terlambat 8-30 hari', $evaluation->previous_loans[0]['repayment_record']);

        // Check print view renders the repayment record
        $printTest = Livewire::test(\App\Livewire\EvaluationsV2\PrintView::class, ['evaluation' => $evaluation]);
        $printTest->assertSee('Catatan Pembayaran')
            ->assertSee('Pernah terlambat 8-30 hari');
    }

    public function test_nasabah_lama_repayment_record_feeds_scoring_ch2(): void
    {
        $this->actingAs($this->ao);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261005/REC02',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Modal Kerja',
            'customer_status' => 'Nasabah Lama',
            'previous_loans' => [
                [
                    'loan_scheme' => 'Modal Kerja',
                    'loan_type' => 'Pinjaman Angsuran',
                    'loan_amount' => 20000000,
                    'loan_term_months' => 12,
                    'loan_interest_rate' => 12,
                    'loan_purpose' => 'Modal',
                    'repayment_record' => 'Pernah terlambat, maksimal 7 hari',
                ]
            ],
        ]);

        $resolver = app(\App\Services\Scoring\AutoAnswerResolver::class);
        $res = $resolver->resolve($evaluation);

        // Rating 4 for minor delay (<= 7 days)
        $this->assertEquals(4, $res['scores']['CH2']);
        $this->assertStringContainsString('Pernah Terlambat ≤ 7 hari', $res['metrics']['CH2']);

        // Update to Menunggak lebih dari 90 hari -> Rating 1
        $evaluation->previous_loans = [
            [
                'loan_scheme' => 'Modal Kerja',
                'loan_type' => 'Pinjaman Angsuran',
                'loan_amount' => 20000000,
                'loan_term_months' => 12,
                'loan_interest_rate' => 12,
                'loan_purpose' => 'Modal',
                'repayment_record' => 'Menunggak lebih dari 90 hari',
            ]
        ];
        $evaluation->save();

        $res2 = $resolver->resolve($evaluation);
        $this->assertEquals(1, $res2['scores']['CH2']);
        $this->assertStringContainsString('Menunggak >90 hari', $res2['metrics']['CH2']);
    }
}

