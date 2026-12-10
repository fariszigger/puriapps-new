<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Stages\ScoringStage;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use App\Services\CreditScoringService;
use App\Services\Evaluations\PrudentialRuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EvaluationV2PrudentialScoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('view evaluations');
        Permission::findOrCreate('create evaluations');
        Permission::findOrCreate('update evaluations');
        Permission::findOrCreate('approve evaluations');

        $this->ao = User::factory()->create(['name' => 'Budi AO']);
        $this->ao->givePermissionTo(['view evaluations', 'create evaluations', 'update evaluations']);

        $this->customer = Customer::create([
            'name' => 'Fulan bin Fulan',
            'identity_number' => '3516010101900099',
            'phone_number' => '081234567899',
            'address' => 'Jl. Bhayangkara No. 5 Mojokerto',
            'dob' => '1980-05-15',
        ]);
    }

    protected function createEvaluation(array $overrides = []): EvaluationV2
    {
        return EvaluationV2::create(array_merge([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261010/PRUD01',
            'evaluation_date' => now()->toDateString(),
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12,
            'loan_type' => 'Pinjaman Angsuran',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Lama',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_entreprenuership_year' => 2018, // 8 years -> score 5
        ], $overrides));
    }

    public function test_credit_scoring_status_label_returns_sangat_baik_for_80_and_above(): void
    {
        $service = app(CreditScoringService::class);
        $result = $service->calculateScores([
            'char_credit_bureau' => 5,
            'char_info_consistency' => 4,
            'char_relationship' => 2,
            'char_stability' => 4,
            'char_reputation' => 5,
            'cap_rpc' => 5,
            'cap_lama_usaha' => 5,
            'cap_usia' => 5,
            'cap_pengelolaan' => 5,
            'capital_dar' => 5,
            'capital_der' => 5,
            'cond_lokasi' => 5,
            'cond_profit' => 5,
            'cond_dscr' => 5,
            'col_kepemilikan' => 5,
            'col_peruntukan' => 5,
            'col_lebar_jalan' => 5,
            'col_coverage' => 5,
            'col_marketable' => 5,
        ]);

        $this->assertEquals('Sangat Baik', $result['character']['status']);
        $this->assertEquals('Sangat Baik', $result['capacity']['status']);
        $this->assertEquals('Sangat Baik', $result['capital']['status']);
        $this->assertEquals('Sangat Baik', $result['condition']['status']);
        $this->assertEquals('Sangat Baik', $result['collateral']['status']);
    }

    public function test_prudential_slik_knockout_on_macet_or_diragukan(): void
    {
        $evaluation = $this->createEvaluation();
        $evaluation->loans()->create([
            'bank_name' => 'Bank Mandiri',
            'original_amount' => 15000000,
            'outstanding_balance' => 10000000,
            'installment_amount' => 750000,
            'collectibility' => 'Macet', // Kol 5
        ]);

        $service = app(PrudentialRuleService::class);
        $check = $service->evaluateRules($evaluation);

        $this->assertTrue($check['has_knockout']);
        $this->assertEquals('knockout', $check['rules']['slik']['status']);
        $this->assertStringContainsString('NPL', $check['rules']['slik']['message']);
    }

    public function test_prudential_coverage_knockout_when_below_100_percent(): void
    {
        $evaluation = $this->createEvaluation(['loan_amount' => 100000000]);
        // Collateral bank value only 70,000,000 -> 70% coverage
        $evaluation->collaterals()->create([
            'type' => 'vehicle',
            'owner_name' => 'Fulan bin Fulan',
            'surveyed_by' => $this->ao->id,
            'survey_date' => now()->toDateString(),
            'market_value' => 80000000,
            'bank_value' => 70000000,
        ]);

        $service = app(PrudentialRuleService::class);
        $check = $service->evaluateRules($evaluation);

        $this->assertTrue($check['has_knockout']);
        $this->assertEquals('knockout', $check['rules']['coverage']['status']);
        $this->assertStringContainsString('di bawah 100%', $check['rules']['coverage']['message']);
    }

    public function test_prudential_dsr_knockout_when_above_80_percent(): void
    {
        $evaluation = $this->createEvaluation();
        $evaluation->cashflow()->create([
            'net_cash_flow_before' => 5000000,
            'dsr' => 88.5, // > 80%
            'installment_proposed_amount' => 4425000,
        ]);

        $service = app(PrudentialRuleService::class);
        $check = $service->evaluateRules($evaluation);

        $this->assertTrue($check['has_knockout']);
        $this->assertEquals('knockout', $check['rules']['dsr']['status']);
        $this->assertStringContainsString('melampaui batas maksimal BPR (80%)', $check['rules']['dsr']['message']);
    }

    public function test_scoring_stage_computes_objective_scores_and_supports_sync(): void
    {
        $this->actingAs($this->ao);

        $evaluation = $this->createEvaluation(['loan_amount' => 50000000, 'loan_term_months' => 24]);
        // Upstream Cashflow: DSR = 40% (RPC -> score 4, DSCR = 2.5x -> score 5)
        $evaluation->cashflow()->create([
            'net_cash_flow_before' => 10000000,
            'cash_in_business_before' => 20000000,
            'biz_hpp_before' => 10000000, // Margin = 50% -> cond_profit score 5
            'dsr' => 40.0,
        ]);

        // Upstream Agunan: bank value 80,000,000 -> 160% coverage -> score 5
        $evaluation->collaterals()->create([
            'type' => 'certificate',
            'owner_name' => 'Fulan bin Fulan',
            'surveyed_by' => $this->ao->id,
            'survey_date' => now()->toDateString(),
            'market_value' => 100000000,
            'bank_value' => 80000000,
            'lebar_jalan' => 5.0, // 5 meters -> score 4
            'allocation' => 'Tempat Usaha dan Rumah Tinggal', // score 5
        ]);

        $component = Livewire::test(ScoringStage::class, ['evaluation' => $evaluation]);

        // Assert objective auto-derivation
        $this->assertEquals(4, $component->get('cap_rpc')); // DSR 40% -> 4
        $this->assertEquals(5, $component->get('cond_dscr')); // DSCR 2.5x -> 5
        $this->assertEquals(5, $component->get('col_coverage')); // 160% -> 5
        $this->assertEquals(5, $component->get('col_kepemilikan')); // Milik Sendiri -> 5
        $this->assertEquals(4, $component->get('col_lebar_jalan')); // 5m -> 4
        $this->assertEquals(5, $component->get('col_peruntukan')); // Usaha & Tinggal -> 5
        $this->assertEquals(2, $component->get('char_relationship')); // Nasabah Lama -> 2

        // Calling syncFromUpstream re-evaluates auto scores
        $component->call('syncFromUpstream')
            ->assertDispatched('scores-synced')
            ->assertSee('disinkronkan');
    }

    public function test_prudential_age_format_and_scoring_knockout_summary(): void
    {
        $this->customer->update([
            'dob' => now()->subYears(68)->subMonths(8)->toDateString(),
        ]);

        $evaluation = $this->createEvaluation([
            'loan_term_months' => 12,
            'final_score' => 4.22,
            'scoring_knockouts' => [
                [
                    'rule' => 'age_at_maturity_exceeded',
                    'name' => 'Usia Saat Jatuh Tempo > 65 Tahun',
                    'reason' => 'Usia debitur saat jatuh tempo adalah 69 tahun 8 bulan (Maksimum 65 tahun).',
                ],
            ],
            'stage_summaries' => [
                'scoring' => [
                    'final_score' => 4.22,
                    'label' => 'Tidak Layak',
                    'base_label' => 'Layak',
                    'has_knockout' => true,
                ],
            ],
        ]);

        $service = app(PrudentialRuleService::class);
        $ageRule = $service->checkAgeRule($evaluation);
        $scoringRule = $service->checkScoringRule($evaluation);

        $this->assertEquals('warning', $ageRule['status']);
        $this->assertStringContainsString('69 tahun 8 bulan', $ageRule['value']);
        $this->assertStringContainsString('69 tahun 8 bulan', $ageRule['message']);

        $this->assertEquals('warning', $scoringRule['status']);
        $this->assertEquals('4.22 (Layak dengan Perhatian!)', $scoringRule['value']);
        $this->assertStringContainsString("Skor murni 5C (4.22/5.00) memenuhi batas 'Layak'", $scoringRule['message']);
        $this->assertStringContainsString("namun status akhir menjadi 'Tidak Layak'", $scoringRule['message']);
        $this->assertStringContainsString('Usia Saat Jatuh Tempo > 65 Tahun', $scoringRule['message']);
    }
}
