<?php

namespace App\Livewire\EvaluationsV2\Stages;

use App\Http\Requests\EvaluationV2\SaveScoringRequest;
use App\Models\EvaluationV2;
use App\Services\CreditScoringService;
use App\Services\Evaluations\ScoringStageService;
use App\Services\Scoring\AutoAnswerResolver;
use App\Services\Scoring\ScenarioScoringService;
use App\Services\Scoring\ScoringProfileResolver;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class ScoringStage extends Component
{
    use AuthorizesRequests;

    public EvaluationV2 $evaluation;
    public bool $isReadOnly = false;

    // V2 Dynamic 500-Point 5C Answers and State
    public array $scenarioProfile = [];
    public array $answers = [];
    public array $notes = [
        'character' => null,
        'capacity' => null,
        'capital' => null,
        'condition' => null,
        'collateral' => null,
    ];
    public array $autoScoreMetrics = [];
    public array $autoStates = [];
    public array $references = [];
    public array $attestations = [
        'dhn_clear' => false,
        'no_active_litigation' => false,
        'no_fraud_trace' => false,
        'checked_at' => null,
    ];

    // Legacy fields for backward compatibility with existing tests and services
    public $char_credit_bureau = 0;
    public $char_info_consistency = 0;
    public $char_relationship = 0;
    public $char_stability = 0;
    public $char_reputation = 0;
    public ?string $character_notes = null;

    public $cap_rpc = 0;
    public $cap_lama_usaha = 0;
    public $cap_usia = 0;
    public $cap_pengelolaan = 0;
    public ?string $capacity_notes = null;

    public $capital_dar = 0;
    public $capital_der = 0;
    public ?string $capital_notes = null;

    public $cond_lokasi = 0;
    public $cond_profit = 0;
    public $cond_dscr = 0;
    public ?string $condition_notes = null;

    public $col_kepemilikan = 0;
    public $col_peruntukan = 0;
    public $col_lebar_jalan = 0;
    public $col_coverage = 0;
    public $col_marketable = 0;
    public ?string $collateral_notes = null;

    public array $linkedFields = [
        'char_credit_bureau',
        'char_relationship',
        'cap_rpc',
        'cap_lama_usaha',
        'cap_usia',
        'capital_dar',
        'capital_der',
        'cond_lokasi',
        'cond_profit',
        'cond_dscr',
        'col_kepemilikan',
        'col_peruntukan',
        'col_lebar_jalan',
        'col_coverage',
    ];

    public string $profileType = 'wirausaha';
    public string $profileLabel = '';
    public array $monitoringInfo = [];

    public function isLinked(string $field): bool
    {
        return in_array($field, $this->linkedFields, true);
    }

    public function mount(EvaluationV2 $evaluation, bool $isReadOnly = false): void
    {
        $this->evaluation = $evaluation->load(['scores', 'cashflow', 'balanceSheet', 'loans', 'collaterals', 'customer']);
        $this->isReadOnly = $isReadOnly;
        $this->profileType = $this->evaluation->getScoringProfileType();
        $this->profileLabel = $this->evaluation->getScoringProfileLabel();
        $this->monitoringInfo = $this->evaluation->getMonitoringDistanceInfo();

        // 1. Initialize references & attestations from evaluation
        $savedRefs = $this->evaluation->scoring_references ?? [];
        $this->references = [
            0 => array_merge(['name' => '', 'relation' => 'Supplier / Pelanggan', 'contact' => '', 'checked_at' => now()->toDateString()], $savedRefs[0] ?? []),
            1 => array_merge(['name' => '', 'relation' => 'Tetangga / RT / Tokoh', 'contact' => '', 'checked_at' => now()->toDateString()], $savedRefs[1] ?? []),
        ];
        $this->attestations = array_merge([
            'dhn_clear' => false,
            'no_active_litigation' => false,
            'no_fraud_trace' => false,
            'checked_at' => now()->toDateString(),
        ], $this->evaluation->scoring_attestations ?? []);

        // 2. Resolve 5C Profile & Auto-Answers
        $this->scenarioProfile = app(ScoringProfileResolver::class)->resolve($this->evaluation);
        $autoData = app(AutoAnswerResolver::class)->resolve($this->evaluation, $this->scenarioProfile);
        $this->autoScoreMetrics = $autoData['metrics'];
        $this->autoStates = $autoData['states'] ?? [];

        // 3. Compute legacy auto-scores for backward compatibility
        $autoScores = $this->computeAutoScores();

        // Populate legacy linked fields
        foreach ($this->linkedFields as $field) {
            if ($autoScores[$field] > 0) {
                $this->$field = $autoScores[$field];
            } elseif ($this->evaluation->$field !== null && (int) $this->evaluation->$field > 0) {
                $this->$field = (int) $this->evaluation->$field;
            } else {
                $this->$field = 0;
            }
        }

        // Manual legacy fields
        $manualFields = ['char_info_consistency', 'char_stability', 'char_reputation', 'cap_pengelolaan', 'col_marketable'];
        foreach ($manualFields as $field) {
            $this->$field = (int) ($this->evaluation->$field ?? 0);
        }

        // Notes from scores table if any
        $scoreNotes = $this->evaluation->scores->pluck('notes', 'component')->toArray();
        $this->notes = array_merge([
            'character' => null,
            'capacity' => null,
            'capital' => null,
            'condition' => null,
            'collateral' => null,
        ], $scoreNotes);

        $this->character_notes = $this->notes['character'];
        $this->capacity_notes = $this->notes['capacity'];
        $this->capital_notes = $this->notes['capital'];
        $this->condition_notes = $this->notes['condition'];
        $this->collateral_notes = $this->notes['collateral'];

        // 4. Populate dynamic V2 answers (auto-locked parameters strictly use autoScore)
        $savedAnswers = $this->evaluation->scoring_answers ?? [];
        $questionsConfig = config('scoring_v2.questions', []);

        $manualFallbacks = [
            'CH3' => $this->char_reputation,
            'CH4' => $this->char_stability,
        ];

        foreach ($questionsConfig as $code => $qConf) {
            $isAuto = (bool) ($qConf['is_auto'] ?? false);
            $autoScore = (int) ($autoData['scores'][$code] ?? 0);
            $savedScore = isset($savedAnswers[$code]) ? (int) $savedAnswers[$code] : 0;

            if ($isAuto) {
                $this->answers[$code] = $autoScore;
            } else {
                $this->answers[$code] = $savedScore > 0 ? $savedScore : (int) ($manualFallbacks[$code] ?? 0);
            }
        }

        // Ensure all active questions for the scenario exist in answers array
        foreach ($this->scenarioProfile['questions'] as $grp => $qList) {
            foreach ($qList as $qCode) {
                if (!isset($this->answers[$qCode])) {
                    $this->answers[$qCode] = $savedAnswers[$qCode] ?? $autoData['scores'][$qCode] ?? 0;
                }
            }
        }
    }

    public function updatedAnswers($value = null, ?string $key = null): void
    {
        // Enforce lock on auto-calculated parameters so they cannot be manually changed
        if ($key !== null) {
            $qConf = config("scoring_v2.questions.{$key}");
            if (!empty($qConf['is_auto'])) {
                $autoData = app(AutoAnswerResolver::class)->resolve($this->evaluation, $this->scenarioProfile);
                $this->answers[$key] = (int) ($autoData['scores'][$key] ?? 0);
            }
        }
        $this->syncLegacyFieldsFromAnswers();
    }

    public function updated($property): void
    {
        if (str_starts_with((string) $property, 'char_') || str_starts_with((string) $property, 'cap_') || str_starts_with((string) $property, 'cond_') || str_starts_with((string) $property, 'col_')) {
            $this->syncAnswersFromLegacyFields();
        }
    }

    public function syncAnswersFromLegacyFields(): void
    {
        if ((int) $this->char_credit_bureau > 0) $this->answers['CH1'] = (int) $this->char_credit_bureau;
        if ((int) $this->char_info_consistency > 0) $this->answers['CH2'] = (int) $this->char_info_consistency;
        if ((int) $this->char_relationship > 0) {
            $rel = (int) $this->char_relationship;
            $this->answers['CH3'] = $rel === 2 ? 5 : ($rel === 1 ? 3 : $rel);
        }
        if ((int) $this->char_stability > 0) $this->answers['CH4'] = (int) $this->char_stability;
        if ((int) $this->char_reputation > 0) $this->answers['CH5'] = (int) $this->char_reputation;

        if ((int) $this->cap_rpc > 0) $this->answers['CP1'] = (int) $this->cap_rpc;
        if ((int) $this->cap_usia > 0) $this->answers['CP2'] = (int) $this->cap_usia;
        if ((int) $this->cap_lama_usaha > 0) {
            $this->answers['WR1'] = (int) $this->cap_lama_usaha;
            $this->answers['KR1'] = (int) $this->cap_lama_usaha;
        }
        if ((int) $this->cap_pengelolaan > 0) {
            $this->answers['WR2'] = (int) $this->cap_pengelolaan;
            $this->answers['KR2'] = (int) $this->cap_pengelolaan;
        }

        if ((int) $this->cond_lokasi > 0) $this->answers['CO1'] = (int) $this->cond_lokasi;
        if ((int) $this->cond_profit > 0) $this->answers['CO2'] = (int) $this->cond_profit;

        if ((int) $this->col_coverage > 0) $this->answers['CL1'] = (int) $this->col_coverage;
        if ((int) $this->col_kepemilikan > 0) $this->answers['CL2'] = (int) $this->col_kepemilikan;
        if ((int) $this->col_marketable > 0) $this->answers['CL3'] = (int) $this->col_marketable;
        if ((int) $this->col_peruntukan > 0) $this->answers['SH2'] = (int) $this->col_peruntukan;
        if ((int) $this->col_lebar_jalan > 0) $this->answers['SH3'] = (int) $this->col_lebar_jalan;
    }

    protected function syncLegacyFieldsFromAnswers(): void
    {
        if (isset($this->answers['CH1'])) $this->char_credit_bureau = (int) $this->answers['CH1'];
        if (isset($this->answers['CH2'])) $this->char_info_consistency = (int) $this->answers['CH2'];
        if (isset($this->answers['CH3'])) {
            $ch3 = (int) $this->answers['CH3'];
            $this->char_relationship = $ch3 >= 4 ? 2 : ($ch3 > 0 ? 1 : 0);
        }
        if (isset($this->answers['CH4'])) $this->char_stability = (int) $this->answers['CH4'];
        if (isset($this->answers['CH5'])) $this->char_reputation = (int) $this->answers['CH5'];

        if (isset($this->answers['CP1'])) $this->cap_rpc = (int) $this->answers['CP1'];
        if (isset($this->answers['CP2'])) $this->cap_usia = (int) $this->answers['CP2'];
        if (isset($this->answers['WR1']) && (int) $this->answers['WR1'] > 0) $this->cap_lama_usaha = (int) $this->answers['WR1'];
        elseif (isset($this->answers['KR1']) && (int) $this->answers['KR1'] > 0) $this->cap_lama_usaha = (int) $this->answers['KR1'];

        if (isset($this->answers['WR2']) && (int) $this->answers['WR2'] > 0) $this->cap_pengelolaan = (int) $this->answers['WR2'];
        elseif (isset($this->answers['KR2']) && (int) $this->answers['KR2'] > 0) $this->cap_pengelolaan = (int) $this->answers['KR2'];

        if (isset($this->answers['CO1'])) $this->cond_lokasi = (int) $this->answers['CO1'];
        if (isset($this->answers['CO2'])) $this->cond_profit = (int) $this->answers['CO2'];

        if (isset($this->answers['CL1'])) $this->col_coverage = (int) $this->answers['CL1'];
        if (isset($this->answers['CL2'])) $this->col_kepemilikan = (int) $this->answers['CL2'];
        if (isset($this->answers['CL3'])) $this->col_marketable = (int) $this->answers['CL3'];

        if (isset($this->answers['SH2']) && (int) $this->answers['SH2'] > 0) $this->col_peruntukan = (int) $this->answers['SH2'];
        if (isset($this->answers['SH3']) && (int) $this->answers['SH3'] > 0) $this->col_lebar_jalan = (int) $this->answers['SH3'];
    }

    public function computeAutoScores(): array
    {
        $metrics = [];
        $profileType = $this->evaluation->getScoringProfileType();

        // 1. Worst collectibility from SLIK loans
        $hasSlikLoans = $this->evaluation->loans->isNotEmpty();
        $hasSlikSummary = isset($this->evaluation->stage_summaries['slik']['worst_collectibility']);

        if (!$hasSlikLoans && !$hasSlikSummary) {
            $charBureauScore = 0;
            $metrics['char_credit_bureau'] = 'SLIK Belum Terdata (Skor 0)';
        } else {
            $worstRank = 1;
            $hierarchy = [
                'macet' => 5,
                'diragukan' => 4,
                'kurang lancar' => 3,
                'kurang' => 3,
                'dpk' => 2,
                'perhatian khusus' => 2,
                'dalam perhatian' => 2,
                'lancar' => 1,
            ];
            foreach ($this->evaluation->loans as $loan) {
                $c = strtolower(trim((string) $loan->collectibility));
                $r = 1;
                foreach ($hierarchy as $needle => $rank) {
                    if (str_contains($c, $needle)) {
                        $r = $rank;
                        break;
                    }
                }
                if ($r > $worstRank) {
                    $worstRank = $r;
                }
            }
            if ($hasSlikSummary) {
                $c = strtolower(trim((string) $this->evaluation->stage_summaries['slik']['worst_collectibility']));
                $r = 1;
                foreach ($hierarchy as $needle => $rank) {
                    if (str_contains($c, $needle)) {
                        $r = $rank;
                        break;
                    }
                }
                if ($r > $worstRank) {
                    $worstRank = $r;
                }
            }

            $charBureauScore = match ($worstRank) {
                1 => 5,
                2 => 4,
                3 => 3,
                4 => 2,
                5 => 1,
                default => 5,
            };
            $colName = match ($worstRank) {
                1 => 'Kol 1 (Lancar)',
                2 => 'Kol 2 (DPK)',
                3 => 'Kol 3 (Kurang Lancar)',
                4 => 'Kol 4 (Diragukan)',
                5 => 'Kol 5 (Macet)',
                default => 'Kol 1 (Lancar)',
            };
            $metrics['char_credit_bureau'] = 'SLIK: ' . $colName;
        }

        // 2. Hubungan dengan Bank (Customer status)
        $charRelationshipScore = match (trim((string) $this->evaluation->customer_status)) {
            'Nasabah Lama' => 2,
            'Nasabah Baru' => 1,
            default => 0,
        };
        $metrics['char_relationship'] = empty($this->evaluation->customer_status)
            ? 'Status Debitur Belum Diisi (Skor 0)'
            : 'Status: ' . $this->evaluation->customer_status;

        // 3. Balance Sheet DAR
        $bs = $this->evaluation->balanceSheet;
        if ($this->evaluation->isKaryawan() && !$this->evaluation->isWirausaha()) {
            $capitalDarScore = 5;
            $metrics['capital_dar'] = 'Diabaikan (Karyawan)';
        } elseif (!$bs || $bs->dar === null) {
            $capitalDarScore = 0;
            $metrics['capital_dar'] = 'Neraca Belum Diisi (Skor 0)';
        } else {
            $dar = (float) $bs->dar;
            $capitalDarScore = match (true) {
                $dar <= 20 => 5,
                $dar <= 30 => 4,
                $dar <= 40 => 3,
                $dar <= 50 => 2,
                default => 1,
            };
            $metrics['capital_dar'] = 'DAR Neraca: ' . round($dar, 1) . '%';
        }

        // 4. Balance Sheet DER
        if ($this->evaluation->isKaryawan() && !$this->evaluation->isWirausaha()) {
            $capitalDerScore = 5;
            $metrics['capital_der'] = 'Diabaikan (Karyawan)';
        } elseif (!$bs || $bs->der === null) {
            $capitalDerScore = 0;
            $metrics['capital_der'] = 'Neraca Belum Diisi (Skor 0)';
        } else {
            $der = (float) $bs->der;
            $capitalDerScore = match (true) {
                $der <= 100 => 5,
                $der <= 150 => 4,
                $der <= 200 => 3,
                $der <= 250 => 2,
                default => 1,
            };
            $metrics['capital_der'] = 'DER Neraca: ' . round($der, 1) . '%';
        }

        // 5. Cashflow RPC (DSR)
        $cf = $this->evaluation->cashflow;
        if (!$cf || $cf->dsr === null) {
            $capRpcScore = 0;
            $metrics['cap_rpc'] = 'Arus Kas Belum Diisi (Skor 0)';
        } else {
            $dsr = (float) $cf->dsr;
            $capRpcScore = match (true) {
                $dsr <= 30 => 5,
                $dsr <= 50 => 4,
                $dsr <= 70 => 3,
                $dsr <= 80 => 2,
                default => 1,
            };
            $metrics['cap_rpc'] = 'DSR: ' . round($dsr, 1) . '%';
        }

        // 6. Condition - DSCR
        if (($cf && $cf->dsr > 0) || (isset($dsr) && $dsr > 0)) {
            $activeDsr = isset($dsr) && $dsr > 0 ? $dsr : (float) $cf->dsr;
            $dscrRatio = round(100.0 / $activeDsr, 2);
            $condDscrScore = match (true) {
                $dscrRatio > 1.5 => 5,
                $dscrRatio >= 1.2 => 4,
                $dscrRatio >= 1.0 => 3,
                $dscrRatio >= 0.8 => 2,
                default => 1,
            };
            $metrics['cond_dscr'] = 'DSCR: ' . $dscrRatio . 'x';
        } else {
            $condDscrScore = 0;
            $metrics['cond_dscr'] = 'DSCR Belum Diisi (Skor 0)';
        }

        // 7. Usia saat jatuh tempo
        $dob = $this->evaluation->customer?->dob;
        if ($dob) {
            $tenor = (int) ($this->evaluation->loan_term_months ?? 12);
            $maturityDate = now()->addMonths($tenor);
            $ageAtMaturity = (int) floor(Carbon::parse($dob)->diffInYears($maturityDate));
            $capUsiaScore = match (true) {
                $ageAtMaturity < 45 => 5,
                $ageAtMaturity <= 50 => 4,
                $ageAtMaturity <= 55 => 3,
                $ageAtMaturity <= 60 => 2,
                default => 1,
            };
            $metrics['cap_usia'] = 'Usia Jatuh Tempo: ' . $ageAtMaturity . ' th';
        } else {
            $capUsiaScore = 0;
            $metrics['cap_usia'] = 'Tanggal Lahir Belum Terdata (Skor 0)';
        }

        // 8. Lama Usaha / Masa Kerja
        $bizStartYear = (int) $this->evaluation->customer_entreprenuership_year;
        $bizYears = $bizStartYear > 1900 ? (now()->year - $bizStartYear) : 0;
        $cy = $this->evaluation->customer_company_years;
        preg_match('/\d+/', (string) $cy, $matches);
        $empYears = isset($matches[0]) ? (int) $matches[0] : 0;

        $capYears = match ($profileType) {
            'wirausaha' => $bizYears,
            'karyawan' => $empYears,
            default => max($bizYears, $empYears),
        };

        if ($capYears <= 0 && $bizStartYear <= 1900 && empty($cy)) {
            $capLamaUsahaScore = 0;
            $metrics['cap_lama_usaha'] = 'Belum Terdata (Skor 0)';
        } else {
            $capLamaUsahaScore = match (true) {
                $capYears > 5 => 5,
                $capYears >= 4 => 4,
                $capYears >= 3 => 3,
                $capYears >= 2 => 2,
                $capYears > 0 => 1,
                default => 0,
            };
            $metrics['cap_lama_usaha'] = $capYears . ' th';
        }

        // 9. Condition - Jarak GPS
        $monitoringInfo = $this->evaluation->getMonitoringDistanceInfo();
        $this->monitoringInfo = $monitoringInfo;
        $condLokasiScore = $monitoringInfo['score'];
        $metrics['cond_lokasi'] = $monitoringInfo['has_gps']
            ? 'Jarak GPS: ' . $monitoringInfo['distance'] . ' km (' . $monitoringInfo['label'] . ')'
            : $monitoringInfo['label'];

        // 10. Condition - Profit
        if ($profileType === 'wirausaha') {
            $omset = $cf ? (float) $cf->cash_in_business_before : 0;
            $hpp = $cf ? (float) $cf->biz_hpp_before : 0;
            if ($omset > 0) {
                $margin = round((($omset - $hpp) / $omset) * 100, 1);
                $condProfitScore = match (true) {
                    $margin > 30 => 5,
                    $margin >= 20 => 4,
                    $margin >= 10 => 3,
                    $margin >= 5 => 2,
                    default => 1,
                };
                $metrics['cond_profit'] = 'Margin Laba: ' . $margin . '%';
            } else {
                $condProfitScore = 0;
                $metrics['cond_profit'] = 'Omset Belum Terdata (Skor 0)';
            }
        } elseif ($profileType === 'campuran') {
            $salary = $cf ? (float) $cf->cash_in_salary_before : 0;
            $bizNet = $cf ? (float) $cf->cash_in_business_before : 0;
            if ($salary > 0 && $bizNet > 0) {
                $condProfitScore = 5;
                $metrics['cond_profit'] = 'Diversifikasi Kuat (Gaji + Usaha)';
            } elseif ($salary > 0 || $bizNet > 0) {
                $condProfitScore = 4;
                $metrics['cond_profit'] = 'Pendapatan Ganda';
            } else {
                $condProfitScore = 0;
                $metrics['cond_profit'] = 'Arus Kas Belum Terdata (Skor 0)';
            }
        } else {
            $empStatus = strtolower((string) ($this->evaluation->customer_employee_status ?? $this->evaluation->customer_employment_status ?? ''));
            if (empty($empStatus)) {
                $condProfitScore = 0;
                $metrics['cond_profit'] = 'Status Pekerjaan Belum Diisi (Skor 0)';
            } else {
                $condProfitScore = match (true) {
                    str_contains($empStatus, 'pns') || str_contains($empStatus, 'pensiun') => 5,
                    str_contains($empStatus, 'tni') || str_contains($empStatus, 'polri') => 4,
                    str_contains($empStatus, 'bumn') || str_contains($empStatus, 'bumd') => 4,
                    str_contains($empStatus, 'tetap') || str_contains($empStatus, 'swasta') => 3,
                    default => 2,
                };
                $metrics['cond_profit'] = 'Jaminan Gaji: ' . ($this->evaluation->customer_employee_status ?? 'Swasta');
            }
        }

        // 11. Collateral
        $loanAmount = (float) $this->evaluation->loan_amount;
        $hasCollaterals = $this->evaluation->collaterals->isNotEmpty();
        $totalBankValue = (float) $this->evaluation->collaterals->sum(fn($c) => $c->pivot->bank_value ?? $c->bank_value ?? 0);
        $coverage = ($hasCollaterals && $loanAmount > 0)
            ? round(($totalBankValue / $loanAmount) * 100, 1)
            : 0;

        if (!$hasCollaterals) {
            $colCoverageScore = 0;
            $metrics['col_coverage'] = 'Agunan Belum Terdata (Skor 0)';
        } else {
            $colCoverageScore = match (true) {
                $coverage >= 150 => 5,
                $coverage >= 130 => 4,
                $coverage >= 110 => 3,
                $coverage >= 100 => 2,
                default => 1,
            };
            $metrics['col_coverage'] = 'Coverage: ' . $coverage . '%';
        }

        $colKepemilikanScore = 0;
        $colPeruntukanScore = 0;
        $colLebarJalanScore = 0;

        if ($hasCollaterals) {
            $firstCol = $this->evaluation->collaterals->first();
            $ownership = strtolower((string) ($firstCol->ownership_status ?? $firstCol->owner_relation ?? ''));
            $colKepemilikanScore = match (true) {
                str_contains($ownership, 'sendiri') || str_contains($ownership, 'pasangan') => 5,
                str_contains($ownership, 'orang tua') || str_contains($ownership, 'anak') => 4,
                str_contains($ownership, 'keluarga') || str_contains($ownership, 'saudara') => 3,
                !empty($ownership) => 2,
                default => 5,
            };
            $metrics['col_kepemilikan'] = 'Kepemilikan: ' . ($firstCol->ownership_status ?? 'Milik Sendiri');

            $allocation = strtolower((string) ($firstCol->allocation ?? $firstCol->description ?? ''));
            $colPeruntukanScore = match (true) {
                str_contains($allocation, 'usaha') && str_contains($allocation, 'tinggal') => 5,
                str_contains($allocation, 'ruko') || str_contains($allocation, 'toko') || str_contains($allocation, 'usaha') => 4,
                str_contains($allocation, 'rumah') || str_contains($allocation, 'tinggal') => 3,
                str_contains($allocation, 'kebun') || str_contains($allocation, 'sawah') => 2,
                default => 3,
            };
            $metrics['col_peruntukan'] = 'Peruntukan: ' . ($firstCol->allocation ?? 'Rumah Tinggal');

            $roadWidth = (float) ($firstCol->lebar_jalan ?? $firstCol->road_width ?? 0);
            $colLebarJalanScore = match (true) {
                $roadWidth >= 6.0 => 5,
                $roadWidth >= 4.0 => 4,
                $roadWidth >= 3.0 => 3,
                $roadWidth >= 2.0 => 2,
                $roadWidth > 0 => 1,
                default => 3,
            };
            $metrics['col_lebar_jalan'] = 'Lebar Jalan: ' . ($roadWidth > 0 ? $roadWidth . 'm' : 'Standard');
        }

        $this->autoScoreMetrics = array_merge($this->autoScoreMetrics, $metrics);

        return [
            'char_credit_bureau' => $charBureauScore,
            'char_info_consistency' => (int) ($this->evaluation->char_info_consistency ?? 0),
            'char_relationship' => $charRelationshipScore,
            'char_stability' => (int) ($this->evaluation->char_stability ?? 0),
            'char_reputation' => (int) ($this->evaluation->char_reputation ?? 0),
            'cap_rpc' => $capRpcScore,
            'cap_lama_usaha' => $capLamaUsahaScore,
            'cap_usia' => $capUsiaScore,
            'cap_pengelolaan' => (int) ($this->evaluation->cap_pengelolaan ?? 0),
            'capital_dar' => $capitalDarScore,
            'capital_der' => $capitalDerScore,
            'cond_lokasi' => $condLokasiScore,
            'cond_profit' => $condProfitScore,
            'cond_dscr' => $condDscrScore,
            'col_kepemilikan' => $colKepemilikanScore,
            'col_peruntukan' => $colPeruntukanScore,
            'col_lebar_jalan' => $colLebarJalanScore,
            'col_coverage' => $colCoverageScore,
            'col_marketable' => (int) ($this->evaluation->col_marketable ?? 0),
        ];
    }

    public function syncFromUpstream(): void
    {
        if ($this->isReadOnly) {
            return;
        }

        $this->evaluation->load(['scores', 'cashflow', 'balanceSheet', 'loans', 'collaterals', 'customer']);

        // 1. Re-resolve scenario & auto answers
        $this->scenarioProfile = app(ScoringProfileResolver::class)->resolve($this->evaluation);
        $autoData = app(AutoAnswerResolver::class)->resolve($this->evaluation, $this->scenarioProfile);

        foreach ($autoData['scores'] as $code => $score) {
            $qConf = config("scoring_v2.questions.{$code}");
            if (!empty($qConf['is_auto'])) {
                $this->answers[$code] = (int) $score;
            }
        }
        $this->autoScoreMetrics = array_merge($this->autoScoreMetrics, $autoData['metrics']);
        $this->autoStates = $autoData['states'] ?? [];

        // 2. Re-compute legacy scores
        $legacyScores = $this->computeAutoScores();
        foreach ($this->linkedFields as $field) {
            $this->$field = $legacyScores[$field];
        }

        $this->syncLegacyFieldsFromAnswers();

        session()->flash('message', '⚡ Seluruh nilai scoring 5C berhasil disinkronkan ulang dari data upstream.');
        $this->dispatch('scores-synced');
    }

    public function getCalculationsProperty(): array
    {
        $this->evaluation->scoring_references = $this->references;
        $this->evaluation->scoring_attestations = $this->attestations;
        return app(ScenarioScoringService::class)->calculate($this->evaluation, $this->answers, $this->notes);
    }

    public function getPrudentialChecksProperty(): array
    {
        $calc = $this->calculations;
        $this->evaluation->final_score = $calc['final_score'];
        $this->evaluation->scoring_knockouts = $calc['knockouts'] ?? [];

        $summaries = $this->evaluation->stage_summaries ?? [];
        $summaries['scoring'] = array_merge($summaries['scoring'] ?? [], [
            'final_score' => (float) $calc['final_score'],
            'label' => (string) $calc['kelayakan'],
            'base_label' => (string) ($calc['base_kelayakan'] ?? $calc['kelayakan']),
            'has_knockout' => (bool) ($calc['has_knockout'] ?? false),
        ]);
        $this->evaluation->stage_summaries = $summaries;

        return $this->evaluation->getPrudentialChecks();
    }

    public function save(ScoringStageService $service): void
    {
        $this->authorize('update', $this->evaluation);

        $rules = (new SaveScoringRequest())->rules();
        $this->validate($rules);

        $this->syncLegacyFieldsFromAnswers();

        $payload = [
            'answers' => $this->answers,
            'notes' => $this->notes,
            'references' => $this->references,
            'attestations' => $this->attestations,
            'char_credit_bureau' => (int) $this->char_credit_bureau,
            'char_info_consistency' => (int) $this->char_info_consistency,
            'char_relationship' => (int) $this->char_relationship,
            'char_stability' => (int) $this->char_stability,
            'char_reputation' => (int) $this->char_reputation,
            'cap_rpc' => (int) $this->cap_rpc,
            'cap_lama_usaha' => (int) $this->cap_lama_usaha,
            'cap_usia' => (int) $this->cap_usia,
            'cap_pengelolaan' => (int) $this->cap_pengelolaan,
            'capital_dar' => (int) $this->capital_dar,
            'capital_der' => (int) $this->capital_der,
            'cond_lokasi' => (int) $this->cond_lokasi,
            'cond_profit' => (int) $this->cond_profit,
            'cond_dscr' => (int) $this->cond_dscr,
            'col_kepemilikan' => (int) $this->col_kepemilikan,
            'col_peruntukan' => (int) $this->col_peruntukan,
            'col_lebar_jalan' => (int) $this->col_lebar_jalan,
            'col_coverage' => (int) $this->col_coverage,
            'col_marketable' => (int) $this->col_marketable,
            'character_notes' => $this->notes['character'] ?? $this->character_notes,
            'capacity_notes' => $this->notes['capacity'] ?? $this->capacity_notes,
            'capital_notes' => $this->notes['capital'] ?? $this->capital_notes,
            'condition_notes' => $this->notes['condition'] ?? $this->condition_notes,
            'collateral_notes' => $this->notes['collateral'] ?? $this->collateral_notes,
        ];

        $service->save($this->evaluation, $payload);

        $this->dispatch('stage-saved', stage: 'scoring');
        session()->flash('message', 'Tahap Analisis Scoring (' . ($this->scenarioProfile['label'] ?? 'Skenario V2') . ') berhasil disimpan.');
    }

    public function autoSave(string $targetStage, ScoringStageService $service): void
    {
        if (!$this->isReadOnly) {
            try {
                $this->authorize('update', $this->evaluation);
                $this->save($service);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('ScoringStage autoSave error: ' . $e->getMessage());
            }
        }
        $this->dispatch('stage-switched', targetStage: $targetStage);
    }

    public function render()
    {
        return view('livewire.evaluations-v2.stages.scoring-stage', [
            'scores' => $this->calculations,
            'prudential' => $this->prudentialChecks,
            'scenarioProfile' => $this->scenarioProfile,
            'profileType' => $this->profileType,
            'profileLabel' => $this->profileLabel,
            'monitoringInfo' => $this->monitoringInfo,
            'linkedFields' => $this->linkedFields,
            'questionsConfig' => config('scoring_v2.questions'),
        ]);
    }
}
