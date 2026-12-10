<?php

namespace App\Policies;

use App\Models\EvaluationV2;
use App\Models\User;

class EvaluationV2Policy
{
    public function viewAny(User $u): bool
    {
        return $u->can('view evaluations');
    }

    public function view(User $u, EvaluationV2 $e): bool
    {
        return $u->can('view evaluations')
            && ($u->can('view all data') || $e->user_id === $u->id);
    }

    public function create(User $u): bool
    {
        return $u->can('create evaluations');
    }

    /**
     * All stage saves — assigned AO only, draft only
     */
    public function update(User $u, EvaluationV2 $e): bool
    {
        return $u->can('update evaluations')
            && ($e->user_id === $u->id || $u->hasRole('Admin'))
            && $e->approval_status === 'draft';
    }

    /**
     * Non-draft form view for approvers
     */
    public function viewReadonly(User $u, EvaluationV2 $e): bool
    {
        return $u->can('approve evaluations') && ! $u->hasRole('Admin');
    }

    /**
     * Draft -> pending submission — assigned AO only, must satisfy canSubmit()
     */
    public function send(User $u, EvaluationV2 $e): bool
    {
        return $u->can('create evaluations')
            && $e->user_id === $u->id
            && $e->canSubmit();
    }

    /**
     * Pending -> draft pull back — assigned AO only
     */
    public function pullBack(User $u, EvaluationV2 $e): bool
    {
        return $u->can('update evaluations')
            && $e->user_id === $u->id
            && $e->approval_status === 'pending';
    }

    /**
     * Approve / Reject / Kembalikan
     */
    public function decide(User $u, EvaluationV2 $e): bool
    {
        return $u->can('approve evaluations')
            && ($e->user_id !== $u->id || $u->hasRole('Admin'))
            && $e->approval_status === 'pending';
    }

    /**
     * Revoke decision within 24 hours
     */
    public function revokeDecision(User $u, EvaluationV2 $e): bool
    {
        return $u->can('approve evaluations')
            && in_array($e->approval_status, ['approved', 'rejected'], true)
            && $e->decided_at !== null
            && $e->decided_at->gt(now()->subHours(24));
    }

    /**
     * Cancel decision on approved/rejected evaluations with no time limit (to allow edits)
     */
    public function cancelDecision(User $u, EvaluationV2 $e): bool
    {
        return $u->can('approve evaluations')
            && in_array($e->approval_status, ['approved', 'rejected'], true);
    }

    public function delete(User $u, ?EvaluationV2 $e = null): bool
    {
        return $u->can('delete evaluations');
    }

    public function restore(User $u, ?EvaluationV2 $e = null): bool
    {
        return $u->can('delete evaluations') || $u->can('restore evaluations');
    }

    public function renew(User $u, EvaluationV2 $e): bool
    {
        return $u->can('create evaluations')
            && $e->approval_status === 'approved'
            && ($e->user_id === $u->id || $u->hasRole('Admin'));
    }
}
