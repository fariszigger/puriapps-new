<?php

namespace Tests\Unit;

use App\Models\EvaluationV2;
use Tests\TestCase;

class EvaluationV2Test extends TestCase
{
    public function test_stage_order_and_labels_are_defined(): void
    {
        $expectedStages = ['data', 'slik', 'cashflow', 'neraca', 'agunan', 'scoring'];
        $this->assertSame($expectedStages, EvaluationV2::STAGE_ORDER);

        foreach ($expectedStages as $stage) {
            $this->assertArrayHasKey($stage, EvaluationV2::STAGE_LABELS);
        }
    }

    public function test_fresh_draft_has_data_open_and_subsequent_stages_locked(): void
    {
        $evaluation = new EvaluationV2([
            'approval_status' => 'draft',
            'stage_completed_at' => null,
            'stage_warnings' => null,
        ]);

        $this->assertFalse($evaluation->isStageCompleted('data'));
        $this->assertSame('open', $evaluation->getStageStatus('data'));
        $this->assertSame('locked', $evaluation->getStageStatus('slik'));
        $this->assertSame('locked', $evaluation->getStageStatus('cashflow'));
        $this->assertSame('locked', $evaluation->getStageStatus('neraca'));
        $this->assertSame('locked', $evaluation->getStageStatus('agunan'));
        $this->assertSame('locked', $evaluation->getStageStatus('scoring'));

        $this->assertSame('data', $evaluation->currentStage());
        $this->assertTrue($evaluation->isEditable());
        $this->assertFalse($evaluation->canSubmit());
    }

    public function test_partial_completion_unlocks_next_stage(): void
    {
        $evaluation = new EvaluationV2([
            'approval_status' => 'draft',
            'stage_completed_at' => [
                'data' => '2026-10-03 10:00:00',
            ],
            'stage_warnings' => [],
        ]);

        $this->assertTrue($evaluation->isStageCompleted('data'));
        $this->assertSame('completed', $evaluation->getStageStatus('data'));

        $this->assertFalse($evaluation->isStageCompleted('slik'));
        $this->assertSame('open', $evaluation->getStageStatus('slik'));

        $this->assertSame('locked', $evaluation->getStageStatus('cashflow'));
        $this->assertSame('slik', $evaluation->currentStage());
        $this->assertFalse($evaluation->canSubmit());
    }

    public function test_stage_warning_alters_status_to_warning(): void
    {
        $evaluation = new EvaluationV2([
            'approval_status' => 'draft',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'stage_completed_at' => [
                'data' => '2026-10-03 10:00:00',
                'slik' => '2026-10-03 10:30:00',
                'cashflow' => '2026-10-03 11:00:00',
            ],
            'stage_warnings' => ['cashflow'],
        ]);

        $this->assertTrue($evaluation->isStageCompleted('cashflow'));
        $this->assertSame('warning', $evaluation->getStageStatus('cashflow'));
        $this->assertSame('open', $evaluation->getStageStatus('neraca'));
    }

    public function test_non_wirausaha_skips_neraca_and_unlocks_agunan_after_cashflow(): void
    {
        $evaluation = new EvaluationV2([
            'approval_status' => 'draft',
            'customer_entrepreneurship_status' => 'Bukan Wirausaha',
            'stage_completed_at' => [
                'data' => '2026-10-03 10:00:00',
                'slik' => '2026-10-03 10:30:00',
                'cashflow' => '2026-10-03 11:00:00',
            ],
            'stage_warnings' => [],
        ]);

        $this->assertFalse($evaluation->isWirausaha());
        $this->assertSame(['data', 'slik', 'cashflow', 'agunan', 'scoring'], $evaluation->getStages());
        $this->assertSame('locked', $evaluation->getStageStatus('neraca'));
        $this->assertSame('open', $evaluation->getStageStatus('agunan'));
        $this->assertSame('agunan', $evaluation->currentStage());

        // Completing agunan and scoring allows submission without completing neraca
        $evaluation->stage_completed_at = [
            'data' => '2026-10-03 10:00:00',
            'slik' => '2026-10-03 10:30:00',
            'cashflow' => '2026-10-03 11:00:00',
            'agunan' => '2026-10-03 11:30:00',
            'scoring' => '2026-10-03 12:00:00',
        ];

        $this->assertNull($evaluation->currentStage());
        $this->assertTrue($evaluation->canSubmit());
    }

    public function test_all_stages_completed_allows_submission_when_no_warnings(): void
    {
        $evaluation = new EvaluationV2([
            'approval_status' => 'draft',
            'customer_entrepreneurship_status' => 'Wirausaha',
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

        foreach (EvaluationV2::STAGE_ORDER as $stage) {
            $this->assertSame('completed', $evaluation->getStageStatus($stage));
        }

        $this->assertNull($evaluation->currentStage());
        $this->assertTrue($evaluation->isEditable());
        $this->assertTrue($evaluation->canSubmit());
    }

    public function test_all_stages_completed_blocks_submission_when_warnings_exist(): void
    {
        $evaluation = new EvaluationV2([
            'approval_status' => 'draft',
            'customer_entrepreneurship_status' => 'Wirausaha',
            'stage_completed_at' => [
                'data' => '2026-10-03 10:00:00',
                'slik' => '2026-10-03 10:30:00',
                'cashflow' => '2026-10-03 11:00:00',
                'neraca' => '2026-10-03 11:30:00',
                'agunan' => '2026-10-03 12:00:00',
                'scoring' => '2026-10-03 12:30:00',
            ],
            'stage_warnings' => ['cashflow', 'scoring'],
        ]);

        $this->assertNull($evaluation->currentStage());
        $this->assertFalse($evaluation->canSubmit());
    }

    public function test_non_draft_evaluation_is_not_editable_and_cannot_be_submitted(): void
    {
        $pendingEval = new EvaluationV2([
            'approval_status' => 'pending',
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

        $this->assertFalse($pendingEval->isEditable());
        $this->assertFalse($pendingEval->canSubmit());

        $approvedEval = new EvaluationV2([
            'approval_status' => 'approved',
            'stage_completed_at' => $pendingEval->stage_completed_at,
            'stage_warnings' => [],
        ]);

        $this->assertFalse($approvedEval->isEditable());
        $this->assertFalse($approvedEval->canSubmit());
    }
}
