<?php

namespace App\Livewire\EvaluationsV2;

use App\Models\EvaluationV2;
use App\Services\Evaluations\AgunanStageService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class Show extends Component
{
    use AuthorizesRequests;

    public EvaluationV2 $evaluation;
    public string $activeStage = 'data';
    public bool $isReadOnly = false;

    #[Computed]
    public function stages(): array
    {
        return $this->evaluation->getStages();
    }

    public function getStagesProperty(): array
    {
        return $this->evaluation->getStages();
    }

    protected $queryString = [
        'activeStage' => ['as' => 'stage', 'except' => 'data'],
    ];

    public function mount(EvaluationV2 $evaluation)
    {
        $this->authorize('view', $evaluation);

        // Redirect numeric ID in URL to tamper-proof hash URL
        if (request()->segment(3) === (string) $evaluation->id && !empty($evaluation->hash)) {
            return redirect()->route('v2.evaluations.show', array_merge(
                [$evaluation],
                request()->query()
            ));
        }

        $this->evaluation = $evaluation->load([
            'customer',
            'user',
            'loans',
            'guarantors',
            'cashflow',
            'balanceSheet',
            'scores',
            'customAssets',
            'collaterals',
        ]);

        // Check read-only state:
        // 1. If user did not create this evaluation and is not Admin -> strictly read-only
        // 2. If non-draft evaluation -> read-only for approvers/Admin, redirect for others
        $user = auth()->user();
        if ($this->evaluation->user_id !== $user->id && ! $user->hasRole('Admin')) {
            $this->isReadOnly = true;
        } elseif ($this->evaluation->approval_status !== 'draft') {
            if ($user->can('viewReadonly', $this->evaluation) || $user->hasRole('Admin')) {
                $this->isReadOnly = true;
            } else {
                session()->flash('error', 'Evaluasi sedang dalam proses persetujuan dan tidak dapat diedit.');
                return redirect()->route('v2.evaluations.index');
            }
        }

        // Determine active stage
        $requestedStage = (string) request()->query('stage');
        $stageNumberMap = [
            '1' => 'data',
            '2' => 'slik',
            '3' => 'cashflow',
            '4' => 'neraca',
            '5' => 'agunan',
            '6' => 'scoring',
        ];
        if (isset($stageNumberMap[$requestedStage])) {
            $requestedStage = $stageNumberMap[$requestedStage];
        }
        if ($requestedStage && in_array($requestedStage, EvaluationV2::STAGE_ORDER, true)) {
            if ($requestedStage === 'neraca' && !$this->evaluation->isWirausaha()) {
                $requestedStage = null;
            } else {
                $status = $this->evaluation->getStageStatus($requestedStage);
                if ($status !== 'locked' || $this->isReadOnly) {
                    $this->activeStage = $requestedStage;
                    return null;
                }
            }
        }

        $this->activeStage = $this->evaluation->currentStage() ?? 'data';
        return null;
    }

    public function setActiveStage(string $stage): void
    {
        $this->evaluation->refresh();

        if ($stage === 'neraca' && !$this->evaluation->isWirausaha()) {
            return;
        }

        $status = $this->evaluation->getStageStatus($stage);
        if ($status === 'locked' && !$this->isReadOnly) {
            return;
        }

        $this->activeStage = $stage;
    }

    #[On('stage-switched')]
    public function onStageSwitched(string $targetStage): void
    {
        $this->evaluation->refresh();
        if ($targetStage === 'neraca' && !$this->evaluation->isWirausaha()) {
            $targetStage = 'agunan';
        }
        $this->setActiveStage($targetStage);
    }

    #[On('stage-saved')]
    public function onStageSaved(string $stage): void
    {
        $this->evaluation->refresh();

        if ($stage === 'data') {
            $this->activeStage = 'slik';
        } elseif ($stage === 'slik') {
            $this->activeStage = 'cashflow';
        } elseif ($stage === 'cashflow') {
            $this->activeStage = $this->evaluation->isWirausaha() ? 'neraca' : 'agunan';
        } elseif ($stage === 'neraca') {
            $this->activeStage = 'agunan';
        } elseif ($stage === 'agunan') {
            $this->activeStage = 'scoring';
        } else {
            $next = $this->evaluation->currentStage();
            if ($next) {
                $this->activeStage = $next;
            }
        }
    }

    public function sendForApproval(\App\Services\Evaluations\SubmissionService $service)
    {
        $this->authorize('send', $this->evaluation);
        $service->send($this->evaluation, auth()->user());
        session()->flash('success', 'Evaluasi berhasil dikirim untuk persetujuan supervisor.');
        return redirect()->route('v2.evaluations.show', $this->evaluation);
    }

    public function pullBack(\App\Services\Evaluations\SubmissionService $service)
    {
        $this->authorize('pullBack', $this->evaluation);
        $service->pullBack($this->evaluation, auth()->user());
        session()->flash('success', 'Evaluasi berhasil ditarik kembali ke draft.');
        return redirect()->route('v2.evaluations.show', $this->evaluation);
    }

    public function render()
    {
        return view('livewire.evaluations-v2.show', [
            'stages' => $this->evaluation->getStages(),
            'labels' => $this->evaluation->getStageLabels(),
        ])->layout('layouts.dashboard', [
            'title' => 'Evaluasi ' . $this->evaluation->application_id,
        ]);
    }
}
