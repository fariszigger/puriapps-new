<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Index;
use App\Livewire\EvaluationsV2\Show;
use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use App\Policies\EvaluationV2Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2KabagIndexTest extends TestCase
{
    use RefreshDatabase;

    protected User $kabag;
    protected User $ao;
    protected Customer $customer;
    protected EvaluationV2Policy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'view evaluations',
            'create evaluations',
            'update evaluations',
            'approve evaluations',
            'view all data',
            'delete evaluations',
            'restore evaluations',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $kabagRole = Role::firstOrCreate(['name' => 'Kabag', 'guard_name' => 'web']);
        $kabagRole->syncPermissions([
            'view evaluations',
            'create evaluations',
            'update evaluations',
            'approve evaluations',
            'view all data',
        ]);

        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $aoRole->syncPermissions([
            'view evaluations',
            'create evaluations',
            'update evaluations',
        ]);

        $this->kabag = User::factory()->create([
            'name' => 'Moch. Arif Priyadi',
            'code' => 'AR',
        ]);
        $this->kabag->assignRole($kabagRole);

        $this->ao = User::factory()->create([
            'name' => 'Budi Santoso',
            'code' => 'BS',
        ]);
        $this->ao->assignRole($aoRole);

        $this->customer = Customer::create([
            'name' => 'Nasabah Uji',
            'identity_number' => '3516010101900001',
            'phone_number' => '081234567890',
            'address' => 'Jl. Bhayangkara No. 1 Mojokerto',
        ]);

        $this->policy = new EvaluationV2Policy();
    }

    protected function createEvaluation(array $overrides = []): EvaluationV2
    {
        return EvaluationV2::create(array_merge([
            'customer_id' => $this->customer->id,
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/' . now()->format('Ymd') . '/' . uniqid(),
            'evaluation_date' => now()->toDateString(),
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
            'loan_type' => 'Baru',
            'loan_scheme' => 'Modal Kerja',
            'approval_status' => 'draft',
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
            ],
            'stage_warnings' => [],
            'stage_summaries' => [],
        ], $overrides));
    }

    public function test_kabag_index_renders_supervisor_stat_cards(): void
    {
        $this->actingAs($this->kabag);

        // 1 pending by AO, 1 draft by AO, 1 draft by Kabag
        $this->createEvaluation(['user_id' => $this->ao->id, 'approval_status' => 'pending']);
        $this->createEvaluation(['user_id' => $this->ao->id, 'approval_status' => 'draft']);
        $this->createEvaluation(['user_id' => $this->kabag->id, 'approval_status' => 'draft']);

        Livewire::test(Index::class)
            ->assertSee('Perlu Persetujuan')
            ->assertSee('Evaluasi Saya')
            ->assertSee('Semua Evaluasi')
            ->assertSee('Saya');
    }

    public function test_kabag_can_filter_by_scope(): void
    {
        $this->actingAs($this->kabag);

        $pendingEval = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'pending',
            'application_id' => 'EVAL-PENDING-001',
        ]);
        $kabagEval = $this->createEvaluation([
            'user_id' => $this->kabag->id,
            'approval_status' => 'draft',
            'application_id' => 'EVAL-KABAG-MINE',
        ]);

        // Filter: Pending only
        Livewire::test(Index::class)
            ->call('setScope', 'pending_approval')
            ->assertSee('EVAL-PENDING-001')
            ->assertDontSee('EVAL-KABAG-MINE');

        // Filter: Mine only
        Livewire::test(Index::class)
            ->call('setScope', 'mine')
            ->assertSee('EVAL-KABAG-MINE')
            ->assertDontSee('EVAL-PENDING-001');

        // Filter: All
        Livewire::test(Index::class)
            ->call('setScope', 'all')
            ->assertSee('EVAL-PENDING-001')
            ->assertSee('EVAL-KABAG-MINE');
    }

    public function test_kabag_can_accept_evaluation_from_index(): void
    {
        $this->actingAs($this->kabag);

        $pendingEval = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'pending',
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
        ]);

        Livewire::test(Index::class)
            ->assertSee('Review & Putuskan')
            ->assertDontSee('Keputusan Evaluasi Kredit')
            ->call('openPreviewModal', $pendingEval->id)
            ->assertSet('previewEvaluationId', $pendingEval->id)
            ->assertSet('decisionAction', 'approve')
            ->assertSet('approved_amount', 50000000.0)
            ->set('approved_amount', 45000000)
            ->set('approved_tenor', 18)
            ->set('approved_interest_rate', 11.5)
            ->set('approval_note', 'Plafon disesuaikan dengan kemampuan nasabah')
            ->call('submitDecision')
            ->assertSet('previewEvaluationId', null);

        $fresh = $pendingEval->fresh();
        $this->assertEquals('approved', $fresh->approval_status);
        $this->assertEquals(45000000, (float) $fresh->approved_amount);
        $this->assertEquals(18, $fresh->approved_tenor);
        $this->assertEquals(11.5, (float) $fresh->approved_interest_rate);
        $this->assertEquals($this->kabag->id, $fresh->approval_user_id);
    }

    public function test_kabag_cannot_submit_decision_without_opening_iframe_preview(): void
    {
        $this->actingAs($this->kabag);

        $pendingEval = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'pending',
            'loan_amount' => 50000000,
            'loan_term_months' => 24,
            'loan_interest_rate' => 12.0,
        ]);

        // Attempting to submit decision without opening preview modal
        Livewire::test(Index::class)
            ->set('decidingEvaluationId', $pendingEval->id)
            ->set('previewEvaluationId', null)
            ->set('approved_amount', 50000000)
            ->set('approved_tenor', 24)
            ->set('approved_interest_rate', 12.0)
            ->call('submitDecision');

        $this->assertEquals('pending', $pendingEval->fresh()->approval_status);
    }

    public function test_kabag_can_reject_evaluation_from_index(): void
    {
        $this->actingAs($this->kabag);

        $pendingEval = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'pending',
        ]);

        Livewire::test(Index::class)
            ->call('openPreviewModal', $pendingEval->id)
            ->call('setDecisionAction', 'reject')
            ->assertSet('decisionAction', 'reject')
            ->set('rejection_reason', 'Kapasitas Pembayaran Tidak Memadai (DSR Melebihi Batas)')
            ->set('approval_note', 'Berdasarkan analisa DSR melebihi 60 persen')
            ->call('submitDecision');

        $fresh = $pendingEval->fresh();
        $this->assertEquals('rejected', $fresh->approval_status);
        $this->assertEquals('Kapasitas Pembayaran Tidak Memadai (DSR Melebihi Batas)', $fresh->rejection_reason);
        $this->assertEquals($this->kabag->id, $fresh->approval_user_id);
    }

    public function test_kabag_can_return_evaluation_to_draft_from_index(): void
    {
        $this->actingAs($this->kabag);

        $pendingEval = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'pending',
        ]);

        Livewire::test(Index::class)
            ->call('openPreviewModal', $pendingEval->id)
            ->call('setDecisionAction', 'return')
            ->assertSet('decisionAction', 'return')
            ->set('return_note', 'Mohon lengkapi foto agunan dan SKU terbaru')
            ->call('submitDecision');

        $fresh = $pendingEval->fresh();
        $this->assertEquals('draft', $fresh->approval_status);
        $this->assertEquals('Mohon lengkapi foto agunan dan SKU terbaru', $fresh->approval_note);
    }

    public function test_kabag_only_able_to_see_ao_evaluation_without_edit(): void
    {
        $this->actingAs($this->kabag);

        // AO's draft evaluation
        $aoDraft = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'draft',
        ]);

        // Policy check: Kabag cannot update AO's evaluation
        $this->assertFalse($this->policy->update($this->kabag, $aoDraft));

        // Show component check: isReadOnly is true for Kabag on AO evaluation
        Livewire::test(Show::class, ['evaluation' => $aoDraft])
            ->assertSet('isReadOnly', true);
    }

    public function test_kabag_can_create_and_edit_his_own_evaluation(): void
    {
        $this->actingAs($this->kabag);

        // Policy check: Kabag has create evaluations permission
        $this->assertTrue($this->policy->create($this->kabag));

        // Kabag's own draft evaluation
        $kabagDraft = $this->createEvaluation([
            'user_id' => $this->kabag->id,
            'approval_status' => 'draft',
        ]);

        // Policy check: Kabag can update his own draft evaluation
        $this->assertTrue($this->policy->update($this->kabag, $kabagDraft));

        // Show component check: isReadOnly is false for Kabag on his own draft
        Livewire::test(Show::class, ['evaluation' => $kabagDraft])
            ->assertSet('isReadOnly', false);
    }

    public function test_kabag_cannot_decide_own_evaluation(): void
    {
        $kabagPending = $this->createEvaluation([
            'user_id' => $this->kabag->id,
            'approval_status' => 'pending',
        ]);

        // Four-eyes principle: Kabag cannot approve their own evaluation
        $this->assertFalse($this->policy->decide($this->kabag, $kabagPending));
    }

    public function test_kabag_sees_lihat_button_instead_of_stage_progress_and_can_open_iframe_preview_modal(): void
    {
        $this->actingAs($this->kabag);

        $pending = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'pending',
            'loan_amount' => 15000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 24,
        ]);

        Livewire::test(Index::class)
            ->assertSee('Memorandum')
            ->assertSee('Review & Putuskan')
            ->call('openPreviewModal', $pending->id)
            ->assertSet('previewEvaluationId', $pending->id)
            ->assertSet('decidingEvaluationId', $pending->id)
            ->assertSet('decisionAction', 'approve')
            ->assertSet('approved_amount', 15000000.0)
            ->assertSet('approved_tenor', 12)
            ->assertSet('approved_interest_rate', 24.0)
            ->assertSee('w-screen h-screen', false)
            ->assertSee('Verifikasi Kelayakan Dokumen')
            ->assertSee('Wajib Ditinjau Hingga Bagian Terbawah')
            ->assertSee('Gulir ke Bawah')
            ->assertSee('Keputusan Supervisor (Kabag)')
            ->assertSee('Setujui (Approve)')
            ->assertSee('Tolak (Reject)')
            ->assertSee('Kembalikan ke AO')
            ->call('closePreviewModal')
            ->assertSet('previewEvaluationId', null);
    }

    public function test_kabag_can_submit_approval_from_preview_modal_bottom_controls(): void
    {
        $this->actingAs($this->kabag);

        $pending = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'pending',
            'loan_amount' => 25000000,
            'loan_term_months' => 12,
            'loan_interest_rate' => 24,
        ]);

        Livewire::test(Index::class)
            ->call('openPreviewModal', $pending->id)
            ->set('approved_amount', 25000000)
            ->set('approved_tenor', 12)
            ->set('approved_interest_rate', 24)
            ->set('approval_note', 'Dokumen dan kapasitas telah diverifikasi via preview')
            ->call('submitDecision')
            ->assertHasNoErrors()
            ->assertSet('previewEvaluationId', null);

        $pending->refresh();
        $this->assertEquals('approved', $pending->approval_status);
        $this->assertEquals($this->kabag->id, $pending->approval_user_id);
    }

    public function test_kabag_can_cancel_decision_for_approved_evaluation_from_index_with_no_time_limit(): void
    {
        $this->actingAs($this->kabag);

        // Approved 5 days ago (well past any 24h rule)
        $approved = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'approved',
            'approved_amount' => 30000000,
            'approved_tenor' => 12,
            'approved_interest_rate' => 24,
            'approval_user_id' => $this->kabag->id,
            'decided_at' => now()->subDays(5),
        ]);

        Livewire::test(Index::class)
            ->assertSee('Batal Keputusan')
            ->call('cancelDecision', $approved->id)
            ->assertHasNoErrors();

        $fresh = $approved->fresh();
        $this->assertEquals('pending', $fresh->approval_status);
        $this->assertNull($fresh->approved_amount);
        $this->assertNull($fresh->decided_at);
        $this->assertNull($fresh->approval_user_id);

        // Evaluation is now pending and can be re-decided or returned to draft
        $this->assertTrue($this->policy->decide($this->kabag, $fresh));
    }

    public function test_kabag_can_cancel_decision_from_preview_modal(): void
    {
        $this->actingAs($this->kabag);

        $approved = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'approved',
            'approved_amount' => 20000000,
            'approval_user_id' => $this->kabag->id,
            'decided_at' => now()->subDays(3),
        ]);

        Livewire::test(Index::class)
            ->call('openPreviewModal', $approved->id)
            ->assertSee('Batalkan Keputusan (Kembalikan ke Pending)')
            ->call('cancelDecision', $approved->id)
            ->assertSet('previewEvaluationId', null);

        $this->assertEquals('pending', $approved->fresh()->approval_status);
    }

    public function test_ao_cannot_cancel_decision(): void
    {
        $this->actingAs($this->ao);

        $approved = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'approval_status' => 'approved',
            'approved_amount' => 20000000,
            'approval_user_id' => $this->kabag->id,
            'decided_at' => now()->subHour(),
        ]);

        $this->assertFalse($this->policy->cancelDecision($this->ao, $approved));
    }

    public function test_kabag_sees_ao_filter_dropdown_and_can_filter_by_ao(): void
    {
        $this->actingAs($this->kabag);

        $aoRole = Role::where('name', 'AO')->first();
        $ao2 = User::factory()->create([
            'name' => 'Siti Nurhaliza',
            'code' => 'SN',
        ]);
        $ao2->assignRole($aoRole);

        $eval1 = $this->createEvaluation([
            'user_id' => $this->ao->id,
            'application_id' => 'BPRPURI/20261026/AO1-001',
        ]);

        $eval2 = $this->createEvaluation([
            'user_id' => $ao2->id,
            'application_id' => 'BPRPURI/20261026/AO2-002',
        ]);

        Livewire::test(Index::class)
            ->assertSee('Semua AO')
            ->assertSee($this->ao->name)
            ->assertSee($ao2->name)
            ->assertSee($eval1->application_id)
            ->assertSee($eval2->application_id)
            // Filter by AO 1
            ->set('aoFilter', (string) $this->ao->id)
            ->assertSee($eval1->application_id)
            ->assertDontSee($eval2->application_id)
            // Filter by AO 2
            ->set('aoFilter', (string) $ao2->id)
            ->assertDontSee($eval1->application_id)
            ->assertSee($eval2->application_id)
            // Reset filter
            ->set('aoFilter', '')
            ->assertSee($eval1->application_id)
            ->assertSee($eval2->application_id);
    }

    public function test_ao_does_not_see_ao_filter_dropdown(): void
    {
        $this->actingAs($this->ao);

        Livewire::test(Index::class)
            ->assertDontSee('Semua AO');
    }
}


