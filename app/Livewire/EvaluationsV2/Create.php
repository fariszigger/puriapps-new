<?php

namespace App\Livewire\EvaluationsV2;

use App\Models\Customer;
use App\Models\EvaluationV2;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class Create extends Component
{
    use AuthorizesRequests;

    public ?int $customer_id = null;
    public ?int $user_id = null;
    public string $evaluation_date = '';
    public string $office_branch = 'Kantor Pusat';

    // Customer search
    public string $customerSearch = '';

    public function mount(): void
    {
        $this->authorize('create', EvaluationV2::class);

        $this->evaluation_date = now()->format('Y-m-d');

        // Automatically bind AO and branch to the logged-in user if AO or present
        $user = auth()->user();
        if ($user) {
            $this->user_id = $user->id;
            if ($user->office_branch) {
                $this->office_branch = $user->office_branch;
            }
        }
    }

    public function selectCustomer(int $id): void
    {
        $this->customer_id = $id;
    }

    public function createEvaluation()
    {
        $this->authorize('create', EvaluationV2::class);

        $this->validate([
            'customer_id' => 'required|exists:customers,id',
            'user_id' => 'required|exists:users,id',
            'evaluation_date' => 'required|date',
            'office_branch' => 'required|string',
        ]);

        $appId = 'BPRPURI/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3)));

        $evaluation = EvaluationV2::create([
            'customer_id' => $this->customer_id,
            'user_id' => $this->user_id,
            'application_id' => $appId,
            'office_branch' => $this->office_branch,
            'evaluation_date' => $this->evaluation_date,
            'approval_status' => 'draft',
            'loan_type' => 'Pinjaman Angsuran',
            'loan_scheme' => 'Modal Kerja',
            'loan_amount' => 0,
            'loan_term_months' => 0,
            'loan_interest_rate' => 0,
            'customer_type' => 'Perorangan',
            'customer_status' => 'Nasabah Baru',
            'stage_completed_at' => null,
            'stage_warnings' => null,
            'stage_summaries' => null,
        ]);

        session()->flash('success', "Draft evaluasi {$evaluation->application_id} berhasil dibuat.");

        return redirect()->route('v2.evaluations.show', $evaluation);
    }

    public function render()
    {
        $this->authorize('create', EvaluationV2::class);

        $customerQuery = Customer::query();
        if (!empty($this->customerSearch)) {
            $s = $this->customerSearch;
            $customerQuery->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('identity_number', 'like', "%{$s}%")
                    ->orWhere('phone_number', 'like', "%{$s}%");
            });
        }
        $customers = $customerQuery->orderBy('name')->limit(20)->get();

        // Account Officers list
        $aoUsers = User::role('AO')->orderBy('name')->get();
        if ($aoUsers->isEmpty()) {
            $aoUsers = User::permission('create evaluations')->orderBy('name')->get();
        }

        $selectedCustomer = $this->customer_id ? Customer::find($this->customer_id) : null;

        $availableBranches = ['Kantor Pusat', 'Kantor Cabang', 'Kantor Kas Mojosari'];

        return view('livewire.evaluations-v2.create', [
            'customers' => $customers,
            'aoUsers' => $aoUsers,
            'selectedCustomer' => $selectedCustomer,
            'availableBranches' => $availableBranches,
        ])->layout('layouts.dashboard', [
            'title' => 'Buat Evaluasi Kredit Baru',
        ]);
    }
}
