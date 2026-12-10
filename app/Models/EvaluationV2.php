<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class EvaluationV2 extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'evaluations_v2';

    protected $guarded = ['id'];

    public const STAGE_ORDER = ['data', 'slik', 'cashflow', 'neraca', 'agunan', 'scoring'];

    public const STAGE_LABELS = [
        'data' => 'Data & Pinjaman',
        'slik' => 'SLIK',
        'cashflow' => 'Cash Flow',
        'neraca' => 'Neraca',
        'agunan' => 'Agunan',
        'scoring' => 'Scoring',
    ];

    protected $casts = [
        'evaluation_date' => 'date',
        'customer_company_payday' => 'date',
        'loan_amount' => 'float',
        'loan_term_months' => 'integer',
        'loan_interest_rate' => 'float',
        'investment_plan_cost' => 'float',
        'investment_available_funds' => 'float',
        'investment_required_funds' => 'float',
        'old_loan_amount' => 'float',
        'old_loan_term_months' => 'integer',
        'old_loan_interest_rate' => 'float',
        'customer_dependents' => 'integer',
        'customer_entreprenuership_year' => 'integer',
        'path_distance' => 'float',
        'approved_amount' => 'float',
        'approved_tenor' => 'integer',
        'approved_interest_rate' => 'float',
        'decided_at' => 'datetime',
        'submitted_at' => 'datetime',
        'stage_completed_at' => 'array',
        'stage_warnings' => 'array',
        'stage_summaries' => 'array',
        'submitted_snapshot' => 'array',
        'document_checklist' => 'array',
        'previous_loans' => 'array',
        'scoring_answers' => 'array',
        'scoring_knockouts' => 'array',
        'scoring_references' => 'array',
        'scoring_attestations' => 'array',
        'scoring_gates' => 'array',
        'scoring_points' => 'float',
        'scoring_percentage' => 'float',
        'residence_years' => 'integer',
        'customer_declared_income' => 'float',
        'slik_report_date' => 'date',
        'scoring_version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (EvaluationV2 $evaluation) {
            if (empty($evaluation->hash) || static::where('hash', $evaluation->hash)->exists()) {
                $evaluation->hash = static::generateUniqueHash();
            }
        });
    }

    public static function generateUniqueHash(): string
    {
        do {
            $hash = strtolower(\Illuminate\Support\Str::random(12));
        } while (static::where('hash', $hash)->exists());

        return $hash;
    }

    public function getRouteKeyName(): string
    {
        return 'hash';
    }

    public function getRouteKey(): string
    {
        return $this->hash ?: (string) $this->getKey();
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where('hash', $value)
            ->orWhere('id', is_numeric($value) ? (int) $value : 0)
            ->firstOrFail();
    }

    public function shouldShowDraftWatermark(): bool
    {
        return ((float) $this->loan_amount >= 50000000) && ($this->approval_status !== 'approved');
    }

    public function isWirausaha(): bool
    {
        return $this->customer_entrepreneurship_status === 'Wirausaha'
            || (empty($this->customer_entrepreneurship_status) && strcasecmp(trim((string) $this->customer_status), 'Wirausaha') === 0);
    }

    public function isKaryawan(): bool
    {
        return (!empty($this->customer_employment_status) && $this->customer_employment_status !== 'Bukan Karyawan')
            || strcasecmp(trim((string) $this->customer_status), 'Karyawan') === 0;
    }

    public function isDualIncome(): bool
    {
        return $this->isWirausaha() && $this->isKaryawan();
    }

    public function getScoringProfileType(): string
    {
        if ($this->isDualIncome()) {
            return 'campuran';
        }
        if ($this->isWirausaha()) {
            return 'wirausaha';
        }
        return 'karyawan';
    }

    public function getScoringProfileLabel(): string
    {
        return match ($this->getScoringProfileType()) {
            'campuran' => 'Karyawan & Wirausaha (Dual Income)',
            'wirausaha' => 'Wirausaha Murni',
            'karyawan' => 'Karyawan Murni',
        };
    }

    public function getMonitoringDistanceInfo(): array
    {
        $type = $this->getScoringProfileType();
        $bizDistance = $this->path_distance !== null ? (float) $this->path_distance : null;
        $homeDistance = $this->customer?->path_distance !== null ? (float) $this->customer->path_distance : null;

        $dist = null;
        $locationType = 'Lokasi Usaha';

        if ($type === 'campuran') {
            if ($bizDistance !== null && $homeDistance !== null) {
                $dist = max($bizDistance, $homeDistance);
                $locationType = $bizDistance >= $homeDistance ? 'Lokasi Usaha' : 'Domisili';
            } elseif ($bizDistance !== null) {
                $dist = $bizDistance;
                $locationType = 'Lokasi Usaha';
            } elseif ($homeDistance !== null) {
                $dist = $homeDistance;
                $locationType = 'Domisili';
            }
        } elseif ($type === 'wirausaha') {
            $dist = $bizDistance ?? $homeDistance;
            $locationType = $bizDistance !== null ? 'Lokasi Usaha' : 'Domisili';
        } else { // karyawan
            $dist = $homeDistance ?? $bizDistance;
            $locationType = $homeDistance !== null ? 'Domisili' : 'Lokasi Kerja';
        }

        if ($dist === null || $dist <= 0) {
            return [
                'has_gps' => false,
                'distance' => null,
                'score' => 0,
                'ring' => 0,
                'label' => 'Belum Terdata GPS (Skor 0)',
                'description' => 'Koordinat GPS belum diukur, nilai default 0',
                'location_type' => $locationType,
            ];
        }

        $distRound = round($dist, 1);

        if ($distRound <= 12.0) {
            return [
                'has_gps' => true,
                'distance' => $distRound,
                'score' => 5,
                'ring' => 1,
                'label' => "Ring 1 (≤ 12 km) — {$distRound} km",
                'description' => 'Radius Inti Kantor BPR — Pengawasan sangat mudah & kunjungan cepat',
                'location_type' => $locationType,
            ];
        }

        if ($distRound <= 25.0) {
            return [
                'has_gps' => true,
                'distance' => $distRound,
                'score' => 4,
                'ring' => 2,
                'label' => "Ring 2 (12.1 - 25 km) — {$distRound} km",
                'description' => 'Terjangkau Harian — Pengawasan standar & efisien',
                'location_type' => $locationType,
            ];
        }

        if ($distRound <= 40.0) {
            return [
                'has_gps' => true,
                'distance' => $distRound,
                'score' => 3,
                'ring' => 3,
                'label' => "Ring 3 (25.1 - 40 km) — {$distRound} km",
                'description' => 'Cukup Terjangkau — Pengawasan terjadwal khusus',
                'location_type' => $locationType,
            ];
        }

        if ($distRound <= 60.0) {
            return [
                'has_gps' => true,
                'distance' => $distRound,
                'score' => 2,
                'ring' => 4,
                'label' => "Ring 4 (40.1 - 60 km) — {$distRound} km",
                'description' => 'Jauh / Luar Wilayah Inti — Akses pengawasan terbatas',
                'location_type' => $locationType,
            ];
        }

        return [
            'has_gps' => true,
            'distance' => $distRound,
            'score' => 1,
            'ring' => 5,
            'label' => "Ring 5 (> 60 km) — {$distRound} km",
            'description' => 'Sangat Jauh — Di luar jangkauan efektif monitoring BPR',
            'location_type' => $locationType,
        ];
    }

    public function isMusiman(): bool
    {
        return str_contains(strtolower($this->loan_type ?? ''), 'musiman')
            || str_contains(strtolower($this->loan_scheme ?? ''), 'musiman');
    }

    public function isModalKerja(): bool
    {
        return strcasecmp(trim((string) $this->loan_scheme), 'Modal Kerja') === 0;
    }

    public function getStages(): array
    {
        if (!$this->isWirausaha()) {
            return array_values(array_filter(self::STAGE_ORDER, fn($s) => $s !== 'neraca'));
        }

        return self::STAGE_ORDER;
    }

    public function getStageLabels(): array
    {
        $labels = self::STAGE_LABELS;
        if (!$this->isWirausaha()) {
            unset($labels['neraca']);
        }

        return $labels;
    }

    public function isStageCompleted(string $stage): bool
    {
        return isset(($this->stage_completed_at ?? [])[$stage]);
    }

    public function hasStageWarning(string $stage): bool
    {
        return in_array($stage, $this->stage_warnings ?? [], true);
    }

    /**
     * Check whether the saved scoring is stale because upstream stages were updated after scoring.
     */
    public function isScoringStale(): bool
    {
        if ($this->hasStageWarning('scoring')) {
            return true;
        }

        return !empty($this->getStaleUpstreamStages());
    }

    /**
     * Return labels of upstream stages whose completion timestamp is newer than scoring.
     */
    public function getStaleUpstreamStages(): array
    {
        $completedAt = $this->stage_completed_at ?? [];
        if (empty($completedAt['scoring'])) {
            return [];
        }

        $scoringTs = strtotime((string) $completedAt['scoring']);
        if (!$scoringTs) {
            return [];
        }

        $staleStages = [];
        foreach (['data', 'slik', 'cashflow', 'neraca', 'agunan'] as $upstream) {
            if ($upstream === 'neraca' && !$this->isWirausaha()) {
                continue;
            }
            if (!empty($completedAt[$upstream])) {
                $upstreamTs = strtotime((string) $completedAt[$upstream]);
                if ($upstreamTs && $upstreamTs > $scoringTs) {
                    $staleStages[] = self::STAGE_LABELS[$upstream] ?? $upstream;
                    continue;
                }
            }
        }

        // Also check ifsaved scoring_answers differ from live auto-resolved scores
        $savedAnswers = $this->scoring_answers ?? [];
        if (!empty($savedAnswers) && empty($staleStages)) {
            $profile = app(\App\Services\Scoring\ScoringProfileResolver::class)->resolve($this);
            $autoScores = app(\App\Services\Scoring\AutoAnswerResolver::class)->resolve($this, $profile)['scores'] ?? [];
            $questionsConfig = config('scoring_v2.questions', []);
            foreach ($profile['questions'] ?? [] as $qList) {
                foreach ($qList as $code) {
                    if (!empty($questionsConfig[$code]['is_auto'])) {
                        $liveVal = (int) ($autoScores[$code] ?? 0);
                        $savedVal = (int) ($savedAnswers[$code] ?? 0);
                        if ($liveVal !== $savedVal) {
                            $staleStages[] = 'Data Upstream';
                            break 2;
                        }
                    }
                }
            }
        }

        return $staleStages;
    }

    /**
     * Stage status: 'completed' | 'warning' | 'open' | 'locked'
     */
    public function getStageStatus(string $stage): string
    {
        if ($stage === 'neraca' && !$this->isWirausaha()) {
            return 'locked';
        }

        if ($this->isStageCompleted($stage)) {
            return in_array($stage, $this->stage_warnings ?? [], true) ? 'warning' : 'completed';
        }

        $stages = $this->getStages();
        $index = array_search($stage, $stages, true);
        if ($index === false) {
            return 'locked';
        }

        $prev = $index === 0 ? null : $stages[$index - 1];

        return ($prev === null || $this->isStageCompleted($prev)) ? 'open' : 'locked';
    }

    /**
     * Furthest open stage — used for "Lanjutkan" button and list badges.
     * Returns null if all stages are complete.
     */
    public function currentStage(): ?string
    {
        foreach ($this->getStages() as $stage) {
            if (! $this->isStageCompleted($stage)) {
                return $stage;
            }
        }

        return null;
    }

    public function isEditable(): bool
    {
        return $this->approval_status === 'draft';
    }

    public function canSubmit(): bool
    {
        $warnings = $this->stage_warnings ?? [];
        if (!$this->isWirausaha()) {
            $warnings = array_filter($warnings, fn($s) => $s !== 'neraca');
        }

        return $this->isEditable()
            && $this->currentStage() === null
            && empty($warnings);
    }

    /**
     * Get BPR prudential and compliance checks
     */
    public function getPrudentialChecks(): array
    {
        return app(\App\Services\Evaluations\PrudentialRuleService::class)->evaluateRules($this);
    }

    public function getExternalLoansAttribute()
    {
        return $this->loans;
    }

    public function externalLoans(): HasMany
    {
        return $this->loans();
    }

    public function getAttribute($key)
    {
        if (array_key_exists($key, $this->attributes)) {
            return parent::getAttribute($key);
        }

        if ($key === 'externalLoans') {
            return $this->loans;
        }

        if (array_key_exists($key, $this->attributes) || 
            array_key_exists($key, $this->casts) || 
            $this->hasGetMutator($key) || 
            $this->hasAttributeMutator($key) || 
            method_exists($this, $key)) {
            return parent::getAttribute($key);
        }

        if (! $this->exists || $this->getKey() === null) {
            return parent::getAttribute($key);
        }

        // Forward to cashflow if column exists
        $cashflow = $this->relationLoaded('cashflow') ? $this->getRelation('cashflow') : $this->cashflow;
        if ($cashflow && (array_key_exists($key, $cashflow->getAttributes()) || $cashflow->offsetExists($key))) {
            return $cashflow->getAttribute($key);
        }

        // Forward to balanceSheet if column exists
        $balanceSheet = $this->relationLoaded('balanceSheet') ? $this->getRelation('balanceSheet') : $this->balanceSheet;
        if ($balanceSheet && (array_key_exists($key, $balanceSheet->getAttributes()) || $balanceSheet->offsetExists($key))) {
            return $balanceSheet->getAttribute($key);
        }

        return parent::getAttribute($key);
    }

    public function __isset($key)
    {
        if (parent::__isset($key)) {
            return true;
        }

        if ($key === 'externalLoans') {
            return true;
        }

        if (! $this->exists || $this->getKey() === null) {
            return false;
        }

        $cashflow = $this->relationLoaded('cashflow') ? $this->getRelation('cashflow') : $this->cashflow;
        if ($cashflow && array_key_exists($key, $cashflow->getAttributes())) {
            return true;
        }

        $balanceSheet = $this->relationLoaded('balanceSheet') ? $this->getRelation('balanceSheet') : $this->balanceSheet;
        if ($balanceSheet && array_key_exists($key, $balanceSheet->getAttributes())) {
            return true;
        }

        return false;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvalUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_user_id');
    }

    public function cashflow(): HasOne
    {
        return $this->hasOne(EvaluationV2Cashflow::class, 'evaluation_v2_id');
    }

    public function balanceSheet(): HasOne
    {
        return $this->hasOne(EvaluationV2BalanceSheet::class, 'evaluation_v2_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(EvaluationV2Loan::class, 'evaluation_v2_id');
    }

    public function guarantors(): HasMany
    {
        return $this->hasMany(EvaluationV2Guarantor::class, 'evaluation_v2_id');
    }

    public function customAssets(): HasMany
    {
        return $this->hasMany(EvaluationV2CustomAsset::class, 'evaluation_v2_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EvaluationV2Score::class, 'evaluation_v2_id');
    }

    public function scoreParameters(): HasMany
    {
        return $this->hasMany(EvaluationScoreParameter::class, 'evaluation_v2_id');
    }

    public function scoreOverrides(): HasMany
    {
        return $this->hasMany(EvaluationScoreOverride::class, 'evaluation_v2_id');
    }

    public function scoreSnapshots(): HasMany
    {
        return $this->hasMany(EvaluationScoreSnapshot::class, 'evaluation_v2_id');
    }

    public function collaterals(): BelongsToMany
    {
        return $this->belongsToMany(CollateralV2::class, 'collateral_evaluation_v2', 'evaluation_v2_id', 'collateral_v2_id')
            ->withPivot(['market_value', 'bank_value'])
            ->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(EvaluationV2Review::class, 'evaluation_v2_id');
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(EvaluationV2::class, 'renewed_from_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(EvaluationV2::class, 'renewed_from_id');
    }
}
