<?php

namespace Tests\Unit;

use App\Models\EvaluationV2;
use App\Services\StageWarningService;
use Tests\TestCase;

class StageWarningTest extends TestCase
{
    protected StageWarningService $warningService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->warningService = new StageWarningService();
    }

    public function test_dependencies_map_contains_required_stages(): void
    {
        $this->assertArrayHasKey('data', StageWarningService::DEPENDENCIES);
        $this->assertArrayHasKey('slik', StageWarningService::DEPENDENCIES);
        $this->assertArrayHasKey('cashflow', StageWarningService::DEPENDENCIES);
        $this->assertArrayHasKey('neraca', StageWarningService::DEPENDENCIES);
        $this->assertArrayHasKey('agunan', StageWarningService::DEPENDENCIES);

        $this->assertContains('cashflow', StageWarningService::DEPENDENCIES['data']['loan_amount']);
        $this->assertContains('scoring', StageWarningService::DEPENDENCIES['data']['loan_amount']);
        $this->assertContains('neraca', StageWarningService::DEPENDENCIES['slik']['*']);
    }

    public function test_warning_is_only_set_on_completed_downstream_stages(): void
    {
        // Evaluation where cashflow is completed, but scoring is NOT completed
        $evaluation = new EvaluationV2([
            'stage_completed_at' => [
                'data' => '2026-10-03 10:00:00',
                'slik' => '2026-10-03 10:05:00',
                'cashflow' => '2026-10-03 10:10:00',
            ],
            'stage_warnings' => [],
        ]);

        // Modifying data stage
        $this->warningService->setWarnings($evaluation, 'data');

        // Cashflow was completed, so it must receive a warning
        $this->assertTrue($this->warningService->hasWarning($evaluation, 'cashflow'));

        // Scoring was NOT completed, so it must NOT receive a warning
        $this->assertFalse($this->warningService->hasWarning($evaluation, 'scoring'));
    }

    public function test_clearing_warning_removes_it_for_that_stage(): void
    {
        $evaluation = new EvaluationV2([
            'stage_completed_at' => [
                'data' => '2026-10-03 10:00:00',
                'cashflow' => '2026-10-03 10:10:00',
                'neraca' => '2026-10-03 10:15:00',
            ],
            'stage_warnings' => ['cashflow', 'neraca'],
        ]);

        $this->assertTrue($this->warningService->hasWarning($evaluation, 'cashflow'));
        $this->assertTrue($this->warningService->hasWarning($evaluation, 'neraca'));

        // Save cashflow again -> clears cashflow warning
        $this->warningService->clearWarning($evaluation, 'cashflow');

        $this->assertFalse($this->warningService->hasWarning($evaluation, 'cashflow'));
        $this->assertTrue($this->warningService->hasWarning($evaluation, 'neraca'));
    }

    public function test_add_warning_adds_stage_to_warnings(): void
    {
        $evaluation = new EvaluationV2([
            'stage_warnings' => ['cashflow'],
        ]);

        $this->warningService->addWarning($evaluation, 'scoring');

        $this->assertTrue($this->warningService->hasWarning($evaluation, 'scoring'));
        $this->assertTrue($this->warningService->hasWarning($evaluation, 'cashflow'));
    }
}
