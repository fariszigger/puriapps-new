<?php

namespace Tests\Feature;

use App\Livewire\EvaluationsV2\Approvals\DecisionForm;
use App\Livewire\EvaluationsV2\Approvals\Queue;
use App\Livewire\EvaluationsV2\Show;
use App\Models\Customer;
use App\Models\EvaluationNotification;
use App\Models\EvaluationV2;
use App\Models\EvaluationV2Review;
use App\Models\User;
use App\Services\Evaluations\ApprovalService;
use App\Services\Evaluations\SubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2Phase7Test extends TestCase
{
    use RefreshDatabase;

    protected User $ao;
    protected User $otherAo;
    protected User $kabag;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'view evaluations',
            'create evaluations',
            'update evaluations',
            'approve evaluations',
            'view all data',
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $aoRole->syncPermissions(['view evaluations', 'create evaluations', 'update evaluations']);

        $kabagRole = Role::firstOrCreate(['name' => 'Kabag', 'guard_name' => 'web']);
        $kabagRole->syncPermissions(['view evaluations', 'view all data', 'approve evaluations']);

        $this->ao = User::factory()->create(['name' => 'Budi AO']);
        $this->ao->assignRole($aoRole);

        $this->otherAo = User::factory()->create(['name' => 'Siti AO']);
        $this->otherAo->assignRole($aoRole);

        $this->kabag = User::factory()->create(['name' => 'Pak Kabag']);
        $this->kabag->assignRole($kabagRole);

        $this->customer = Customer::create([
            'name' => 'Ahmad Subroto',
            'identity_number' => '3516010101900002',
            'phone_number' => '081234567890',
            'address' => 'Jl. Pahlawan No. 10 Mojokerto',
        ]);
    }

    protected function createCompleteEvaluation(array $overrides = []): EvaluationV2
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
                'slik' => now()->toDateTimeString(),
                'cashflow' => now()->toDateTimeString(),
                'neraca' => now()->toDateTimeString(),
                'agunan' => now()->toDateTimeString(),
                'scoring' => now()->toDateTimeString(),
            ],
            'stage_warnings' => [],
            'stage_summaries' => [
                'cashflow' => ['dsr' => 25.0, 'max_loan' => 75000000],
                'neraca' => ['total_assets' => 150000000, 'modal_usaha' => 100000000, 'dar' => 20.0, 'der' => 30.0],
                'agunan' => ['count' => 1, 'coverage_ratio' => 160.0],
                'scoring' => ['final_score' => 4.2],
            ],
            'final_score' => 4.2,
        ], $overrides));
    }

    public function test_ao_sends_evaluation_status_pending_appears_in_queue_and_creates_marquee_notification(): void
    {
        $evaluation = $this->createCompleteEvaluation();
        $this->assertTrue($evaluation->canSubmit());

        $this->actingAs($this->ao);

        // Send via Livewire Show component
        Livewire::test(Show::class, ['evaluation' => $evaluation])
            ->call('sendForApproval');

        $freshEval = $evaluation->fresh();
        $this->assertEquals('pending', $freshEval->approval_status);
        $this->assertNotNull($freshEval->submitted_at);
        $this->assertNotEmpty($freshEval->submitted_snapshot);

        // Marquee message created
        $this->assertDatabaseHas('evaluation_notifications', [
            'message' => 'AO Budi AO baru saja mengirim persetujuan evaluasi an. Ahmad Subroto',
        ]);

        // Review record created
        $this->assertDatabaseHas('evaluation_v2_reviews', [
            'evaluation_v2_id' => $evaluation->id,
            'reviewer_id' => $this->ao->id,
            'decision' => 'sent',
        ]);

        // Kabag sees evaluation in approval queue
        $this->actingAs($this->kabag);
        Livewire::test(Queue::class)
            ->assertSee($evaluation->application_id)
            ->assertSee('Ahmad Subroto')
            ->assertSee('Budi AO');
    }

    public function test_send_blocked_while_warnings_exist_or_stages_incomplete(): void
    {
        // 1. Blocked when incomplete
        $incomplete = $this->createCompleteEvaluation([
            'stage_completed_at' => [
                'data' => now()->toDateTimeString(),
            ],
        ]);
        $this->assertFalse($incomplete->canSubmit());

        $this->actingAs($this->ao);
        $submissionService = app(SubmissionService::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $submissionService->send($incomplete, $this->ao);
    }

    public function test_send_blocked_while_warnings_exist(): void
    {
        // 2. Blocked when warning exists
        $warned = $this->createCompleteEvaluation([
            'stage_warnings' => ['scoring'],
        ]);
        $this->assertFalse($warned->canSubmit());

        $this->actingAs($this->ao);
        $submissionService = app(SubmissionService::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $submissionService->send($warned, $this->ao);
    }

    public function test_ao_pulls_back_pending_evaluation_to_draft(): void
    {
        $evaluation = $this->createCompleteEvaluation(['approval_status' => 'pending', 'submitted_at' => now()]);

        $this->actingAs($this->ao);

        // v1 parity: the assigned AO (without approve permission) cannot open a non-draft
        // form, so pull back is triggered from the list/API, not the Show page.
        app(SubmissionService::class)->pullBack($evaluation, $this->ao);

        $fresh = $evaluation->fresh();
        $this->assertEquals('draft', $fresh->approval_status);

        $this->assertDatabaseHas('evaluation_v2_reviews', [
            'evaluation_v2_id' => $evaluation->id,
            'reviewer_id' => $this->ao->id,
            'decision' => 'pulled_back',
        ]);
    }

    public function test_kabag_approves_with_different_amount_tenor_rate(): void
    {
        $evaluation = $this->createCompleteEvaluation(['approval_status' => 'pending', 'submitted_at' => now()]);

        $this->actingAs($this->kabag);

        Livewire::test(DecisionForm::class, ['evaluation' => $evaluation])
            ->set('approved_amount', 45000000)
            ->set('approved_tenor', 18)
            ->set('approved_interest_rate', 11.5)
            ->set('approval_note', 'Disetujui dengan penyesuaian plafon dan bunga khusus.')
            ->call('submitApprove');

        $fresh = $evaluation->fresh();
        $this->assertEquals('approved', $fresh->approval_status);
        $this->assertEquals(45000000, (float) $fresh->approved_amount);
        $this->assertEquals(18, $fresh->approved_tenor);
        $this->assertEquals(11.5, (float) $fresh->approved_interest_rate);
        $this->assertEquals($this->kabag->id, $fresh->approval_user_id);
        $this->assertNotNull($fresh->decided_at);

        // Marquee message created
        $this->assertDatabaseHas('evaluation_notifications', [
            'message' => 'Pak Kabag baru saja menyetujui evaluasi an. Ahmad Subroto',
        ]);

        // Review record created
        $this->assertDatabaseHas('evaluation_v2_reviews', [
            'evaluation_v2_id' => $evaluation->id,
            'reviewer_id' => $this->kabag->id,
            'decision' => 'approved',
            'approved_amount' => 45000000,
        ]);
    }

    public function test_kabag_rejects_with_note(): void
    {
        $evaluation = $this->createCompleteEvaluation(['approval_status' => 'pending', 'submitted_at' => now()]);

        $this->actingAs($this->kabag);

        Livewire::test(DecisionForm::class, ['evaluation' => $evaluation])
            ->set('rejection_reason', 'kredit_buruk')
            ->set('approval_note', 'Ditolak karena terdapat riwayat kredit macet di bank lain.')
            ->call('submitReject');

        $fresh = $evaluation->fresh();
        $this->assertEquals('rejected', $fresh->approval_status);
        $this->assertEquals('kredit_buruk', $fresh->rejection_reason);
        $this->assertEquals($this->kabag->id, $fresh->approval_user_id);
        $this->assertNotNull($fresh->decided_at);

        // Marquee message created
        $this->assertDatabaseHas('evaluation_notifications', [
            'message' => 'Pak Kabag baru saja menolak evaluasi an. Ahmad Subroto',
        ]);

        // Review record created
        $this->assertDatabaseHas('evaluation_v2_reviews', [
            'evaluation_v2_id' => $evaluation->id,
            'reviewer_id' => $this->kabag->id,
            'decision' => 'rejected',
            'rejection_reason' => 'kredit_buruk',
        ]);
    }

    public function test_kabag_revokes_within_24h_and_fails_after_24h(): void
    {
        // 1. Within 24h: success
        $evalRecent = $this->createCompleteEvaluation([
            'approval_status' => 'approved',
            'approved_amount' => 50000000,
            'approval_user_id' => $this->kabag->id,
            'decided_at' => now()->subHours(2),
        ]);

        $this->actingAs($this->kabag);

        Livewire::test(DecisionForm::class, ['evaluation' => $evalRecent])
            ->call('revokeDecision');

        $freshRecent = $evalRecent->fresh();
        $this->assertEquals('pending', $freshRecent->approval_status);
        $this->assertNull($freshRecent->approved_amount);
        $this->assertNull($freshRecent->decided_at);

        // Review record created
        $this->assertDatabaseHas('evaluation_v2_reviews', [
            'evaluation_v2_id' => $evalRecent->id,
            'decision' => 'revoked',
        ]);

        // 2. After 24h: refused (403)
        $evalOld = $this->createCompleteEvaluation([
            'approval_status' => 'approved',
            'approved_amount' => 50000000,
            'approval_user_id' => $this->kabag->id,
            'decided_at' => now()->subHours(25),
        ]);

        $approvalService = app(ApprovalService::class);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $approvalService->revokeDecision($evalOld, $this->kabag);
    }

    public function test_kembalikan_with_note_returns_to_draft_and_ao_sees_note(): void
    {
        $evaluation = $this->createCompleteEvaluation(['approval_status' => 'pending', 'submitted_at' => now()]);

        $this->actingAs($this->kabag);

        Livewire::test(DecisionForm::class, ['evaluation' => $evaluation])
            ->set('return_note', 'Mohon lampirkan ulang bukti sertifikat agunan yang jelas.')
            ->call('submitReturn');

        $fresh = $evaluation->fresh();
        $this->assertEquals('draft', $fresh->approval_status);
        $this->assertEquals('Mohon lampirkan ulang bukti sertifikat agunan yang jelas.', $fresh->approval_note);

        // Review record created
        $this->assertDatabaseHas('evaluation_v2_reviews', [
            'evaluation_v2_id' => $evaluation->id,
            'decision' => 'returned',
            'notes' => 'Mohon lampirkan ulang bukti sertifikat agunan yang jelas.',
        ]);

        // AO views Show page and sees return note banner
        $this->actingAs($this->ao);
        Livewire::test(Show::class, ['evaluation' => $fresh])
            ->assertSee('Catatan Pengembalian Evaluasi (Perlu Perbaikan):')
            ->assertSee('Mohon lampirkan ulang bukti sertifikat agunan yang jelas.');
    }

    public function test_authorization_and_403_cases_web_and_api(): void
    {
        $evaluation = $this->createCompleteEvaluation(['approval_status' => 'pending']);

        // 1. AO without 'approve evaluations' cannot decide
        $this->actingAs($this->ao);
        Livewire::test(DecisionForm::class, ['evaluation' => $evaluation])
            ->set('approved_amount', 50000000)
            ->set('approved_tenor', 24)
            ->set('approved_interest_rate', 12)
            ->call('submitApprove')
            ->assertForbidden();

        // 2. Non-assigned AO cannot pull back
        $this->actingAs($this->otherAo);
        $submissionService = app(SubmissionService::class);
        try {
            $submissionService->pullBack($evaluation, $this->otherAo);
            $this->fail('Expected 403 on pull back by non-assigned AO');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // 3. Nobody can update stages on non-draft evaluation
        $approvedEval = $this->createCompleteEvaluation(['approval_status' => 'approved']);
        $this->assertFalse($this->ao->can('update', $approvedEval));
        $this->assertFalse($this->kabag->can('update', $approvedEval));
    }

    public function test_api_approval_and_evaluation_workflow(): void
    {
        $evaluation = $this->createCompleteEvaluation(['approval_status' => 'draft']);
        $id = $evaluation->id;

        $as = function (User $user) {
            // Sanctum's guard caches the resolved user within a test process; reset it per request.
            app('auth')->forgetGuards();
            return $this->actingAs($user, 'sanctum');
        };

        // 1. API Send (assigned AO)
        $as($this->ao)->postJson("/api/v2/evaluations/{$id}/send")
            ->assertOk()->assertJsonPath('data.approval_status', 'pending');

        // 403: AO cannot approve; other AO cannot pull back; AO cannot see queue
        $as($this->ao)->postJson("/api/v2/evaluations/{$id}/approve", [
            'approved_amount' => 1, 'approved_tenor' => 1, 'approved_interest_rate' => 1,
        ])->assertForbidden();
        $as($this->otherAo)->postJson("/api/v2/evaluations/{$id}/pull-back")->assertForbidden();
        $as($this->ao)->getJson('/api/v2/approvals/queue')->assertForbidden();

        // 2. Queue for Kabag
        $as($this->kabag)->getJson('/api/v2/approvals/queue')
            ->assertOk()->assertJsonPath('meta.total', 1);

        // 3. Approve
        $as($this->kabag)->postJson("/api/v2/evaluations/{$id}/approve", [
            'approved_amount' => 48000000,
            'approved_tenor' => 24,
            'approved_interest_rate' => 12.0,
            'approval_note' => 'Disetujui via API Mobile',
        ])->assertOk()->assertJsonPath('data.approval_status', 'approved');

        // 4. Revoke within 24h
        $as($this->kabag)->postJson("/api/v2/evaluations/{$id}/revoke-decision")
            ->assertOk()->assertJsonPath('data.approval_status', 'pending');

        // 5. Return to draft
        $as($this->kabag)->postJson("/api/v2/evaluations/{$id}/return", [
            'approval_note' => 'Perbaiki data agunan via API',
        ])->assertOk()->assertJsonPath('data.approval_status', 'draft');

        // 6. Re-send
        $as($this->ao)->postJson("/api/v2/evaluations/{$id}/send")
            ->assertOk()->assertJsonPath('data.approval_status', 'pending');

        // 7. Pull back by AO
        $as($this->ao)->postJson("/api/v2/evaluations/{$id}/pull-back")
            ->assertOk()->assertJsonPath('data.approval_status', 'draft');
    }
}
