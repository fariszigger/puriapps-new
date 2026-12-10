<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\EvaluationV2Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2Phase4Test extends TestCase
{
    use RefreshDatabase;

    protected User $ao1;
    protected User $ao2;
    protected User $kabag;
    protected User $admin;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'view evaluations',
            'create evaluations',
            'update evaluations',
            'delete evaluations',
            'restore evaluations',
            'approve evaluations',
            'view all data',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $aoRole->syncPermissions(['view evaluations', 'create evaluations', 'update evaluations']);

        $kabagRole = Role::firstOrCreate(['name' => 'Kabag', 'guard_name' => 'web']);
        $kabagRole->syncPermissions(['view evaluations', 'create evaluations', 'update evaluations', 'approve evaluations', 'view all data']);

        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions($permissions);

        $this->ao1 = User::factory()->create(['code' => 'AO01']);
        $this->ao1->assignRole($aoRole);

        $this->ao2 = User::factory()->create(['code' => 'AO02']);
        $this->ao2->assignRole($aoRole);

        $this->kabag = User::factory()->create(['code' => 'KBG']);
        $this->kabag->assignRole($kabagRole);

        $this->admin = User::factory()->create(['code' => 'ADM']);
        $this->admin->assignRole($adminRole);

        \App\Models\EconomicSector::firstOrCreate(['name' => 'Perdagangan Besar dan Eceran', 'code' => '5100']);
        \App\Models\NonBankThirdParty::firstOrCreate(['name' => 'Perseorangan (Penduduk)', 'code' => '9000']);
        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'identity_number' => '3578012345670001',
            'phone_number' => '081234567890',
            'address' => 'Jl. Rungkut Asri No. 10',
            'type' => 'Perorangan',
        ]);
    }

    public function test_evaluation_create_and_data_save_advances_to_slik(): void
    {
        $this->actingAs($this->ao1);

        // 1. Create draft evaluation
        Livewire::test(\App\Livewire\EvaluationsV2\Create::class)
            ->set('customer_id', $this->customer->id)
            ->set('user_id', $this->ao1->id)
            ->set('evaluation_date', now()->format('Y-m-d'))
            ->set('office_branch', 'Kantor Pusat')
            ->call('createEvaluation')
            ->assertHasNoErrors()
            ->assertRedirect();

        $evaluation = EvaluationV2::where('customer_id', $this->customer->id)->first();
        $this->assertNotNull($evaluation);
        $this->assertEquals($this->ao1->id, $evaluation->user_id);
        $this->assertEquals('draft', $evaluation->approval_status);

        // 2. Fill Data & Pinjaman stage
        Livewire::test(\App\Livewire\EvaluationsV2\Stages\DataStage::class, ['evaluation' => $evaluation])
            ->set('loan_amount', 150000000)
            ->set('loan_term_months', 24)
            ->set('loan_interest_rate', 12)
            ->set('loan_scheme', 'Modal Kerja')
            ->set('loan_type', 'Pinjaman Angsuran')
            ->set('loan_purpose', 'Modal Kerja Perdagangan')
            ->set('customer_type', 'Perorangan')
            ->set('customer_status', 'Nasabah Baru')
            ->set('customer_dependents', 0)
            ->set('customer_entrepreneurship_status', 'Bukan Wirausaha')
            ->set('customer_employment_status', 'Swasta')
            ->set('customer_company_name', 'PT Surya')
            ->set('customer_company_position', 'Manager')
            ->set('customer_company_address', 'Jl. Test 123')
            ->set('customer_company_phone', '032112345')
            ->set('customer_employee_status', 'Pegawai Tetap')
            ->set('customer_company_years', '3 Tahun')
            ->set('customer_company_sector', 'Perdagangan')
            ->set('customer_company_employee_count', '25 Orang')
            ->set('customer_company_salary_frequency', 'Bulanan')
            ->set('customer_company_payday', '2026-10-25')
            ->set('economic_sector', 'Perdagangan Besar dan Eceran')
            ->set('economic_sector_code', '5100')
            ->set('non_bank_third_party', 'Perseorangan (Penduduk)')
            ->set('non_bank_third_party_code', '9000')
            ->set('guarantors', [
                ['name' => 'Siti Aminah', 'relationship' => 'Istri'],
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('stage-saved', stage: 'data');

        $evaluation->refresh();
        $this->assertTrue($evaluation->isStageCompleted('data'));
        $this->assertEquals(150000000, $evaluation->loan_amount);
        $this->assertEquals(1, $evaluation->guarantors()->count());

        // 3. Show shell displays active stage as SLIK after data saved
        Livewire::test(\App\Livewire\EvaluationsV2\Show::class, ['evaluation' => $evaluation])
            ->assertSet('activeStage', 'slik')
            ->assertSee('Data & Pinjaman Dimohon')
            ->assertSee('Riwayat Fasilitas Kredit / SLIK OJK');
    }

    public function test_slik_stage_add_edit_delete_loans_and_complete(): void
    {
        $this->actingAs($this->ao1);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20261003/TEST01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 100000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'stage_completed_at' => ['data' => now()->toDateTimeString()],
        ]);

        // 1. Add loan
        $slikComponent = Livewire::test(\App\Livewire\EvaluationsV2\Stages\SlikStage::class, ['evaluation' => $evaluation])
            ->call('openCreateForm')
            ->set('bank_name', 'Bank BRI')
            ->set('original_amount', 40000000)
            ->set('outstanding_balance', 25000000)
            ->set('collectibility', 'Lancar')
            ->set('interest_rate', 9.5)
            ->set('term_months', 24)
            ->set('installment_amount', 2000000)
            ->set('is_verified', true)
            ->call('saveLoan')
            ->assertHasNoErrors();

        $this->assertEquals(1, $evaluation->loans()->count());
        $loan = $evaluation->loans()->first();
        $this->assertEquals('Bank BRI', $loan->bank_name);

        // 2. Edit loan
        $slikComponent->call('editLoan', $loan->id)
            ->set('outstanding_balance', 20000000)
            ->call('saveLoan')
            ->assertHasNoErrors();

        $loan->refresh();
        $this->assertEquals(20000000, $loan->outstanding_balance);

        // 3. Add second unverified loan and test verification requirement
        $slikComponent->call('openCreateForm')
            ->set('bank_name', 'Bank Mandiri')
            ->set('original_amount', 30000000)
            ->set('outstanding_balance', 15000000)
            ->set('collectibility', 'DPK')
            ->set('installment_amount', 1500000)
            ->set('is_verified', false)
            ->call('saveLoan');

        $this->assertEquals(2, $evaluation->loans()->count());
        $secondLoan = $evaluation->loans()->where('bank_name', 'Bank Mandiri')->first();

        // Completing fails because loan is unverified
        $slikComponent->call('completeStage')
            ->assertHasErrors(['loans']);

        // Verify the loan
        $slikComponent->call('verifyLoan', $secondLoan->id);
        $this->assertTrue((bool) $secondLoan->fresh()->is_verified);

        // Now completion succeeds
        $slikComponent->call('completeStage')
            ->assertHasNoErrors()
            ->assertDispatched('stage-saved', stage: 'slik');

        $evaluation->refresh();
        $this->assertTrue($evaluation->isStageCompleted('slik'));
        $this->assertEquals('DPK', $evaluation->stage_summaries['slik']['worst_collectibility']);
        $this->assertEquals(35000000, $evaluation->stage_summaries['slik']['total_outstanding']);

        // 4. Delete loan
        $slikComponent->call('deleteLoan', $secondLoan->id);
        $this->assertEquals(1, $evaluation->loans()->count());
    }

    public function test_edit_data_after_slik_complete_warnings_only_per_dependency_map(): void
    {
        $this->actingAs($this->ao1);

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20261003/TEST02',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 100000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Umum',
            'loan_type' => 'Pinjaman Angsuran',
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Baru',
            'loan_scheme' => 'Modal Kerja',
            'loan_purpose' => 'Modal Kerja Toko',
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
            'stage_warnings' => [],
        ]);

        // Re-saving Data with changed loan_amount
        Livewire::test(\App\Livewire\EvaluationsV2\Stages\DataStage::class, ['evaluation' => $evaluation])
            ->set('loan_amount', 120000000)
            ->call('save')
            ->assertHasNoErrors();

        $evaluation->refresh();
        // Since SLIK does not depend on loan_amount (only cashflow and scoring do, which are not completed yet),
        // no warning is added to slik.
        $this->assertNotContains('slik', $evaluation->stage_warnings ?? []);
        $this->assertEquals(120000000, $evaluation->loan_amount);

        // Now simulate cashflow completed as well
        $completedAt = $evaluation->stage_completed_at;
        $completedAt['cashflow'] = now()->toDateTimeString();
        $evaluation->update(['stage_completed_at' => $completedAt]);

        // Change loan_amount again
        Livewire::test(\App\Livewire\EvaluationsV2\Stages\DataStage::class, ['evaluation' => $evaluation])
            ->set('loan_amount', 130000000)
            ->call('save')
            ->assertHasNoErrors();

        $evaluation->refresh();
        // Now cashflow MUST have a warning!
        $this->assertContains('cashflow', $evaluation->stage_warnings ?? []);
        $this->assertNotContains('slik', $evaluation->stage_warnings ?? []);
    }

    public function test_only_assigned_ao_can_save_stages_other_user_gets_403(): void
    {
        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id, // Assigned to AO1
            'application_id' => 'BPRPURI/20261003/TEST03',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 100000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 12,
            'loan_scheme' => 'Umum',
            'loan_type' => 'Pinjaman Angsuran',
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Baru',
        ]);

        // Acting as AO2 (not assigned)
        $this->actingAs($this->ao2);

        // 1. DataStage save -> 403
        Livewire::test(\App\Livewire\EvaluationsV2\Stages\DataStage::class, ['evaluation' => $evaluation])
            ->call('save')
            ->assertStatus(403);

        // 2. SlikStage saveLoan -> 403
        Livewire::test(\App\Livewire\EvaluationsV2\Stages\SlikStage::class, ['evaluation' => $evaluation])
            ->set('bank_name', 'Bank BNI')
            ->set('original_amount', 10000000)
            ->set('outstanding_balance', 5000000)
            ->set('collectibility', 'Lancar')
            ->set('installment_amount', 500000)
            ->call('saveLoan')
            ->assertStatus(403);
    }

    public function test_list_scoping_by_view_all_data_permission(): void
    {
        // Evaluation 1 assigned to AO1
        $eval1 = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20261003/EVAL01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 50000000,
        ]);

        // Evaluation 2 assigned to AO2
        $eval2 = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao2->id,
            'application_id' => 'BPRPURI/20261003/EVAL02',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
            'loan_amount' => 75000000,
        ]);

        // Acting as AO1 (does NOT have 'view all data')
        $this->actingAs($this->ao1);
        Livewire::test(\App\Livewire\EvaluationsV2\Index::class)
            ->assertSee('BPRPURI/20261003/EVAL01')
            ->assertDontSee('BPRPURI/20261003/EVAL02');

        // Acting as Admin (has 'view all data')
        $this->actingAs($this->admin);
        Livewire::test(\App\Livewire\EvaluationsV2\Index::class)
            ->assertSee('BPRPURI/20261003/EVAL01')
            ->assertSee('BPRPURI/20261003/EVAL02');
    }

    public function test_nondraft_evaluation_opens_readonly_for_approvers_others_redirected(): void
    {
        // Pending evaluation assigned to AO1
        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20261003/PENDING01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'pending',
            'loan_amount' => 100000000,
        ]);

        // 1. Approver (Kabag) can view read-only
        $this->actingAs($this->kabag);
        Livewire::test(\App\Livewire\EvaluationsV2\Show::class, ['evaluation' => $evaluation])
            ->assertOk()
            ->assertSet('isReadOnly', true)
            ->assertSee('Mode Hanya-Baca');

        // 2. Assigned AO without approve permission is redirected to index when evaluation is non-draft
        $this->actingAs($this->ao1);
        Livewire::test(\App\Livewire\EvaluationsV2\Show::class, ['evaluation' => $evaluation])
            ->assertRedirect(route('v2.evaluations.index'));

        // 3. Another AO without view all data gets 403
        $this->actingAs($this->ao2);
        Livewire::test(\App\Livewire\EvaluationsV2\Show::class, ['evaluation' => $evaluation])
            ->assertStatus(403);
    }
}
