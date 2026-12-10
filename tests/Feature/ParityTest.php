<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use App\Services\CreditScoringService;
use App\Services\Evaluations\CashFlowStageService;
use App\Services\Evaluations\NeracaStageService;
use App\Services\Evaluations\ScoringStageService;
use App\Services\LoanCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParityTest extends TestCase
{
    use RefreshDatabase;

    protected LoanCalculatorService $loanCalc;
    protected CreditScoringService $scoringService;
    protected CashFlowStageService $cashFlowService;
    protected NeracaStageService $neracaService;
    protected ScoringStageService $scoringStageService;
    protected User $user;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loanCalc = app(LoanCalculatorService::class);
        $this->scoringService = app(CreditScoringService::class);
        $this->cashFlowService = app(CashFlowStageService::class);
        $this->neracaService = app(NeracaStageService::class);
        $this->scoringStageService = app(ScoringStageService::class);

        $this->user = User::factory()->create();
        $this->customer = Customer::create([
            'name' => 'Debitur Uji Paritas',
            'identity_number' => '3516010101900001',
            'phone_number' => '081234567890',
            'address' => 'Jl. Uji No. 1',
        ]);
    }

    /**
     * Parity Test 1: Real evaluation ID 828 from v1 database.
     * Plafon: Rp 100,000,000 | 60 bln | 12% | Pinjaman Angsuran | Modal Kerja
     */
    public function test_parity_evaluation_828(): void
    {
        // 1. Calculator level
        $installment = $this->loanCalc->calculateInstallment(100000000, 12, 60, 'Pinjaman Angsuran');
        $this->assertSame(1000000.0, $installment['interest']);
        $this->assertSame(1666666.67, $installment['principal']);
        $this->assertSame(2666667.0, $installment['installment']);

        $costs = $this->loanCalc->calculateRealizationCosts(100000000, 60, null, null, 0, 0, 0, 0);
        $this->assertSame(1000000.0, $costs['provision_cost']);
        $this->assertSame(1000000.0, $costs['admin_cost']);
        $this->assertSame(2000000.0, $costs['total_cost']);

        $bankValue = $this->loanCalc->calculateCollateralBankValue('certificate', 250000000);
        $this->assertSame(200000000.0, $bankValue);

        // 2. Full Stage Services Parity
        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'application_id' => 'BPRPURI/20260706/A47826',
            'evaluation_date' => '2026-07-06',
            'loan_amount' => 100000000,
            'loan_term_months' => 60,
            'loan_interest_rate' => 12,
            'loan_type' => 'Pinjaman Angsuran',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
        ]);

        // 3 SLIK Loans from v1 evaluation 828
        $evaluation->loans()->createMany([
            ['bank_name' => 'PT. Bank Negara Indonesia', 'original_amount' => 10000000, 'outstanding_balance' => 6000000, 'installment_amount' => 1233333, 'collectibility' => 'Lancar'],
            ['bank_name' => 'PT. Bank Rakyat Indonesia', 'original_amount' => 25000000, 'outstanding_balance' => 18000000, 'installment_amount' => 944444, 'collectibility' => 'Lancar'],
            ['bank_name' => 'PT. BPR Puriseger Sentosa', 'original_amount' => 10000000, 'outstanding_balance' => 6000000, 'installment_amount' => 516667, 'collectibility' => 'Lancar'],
        ]);

        // Custom assets from v1 evaluation 828
        $customAssets = [
            ['name' => 'Rumah Tinggal', 'type' => 'Properti', 'estimated_price' => 250000000],
            ['name' => 'Sepeda Motor Supra', 'type' => 'Kendaraan', 'estimated_price' => 12000000],
        ];

        // Cash Flow Stage Service Save
        $cfResult = $this->cashFlowService->save($evaluation, [
            'op_opening_balance_before' => 25000000,
            'cash_in_business_before' => 20000000,
            'capital_injection_amount' => 100000000,
            'hh_living_before' => 3400000,
            'biz_hpp_before' => 8300000,
            'rpc_ratio' => 35,
        ]);

        // Assert Cashflow results match v1 evaluation 828
        $this->assertEquals(5605556.0, $cfResult->summary['net_cash_flow']);
        $this->assertEquals(2666667.0, $cfResult->calculations['installment']['installment']);
        $this->assertEquals(95.64, $cfResult->summary['dsr']);
        $this->assertEquals(73000000.0, $cfResult->summary['max_loan']);

        // Neraca Stage Service Save
        $neracaResult = $this->neracaService->save($evaluation, [
            'kas_usaha' => 25000000,
            'piutang_usaha' => 3000000,
            'persediaan' => 5000000,
            'custom_assets' => $customAssets,
        ]);

        // Assert Neraca results match v1 evaluation 828
        $this->assertEquals(295000000.0, $neracaResult->summary['total_assets']);
        $this->assertEquals(253300000.0, $neracaResult->summary['modal_usaha']);
        $this->assertEquals(10.17, $neracaResult->summary['dar']);
        $this->assertEquals(11.84, $neracaResult->summary['der']);

        // Scoring Stage Service Save
        $scoringResult = $this->scoringStageService->save($evaluation, [
            'char_credit_bureau' => 5,
            'char_info_consistency' => 3,
            'char_relationship' => 2,
            'char_stability' => 1,
            'char_reputation' => 3,
            'cap_rpc' => 4,
            'cap_lama_usaha' => 5,
            'cap_usia' => 3,
            'cap_pengelolaan' => 3,
            'capital_dar' => 5,
            'capital_der' => 5,
            'cond_lokasi' => 5,
            'cond_profit' => 4,
            'cond_dscr' => 1,
            'col_kepemilikan' => 5,
            'col_peruntukan' => 4,
            'col_lebar_jalan' => 4,
            'col_coverage' => 5,
            'col_marketable' => 3,
        ]);

        // Assert Scoring results match v1 evaluation 828
        $this->assertEquals(70.0, $scoringResult->calculations['character']['total100']);
        $this->assertEquals(76.0, $scoringResult->calculations['capacity']['total100']);
        $this->assertEquals(100.0, $scoringResult->calculations['capital']['total100']);
        $this->assertEquals(48.0, $scoringResult->calculations['condition']['total100']);
        $this->assertEquals(86.0, $scoringResult->calculations['collateral']['total100']);
        $this->assertEquals(3.91, $scoringResult->summary['final_score']);
        $this->assertEquals('Layak', $scoringResult->summary['label']);
    }

    /**
     * Parity Test 2: Real evaluation ID 758 from v1 database.
     * Plafon: Rp 10,000,000 | 16 bln | 24% | Pinjaman Angsuran | Modal Kerja
     */
    public function test_parity_evaluation_758(): void
    {
        // 1. Calculator level
        $installment = $this->loanCalc->calculateInstallment(10000000, 24, 16, 'Pinjaman Angsuran');
        $this->assertSame(200000.0, $installment['interest']);
        $this->assertSame(625000.0, $installment['principal']);
        $this->assertSame(825000.0, $installment['installment']);

        $bankValue = $this->loanCalc->calculateCollateralBankValue('certificate', 28000000);
        $this->assertSame(22400000.0, $bankValue);

        // 2. Full Stage Services Parity
        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'application_id' => 'BPRPURI/0026-01-20/151XLU',
            'evaluation_date' => '2026-01-20',
            'loan_amount' => 10000000,
            'loan_term_months' => 16,
            'loan_interest_rate' => 24,
            'loan_type' => 'Pinjaman Angsuran',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
        ]);

        // 4 SLIK Loans from v1 evaluation 758
        $evaluation->loans()->createMany([
            ['bank_name' => 'PT BUSSAN AUTO FINANCE', 'original_amount' => 5000000, 'outstanding_balance' => 2215796, 'installment_amount' => 817595, 'collectibility' => 'Lancar'],
            ['bank_name' => 'PT PERMODALAN NASIONAL MADANI', 'original_amount' => 5000000, 'outstanding_balance' => 2280000, 'installment_amount' => 252500, 'collectibility' => 'Lancar'],
            ['bank_name' => 'PT KREDIT PINTAR', 'original_amount' => 1000000, 'outstanding_balance' => 600000, 'installment_amount' => 7500, 'collectibility' => 'Lancar'],
            ['bank_name' => 'PT BANK BTPN SYARIAH', 'original_amount' => 5000000, 'outstanding_balance' => 2717692, 'installment_amount' => 255769, 'collectibility' => 'Lancar'],
        ]);

        $customAssets = [
            ['name' => '1 rumah', 'type' => 'Properti', 'estimated_price' => 150000000],
            ['name' => '1 mobil', 'type' => 'Properti', 'estimated_price' => 21000000],
            ['name' => '1 sepeda motor', 'type' => 'Properti', 'estimated_price' => 15000000],
        ];

        // Cash Flow Stage Service Save
        $cfResult = $this->cashFlowService->save($evaluation, [
            'op_opening_balance_before' => 3000000,
            'cash_in_business_before' => 8000000,
            'hh_living_before' => 2700000,
            'biz_hpp_before' => 1400000,
            'rpc_ratio' => 70,
        ]);

        // Assert Cashflow results match v1 evaluation 758
        $this->assertEquals(2566636.0, $cfResult->summary['net_cash_flow']);
        $this->assertEquals(825000.0, $cfResult->calculations['installment']['installment']);

        // Neraca Stage Service Save
        $neracaResult = $this->neracaService->save($evaluation, [
            'kas_usaha' => 3000000,
            'piutang_usaha' => 6000000,
            'persediaan' => 10000000,
            'custom_assets' => $customAssets,
        ]);

        // Assert Neraca results match v1 evaluation 758
        $this->assertEquals(205000000.0, $neracaResult->summary['total_assets']);
        $this->assertEquals(190586512.0, $neracaResult->summary['modal_usaha']);

        // Scoring Stage Service Save
        $scoringResult = $this->scoringStageService->save($evaluation, [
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
            'col_marketable' => 4,
        ]);

        // Assert Scoring results match v1 evaluation 758
        $this->assertEquals(4.96, $scoringResult->summary['final_score']);
        $this->assertEquals('Sangat Layak', $scoringResult->summary['label']);
    }

    /**
     * Parity Test 3: Real evaluation ID 817 from v1 database.
     * Plafon: Rp 80,000,000 | 21 bln | 6% | Pinjaman Musiman | Modal Kerja
     */
    public function test_parity_evaluation_817(): void
    {
        // 1. Calculator level (Pinjaman Musiman: principal = 0, interest only)
        $installment = $this->loanCalc->calculateInstallment(80000000, 6, 21, 'Pinjaman Musiman');
        $this->assertSame(400000.0, $installment['interest']);
        $this->assertSame(0.0, $installment['principal']);
        $this->assertSame(400000.0, $installment['installment']);

        $costs = $this->loanCalc->calculateRealizationCosts(80000000, 21, null, null, 0, 0, 0, 0);
        $this->assertSame(800000.0, $costs['provision_cost']);
        $this->assertSame(800000.0, $costs['admin_cost']);
        $this->assertSame(1600000.0, $costs['total_cost']);

        $bankValue = $this->loanCalc->calculateCollateralBankValue('Kendaraan Bermotor (BPKB)', 180000000);
        $this->assertSame(90000000.0, $bankValue);

        // 2. Full Stage Services Parity
        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'application_id' => 'BPRPURI/20260310/910VPF',
            'evaluation_date' => '2026-03-10',
            'loan_amount' => 80000000,
            'loan_term_months' => 21,
            'loan_interest_rate' => 6,
            'loan_type' => 'Pinjaman Musiman',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
        ]);

        // 2 SLIK Loans from v1 evaluation 817 (PT BSI)
        $evaluation->loans()->createMany([
            ['bank_name' => 'PT BSI 1', 'original_amount' => 20000000, 'outstanding_balance' => 14272766, 'installment_amount' => 356822, 'collectibility' => 'Lancar'],
            ['bank_name' => 'PT BSI 2', 'original_amount' => 250000000, 'outstanding_balance' => 239516520, 'installment_amount' => 5762586, 'collectibility' => 'Lancar'],
        ]);

        // Custom assets from v1 evaluation 817
        $customAssets = [
            ['name' => 'Rumah', 'type' => 'Properti', 'estimated_price' => 250000000],
            ['name' => 'Mobil 2', 'type' => 'Properti', 'estimated_price' => 280000000],
            ['name' => 'Sepda Motor 1', 'type' => 'Properti', 'estimated_price' => 20000000],
            ['name' => 'Sawah', 'type' => 'Properti', 'estimated_price' => 300000000],
        ];

        // Cash Flow Stage Service Save
        $cfResult = $this->cashFlowService->save($evaluation, [
            'op_opening_balance_before' => 20000000,
            'cash_in_business_before' => 30000000,
            'hh_living_before' => 3000000,
            'hh_education_before' => 500000,
            'hh_telecom_before' => 300000,
            'hh_other_before' => 500000,
            'biz_hpp_before' => 2000000,
            'biz_labor_before' => 6000000,
            'biz_telecom_before' => 500000,
            'biz_other_before' => 1000000,
            'rpc_ratio' => 70,
        ]);

        // Assert Cashflow results for 817
        $this->assertEquals(10080592.0, $cfResult->summary['net_cash_flow']);
        $this->assertEquals(400000.0, $cfResult->calculations['installment']['installment']);

        // Neraca Stage Service Save
        $neracaResult = $this->neracaService->save($evaluation, [
            'kas_usaha' => 20000000,
            'piutang_usaha' => 5000000,
            'persediaan' => 20000000,
            'custom_assets' => $customAssets,
        ]);

        // Assert Neraca results for 817
        $this->assertEquals(895000000.0, $neracaResult->summary['total_assets']);
        $this->assertEquals(620710714.0, $neracaResult->summary['modal_usaha']);
        $this->assertEquals(28.36, $neracaResult->summary['dar']);
        $this->assertEquals(40.89, $neracaResult->summary['der']);

        // Scoring Stage Service Save
        $scoringResult = $this->scoringStageService->save($evaluation, [
            'char_credit_bureau' => 5,
            'char_info_consistency' => 4,
            'char_relationship' => 1,
            'char_stability' => 4,
            'char_reputation' => 4,
            'cap_rpc' => 5,
            'cap_lama_usaha' => 5,
            'cap_usia' => 4,
            'cap_pengelolaan' => 5,
            'capital_dar' => 4,
            'capital_der' => 5,
            'cond_lokasi' => 4,
            'cond_profit' => 4,
            'cond_dscr' => 5,
            'col_kepemilikan' => 5,
            'col_peruntukan' => 4,
            'col_lebar_jalan' => 4,
            'col_coverage' => 5,
            'col_marketable' => 4,
        ]);

        // Assert Scoring results for 817
        $this->assertGreaterThan(4.0, $scoringResult->summary['final_score']);
        $this->assertEquals('Layak', $scoringResult->summary['label']);
    }
}
