<?php

namespace App\Services\Evaluations;

use App\Models\EvaluationNotification;
use App\Models\EvaluationV2;
use App\Models\EvaluationV2Review;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ApprovalService
{
    public function __construct(
        protected ?FcmService $fcmService = null
    ) {
        $this->fcmService = $fcmService ?? app(FcmService::class);
    }

    /**
     * Approve pending evaluation
     */
    public function approve(EvaluationV2 $evaluation, User $user, array $data = []): EvaluationV2
    {
        if ($user->cannot('decide', $evaluation)) {
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk menyetujui evaluasi ini.');
        }

        return DB::transaction(function () use ($evaluation, $user, $data) {
            $approvedAmount = isset($data['approved_amount']) && $data['approved_amount'] !== ''
                ? (float) str_replace(['.', ','], '', (string) $data['approved_amount'])
                : (float) $evaluation->loan_amount;

            $approvedTenor = isset($data['approved_tenor']) && $data['approved_tenor'] !== ''
                ? (int) $data['approved_tenor']
                : (int) $evaluation->loan_term_months;

            $approvedInterestRate = isset($data['approved_interest_rate']) && $data['approved_interest_rate'] !== ''
                ? (float) str_replace(',', '.', (string) $data['approved_interest_rate'])
                : (float) $evaluation->loan_interest_rate;

            $note = $data['approval_note'] ?? null;

            $evaluation->approval_status = 'approved';
            $evaluation->approved_amount = $approvedAmount;
            $evaluation->approved_tenor = $approvedTenor;
            $evaluation->approved_interest_rate = $approvedInterestRate;
            $evaluation->approval_note = $note;
            $evaluation->approval_user_id = $user->id;
            $evaluation->decided_at = now();
            $evaluation->save();

            EvaluationV2Review::create([
                'evaluation_v2_id' => $evaluation->id,
                'reviewer_id' => $user->id,
                'decision' => 'approved',
                'approved_amount' => $approvedAmount,
                'approved_tenor' => $approvedTenor,
                'approved_interest_rate' => $approvedInterestRate,
                'notes' => $note,
            ]);

            $customerName = $evaluation->customer?->name ?? 'N/A';
            EvaluationNotification::create([
                'message' => "{$user->name} baru saja menyetujui evaluasi an. {$customerName}",
            ]);

            if ($evaluation->user) {
                $this->fcmService->sendToUser(
                    $evaluation->user,
                    'Evaluasi Disetujui',
                    "Evaluasi an. {$customerName} telah disetujui",
                    ['evaluation_id' => (string) $evaluation->id, 'type' => 'decision', 'status' => 'approved']
                );
            }

            activity()
                ->performedOn($evaluation)
                ->causedBy($user)
                ->log("Evaluation approved with amount Rp {$approvedAmount}");

            return $evaluation->fresh();
        });
    }

    /**
     * Reject pending evaluation
     */
    public function reject(EvaluationV2 $evaluation, User $user, array $data = []): EvaluationV2
    {
        if ($user->cannot('decide', $evaluation)) {
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk menolak evaluasi ini.');
        }

        return DB::transaction(function () use ($evaluation, $user, $data) {
            $note = $data['approval_note'] ?? null;
            $reason = $data['rejection_reason'] ?? null;

            $evaluation->approval_status = 'rejected';
            $evaluation->approval_note = $note;
            $evaluation->rejection_reason = $reason;
            $evaluation->approval_user_id = $user->id;
            $evaluation->decided_at = now();
            $evaluation->save();

            EvaluationV2Review::create([
                'evaluation_v2_id' => $evaluation->id,
                'reviewer_id' => $user->id,
                'decision' => 'rejected',
                'rejection_reason' => $reason,
                'notes' => $note,
            ]);

            $customerName = $evaluation->customer?->name ?? 'N/A';
            EvaluationNotification::create([
                'message' => "{$user->name} baru saja menolak evaluasi an. {$customerName}",
            ]);

            if ($evaluation->user) {
                $this->fcmService->sendToUser(
                    $evaluation->user,
                    'Evaluasi Ditolak',
                    "Evaluasi an. {$customerName} telah ditolak",
                    ['evaluation_id' => (string) $evaluation->id, 'type' => 'decision', 'status' => 'rejected']
                );
            }

            activity()
                ->performedOn($evaluation)
                ->causedBy($user)
                ->log('Evaluation rejected');

            return $evaluation->fresh();
        });
    }

    /**
     * Return pending evaluation back to draft with note (Kembalikan)
     */
    public function returnToDraft(EvaluationV2 $evaluation, User $user, string $note): EvaluationV2
    {
        if ($user->cannot('decide', $evaluation)) {
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk mengembalikan evaluasi ini.');
        }

        return DB::transaction(function () use ($evaluation, $user, $note) {
            $evaluation->approval_status = 'draft';
            $evaluation->approval_note = $note; // Store return note so AO sees banner on Show page
            $evaluation->save();

            EvaluationV2Review::create([
                'evaluation_v2_id' => $evaluation->id,
                'reviewer_id' => $user->id,
                'decision' => 'returned',
                'notes' => $note,
            ]);

            $customerName = $evaluation->customer?->name ?? 'N/A';
            EvaluationNotification::create([
                'message' => "{$user->name} baru saja mengembalikan evaluasi an. {$customerName} untuk perbaikan",
            ]);

            if ($evaluation->user) {
                $this->fcmService->sendToUser(
                    $evaluation->user,
                    'Evaluasi Dikembalikan',
                    "Evaluasi an. {$customerName} dikembalikan untuk perbaikan: {$note}",
                    ['evaluation_id' => (string) $evaluation->id, 'type' => 'decision', 'status' => 'draft']
                );
            }

            activity()
                ->performedOn($evaluation)
                ->causedBy($user)
                ->log("Evaluation returned to draft: {$note}");

            return $evaluation->fresh();
        });
    }

    /**
     * Revoke decision within 24 hours back to pending
     */
    public function revokeDecision(EvaluationV2 $evaluation, User $user): EvaluationV2
    {
        if ($user->cannot('revokeDecision', $evaluation)) {
            throw new HttpException(403, 'Batas waktu 24 jam untuk membatalkan keputusan telah terlewati atau Anda tidak memiliki akses.');
        }

        return DB::transaction(function () use ($evaluation, $user) {
            $evaluation->approval_status = 'pending';
            $evaluation->approval_note = null;
            $evaluation->approved_amount = null;
            $evaluation->approved_tenor = null;
            $evaluation->approved_interest_rate = null;
            $evaluation->approval_user_id = null;
            $evaluation->decided_at = null;
            $evaluation->rejection_reason = null;
            $evaluation->save();

            EvaluationV2Review::create([
                'evaluation_v2_id' => $evaluation->id,
                'reviewer_id' => $user->id,
                'decision' => 'revoked',
                'notes' => 'Keputusan dibatalkan dalam batas waktu 24 jam. Evaluasi kembali ke status pending.',
            ]);

            activity()
                ->performedOn($evaluation)
                ->causedBy($user)
                ->log('Evaluation decision revoked back to pending within 24h');

            return $evaluation->fresh();
        });
    }

    /**
     * Cancel decision on approved/rejected evaluation with no time limit, reverting to pending
     */
    public function cancelDecision(EvaluationV2 $evaluation, User $user, ?string $note = null): EvaluationV2
    {
        if ($user->cannot('cancelDecision', $evaluation)) {
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk membatalkan keputusan evaluasi ini.');
        }

        return DB::transaction(function () use ($evaluation, $user, $note) {
            $cancelNote = $note ?: 'Keputusan dibatalkan oleh Supervisor. Evaluasi kembali ke status pending.';

            $evaluation->approval_status = 'pending';
            $evaluation->approval_note = $cancelNote;
            $evaluation->approved_amount = null;
            $evaluation->approved_tenor = null;
            $evaluation->approved_interest_rate = null;
            $evaluation->approval_user_id = null;
            $evaluation->decided_at = null;
            $evaluation->rejection_reason = null;
            $evaluation->save();

            EvaluationV2Review::create([
                'evaluation_v2_id' => $evaluation->id,
                'reviewer_id' => $user->id,
                'decision' => 'cancelled',
                'notes' => $cancelNote,
            ]);

            $customerName = $evaluation->customer?->name ?? 'N/A';
            EvaluationNotification::create([
                'message' => "{$user->name} membatalkan keputusan evaluasi an. {$customerName} dan mengembalikannya ke status pending",
            ]);

            if ($evaluation->user) {
                $this->fcmService->sendToUser(
                    $evaluation->user,
                    'Keputusan Dibatalkan',
                    "Keputusan evaluasi an. {$customerName} telah dibatalkan dan kembali ke status pending",
                    ['evaluation_id' => (string) $evaluation->id, 'type' => 'decision', 'status' => 'pending']
                );
            }

            activity()
                ->performedOn($evaluation)
                ->causedBy($user)
                ->log("Evaluation decision cancelled back to pending: {$cancelNote}");

            return $evaluation->fresh();
        });
    }
}

