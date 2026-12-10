<?php

namespace App\Livewire\EvaluationsV2\Approvals;

use App\Models\EvaluationV2;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class Queue extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $search = '';

    public function mount(): void
    {
        if (auth()->user()->cannot('approve evaluations')) {
            abort(403, 'Akses terbatas untuk Komite Kredit / Supervisor.');
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        $evaluations = EvaluationV2::with(['customer', 'user', 'collaterals'])
            ->where('approval_status', 'pending')
            ->when($term, function ($query, $term) {
                $query->where(function ($q) use ($term) {
                    $q->where('application_id', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$term}%"));
                });
            })
            ->latest('submitted_at')
            ->paginate(15);

        return view('livewire.evaluations-v2.approvals.queue', [
            'evaluations' => $evaluations,
        ])->layout('layouts.dashboard', [
            'title' => 'Antrian Persetujuan Evaluasi (Approval Queue)',
        ]);
    }
}
