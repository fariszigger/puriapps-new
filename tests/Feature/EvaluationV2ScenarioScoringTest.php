<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Stages\ScoringStage;
use App\Models\Customer;
use App\Models\EvaluationScoreSnapshot;
use App\Models\EvaluationV2;
use App\Models\LocalCondition;
use App\Models\SectorOutlook;
use App\Models\User;
use App\Services\Evaluations\PrudentialRuleService;
use App\Services\Evaluations\ScoringStageService;
use App\Services\Evaluations\SubmissionService;
use App\Services\Scoring\AutoAnswerResolver;
use App\Services\Scoring\ScenarioScoringService;
use App\Services\Scoring\ScoreOverrideService;
use App\Services\Scoring\ScoringProfileResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EvaluationV2ScenarioScoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $supervisor;
    protected Customer $customer;
    protected ScoringProfileResolver $resolver;
    protected ScenarioScoringService $scoringService;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['view evaluations', 'create evaluations', 'update evaluations', 'approve evaluations'] as $perm) {
            Permission::findOrCreate($perm);
        }

        $this->user = User::factory()->create(['name' => 'AO Pengusul']);
        $this->user->givePermissionTo(['view evaluations', 'create evaluations', 'update evaluations']);

        $this->supervisor = User::factory()->create(['name' => 'Kabag Kredit']);
        $this->supervisor->givePermissionTo(['view evaluations', 'approve evaluations']);

        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'identity_number' => '3515123456780001',
            'dob' => '1985-05-15',
            'address' => 'Jl. Majapahit No. 10 Mojokerto',
        ]);

        $this->resolver = app(ScoringProfileResolver::class);
        $this->scoringService = app(ScenarioScoringService::class);
    }

    protected function createEvaluation(array $overrides = []): EvaluationV2
    {
        return EvaluationV2::create(array_merge([
            'user_id' => $this->user->id,
            'customer_id' => $this->customer->id,
            'application_id' => 'APP-TEST-' . uniqid(),
            'evaluation_date' => now()->toDateString(),
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12,
            'loan_type' => 'Pinjaman Angsuran',
            'loan_scheme' => 'Modal Kerja',
            'loan_purpose' => 'Tambahan modal kerja perdagangan sembako',
            'approval_status' => 'draft',
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Lama',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_entreprenuership_year' => 2016,
            'customer_entreprenuership_place_status' => 'Milik Sendiri',
            'customer_dependents_count' => 2,
            'economic_sector' => 'Perdagangan Eceran',
            'economic_sector_code' => '4711',
            'path_distance' => 8.0,
            'scoring_references' => [
                ['name' => 'H. Ahmad', 'relation' => 'Supplier Utama', 'contact' => '08123456001', 'checked_at' => now()->toDateString()],
                ['name' => 'Pak RT Slamet', 'relation' => 'Ketua RT', 'contact' => '08123456002', 'checked_at' => now()->toDateString()],
            ],
            'scoring_attestations' => [
                'dhn_clear' => true,
                'no_active_litigation' => true,
                'no_fraud_trace' => true,
                'checked_at' => now()->toDateString(),
            ],
        ], $overrides));
    }

    protected function attachHealthyUpstreamData(EvaluationV2 $eval): void
    {
        $eval->loans()->create([
            'bank_name' => 'BRI',
            'original_amount' => 20000000,
            'outstanding_balance' => 5000000,
            'installment_amount' => 1000000,
            'collectibility' => 'Lancar',
            'max_dpd_12m' => 0,
            'is_restructured' => false,
            'has_writeoff_history' => false,
        ]);

        $eval->cashflow()->create([
            'cash_in_business_before' => 40000000,
            'biz_hpp_before' => 24000000, // 40% margin -> Rating 5
            'hh_living_before' => 4000000,
            'other_bank_installments_before' => 1000000,
            'net_cash_flow_before' => 11000000, // CFADS = 12,000,000
            'installment_proposed_total' => 2500000, // Total Debt Service = 3,500,000 -> DSCR = 3.43x
            'dsr' => 29.17,
            'capital_injection_amount' => 30000000,
        ]);

        $eval->balanceSheet()->create([
            'kas_usaha' => 30000000, // > 6x proposed installment & > 1.5x current liabilities
            'piutang_usaha' => 10000000,
            'persediaan' => 30000000,
            'total_assets' => 270000000,
            'kewajiban_lancar' => 5000000,
            'kewajiban_jangka_panjang' => 0,
            'modal_usaha' => 265000000,
            'dar' => 1.85,
            'der' => 1.89,
            'profit_current_before' => 50000000,
            'profit_past_before' => 35000000,
        ]);

        $eval->collaterals()->create([
            'surveyed_by' => $this->user->id,
            'survey_date' => now()->toDateString(),
            'type' => 'certificate',
            'owner_name' => 'Budi Santoso',
            'ownership_status' => 'Milik Sendiri',
            'proof_type' => 'SHM',
            'allocation' => 'Tempat Usaha dan Rumah Tinggal',
            'lebar_jalan' => 6.0,
            'market_value' => 150000000,
            'bank_value' => 120000000, // Coverage = 240% (LTV = 41.7% <= 60%)
            'path_distance' => 8.0,
        ]);

        SectorOutlook::create([
            'sector_code' => '4711',
            'sector_name' => 'Perdagangan Eceran',
            'rating' => 5,
            'is_prohibited' => false,
            'effective_date' => now()->subMonth()->toDateString(),
        ]);

        LocalCondition::create([
            'region_type' => 'regency',
            'region_name' => 'Mojokerto',
            'rating' => 5,
            'effective_date' => now()->subMonth()->toDateString(),
        ]);
    }

    public function test_unified_500_point_5c_structure_and_zero_based_normalization(): void
    {
        $eval = $this->createEvaluation();
        $this->attachHealthyUpstreamData($eval);

        $profile = $this->resolver->resolve($eval);

        // Verify unified 5C point allocation: 100 + 150 + 100 + 75 + 75 = 500 points (20/30/20/15/15%)
        $this->assertEquals(500, $profile['total_max_points']);
        $this->assertEquals(['character' => 100, 'capacity' => 150, 'capital' => 100, 'collateral' => 75, 'condition' => 75], $profile['max_points']);
        $this->assertEquals(['character' => 20, 'capacity' => 30, 'capital' => 20, 'collateral' => 15, 'condition' => 15], $profile['weights']);

        // Verify all 22 parameters sum to 500 max_points
        $questions = config('scoring_v2.questions');
        $this->assertCount(22, $questions);
        $this->assertEquals(500, collect($questions)->sum('max_points'));

        // Verify zero-based formula: Max Points * (Rating - 1) / 4
        $this->assertEquals(0.0, $this->scoringService->calculateParameterPoints(30, 1));
        $this->assertEquals(7.5, $this->scoringService->calculateParameterPoints(30, 2));
        $this->assertEquals(15.0, $this->scoringService->calculateParameterPoints(30, 3));
        $this->assertEquals(22.5, $this->scoringService->calculateParameterPoints(30, 4));
        $this->assertEquals(30.0, $this->scoringService->calculateParameterPoints(30, 5));

        // All 5s -> 500 / 500 (100% -> Grade A)
        $allFiveAnswers = array_fill_keys(array_keys($questions), 5);
        $result = $this->scoringService->calculate($eval->fresh(), $allFiveAnswers);
        $this->assertEquals(500.0, $result['total_points']);
        $this->assertEquals(100.0, $result['percentage']);
        $this->assertEquals('A', $result['base_grade']);
        $this->assertEquals('A', $result['final_grade']);
        $this->assertEquals('Sangat Layak', $result['kelayakan']);
        $this->assertEquals(5.00, $result['final_score']);

        // All 1s -> 0 / 500 (0% -> Grade E)
        $allOneAnswers = array_fill_keys(array_keys($questions), 1);
        $resultZero = $this->scoringService->calculate($eval->fresh(), $allOneAnswers);
        $this->assertEquals(0.0, $resultZero['total_points']);
        $this->assertEquals(0.0, $resultZero['percentage']);
        $this->assertEquals('E', $resultZero['final_grade']);
        $this->assertEquals('Tidak Layak', $resultZero['kelayakan']);
    }

    public function test_collateral_binding_policy_matrix_gate_g1_for_all_boundaries(): void
    {
        // 1. Sertifikat Elektronik -> APHT for ALL plafonds (even 10M)
        $evalEl = $this->createEvaluation(['loan_amount' => 10000000]);
        $evalEl->collaterals()->create([
            'surveyed_by' => $this->user->id,
            'survey_date' => now()->toDateString(),
            'type' => 'certificate',
            'owner_name' => 'Budi Santoso',
            'proof_type' => 'Sertifikat Elektronik (SHM)',
            'market_value' => 50000000,
            'bank_value' => 40000000,
        ]);
        $b1 = $this->resolver->resolveBindingPolicy($evalEl->fresh('collaterals'));
        $this->assertEquals('APHT', $b1['required_binding']);
        $this->assertEquals('high', $b1['binding_weight_tier']);

        // 2. SHM/SHGB < 25M -> Waarmerking
        $evalShmLow = $this->createEvaluation(['loan_amount' => 24999999]);
        $evalShmLow->collaterals()->create([
            'surveyed_by' => $this->user->id,
            'survey_date' => now()->toDateString(),
            'type' => 'certificate',
            'owner_name' => 'Budi Santoso',
            'proof_type' => 'SHM',
            'market_value' => 50000000,
            'bank_value' => 40000000,
        ]);
        $b2 = $this->resolver->resolveBindingPolicy($evalShmLow->fresh('collaterals'));
        $this->assertEquals('Waarmerking', $b2['required_binding']);

        // 3. SHM/SHGB >= 25M and < 50M -> SKMHT
        $evalShmMid = $this->createEvaluation(['loan_amount' => 25000000]);
        $evalShmMid->collaterals()->create([
            'surveyed_by' => $this->user->id,
            'survey_date' => now()->toDateString(),
            'type' => 'certificate',
            'owner_name' => 'Budi Santoso',
            'proof_type' => 'SHGB',
            'market_value' => 60000000,
            'bank_value' => 50000000,
        ]);
        $b3 = $this->resolver->resolveBindingPolicy($evalShmMid->fresh('collaterals'));
        $this->assertEquals('SKMHT', $b3['required_binding']);

        // 4. SHM/SHGB >= 50M -> APHT
        $evalShmHigh = $this->createEvaluation(['loan_amount' => 50000000]);
        $evalShmHigh->collaterals()->create([
            'surveyed_by' => $this->user->id,
            'survey_date' => now()->toDateString(),
            'type' => 'certificate',
            'owner_name' => 'Budi Santoso',
            'proof_type' => 'SHM',
            'market_value' => 100000000,
            'bank_value' => 80000000,
        ]);
        $b4 = $this->resolver->resolveBindingPolicy($evalShmHigh->fresh('collaterals'));
        $this->assertEquals('APHT', $b4['required_binding']);

        // 5. BPKB < 15M -> Waarmerking
        $evalBpkbLow = $this->createEvaluation(['loan_amount' => 14999999]);
        $evalBpkbLow->collaterals()->create([
            'surveyed_by' => $this->user->id,
            'survey_date' => now()->toDateString(),
            'type' => 'vehicle',
            'owner_name' => 'Budi Santoso',
            'proof_type' => 'BPKB',
            'market_value' => 30000000,
            'bank_value' => 24000000,
        ]);
        $b5 = $this->resolver->resolveBindingPolicy($evalBpkbLow->fresh('collaterals'));
        $this->assertEquals('Waarmerking', $b5['required_binding']);

        // 6. BPKB >= 15M -> Fidusia
        $evalBpkbHigh = $this->createEvaluation(['loan_amount' => 15000000]);
        $evalBpkbHigh->collaterals()->create([
            'surveyed_by' => $this->user->id,
            'survey_date' => now()->toDateString(),
            'type' => 'vehicle',
            'owner_name' => 'Budi Santoso',
            'proof_type' => 'BPKB',
            'market_value' => 30000000,
            'bank_value' => 24000000,
        ]);
        $b6 = $this->resolver->resolveBindingPolicy($evalBpkbHigh->fresh('collaterals'));
        $this->assertEquals('Fidusia', $b6['required_binding']);
    }

    public function test_ordered_override_caps_dscr_below_one_caps_grade_b_to_grade_d(): void
    {
        $eval = $this->createEvaluation();
        $this->attachHealthyUpstreamData($eval);

        // Force DSCR < 1.00x (CFADS = 2,000,000 vs Total Debt Service = 3,500,000 -> DSCR = 0.57x -> CP1 = 1)
        $eval->cashflow()->update([
            'net_cash_flow_before' => 1000000,
            'other_bank_installments_before' => 1000000,
            'installment_proposed_total' => 2500000,
            'dsr' => 45.0,
        ]);

        $result = $this->scoringService->calculate($eval->fresh(), ['CH3' => 5, 'CH4' => 5]);

        // Base points should still be high (>= 70% Grade B/A), but Rule 5 (DSCR < 1.0x) caps final_grade at D!
        $this->assertEquals(1, $result['answers']['CP1']);
        $this->assertTrue(in_array($result['base_grade'], ['A', 'B'], true));
        $this->assertEquals('D', $result['final_grade']);
        $this->assertEquals('Layak dengan Perhatian!', $result['kelayakan']);
        $this->assertTrue(collect($result['knockouts'])->contains('rule', 'dscr_below_1'));
    }

    public function test_slik_macet_or_prohibited_sector_forces_grade_e_tidak_layak(): void
    {
        $eval = $this->createEvaluation();
        $this->attachHealthyUpstreamData($eval);

        // Case 1: SLIK Kol 5 (Macet) -> CH1 = 1 -> Rule 1 forces Grade E
        $eval->loans()->update(['collectibility' => 'Macet']);
        $result1 = $this->scoringService->calculate($eval->fresh(), ['CH3' => 5, 'CH4' => 5]);

        $this->assertEquals(1, $result1['answers']['CH1']);
        $this->assertEquals('E', $result1['final_grade']);
        $this->assertEquals('Tidak Layak', $result1['kelayakan']);
        $this->assertTrue(collect($result1['knockouts'])->contains('rule', 'slik_kol_4_5'));

        // Case 2: Prohibited Sector (Gate G2 fail) -> Rule 2 forces Grade E
        $eval->loans()->update(['collectibility' => 'Lancar']);
        SectorOutlook::where('sector_code', '4711')->update(['is_prohibited' => true, 'rating' => 1]);

        $result2 = $this->scoringService->calculate($eval->fresh(), ['CH3' => 5, 'CH4' => 5]);
        $this->assertFalse($result2['gates']['G2']['passed']);
        $this->assertEquals('E', $result2['final_grade']);
        $this->assertEquals('Tidak Layak', $result2['kelayakan']);
        $this->assertTrue(collect($result2['knockouts'])->contains('rule', 'prohibited_sector'));
    }

    public function test_unsecured_or_weak_title_collateral_zeros_collateral_points_and_caps_at_grade_d(): void
    {
        $eval = $this->createEvaluation();
        $this->attachHealthyUpstreamData($eval);

        // Collateral with weak/unclear title (AJB / Petok D) -> CL1 = 1 -> Rule 8 zeros collateral points and caps at Grade D
        $eval->collaterals()->update([
            'proof_type' => 'Petok D / Letter C',
        ]);

        $result = $this->scoringService->calculate($eval->fresh(), ['CH3' => 5, 'CH4' => 5]);

        $this->assertEquals(1, $result['answers']['CL1']);
        $this->assertEquals(0.0, $result['collateral']['points']);
        $this->assertEquals('D', $result['final_grade']);
        $this->assertTrue(collect($result['knockouts'])->contains('rule', 'unsecured_collateral'));
    }

    public function test_age_at_maturity_over_65_mitigated_by_active_guarantor_in_scoring_and_prudential(): void
    {
        $this->customer->update(['dob' => now()->subYears(65)->toDateString()]); // Age at 24m maturity = 67

        $eval = $this->createEvaluation(['loan_term_months' => 24]);
        $this->attachHealthyUpstreamData($eval);

        // Without guarantor: CO2 = 1 and Rule 9 caps Grade at D; Prudential age rule is warning
        $resWithout = $this->scoringService->calculate($eval->fresh(), ['CH3' => 5, 'CH4' => 5]);
        $this->assertEquals(1, $resWithout['answers']['CO2']);
        $this->assertEquals('D', $resWithout['final_grade']);
        $this->assertTrue(collect($resWithout['knockouts'])->contains('rule', 'age_at_maturity_exceeded'));

        $prudWithout = app(PrudentialRuleService::class)->checkAgeRule($eval->fresh());
        $this->assertEquals('warning', $prudWithout['status']);

        // Attach active child/heir guarantor (age 32)
        $eval->guarantors()->create([
            'name' => 'Andi Santoso',
            'relationship' => 'Anak Kandung (Ahli Waris)',
            'age' => 32,
            'occupation' => 'Wiraswasta',
            'income' => 8000000,
        ]);

        $resWith = $this->scoringService->calculate($eval->fresh(), ['CH3' => 5, 'CH4' => 5]);
        $this->assertGreaterThanOrEqual(2, $resWith['answers']['CO2']);
        $this->assertEquals('A', $resWith['final_grade']);
        $this->assertFalse(collect($resWith['knockouts'])->contains('rule', 'age_at_maturity_exceeded'));

        $prudWith = app(PrudentialRuleService::class)->checkAgeRule($eval->fresh());
        $this->assertEquals('pass', $prudWith['status']);
    }

    public function test_maker_checker_override_enforces_guards_and_applies_approved_rating(): void
    {
        $eval = $this->createEvaluation();
        $this->attachHealthyUpstreamData($eval);

        $overrideService = app(ScoreOverrideService::class);

        // 1. CH1 and CL2 cannot be overridden
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $overrideService->requestOverride($eval, $this->user, 'CH1', 5, 4, 'upstream_anomaly', str_repeat('Valid justification text ', 2));
    }

    public function test_maker_checker_override_workflow_end_to_end(): void
    {
        $eval = $this->createEvaluation();
        $this->attachHealthyUpstreamData($eval);

        $overrideService = app(ScoreOverrideService::class);

        // Request +1 step override on CP4 (from 4 to 5)
        $override = $overrideService->requestOverride(
            $eval,
            $this->user,
            'CP4',
            4,
            5,
            'upstream_anomaly',
            'Debitur melampirkan SKU lama sejak 2014 yang terverifikasi kelurahan.'
        );
        $this->assertEquals('pending', $override->status);

        // Self-approval by requester is blocked
        try {
            $overrideService->approveOverride($override, $this->user);
            $this->fail('Self-approval should throw ValidationException');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('Self-Approval Ditolak', json_encode($e->errors()));
        }

        // Supervisor approves override
        $approved = $overrideService->approveOverride($override, $this->supervisor, 'Disetujui sesuai SKU.');
        $this->assertEquals('approved', $approved->status);

        $result = $this->scoringService->calculate($eval->fresh(), ['CH3' => 5, 'CH4' => 5]);
        $this->assertEquals(5, $result['answers']['CP4']);
        $this->assertEquals('overridden', $result['capacity']['items']['CP4']['state']);
    }

    public function test_auto_synced_parameters_are_locked_and_submission_creates_immutable_snapshot(): void
    {
        $this->actingAs($this->user);

        $eval = $this->createEvaluation();
        $this->attachHealthyUpstreamData($eval);

        // Test Livewire locking: attempting to change auto-synced CH1 or CP1 resets back to auto score
        $lw = Livewire::test(ScoringStage::class, ['evaluation' => $eval]);
        $this->assertEquals(5, $lw->get('answers.CH1'));

        $lw->set('answers.CH1', 1); // Attempt manual tamper on auto-locked parameter
        $this->assertEquals(5, $lw->get('answers.CH1')); // Remains locked at 5!

        // Save scoring stage via service
        app(ScoringStageService::class)->save($eval, [
            'answers' => ['CH3' => 5, 'CH4' => 5],
            'references' => $eval->scoring_references,
            'attestations' => $eval->scoring_attestations,
        ]);

        // Mark all stages completed so evaluation can be submitted
        $eval->refresh();
        $eval->stage_completed_at = [
            'data' => now()->toDateTimeString(),
            'slik' => now()->toDateTimeString(),
            'cashflow' => now()->toDateTimeString(),
            'neraca' => now()->toDateTimeString(),
            'agunan' => now()->toDateTimeString(),
            'scoring' => now()->toDateTimeString(),
        ];
        $eval->save();

        $submitted = app(SubmissionService::class)->send($eval, $this->user);
        $this->assertEquals('pending', $submitted->approval_status);
        $this->assertNotEmpty($submitted->submitted_snapshot['scoring_v2']);
        $this->assertEquals('A', $submitted->submitted_snapshot['scoring_v2']['final_grade']);

        // Verify immutable EvaluationScoreSnapshot row was persisted
        $snapshotRow = EvaluationScoreSnapshot::where('evaluation_v2_id', $eval->id)->first();
        $this->assertNotNull($snapshotRow);
        $this->assertEquals('A', $snapshotRow->final_grade);
        $this->assertGreaterThanOrEqual(450.0, (float) $snapshotRow->total_points);
    }

    public function test_new_1_4_field_verification_and_plain_number_500_scoring_summary(): void
    {
        // 1. Verify CH4 definition in config
        $ch4Conf = config('scoring_v2.questions.CH4');
        $this->assertNotNull($ch4Conf);
        $this->assertEquals('Konsistensi Informasi & Kooperatif Debitur (Hasil Verifikasi Lapangan)', $ch4Conf['label']);
        $this->assertStringContainsString('Seluruh keterangan debitur (usaha, penghasilan, tujuan kredit, kewajiban lain) sesuai hasil OTS', $ch4Conf['options'][5]);
        $this->assertStringContainsString('Sesuai, dengan selisih minor yang dapat dijelaskan (mis. omzet beda ≤ 10%); kooperatif', $ch4Conf['options'][4]);
        $this->assertStringContainsString('Ada beberapa ketidaksesuaian yang akhirnya terklarifikasi', $ch4Conf['options'][3]);
        $this->assertStringContainsString('Ketidaksesuaian material (mis. kewajiban lain tidak diungkap)', $ch4Conf['options'][2]);
        $this->assertStringContainsString('Informasi terindikasi dipalsukan/disembunyikan, atau menolak OTS dan verifikasi', $ch4Conf['options'][1]);

        $eval = $this->createEvaluation();
        $this->attachHealthyUpstreamData($eval);

        // 2. CH4 = 1 triggers Rule 1 (Automatic Reject Grade E)
        $resultReject = $this->scoringService->calculate($eval->fresh(), ['CH3' => 5, 'CH4' => 1]);
        $this->assertEquals('E', $resultReject['final_grade']);
        $this->assertEquals('Tidak Layak', $resultReject['kelayakan']);
        $this->assertTrue(collect($resultReject['knockouts'])->contains('rule', 'slik_kol_4_5'));

        // 3. Test plain number summary (groups and total sum up to 500 instead of scale)
        $questions = config('scoring_v2.questions');
        $allFiveAnswers = array_fill_keys(array_keys($questions), 5);
        $result = $this->scoringService->calculate($eval->fresh(), $allFiveAnswers);

        // Group results: nilai and skala are plain numbers equaling group points
        $this->assertEquals(100.0, $result['character']['points']);
        $this->assertEquals(100.0, $result['character']['nilai']);
        $this->assertEquals(100.0, $result['character']['skala']);

        $this->assertEquals(150.0, $result['capacity']['points']);
        $this->assertEquals(150.0, $result['capacity']['nilai']);
        $this->assertEquals(150.0, $result['capacity']['skala']);

        $this->assertEquals(100.0, $result['capital']['points']);
        $this->assertEquals(100.0, $result['capital']['nilai']);
        $this->assertEquals(100.0, $result['capital']['skala']);

        $this->assertEquals(75.0, $result['condition']['points']);
        $this->assertEquals(75.0, $result['condition']['nilai']);
        $this->assertEquals(75.0, $result['condition']['skala']);

        $this->assertEquals(75.0, $result['collateral']['points']);
        $this->assertEquals(75.0, $result['collateral']['nilai']);
        $this->assertEquals(75.0, $result['collateral']['skala']);

        // Total summarizes to 500 plain points
        $totalSum = $result['character']['points'] + $result['capacity']['points'] + $result['capital']['points'] + $result['condition']['points'] + $result['collateral']['points'];
        $this->assertEquals(500.0, $totalSum);
        $this->assertEquals(500.0, $result['total_points']);
        $this->assertEquals(500.0, $result['max_points']);

        // 4. Verify print view renders new 1.4 label and 500 summary
        $this->actingAs($this->user);
        $eval->scoring_answers = $allFiveAnswers;
        $eval->save();

        $response = $this->get(route('v2.evaluations.print', $eval));
        $response->assertOk();
        $response->assertSee('Konsistensi Informasi &amp; Kooperatif Debitur (Hasil Verifikasi Lapangan)', false);
        $response->assertSee('500 Poin');
        $response->assertSee('490.0 / 500');
        // When loan_type is Pinjaman Angsuran, Sumber Pelunasan Jatuh Tempo must NOT be shown
        $response->assertDontSee('Sumber Pelunasan Jatuh Tempo');

        // Verify hardcoded zero rows for Beban Depresiasi and Diamortisasi are removed from print view
        $response->assertDontSee('Beban Depresiasi Aset Tetap / Inventaris');
        $response->assertDontSee('Beban Lainnya yang Diamortisasi');

        // When loan_type is Pinjaman Musiman, Sumber Pelunasan Jatuh Tempo must be shown
        $eval->loan_type = 'Pinjaman Musiman';
        $eval->seasonal_loan_repayment_source = 'Hasil panen raya jagung';
        $eval->save();

        $responseMusiman = $this->get(route('v2.evaluations.print', $eval));
        $responseMusiman->assertOk();
        $responseMusiman->assertSee('Sumber Pelunasan Jatuh Tempo');
        $responseMusiman->assertSee('Hasil panen raya jagung');
    }
}
