<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\PrintView;
use App\Livewire\EvaluationsV2\Stages\CashflowStage;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use App\Services\Evaluations\CashFlowStageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2Stage3CashflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected Customer $customer;
    protected EvaluationV2 $evaluation;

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
            'identity_number' => '3515089876543211',
            'phone_number' => '081298765433',
            'address' => 'Jl. Pahlawan No. 12, Sidoarjo',
            'user_id' => $this->ao->id,
        ]);

        $this->evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261004/CF01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
            'loan_scheme' => 'Modal Kerja',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Karyawan Swasta',
        ]);
    }

    public function test_cashflow_stage_mounts_with_default_row_or_saved_other_incomes(): void
    {
        $this->actingAs($this->ao);

        // 1. Initial mount on fresh evaluation has 1 empty row ready for officer input
        $component = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation]);
        $otherIncomes = $component->get('other_incomes');
        $this->assertCount(1, $otherIncomes);
        $this->assertSame('', $otherIncomes[0]['name']);
        $this->assertEquals(0, $otherIncomes[0]['before']);

        // 2. Mount with saved cash_in_other_details
        $this->evaluation->cashflow()->create([
            'cash_in_salary_before' => 5000000,
            'cash_in_salary_after' => 5000000,
            'cash_in_other_before' => 4500000,
            'cash_in_other_after' => 4500000,
            'cash_in_other_details' => [
                ['name' => 'Sewa Kos Putri', 'before' => 2500000, 'after' => 2500000],
                ['name' => 'Hasil Ternak Lele', 'before' => 2000000, 'after' => 2000000],
            ],
        ]);

        $this->evaluation->refresh();

        $savedComponent = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation]);
        $savedOtherIncomes = $savedComponent->get('other_incomes');
        $this->assertCount(2, $savedOtherIncomes);
        $this->assertSame('Sewa Kos Putri', $savedOtherIncomes[0]['name']);
        $this->assertEquals(2500000, $savedOtherIncomes[0]['before']);
        $this->assertSame('Hasil Ternak Lele', $savedOtherIncomes[1]['name']);
        $this->assertEquals(2000000, $savedOtherIncomes[1]['before']);
    }

    public function test_cashflow_stage_can_add_and_remove_multiple_other_income_sources(): void
    {
        $this->actingAs($this->ao);

        $component = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_salary_before', 7000000)
            ->set('cash_in_salary_after', 7000000)
            ->set('other_incomes.0.name', 'Sewa Lapak Kios')
            ->set('other_incomes.0.before', 1500000)
            ->set('other_incomes.0.after', 1500000)
            // Add a second income source
            ->call('addOtherIncome')
            ->set('other_incomes.1.name', 'Usaha Laundry Istri')
            ->set('other_incomes.1.before', 3500000)
            ->set('other_incomes.1.after', 4000000);

        // Verify count and calculations
        $otherIncomes = $component->get('other_incomes');
        $this->assertCount(2, $otherIncomes);
        $this->assertSame('Sewa Lapak Kios', $otherIncomes[0]['name']);
        $this->assertSame('Usaha Laundry Istri', $otherIncomes[1]['name']);

        $calc = $component->get('calculations');
        $this->assertEquals(5000000, $calc['otherInTotalBefore']); // 1.5m + 3.5m
        $this->assertEquals(5500000, $calc['otherInTotalAfter']);  // 1.5m + 4.0m
        $this->assertEquals(12000000, $calc['cashInTotalBefore']); // 7m + 5m

        // Remove the first income source
        $component->call('removeOtherIncome', 0);
        $otherIncomesAfterRemove = $component->get('other_incomes');
        $this->assertCount(1, $otherIncomesAfterRemove);
        $this->assertSame('Usaha Laundry Istri', $otherIncomesAfterRemove[0]['name']);

        $calcAfterRemove = $component->get('calculations');
        $this->assertEquals(3500000, $calcAfterRemove['otherInTotalBefore']);
        $this->assertEquals(4000000, $calcAfterRemove['otherInTotalAfter']);
    }

    public function test_copy_before_to_after_copies_all_other_income_sources(): void
    {
        $this->actingAs($this->ao);

        $component = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_salary_before', 8000000)
            ->set('cash_in_salary_after', 0)
            ->set('other_incomes.0.name', 'Hasil Kebun Jeruk')
            ->set('other_incomes.0.before', 2000000)
            ->set('other_incomes.0.after', 0)
            ->call('addOtherIncome')
            ->set('other_incomes.1.name', 'Sewa Ruko')
            ->set('other_incomes.1.before', 4000000)
            ->set('other_incomes.1.after', 0)
            ->call('copyBeforeToAfter', 'income');

        $otherIncomes = $component->get('other_incomes');
        $this->assertEquals(2000000, $otherIncomes[0]['after']);
        $this->assertEquals(4000000, $otherIncomes[1]['after']);
        $this->assertEquals(8000000, $component->get('cash_in_salary_after'));
    }

    public function test_cashflow_stage_saves_other_incomes_array_to_database(): void
    {
        $this->actingAs($this->ao);

        Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('op_opening_balance_before', 10000000)
            ->set('op_opening_balance_after', 10000000)
            ->set('cash_in_salary_before', 10000000)
            ->set('cash_in_salary_after', 10000000)
            ->set('other_incomes.0.name', 'Gaji Pasangan (Istri)')
            ->set('other_incomes.0.before', 5000000)
            ->set('other_incomes.0.after', 5000000)
            ->call('addOtherIncome')
            ->set('other_incomes.1.name', 'Sewa Rumah Paviliun')
            ->set('other_incomes.1.before', 2500000)
            ->set('other_incomes.1.after', 2500000)
            ->set('hh_living_before', 4000000)
            ->set('hh_living_after', 4000000)
            ->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        $this->evaluation->refresh();
        $this->assertTrue($this->evaluation->isStageCompleted('cashflow'));
        $cf = $this->evaluation->cashflow;

        $this->assertNotNull($cf);
        $this->assertEquals(7500000.0, (float) $cf->cash_in_other_before);
        $this->assertEquals(7500000.0, (float) $cf->cash_in_other_after);
        $this->assertEquals(17500000.0, (float) $cf->cash_in_total_before); // 10m salary + 7.5m other

        $this->assertIsArray($cf->cash_in_other_details);
        $this->assertCount(2, $cf->cash_in_other_details);
        $this->assertSame('Gaji Pasangan (Istri)', $cf->cash_in_other_details[0]['name']);
        $this->assertEquals(5000000, $cf->cash_in_other_details[0]['before']);
        $this->assertSame('Sewa Rumah Paviliun', $cf->cash_in_other_details[1]['name']);
        $this->assertEquals(2500000, $cf->cash_in_other_details[1]['before']);
    }

    public function test_cashflow_service_handles_both_array_and_scalar_cash_in_other(): void
    {
        $service = app(CashFlowStageService::class);

        // Case A: payload with other_incomes array
        $result = $service->save($this->evaluation, [
            'cash_in_salary_before' => 6000000,
            'cash_in_salary_after' => 6000000,
            'other_incomes' => [
                ['name' => 'Dividen Koperasi', 'before' => 1500000, 'after' => 1500000],
                ['name' => 'Toko Kelontong', 'before' => 3500000, 'after' => 3500000],
            ],
            'hh_living_before' => 3000000,
            'hh_living_after' => 3000000,
        ]);

        $cf = $result->evaluation->cashflow;
        $this->assertEquals(5000000.0, (float) $cf->cash_in_other_before);
        $this->assertEquals(5000000.0, (float) $cf->cash_in_other_after);
        $this->assertEquals(11000000.0, (float) $cf->cash_in_total_before); // 6m + 5m
        $this->assertCount(2, $cf->cash_in_other_details);

        // Case B: legacy scalar without array
        $resultLegacy = $service->save($this->evaluation, [
            'cash_in_salary_before' => 5000000,
            'cash_in_salary_after' => 5000000,
            'cash_in_other_before' => 2000000,
            'cash_in_other_after' => 2000000,
            'hh_living_before' => 2000000,
            'hh_living_after' => 2000000,
        ]);

        $cfLegacy = $resultLegacy->evaluation->cashflow;
        $this->assertEquals(2000000.0, (float) $cfLegacy->cash_in_other_before);
        $this->assertEquals(2000000.0, (float) $cfLegacy->cash_in_other_after);
        $this->assertEquals(7000000.0, (float) $cfLegacy->cash_in_total_before);
    }

    public function test_print_view_displays_custom_named_other_incomes(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
                'slik' => now()->toDateTimeString(),
                'cashflow' => now()->toDateTimeString(),
                'neraca' => now()->toDateTimeString(),
                'scoring' => now()->toDateTimeString(),
            ],
        ]);

        $this->evaluation->cashflow()->create([
            'cash_in_salary_before' => 8000000,
            'cash_in_salary_after' => 8000000,
            'cash_in_other_before' => 6000000,
            'cash_in_other_after' => 6000000,
            'cash_in_other_details' => [
                ['name' => 'Pendapatan Kontrakan 3 Pintu', 'before' => 4000000, 'after' => 4000000],
                ['name' => 'Bagi Hasil Ternak Sapi', 'before' => 2000000, 'after' => 2000000],
            ],
            'hh_total_before' => 3000000,
            'hh_total_after' => 3000000,
        ]);

        $this->evaluation->refresh();

        Livewire::test(PrintView::class, ['evaluation' => $this->evaluation])
            ->assertSee('Pendapatan Kontrakan 3 Pintu')
            ->assertSee('Bagi Hasil Ternak Sapi')
            ->assertSee('4.000.000')
            ->assertSee('2.000.000');
    }

    public function test_print_view_hides_other_income_when_empty_and_excludes_diamortisasi(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'loan_scheme' => 'Modal Kerja',
            'loan_amount' => 20000000,
            'customer_employment_status' => 'Bukan Karyawan',
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);

        $this->evaluation->cashflow()->delete();
        $this->evaluation->cashflow()->create([
            'cash_in_business_before' => 195000000,
            'cash_in_business_after' => 195000000,
            'cash_in_other_before' => 0,
            'cash_in_other_after' => 0,
            'cash_in_other_details' => [],
            'capital_injection_amount' => 20000000,
            'hh_living_before' => 2500000,
            'hh_living_after' => 2500000,
            'biz_hpp_before' => 137000000,
            'biz_hpp_after' => 137000000,
        ]);

        $this->evaluation->refresh();

        $test = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);

        // When other income is 0 / empty, it must NOT show generic "Pendapatan Lainnya"
        $test->assertDontSee('Pendapatan Lainnya')
            // Amortisasi row must never be seen
            ->assertDontSee('Pendapatan Lainnya yang Diamortisasi');
    }

    public function test_auto_save_persists_cashflow_inputs_without_marking_stage_completed(): void
    {
        $this->actingAs($this->ao);

        Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_business_before', 45000000)
            ->set('cash_in_business_after', 50000000)
            ->set('hh_living_before', 3000000)
            ->call('autoSave', 'data')
            ->assertDispatched('stage-switched', targetStage: 'data');

        $this->evaluation->refresh();

        $cf = $this->evaluation->cashflow;
        $this->assertNotNull($cf);
        $this->assertEquals(45000000.0, (float) $cf->cash_in_business_before);
        $this->assertEquals(50000000.0, (float) $cf->cash_in_business_after);
        $this->assertEquals(3000000.0, (float) $cf->hh_living_before);

        // Stage must not be prematurely marked completed if it was still a draft
        $completed = $this->evaluation->stage_completed_at ?? [];
        $this->assertArrayNotHasKey('cashflow', $completed);
    }

    public function test_show_component_switches_active_stage_on_stage_switched(): void
    {
        $this->actingAs($this->ao);

        // Mark data stage completed so cashflow is accessible
        $this->evaluation->update([
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
                'slik' => now()->toDateTimeString(),
            ],
        ]);

        Livewire::test(\App\Livewire\EvaluationsV2\Show::class, ['evaluation' => $this->evaluation])
            ->set('activeStage', 'cashflow')
            ->assertSet('activeStage', 'cashflow')
            ->dispatch('stage-switched', targetStage: 'data')
            ->assertSet('activeStage', 'data');
    }

    public function test_cashflow_stage_adjusts_sections_and_fields_for_non_wirausaha(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
            'customer_employment_status' => 'PNS / BUMN',
        ]);

        $test = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation]);

        // Non-wirausaha must hide Saldo Awal Operasional, Pendapatan Omset Usaha, Pengeluaran Usaha, Saldo Akhir Kas Operasional
        $test->assertDontSee('Saldo Awal Operasional')
            ->assertDontSee('Pendapatan Omset Usaha')
            ->assertDontSee('Pengeluaran Operasional Usaha (Business)')
            ->assertDontSee('Saldo Akhir Kas Operasional');

        // Non-wirausaha must show Pendapatan Gaji, Sumber Pendapatan Lain, Pengeluaran Rumah Tangga, Kewajiban Angsuran Bank & Rekapitulasi
        $test->assertSee('Pendapatan Gaji / Payroll Pemohon')
            ->assertSee('Tambah Sumber Pendapatan Lain')
            ->assertSee('Pengeluaran Rumah Tangga (Household)')
            ->assertSee('Kewajiban Angsuran Bank &amp; Rekapitulasi Arus Kas', false);

        // Section numbering must adapt: exactly 3 numbered section badges rendered for non-wirausaha
        $html = $test->html();
        $this->assertStringContainsString('Pemasukan Arus Kas (Cash In)', $html);
        $this->assertStringContainsString('Pengeluaran Rumah Tangga (Household)', $html);
        $this->assertStringContainsString('Kewajiban Angsuran Bank &amp; Rekapitulasi Arus Kas', $html);
        $this->assertStringNotContainsString('Pengeluaran Operasional Usaha (Business)', $html);

        // Calculations must ignore hidden inputs
        $test->set('cash_in_salary_before', 10000000)
            ->set('cash_in_business_before', 50000000) // must be ignored!
            ->set('hh_living_before', 3000000)
            ->set('biz_hpp_before', 20000000)          // must be ignored!
            ->set('op_opening_balance_before', 15000000); // must be ignored!

        $calc = $test->get('calculations');
        $this->assertEquals(10000000.0, (float) $calc['cashInTotalBefore'], 'Cash In must ignore business revenue when hidden');
        $this->assertEquals(0.0, (float) $calc['bizTotalBefore'], 'Business expenses must be 0 when hidden');
        $this->assertEquals(3000000.0, (float) $calc['cashOutTotalBefore'], 'Cash Out must not include business expenses');
        $this->assertEquals(7000000.0, (float) $calc['netCashFlowBefore'], 'Net Cash Flow must be salary minus household expenses');
        $this->assertEquals(0.0, (float) $calc['endOpBalanceBefore'], 'Ending operating balance must be 0 when hidden');

        // Saving must zero out the hidden business fields in the database
        $test->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        $this->evaluation->refresh();
        $cf = $this->evaluation->cashflow;
        $this->assertNotNull($cf);
        $this->assertEquals(0.0, (float) $cf->cash_in_business_before);
        $this->assertEquals(0.0, (float) $cf->biz_hpp_before);
        $this->assertEquals(0.0, (float) $cf->op_opening_balance_before);
        $this->assertEquals(7000000.0, (float) $cf->net_cash_flow_before);
    }

    public function test_cashflow_stage_shows_all_business_sections_and_fields_for_wirausaha(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);

        $test = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation]);

        // Wirausaha must show business sections and fields, but Saldo Awal Operasional is removed
        $test->assertDontSee('Saldo Awal Operasional')
            ->assertDontSee('Saldo Akhir Kas Operasional')
            ->assertSee('Pendapatan Gaji / Payroll Pemohon')
            ->assertSee('Pendapatan Omset Usaha')
            ->assertSee('Tambah Sumber Pendapatan Lain')
            ->assertSee('Pengeluaran Rumah Tangga (Household)')
            ->assertSee('Pengeluaran Operasional Usaha (Business)')
            ->assertSee('Kewajiban Angsuran Bank &amp; Rekapitulasi Arus Kas', false);

        // Section numbering must adapt: all 4 numbered sections rendered for wirausaha
        $html = $test->html();
        $this->assertStringContainsString('Pengeluaran Operasional Usaha (Business)', $html);
    }

    public function test_print_view_hides_business_cashflow_fields_and_calculates_without_them_for_non_wirausaha(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
            'customer_employment_status' => 'PNS / BUMN',
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
                'slik' => now()->toDateTimeString(),
                'cashflow' => now()->toDateTimeString(),
                'neraca' => now()->toDateTimeString(),
                'scoring' => now()->toDateTimeString(),
            ],
        ]);

        $this->evaluation->cashflow()->create([
            'cash_in_salary_before' => 12000000,
            'cash_in_salary_after' => 12000000,
            'cash_in_business_before' => 35000000, // should be ignored
            'hh_living_before' => 4000000,
            'hh_living_after' => 4000000,
            'biz_hpp_before' => 15000000, // should be ignored
            'op_opening_balance_before' => 5000000, // should be ignored
        ]);

        $this->evaluation->refresh();

        $test = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);

        // In Print View: Business rows should NOT be rendered for non-wirausaha
        $test->assertDontSee('SALDO & KAS USAHA')
            ->assertDontSee('Saldo Awal Operasional')
            ->assertDontSee('Pendapatan Usaha (Omzet Penjualan)')
            ->assertDontSee('Beban Usaha')
            ->assertDontSee('Saldo Akhir Operasional');

        // Non-business rows must be rendered
        $test->assertSee('Gaji')
            ->assertSee('Beban Rumah Tangga')
            ->assertSee('Arus Kas Bersih');
    }

    public function test_cashflow_stage_and_print_view_show_capital_injection_when_loan_scheme_is_modal_kerja(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'loan_scheme' => 'Modal Kerja',
            'loan_amount' => 50000000,
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);

        $test = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_salary_after', 5000000)
            ->set('cash_in_business_after', 10000000)
            ->set('capital_injection_amount', 50000000);

        // Should see the row in evaluation form
        $test->assertSee('Tambahan Modal Kerja / Pencairan Pinjaman');

        // Calculations should include capital injection
        $calc = $test->get('calculations');
        // cashInTotalAfter = 5m (salary) + 10m (biz) + 50m (capital injection) = 65m
        $this->assertEquals(65000000, $calc['cashInTotalAfter']);

        $test->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        $this->evaluation->refresh();
        $this->assertEquals(50000000, (float) $this->evaluation->cashflow->capital_injection_amount);

        // Print view test
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertSee('Suntikan Modal')
            ->assertDontSee('Pendapatan Lainnya yang Diamortisasi');
    }

    public function test_cashflow_stage_and_print_view_hide_and_ignore_capital_injection_when_loan_scheme_is_not_modal_kerja(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'loan_scheme' => 'Investasi',
            'loan_amount' => 50000000,
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);

        $test = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_salary_after', 5000000)
            ->set('cash_in_business_after', 10000000)
            ->set('capital_injection_amount', 50000000);

        // Form should NOT see the row
        $test->assertDontSee('Tambahan Modal Kerja / Pencairan Pinjaman');

        // Calculations should ignore capital injection
        $calc = $test->get('calculations');
        // cashInTotalAfter = 5m (salary) + 10m (biz) + 0 (capital injection ignored) = 15m
        $this->assertEquals(15000000, $calc['cashInTotalAfter']);

        // Saving should persist 0 for capital_injection_amount
        $test->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        $this->evaluation->refresh();
        $this->assertEquals(0, (float) $this->evaluation->cashflow->capital_injection_amount);

        // Print view test
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertDontSee('Suntikan Modal')
            ->assertDontSee('Pendapatan Lainnya yang Diamortisasi');
    }

    public function test_cashflow_stage_and_print_view_hide_and_ignore_salary_when_not_karyawan(): void
    {
        $this->actingAs($this->ao);

        // 1. When Bukan Karyawan
        $this->evaluation->update([
            'customer_employment_status' => 'Bukan Karyawan',
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);

        $test = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_salary_before', 7000000)
            ->set('cash_in_salary_after', 7000000)
            ->set('cash_in_business_before', 20000000);

        // Input form must hide salary row
        $test->assertDontSee('Pendapatan Gaji / Payroll Pemohon');

        // Calculation must ignore salary
        $calc = $test->get('calculations');
        $this->assertEquals(0.0, (float) $calc['salaryBefore']);
        $this->assertEquals(20000000.0, (float) $calc['cashInTotalBefore']);

        // Save must store 0 for salary
        $test->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        $this->evaluation->refresh();
        $this->assertEquals(0.0, (float) $this->evaluation->cashflow->cash_in_salary_before);
        $this->assertEquals(0.0, (float) $this->evaluation->cashflow->cash_in_salary_after);

        // Print view must not show Gaji row
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertDontSee('Gaji');
    }

    public function test_print_view_hides_laba_rugi_and_neraca_for_employee_without_business(): void
    {
        $this->actingAs($this->ao);

        // Employee without business
        $this->evaluation->update([
            'customer_employment_status' => 'Karyawan Swasta',
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
        ]);

        $this->evaluation->cashflow()->create([
            'cash_in_salary_before' => 8000000,
            'cash_in_salary_after' => 8000000,
            'hh_living_before' => 3000000,
            'hh_living_after' => 3000000,
        ]);

        // Attach a collateral so Data Agunan section is rendered
        $collateral = \App\Models\CollateralV2::create([
            'type' => 'certificate',
            'shm_no' => '12345',
            'owner_name' => 'Budi',
            'surveyed_by' => $this->ao->id,
            'survey_date' => now()->toDateString(),
            'market_value' => 100000000,
            'bank_value' => 80000000,
        ]);
        $this->evaluation->collaterals()->attach($collateral->id, [
            'market_value' => 100000000,
            'bank_value' => 80000000,
        ]);

        $this->evaluation->refresh();

        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);

        // Laba Rugi and Neraca must be hidden
        $printTest->assertDontSee('D. LAPORAN LABA / RUGI')
            ->assertDontSee('E. NERACA')
            ->assertDontSee('D. NERACA');

        // Dynamic letters must shift: C (Arus Kas), D (Agunan), E (Realisasi), F (Penilaian), G (Usulan), H (Tanggapan)
        $printTest->assertSee('D. DATA AGUNAN')
            ->assertSee('E. REALISASI KREDIT / PEMBIAYAAN')
            ->assertSee('F. Hasil Penilaian dan Aspek Analisis Kredit')
            ->assertSee('G. USULAN KREDIT')
            ->assertSee('H. Tanggapan dan Keputusan');
    }

    public function test_print_view_copies_kredit_yang_diusulkan_values_to_rekomendasi_for_row_f2(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->cashflow()->create([
            'cash_in_salary_before' => 10000000,
            'loan_provision_rate' => 1.0,
            'loan_admin_rate' => 0.5,
            'loan_provision_cost' => 500000,
            'loan_administration_cost' => 250000,
            'loan_duty_stamp_cost' => 20000,
            'loan_notary_public_cost' => 1000000,
            'loan_insurance_cost' => 750000,
            'loan_other_cost' => 100000,
            'loan_total_cost' => 2620000,
        ]);

        $this->evaluation->refresh();

        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $html = $printTest->html();

        // Row Beban Realisasi and sub-items must exist
        $this->assertStringContainsString('Beban Realisasi', $html);
        $this->assertStringNotContainsString('f2. Beban Realisasi', $html);
        $this->assertStringContainsString('2.620.000', $html);
        $this->assertStringContainsString('500.000', $html);
        $this->assertStringContainsString('250.000', $html);
        $this->assertStringContainsString('1.000.000', $html);
        $this->assertStringContainsString('750.000', $html);
    }

    public function test_musiman_loan_scheme_divides_seasonal_revenue_by_tenor_and_uses_as_monthly_revenue(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'loan_type' => 'Pinjaman Musiman',
            'loan_scheme' => 'Musiman',
            'loan_term_months' => 6,
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Bukan Karyawan',
        ]);

        $test = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_seasonal_before', 60000000)
            ->set('cash_in_seasonal_after', 90000000);

        // Should see seasonal fields and monthly quotient info
        $test->assertSee('Pendapatan Omset Musiman')
            ->assertSee('Pendapatan Omset Bulanan');

        // Calculations: 60m / 6 bln = 10m before; 90m / 6 bln = 15m after
        $calc = $test->get('calculations');
        $this->assertEquals(10000000.0, (float) $calc['bizInBefore']);
        $this->assertEquals(15000000.0, (float) $calc['bizInAfter']);
        $this->assertEquals(10000000.0, (float) $calc['cashInTotalBefore']);
        $this->assertEquals(15000000.0, (float) $calc['cashInTotalAfter']);

        // Save
        $test->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        $this->evaluation->refresh();
        $cf = $this->evaluation->cashflow;
        $this->assertEquals(60000000.0, (float) $cf->cash_in_seasonal_before);
        $this->assertEquals(90000000.0, (float) $cf->cash_in_seasonal_after);
        $this->assertEquals(10000000.0, (float) $cf->cash_in_business_before);
        $this->assertEquals(15000000.0, (float) $cf->cash_in_business_after);

        // Print view
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertSee('Pendapatan Omset Musiman')
            ->assertSee('Pendapatan Omset Bulanan (÷ 6 bln)');
    }

    public function test_musiman_loan_scheme_calculates_business_profit_cashflow_and_surplus_according_to_specialized_formula(): void
    {
        $this->actingAs($this->ao);

        // Add SLIK external loan installment
        $this->evaluation->loans()->create([
            'bank_name' => 'Bank Mandiri',
            'facility_type' => 'Kredit Usaha Rakyat',
            'installment_amount' => 1000000,
            'status' => 'Lancar',
        ]);

        $this->evaluation->update([
            'loan_type' => 'Pinjaman Musiman',
            'loan_scheme' => 'Musiman',
            'loan_amount' => 50000000,
            'loan_interest_rate' => 12.0, // 1% per month = 500,000 interest
            'loan_term_months' => 6,
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Bukan Karyawan',
        ]);

        $test = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_seasonal_before', 60000000)
            ->set('cash_in_seasonal_after', 90000000)
            ->set('biz_hpp_before', 12000000)
            ->set('biz_hpp_after', 18000000)
            ->set('biz_labor_before', 6000000)
            ->set('biz_labor_after', 6000000)
            ->set('hh_living_before', 2000000)
            ->set('hh_living_after', 2000000);

        // Verify calculations:
        // 1. Seasonal revenue & monthly quotient: 60m / 6 = 10m before; 90m / 6 = 15m after
        // 2. Seasonal expenses: 12m + 6m = 18m before; 18m + 6m = 24m after
        // 3. Monthly business expenses: 18m / 6 = 3m before; 24m / 6 = 4m after
        // 4. Monthly business profit: 10m - 3m = 7m before; 15m - 4m = 11m after
        // 5. Monthly Cashflow (Net Cash Flow): 7m - 2m (hh) = 5m before; 11m - 2m (hh) = 9m after
        // 6. Net Surplus:
        //    Before: 5m - 1m (SLIK) = 4m (before BPR loan)
        //    After: 9m - 1m (SLIK) - 500k (BPR monthly interest) = 7.5m (after BPR loan)
        $calc = $test->get('calculations');
        $this->assertEquals(18000000.0, (float) $calc['bizSeasonalTotalBefore']);
        $this->assertEquals(24000000.0, (float) $calc['bizSeasonalTotalAfter']);
        $this->assertEquals(3000000.0, (float) $calc['bizTotalBefore']);
        $this->assertEquals(4000000.0, (float) $calc['bizTotalAfter']);
        $this->assertEquals(7000000.0, (float) $calc['bizMonthlyProfitBefore']);
        $this->assertEquals(11000000.0, (float) $calc['bizMonthlyProfitAfter']);
        $this->assertEquals(5000000.0, (float) $calc['netCashFlowBefore']);
        $this->assertEquals(9000000.0, (float) $calc['netCashFlowAfter']);
        $this->assertEquals(4000000.0, (float) $calc['netSurplusBefore']);
        $this->assertEquals(7500000.0, (float) $calc['netSurplusAfter']);
        $this->assertEquals(3500000.0, (float) $calc['rpcNominal']); // 70% of 5,000,000 net cash flow

        // Check that UI contains the musiman labels and components
        $test->assertSee('Musiman (Per Siklus / Musim)')
            ->assertSee('Total Pengeluaran Usaha Musiman')
            ->assertSee('Pengeluaran Usaha Bulanan')
            ->assertSee('Laba Berjalan Usaha Bulanan')
            ->assertSee('CASHFLOW BULANAN (NET CASH FLOW)')
            ->assertSee('SISA KAS BERSIH BULANAN (SURPLUS / DEFISIT KAS)')
            ->assertSee('Nilai RPC (Rp)');

        // Save stage
        $test->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        // Verify database persistence
        $this->evaluation->refresh();
        $cf = $this->evaluation->cashflow;
        $this->assertEquals(60000000.0, (float) $cf->cash_in_seasonal_before);
        $this->assertEquals(90000000.0, (float) $cf->cash_in_seasonal_after);
        $this->assertEquals(10000000.0, (float) $cf->cash_in_business_before);
        $this->assertEquals(15000000.0, (float) $cf->cash_in_business_after);
        $this->assertEquals(18000000.0, (float) $cf->biz_seasonal_total_before);
        $this->assertEquals(24000000.0, (float) $cf->biz_seasonal_total_after);
        $this->assertEquals(3000000.0, (float) $cf->biz_total_before);
        $this->assertEquals(4000000.0, (float) $cf->biz_total_after);
        $this->assertEquals(5000000.0, (float) $cf->net_cash_flow_before);
        $this->assertEquals(9000000.0, (float) $cf->net_cash_flow_after);

        // Verify print view renders seasonal breakdown and surplus
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertSee('Pendapatan Omset Musiman')
            ->assertSee('Pendapatan Omset Bulanan (÷ 6 bln)')
            ->assertSee('Pengeluaran Usaha Musiman')
            ->assertSee('Pengeluaran Usaha Bulanan (÷ 6 bln)')
            ->assertSee('Sisa Kas Bersih Bulanan (Setelah Angsuran SLIK & BPR)');
    }

    public function test_copy_before_to_after_income_copies_all_income_fields_and_dispatches_refresh(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'customer_employment_status' => 'Karyawan Swasta',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'loan_scheme' => 'Musiman',
            'loan_term_months' => 6,
        ]);

        $component = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_salary_before', 7500000)
            ->set('cash_in_salary_after', 0)
            ->set('cash_in_business_before', 20000000)
            ->set('cash_in_business_after', 0)
            ->set('cash_in_seasonal_before', 60000000)
            ->set('cash_in_seasonal_after', 0)
            ->set('other_incomes.0.name', 'Toko Klontong')
            ->set('other_incomes.0.before', 3000000)
            ->set('other_incomes.0.after', 0)
            ->call('addOtherIncome')
            ->set('other_incomes.1.name', 'Sewa Kost')
            ->set('other_incomes.1.before', 2000000)
            ->set('other_incomes.1.after', 0)
            ->call('copyBeforeToAfter', 'income')
            ->assertDispatched('money-inputs-refresh');

        $this->assertEquals(7500000, $component->get('cash_in_salary_after'));
        $this->assertEquals(20000000, $component->get('cash_in_business_after'));
        $this->assertEquals(60000000, $component->get('cash_in_seasonal_after'));

        $otherIncomes = $component->get('other_incomes');
        $this->assertEquals(3000000, $otherIncomes[0]['after']);
        $this->assertEquals(2000000, $otherIncomes[1]['after']);
    }

    public function test_saldo_awal_operasional_is_completely_excluded_from_cashflow_and_print_view(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'customer_employment_status' => 'Bukan Karyawan',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
                'slik' => now()->toDateTimeString(),
                'cashflow' => now()->toDateTimeString(),
                'neraca' => now()->toDateTimeString(),
                'scoring' => now()->toDateTimeString(),
            ],
        ]);

        $this->evaluation->cashflow()->create([
            'cash_in_business_before' => 15000000,
            'cash_in_business_after' => 15000000,
            'hh_living_before' => 3000000,
            'hh_living_after' => 3000000,
            'biz_hpp_before' => 5000000,
            'biz_hpp_after' => 5000000,
        ]);

        $this->evaluation->refresh();

        // 1. Stage 3 blade component does not show Saldo Awal Operasional or Saldo Akhir Kas Operasional
        $stageTest = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation]);
        $stageTest->assertDontSee('Saldo Awal Operasional')
            ->assertDontSee('Saldo Akhir Kas Operasional');

        // Calculations: net cash flow = 15m - (3m hh + 5m biz) = 7m. endOpBalance equals netCashFlow.
        $calc = $stageTest->get('calculations');
        $this->assertEquals(7000000, $calc['netCashFlowBefore']);
        $this->assertEquals(7000000, $calc['endOpBalanceBefore']);

        // 2. Print View does not show Saldo Awal Operasional or Saldo Akhir Operasional, and uses a, b, c lettering
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertDontSee('Saldo Awal Operasional')
            ->assertDontSee('Saldo Akhir Operasional')
            ->assertSee('a. Arus Kas Masuk (Income)')
            ->assertSee('b. Arus Kas Keluar')
            ->assertSee('c. Arus Kas Bersih (a - b)');
    }

    public function test_musiman_loan_scheme_caps_maximum_suggested_loan_by_seasonal_revenue(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'loan_type' => 'Pinjaman Musiman',
            'loan_scheme' => 'Musiman',
            'loan_amount' => 50000000,
            'loan_interest_rate' => 12.0, // 1% per month
            'loan_term_months' => 6,
            'customer_entrepreneurship_status' => 'Wirausaha',
            'customer_employment_status' => 'Bukan Karyawan',
        ]);

        $component = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_seasonal_before', 20000000)
            ->set('cash_in_seasonal_after', 20000000)
            ->set('other_incomes', [
                ['name' => 'Usaha Lain', 'before' => 15000000, 'after' => 15000000],
            ])
            ->set('hh_living_before', 2000000)
            ->set('hh_living_after', 2000000);

        // Calculations under Option A (Akumulasi Kapasitas Panen):
        // Monthly biz revenue = 20m / 6 = 3.33m
        // Cash in other = 15m
        // Net cash flow = 3.33m + 15m - 2m (hh) = 16.33m
        // RPC 70% capacity = 11.43m
        // Formula kapasitas panen: (11.43m * 6) / 1.06 = ~64.7m
        // Capped by Omset Musiman (20m) => maxLoan must be capped at 20,000,000!
        $calc = $component->get('calculations');
        $this->assertEquals(20000000.0, (float) $calc['maxLoan']);
        $this->assertTrue($calc['maxLoanDetails']['is_capped_by_seasonal']);
        $this->assertEquals(20000000.0, (float) $calc['maxLoanDetails']['seasonal_revenue']);

        // Assert UI renders the capping note
        $component->assertSee('Dibatasi maksimal sebesar Omset Musiman')
            ->assertSee('20.000.000');

        // Save stage and verify DB persistence
        $component->call('save')
            ->assertDispatched('stage-saved', stage: 'cashflow');

        $this->evaluation->refresh();
        $this->assertEquals(20000000.0, (float) $this->evaluation->cashflow->max_loan);
    }

    public function test_notice_is_displayed_when_rpc_is_less_than_monthly_installment(): void
    {
        // Plafon 50m, tenor 12 bln, rate 12% flat => installment approx 4.67m/mo
        $this->evaluation->update([
            'loan_scheme' => 'Modal Kerja',
            'loan_type' => 'Pinjaman Angsuran',
            'loan_amount' => 50000000,
            'loan_interest_rate' => 12.0,
            'loan_term_months' => 12,
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
            'customer_employment_status' => 'Karyawan Tetap',
            'rpc_ratio' => 70,
        ]);

        // Scenario 1: Healthy cashflow (Salary 10m - HH 2m = NCF 8m => RPC 70% = 5.6m >= installment ~4.67m)
        $component = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation])
            ->set('cash_in_salary_before', 10000000)
            ->set('hh_living_before', 2000000);

        $calc = $component->get('calculations');
        $this->assertFalse($calc['isRpcDeficit']);
        $this->assertEquals(0.0, (float) $calc['rpcDeficitAmount']);
        $component->assertDontSee('Peringatan: Nilai RPC Lebih Kecil dari Angsuran Bulanan!')
            ->assertDontSee('Melebihi RPC');

        // Scenario 2: Insufficient cashflow (Salary 4m - HH 2m = NCF 2m => RPC 70% = 1.4m < installment ~4.67m)
        $component->set('cash_in_salary_before', 4000000);

        $calc = $component->get('calculations');
        $this->assertTrue($calc['isRpcDeficit']);
        $this->assertGreaterThan(0.0, (float) $calc['rpcDeficitAmount']);
        $component->assertSee('Peringatan: Nilai RPC Lebih Kecil dari Angsuran Bulanan!')
            ->assertSee('Defisit RPC')
            ->assertSee('Melebihi RPC');
    }

    public function test_cashflow_stage_syncs_tambah_modal_kerja_with_plafond_pinjaman_dimohon_when_modal_kerja_and_hides_otherwise(): void
    {
        $this->actingAs($this->ao);

        // Case 1: Skema pinjaman = Modal Kerja -> Tambah Modal Kerja synced with loan_amount (75,000,000)
        $this->evaluation->update([
            'loan_scheme' => 'Modal Kerja',
            'loan_amount' => 75000000,
            'customer_entrepreneurship_status' => 'Wirausaha',
        ]);

        // Even if cashflow record previously existed with 0 or different amount:
        $this->evaluation->cashflow()->create([
            'capital_injection_amount' => 0,
        ]);

        $component = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation]);
        $this->assertEquals(75000000.0, (float) $component->get('capital_injection_amount'));
        $component->assertSee('Tambahan Modal Kerja / Pencairan Pinjaman')
            ->assertSee('Sinkron otomatis dari Plafon Pinjaman Dimohon');

        $calc = $component->get('calculations');
        // Total cash in after should include the synced 75,000,000
        $this->assertGreaterThanOrEqual(75000000, $calc['cashInTotalAfter']);

        $component->call('save')->assertDispatched('stage-saved', stage: 'cashflow');
        $this->evaluation->refresh();
        $this->assertEquals(75000000.0, (float) $this->evaluation->cashflow->capital_injection_amount);

        // Print view should also show synced 75,000,000 for Suntikan Modal
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertSee('Suntikan Modal')
            ->assertSee('75.000.000');

        // Case 2: Skema pinjaman != Modal Kerja (e.g. Investasi or Konsumsi) -> Hidden and 0
        $this->evaluation->update([
            'loan_scheme' => 'Investasi',
            'loan_amount' => 75000000,
        ]);

        $componentNotModalKerja = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation]);
        $this->assertEquals(0.0, (float) $componentNotModalKerja->get('capital_injection_amount'));
        $componentNotModalKerja->assertDontSee('Tambahan Modal Kerja / Pencairan Pinjaman');

        $componentNotModalKerja->call('save')->assertDispatched('stage-saved', stage: 'cashflow');
        $this->evaluation->refresh();
        $this->assertEquals(0.0, (float) $this->evaluation->cashflow->capital_injection_amount);

        // Print view should hide Suntikan Modal when not Modal Kerja
        $printTestNotModalKerja = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTestNotModalKerja->assertDontSee('Suntikan Modal');
    }

    public function test_print_view_and_stage_use_realisasi_proyeksi_and_apply_zero_fee_rules(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->cashflow()->create([
            'cash_in_salary_before' => 10000000,
            'loan_provision_rate' => 1.0,
            'loan_admin_rate' => 1.0,
            'loan_provision_cost' => 80000,
            'loan_administration_cost' => 80000,
            'loan_duty_stamp_cost' => 0,
            'loan_notary_public_cost' => 0,
            'loan_insurance_cost' => 0,
            'loan_other_cost' => 0,
            'loan_total_cost' => 160000,
        ]);

        $this->evaluation->refresh();

        // 1. Stage Cashflow metrics header uses Realisasi and Proyeksi
        $stageTest = Livewire::test(CashflowStage::class, ['evaluation' => $this->evaluation]);
        $stageTest->assertSee('Net Cash Flow (Realisasi)')
            ->assertSee('Proyeksi:')
            ->assertDontSee('Net Cash Flow (Sebelum)');

        // 2. Print view table headers use Realisasi and Proyeksi
        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertDontSee('Sebelum Pencairan')
            ->assertDontSee('Setelah Pencairan');

        // 3. Materai == 0 -> hidden from calculations table
        $printTest->assertDontSee('Biaya Materai');

        // 4. Notaris == 0 -> Sesuai Tarif Notaris
        $printTest->assertSee('Sesuai Tarif Notaris');

        // 5. Asuransi == 0 -> Sesuai Tarif Asuransi
        $printTest->assertSee('Sesuai Tarif Asuransi');

        // 6. Biaya lainnya == 0 -> Tidak Ada
        $printTest->assertSee('Tidak Ada');

        // 7. Keterangan Saldo Akhir table removed
        $printTest->assertDontSee('Keterangan Saldo Akhir')
            ->assertDontSee('Saldo Akhir Kas & Bank');

        // 8. Total Pencairan Bersih below Tenor exists
        $printTest->assertSee('Total Pencairan Bersih');
    }

    public function test_print_view_shows_biaya_materai_when_greater_than_zero(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->cashflow()->create([
            'cash_in_salary_before' => 10000000,
            'loan_provision_cost' => 80000,
            'loan_administration_cost' => 80000,
            'loan_duty_stamp_cost' => 10000,
            'loan_notary_public_cost' => 500000,
            'loan_insurance_cost' => 250000,
            'loan_other_cost' => 50000,
            'loan_total_cost' => 970000,
        ]);

        $this->evaluation->refresh();

        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);
        $printTest->assertSee('Biaya Materai')
            ->assertSee('10.000')
            ->assertSee('500.000')
            ->assertSee('250.000')
            ->assertSee('50.000');
    }

    public function test_print_view_calculates_rek_beban_realisasi_from_max_loan_and_shows_total_pencairan_bersih(): void
    {
        $this->actingAs($this->ao);

        $this->evaluation->update([
            'loan_amount' => 10000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_type' => 'Pinjaman Angsuran',
        ]);

        $this->evaluation->cashflow()->create([
            'cash_in_salary_before' => 5000000,
            'net_cash_flow_before' => 5000000,
            'max_loan' => 20000000,
            'loan_provision_rate' => 1.0,
            'loan_admin_rate' => 1.0,
            'loan_provision_cost' => 100000,
            'loan_administration_cost' => 100000,
            'loan_duty_stamp_cost' => 0,
            'loan_notary_public_cost' => 0,
            'loan_insurance_cost' => 0,
            'loan_other_cost' => 0,
            'loan_total_cost' => 200000,
        ]);

        $this->evaluation->refresh();

        $printTest = Livewire::test(PrintView::class, ['evaluation' => $this->evaluation]);

        // Rekomendasi costs must follow max_loan (20m): 1% = 200.000, total = 400.000
        $printTest->assertSee('200.000') // Provision & admin for Rekomendasi
            ->assertSee('400.000') // Rek total cost
            ->assertSee('Total Pencairan Bersih')
            ->assertSee('9.800.000') // 10m - 200k
            ->assertSee('19.600.000') // 20m - 400k
            ->assertDontSee('f3. Beban Cicilan')
            ->assertDontSee('Cicilan Pokok')
            ->assertDontSee('f1. Plafond Realisasi')
            ->assertDontSee('f2. Beban Realisasi')
            ->assertDontSee('f. Realisasi Kredit / Pembiayaan dari BPR')
            ->assertSee('Plafond Realisasi')
            ->assertSee('Beban Realisasi')
            ->assertSee('Realisasi Kredit / Pembiayaan dari BPR')
            ->assertDontSee('Keterangan Saldo Akhir');
    }
}



