<?php

namespace App\Livewire\EvaluationsV2\Approvals;

use App\Models\EvaluationV2;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class Pipeline extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $statusFilter = 'all';
    public string $search = '';

    public function mount(): void
    {
        if (auth()->user()->cannot('view evaluations')) {
            abort(403);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        $evaluations = EvaluationV2::with(['customer', 'user', 'approvalUser'])
            ->when($this->statusFilter !== 'all', fn($q) => $q->where('approval_status', $this->statusFilter))
            ->when($term, function ($query, $term) {
                $query->where(function ($q) use ($term) {
                    $q->where('application_id', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$term}%"));
                });
            })
            ->latest('id')
            ->paginate(15);

        $counts = [
            'all' => EvaluationV2::count(),
            'draft' => EvaluationV2::where('approval_status', 'draft')->count(),
            'pending' => EvaluationV2::where('approval_status', 'pending')->count(),
            'approved' => EvaluationV2::where('approval_status', 'approved')->count(),
            'rejected' => EvaluationV2::where('approval_status', 'rejected')->count(),
        ];

        return view('livewire.evaluations-v2.approvals.pipeline', [
            'evaluations' => $evaluations,
            'counts' => $counts,
        ])->layout('layouts.dashboard', [
            'title' => 'Pipeline Evaluasi Kredit V2',
        ]);
    }
}
