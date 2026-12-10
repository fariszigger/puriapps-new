<?php

namespace Tests\Unit;

use App\Services\LoanCalculatorService;
use App\Services\SlikCalculatorService;
use Carbon\Carbon;
use Tests\TestCase;

class CalculatorTest extends TestCase
{
    protected LoanCalculatorService $loanCalc;
    protected SlikCalculatorService $slikCalc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loanCalc = new LoanCalculatorService();
        $this->slikCalc = new SlikCalculatorService();
    }

    public function test_loan_calculator_installment_angsuran(): void
    {
        // 100,000,000 for 60 months at 12% annual rate
        $result = $this->loanCalc->calculateInstallment(100000000, 12, 60, 'Pinjaman Angsuran');

        $this->assertSame(1000000.0, $result['interest']); // 100m * 12% / 12
        $this->assertSame(1666666.67, $result['principal']); // round(100m / 60, 2)
        $this->assertSame(2666667.0, $result['installment']); // 1m + 1.66666667m rounded
    }

    public function test_loan_calculator_installment_musiman(): void
    {
        // 80,000,000 for 21 months at 6% annual rate (principal = 0)
        $result = $this->loanCalc->calculateInstallment(80000000, 6, 21, 'Pinjaman Musiman');

        $this->assertSame(400000.0, $result['interest']); // 80m * 6% / 12
        $this->assertSame(0.0, $result['principal']);
        $this->assertSame(400000.0, $result['installment']);
    }

    public function test_loan_calculator_installment_anuitas(): void
    {
        $result = $this->loanCalc->calculateInstallment(50000000, 12, 24, 'Pinjaman Anuitas');

        $this->assertGreaterThan(0, $result['installment']);
        $this->assertSame(500000.0, $result['interest']); // 50m * 1%
        $this->assertGreaterThan(0, $result['principal']);
        $this->assertEqualsWithDelta($result['interest'] + $result['principal'], $result['installment'], 1.0);
    }

    public function test_loan_calculator_max_loan_rounded_to_nearest_million(): void
    {
        // Angsuran: net cash flow 10,000,000, RPC 80%, tenor 24, rate 12%
        $maxLoan = $this->loanCalc->calculateMaxLoan(10000000, 80, 24, 12, 'Pinjaman Angsuran');

        $this->assertGreaterThan(0, $maxLoan);
        // Must be multiple of 1,000,000
        $this->assertSame(0.0, fmod($maxLoan, 1000000));
    }

    public function test_loan_calculator_max_loan_musiman_capped_by_seasonal_revenue(): void
    {
        // Net Cash Flow 5,000,000, RPC 70% => capacity 3,500,000/bln. Rate 12% p.a. (1%/bln). Tenor 6 bln.
        // Formula kapasitas panen: (3.5m * 6) / (1 + (0.01 * 6)) = 21m / 1.06 = 19,811,320 => floor = 19,000,000.
        // Case 1: Seasonal revenue 15,000,000 (< 19m) => must cap at 15,000,000
        $details1 = $this->loanCalc->calculateMaxLoanDetails(5000000, 70, 6, 12, 'Pinjaman Musiman', 15000000);
        $this->assertSame(15000000.0, $details1['max_loan']);
        $this->assertTrue($details1['is_capped_by_seasonal']);
        $this->assertSame(15000000.0, $details1['seasonal_revenue']);

        // Case 2: Seasonal revenue 50,000,000 (> 19m) => harvest capacity is limiting factor (19,000,000)
        $details2 = $this->loanCalc->calculateMaxLoanDetails(5000000, 70, 6, 12, 'Pinjaman Musiman', 50000000);
        $this->assertSame(19000000.0, $details2['max_loan']);
        $this->assertFalse($details2['is_capped_by_seasonal']);
    }

    public function test_loan_calculator_realization_costs(): void
    {
        // Tenor >= 3 months uses 1% (0.01)
        $costsLong = $this->loanCalc->calculateRealizationCosts(100000000, 12, null, null, 10000, 50000, 20000, 0);
        $this->assertSame(1000000.0, $costsLong['provision_cost']);
        $this->assertSame(1000000.0, $costsLong['admin_cost']);
        $this->assertSame(2080000.0, $costsLong['total_cost']);

        // Tenor < 3 months uses 0.5% (0.005)
        $costsShort = $this->loanCalc->calculateRealizationCosts(100000000, 2, null, null, 0, 0, 0, 0);
        $this->assertSame(500000.0, $costsShort['provision_cost']);
        $this->assertSame(500000.0, $costsShort['admin_cost']);
        $this->assertSame(1000000.0, $costsShort['total_cost']);
    }

    public function test_loan_calculator_ratios(): void
    {
        // DSR: installment 2,000,000, other 1,000,000, net cash flow 6,000,000 -> 50%
        $dsr = $this->loanCalc->calculateDsr(2000000, 1000000, 6000000);
        $this->assertSame(50.0, $dsr);

        // DAR: totalExternal 50,000,000, totalAssets 100,000,000 -> 50%
        $dar = $this->loanCalc->calculateDar(50000000, 100000000);
        $this->assertSame(50.0, $dar);

        // DER: totalExternal 50,000,000, modalUsaha 25,000,000 -> 200%
        $der = $this->loanCalc->calculateDer(50000000, 25000000);
        $this->assertSame(200.0, $der);
    }

    public function test_loan_calculator_collateral_bank_value(): void
    {
        // Certificate -> 80%
        $this->assertSame(80000000.0, $this->loanCalc->calculateCollateralBankValue('certificate', 100000000));
        $this->assertSame(80000000.0, $this->loanCalc->calculateCollateralBankValue('SHM', 100000000));
        $this->assertSame(80000000.0, $this->loanCalc->calculateCollateralBankValue('property', 100000000));

        // Vehicle -> 50%
        $this->assertSame(50000000.0, $this->loanCalc->calculateCollateralBankValue('vehicle', 100000000));
        $this->assertSame(50000000.0, $this->loanCalc->calculateCollateralBankValue('Kendaraan Bermotor (BPKB)', 100000000));

        // Other -> 0%
        $this->assertSame(0.0, $this->loanCalc->calculateCollateralBankValue('other', 100000000));
    }

    public function test_slik_calculator_installments(): void
    {
        // Flat: (12,000,000 / 12) + (12,000,000 * 12% / 12) = 1,000,000 + 120,000 = 1,120,000
        $flat = $this->slikCalc->calculateInstallment(12000000, 12000000, 12, 12, 'Flat');
        $this->assertSame(1120000.0, $flat);

        // Musiman: only interest = 12,000,000 * 12% / 12 = 120,000
        $musiman = $this->slikCalc->calculateInstallment(12000000, 12000000, 12, 12, 'Musiman');
        $this->assertSame(120000.0, $musiman);

        // Anuitas
        $anuitas = $this->slikCalc->calculateInstallment(12000000, 12000000, 12, 12, 'Anuitas');
        $this->assertGreaterThan(0, $anuitas);

        // Efektif
        $efektif = $this->slikCalc->calculateInstallment(12000000, 6000000, 12, 12, 'Efektif');
        $this->assertGreaterThan(0, $efektif);
    }

    public function test_slik_calculator_tenor_months(): void
    {
        $start = Carbon::parse('2025-01-01');
        $end = Carbon::parse('2026-01-01');

        $this->assertSame(12, $this->slikCalc->calculateTenorMonths($start, $end));
    }
}
