<?php

namespace App\Livewire\EvaluationsV2\Stages;

use App\Http\Requests\EvaluationV2\StoreLoanRequest;
use App\Http\Requests\EvaluationV2\UpdateLoanRequest;
use App\Models\EvaluationV2;
use App\Models\EvaluationV2Loan;
use App\Services\Evaluations\SlikJsonImportService;
use App\Services\Evaluations\SlikStageService;
use App\Services\SlikCalculatorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class SlikStage extends Component
{
    use AuthorizesRequests;

    public EvaluationV2 $evaluation;
    public bool $isReadOnly = false;

    // Inline form state
    public bool $showForm = false;
    public ?int $editingLoanId = null;

    // Import modal state
    public bool $showImportModal = false;
    public string $importJsonText = '';

    // Form fields
    public string $bank_name = '';
    public $original_amount = 0;
    public $outstanding_balance = 0;
    public string $collectibility = 'Lancar';
    public $interest_rate = 0;
    public string $interest_method = 'Flat';
    public ?int $term_months = 0;
    public ?string $realization_date = null;
    public ?string $maturity_date = null;
    public $installment_amount = 0;
    public bool $is_verified = true;
    public bool $isInstallmentManuallyEdited = false;

    // Calculated hint
    public float $installmentHint = 0.0;

    public function mount(EvaluationV2 $evaluation, bool $isReadOnly = false): void
    {
        $this->evaluation = $evaluation->load('loans');
        $this->isReadOnly = $isReadOnly;
    }

    public function updated($propertyName): void
    {
        if (in_array($propertyName, ['realization_date', 'maturity_date'])) {
            $this->updateTermFromDates();
        }

        if (in_array($propertyName, ['original_amount', 'outstanding_balance', 'interest_rate', 'term_months', 'interest_method'])) {
            $this->calculateHint();
        }

        if ($propertyName === 'installment_amount') {
            $val = (float) str_replace(['.', ','], '', (string) $this->installment_amount);
            if ($val > 0 && abs($val - $this->installmentHint) > 0.01) {
                $this->isInstallmentManuallyEdited = true;
            } elseif ($val <= 0) {
                $this->isInstallmentManuallyEdited = false;
                if ($this->installmentHint > 0) {
                    $this->installment_amount = $this->installmentHint;
                }
            }
        }
    }

    public function updateTermFromDates(): void
    {
        if (!empty($this->realization_date) && !empty($this->maturity_date)) {
            $calc = app(SlikCalculatorService::class);
            $diff = $calc->calculateTenorMonths($this->realization_date, $this->maturity_date);
            if ($diff !== null && $diff >= 0) {
                $this->term_months = $diff;
                $this->calculateHint();
            }
        }
    }

    public function calculateHint(): void
    {
        $orig = (float) str_replace(['.', ','], '', (string) $this->original_amount);
        $bal = (float) str_replace(['.', ','], '', (string) $this->outstanding_balance);
        $rate = (float) str_replace(',', '.', (string) $this->interest_rate);
        $term = (int) $this->term_months;

        if ($orig > 0 && $term > 0) {
            $calc = app(SlikCalculatorService::class);
            $this->installmentHint = $calc->calculateInstallment($orig, $bal, $rate, $term, $this->interest_method ?: 'Flat');

            // If officer hasn't entered a manual value or value is 0/empty, auto-populate with the calculated result
            if (!$this->isInstallmentManuallyEdited || empty($this->installment_amount) || (float) str_replace(['.', ','], '', (string) $this->installment_amount) <= 0) {
                $this->installment_amount = $this->installmentHint;
            }
        } else {
            $this->installmentHint = 0.0;
            if (!$this->isInstallmentManuallyEdited) {
                $this->installment_amount = 0;
            }
        }
    }

    public function useHint(): void
    {
        $this->installment_amount = $this->installmentHint;
        $this->isInstallmentManuallyEdited = false;
    }

    public function resetLoanForm(): void
    {
        $this->bank_name = '';
        $this->original_amount = 0;
        $this->outstanding_balance = 0;
        $this->collectibility = 'Lancar';
        $this->interest_rate = 0;
        $this->interest_method = 'Flat';
        $this->term_months = 0;
        $this->realization_date = null;
        $this->maturity_date = null;
        $this->installment_amount = 0;
        $this->is_verified = true;
        $this->installmentHint = 0.0;
        $this->isInstallmentManuallyEdited = false;
        $this->editingLoanId = null;
        $this->showForm = false;
        $this->resetValidation();
    }

    public function openCreateForm(): void
    {
        $this->resetLoanForm();
        $this->showForm = true;
    }

    public function editLoan(int $id): void
    {
        $loan = $this->evaluation->loans()->findOrFail($id);
        $this->editingLoanId = $loan->id;
        $this->bank_name = $loan->bank_name;
        $this->original_amount = $loan->original_amount;
        $this->outstanding_balance = $loan->outstanding_balance;
        $this->collectibility = $loan->collectibility;
        $this->interest_rate = $loan->interest_rate;
        $this->interest_method = $loan->interest_method ?? 'Flat';
        $this->term_months = $loan->term_months ?? 0;
        $this->realization_date = $loan->realization_date?->format('Y-m-d');
        $this->maturity_date = $loan->maturity_date?->format('Y-m-d');
        $this->installment_amount = $loan->installment_amount;
        $this->is_verified = (bool) $loan->is_verified;
        $this->isInstallmentManuallyEdited = ($loan->installment_amount > 0);
        $this->calculateHint();
        $this->showForm = true;
    }

    public function saveLoan(): void
    {
        $this->authorize('update', $this->evaluation);

        // If installment is 0 or empty, use the calculated hint
        $installment = (float) str_replace(['.', ','], '', (string) $this->installment_amount);
        if ($installment <= 0) {
            $this->calculateHint();
            $installment = $this->installmentHint;
        }

        $payload = [
            'bank_name' => $this->bank_name,
            'original_amount' => (float) str_replace(['.', ','], '', (string) $this->original_amount),
            'outstanding_balance' => (float) str_replace(['.', ','], '', (string) $this->outstanding_balance),
            'collectibility' => $this->collectibility,
            'interest_rate' => (float) str_replace(',', '.', (string) $this->interest_rate),
            'interest_method' => $this->interest_method ?: 'Flat',
            'term_months' => $this->term_months ? (int) $this->term_months : 0,
            'realization_date' => $this->realization_date ?: null,
            'maturity_date' => $this->maturity_date ?: null,
            'installment_amount' => $installment,
            'is_verified' => $this->is_verified,
        ];

        $service = app(SlikStageService::class);

        if ($this->editingLoanId) {
            $rules = (new UpdateLoanRequest)->rules();
            $validated = validator($payload, $rules)->validate();
            $loan = $this->evaluation->loans()->findOrFail($this->editingLoanId);
            $service->updateLoan($loan, $validated);
            session()->flash('slik_success', "Data pinjaman {$loan->bank_name} berhasil diperbarui.");
        } else {
            $rules = (new StoreLoanRequest)->rules();
            $validated = validator($payload, $rules)->validate();
            $loan = $service->storeLoan($this->evaluation, $validated);
            session()->flash('slik_success', "Pinjaman {$loan->bank_name} berhasil ditambahkan.");
        }

        $this->evaluation->refresh();
        $this->resetLoanForm();
    }

    public function verifyLoan(int $id): void
    {
        $this->authorize('update', $this->evaluation);

        $loan = $this->evaluation->loans()->findOrFail($id);
        app(SlikStageService::class)->verifyLoan($loan);
        $this->evaluation->refresh();
        session()->flash('slik_success', "Pinjaman {$loan->bank_name} telah diverifikasi.");
    }

    public function deleteLoan(int $id): void
    {
        $this->authorize('update', $this->evaluation);

        $loan = $this->evaluation->loans()->findOrFail($id);
        $bank = $loan->bank_name;
        app(SlikStageService::class)->destroyLoan($loan);
        if ($this->editingLoanId === $id) {
            $this->resetLoanForm();
        }
        $this->evaluation->refresh();
        session()->flash('slik_success', "Pinjaman {$bank} berhasil dihapus.");
        $this->dispatch('swal:modal', [
            'icon' => 'success',
            'title' => 'Berhasil Dihapus',
            'text' => "Data pinjaman {$bank} berhasil dihapus.",
        ]);
    }

    public function completeStage(): void
    {
        $this->authorize('update', $this->evaluation);

        try {
            $service = app(SlikStageService::class);
            $result = $service->complete($this->evaluation);

            $this->evaluation = $result->evaluation;
            session()->flash('stage_success', 'Tahap SLIK berhasil diselesaikan.');
            $this->dispatch('stage-saved', stage: 'slik');
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
        }
    }

    public function autoSave(string $targetStage): void
    {
        $this->dispatch('stage-switched', targetStage: $targetStage);
    }

    public function openImportModal(): void
    {
        $this->showImportModal = true;
        $this->importJsonText = '';
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->importJsonText = '';
    }

    public function importSlikContent(string $rawContent): void
    {
        $this->authorize('update', $this->evaluation);

        $service = app(SlikJsonImportService::class);
        $result = $service->parseJson($rawContent);

        if (!$result['success']) {
            $this->dispatch('swal:modal', [
                'icon' => 'error',
                'title' => 'Gagal Membaca File SLIK',
                'text' => $result['error'] ?? 'Format file SLIK tidak valid.',
            ]);
            return;
        }

        if (empty($result['active_loans'])) {
            $total = $result['total_facilities'];
            $this->dispatch('swal:modal', [
                'icon' => 'info',
                'title' => 'Tidak Ada Pinjaman Aktif',
                'text' => "Ditemukan {$total} fasilitas dalam file SLIK, namun seluruhnya memiliki Baki Debet Rp 0 (lunas/selesai) sehingga diabaikan.",
            ]);
            $this->closeImportModal();
            return;
        }

        $stageService = app(SlikStageService::class);
        $savedCount = 0;

        foreach ($result['active_loans'] as $loanData) {
            $stageService->storeLoan($this->evaluation, $loanData);
            $savedCount++;
        }

        $this->evaluation->refresh();
        $this->closeImportModal();

        $ignoredMsg = $result['ignored_zero_baki_debet'] > 0
            ? " ({$result['ignored_zero_baki_debet']} fasilitas dengan baki debet 0 diabaikan)"
            : '';

        session()->flash('slik_success', "Berhasil menambahkan {$savedCount} pinjaman aktif dari file SLIK{$ignoredMsg}.");

        $this->dispatch('swal:modal', [
            'icon' => 'success',
            'title' => 'Import SLIK Berhasil',
            'text' => "Berhasil memasukkan {$savedCount} pinjaman aktif ke dalam evaluasi{$ignoredMsg}.",
        ]);
    }

    public function importFromText(): void
    {
        if (trim($this->importJsonText) === '') {
            $this->dispatch('swal:modal', [
                'icon' => 'warning',
                'title' => 'Teks Kosong',
                'text' => 'Silakan tempel teks JSON SLIK terlebih dahulu.',
            ]);
            return;
        }

        $this->importSlikContent($this->importJsonText);
    }

    public function render()
    {
        return view('livewire.evaluations-v2.stages.slik-stage', [
            'loans' => $this->evaluation->loans()->latest()->get(),
        ]);
    }
}
