<?php

namespace App\Livewire\EvaluationsV2\Approvals;

use App\Models\EvaluationV2;
use App\Services\Evaluations\ApprovalService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class DecisionForm extends Component
{
    use AuthorizesRequests;

    public EvaluationV2 $evaluation;

    // Action mode: '' | 'approve' | 'reject' | 'return'
    public string $action = '';

    // Approval inputs
    public $approved_amount;
    public $approved_tenor;
    public $approved_interest_rate;
    public string $approval_note = '';

    // Rejection inputs
    public string $rejection_reason = '';

    // Return inputs (Kembalikan)
    public string $return_note = '';

    public function mount(EvaluationV2 $evaluation): void
    {
        $this->evaluation = $evaluation;
        $this->approved_amount = (float) $evaluation->loan_amount;
        $this->approved_tenor = (int) $evaluation->loan_term_months;
        $this->approved_interest_rate = (float) $evaluation->loan_interest_rate;
    }

    public function selectAction(string $act): void
    {
        $this->action = $act;
    }

    public function cancelAction(): void
    {
        $this->action = '';
    }

    public function submitApprove(ApprovalService $service)
    {
        $this->authorize('decide', $this->evaluation);

        $this->validate([
            'approved_amount' => 'required|numeric|min:1',
            'approved_tenor' => 'required|numeric|min:1',
            'approved_interest_rate' => 'required|numeric|min:0',
            'approval_note' => 'nullable|string',
        ]);

        $service->approve($this->evaluation, auth()->user(), [
            'approved_amount' => $this->approved_amount,
            'approved_tenor' => $this->approved_tenor,
            'approved_interest_rate' => $this->approved_interest_rate,
            'approval_note' => $this->approval_note,
        ]);

        session()->flash('success', 'Evaluasi pinjaman berhasil disetujui.');
        return redirect()->route('v2.evaluations.show', $this->evaluation);
    }

    public function submitReject(ApprovalService $service)
    {
        $this->authorize('decide', $this->evaluation);

        $this->validate([
            'approval_note' => 'required|string|min:3',
            'rejection_reason' => 'nullable|string',
        ]);

        $service->reject($this->evaluation, auth()->user(), [
            'approval_note' => $this->approval_note,
            'rejection_reason' => $this->rejection_reason,
        ]);

        session()->flash('success', 'Evaluasi pinjaman telah ditolak.');
        return redirect()->route('v2.evaluations.show', $this->evaluation);
    }

    public function submitReturn(ApprovalService $service)
    {
        $this->authorize('decide', $this->evaluation);

        $this->validate([
            'return_note' => 'required|string|min:5',
        ]);

        $service->returnToDraft($this->evaluation, auth()->user(), $this->return_note);

        session()->flash('success', 'Evaluasi telah dikembalikan ke draft untuk perbaikan AO.');
        return redirect()->route('v2.evaluations.show', $this->evaluation);
    }

    public function revokeDecision(ApprovalService $service)
    {
        $this->authorize('revokeDecision', $this->evaluation);

        $service->revokeDecision($this->evaluation, auth()->user());

        session()->flash('success', 'Keputusan berhasil dibatalkan dalam batas 24 jam. Evaluasi kembali ke status pending.');
        return redirect()->route('v2.evaluations.show', $this->evaluation);
    }

    public function cancelDecision(ApprovalService $service)
    {
        $this->authorize('cancelDecision', $this->evaluation);

        $service->cancelDecision($this->evaluation, auth()->user());

        session()->flash('success', 'Keputusan berhasil dibatalkan. Status evaluasi dikembalikan ke status Pending.');
        return redirect()->route('v2.evaluations.show', $this->evaluation);
    }

    public function render()
    {
        return view('livewire.evaluations-v2.approvals.decision-form', [
            'canDecide' => auth()->user()->can('decide', $this->evaluation),
            'canRevoke' => auth()->user()->can('revokeDecision', $this->evaluation),
            'canCancel' => auth()->user()->can('cancelDecision', $this->evaluation),
        ]);
    }
}
