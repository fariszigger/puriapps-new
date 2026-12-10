<?php

namespace App\Livewire\EvaluationsV2;

use App\Models\EvaluationV2;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    public string $search = '';
    public string $statusFilter = '';
    public string $aoFilter = '';
    public string $scopeFilter = 'all'; // 'all' | 'pending_approval' | 'mine'
    public int $perPage = 10;
    public bool $showTrash = false;

    // Quick Decision Modal State (Kabag / Approver)
    public ?int $decidingEvaluationId = null;
    public ?int $previewEvaluationId = null; // Iframe Print Preview Modal
    public string $decisionAction = 'approve'; // 'approve' | 'reject' | 'return'
    public $approved_amount = null;
    public $approved_tenor = null;
    public $approved_interest_rate = null;
    public string $approval_note = '';
    public string $rejection_reason = '';
    public string $return_note = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'aoFilter' => ['except' => ''],
        'scopeFilter' => ['except' => 'all'],
        'perPage' => ['except' => 10],
        'showTrash' => ['except' => false],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAoFilter(): void
    {
        if ($this->scopeFilter === 'mine') {
            $this->scopeFilter = 'all';
        }
        $this->resetPage();
    }

    public function updatingScopeFilter(): void
    {
        $this->resetPage();
    }

    public function setScope(string $scope): void
    {
        $this->scopeFilter = $scope;
        // When picking pending_approval, also clear statusFilter so it doesn't conflict
        if ($scope === 'pending_approval') {
            $this->statusFilter = '';
        }
        if ($scope === 'mine') {
            $this->aoFilter = '';
        }
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function toggleTrash(): void
    {
        $this->showTrash = !$this->showTrash;
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $evaluation = EvaluationV2::findOrFail($id);
        $this->authorize('delete', $evaluation);

        $evaluation->delete();
        session()->flash('success', "Evaluasi {$evaluation->application_id} berhasil dihapus.");
    }

    public ?int $renewingEvaluationId = null;

    public function promptRenew(int $id): void
    {
        $evaluation = EvaluationV2::findOrFail($id);
        $this->authorize('renew', $evaluation);

        $this->renewingEvaluationId = $id;
    }

    public function cancelRenew(): void
    {
        $this->renewingEvaluationId = null;
    }

    public function confirmRenew(): mixed
    {
        if (!$this->renewingEvaluationId) return null;

        $evaluation = EvaluationV2::findOrFail($this->renewingEvaluationId);
        $this->authorize('renew', $evaluation);

        $service = app(\App\Services\Evaluations\RenewalService::class);
        $newEvaluation = $service->renew($evaluation, auth()->user());

        session()->flash('success', "Evaluasi perpanjangan pinjaman berhasil dibuat (Draft).");
        return redirect()->route('v2.evaluations.show', $newEvaluation);
    }

    public function createFresh(): mixed
    {
        if (!$this->renewingEvaluationId) return null;

        $evaluation = EvaluationV2::findOrFail($this->renewingEvaluationId);
        $customerId = $evaluation->customer_id;
        $this->renewingEvaluationId = null;

        return redirect()->route('v2.evaluations.create', ['customer_id' => $customerId]);
    }

    public function openPreviewModal(int $id): void
    {
        $evaluation = EvaluationV2::findOrFail($id);
        $this->authorize('view', $evaluation);

        $this->previewEvaluationId = $id;

        // Pre-populate decision parameters if evaluation is pending and user can decide
        if ($evaluation->approval_status === 'pending' && auth()->user()->can('decide', $evaluation)) {
            $this->decidingEvaluationId = $id;
            $this->decisionAction = 'approve';
            $this->approved_amount = (float) $evaluation->loan_amount;
            $this->approved_tenor = (int) $evaluation->loan_term_months;
            $this->approved_interest_rate = (float) $evaluation->loan_interest_rate;
            $this->approval_note = '';
            $this->rejection_reason = '';
            $this->return_note = '';
            $this->resetValidation();
        }
    }

    public function closePreviewModal(): void
    {
        $this->previewEvaluationId = null;
        $this->decidingEvaluationId = null;
        $this->decisionAction = 'approve';
        $this->resetValidation();
    }

    public function openDecisionModal(int $id, string $action = 'approve'): void
    {
        // Officers must review via the iframe evaluation preview first
        $this->openPreviewModal($id);
        $this->setDecisionAction($action);
    }

    public function setDecisionAction(string $action): void
    {
        $this->decisionAction = $action;
        $this->resetValidation();
    }

    public function closeDecisionModal(): void
    {
        $this->closePreviewModal();
    }

    public function submitDecision(\App\Services\Evaluations\ApprovalService $service): void
    {
        // Must have the evaluation preview open in order to decide
        if (! $this->decidingEvaluationId || ! $this->previewEvaluationId) {
            return;
        }

        $evaluation = EvaluationV2::findOrFail($this->decidingEvaluationId);
        $this->authorize('decide', $evaluation);

        if ($this->decisionAction === 'approve') {
            $this->validate([
                'approved_amount' => 'required|numeric|min:1',
                'approved_tenor' => 'required|numeric|min:1',
                'approved_interest_rate' => 'required|numeric|min:0',
                'approval_note' => 'nullable|string',
            ], [
                'approved_amount.required' => 'Plafon pinjaman disetujui harus diisi.',
                'approved_tenor.required' => 'Jangka waktu disetujui harus diisi.',
                'approved_interest_rate.required' => 'Suku bunga disetujui harus diisi.',
            ]);

            $service->approve($evaluation, auth()->user(), [
                'approved_amount' => $this->approved_amount,
                'approved_tenor' => $this->approved_tenor,
                'approved_interest_rate' => $this->approved_interest_rate,
                'approval_note' => $this->approval_note,
            ]);

            session()->flash('success', "Evaluasi {$evaluation->application_id} an. {$evaluation->customer?->name} berhasil disetujui.");
        } elseif ($this->decisionAction === 'reject') {
            $this->validate([
                'approval_note' => 'required|string|min:3',
                'rejection_reason' => 'nullable|string',
            ], [
                'approval_note.required' => 'Catatan penolakan harus diisi (min. 3 karakter).',
            ]);

            $service->reject($evaluation, auth()->user(), [
                'approval_note' => $this->approval_note,
                'rejection_reason' => $this->rejection_reason,
            ]);

            session()->flash('success', "Evaluasi {$evaluation->application_id} telah ditolak.");
        } elseif ($this->decisionAction === 'return') {
            $this->validate([
                'return_note' => 'required|string|min:5',
            ], [
                'return_note.required' => 'Catatan perbaikan untuk AO harus diisi (min. 5 karakter).',
            ]);

            $service->returnToDraft($evaluation, auth()->user(), $this->return_note);

            session()->flash('success', "Evaluasi {$evaluation->application_id} dikembalikan ke draft AO untuk revisi.");
        }

        $this->closeDecisionModal();
        $this->closePreviewModal();
    }

    public function restore(int $id): void
    {
        $evaluation = EvaluationV2::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $evaluation);

        $evaluation->restore();
        session()->flash('success', "Evaluasi {$evaluation->application_id} berhasil dipulihkan.");
    }

    public function cancelDecision(int $id, \App\Services\Evaluations\ApprovalService $service): void
    {
        $evaluation = EvaluationV2::findOrFail($id);
        $this->authorize('cancelDecision', $evaluation);

        $service->cancelDecision($evaluation, auth()->user());

        session()->flash('success', "Keputusan evaluasi {$evaluation->application_id} an. {$evaluation->customer?->name} berhasil dibatalkan. Status dikembalikan ke Pending.");

        if ($this->previewEvaluationId === $id) {
            $this->closePreviewModal();
        }
    }

    public function render()
    {
        $this->authorize('viewAny', EvaluationV2::class);

        $query = $this->showTrash ? EvaluationV2::onlyTrashed() : EvaluationV2::query();
        $query->with(['customer', 'user', 'loans']);

        // Scope by 'view all data'
        if (!auth()->user()->can('view all data')) {
            $query->where('user_id', auth()->id());
        }

        // Scope filter (Kabag / Filter tabs)
        if (!$this->showTrash) {
            if ($this->scopeFilter === 'pending_approval') {
                $query->where('approval_status', 'pending');
            } elseif ($this->scopeFilter === 'mine') {
                $query->where('user_id', auth()->id());
            }
        }

        // Status filter
        if (!empty($this->statusFilter) && !$this->showTrash) {
            $query->where('approval_status', $this->statusFilter);
        }

        // AO filter (Kabag / Approver / Supervisor)
        if (!empty($this->aoFilter) && !$this->showTrash) {
            $query->where('user_id', $this->aoFilter);
        }

        // Search filter
        if (!empty($this->search)) {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('application_id', 'like', "%{$s}%")
                    ->orWhereHas('customer', function ($sub) use ($s) {
                        $sub->where('name', 'like', "%{$s}%")
                            ->orWhere('identity_number', 'like', "%{$s}%");
                    })
                    ->orWhereHas('user', function ($sub) use ($s) {
                        $sub->where('name', 'like', "%{$s}%")
                            ->orWhere('code', 'like', "%{$s}%");
                    });
            });
        }

        $evaluations = $query->orderBy('id', 'desc')->paginate($this->perPage);

        $canViewAll = auth()->user()->can('view all data');
        $baseCountQuery = $canViewAll ? EvaluationV2::query() : EvaluationV2::where('user_id', auth()->id());

        $counts = [
            'all' => (clone $baseCountQuery)->count(),
            'pending' => (clone $baseCountQuery)->where('approval_status', 'pending')->count(),
            'mine' => EvaluationV2::where('user_id', auth()->id())->count(),
        ];

        $decidingEvaluation = $this->decidingEvaluationId
            ? EvaluationV2::with(['customer', 'user', 'loans'])->find($this->decidingEvaluationId)
            : null;

        $previewEvaluation = $this->previewEvaluationId
            ? EvaluationV2::with(['customer', 'user', 'approvalUser', 'loans'])->find($this->previewEvaluationId)
            : null;

        $officers = collect();
        if (auth()->user()->can('approve evaluations') || auth()->user()->can('view all data')) {
            $officers = User::query()
                ->where(function ($q) {
                    $q->whereHas('roles', fn($r) => $r->whereIn('name', ['AO', 'Account Officer']))
                        ->orWhereHas('evaluationsV2');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'code']);

            if ($officers->isEmpty()) {
                $officers = User::permission('create evaluations')->orderBy('name')->get(['id', 'name', 'code']);
            }
        }

        return view('livewire.evaluations-v2.index', [
            'evaluations' => $evaluations,
            'stages' => EvaluationV2::STAGE_ORDER,
            'stageLabels' => EvaluationV2::STAGE_LABELS,
            'counts' => $counts,
            'officers' => $officers,
            'decidingEvaluation' => $decidingEvaluation,
            'previewEvaluation' => $previewEvaluation,
        ])->layout('layouts.dashboard', [
            'title' => 'Daftar Evaluasi Kredit (V2)',
        ]);
    }
}
