# Evaluation Form Refactor Plan
> Discussion summary — October 2026  
> To be implemented on `puriapps-new` (web) and future React Native app

---

## Overview

Replace the current monolithic evaluation form (6,067 line `create.blade.php` + 1,949 line `form-script.blade.php`) with a **Sequential Reveal + Staged Save** architecture.

---

## Build Strategy

Build the new system **alongside** the existing one — do not touch any current evaluation files during development.

```
Phase 1: Build v2 under temporary routes (/evaluations-v2/)
         Old system stays fully functional during this time

Phase 2: Validate v2 produces correct results
         Run both systems in parallel, compare outputs

Phase 3: Swap routes — v2 routes become /evaluations/
         Old routes removed

Phase 4: Delete old files
         - resources/views/evaluations/create.blade.php
         - resources/views/evaluations/partials/form-script.blade.php
         - Old EvaluationController methods (store, edit, update)
         - Old tables: evaluations, external_loans (once v2 is confirmed)
```

### Database isolation

V2 uses **entirely new tables** — the existing `evaluations` and `external_loans` tables are never touched.

| v1 table (untouched) | v2 table (new) |
|---|---|
| `evaluations` | `evaluations_v2` |
| `external_loans` | `evaluation_v2_loans` |
| `collaterals` | shared — standalone module, used by both |

Same MySQL database, new table names. This allows comparison queries across v1 and v2 for the same customer without multi-database complexity.

> [!NOTE]
> Since v2 uses separate tables, **no existing columns are modified**. All v2-specific columns (`current_stage`, `stage_warnings`, etc.) exist only on `evaluations_v2`.


## The Core Pattern

### Sequential Reveal (Single Page)

Each stage appears after the previous one is saved. Completed stages collapse into summary cards above. The officer can always go back via the index dropdown or by clicking Edit on a summary card.

```
[✓ Stage 1 — Data & Loan]  Ahmad Subroto | Rp 150jt | 24bln      [Edit]
[✓ Stage 2 — SLIK]         2 pinjaman | Rp 45jt | Lancar          [Edit]
[▼ Stage 3 — Cash Flow]    ← current, expanded
[   Stage 4 — Neraca   ]   locked
[   Stage 5 — Agunan   ]   locked
[   Stage 6 — Scoring  ]   locked
[🖨️ Print               ]   always accessible
```

### Stage Definitions

| Stage | Key | Saves To | Triggers Calculation |
|---|---|---|---|
| 1 | `data` | `evaluations_v2` main fields | None |
| 2 | `slik` | `evaluation_v2_loans` (per-item) | None — DAR/DER calculated at neraca stage when both debt + assets are known |
| 3 | `cashflow` | `evaluations_v2` cashflow columns | CashFlowService, LoanCalculatorService |
| 4 | `neraca` | `evaluations_v2` neraca columns | modalUsaha, totalAsset |
| 5 | `agunan` | `evaluation_collateral` pivot (attach/detach) | Coverage ratio |
| 6 | `scoring` | `evaluation_v2_scores` | CreditScoringService → final_score |
| 7 | `submitted` | status update | Completeness check |

---

## Database Changes

### New tables for v2 (existing tables untouched)

#### `evaluations_v2` table

```php
// Migration: create_evaluations_v2_table
Schema::create('evaluations_v2', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_id')->constrained();
    $table->foreignId('user_id')->constrained();       // AO who created it
    $table->string('application_id')->unique();
    $table->date('evaluation_date');

    // Loan details
    $table->decimal('loan_amount', 15, 2)->nullable();
    $table->integer('loan_term_months')->nullable();
    $table->decimal('loan_interest_rate', 5, 2)->nullable();
    $table->string('loan_scheme')->nullable();          // loan type
    $table->string('entrepreneurship_status')->nullable();

    // Stage tracking (v2 specific)
    $table->string('current_stage')->default('data');
    // values: 'data', 'slik', 'cashflow', 'neraca', 'agunan', 'scoring', 'submitted'
    $table->json('stage_warnings')->nullable();
    $table->json('stage_summaries')->nullable();

    // Status
    $table->string('approval_status')->default('draft');
    // values: 'draft', 'submitted', 'approved', 'rejected'

    // Approval decision fields
    $table->decimal('approved_amount', 15, 2)->nullable();
    $table->integer('approved_term_months')->nullable();
    $table->decimal('approved_interest_rate', 5, 2)->nullable();
    $table->text('approval_notes')->nullable();
    $table->string('rejection_reason')->nullable();
    $table->text('rejection_notes')->nullable();
    $table->foreignId('reviewed_by')->nullable()->constrained('users');
    $table->timestamp('reviewed_at')->nullable();

    // Renewal tracking
    $table->foreignId('renewed_from_id')->nullable()
          ->references('id')->on('evaluations_v2');

    // ... cashflow, neraca, scoring columns (same as current evaluations table)
    $table->timestamps();
});
```

#### `evaluation_v2_loans` table (replaces `external_loans`)

```php
Schema::create('evaluation_v2_loans', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
    $table->string('bank_name');
    $table->decimal('original_amount', 15, 2);
    $table->decimal('outstanding_balance', 15, 2);
    $table->string('collectibility');
    $table->decimal('interest_rate', 5, 2)->nullable();
    $table->string('interest_method')->nullable();
    $table->integer('term_months')->nullable();
    $table->date('realization_date')->nullable();
    $table->date('maturity_date')->nullable();
    $table->decimal('installment_amount', 15, 2)->nullable();
    $table->boolean('is_verified')->default(true); // for renewal flow
    $table->timestamps();
});
```

#### `evaluation_collateral` pivot (v2 only — links evaluations_v2 to collaterals_v2)

```php
Schema::create('evaluation_collateral', function (Blueprint $table) {
    $table->foreignId('evaluation_id')->constrained('evaluations_v2')->cascadeOnDelete();
    $table->foreignId('collateral_id')->constrained('collaterals_v2');
    $table->decimal('market_value', 15, 2)->nullable();
    $table->decimal('bank_value', 15, 2)->nullable();
    $table->primary(['evaluation_id', 'collateral_id']);
});
```

#### `collaterals_v2` table (standalone survey — new, replaces old `collaterals`)

See full schema in: **Feature: Standalone Collateral Survey** section below.
The existing `collaterals` table (with `evaluation_id` FK) is **not touched**.

#### `evaluation_v2_scores` table

```php
Schema::create('evaluation_v2_scores', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
    $table->string('component');        // e.g. 'character', 'capacity', 'capital', 'condition', 'collateral'
    $table->decimal('score', 5, 2);
    $table->decimal('weight', 5, 2);
    $table->decimal('weighted_score', 5, 2);
    $table->text('notes')->nullable();
    $table->timestamps();
});
```

> [!NOTE]
> The `evaluations_v2` migration has a placeholder comment for cashflow and neraca columns. Before running the migration, **read the existing `evaluations` migration** to copy the exact cashflow/neraca column names and types into `evaluations_v2`.

---

## Routes

### Web (Laravel)

```php
// routes/web.php — v2 under temporary prefix during parallel phase
Route::prefix('evaluations-v2')->name('v2.evaluations.')->
    middleware(['auth'])->group(function () {

    Route::post('/', [EvaluationV2Controller::class, 'store'])->name('store');

    Route::prefix('{evaluation}')->group(function () {
        Route::get('/data',     [EvaluationV2Controller::class, 'editData'])->name('data');
        Route::get('/slik',     [EvaluationV2Controller::class, 'editSlik'])->name('slik');
        Route::get('/cashflow', [EvaluationV2Controller::class, 'editCashflow'])->name('cashflow');
        Route::get('/neraca',   [EvaluationV2Controller::class, 'editNeraca'])->name('neraca');
        Route::get('/agunan',   [EvaluationV2Controller::class, 'editAgunan'])->name('agunan');
        Route::get('/scoring',  [EvaluationV2Controller::class, 'editScoring'])->name('scoring');
        Route::get('/print',    [EvaluationV2Controller::class, 'print'])->name('print');

        // SLIK per-item
        Route::post('/loans',           [EvaluationV2Controller::class, 'storeLoan'])->name('loans.store');
        Route::patch('/loans/{loan}',   [EvaluationV2Controller::class, 'updateLoan'])->name('loans.update');
        Route::delete('/loans/{loan}',  [EvaluationV2Controller::class, 'destroyLoan'])->name('loans.destroy');

        // Agunan stage — attach/detach from collaterals_v2 records
        Route::post('/collaterals/{collateral}/attach',  [EvaluationV2Controller::class, 'attachCollateral'])->name('collaterals.attach');
        Route::delete('/collaterals/{collateral}/detach',[EvaluationV2Controller::class, 'detachCollateral'])->name('collaterals.detach');
        Route::patch('/collaterals/{collateral}/value',  [EvaluationV2Controller::class, 'updateCollateralValue'])->name('collaterals.value');

        // Stage saves
        Route::patch('/save-data',     [EvaluationV2Controller::class, 'saveData'])->name('save.data');
        Route::patch('/save-cashflow', [EvaluationV2Controller::class, 'saveCashflow'])->name('save.cashflow');
        Route::patch('/save-neraca',   [EvaluationV2Controller::class, 'saveNeraca'])->name('save.neraca');
        Route::patch('/save-agunan',   [EvaluationV2Controller::class, 'saveAgunan'])->name('save.agunan');
        Route::patch('/save-scoring',  [EvaluationV2Controller::class, 'saveScoring'])->name('save.scoring');
        Route::post('/submit',         [EvaluationV2Controller::class, 'submit'])->name('submit');
    });
});

// Phase 3: once v2 is confirmed, rename prefix from 'evaluations-v2' to 'evaluations'
// and remove the old evaluation routes
```

### API (for React Native)

```php
// routes/api.php
Route::middleware('auth:sanctum')->prefix('v2/evaluations')->group(function () {
    Route::post('/',                          [ApiEvaluationV2Controller::class, 'store']);
    Route::patch('/{id}/data',                [ApiEvaluationV2Controller::class, 'saveData']);
    Route::patch('/{id}/cashflow',            [ApiEvaluationV2Controller::class, 'saveCashflow']);
    Route::patch('/{id}/neraca',              [ApiEvaluationV2Controller::class, 'saveNeraca']);
    Route::patch('/{id}/save-agunan',         [ApiEvaluationV2Controller::class, 'saveAgunan']);
    Route::patch('/{id}/scoring',             [ApiEvaluationV2Controller::class, 'saveScoring']);
    Route::post('/{id}/submit',               [ApiEvaluationV2Controller::class, 'submit']);

    // SLIK per-item
    Route::post('/{id}/loans',                [ApiEvaluationV2Controller::class, 'storeLoan']);
    Route::patch('/{id}/loans/{loanId}',      [ApiEvaluationV2Controller::class, 'updateLoan']);
    Route::delete('/{id}/loans/{loanId}',     [ApiEvaluationV2Controller::class, 'destroyLoan']);

    // Agunan stage — attach/detach collaterals_v2 records
    Route::post('/{id}/collaterals/{collateralId}/attach',   [ApiEvaluationV2Controller::class, 'attachCollateral']);
    Route::delete('/{id}/collaterals/{collateralId}/detach', [ApiEvaluationV2Controller::class, 'detachCollateral']);
    Route::patch('/{id}/collaterals/{collateralId}/value',   [ApiEvaluationV2Controller::class, 'updateCollateralValue']);

    // Calculate (returns calculated values without saving — for live preview)
    Route::post('/calculate', [ApiEvaluationV2Controller::class, 'calculate']);
});
```

---

## Backend Services

### Existing

```
app/Services/CreditScoringService.php  ✅ already exists (used by ScoringStageService)
```

### One service per stage — easier to maintain, easier to find

```
app/Services/Evaluations/
├── DataStageService.php         // save customer/loan data, generate stage summary
├── SlikStageService.php         // per-item loan save, uses SlikCalculatorService
├── CashFlowStageService.php     // calculate net cashflow, DSR, max loan
├── NeracaStageService.php       // calculate DAR, DER, modal usaha, total assets
├── AgunanStageService.php       // attach/detach collaterals, coverage ratio
└── ScoringStageService.php      // 5C scoring, calls CreditScoringService

app/Services/
├── CreditScoringService.php     ✅ exists
├── SlikCalculatorService.php    // installment formula for EXISTING loans (SLIK)
├── LoanCalculatorService.php    // installment + max loan for NEW proposed loan
└── StageWarningService.php      // sets/clears stage_warnings on evaluations_v2
```

### Each stage service is responsible for

1. Processing and saving the stage data to the correct table
2. Running calculations relevant to that stage
3. Generating the `stage_summaries` string for that stage
4. Calling `StageWarningService` to flag downstream stages if needed
5. Advancing `current_stage` on the evaluation

### Controller stays thin

```php
// EvaluationV2Controller.php — each method is just a thin wrapper
public function saveCashflow(Request $request, EvaluationV2 $evaluation)
{
    $result = app(CashFlowStageService::class)->save($evaluation, $request->validated());
    return redirect()->route('v2.evaluations.neraca', $evaluation)
                     ->with('summary', $result['summary']);
}

public function saveNeraca(Request $request, EvaluationV2 $evaluation)
{
    $result = app(NeracaStageService::class)->save($evaluation, $request->validated());
    return redirect()->route('v2.evaluations.agunan', $evaluation);
}
```

### Stage service method signatures

```php
// All stage services follow the same pattern
class CashFlowStageService
{
    public function save(EvaluationV2 $evaluation, array $data): array
    {
        // 1. Validate + save cashflow data to evaluations_v2
        // 2. Run CashFlowService + LoanCalculatorService calculations
        // 3. Update stage_summaries['cashflow']
        // 4. Call StageWarningService if loan-related fields changed
        // 5. Advance current_stage to 'neraca'
        // Returns: ['summary' => '...', 'calculations' => [...]]
    }
}

class SlikStageService
{
    // Per-item operations (not a single "save all" method)
    public function storeLoan(EvaluationV2 $evaluation, array $data): array { ... }
    public function updateLoan(EvaluationV2Loan $loan, array $data): array { ... }
    public function destroyLoan(EvaluationV2Loan $loan): void { ... }
    public function advanceStage(EvaluationV2 $evaluation): void { ... } // "Lanjut" button
}

class NeracaStageService
{
    public function save(EvaluationV2 $evaluation, array $data): array
    {
        // 1. Save neraca data
        // 2. Calculate DAR, DER using both neraca + SLIK loan totals
        // 3. Update stage_summaries['neraca']
        // 4. Advance current_stage to 'agunan'
    }
}

class AgunanStageService
{
    public function attach(EvaluationV2 $evaluation, CollateralV2 $collateral, array $values): array { ... }
    public function detach(EvaluationV2 $evaluation, CollateralV2 $collateral): void { ... }
    public function updateValue(EvaluationV2 $evaluation, CollateralV2 $collateral, float $marketValue): array { ... }
    public function save(EvaluationV2 $evaluation): array  // "Simpan & Lanjut" button
    {
        // 1. Calculate total coverage ratio from all attached collaterals
        // 2. Update stage_summaries['agunan']
        // 3. Advance current_stage to 'scoring'
    }
}
```

### Shared calculator services (no stage logic, pure math)

```php
// SlikCalculatorService — installment formula for EXISTING loans
class SlikCalculatorService
{
    public function calculateInstallment(
        float  $outstandingBalance,
        float  $annualInterestRate,
        int    $remainingMonths,
        string $method = 'anuitas'  // 'anuitas' | 'flat'
    ): float {
        // anuitas: P * r / (1 - (1+r)^-n)
        // flat:    (P / n) + (P * r)
        // Used as sanity check only — officer's entered value always saved
    }
}

// LoanCalculatorService — calculations for the NEW proposed loan
class LoanCalculatorService
{
    public function calculateInstallment(float $principal, float $annualRate, int $termMonths, string $method): array
    {
        // monthlyInterest, monthlyPrincipal, monthlyInstallment
        // for Angsuran, Anuitas, Musiman types
    }

    public function calculateMaxLoan(float $netCashFlow, float $rpcRatio, int $termMonths, float $annualRate, string $method): float
    {
        // maxLoanLimit based on repayment capacity
    }
}

// StageWarningService — sets and clears stage_warnings
class StageWarningService
{
    public function setWarnings(EvaluationV2 $evaluation, string $changedStage, array $changedFields): void
    {
        // Uses STAGE_ORDER index comparison (never string comparison)
    }

    public function clearWarning(EvaluationV2 $evaluation, string $stage): void { ... }
}
```

---

## Stage Warning System

### When warnings are set

```php
// ⚠️ BUG PREVENTION: Never compare stage names as strings.
// 'agunan' < 'cashflow' alphabetically but comes AFTER it in stage order.
// Always use STAGE_ORDER index for comparisons.

private function setStageWarnings(EvaluationV2 $evaluation, string $changedStage, array $changedFields): void
{
    $warnings     = $evaluation->stage_warnings ?? [];
    $currentIndex = array_search($evaluation->current_stage, EvaluationV2::STAGE_ORDER);

    $idx = fn(string $stage) => array_search($stage, EvaluationV2::STAGE_ORDER);

    if ($changedStage === 'data') {
        if (in_array('loan_amount', $changedFields) || in_array('loan_term_months', $changedFields)) {
            if ($currentIndex > $idx('cashflow')) $warnings[] = 'cashflow';
            if ($currentIndex > $idx('scoring'))  $warnings[] = 'scoring';
        }
        if (in_array('loan_scheme', $changedFields)) {
            if ($currentIndex > $idx('scoring'))  $warnings[] = 'scoring';
        }
    }

    if ($changedStage === 'slik') {
        if ($currentIndex > $idx('cashflow')) $warnings[] = 'cashflow';
        if ($currentIndex > $idx('neraca'))   $warnings[] = 'neraca';
    }

    if ($changedStage === 'cashflow') {
        if ($currentIndex > $idx('scoring'))  $warnings[] = 'scoring';
    }

    $evaluation->update(['stage_warnings' => array_unique($warnings)]);
}

// Clear warning when officer re-saves that stage
private function clearStageWarning(EvaluationV2 $evaluation, string $stage): void
{
    $warnings = array_values(array_diff($evaluation->stage_warnings ?? [], [$stage]));
    $evaluation->update(['stage_warnings' => $warnings]);
}
```

### Warning display rules

- ✓  = stage completed, no warnings
- ⚠️  = stage completed, has warning (data may be stale)
- →  = current stage (in progress)
- 🔒 = stage locked (not yet reached)
- 🖨️  = print (always accessible regardless of stage)

---

## SLIK Stage — Per-Item Save

Each loan is saved individually when officer clicks "Simpan Pinjaman".

**UX Flow:**
```
[+ Tambah Pinjaman]
  → Form row appears
  → Officer fills: bank, outstanding, rate, remaining months
  → JS auto-calculates installment instantly (editable)
  → Officer confirms or types actual installment from SLIK paper
  → Officer clicks [Simpan Pinjaman]
  → POST /evaluations-v2/{id}/loans
  → Backend runs SlikCalculatorService → sanity check only
  → Row collapses: "BRI | Rp 50jt | Lancar | Rp 1,499,200/bln"  [Edit] [Hapus]

[Lanjut ke Cash Flow →]  ← only advances current_stage, no data save needed
```

**Key point:** "Lanjut" button only updates `current_stage = 'cashflow'`. All loan data is already saved per-item.

**JS stays live for SLIK** — installment estimation is a UX helper, not a backend calculation round-trip.

---

## Agunan Stage — Select & Save

Officer selects from pre-surveyed collateral records and confirms/adjusts prices. No per-item save button — selection + price entry is fast enough that one "Simpan & Lanjut" button covers the whole stage.

**UX Flow:**
```
[Cari Agunan]: [ ketik nama pemilik... ]

┌──────────────────────────────────────────┐
│ 📄 SHM | Jl. Mawar No. 5               │
│ Pemilik: Ahmad Subroto | Luas: 120m²   │
│ Disurvei: Budi AO — 15 Sep 2024       │ [Pilih]
└──────────────────────────────────────────┘

✓ SHM | Jl. Mawar No. 5
  Nilai Pasar: [ 250,000,000 ]  ← pre-filled from survey, editable
  Nilai Bank:   200,000,000    ← auto 80%, recalculates on change
                               [Lepas]

[+ Survey Agunan Baru]  ← inline option if collateral not yet surveyed

[Simpan & Lanjut ke Scoring →]  ← saves all selections + prices, advances stage
```

**Key difference from SLIK:** No per-item save. Officer selects and adjusts prices, then saves everything at once — the work per item is minimal (one search + one price field).

**Inline survey option:** If the collateral hasn't been surveyed yet, officer taps "Survey Agunan Baru", fills the full survey form. On save, the collateral record is created as a standalone record AND automatically attached to the current evaluation with the surveyed price pre-filled.

---

## Calculation Strategy

### SLIK stage — JavaScript stays primary

SLIK installment calculation is a **helper** for the officer. JavaScript calculates instantly as the officer types. The backend service (`SlikCalculatorService`) exists for React Native and server-side sanity check only.

```
Officer types: outstanding + rate + remaining months
                    ⇓
JS calculates instantly → pre-fills installment field (fully editable)
                    ⇓
Officer confirms or types actual value from SLIK paper
                    ⇓
[Simpan Pinjaman] → backend SlikCalculatorService also calculates
                 → if mismatch > 10% → log warning (not blocked)
                 → saves officer-confirmed value regardless
```

> [!NOTE]
> Officer's entered value is always saved. The service result is a sanity check, not an override.

### Cashflow, Neraca, Scoring stages — backend is authoritative

- Alpine.js shows **approximate** values marked with `≈` for live feedback
- On save, backend services recalculate authoritatively
- Confirmed values shown with `✓`, replacing the `≈` approximations
- Saved to database — never the JS values directly

### React Native
- SLIK: calls `POST /api/v2/slik/calculate-installment` (SlikCalculatorService)
- Cashflow/Scoring: simple local math for display, backend on save
- Calls stage-specific PATCH endpoint to save and get authoritative numbers

---

## Index Page Dropdown

### `evaluations_v2` table with `current_stage` and `stage_warnings`

```blade
{{-- In evaluations-v2/index.blade.php --}}
<div x-data="{ open: false }" class="relative">
    <button @click="open = !open">
        {{ $evaluation->current_stage === 'submitted' ? 'Lihat' : 'Lanjutkan' }} ▼
    </button>

    <div x-show="open" class="dropdown-menu">
        @foreach(EvaluationV2::STAGES as $key => $stage)
            @php $status = $evaluation->getStageStatus($key); @endphp
            <a href="{{ $status !== 'locked' ? route('v2.evaluations.' . $key, $evaluation) : '#' }}"
               class="{{ $status === 'locked' ? 'opacity-40 pointer-events-none' : '' }}">

                @if($status === 'completed') ✓
                @elseif($status === 'warning') ⚠️
                @elseif($status === 'current') →
                @elseif($status === 'print')   🖨️
                @else 🔒
                @endif

                {{ $stage['label'] }}
            </a>
        @endforeach
    </div>
</div>
```

### Stage config (on `EvaluationV2` model)

```php
const STAGES = [
    'data'      => ['label' => 'Data'],
    'slik'      => ['label' => 'SLIK'],
    'cashflow'  => ['label' => 'Cash Flow'],
    'neraca'    => ['label' => 'Neraca'],
    'agunan'    => ['label' => 'Agunan'],
    'scoring'   => ['label' => 'Scoring'],
    'submitted' => ['label' => 'Print'],
];

const STAGE_ORDER = ['data', 'slik', 'cashflow', 'neraca', 'agunan', 'scoring', 'submitted'];

public function getStageStatus(string $stage): string
{
    $currentIndex = array_search($this->current_stage, self::STAGE_ORDER);
    $stageIndex   = array_search($stage, self::STAGE_ORDER);

    if ($stage === 'submitted') return 'print'; // always accessible

    $warnings = $this->stage_warnings ?? [];

    if ($stageIndex < $currentIndex) {
        return in_array($stage, $warnings) ? 'warning' : 'completed';
    }
    if ($stageIndex === $currentIndex) return 'current';
    return 'locked';
}
```

---

## File Structure After Refactor

### Blade views
```
resources/views/evaluations-v2/
├── index.blade.php                  (v2 evaluation list + dropdown)
├── stages/
│   ├── data.blade.php               (Step 1: customer, loan, job)
│   ├── slik.blade.php               (Step 2: external loans — per-item)
│   ├── cashflow.blade.php           (Step 3: cash flow analysis)
│   ├── neraca.blade.php             (Step 4: balance sheet)
│   ├── agunan.blade.php             (Step 5: collateral select + price)
│   └── scoring.blade.php            (Step 6: 5C scoring)
└── print.blade.php                  (always accessible)

// Existing views — untouched during development:
// resources/views/evaluations/* (v1, left as-is)
```

### JavaScript (via Vite)
```
resources/js/evaluations/
├── cashflow-module.js
├── scoring-module.js
├── loan-module.js
├── collateral-module.js
├── slik-module.js
└── helpers.js
```

### PHP Services
```
app/Services/
├── CreditScoringService.php          ✅ exists
├── SlikCalculatorService.php         installment formula (existing loans)
├── LoanCalculatorService.php         installment + max loan (new proposed loan)
├── StageWarningService.php           sets/clears stage warnings
└── Evaluations/
    ├── DataStageService.php            save data stage, generate summary
    ├── SlikStageService.php            per-item loan save
    ├── CashFlowStageService.php        cashflow calculations
    ├── NeracaStageService.php          DAR, DER, modal usaha
    ├── AgunanStageService.php          attach/detach, coverage ratio
    └── ScoringStageService.php         5C scoring via CreditScoringService
```

### Controllers
```
app/Http/Controllers/
├── EvaluationV2Controller.php       (all v2 stage methods)
├── CollateralV2Controller.php       (standalone survey module)
├── ApprovalController.php           (approve/reject)
└── Api/
    ├── EvaluationV2Controller.php   (API version for React Native)
    └── ApprovalController.php       (API approval)

// Existing — untouched during development:
// EvaluationController.php (v1, left as-is)
```

---

## Build Order (Recommended)

1. **Migration** — add `current_stage`, `stage_warnings`, `stage_summaries` to evaluations; create `evaluation_collateral` pivot; add `surveyed_by`, `survey_date`, `status` to collaterals; existing data migration script
2. **Evaluation model** — add `STAGES`, `STAGE_ORDER`, `getStageStatus()`
3. **PHP Services** — create `CashFlowService` + `LoanCalculatorService`
4. **Stage routes** — add all web + API routes
5. **Collateral Survey Module** — `CollateralController` resource, survey form (GPS + photos + details), search index
6. **Stage 1: Data** — build `stages/data.blade.php` + `saveData()` controller method
7. **Stage 2: SLIK** — per-item save endpoints + `stages/slik.blade.php`
8. **Stage 3–4: Cashflow + Neraca** — with server-side calculation on save
9. **Stage 5: Agunan** — search/select/attach UI + inline survey option + `saveAgunan()`
10. **Stage 6: Scoring** — with `CreditScoringService` result display
11. **Index dropdown** — stage status display
12. **Renewal feature** — `renew()` method after all stages are working
13. **API endpoints** — thin wrappers calling same services (for React Native)

---

## Key Decisions Made

| Decision | Choice | Reason |
|---|---|---|
| Upstream edit invalidates downstream? | No — soft warning only | Officers make small fixes; full invalidation is too disruptive |
| Where are formulas? | Backend services | Single source of truth for web + mobile |
| SLIK/Collateral save trigger | Per-item "Simpan" button | Prevents intra-stage data loss |
| Print accessibility | Always, any stage | Officers may need partial print for review |
| Calculation in React Native | Local simple math for display, backend on save | Live UX + backend authority |
| Warning storage | `stage_warnings` JSON column | Simple, queryable, easy to clear per-stage |

---

## Feature: Perpanjang Pinjaman (Loan Renewal)

> To be implemented after the staged save refactor is complete.  
> Officer should revise SLIK and Agunan data after renewal is created.

### Core Principle

```
Renewal = "start from what we know, flag what must change"
```

Not a blank form, not a blind copy — a smart pre-fill with clear signals about what needs officer attention.

### What Happens to Each Section

| Section | Action | Reason |
|---|---|---|
| Customer link | ✅ Keep same `customer_id` | Same customer |
| Business info | ✅ Copy as-is | Rarely changes dramatically |
| Employment info | ✅ Copy as-is | Officer updates if needed after visit |
| Loan amount/term/rate | ❌ Clear — must re-enter | New loan = new terms |
| SLIK | ⚠️ Copy with `is_verified = false` | Must verify — loans change over time |
| Cash Flow | ✅ Copy as starting point | Income patterns similar, officer adjusts |
| Neraca | ✅ Copy as starting point | Good baseline, officer updates |
| Collateral | ✅ Re-attach same collateral records via pivot | Standalone records persist permanently |
| Collateral pivot price | Pre-filled from previous evaluation's pivot value, editable | Values may change |
| Scoring | ❌ Don't copy | Always recalculated fresh |
| `approval_status` | Reset to `draft` | New application |
| `current_stage` | Reset to `data` | Start from stage 1 |
| `stage_warnings` | Set `['slik', 'agunan']` automatically | Force re-review of critical stages |
| `renewed_from_id` | Set to previous evaluation ID | Audit trail |

### SLIK Handling

Each copied SLIK entry gets `is_verified = false`. In the SLIK form, unverified entries show a warning:

```
⚠️  BRI — Rp 50jt  (dari evaluasi Jun 2024 — perlu diverifikasi)
    Outstanding: Rp 32jt — update sesuai SLIK terbaru
                                      [Edit] [Konfirmasi] [Hapus]

✓   Mandiri — Rp 30jt  (dikonfirmasi)
                                      [Edit] [Hapus]
```

Officer must **Edit**, **Hapus** (if paid off), or **Konfirmasi** each entry.  
"Lanjut ke Cash Flow" is disabled until all SLIK entries are verified.

### Collateral Handling

Since collaterals are standalone records, nothing needs to be copied.  
The Agunan stage re-attaches the same collateral records to the new evaluation via the pivot.  
Market value on the pivot is pre-filled from the **previous evaluation's pivot price** and is editable.

```
✓ SHM | Jl. Mawar No. 5
  Nilai Pasar: [ 250,000,000 ]  ← from previous evaluation, editable
  Nilai Bank:   200,000,000    ← auto 80%
```

No `is_verified` flag needed — standalone collateral records are always valid.

### Job/Employment Change

Copy job/employment data as-is — officer knows from their customer visit what changed.  
Show a reminder banner at the top of Stage 1:

```
📋 Evaluasi Perpanjangan
Data berikut disalin dari evaluasi sebelumnya (Jun 2024).
Periksa dan perbarui jika ada perubahan sebelum melanjutkan.
```

**Guard for fundamental job type change:**  
If customer changed from Karyawan → Wirausaha (or vice versa), renewal is the wrong tool — the loan scheme, scoring components, and cash flow structure all change. Show a prompt before creating the renewal:

```
"Apakah status pekerjaan/usaha nasabah masih sama seperti evaluasi sebelumnya?"
[Ya, lanjutkan perpanjangan]   [Tidak, buat evaluasi baru]
```

### When to Use Renewal vs Fresh Evaluation

| What changed | Use renewal? |
|---|---|
| Loan amount/term | ✅ Yes |
| Salary increased | ✅ Yes |
| New external loan added | ✅ Yes |
| Collateral re-valued | ✅ Yes |
| Same job, different company | ✅ Yes — update company details |
| Job type changed (employee ↔ entrepreneur) | ❌ No — start fresh |
| Business closed, new one opened | ❌ No — start fresh |

### Migration Additions

```php
// external_loans table — SLIK verification for renewals
$table->boolean('is_verified')->default(true);
// false for SLIK entries copied from a previous evaluation; must be re-confirmed

// evaluations table
$table->unsignedBigInteger('renewed_from_id')->nullable();
$table->foreign('renewed_from_id')->references('id')->on('evaluations');
// Links renewal to its source evaluation for audit trail

// NOTE: No is_verified needed on collaterals table
// Collaterals are standalone records — re-attached to new evaluation via pivot
// Pivot price is pre-filled from previous evaluation's value and editable
```

### Route

```php
Route::post('/evaluations/{evaluation}/renew', [EvaluationController::class, 'renew'])
     ->name('evaluations.renew');
```

### Entry Point (Index Dropdown)

```
[🔄 Perpanjang Pinjaman]   ← shown at bottom of dropdown for approved evaluations only
```

Only show for evaluations with `approval_status = 'approved'` — no point renewing a draft or rejected evaluation.

---

## Feature: Standalone Collateral Survey (Agunan)

> Replaces the current approach of entering collateral inside the evaluation form.  
> To be built as a separate module before the Agunan evaluation stage.

### Core Principle

Collateral survey (field work) and loan evaluation (office work) are two separate activities.  
Separate them completely — survey first, reference in evaluation.

```
AO visits property → creates collateral record (GPS, photos, details)
                   ↓
Later, during evaluation → selects from existing collateral records → enters price only
```

### Who Can Survey / Use

Any AO can survey any collateral. All records are shared across the system.  
Each record shows who surveyed it so officers know who to ask if questions arise.

**No price stored on the collateral record** — price always fluctuates and is entered at evaluation time, not survey time.

### Data Model

#### `collaterals` table — static survey data only

```php
// Everything captured in the field — never changes after survey
$table->string('type');                    // 'certificate' | 'vehicle'
$table->string('owner_name');
$table->string('owner_ktp')->nullable();
$table->decimal('latitude', 10, 7)->nullable();
$table->decimal('longitude', 10, 7)->nullable();
$table->string('location_address')->nullable();
$table->string('village')->nullable();
$table->string('district')->nullable();
$table->string('regency')->nullable();
$table->string('province')->nullable();

// Certificate-specific
$table->string('proof_type')->nullable();  // SHM, SHGB, etc.
$table->string('proof_number')->nullable();
$table->string('proof_date')->nullable();
$table->decimal('property_surface_area', 10, 2)->nullable();
$table->decimal('property_building_area', 10, 2)->nullable();
$table->string('peruntukan_tanah')->nullable();
$table->decimal('lebar_jalan', 8, 2)->nullable();
// ... other certificate fields

// Vehicle-specific
$table->string('vehicle_brand')->nullable();
$table->string('vehicle_model')->nullable();
$table->string('vehicle_year')->nullable();
$table->string('vehicle_plate_number')->nullable();
$table->string('vehicle_frame_number')->nullable();
$table->string('vehicle_engine_number')->nullable();

// Photos
$table->string('image_proof')->nullable();
$table->string('property_image_1')->nullable();
$table->string('property_image_2')->nullable();
$table->string('property_image_3')->nullable();
$table->string('property_image_4')->nullable();
$table->string('vehicle_image_1')->nullable();
$table->string('vehicle_image_2')->nullable();

// Valuation — set during survey, used as default when attached to evaluation
$table->decimal('market_value', 15, 2)->nullable(); // AO's on-site estimate
$table->decimal('bank_value', 15, 2)->nullable();   // auto-calculated on save

// Survey metadata
$table->foreignId('surveyed_by')->constrained('users'); // AO who did the survey
$table->date('survey_date');
$table->enum('status', ['draft', 'surveyed'])->default('draft');
```

#### `evaluation_collateral` pivot — evaluation-specific valuation

```php
$table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
$table->foreignId('collateral_id')->constrained();
$table->decimal('market_value', 15, 2)->nullable();
// Pre-filled from collateral.market_value — editable per evaluation
$table->decimal('bank_value', 15, 2)->nullable();
// Auto-calculated from pivot market_value (80% cert / 50% vehicle)
$table->primary(['evaluation_id', 'collateral_id']);
```

### Routes

```php
// Collateral survey — standalone module
Route::resource('collaterals', CollateralController::class);
// GET  /collaterals          → index (search all)
// GET  /collaterals/create   → survey form
// POST /collaterals          → save survey
// GET  /collaterals/{id}/edit → edit survey
// PUT  /collaterals/{id}     → update survey

// Evaluation Agunan stage — attach/detach collaterals
Route::post('/evaluations/{evaluation}/collaterals/{collateral}/attach',
    [EvaluationController::class, 'attachCollateral'])->name('evaluations.collaterals.attach');
Route::delete('/evaluations/{evaluation}/collaterals/{collateral}/detach',
    [EvaluationController::class, 'detachCollateral'])->name('evaluations.collaterals.detach');
Route::patch('/evaluations/{evaluation}/collaterals/{collateral}/value',
    [EvaluationController::class, 'updateCollateralValue'])->name('evaluations.collaterals.value');
```

### Agunan Stage UI Flow

```
[Cari Agunan]: [ ketik nama pemilik... ]

┌──────────────────────────────────────────────────┐
│ 📄 SHM | Jl. Mawar No. 5, Mojokerto             │
│ Pemilik: Ahmad Subroto | Luas: 120m²            │
│ Disurvei oleh: Budi AO — 15 Sep 2024           │
│                                      [Pilih]    │
└──────────────────────────────────────────────────┘
┌──────────────────────────────────────────────────┐
│ 🚗 Honda Beat 2020 — B 1234 XYZ                 │
│ Pemilik: Ahmad Subroto                          │
│ Disurvei oleh: Rina AO — 10 Okt 2024          │
│                                      [Pilih]    │
└──────────────────────────────────────────────────┘

[+ Survey Agunan Baru]  ← creates a collateral record then attaches it
```

After selecting a collateral:
```
✓ SHM | Jl. Mawar No. 5
  Nilai Pasar: [ 250,000,000 ]  ← pre-filled from survey, editable
  Nilai Bank:    200,000,000    ← auto (80%), updates as market value changes
                               [Lepas dari evaluasi]
```

If officer changes the market value, bank value recalculates immediately.
The updated values are saved to the pivot — the original survey value on
the collateral record is not changed.

### Effect on Renewal

With standalone collaterals, renewal requires **no copying at all** for collateral data.  
The property record already exists. Officer just:
1. Selects the same collateral again
2. Enters the new/current market value

The `is_verified` flag and collateral copying logic in the renewal section above are **no longer needed**.  
Remove from renewal implementation.

### React Native Field Survey Flow

```
[+ Survey Agunan Baru]
    ↓
Select type: [Sertifikat / Kendaraan]
    ↓
Fill owner details
    ↓
GPS: [Ambil Lokasi Otomatis]  ← native GPS
    ↓
Photos: [Buka Kamera]          ← native camera, multiple shots
    ↓
Fill certificate/vehicle details
    ↓
[Simpan Survey]
    ↓
Record saved → immediately available to all AOs for selection
```

Offline support: if no connection, save locally → sync when back online.

### Index / Management

A separate `/collaterals` index page where management can:
- See all surveyed collateral records
- Filter by type, owner name, surveyor, area
- See which evaluations reference each collateral

### Key Decision Summary

| Decision | Choice |
|---|---|
| Who can survey | Any AO — shared pool |
| Who can use a survey | Any AO |
| Price stored on collateral | ✅ Yes — AO's on-site estimate during survey |
| Price editable at evaluation | ✅ Yes — pre-filled from survey, officer can adjust |
| Which price is used | Pivot value (may differ from survey estimate) |
| Bank value calculated | Auto: 80% certificate, 50% vehicle — recalculates on change |
| Attribution | Show "Disurvei oleh: [AO Name] — [Date]" in search results |

---

## Stage Summary Strings (stage_summaries)

Stored as JSON on the `evaluations` table when each stage is saved.  
Used in collapsed summary cards and the index page dropdown.

| Stage | Example value stored |
|---|---|
| `data` | `"Ahmad Subroto | Rp 150jt | 24bln | Wirausaha - Modal Kerja"` |
| `slik` | `"2 pinjaman | Total Rp 45jt | Kolektibilitas: Lancar"` |
| `cashflow` | `"Net Flow: 2.284.500 | DSR: 32% | Max Loan: ~145jt"` |
| `neraca` | `"Total Aset: 350jt | Modal Usaha: 180jt"` |
| `agunan` | `"2 agunan | SHM + BPKB | Total Bank Value: Rp 200jt"` |
| `scoring` | `"Final Score: 3.8 / 5.0 — Layak"` |

Generated server-side on each stage save and stored as:
```json
{
  "data":     "Ahmad Subroto | Rp 150jt | 24bln | Wirausaha",
  "slik":     "2 pinjaman | Total Rp 45jt | Lancar",
  "cashflow": "Net Flow: 2.284.500 | DSR: 32%",
  "neraca":   "Total Aset: 350jt | Modal: 180jt",
  "agunan":   "SHM + BPKB | Bank Value: Rp 200jt",
  "scoring":  "3.8 / 5.0 — Layak"
}
```

---

## Authorization / Permissions

Using existing Spatie roles. No new roles needed for the refactor.

| Action | Who |
|---|---|
| Create evaluation | AO |
| Fill all stages (data, slik, cashflow, neraca, agunan, scoring) | AO |
| Survey collateral (standalone) | Any AO |
| Select / attach collateral in evaluation | AO |
| Submit evaluation | AO |
| Approve / reject evaluation | Supervisor / Pimpinan |
| Add revision notes | Supervisor / Pimpinan |
| View all evaluations | Supervisor / Pimpinan / Admin |
| Print | AO + Supervisor + Admin |
| Renew evaluation | AO (on approved evaluations only) |
| Manage users | Admin |

---

## Existing Data Migration Path

Current state: `collaterals` table has `evaluation_id` as a foreign key — collaterals are children of evaluations.  
Target state: `collaterals` are standalone records linked to evaluations via `evaluation_collateral` pivot.

### Migration Steps

```php
// Step 1: Add new columns to collaterals table
Schema::table('collaterals', function (Blueprint $table) {
    $table->foreignId('surveyed_by')->nullable()->constrained('users');
    $table->date('survey_date')->nullable();
    $table->enum('status', ['draft', 'surveyed'])->default('surveyed');
    // market_value and bank_value already exist — keep as survey estimate
});

// Step 2: Back-fill new columns from existing evaluation data
DB::statement("
    UPDATE collaterals c
    JOIN evaluations e ON c.evaluation_id = e.id
    SET c.surveyed_by = e.user_id,
        c.survey_date = e.evaluation_date,
        c.status = 'surveyed'
");

// Step 3: Create evaluation_collateral pivot table
Schema::create('evaluation_collateral', function (Blueprint $table) {
    $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
    $table->foreignId('collateral_id')->constrained();
    $table->decimal('market_value', 15, 2)->nullable();
    $table->decimal('bank_value', 15, 2)->nullable();
    $table->primary(['evaluation_id', 'collateral_id']);
});

// Step 4: Populate pivot from existing evaluation_id relationships
DB::statement("
    INSERT INTO evaluation_collateral (evaluation_id, collateral_id, market_value, bank_value)
    SELECT evaluation_id, id, market_value, bank_value
    FROM collaterals
    WHERE evaluation_id IS NOT NULL
");

// Step 5: Make evaluation_id nullable (prepare for removal — don't remove yet)
Schema::table('collaterals', function (Blueprint $table) {
    $table->dropForeign(['evaluation_id']);
    $table->unsignedBigInteger('evaluation_id')->nullable()->change();
});

// Step 6: After verifying pivot data in production, drop the column
// Schema::table('collaterals', function (Blueprint $table) {
//     $table->dropColumn('evaluation_id');
// });
```

> [!CAUTION]
> Run Step 6 only after confirming all pivot data is correct in production. Keep it commented out until ready.

> [!NOTE]
> The existing `market_value` and `bank_value` on the collaterals table serve as the survey estimate going forward. The pivot values are the evaluation-specific prices.

---

## Feature: Supervisor Approval Workflow

> Implemented after the officer staged-save refactor is complete.

### Core Principle

- Supervisor reviews the **print view only** — read-only, no access to input forms
- After reviewing, supervisor takes one of two actions: **Setujui** or **Tolak**
- Each action opens a focused form to capture the decision details

### Supervisor View

**Review Queue** — only shows `submitted` evaluations:
```
Perlu Disetujui (3)

Ahmad Subroto   Rp 150jt  Wirausaha  AO: Budi   2 jam lalu   [Tinjau]
Siti Rahayu     Rp 75jt   Karyawan   AO: Rina   1 hari lalu  [Tinjau]
Joko Widodo     Rp 200jt  Wirausaha  AO: Budi   2 hari lalu  [Tinjau]
```

**[Tinjau]** opens the print view of that evaluation.

**Pipeline view** — all evaluations, status only (no draft details):
```
Ahmad Subroto   Rp 150jt  ✅ Submitted    AO: Budi
Dewi Sartika    Rp 50jt   → Cash Flow     AO: Rina   [3/6]
Bambang H.      Rp 120jt  → SLIK          AO: Andi   [2/6]
```

Supervisor can see pipeline progress without accessing draft form data.

### Approval Form (when Setujui is clicked)

```
┌─────────────────────────────────────────────┐
│ Persetujuan Pinjaman                        │
│                                             │
│ Jumlah Diajukan:   Rp 150,000,000  (read)  │
│ Jumlah Disetujui:  [_______________]        │
│                                             │
│ Tenor Disetujui:   [24] bulan              │
│ Bunga Disetujui:   [12] %                  │
│                                             │
│ Catatan / Syarat:                           │
│ [Pengikatan agunan selesai dalam 7 hari ]   │
│                                             │
│ Disetujui oleh:  Pak Hendra  (auto)        │
│ Tanggal:         03 Oct 2026 (auto)        │
│                                             │
│             [Konfirmasi Persetujuan]        │
└─────────────────────────────────────────────┘
```

All fields except "Jumlah Diajukan" are editable — committee may approve a different amount, term, or rate than what was evaluated.

### Rejection Form (when Tolak is clicked)

```
┌─────────────────────────────────────────────┐
│ Penolakan Pinjaman                          │
│                                             │
│ Alasan Penolakan:                           │
│ ○ Agunan tidak mencukupi                    │
│ ○ Arus kas tidak mendukung angsuran         │
│ ○ Riwayat kredit buruk (SLIK)              │
│ ○ Dokumen tidak lengkap                     │
│ ○ Usaha dinilai tidak layak                 │
│ ○ Melebihi BMPK                            │
│ ○ Lainnya: [_________________________]      │
│                                             │
│ Keterangan tambahan:                        │
│ [_______________________________________]   │
│                                             │
│ Ditolak oleh:  Pak Hendra  (auto)          │
│ Tanggal:       03 Oct 2026 (auto)          │
│                                             │
│             [Konfirmasi Penolakan]          │
└─────────────────────────────────────────────┘
```

### Status Flow

```
draft → [stages] → submitted → approved
                          ↘  → rejected
```

| Status | Officer can edit | Supervisor can review | Supervisor can decide |
|---|---|---|---|
| `draft` | ✅ Yes | ❌ No (pipeline count only) | ❌ No |
| `submitted` | ❌ Locked | ✅ Full print view | ✅ Yes |
| `approved` | ❌ Locked | ✅ Full print view | ❌ Already decided |
| `rejected` | ❌ Locked | ✅ Full print view | ❌ Already decided |

> [!NOTE]
> Rejected evaluations are locked. If the customer reapplies, officer starts a fresh evaluation (or uses renewal if the reason was minor).

### AO Notification on Decision

```
Approved → AO notified: "Evaluasi Ahmad Subroto disetujui Rp 120jt oleh Pak Hendra"
Rejected → AO notified: "Evaluasi Ahmad Subroto ditolak: Agunan tidak mencukupi"
```

Notification links directly to the print view where the decision + reason is visible.

### Database Additions

```php
// evaluations table
$table->decimal('approved_amount', 15, 2)->nullable();
$table->integer('approved_term_months')->nullable();
$table->decimal('approved_interest_rate', 5, 2)->nullable();
$table->text('approval_notes')->nullable();     // syarat/kondisi persetujuan

$table->string('rejection_reason')->nullable(); // selected from standard list
$table->text('rejection_notes')->nullable();    // free text keterangan

$table->foreignId('reviewed_by')->nullable()->constrained('users');
$table->timestamp('reviewed_at')->nullable();
```

### Standard Rejection Reasons (stored as string key)

| Key | Label |
|---|---|
| `agunan_kurang` | Agunan tidak mencukupi |
| `arus_kas` | Arus kas tidak mendukung angsuran |
| `kredit_buruk` | Riwayat kredit buruk (SLIK) |
| `dokumen` | Dokumen tidak lengkap |
| `usaha` | Usaha dinilai tidak layak |
| `bmpk` | Melebihi BMPK |
| `lainnya` | Lainnya |

### Routes

```php
// Supervisor approval actions
Route::post('/evaluations/{evaluation}/approve', [ApprovalController::class, 'approve'])
     ->name('evaluations.approve');
Route::post('/evaluations/{evaluation}/reject',  [ApprovalController::class, 'reject'])
     ->name('evaluations.reject');

// API (for React Native supervisor view)
Route::post('/api/evaluations/{id}/approve', [ApiApprovalController::class, 'approve']);
Route::post('/api/evaluations/{id}/reject',  [ApiApprovalController::class, 'reject']);
```

### File Structure Additions

```
app/Http/Controllers/
├── ApprovalController.php         (approve, reject methods)
└── Api/
    └── ApprovalController.php     (API version)

resources/views/
└── approvals/
    ├── queue.blade.php            (supervisor review queue)
    ├── pipeline.blade.php         (all evaluations pipeline view)
    ├── approve-form.blade.php     (approval decision form)
    └── reject-form.blade.php      (rejection decision form)
```
