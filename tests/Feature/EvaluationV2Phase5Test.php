<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\PrintView;
use App\Livewire\EvaluationsV2\Show;
use App\Livewire\EvaluationsV2\Stages\CashflowStage;
use App\Livewire\EvaluationsV2\Stages\DataStage;
use App\Livewire\EvaluationsV2\Stages\NeracaStage;
use App\Livewire\EvaluationsV2\Stages\ScoringStage;
use App\Livewire\EvaluationsV2\Stages\SlikStage;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EvaluationV2Phase5Test extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected User $otherAo;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('view evaluations');
        Permission::findOrCreate('create evaluations');
        Permission::findOrCreate('update evaluations');
        Permission::findOrCreate('view all data');
        Permission::findOrCreate('approve evaluations');

        $this->ao = User::factory()->create(['name' => 'Budi AO']);
        $this->ao->givePermissionTo(['view evaluations', 'create evaluations', 'update evaluations']);

        $this->otherAo = User::factory()->create(['name' => 'Siti AO']);
        $this->otherAo->givePermissionTo(['view evaluations', 'update evaluations']);

        \App\Models\EconomicSector::firstOrCreate(['name' => 'Perdagangan Besar dan Eceran', 'code' => '5100']);
        \App\Models\NonBankThirdParty::firstOrCreate(['name' => 'Perseorangan (Penduduk)', 'code' => '9000']);
        $this->customer = Customer::create([
            'name' => 'Ahmad Subroto',
            'identity_number' => '3516010101900002',
            'phone_number' => '081234567890',
            'address' => 'Jl. Pahlawan No. 10 Mojokerto',
        ]);
    }

    protected function createEvaluation(array $overrides = []): EvaluationV2
    {
        return EvaluationV2::create(array_merge([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261003/TEST01',
            'evaluation_date' => now()->toDateString(),
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12,
            'loan_type' => 'Pinjaman Angsuran',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
            'loan_purpose' => 'Modal Kerja Toko',
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Baru',
            'customer_dependents' => 0,
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
            'customer_employment_status' => 'Swasta',
            'customer_company_name' => 'PT Surya',
            'customer_company_position' => 'Manager',
            'customer_company_address' => 'Jl. Test 123',
            'customer_company_phone' => '032112345',
            'customer_employee_status' => 'Pegawai Tetap',
            'customer_company_years' => '3 Tahun',
            'customer_company_sector' => 'Perdagangan',
            'customer_company_employee_count' => '25 Orang',
            'customer_company_salary_frequency' => 'Bulanan',
            'customer_company_payday' => '2026-10-25',
            'economic_sector' => 'Perdagangan Besar dan Eceran',
            'economic_sector_code' => '5100',
            'non_bank_third_party' => 'Perseorangan (Penduduk)',
            'non_bank_third_party_code' => '9000',
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
                'slik' => now()->toDateTimeString(),
            ],
        ], $overrides));
    }

    public function test_cashflow_stage_saves_and_emits_event(): void
    {
        $evaluation = $this->createEvaluation(['customer_entrepreneurship_status' => 'Wirausaha']);
        $this->actingAs($this->ao);

        Livewire::test(CashflowStage::class, ['evaluation' => $evaluation])
            ->set('op_opening_balance_before', 10000000)
            ->set('cash_in_business_before', 25000000)
            ->set('hh_living_before', 3000000)
            ->set('biz_hpp_before', 10000000)
            ->set('rpc_ratio', 70)
            ->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        $evaluation->refresh();
        $this->assertTrue($evaluation->isStageCompleted('cashflow'));
        $this->assertNotNull($evaluation->cashflow);
        $this->assertEquals(12000000.0, (float) $evaluation->cashflow->net_cash_flow_before);
        $this->assertNotEmpty($evaluation->stage_summaries['cashflow']);
    }

    public function test_neraca_stage_saves_with_custom_assets_and_computes_dar_der(): void
    {
        $evaluation = $this->createEvaluation([
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);
        // Add a SLIK loan
        $evaluation->loans()->create([
            'bank_name' => 'Bank Mandiri',
            'original_amount' => 20000000,
            'outstanding_balance' => 15000000,
            'installment_amount' => 1000000,
            'collectibility' => 'Lancar',
        ]);

        $this->actingAs($this->ao);

        Livewire::test(NeracaStage::class, ['evaluation' => $evaluation])
            ->set('kas_usaha', 15000000)
            ->set('piutang_usaha', 5000000)
            ->set('persediaan', 10000000)
            ->set('custom_assets', [
                ['name' => 'Toko / Ruko', 'type' => 'Properti', 'estimated_price' => 150000000],
            ])
            ->call('save')
            ->assertDispatched('stage-saved', stage: 'neraca');

        $evaluation->refresh();
        $this->assertTrue($evaluation->isStageCompleted('neraca'));
        $this->assertNotNull($evaluation->balanceSheet);
        $this->assertEquals(180000000.0, (float) $evaluation->balanceSheet->total_assets);
        $this->assertEquals(1, $evaluation->customAssets()->count());
        $this->assertGreaterThan(0, (float) $evaluation->balanceSheet->dar);
    }

    public function test_scoring_stage_computes_5c_and_saves_final_score(): void
    {
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->ao);

        Livewire::test(ScoringStage::class, ['evaluation' => $evaluation])
            ->set('char_credit_bureau', 5)
            ->set('char_info_consistency', 4)
            ->set('char_relationship', 2)
            ->set('char_stability', 4)
            ->set('char_reputation', 4)
            ->set('cap_rpc', 4)
            ->set('cap_lama_usaha', 4)
            ->set('cap_usia', 4)
            ->set('cap_pengelolaan', 4)
            ->set('capital_dar', 4)
            ->set('capital_der', 4)
            ->set('cond_lokasi', 4)
            ->set('cond_profit', 4)
            ->set('cond_dscr', 4)
            ->set('col_kepemilikan', 5)
            ->set('col_peruntukan', 4)
            ->set('col_lebar_jalan', 4)
            ->set('col_coverage', 4)
            ->set('col_marketable', 4)
            ->call('save')
            ->assertDispatched('stage-saved', stage: 'scoring');

        $evaluation->refresh();
        $this->assertTrue($evaluation->isStageCompleted('scoring'));
        $this->assertGreaterThan(3.5, (float) $evaluation->final_score);
        $this->assertCount(5, $evaluation->scores);
    }

    public function test_editing_loan_amount_in_data_stage_warns_downstream_stages(): void
    {
        // 1. Setup completed evaluation through scoring
        $evaluation = $this->createEvaluation([
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
                'slik' => now()->toDateTimeString(),
                'cashflow' => now()->toDateTimeString(),
                'neraca' => now()->toDateTimeString(),
                'scoring' => now()->toDateTimeString(),
            ],
            'stage_warnings' => [],
        ]);

        $this->actingAs($this->ao);

        // 2. Edit loan amount in DataStage
        Livewire::test(DataStage::class, ['evaluation' => $evaluation])
            ->set('loan_amount', 75000000)
            ->call('save');

        $evaluation->refresh();

        // 3. Cashflow and scoring must have warnings per StageWarningService::DEPENDENCIES
        $this->assertTrue($evaluation->hasStageWarning('cashflow'));
        $this->assertTrue($evaluation->hasStageWarning('scoring'));

        // 4. Re-saving cashflow clears its warning
        Livewire::test(CashflowStage::class, ['evaluation' => $evaluation])
            ->call('save');

        $evaluation->refresh();
        $this->assertFalse($evaluation->hasStageWarning('cashflow'));
        // Scoring should now still be warned (downstream of cashflow)
        $this->assertTrue($evaluation->hasStageWarning('scoring'));

        // 5. Re-saving scoring clears scoring warning
        Livewire::test(ScoringStage::class, ['evaluation' => $evaluation])
            ->call('save');

        $evaluation->refresh();
        $this->assertFalse($evaluation->hasStageWarning('scoring'));
        $this->assertEmpty($evaluation->stage_warnings);
    }

    public function test_non_assigned_ao_gets_403_on_saving_cashflow(): void
    {
        $evaluation = $this->createEvaluation();
        $this->actingAs($this->otherAo);

        Livewire::test(CashflowStage::class, ['evaluation' => $evaluation])
            ->call('save')
            ->assertForbidden();
    }

    public function test_print_view_renders_successfully(): void
    {
        $evaluation = $this->createEvaluation([
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
                'slik' => now()->toDateTimeString(),
                'cashflow' => now()->toDateTimeString(),
                'neraca' => now()->toDateTimeString(),
                'scoring' => now()->toDateTimeString(),
            ],
        ]);

        $evaluation->loans()->create([
            'bank_name' => 'Bank Jatim',
            'original_amount' => 10000000,
            'outstanding_balance' => 8000000,
            'installment_amount' => 500000,
            'collectibility' => 'Lancar',
        ]);

        $this->actingAs($this->ao);

        $response = $this->get(route('v2.evaluations.print', $evaluation));
        $response->assertOk();
        $response->assertSee('MEMORANDUM ANALISA KREDIT');
        $response->assertSee($evaluation->application_id);
        $response->assertSee('Ahmad Subroto');
        $response->assertSee('Bank Jatim');
    }

    public function test_print_view_shows_draft_watermark_when_loan_amount_is_50_million_or_more_and_not_approved(): void
    {
        $evaluation = $this->createEvaluation([
            'loan_amount' => 50000000,
            'approval_status' => 'draft',
        ]);

        $this->assertTrue($evaluation->shouldShowDraftWatermark());

        $this->actingAs($this->ao);
        $response = $this->get(route('v2.evaluations.print', $evaluation));
        $response->assertOk();
        $response->assertSee('<div class="draft-watermark"', false);
        $response->assertSee('DRAFT');

        // Test with higher loan amount (100 million) and pending status
        $evaluation->update([
            'loan_amount' => 100000000,
            'approval_status' => 'pending',
        ]);
        $this->assertTrue($evaluation->fresh()->shouldShowDraftWatermark());

        $responsePending = $this->get(route('v2.evaluations.print', $evaluation->fresh()));
        $responsePending->assertSee('<div class="draft-watermark"', false);
    }

    public function test_print_view_omits_draft_watermark_when_loan_amount_is_less_than_50_million(): void
    {
        $evaluation = $this->createEvaluation([
            'loan_amount' => 49000000,
            'approval_status' => 'draft',
        ]);

        $this->assertFalse($evaluation->shouldShowDraftWatermark());

        $this->actingAs($this->ao);
        $response = $this->get(route('v2.evaluations.print', $evaluation));
        $response->assertOk();
        $response->assertDontSee('<div class="draft-watermark"', false);
    }

    public function test_print_view_omits_draft_watermark_when_loan_is_approved_even_if_50_million_or_more(): void
    {
        $evaluation = $this->createEvaluation([
            'loan_amount' => 100000000,
            'approval_status' => 'approved',
        ]);

        $this->assertFalse($evaluation->shouldShowDraftWatermark());

        $this->actingAs($this->ao);
        $response = $this->get(route('v2.evaluations.print', $evaluation));
        $response->assertOk();
        $response->assertDontSee('<div class="draft-watermark"', false);
    }

    public function test_print_view_renders_v2_scoring_items_and_capital_dar_der_rows(): void
    {
        $evaluation = $this->createEvaluation([
            'loan_amount' => 20000000,
            'loan_term_months' => 1,
            'loan_scheme' => 'Modal Kerja',
            'loan_type' => 'Pinjaman Angsuran',
            'customer_status' => 'Nasabah Lama',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Bukan Karyawan',
            'customer_entreprenuership_year' => 2020,
            'economic_sector' => 'Perdagangan Ekspor Lainnya',
            'path_distance' => 4.5,
        ]);

        $evaluation->cashflow()->create([
            'cash_in_business_before' => 185000000,
            'biz_hpp_before' => 130000000,
            'biz_total_before' => 140350000,
            'net_cash_flow_before' => 35853221,
            'installment_proposed_total' => 20250000,
            'dsr' => 56.48,
            'rpc_ratio' => 70,
        ]);

        $evaluation->balanceSheet()->create([
            'kas_usaha' => 12000000,
            'piutang_usaha' => 35000000,
            'persediaan' => 200000000,
            'total_assets' => 867000000,
            'modal_usaha' => 776287721,
            'dar' => 4.16,
            'der' => 4.65,
        ]);

        $evaluation->collaterals()->create([
            'surveyed_by' => $this->ao->id,
            'survey_date' => now()->toDateString(),
            'type' => 'vehicle',
            'proof_type' => 'BPKB',
            'owner_name' => 'Muhammad Zidan Amirullah',
            'vehicle_brand' => 'Honda',
            'vehicle_model' => 'PCX',
            'vehicle_year' => 2023,
            'collateral_condition' => 'Cukup Terawat',
            'market_value' => 28000000,
            'bank_value' => 25200000,
        ]);

        $evaluation->scores()->updateOrCreate(
            ['component' => 'character'],
            ['score' => 70, 'notes' => 'Catatan karakter debitur sangat kooperatif dan jujur.']
        );

        $this->actingAs($this->ao);
        $response = $this->get(route('v2.evaluations.print', $evaluation));
        $response->assertOk();

        // Aspect notes
        $response->assertSee('Catatan / Analisis Aspek Karakter:');
        $response->assertSee('Catatan karakter debitur sangat kooperatif dan jujur.');

        // Section 3 Capital (Modal) shows DAR and DER rows with their values instead of an empty placeholder
        $response->assertSee('Rasio hutang dibandingkan aset (DAR Neraca)');
        $response->assertSee('Rasio hutang dibandingkan modal (DER Neraca)');
        $response->assertSee('4,16%');
        $response->assertSee('4,65%');
        $response->assertSee('Nilai Capital (Modal)');

        // V2 Capacity & BPKB Collateral items match scenario instead of legacy V1 Sertifikat rows
        $response->assertSee('Margin Laba Usaha');
        $response->assertSee('Margin Laba: 29.7%');
        $response->assertSee('Usia Saat Jatuh Tempo Pinjaman');
        $response->assertDontSee('Rekening simpanan');
        $response->assertSee('Usia Kendaraan Bermotor');
        $response->assertSee('Kondisi Fisik &amp; Mesin Kendaraan', false);
        $response->assertDontSee('Rumah Tinggal Aktif');

        // Pure Karyawan debtor capital aspect is marked "Tidak Berlaku (N/A)"
        $evaluation->update([
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
            'customer_employment_status' => 'Swasta',
        ]);
        $responseKaryawan = $this->get(route('v2.evaluations.print', $evaluation));
        $responseKaryawan->assertOk();
        $responseKaryawan->assertSee('tidak berlaku');
        $responseKaryawan->assertSee('Tidak Berlaku');
        $responseKaryawan->assertDontSee('Rumah Milik Sendiri (SHM/SHGB)');
        $responseKaryawan->assertDontSee('Hutang SLIK &lt; 1x Gaji Tahunan', false);
    }
}
