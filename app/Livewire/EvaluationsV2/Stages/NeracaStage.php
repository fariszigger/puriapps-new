<?php

namespace App\Livewire\EvaluationsV2\Stages;

use App\Http\Requests\EvaluationV2\SaveNeracaRequest;
use App\Models\EvaluationV2;
use App\Services\Evaluations\NeracaStageService;
use App\Services\LoanCalculatorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class NeracaStage extends Component
{
    use AuthorizesRequests;

    public EvaluationV2 $evaluation;
    public bool $isReadOnly = false;

    // Aktiva Lancar
    public $kas_usaha = 0;
    public $piutang_usaha = 0;
    public $persediaan = 0;

    // Aset Lainnya
    public $gold_before = 0;
    public $gold_after = 0;
    public $receivables_before = 0;
    public $receivables_after = 0;
    public $other_assets_before = 0;
    public $other_assets_after = 0;

    // Custom Assets (Aktiva Tetap / Inventaris)
    public array $custom_assets = [];

    // Other Assets (Aset / Aktiva Lainnya)
    public array $other_assets = [];

    // Kewajiban / Pasiva
    public $liab_third_party_before = 0;
    public $liab_third_party_after = 0;
    public $liab_bpr_before = 0;
    public $liab_bpr_after = 0;
    public $liab_other_before = 0;
    public $liab_other_after = 0;
    public $kewajiban_lancar = 0;
    public $kewajiban_jangka_panjang = 0;

    // Modal / Ekuitas
    public $equity_own_before = 0;
    public $equity_own_after = 0;
    public $profit_current_before = 0;
    public $profit_current_after = 0;
    public $profit_past_before = 0;
    public $profit_past_after = 0;
    public $modal_usaha = null;

    public function mount(EvaluationV2 $evaluation, bool $isReadOnly = false): void
    {
        $this->evaluation = $evaluation->load(['balanceSheet', 'customAssets', 'cashflow', 'loans']);
        $this->isReadOnly = $isReadOnly;

        $bs = $this->evaluation->balanceSheet;

        if ($bs) {
            $this->kas_usaha = (float) $bs->kas_usaha;
            $this->piutang_usaha = (float) $bs->piutang_usaha;
            $this->persediaan = (float) $bs->persediaan;

            $this->gold_before = (float) $bs->gold_before;
            $this->gold_after = (float) $bs->gold_after;
            $this->receivables_before = (float) $bs->receivables_before;
            $this->receivables_after = (float) $bs->receivables_after;
            $this->other_assets_before = (float) $bs->other_assets_before;
            $this->other_assets_after = (float) $bs->other_assets_after;

            $this->liab_third_party_before = (float) $bs->liab_third_party_before;
            $this->liab_third_party_after = (float) $bs->liab_third_party_after;
            $this->liab_bpr_before = (float) $bs->liab_bpr_before;
            $this->liab_bpr_after = (float) $bs->liab_bpr_after;
            $this->liab_other_before = (float) $bs->liab_other_before;
            $this->liab_other_after = (float) $bs->liab_other_after;
            $this->kewajiban_lancar = (float) $bs->kewajiban_lancar;
            $this->kewajiban_jangka_panjang = (float) $bs->kewajiban_jangka_panjang;

            $this->equity_own_before = (float) $bs->equity_own_before;
            $this->equity_own_after = (float) $bs->equity_own_after;
            $this->profit_current_before = (float) $bs->profit_current_before;
            $this->profit_current_after = (float) $bs->profit_current_after;
            $this->profit_past_before = (float) $bs->profit_past_before;
            $this->profit_past_after = (float) $bs->profit_past_after;
            $this->modal_usaha = $bs->modal_usaha;
        } else {
            // Default profit from Cashflow if available
            $cf = $this->evaluation->cashflow;
            if ($cf) {
                $isMusiman = $this->evaluation->isMusiman();
                $tenor = (int) ($this->evaluation->loan_term_months ?? 1);
                $tenorDivisor = $tenor > 0 ? $tenor : 1;
                $bizInBefore = (float) $cf->cash_in_business_before;
                $bizInAfter = (float) $cf->cash_in_business_after;
                if ($isMusiman && $bizInBefore == 0 && (float) ($cf->cash_in_seasonal_before ?? 0) > 0) {
                    $bizInBefore = (float) round((float) $cf->cash_in_seasonal_before / $tenorDivisor);
                }
                if ($isMusiman && $bizInAfter == 0 && (float) ($cf->cash_in_seasonal_after ?? 0) > 0) {
                    $bizInAfter = (float) round((float) $cf->cash_in_seasonal_after / $tenorDivisor);
                }
                $this->profit_current_before = (float) ($bizInBefore - $cf->biz_total_before);
                $this->profit_current_after = (float) ($bizInAfter - $cf->biz_total_after);
            }
        }

        // Custom assets (Aktiva Tetap)
        $existingCustomAssets = $this->evaluation->customAssets;
        if ($existingCustomAssets->count() > 0) {
            $this->custom_assets = $existingCustomAssets->map(fn($ca) => [
                'name' => $ca->name,
                'type' => $ca->type,
                'estimated_price' => (float) $ca->estimated_price,
            ])->toArray();
        } else {
            $this->custom_assets = [
                ['name' => '', 'type' => 'Properti', 'estimated_price' => ''],
            ];
        }

        // Other assets (Aset / Aktiva Lainnya)
        $existingOtherAssets = $bs?->other_assets_details;
        if (!empty($existingOtherAssets) && is_array($existingOtherAssets) && count($existingOtherAssets) > 0) {
            $this->other_assets = array_values(array_map(fn($oa) => [
                'name' => (string) ($oa['name'] ?? ''),
                'type' => (string) ($oa['type'] ?? 'Logam Mulia'),
                'estimated_price' => (float) ($oa['estimated_price'] ?? 0),
            ], $existingOtherAssets));
        } elseif ($bs && ((float)$bs->gold_before > 0 || (float)$bs->receivables_before > 0 || (float)$bs->other_assets_before > 0)) {
            $this->other_assets = [];
            if ((float)$bs->gold_before > 0) {
                $this->other_assets[] = [
                    'name' => 'Logam Mulia / Emas',
                    'type' => 'Logam Mulia',
                    'estimated_price' => (float) $bs->gold_before,
                ];
            }
            if ((float)$bs->receivables_before > 0) {
                $this->other_assets[] = [
                    'name' => 'Piutang Lainnya',
                    'type' => 'Piutang',
                    'estimated_price' => (float) $bs->receivables_before,
                ];
            }
            if ((float)$bs->other_assets_before > 0) {
                $this->other_assets[] = [
                    'name' => 'Aset Lain-lain',
                    'type' => 'Lainnya',
                    'estimated_price' => (float) $bs->other_assets_before,
                ];
            }
        } else {
            $this->other_assets = [
                ['name' => '', 'type' => 'Logam Mulia', 'estimated_price' => ''],
            ];
        }
    }

    public function addCustomAsset(): void
    {
        if ($this->isReadOnly) return;
        $this->custom_assets[] = ['name' => '', 'type' => 'Properti', 'estimated_price' => ''];
    }

    public function removeCustomAsset(int $index): void
    {
        if ($this->isReadOnly) return;
        unset($this->custom_assets[$index]);
        $this->custom_assets = array_values($this->custom_assets);
    }

    public function addOtherAsset(): void
    {
        if ($this->isReadOnly) return;
        $this->other_assets[] = ['name' => '', 'type' => 'Logam Mulia', 'estimated_price' => ''];
    }

    public function removeOtherAsset(int $index): void
    {
        if ($this->isReadOnly) return;
        unset($this->other_assets[$index]);
        $this->other_assets = array_values($this->other_assets);
        if (empty($this->other_assets)) {
            $this->other_assets = [
                ['name' => '', 'type' => 'Logam Mulia', 'estimated_price' => ''],
            ];
        }
    }

    public function getCalculationsProperty(): array
    {
        $calculator = app(LoanCalculatorService::class);

        // 1. Current Assets
        $totalAktivaLancar = (float)$this->kas_usaha + (float)$this->piutang_usaha + (float)$this->persediaan;

        // 2. Fixed & Custom Assets
        $totalCustomAssets = 0;
        foreach ($this->custom_assets as $ca) {
            $totalCustomAssets += (float) ($ca['estimated_price'] ?? 0);
        }

        // 3. Other Assets (Aset / Aktiva Lainnya)
        $totalOtherAssets = 0;
        foreach ($this->other_assets as $oa) {
            $totalOtherAssets += (float) ($oa['estimated_price'] ?? 0);
        }

        // Total Assets
        $totalAssets = $totalAktivaLancar + $totalCustomAssets + $totalOtherAssets;

        // 4. Liabilities
        $totalExternalLoans = (float) $this->evaluation->loans()->sum('outstanding_balance');
        $totalKewajibanLancar = $totalExternalLoans + (float)$this->kewajiban_lancar;
        $totalKewajiban = $totalKewajibanLancar + (float)$this->kewajiban_jangka_panjang;

        // 5. Profit & Equity
        $cf = $this->evaluation->cashflow;
        if ($cf) {
            $isMusiman = $this->evaluation->isMusiman();
            $tenor = (int) ($this->evaluation->loan_term_months ?? 1);
            $tenorDivisor = $tenor > 0 ? $tenor : 1;
            $bizInBefore = (float) $cf->cash_in_business_before;
            if ($isMusiman && $bizInBefore == 0 && (float) ($cf->cash_in_seasonal_before ?? 0) > 0) {
                $bizInBefore = (float) round((float) $cf->cash_in_seasonal_before / $tenorDivisor);
            }
            $labaBerjalan = (float) ($bizInBefore - (float) $cf->biz_total_before);
        } else {
            $labaBerjalan = (float) $this->profit_current_before;
        }

        $modalUsahaCalc = $totalAssets - ($totalKewajiban + $labaBerjalan);
        $modalUsaha = ($this->modal_usaha !== null && (float)$this->modal_usaha > 0 && empty($modalUsahaCalc))
            ? (float) $this->modal_usaha
            : $modalUsahaCalc;

        // 6. Ratios
        $dar = $calculator->calculateDar($totalExternalLoans, $totalAssets);
        $der = $calculator->calculateDer($totalExternalLoans, $modalUsaha);

        return [
            'totalAktivaLancar' => $totalAktivaLancar,
            'totalCustomAssets' => $totalCustomAssets,
            'totalOtherAssets' => $totalOtherAssets,
            'totalAssets' => $totalAssets,
            'totalExternalLoans' => $totalExternalLoans,
            'totalKewajibanLancar' => $totalKewajibanLancar,
            'totalKewajiban' => $totalKewajiban,
            'labaBerjalan' => $labaBerjalan,
            'modalUsaha' => $modalUsaha,
            'dar' => $dar,
            'der' => $der,
        ];
    }

    public function save(NeracaStageService $service): void
    {
        $this->performSave($service, markCompleted: true);
        $this->dispatch('stage-saved', stage: 'neraca');
        session()->flash('message', 'Tahap Posisi Keuangan / Neraca berhasil disimpan.');
    }

    public function autoSave(string $targetStage, NeracaStageService $service): void
    {
        if (!$this->isReadOnly) {
            try {
                $this->performSave($service, markCompleted: false);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('NeracaStage autoSave error: ' . $e->getMessage());
            }
        }
        $this->dispatch('stage-switched', targetStage: $targetStage);
    }

    protected function performSave(NeracaStageService $service, bool $markCompleted = true): void
    {
        $this->authorize('update', $this->evaluation);

        if (!$this->evaluation->isWirausaha()) {
            return;
        }

        $rules = (new SaveNeracaRequest())->rules();
        $validated = $this->validate($rules);

        $validated['custom_assets'] = $this->custom_assets;
        $validated['other_assets'] = $this->other_assets;
        $validated['liab_third_party_before'] = 0;
        $validated['liab_bpr_before'] = 0;
        $validated['liab_other_before'] = 0;

        $service->save($this->evaluation, $validated, markCompleted: $markCompleted);
    }

    public function render()
    {
        if (!$this->evaluation->isWirausaha()) {
            return <<<'HTML'
            <div class="bg-amber-50 p-6 rounded-xl border border-amber-200 text-amber-800 text-sm">
                Tahap Neraca (Posisi Keuangan) tidak berlaku untuk nasabah non-wirausaha.
            </div>
            HTML;
        }

        return view('livewire.evaluations-v2.stages.neraca-stage', [
            'calc' => $this->calculations,
        ]);
    }
}
