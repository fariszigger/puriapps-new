<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Index as EvaluationsIndex;
use App\Livewire\EvaluationsV2\Stages\DataStage;
use App\Livewire\EvaluationsV2\Stages\SlikStage;
use App\Models\CollateralV2;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\EvaluationV2Loan;
use App\Models\User;
use App\Services\Evaluations\RenewalService;
use App\Services\Evaluations\SlikStageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2Phase9Test extends TestCase
{
    use RefreshDatabase;

    protected User $ao1;
    protected User $ao2;
    protected User $kabag;
    protected Customer $customer;
    protected CollateralV2 $collateral1;
    protected CollateralV2 $collateral2;

    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view evaluations',
            'create evaluations',
            'update evaluations',
            'delete evaluations',
            'approve evaluations',
            'view all data',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $aoRole = Role::firstOrCreate(['name' => 'Account Officer', 'guard_name' => 'web']);
        $aoRole->syncPermissions(['view evaluations', 'create evaluations', 'update evaluations']);

        $kabagRole = Role::firstOrCreate(['name' => 'Kabag', 'guard_name' => 'web']);
        $kabagRole->syncPermissions(['view evaluations', 'approve evaluations', 'view all data']);

        $this->ao1 = User::factory()->create(['code' => 'AO01', 'name' => 'Account Officer 1']);
        $this->ao1->assignRole($aoRole);

        $this->ao2 = User::factory()->create(['code' => 'AO02', 'name' => 'Account Officer 2']);
        $this->ao2->assignRole($aoRole);

        $this->kabag = User::factory()->create(['code' => 'KBG01', 'name' => 'Kepala Bagian']);
        $this->kabag->assignRole($kabagRole);

        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'identity_number' => '3578012345670001',
            'phone_number' => '081234567890',
            'address' => 'Jl. Kertajaya Indah No. 10',
            'type' => 'Perorangan',
        ]);

        $this->collateral1 = CollateralV2::create([
            'type' => 'SHM',
            'owner_name' => 'Budi Santoso',
            'proof_number' => 'SHM-12345/2018',
            'market_value' => 300000000,
            'bank_value' => 240000000,
            'survey_date' => now()->subMonths(6)->toDateString(),
            'surveyed_by' => $this->ao1->id,
            'status' => 'surveyed',
        ]);

        $this->collateral2 = CollateralV2::create([
            'type' => 'BPKB',
            'owner_name' => 'Budi Santoso',
            'proof_number' => 'BPKB-98765/2021',
            'market_value' => 150000000,
            'bank_value' => 105000000,
            'survey_date' => now()->subMonths(6)->toDateString(),
            'surveyed_by' => $this->ao1->id,
            'status' => 'surveyed',
        ]);
    }

    private function createApprovedEvaluation(): EvaluationV2
    {
        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20250601/APP01',
            'evaluation_date' => '2025-06-01',
            'loan_amount' => 100000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
            'loan_scheme' => 'Umum',
            'loan_type' => 'Pinjaman Angsuran',
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Lama',
            'office_branch' => 'Kantor Pusat',
            'customer_company_name' => 'PT Maju Bersama',
            'customer_company_position' => 'Manager Operasional',
            'customer_company_years' => 5,
            'customer_company_salary_frequency' => 'Bulanan',
            'approval_status' => 'approved',
            'approved_amount' => 90000000,
            'approved_tenor' => 24,
            'approved_interest_rate' => 11.5,
            'approval_note' => 'Disetujui plafon 90jt tenor 24 bln.',
            'approval_user_id' => $this->kabag->id,
            'decided_at' => now()->subMonths(2),
            'stage_completed_at' => [
                'data' => now()->subMonths(2)->toDateTimeString(),
                'slik' => now()->subMonths(2)->toDateTimeString(),
                'cashflow' => now()->subMonths(2)->toDateTimeString(),
                'neraca' => now()->subMonths(2)->toDateTimeString(),
                'agunan' => now()->subMonths(2)->toDateTimeString(),
                'scoring' => now()->subMonths(2)->toDateTimeString(),
            ],
            'stage_warnings' => [],
            'stage_summaries' => ['score' => 85.5],
            'final_score' => 85.5,
        ]);

        // Add 2 SLIK loans
        $evaluation->loans()->create([
            'bank_name' => 'Bank Mandiri',
            'original_amount' => 50000000,
            'outstanding_balance' => 20000000,
            'collectibility' => 'Lancar',
            'interest_rate' => 10.0,
            'interest_method' => 'Flat',
            'term_months' => 36,
            'installment_amount' => 1800000,
            'is_verified' => true,
        ]);

        $evaluation->loans()->create([
            'bank_name' => 'Bank BRI',
            'original_amount' => 40000000,
            'outstanding_balance' => 15000000,
            'collectibility' => 'Lancar',
            'interest_rate' => 9.5,
            'interest_method' => 'Flat',
            'term_months' => 24,
            'installment_amount' => 1900000,
            'is_verified' => true,
        ]);

        // Add guarantors
        $evaluation->guarantors()->create([
            'name' => 'Siti Aminah',
            'relationship' => 'Istri',
        ]);

        // Add Cashflow & Balance Sheet
        $evaluation->cashflow()->create([
            'cash_in_business_before' => 50000000,
            'cash_in_total_before' => 50000000,
            'net_cash_flow_before' => 12000000,
            'dscr' => 1.85,
        ]);

        $evaluation->balanceSheet()->create([
            'total_assets' => 200000000,
            'total_liabilities' => 50000000,
            'total_equity' => 150000000,
            'dar' => 0.25,
            'der' => 0.33,
        ]);

        // Add Custom Assets
        $evaluation->customAssets()->create([
            'name' => 'Tabungan Emas',
            'type' => 'Logam Mulia',
            'estimated_price' => 25000000,
        ]);

        // Attach collaterals with customized pivot prices
        $evaluation->collaterals()->attach($this->collateral1->id, [
            'market_value' => 280000000, // Custom pivot price
            'bank_value' => 224000000,
        ]);

        $evaluation->collaterals()->attach($this->collateral2->id, [
            'market_value' => 140000000, // Custom pivot price
            'bank_value' => 98000000,
        ]);

        return $evaluation;
    }

    /**
     * Test copy rules: customer/business/cashflow/guarantors copied,
     * loan parameters blank, decision fields blank, stage_completed_at empty,
     * renewed_from_id set, approval_status draft.
     */
    public function test_copy_rules_on_renew(): void
    {
        $previous = $this->createApprovedEvaluation();

        $service = app(RenewalService::class);
        $renewed = $service->renew($previous, $this->ao1);

        $this->assertInstanceOf(EvaluationV2::class, $renewed);
        $this->assertEquals($previous->id, $renewed->renewed_from_id);
        $this->assertEquals('draft', $renewed->approval_status);

        // Customer & employment data copied
        $this->assertEquals($previous->customer_id, $renewed->customer_id);
        $this->assertEquals('PT Maju Bersama', $renewed->customer_company_name);
        $this->assertEquals('Manager Operasional', $renewed->customer_company_position);
        $this->assertEquals(5, $renewed->customer_company_years);

        // Loan amount/term/rate must be blank / unset
        $this->assertNull($renewed->loan_amount);
        $this->assertNull($renewed->loan_term_months);
        $this->assertNull($renewed->loan_interest_rate);

        // Decision fields must be blank
        $this->assertNull($renewed->approved_amount);
        $this->assertNull($renewed->approved_tenor);
        $this->assertNull($renewed->approved_interest_rate);
        $this->assertNull($renewed->approval_note);
        $this->assertNull($renewed->approval_user_id);
        $this->assertNull($renewed->decided_at);

        // Stages and warnings empty
        $this->assertEmpty($renewed->stage_completed_at);
        $this->assertEmpty($renewed->stage_warnings);
        $this->assertEmpty($renewed->stage_summaries);
        $this->assertNull($renewed->final_score);

        // Starts at stage 1 ('data')
        $this->assertEquals('data', $renewed->currentStage());

        // Guarantors copied
        $this->assertEquals(1, $renewed->guarantors()->count());
        $this->assertEquals('Siti Aminah', $renewed->guarantors()->first()->name);

        // Cashflow & Balance Sheet copied
        $this->assertNotNull($renewed->cashflow);
        $this->assertEquals(50000000, $renewed->cashflow->cash_in_business_before);
        $this->assertNotNull($renewed->balanceSheet);
        $this->assertEquals(200000000, $renewed->balanceSheet->total_assets);

        // Custom assets copied
        $this->assertEquals(1, $renewed->customAssets()->count());
        $this->assertEquals('Tabungan Emas', $renewed->customAssets()->first()->name);
    }

    /**
     * Test unverified SLIK blocking:
     * Copied loans have is_verified = false, complete fails until confirmed/edited/deleted.
     */
    public function test_unverified_slik_blocking(): void
    {
        $previous = $this->createApprovedEvaluation();

        $service = app(RenewalService::class);
        $renewed = $service->renew($previous, $this->ao1);

        // Copied loans must have is_verified = false
        $this->assertEquals(2, $renewed->loans()->count());
        foreach ($renewed->loans as $loan) {
            $this->assertFalse((bool) $loan->is_verified, "Loan {$loan->bank_name} must be unverified initially");
        }

        $slikService = app(SlikStageService::class);

        // 1. Attempting to complete SLIK stage throws ValidationException
        try {
            $slikService->complete($renewed);
            $this->fail('Completing SLIK stage with unverified loans should have thrown ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('loans', $e->errors());
            $this->assertStringContainsString('diverifikasi', $e->errors()['loans'][0]);
        }

        // 2. Editing loan 1 marks it verified
        $loan1 = $renewed->loans()->where('bank_name', 'Bank Mandiri')->first();
        $slikService->updateLoan($loan1, [
            'outstanding_balance' => 18000000, // Updated balance
        ]);
        $this->assertTrue((bool) $loan1->fresh()->is_verified, 'Editing loan must automatically mark it as verified');

        // Still 1 unverified loan remains (Bank BRI)
        $this->expectException(ValidationException::class);
        $slikService->complete($renewed);

        // 3. Verifying or deleting loan 2 allows completion
        $loan2 = $renewed->loans()->where('bank_name', 'Bank BRI')->first();
        $slikService->verifyLoan($loan2);
        $this->assertTrue((bool) $loan2->fresh()->is_verified);

        // Now completion succeeds
        $result = $slikService->complete($renewed);
        $this->assertTrue($result->evaluation->isStageCompleted('slik'));
    }

    /**
     * Test previous pivot price:
     * Re-attach collaterals with previous evaluation's pivot price,
     * pivot price is editable in the new evaluation without changing base survey or previous evaluation.
     */
    public function test_previous_pivot_price_copied_and_editable(): void
    {
        $previous = $this->createApprovedEvaluation();

        $service = app(RenewalService::class);
        $renewed = $service->renew($previous, $this->ao1);

        $this->assertEquals(2, $renewed->collaterals()->count());

        $renewedCol1 = $renewed->collaterals()->where('collateral_v2_id', $this->collateral1->id)->first();
        $this->assertNotNull($renewedCol1);

        // Must match the previous evaluation's pivot price (280M), NOT the base collateral market value (300M)
        $this->assertEquals(280000000, $renewedCol1->pivot->market_value);
        $this->assertEquals(224000000, $renewedCol1->pivot->bank_value);

        $renewedCol2 = $renewed->collaterals()->where('collateral_v2_id', $this->collateral2->id)->first();
        $this->assertNotNull($renewedCol2);
        $this->assertEquals(140000000, $renewedCol2->pivot->market_value);
        $this->assertEquals(98000000, $renewedCol2->pivot->bank_value);

        // Update pivot price on the renewed evaluation
        $renewed->collaterals()->updateExistingPivot($this->collateral1->id, [
            'market_value' => 290000000,
            'bank_value' => 232000000,
        ]);

        // Verify renewed evaluation has updated pivot
        $updatedPivot = $renewed->fresh()->collaterals()->where('collateral_v2_id', $this->collateral1->id)->first()->pivot;
        $this->assertEquals(290000000, $updatedPivot->market_value);

        // Previous evaluation pivot remains unchanged (280M)
        $prevPivot = $previous->fresh()->collaterals()->where('collateral_v2_id', $this->collateral1->id)->first()->pivot;
        $this->assertEquals(280000000, $prevPivot->market_value);

        // Base collateral survey remains unchanged (300M)
        $this->assertEquals(300000000, $this->collateral1->fresh()->market_value);
    }

    /**
     * Test policy denial for non-approved evaluations:
     * Draft and rejected evaluations cannot be renewed (policy 'renew' denied, service throws).
     */
    public function test_policy_denial_for_non_approved_evaluations(): void
    {
        // 1. Draft evaluation
        $draftEval = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20261003/DRAFT01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
        ]);

        $this->assertFalse($this->ao1->can('renew', $draftEval));

        $service = app(RenewalService::class);
        try {
            $service->renew($draftEval, $this->ao1);
            $this->fail('Renewing a draft evaluation should have thrown ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // 2. Pending evaluation
        $pendingEval = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20261003/PENDING01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'pending',
        ]);

        $this->assertFalse($this->ao1->can('renew', $pendingEval));

        // 3. Rejected evaluation
        $rejectedEval = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20261003/REJECT01',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'rejected',
        ]);

        $this->assertFalse($this->ao1->can('renew', $rejectedEval));

        try {
            $service->renew($rejectedEval, $this->ao1);
            $this->fail('Renewing a rejected evaluation should have thrown ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // 4. Approved evaluation CAN be renewed by user with 'create evaluations' who is the creator AO
        $approvedEval = $this->createApprovedEvaluation();
        $this->assertTrue($this->ao1->can('renew', $approvedEval));

        // Another AO cannot renew an evaluation created by ao1
        $this->assertFalse($this->ao2->can('renew', $approvedEval));

        // User without create evaluations cannot renew
        $guestUser = User::factory()->create();
        $this->assertFalse($guestUser->can('renew', $approvedEval));
    }

    /**
     * Test Livewire Index renewal flow, Job-type guard prompt, and DataStage banner.
     */
    public function test_livewire_index_job_guard_and_data_banner(): void
    {
        $approved = $this->createApprovedEvaluation();

        $this->actingAs($this->ao1);

        // 1. Index shows renewal button for approved evaluation
        $indexTest = Livewire::test(EvaluationsIndex::class)
            ->assertSee('Perpanjang')
            ->call('promptRenew', $approved->id)
            ->assertSet('renewingEvaluationId', $approved->id)
            ->assertSee('Apakah status pekerjaan/usaha nasabah masih sama seperti evaluasi sebelumnya?')
            ->call('confirmRenew')
            ->assertRedirect();

        // 2. Verified that new evaluation was created
        $newEval = EvaluationV2::where('renewed_from_id', $approved->id)->first();
        $this->assertNotNull($newEval);
        $this->assertEquals('draft', $newEval->approval_status);

        // 3. Data stage displays the renewal banner
        Livewire::test(DataStage::class, ['evaluation' => $newEval])
            ->assertSee('Evaluasi Perpanjangan')
            ->assertSee('Data disalin dari evaluasi sebelumnya');
    }

    /**
     * Test API renew endpoint: POST /api/v2/evaluations/{id}/renew
     */
    public function test_api_renew_endpoint(): void
    {
        $approved = $this->createApprovedEvaluation();

        // 1. Non-approved evaluation returns 403
        $draft = EvaluationV2::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao1->id,
            'application_id' => 'BPRPURI/20261003/DRAFTAPI',
            'evaluation_date' => now()->toDateString(),
            'approval_status' => 'draft',
        ]);

        $this->actingAs($this->ao1, 'sanctum')
            ->postJson("/api/v2/evaluations/{$draft->id}/renew")
            ->assertStatus(403);

        // 2. Approved evaluation succeeds and returns 201
        $response = $this->actingAs($this->ao1, 'sanctum')
            ->postJson("/api/v2/evaluations/{$approved->id}/renew")
            ->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'approval_status' => 'draft',
                    'renewed_from_id' => $approved->id,
                ],
            ]);

        $newId = $response->json('data.id');
        $newEval = EvaluationV2::find($newId);
        $this->assertNotNull($newEval);
        $this->assertEquals('draft', $newEval->approval_status);
        $this->assertEquals(2, $newEval->loans()->count());
        $this->assertEquals(2, $newEval->collaterals()->count());
    }

    /**
     * Test full HTTP GET /v2/evaluations rendering with create button and index table in dashboard layout
     */
    public function test_index_page_full_html(): void
    {
        $this->actingAs($this->ao1);

        $response = $this->get('/v2/evaluations');
        $response->assertStatus(200);
        $response->assertSee('Daftar Evaluasi Kredit (V2)');
        $response->assertSee('Buat Evaluasi Baru');
        $response->assertSee('Cari Nasabah');
        $response->assertSee('Semua Status');
    }
}
