<?php

namespace App\Services\Scoring;

use App\Models\EvaluationScoreOverride;
use App\Models\EvaluationV2;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ScoreOverrideService
{
    public const NON_OVERRIDABLE_CODES = ['CH1', 'CL2'];

    /**
     * Request a controlled override on a locked parameter (Maker step).
     */
    public function requestOverride(
        EvaluationV2 $evaluation,
        User $maker,
        string $parameterCode,
        int $oldRating,
        int $newRating,
        string $reasonCode,
        string $justification,
        ?string $evidenceLink = null
    ): EvaluationScoreOverride {
        $questionsConfig = config('scoring_v2.questions', []);
        $reasonCodes = config('scoring_v2.override_reasons', []);

        if (!isset($questionsConfig[$parameterCode])) {
            throw ValidationException::withMessages([
                'parameter_code' => ["Parameter {$parameterCode} tidak terdaftar dalam scorecard v2."],
            ]);
        }

        if (in_array($parameterCode, self::NON_OVERRIDABLE_CODES, true) || empty($questionsConfig[$parameterCode]['overridable'])) {
            throw ValidationException::withMessages([
                'parameter_code' => ["Parameter {$parameterCode} ({$questionsConfig[$parameterCode]['label']}) tidak dapat di-override. Perbaiki data sumber pada tahap terkait."],
            ]);
        }

        if ($newRating < 1 || $newRating > 5) {
            throw ValidationException::withMessages([
                'new_rating' => ['Rating override harus bernilai antara 1 hingga 5.'],
            ]);
        }

        if ($oldRating > 0 && abs($newRating - $oldRating) > 1) {
            throw ValidationException::withMessages([
                'new_rating' => ['Override hanya diizinkan mengubah rating maksimal 1 tingkat (±1 step) dari skor sistem.'],
            ]);
        }

        if (!array_key_exists($reasonCode, $reasonCodes)) {
            throw ValidationException::withMessages([
                'reason_code' => ['Kode alasan override tidak valid.'],
            ]);
        }

        if (trim($justification) === '') {
            throw ValidationException::withMessages([
                'justification' => ['Justifikasi tertulis wajib diisi untuk pengajuan override.'],
            ]);
        }

        $override = EvaluationScoreOverride::create([
            'evaluation_v2_id' => $evaluation->id,
            'parameter_code' => $parameterCode,
            'old_rating' => $oldRating,
            'new_rating' => $newRating,
            'reason_code' => $reasonCode,
            'justification' => trim($justification),
            'evidence_link' => $evidenceLink,
            'maker_id' => $maker->id,
            'status' => 'pending',
        ]);

        activity()
            ->performedOn($evaluation)
            ->causedBy($maker)
            ->withProperties([
                'parameter_code' => $parameterCode,
                'old_rating' => $oldRating,
                'new_rating' => $newRating,
                'reason_code' => $reasonCode,
            ])
            ->log("Requested score override for {$parameterCode} ({$oldRating} -> {$newRating})");

        return $override;
    }

    /**
     * Approve a pending override request (Checker step — Maker cannot self-approve).
     */
    public function approveOverride(
        EvaluationScoreOverride $override,
        User $checker,
        ?string $checkerNote = null
    ): EvaluationScoreOverride {
        if ((int) $override->maker_id === (int) $checker->id) {
            throw ValidationException::withMessages([
                'checker_id' => ['Pelanggaran Maker-Checker: Pengaju override tidak diizinkan menyetujui pengajuannya sendiri (Self-Approval Ditolak).'],
            ]);
        }

        $override->update([
            'checker_id' => $checker->id,
            'status' => 'approved',
            'checker_note' => $checkerNote,
            'decided_at' => now(),
        ]);

        activity()
            ->performedOn($override->evaluation)
            ->causedBy($checker)
            ->withProperties([
                'override_id' => $override->id,
                'parameter_code' => $override->parameter_code,
                'old_rating' => $override->old_rating,
                'new_rating' => $override->new_rating,
            ])
            ->log("Approved score override for {$override->parameter_code}");

        return $override->fresh();
    }

    /**
     * Reject a pending override request.
     */
    public function rejectOverride(
        EvaluationScoreOverride $override,
        User $checker,
        ?string $checkerNote = null
    ): EvaluationScoreOverride {
        if ((int) $override->maker_id === (int) $checker->id) {
            throw ValidationException::withMessages([
                'checker_id' => ['Pelanggaran Maker-Checker: Pengaju override tidak dapat memproses keputusannya sendiri.'],
            ]);
        }

        $override->update([
            'checker_id' => $checker->id,
            'status' => 'rejected',
            'checker_note' => $checkerNote,
            'decided_at' => now(),
        ]);

        activity()
            ->performedOn($override->evaluation)
            ->causedBy($checker)
            ->withProperties([
                'override_id' => $override->id,
                'parameter_code' => $override->parameter_code,
            ])
            ->log("Rejected score override for {$override->parameter_code}");

        return $override->fresh();
    }
}

