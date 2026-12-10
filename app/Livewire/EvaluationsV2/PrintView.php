<?php

namespace App\Livewire\EvaluationsV2;

use App\Models\EvaluationV2;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class PrintView extends Component
{
    use AuthorizesRequests;

    public EvaluationV2 $evaluation;

    public function mount(EvaluationV2 $evaluation)
    {
        $this->authorize('view', $evaluation);

        // Redirect numeric ID in URL to tamper-proof hash URL
        if (request()->segment(3) === (string) $evaluation->id && !empty($evaluation->hash)) {
            return redirect()->route('v2.evaluations.print', array_merge(
                [$evaluation],
                request()->query()
            ));
        }

        $this->evaluation = $evaluation->load([
            'customer',
            'user',
            'approvalUser',
            'loans',
            'guarantors',
            'customAssets',
            'collaterals.photos',
            'collaterals.surveyor',
            'cashflow',
            'balanceSheet',
            'scores',
            'reviews.reviewer',
            'renewedFrom',
        ]);
    }

    public function render()
    {
        if (
            $this->evaluation->approval_status !== 'draft'
            && !empty($this->evaluation->submitted_snapshot['scoring_v2'])
            && is_array($this->evaluation->submitted_snapshot['scoring_v2'])
        ) {
            $scoringResult = $this->evaluation->submitted_snapshot['scoring_v2'];
        } elseif ($this->evaluation->scoring_version >= 2 || !empty($this->evaluation->scoring_answers)) {
            $scenarioService = app(\App\Services\Scoring\ScenarioScoringService::class);
            $scoringResult = $scenarioService->calculate(
                $this->evaluation,
                $this->evaluation->scoring_answers ?? []
            );
        } else {
            $creditScoringService = new \App\Services\CreditScoringService();
            $scoringResult = $creditScoringService->calculateScores($this->evaluation);
        }

        return view('livewire.evaluations-v2.print-view', [
            'evaluation' => $this->evaluation,
            'scoringResult' => $scoringResult,
        ])->layout('layouts.print', ['title' => 'Memorandum Analisa Kredit - ' . ($this->evaluation->customer?->name ?? $this->evaluation->application_id)]);
    }
}
