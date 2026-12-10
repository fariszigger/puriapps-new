<?php

namespace Tests\Feature;

use App\Models\EvaluationV2;
use App\Models\User;
use App\Policies\EvaluationV2Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationV2PolicyTest extends TestCase
{
    use RefreshDatabase;

    protected User $assignedAo;
    protected User $otherAo;
    protected User $kabag;
    protected User $admin;
    protected User $guestUser;
    protected EvaluationV2Policy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed core permissions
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

        // Roles
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions($permissions);

        $kabagRole = Role::firstOrCreate(['name' => 'Kabag', 'guard_name' => 'web']);
        $kabagRole->syncPermissions([
            'view evaluations', 'create evaluations', 'update evaluations', 'approve evaluations', 'view all data'
        ]);

        $aoRole = Role::firstOrCreate(['name' => 'AO', 'guard_name' => 'web']);
        $aoRole->syncPermissions([
            'view evaluations', 'create evaluations', 'update evaluations'
        ]);

        // Users
        $this->assignedAo = User::factory()->create();
        $this->assignedAo->assignRole($aoRole);

        $this->otherAo = User::factory()->create();
        $this->otherAo->assignRole($aoRole);

        $this->kabag = User::factory()->create();
        $this->kabag->assignRole($kabagRole);

        $this->admin = User::factory()->create();
        $this->admin->assignRole($adminRole);

        $this->guestUser = User::factory()->create();

        $this->policy = new EvaluationV2Policy();
    }

    public function test_view_any_permission(): void
    {
        $this->assertTrue($this->policy->viewAny($this->assignedAo));
        $this->assertTrue($this->policy->viewAny($this->kabag));
        $this->assertFalse($this->policy->viewAny($this->guestUser));
    }

    public function test_view_scoped_by_assigned_ao_or_view_all_data(): void
    {
        $evaluation = new EvaluationV2(['user_id' => $this->assignedAo->id]);

        // Assigned AO can view own
        $this->assertTrue($this->policy->view($this->assignedAo, $evaluation));

        // Other AO without 'view all data' cannot view
        $this->assertFalse($this->policy->view($this->otherAo, $evaluation));

        // Kabag with 'view all data' can view
        $this->assertTrue($this->policy->view($this->kabag, $evaluation));
    }

    public function test_create_permission(): void
    {
        $this->assertTrue($this->policy->create($this->assignedAo));
        $this->assertTrue($this->policy->create($this->kabag));
        $this->assertFalse($this->policy->create($this->guestUser));
    }

    public function test_only_assigned_ao_can_update_draft(): void
    {
        $evaluation = new EvaluationV2([
            'user_id' => $this->assignedAo->id,
            'approval_status' => 'draft',
        ]);

        // Assigned AO can update
        $this->assertTrue($this->policy->update($this->assignedAo, $evaluation));

        // Another AO with 'update evaluations' CANNOT update
        $this->assertFalse($this->policy->update($this->otherAo, $evaluation));

        // Cannot update if status is not draft
        $pendingEval = new EvaluationV2([
            'user_id' => $this->assignedAo->id,
            'approval_status' => 'pending',
        ]);
        $this->assertFalse($this->policy->update($this->assignedAo, $pendingEval));
    }

    public function test_view_readonly_for_approvers_excluding_admin(): void
    {
        $evaluation = new EvaluationV2(['approval_status' => 'pending']);

        // Kabag can view readonly
        $this->assertTrue($this->policy->viewReadonly($this->kabag, $evaluation));

        // Admin has 'approve evaluations' but is excluded from readonly view
        $this->assertFalse($this->policy->viewReadonly($this->admin, $evaluation));

        // AO cannot view readonly
        $this->assertFalse($this->policy->viewReadonly($this->assignedAo, $evaluation));
    }

    public function test_send_evaluation_by_assigned_ao_when_submittable(): void
    {
        $submittableEval = new EvaluationV2([
            'user_id' => $this->assignedAo->id,
            'approval_status' => 'draft',
            'stage_completed_at' => [
                'data' => '2026-10-03 10:00:00',
                'slik' => '2026-10-03 10:30:00',
                'cashflow' => '2026-10-03 11:00:00',
                'neraca' => '2026-10-03 11:30:00',
                'agunan' => '2026-10-03 12:00:00',
                'scoring' => '2026-10-03 12:30:00',
            ],
            'stage_warnings' => [],
        ]);

        // Assigned AO can send
        $this->assertTrue($this->policy->send($this->assignedAo, $submittableEval));

        // Other AO cannot send
        $this->assertFalse($this->policy->send($this->otherAo, $submittableEval));

        // Cannot send if incomplete
        $incompleteEval = new EvaluationV2([
            'user_id' => $this->assignedAo->id,
            'approval_status' => 'draft',
            'stage_completed_at' => ['data' => '2026-10-03 10:00:00'],
            'stage_warnings' => [],
        ]);
        $this->assertFalse($this->policy->send($this->assignedAo, $incompleteEval));
    }

    public function test_pull_back_pending_by_assigned_ao_only(): void
    {
        $pendingEval = new EvaluationV2([
            'user_id' => $this->assignedAo->id,
            'approval_status' => 'pending',
        ]);

        // Assigned AO can pull back
        $this->assertTrue($this->policy->pullBack($this->assignedAo, $pendingEval));

        // Other AO cannot pull back
        $this->assertFalse($this->policy->pullBack($this->otherAo, $pendingEval));

        // Cannot pull back if draft or approved
        $draftEval = new EvaluationV2([
            'user_id' => $this->assignedAo->id,
            'approval_status' => 'draft',
        ]);
        $this->assertFalse($this->policy->pullBack($this->assignedAo, $draftEval));
    }

    public function test_decide_by_kabag_when_pending(): void
    {
        $pendingEval = new EvaluationV2(['approval_status' => 'pending']);

        // Kabag can decide
        $this->assertTrue($this->policy->decide($this->kabag, $pendingEval));

        // AO cannot decide
        $this->assertFalse($this->policy->decide($this->assignedAo, $pendingEval));

        // Cannot decide draft
        $draftEval = new EvaluationV2(['approval_status' => 'draft']);
        $this->assertFalse($this->policy->decide($this->kabag, $draftEval));
    }

    public function test_revoke_decision_window_24_hours(): void
    {
        // Decided 2 hours ago -> within 24 hours -> can revoke
        $recentDecided = new EvaluationV2([
            'approval_status' => 'approved',
            'decided_at' => now()->subHours(2),
        ]);
        $this->assertTrue($this->policy->revokeDecision($this->kabag, $recentDecided));

        // Decided 25 hours ago -> expired -> cannot revoke
        $oldDecided = new EvaluationV2([
            'approval_status' => 'approved',
            'decided_at' => now()->subHours(25),
        ]);
        $this->assertFalse($this->policy->revokeDecision($this->kabag, $oldDecided));

        // Not decided or wrong status -> cannot revoke
        $pending = new EvaluationV2([
            'approval_status' => 'pending',
            'decided_at' => null,
        ]);
        $this->assertFalse($this->policy->revokeDecision($this->kabag, $pending));
    }

    public function test_renew_requires_approved_status_and_same_ao(): void
    {
        $approvedEval = new EvaluationV2([
            'approval_status' => 'approved',
            'user_id' => $this->assignedAo->id,
        ]);
        $this->assertTrue($this->policy->renew($this->assignedAo, $approvedEval));

        // Different AO cannot renew
        $otherAo = \App\Models\User::factory()->create();
        $otherAo->givePermissionTo('create evaluations');
        $this->assertFalse($this->policy->renew($otherAo, $approvedEval));

        $draftEval = new EvaluationV2([
            'approval_status' => 'draft',
            'user_id' => $this->assignedAo->id,
        ]);
        $this->assertFalse($this->policy->renew($this->assignedAo, $draftEval));

        $rejectedEval = new EvaluationV2([
            'approval_status' => 'rejected',
            'user_id' => $this->assignedAo->id,
        ]);
        $this->assertFalse($this->policy->renew($this->assignedAo, $rejectedEval));
    }

    public function test_collateral_v2_policy_rules(): void
    {
        $collateralPolicy = new \App\Policies\CollateralV2Policy();
        $collateral = new \App\Models\CollateralV2(['surveyed_by' => $this->assignedAo->id]);

        $this->assertTrue($collateralPolicy->viewAny($this->assignedAo));
        $this->assertTrue($collateralPolicy->view($this->assignedAo, $collateral));
        $this->assertTrue($collateralPolicy->create($this->assignedAo));

        // Assigned surveyor or AO with update permission can update
        $this->assertTrue($collateralPolicy->update($this->assignedAo, $collateral));
        $this->assertTrue($collateralPolicy->update($this->otherAo, $collateral));

        // Guest cannot
        $this->assertFalse($collateralPolicy->update($this->guestUser, $collateral));
        $this->assertFalse($collateralPolicy->delete($this->guestUser, $collateral));

        // Admin can delete
        $this->assertTrue($collateralPolicy->delete($this->admin, $collateral));
    }
}
