# Evaluation Form Refactor Plan (v2 Architecture)
> Revised October 2026 after architecture review.
> Previous version: `.plan/archive/evaluation-refactor-plan.2026-10-03.bak.md`
> Targets: `puriapps-new` web (Laravel 12 + Livewire 4) and Flutter mobile app.

---

## Overview

Replace the monolithic evaluation form (6,067-line `create.blade.php` + 1,949-line `form-script.blade.php`) with a **Sequential Reveal + Staged Save** architecture.

- **Web:** Livewire 4 components, one per stage (already installed).
- **Mobile:** Flutter app via a Sanctum-authenticated JSON API.
- **Shared core:** stage services, FormRequests, API Resources, Policy. One source of truth for validation, calculation and authorization.

---

## Key Decisions

| Decision | Choice | Reason |
|---|---|---|
| Web UI technology | **Livewire 4** (Alpine only for small helpers) | Server-side live calculation, so no JS duplicates of the formulas |
| Stage progress tracking | **Per-stage completion** (`stage_completed_at` JSON) | A single `current_stage` breaks with renewal and backward edits |
| Stage data storage | **1:1 tables per stage** (cashflow, balance sheet) | Natural staged save, slim main table, lazy loading per stage |
| Stage summaries | **Structured JSON values**, formatted by client | No locale-formatted text in the DB; Flutter and Blade format themselves |
| Upstream edit invalidates downstream? | No, soft warning only | Small fixes should not force full redo |
| Formulas location | **PHP services are authoritative** | Single source for web and mobile |
| Validation | **Shared FormRequests** for web and API | No duplicate rules |
| Authorization | **`EvaluationV2Policy`** using the **existing v1 Spatie permissions** | Same people can do the same things as today |
| Formulas | **Identical to v1** — ported from `form-script.blade.php`, `EvaluationController@store/update`, `CreditScoringService` | Only layout and flow change; numbers must match v1 |
| Access & approval | **Identical to v1** permissions and status flow (see *v1 Parity Rules*) | Same people approve as today |
| Approval outcomes | v1 `approved` / `rejected` + **Kembalikan** (pending → draft with note) | Adds send-back without a new status value |
| Audit | `spatie/laravel-activitylog` + submit snapshot | Lending decisions must be traceable |
| Interest rate unit | **Stored as percent** (`12.00` = 12%) | Services divide by 100 internally |
| Mobile framework | **Flutter** | Most officer phones are Android 8 (API 26) |
| Mobile v1 scope | Collateral survey + evaluation list/status + supervisor approval | Survey is field work; evaluation is office work |
| Offline | **Collateral survey only** | Evaluations stay online-only to avoid sync conflicts |
| v1 cleanup | **Archive (rename) v1 tables, never drop** | Historical data is kept |

---

## v1 Parity Rules (source of truth)

> v2 changes the **layout and the save flow**. It must **not** change formulas or who can do what.
> When this plan and v1 disagree on a formula or permission, **v1 wins**.

### Formulas

- Port every calculation from v1 exactly: `resources/views/evaluations/partials/form-script.blade.php`, server-side calculations in `EvaluationController@store` / `@update`, and `app/Services/CreditScoringService.php`.
- Same rounding, same units, same edge cases. Formulas shown in this plan are illustrative only.
- Phases 2 and 5 must pass a **parity test**: real v1 evaluations recalculated by v2 services give the same results.

### Permissions (existing Spatie permissions — no new roles or permissions)

| Permission | Used for | Roles today (from DB) |
|---|---|---|
| `view evaluations` | open evaluation pages | Admin, Kabag, AO, Direksi, Kepala Kantor Kas, Admin Kredit, HRD |
| `view all data` | list shows **all** evaluations (otherwise only own `user_id`) | Admin, Kabag, Direksi, Admin Kredit, HRD |
| `create evaluations` | create, send for approval | Admin, Kabag, AO, HRD |
| `update evaluations` | edit draft, pull back pending → draft | Admin, Kabag, AO, Admin Kredit, HRD |
| `approve evaluations` | approve / reject / revoke decision / Kembalikan | **Kabag** (remove from HRD — see Decisions) |
| `delete evaluations` | soft delete, restore | Admin, HRD |
| `restore evaluations` | see deleted list | Admin, HRD |

Always check **permissions**, never role names (v1 only uses a role name for the Admin readonly exception below). Role → permission mapping stays managed in the existing Role screen.

### Status flow (same values as v1)

```
draft ──[Kirim: create evaluations]──► pending ──[approve evaluations]──► approved
  ▲                                      │  │                              rejected
  │                                      │  └──[Kembalikan + note]──► draft     │
  └──[Tarik kembali: update evaluations]─┘                                      │
                                         ▲                                      │
                                         └──[Batalkan keputusan ≤ 24 jam]───────┘
```

| Rule | v1 behavior (kept) | v2 addition |
|---|---|---|
| Send for approval | `draft → pending`, needs `create evaluations` | Also requires all stages completed and no stage warnings |
| Pull back | `pending → draft`, needs `update evaluations` | — |
| Decide | `pending → approved/rejected`, needs `approve evaluations`; saves `approval_note`, `approved_amount`, `approved_tenor`, `approved_interest_rate`, `approval_user_id` | Optional standard rejection reason |
| Revoke decision | `approved/rejected → pending` within **24 hours**, needs `approve evaluations`; clears decision fields | Window measured from `decided_at` (v1 used `updated_at`, which resets on any save) |
| Kembalikan | — | `pending → draft` by approver, note required, shown to AO |
| Edit | Only when `draft`; anyone with `update evaluations` | **Changed:** only the **assigned AO** (`user_id`) with `update evaluations`, status `draft` |
| Non-draft view | Approver opens form **read-only**; users with role `Admin` are not forced read-only; others redirected | Same, via print/read-only stage view |
| Notifications | `EvaluationNotification` marquee: "AO {name} baru saja mengirim persetujuan evaluasi an. {customer}" / "{name} baru saja menyetujui/menolak evaluasi an. {customer}" | Same messages; FCM push added for Flutter |
| Delete / restore | Soft delete; `delete evaluations` | Same |
| Assigned AO | `user_id` chosen from the AO list on create | Same |

> [!IMPORTANT]
> **Decision (Phase 0):** v1 lets anyone with `update evaluations` edit any draft. v2 restricts edit, send and pull back to the **assigned AO** (`evaluations_v2.user_id`). Approvers act only through the approval actions.

---

## Build Strategy

Build v2 **alongside** v1. Never modify v1 files or tables during development.

```
1. Build v2 under temporary routes (/evaluations-v2/)  — v1 fully functional
2. Validate: run both in parallel, compare outputs for the same customers
3. Swap routes: v2 becomes /evaluations/, v1 routes removed
4. Archive: rename v1 tables to archived_*, delete v1 views/controller methods
```

### Database isolation

| v1 table (untouched) | v2 table (new) |
|---|---|
| `evaluations` | `evaluations_v2` |
| (columns in `evaluations`) | `evaluation_v2_cashflows`, `evaluation_v2_balance_sheets` |
| `external_loans` | `evaluation_v2_loans` |
| `collaterals` | `collaterals_v2` + `collateral_v2_photos` |
| — | `collateral_evaluation_v2` (pivot) |
| — | `evaluation_v2_scores` |
| — | `evaluation_v2_reviews` |

> [!IMPORTANT]
> No migration in this plan alters a v1 table. The old "add pivot to v1 `collaterals`" migration path is **removed**. If v1 collaterals should be reusable in v2, use the optional one-way import command (see v1 Archive section).

---

## Stages

| # | Key | Saves to | Calculation |
|---|---|---|---|
| 1 | `data` | `evaluations_v2` core fields + `evaluation_v2_guarantors` | none |
| 2 | `slik` | `evaluation_v2_loans` (per item) | SlikCalculatorService (sanity check) |
| 3 | `cashflow` | `evaluation_v2_cashflows` | CashFlow + LoanCalculatorService (DSR, max loan) |
| 4 | `neraca` | `evaluation_v2_balance_sheets` + `evaluation_v2_custom_assets` | DAR, DER, modal usaha, total aset (uses SLIK totals) |
| 5 | `agunan` | `collateral_evaluation_v2` pivot | coverage ratio |
| 6 | `scoring` | `evaluation_v2_scores` | CreditScoringService → final score |

Print is **not a stage**. It is always accessible. Submission status lives in `approval_status`, not in the stage list.

### Sequential reveal (single page)

```
[✓ Data & Pinjaman]  Ahmad Subroto | Rp 150jt | 24bln      [Edit]
[✓ SLIK]             2 pinjaman | Rp 45jt | Lancar         [Edit]
[▼ Cash Flow]        ← open, editable
[🔒 Neraca]
[🔒 Agunan]
[🔒 Scoring]
[🖨️ Print]           always available
```

### Stage status (per-stage completion)

```php
// app/Models/EvaluationV2.php
public const STAGE_ORDER = ['data', 'slik', 'cashflow', 'neraca', 'agunan', 'scoring'];

public const STAGE_LABELS = [
    'data' => 'Data & Pinjaman', 'slik' => 'SLIK', 'cashflow' => 'Cash Flow',
    'neraca' => 'Neraca', 'agunan' => 'Agunan', 'scoring' => 'Scoring',
];

protected $casts = [
    'stage_completed_at' => 'array',   // ['data' => '2026-10-03 10:00:00', ...]
    'stage_warnings'     => 'array',   // ['cashflow', 'scoring']
    'stage_summaries'    => 'array',
    'submitted_snapshot' => 'array',
];

public function isStageCompleted(string $stage): bool
{
    return isset(($this->stage_completed_at ?? [])[$stage]);
}

/** 'completed' | 'warning' | 'open' | 'locked' */
public function getStageStatus(string $stage): string
{
    if ($this->isStageCompleted($stage)) {
        return in_array($stage, $this->stage_warnings ?? [], true) ? 'warning' : 'completed';
    }

    $index = array_search($stage, self::STAGE_ORDER, true);
    $prev  = $index === 0 ? null : self::STAGE_ORDER[$index - 1];

    return ($prev === null || $this->isStageCompleted($prev)) ? 'open' : 'locked';
}

/** Furthest open stage — used for "Lanjutkan" button and list badges */
public function currentStage(): ?string
{
    foreach (self::STAGE_ORDER as $stage) {
        if (! $this->isStageCompleted($stage)) return $stage;
    }
    return null; // all stages complete — ready to submit
}

public function isEditable(): bool
{
    return $this->approval_status === 'draft';   // v1 rule
}

public function canSubmit(): bool
{
    return $this->isEditable()
        && $this->currentStage() === null
        && empty($this->stage_warnings);
}
```

Status icons: ✓ completed · ⚠️ warning (completed but upstream changed) · → open · 🔒 locked · 🖨️ print.

Re-saving an earlier stage **never** un-completes later stages; it only adds warnings (below).

---

## Stage Warning System

When a stage is re-saved with changes that affect downstream **completed** stages, those stages get a warning. Re-saving the warned stage clears it.

```php
// app/Services/StageWarningService.php
// ⚠️ Never compare stage names as strings ('agunan' < 'cashflow' alphabetically).

private const DEPENDENCIES = [
    // changed stage => [field (or '*') => affected downstream stages]
    'data' => [
        'loan_amount'      => ['cashflow', 'scoring'],
        'loan_term_months' => ['cashflow', 'scoring'],
        'loan_interest_rate' => ['cashflow', 'scoring'],
        'loan_scheme'      => ['scoring'],
    ],
    'slik'     => ['*' => ['cashflow', 'neraca', 'scoring']],
    'cashflow' => ['*' => ['scoring']],
    'neraca'   => ['*' => ['scoring']],
    'agunan'   => ['*' => ['scoring']],
];

public function setWarnings(EvaluationV2 $evaluation, string $changedStage, array $changedFields): void
{
    $rules    = self::DEPENDENCIES[$changedStage] ?? [];
    $affected = $rules['*'] ?? [];
    foreach ($changedFields as $field) {
        $affected = array_merge($affected, $rules[$field] ?? []);
    }

    $warnings = $evaluation->stage_warnings ?? [];
    foreach (array_unique($affected) as $stage) {
        if ($evaluation->isStageCompleted($stage)) $warnings[] = $stage;
    }

    $evaluation->update(['stage_warnings' => array_values(array_unique($warnings))]);
}

public function clearWarning(EvaluationV2 $evaluation, string $stage): void
{
    $evaluation->update([
        'stage_warnings' => array_values(array_diff($evaluation->stage_warnings ?? [], [$stage])),
    ]);
}
```

Submission is blocked while any warning remains.

---

## Database Schema

> [!NOTE]
> Before writing the cashflow and balance sheet migrations, **read the existing `evaluations` migration(s)** and copy the exact cashflow/neraca column names and types into the new 1:1 tables.

### `evaluations_v2` — core, status, approval (slim, used by lists)

```php
Schema::create('evaluations_v2', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_id')->constrained();
    $table->foreignId('user_id')->constrained();              // assigned AO (picked from AO list, like v1)
    $table->string('application_id')->unique();
    $table->date('evaluation_date');

    // Loan request (interest rate stored as percent: 12.00 = 12%)
    $table->decimal('loan_amount', 15, 2)->nullable();
    $table->integer('loan_term_months')->nullable();
    $table->decimal('loan_interest_rate', 5, 2)->nullable();
    $table->string('loan_scheme')->nullable();
    $table->string('entrepreneurship_status')->nullable();
    // ... other data-stage fields (employment/business) copied from v1

    // Stage tracking
    $table->json('stage_completed_at')->nullable();
    $table->json('stage_warnings')->nullable();
    $table->json('stage_summaries')->nullable();

    // Status — same values as v1: draft | pending | approved | rejected
    $table->string('approval_status')->default('draft')->index();
    $table->timestamp('submitted_at')->nullable();
    $table->json('submitted_snapshot')->nullable();           // key numbers frozen at send

    // Decision — same column names and meaning as v1 (copy exact types from v1 migration)
    $table->text('approval_note')->nullable();
    $table->decimal('approved_amount', 15, 2)->nullable();
    $table->integer('approved_tenor')->nullable();
    $table->decimal('approved_interest_rate', 5, 2)->nullable();
    $table->foreignId('approval_user_id')->nullable()->constrained('users');
    $table->timestamp('decided_at')->nullable();             // 24h revoke window
    $table->string('rejection_reason')->nullable();          // optional standard reason key

    // Renewal
    $table->foreignId('renewed_from_id')->nullable()->constrained('evaluations_v2');

    $table->timestamps();
    $table->softDeletes();                                   // v1 supports delete + restore
    $table->index(['user_id', 'approval_status']);
});
```

### `evaluation_v2_cashflows` (1:1)

```php
Schema::create('evaluation_v2_cashflows', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->unique()->constrained('evaluations_v2')->cascadeOnDelete();
    // ... cashflow input columns copied from v1 evaluations
    // Calculated (authoritative, written by CashFlowStageService)
    $table->decimal('net_cash_flow', 15, 2)->nullable();
    $table->decimal('dsr', 6, 2)->nullable();
    $table->decimal('max_loan', 15, 2)->nullable();
    $table->decimal('proposed_installment', 15, 2)->nullable();
    $table->timestamps();
});
```

### `evaluation_v2_balance_sheets` (1:1)

```php
Schema::create('evaluation_v2_balance_sheets', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->unique()->constrained('evaluations_v2')->cascadeOnDelete();
    // ... neraca input columns copied from v1 evaluations
    // Calculated
    $table->decimal('total_assets', 15, 2)->nullable();
    $table->decimal('modal_usaha', 15, 2)->nullable();
    $table->decimal('dar', 6, 2)->nullable();
    $table->decimal('der', 6, 2)->nullable();
    $table->timestamps();
});
```

### `evaluation_v2_loans` (SLIK)

```php
Schema::create('evaluation_v2_loans', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
    $table->string('bank_name');
    $table->decimal('original_amount', 15, 2);
    $table->decimal('outstanding_balance', 15, 2);
    $table->string('collectibility');
    $table->decimal('interest_rate', 5, 2)->nullable();      // percent
    $table->string('interest_method')->nullable();            // anuitas | flat
    $table->integer('term_months')->nullable();
    $table->date('realization_date')->nullable();
    $table->date('maturity_date')->nullable();
    $table->decimal('installment_amount', 15, 2)->nullable(); // officer-confirmed value
    $table->boolean('is_verified')->default(true);           // false when copied by renewal
    $table->timestamps();
});
```

### `evaluation_v2_scores`

```php
Schema::create('evaluation_v2_scores', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
    $table->string('component');          // character | capacity | capital | condition | collateral
    $table->decimal('score', 5, 2);
    $table->decimal('weight', 5, 2);
    $table->decimal('weighted_score', 5, 2);
    $table->text('notes')->nullable();
    $table->timestamps();
    $table->unique(['evaluation_v2_id', 'component']);
});
```

### `evaluation_v2_guarantors` (Penjamin — same fields as v1 `guarantors`)

```php
Schema::create('evaluation_v2_guarantors', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
    // ... copy every column from the v1 guarantors migration
    $table->timestamps();
});
```

### `evaluation_v2_custom_assets` (same fields as v1 `customAssets`)

```php
Schema::create('evaluation_v2_custom_assets', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
    $table->string('name');
    $table->string('type');
    $table->decimal('estimated_price', 15, 2)->default(0);
    // ... any other v1 columns
    $table->timestamps();
});
```

> [!IMPORTANT]
> v2 must store **every field v1 stores** (evaluations, external loans, collaterals, guarantors, custom assets, scores, economic sector, non-bank third party, etc.). Phase 1 includes a field-by-field checklist against v1 `store()`.

### `collaterals_v2` (standalone survey)

```php
Schema::create('collaterals_v2', function (Blueprint $table) {
    $table->id();
    $table->uuid('client_uuid')->nullable()->unique();   // idempotent offline sync from Flutter
    $table->string('type');                               // certificate | vehicle
    $table->string('owner_name')->index();
    $table->string('owner_ktp')->nullable();

    // Location
    $table->decimal('latitude', 10, 7)->nullable();
    $table->decimal('longitude', 10, 7)->nullable();
    $table->string('location_address')->nullable();
    $table->string('village')->nullable();
    $table->string('district')->nullable();
    $table->string('regency')->nullable();
    $table->string('province')->nullable();

    // Certificate
    $table->string('proof_type')->nullable();             // SHM, SHGB, ...
    $table->string('proof_number')->nullable();
    $table->string('proof_date')->nullable();
    $table->decimal('property_surface_area', 10, 2)->nullable();
    $table->decimal('property_building_area', 10, 2)->nullable();
    $table->string('peruntukan_tanah')->nullable();
    $table->decimal('lebar_jalan', 8, 2)->nullable();
    // ... other certificate fields from v1 collaterals

    // Vehicle
    $table->string('vehicle_brand')->nullable();
    $table->string('vehicle_model')->nullable();
    $table->string('vehicle_year')->nullable();
    $table->string('vehicle_plate_number')->nullable();
    $table->string('vehicle_frame_number')->nullable();
    $table->string('vehicle_engine_number')->nullable();

    // Survey-time estimate (default when attached to an evaluation)
    $table->decimal('market_value', 15, 2)->nullable();
    $table->decimal('bank_value', 15, 2)->nullable();     // 80% certificate / 50% vehicle

    // Survey metadata
    $table->foreignId('surveyed_by')->constrained('users');
    $table->date('survey_date');
    $table->string('status')->default('draft');           // draft | surveyed
    $table->timestamps();
});
```

### `collateral_v2_photos`

Replaces the fixed `property_image_1..4`, `vehicle_image_1..2`, `image_proof` columns.

```php
Schema::create('collateral_v2_photos', function (Blueprint $table) {
    $table->id();
    $table->foreignId('collateral_v2_id')->constrained('collaterals_v2')->cascadeOnDelete();
    $table->uuid('client_uuid')->nullable()->unique();    // idempotent upload retry
    $table->string('kind');                               // proof | property | vehicle
    $table->string('path');
    $table->string('thumbnail_path')->nullable();         // generated server-side for lists
    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->timestamps();
});
```

### `collateral_evaluation_v2` (pivot — evaluation-specific price)

```php
Schema::create('collateral_evaluation_v2', function (Blueprint $table) {
    $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
    $table->foreignId('collateral_v2_id')->constrained('collaterals_v2');
    $table->decimal('market_value', 15, 2)->nullable();   // pre-filled from survey, editable
    $table->decimal('bank_value', 15, 2)->nullable();     // auto 80% / 50%
    $table->timestamps();
    $table->primary(['evaluation_v2_id', 'collateral_v2_id']);
});
```

### `evaluation_v2_reviews` (decision history — v2 addition)

Every status change is a row, so send / pull back / decide / revoke / Kembalikan cycles are all kept. The current decision still lives on `evaluations_v2` (v1 columns).

```php
Schema::create('evaluation_v2_reviews', function (Blueprint $table) {
    $table->id();
    $table->foreignId('evaluation_v2_id')->constrained('evaluations_v2')->cascadeOnDelete();
    $table->foreignId('reviewer_id')->constrained('users');
    $table->string('decision');                          // sent | pulled_back | approved | rejected | returned | revoked
    $table->decimal('approved_amount', 15, 2)->nullable();
    $table->integer('approved_tenor')->nullable();
    $table->decimal('approved_interest_rate', 5, 2)->nullable();
    $table->string('rejection_reason')->nullable();      // key from standard list
    $table->text('notes')->nullable();                   // syarat / keterangan / revision notes
    $table->timestamps();
});
```

---

## Backend Architecture

```
app/
├── Models/
│   ├── EvaluationV2.php, EvaluationV2Cashflow.php, EvaluationV2BalanceSheet.php
│   ├── EvaluationV2Loan.php, EvaluationV2Score.php, EvaluationV2Review.php
│   └── CollateralV2.php, CollateralV2Photo.php
├── Policies/
│   ├── EvaluationV2Policy.php
│   └── CollateralV2Policy.php
├── Services/
│   ├── CreditScoringService.php        ✅ exists
│   ├── SlikCalculatorService.php       installment for existing (SLIK) loans
│   ├── LoanCalculatorService.php       installment + max loan for proposed loan
│   ├── StageWarningService.php
│   └── Evaluations/
│       ├── DataStageService.php
│       ├── SlikStageService.php
│       ├── CashFlowStageService.php
│       ├── NeracaStageService.php
│       ├── AgunanStageService.php
│       ├── ScoringStageService.php
│       ├── SubmissionService.php       completeness check, snapshot, status
│       ├── ApprovalService.php         approve / reject / return
│       └── RenewalService.php
├── Http/
│   ├── Requests/EvaluationV2/          shared by Livewire and API
│   │   ├── SaveDataRequest.php, StoreLoanRequest.php, UpdateLoanRequest.php
│   │   ├── SaveCashflowRequest.php, SaveNeracaRequest.php
│   │   ├── AttachCollateralRequest.php, SaveScoringRequest.php
│   │   └── ApproveRequest.php, RejectRequest.php, ReturnRequest.php
│   ├── Resources/V2/
│   │   ├── EvaluationListResource.php  slim: id, customer, amount, status, currentStage, summaries
│   │   ├── EvaluationDetailResource.php
│   │   ├── CashflowResource.php, BalanceSheetResource.php, LoanResource.php
│   │   ├── ScoreResource.php, CollateralResource.php, CollateralListResource.php
│   │   └── ReviewResource.php
│   └── Controllers/Api/V2/             thin JSON controllers
│       ├── AuthController.php, EvaluationController.php, StageController.php
│       ├── CollateralController.php, CollateralPhotoController.php
│       ├── ApprovalController.php, DeviceTokenController.php
│       └── CalculatorController.php
└── Livewire/EvaluationsV2/             web UI (see Web Layer)
```

### Stage service contract

Services never redirect or return views. Both Livewire and API controllers call them.

```php
final class StageResult
{
    public function __construct(
        public readonly EvaluationV2 $evaluation,
        public readonly array $summary,       // structured, e.g. ['net_flow' => 2284500, 'dsr' => 32.0]
        public readonly array $calculations = [],
    ) {}
}

class CashFlowStageService
{
    public function save(EvaluationV2 $evaluation, array $validated): StageResult
    {
        return DB::transaction(function () use ($evaluation, $validated) {
            // 1. Upsert evaluation_v2_cashflows (inputs)
            // 2. Calculate authoritatively (LoanCalculatorService) and store results
            // 3. Detect changed fields → StageWarningService::setWarnings(...)
            // 4. StageWarningService::clearWarning($evaluation, 'cashflow')
            // 5. Set stage_completed_at['cashflow'] = now() (overwritten on every re-save)
            // 6. stage_summaries['cashflow'] = [...]
            // 7. activity()->log('cashflow saved')
        });
    }
}

class SlikStageService
{
    public function storeLoan(EvaluationV2 $evaluation, array $validated): EvaluationV2Loan;
    public function updateLoan(EvaluationV2Loan $loan, array $validated): EvaluationV2Loan;
    public function verifyLoan(EvaluationV2Loan $loan): EvaluationV2Loan;   // renewal "Konfirmasi"
    public function destroyLoan(EvaluationV2Loan $loan): void;
    public function complete(EvaluationV2 $evaluation): StageResult;      // "Lanjut" — fails if unverified loans exist
}

class AgunanStageService
{
    public function attach(EvaluationV2 $evaluation, CollateralV2 $collateral, ?float $marketValue = null): void;
    public function detach(EvaluationV2 $evaluation, CollateralV2 $collateral): void;
    public function updateValue(EvaluationV2 $evaluation, CollateralV2 $collateral, float $marketValue): void;
    public function complete(EvaluationV2 $evaluation): StageResult;      // coverage ratio + summary
}
```

Any per-item change in SLIK or Agunan after the stage is completed triggers `setWarnings` for downstream stages.

### Calculator services (pure math)

```php
class SlikCalculatorService
{
    // Port the SLIK installment logic from v1 form-script.blade.php exactly
    // (same method handling, rounding and units). Sanity check only —
    // the officer's entered installment is always saved.
    public function calculateInstallment(/* same inputs as v1 JS */): float;
}

class LoanCalculatorService
{
    // Port from v1 form-script.blade.php + EvaluationController@store/update exactly.
    public function calculateInstallment(float $principal, float $annualRatePercent, int $termMonths, string $method): array;
    public function calculateMaxLoan(float $netCashFlow, float $rpcRatio, int $termMonths, float $annualRatePercent, string $method): float;
}
```

> [!IMPORTANT]
> If v1 has an inconsistency between its JS and its PHP calculation, record it in Open Items and ask before choosing. Do not "fix" formulas silently.

### Policy (server-side, mirrors v1 permissions)

```php
class EvaluationV2Policy
{
    public function viewAny(User $u): bool { return $u->can('view evaluations'); }

    public function view(User $u, EvaluationV2 $e): bool
    {
        return $u->can('view evaluations')
            && ($u->can('view all data') || $e->user_id === $u->id);
    }

    public function create(User $u): bool { return $u->can('create evaluations'); }

    public function update(User $u, EvaluationV2 $e): bool          // all stage saves — assigned AO only
    { return $u->can('update evaluations') && $e->user_id === $u->id && $e->approval_status === 'draft'; }

    public function viewReadonly(User $u, EvaluationV2 $e): bool    // non-draft form view
    { return $u->can('approve evaluations') && ! $u->hasRole('Admin'); }

    public function send(User $u, EvaluationV2 $e): bool            // draft → pending — assigned AO only
    { return $u->can('create evaluations') && $e->user_id === $u->id && $e->canSubmit(); }

    public function pullBack(User $u, EvaluationV2 $e): bool        // pending → draft — assigned AO only
    { return $u->can('update evaluations') && $e->user_id === $u->id && $e->approval_status === 'pending'; }

    public function decide(User $u, EvaluationV2 $e): bool          // approve / reject / Kembalikan
    { return $u->can('approve evaluations') && $e->approval_status === 'pending'; }

    public function revokeDecision(User $u, EvaluationV2 $e): bool  // approved/rejected → pending
    {
        return $u->can('approve evaluations')
            && in_array($e->approval_status, ['approved', 'rejected'], true)
            && $e->decided_at?->gt(now()->subHours(24));
    }

    public function delete(User $u, EvaluationV2 $e): bool  { return $u->can('delete evaluations'); }
    public function restore(User $u, EvaluationV2 $e): bool { return $u->can('delete evaluations'); } // same as v1

    public function renew(User $u, EvaluationV2 $e): bool
    { return $u->can('create evaluations') && $e->approval_status === 'approved'; }
}
```

List query: `if (! $user->can('view all data')) $query->where('user_id', $user->id);` (same as v1 `EvaluationsTable`).

---

## Web Layer (Livewire 4)

```
app/Livewire/EvaluationsV2/
├── Index.php                 list + filters + stage dropdown (paginated)
├── Create.php                customer select → creates draft → redirect to Show
├── Show.php                  sequential reveal page, hosts stage components
├── Stages/
│   ├── DataStage.php
│   ├── SlikStage.php         per-item add/edit/verify/delete
│   ├── CashflowStage.php     live calc via LoanCalculatorService (wire:model.live.debounce)
│   ├── NeracaStage.php
│   ├── AgunanStage.php       search + attach + inline new survey
│   └── ScoringStage.php
├── PrintView.php             or plain controller + Blade (print CSS)
└── Approvals/
    ├── Queue.php             submitted evaluations
    ├── Pipeline.php          all evaluations, status/stage only
    └── DecisionForm.php      approve / reject / return

app/Livewire/CollateralsV2/
├── Index.php                 search by owner, type, surveyor, area
└── Form.php                  create / edit survey, photo upload
```

- Each stage component validates via the matching FormRequest rules (`(new SaveCashflowRequest)->rules()`), calls the stage service, then emits `stage-saved` so `Show` collapses it and opens the next stage.
- **Live calculation** uses the same PHP calculators on debounced input, so the old `≈` JS approximations are gone.
- The SLIK installment helper may stay as a tiny Alpine snippet for instant feedback; the saved value is the officer's input.
- Authorization: `$this->authorize('update', $evaluation)` in each save action.

### Routes (web)

```php
Route::middleware('auth')->prefix('evaluations-v2')->name('v2.evaluations.')->group(function () {
    Route::get('/',                   Index::class)->name('index');
    Route::get('/create',             Create::class)->name('create');
    Route::get('/{evaluation}',       Show::class)->name('show');      // ?stage=cashflow opens that stage
    Route::get('/{evaluation}/print', PrintView::class)->name('print');
});

Route::middleware(['auth', 'can:approve evaluations'])->prefix('approvals-v2')->name('v2.approvals.')->group(function () {
    Route::get('/',          Queue::class)->name('queue');
    Route::get('/pipeline',  Pipeline::class)->name('pipeline');
});

Route::middleware('auth')->prefix('collaterals-v2')->name('v2.collaterals.')->group(function () {
    Route::get('/',                   CollateralsV2\Index::class)->name('index');
    Route::get('/create',             CollateralsV2\Form::class)->name('create');
    Route::get('/{collateral}/edit',  CollateralsV2\Form::class)->name('edit');
});
```

Stage saves are Livewire actions — no per-stage POST routes needed on the web side.

---

## API Layer (Sanctum, for Flutter)

Requires: `composer require laravel/sanctum`, `php artisan install:api`.

```php
// routes/api.php
Route::prefix('v2')->group(function () {
    Route::post('/auth/login',  [AuthController::class, 'login']);           // returns token

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me',           [AuthController::class, 'me']);
        Route::post('/device-tokens', [DeviceTokenController::class, 'store']); // FCM

        // Evaluations — lazy loading: slim list, detail and stages on demand
        Route::get('/evaluations',                 [EvaluationController::class, 'index']);   // paginated, ?status=&search=
        Route::post('/evaluations',                [EvaluationController::class, 'store']);
        Route::get('/evaluations/{evaluation}',    [EvaluationController::class, 'show']);    // core + summaries + statuses
        Route::get('/evaluations/{evaluation}/print', [EvaluationController::class, 'print']);
        Route::get('/evaluations/{evaluation}/stages/{stage}',   [StageController::class, 'show']);
        Route::patch('/evaluations/{evaluation}/stages/{stage}', [StageController::class, 'save']); // data|cashflow|neraca|scoring
        Route::post('/evaluations/{evaluation}/submit',          [EvaluationController::class, 'submit']);
        Route::post('/evaluations/{evaluation}/renew',           [EvaluationController::class, 'renew']);

        // SLIK per item
        Route::post('/evaluations/{evaluation}/loans',                 [StageController::class, 'storeLoan']);
        Route::patch('/evaluations/{evaluation}/loans/{loan}',         [StageController::class, 'updateLoan']);
        Route::post('/evaluations/{evaluation}/loans/{loan}/verify',   [StageController::class, 'verifyLoan']);
        Route::delete('/evaluations/{evaluation}/loans/{loan}',        [StageController::class, 'destroyLoan']);
        Route::post('/evaluations/{evaluation}/slik/complete',         [StageController::class, 'completeSlik']);

        // Agunan
        Route::post('/evaluations/{evaluation}/collaterals/{collateral}',   [StageController::class, 'attachCollateral']);
        Route::patch('/evaluations/{evaluation}/collaterals/{collateral}',  [StageController::class, 'updateCollateralValue']);
        Route::delete('/evaluations/{evaluation}/collaterals/{collateral}', [StageController::class, 'detachCollateral']);
        Route::post('/evaluations/{evaluation}/agunan/complete',            [StageController::class, 'completeAgunan']);

        // Collateral survey (Flutter v1 core feature)
        Route::get('/collaterals',               [CollateralController::class, 'index']);  // paginated search, debounce client-side
        Route::post('/collaterals',              [CollateralController::class, 'store']);  // idempotent on client_uuid
        Route::get('/collaterals/{collateral}',  [CollateralController::class, 'show']);
        Route::patch('/collaterals/{collateral}',[CollateralController::class, 'update']);
        Route::post('/collaterals/{collateral}/photos',            [CollateralPhotoController::class, 'store']); // one photo per request
        Route::delete('/collaterals/{collateral}/photos/{photo}',  [CollateralPhotoController::class, 'destroy']);

        // Approvals — same permission and transitions as v1
        Route::get('/approvals/queue',                     [ApprovalController::class, 'queue'])->middleware('can:approve evaluations');
        Route::post('/evaluations/{evaluation}/approve',   [ApprovalController::class, 'approve']);
        Route::post('/evaluations/{evaluation}/reject',    [ApprovalController::class, 'reject']);
        Route::post('/evaluations/{evaluation}/return',    [ApprovalController::class, 'returnForRevision']); // Kembalikan
        Route::post('/evaluations/{evaluation}/revoke',    [ApprovalController::class, 'revokeDecision']);    // ≤ 24h
        Route::post('/evaluations/{evaluation}/pull-back', [EvaluationController::class, 'pullBack']);        // pending → draft

        // Calculators (no save)
        Route::post('/calculators/slik-installment', [CalculatorController::class, 'slikInstallment']);
        Route::post('/calculators/preview',          [CalculatorController::class, 'preview']);
    });
});
```

- List endpoints use `EvaluationListResource` / `CollateralListResource` (slim) + `paginate(20)`.
- Login endpoint is rate-limited.
- Photo upload: server compresses and generates thumbnails; client also compresses before upload.

---

## Calculation Strategy

| Where | How |
|---|---|
| PHP services | **Authoritative.** All saved calculated values come from here. |
| Livewire (web) | Calls the same PHP calculators live on debounced input. |
| Alpine (web, SLIK only) | Optional instant installment hint; officer's value is saved. |
| Flutter | SLIK hint via `/calculators/slik-installment` (or small Dart port); authoritative numbers come back from the save response. |

SLIK save: backend recalculates; if the officer's installment differs by more than 10% → log a warning (not blocked). Officer's value is always saved.

---

## Stage Summaries (structured)

Stored on `evaluations_v2.stage_summaries` at each stage save. Clients format for display.

```json
{
  "data":     { "customer_name": "Ahmad Subroto", "loan_amount": 150000000, "term_months": 24, "scheme": "Modal Kerja" },
  "slik":     { "loan_count": 2, "total_outstanding": 45000000, "worst_collectibility": "Lancar" },
  "cashflow": { "net_cash_flow": 2284500, "dsr": 32.0, "max_loan": 145000000 },
  "neraca":   { "total_assets": 350000000, "modal_usaha": 180000000, "dar": 12.9, "der": 14.8 },
  "agunan":   { "count": 2, "types": ["SHM", "BPKB"], "total_bank_value": 200000000, "coverage_ratio": 133.3 },
  "scoring":  { "final_score": 3.8, "max_score": 5.0, "label": "Layak" }
}
```

---

## Feature: Standalone Collateral Survey

Survey (field work) and evaluation (office work) are separate.

```
AO visits property → creates collateral record (GPS, photos, details, estimated price)
Later, in evaluation → selects existing record → confirms/adjusts price on the pivot
```

| Decision | Choice |
|---|---|
| Who can survey / use | Any AO — shared pool |
| Price on collateral record | ✅ AO's on-site **estimate** (`market_value`, `bank_value`) |
| Price used in evaluation | **Pivot** value — pre-filled from estimate, editable per evaluation |
| Bank value | Auto: 80% certificate, 50% vehicle — recalculated on change |
| Editing pivot price | Never changes the survey record |
| Attribution | "Disurvei oleh: [AO] — [tanggal]" in search results |
| Photos | `collateral_v2_photos` table, any count, thumbnails; stored on the **private `local` disk**, served through `MediaController` (same pattern as v1 evaluation media) |
| Offline (Flutter) | ✅ Survey can be saved offline and synced later |

### Agunan stage UI

```
[Cari Agunan]: [ ketik nama pemilik... ]

📄 SHM | Jl. Mawar No. 5, Mojokerto
   Pemilik: Ahmad Subroto | Luas: 120m²
   Disurvei oleh: Budi AO — 15 Sep 2024                     [Pilih]

✓ SHM | Jl. Mawar No. 5
  Nilai Pasar: [ 250,000,000 ]   ← pre-filled from survey, editable
  Nilai Bank:    200,000,000     ← auto 80%
                                 [Lepas]

[+ Survey Agunan Baru]   ← creates collateral record, then attaches it
[Simpan & Lanjut ke Scoring →]
```

### Management index

`/collaterals-v2`: filter by type, owner, surveyor, area; show which evaluations reference each collateral.

---

## Feature: Approval Workflow (v1 rules, new layout)

Permissions, statuses and the 24h revoke rule are defined in **v1 Parity Rules**. This section covers the new UI.

Approver (`approve evaluations`) reviews the **print view / read-only stages**, then chooses **Setujui**, **Tolak**, or **Kembalikan**.

| Status | Editable (`update evaluations`) | Approver can view | Approver can act |
|---|---|---|---|
| `draft` | ✅ | list only (if `view all data`) | ❌ |
| `pending` | ❌ (AO may **Tarik kembali**) | ✅ read-only | ✅ Setujui / Tolak / Kembalikan |
| `approved` | ❌ | ✅ | **Batalkan keputusan** within 24h |
| `rejected` | ❌ | ✅ | **Batalkan keputusan** within 24h |

### Send (`SubmissionService`)

1. Policy `send` (all six stages completed, no warnings, status `draft`)
2. Freeze key numbers into `submitted_snapshot`
3. `approval_status = pending`, `submitted_at = now()`
4. `EvaluationNotification` (v1 message), review row `sent`, activity log

### Decisions (`ApprovalService`)

Each action writes the v1 columns on `evaluations_v2`, adds an `evaluation_v2_reviews` row, and creates the v1 `EvaluationNotification` message.

**Setujui:** `approved_amount`, `approved_tenor`, `approved_interest_rate` (editable), `approval_note`. Sets `approval_user_id`, `decided_at`. Status → `approved`.

**Tolak:** `approval_note` (+ optional standard reason). Sets `approval_user_id`, `decided_at`. Status → `rejected`.

**Kembalikan (v2 addition):** note required → stored in `approval_note`. Status → `draft`. AO sees the note at the top of the evaluation page; stages stay completed.

**Batalkan keputusan (v1):** within 24h of `decided_at`; clears `approval_note`, `approved_*`, `approval_user_id`, `decided_at`. Status → `pending`.

**Tarik kembali (v1):** AO with `update evaluations`, `pending → draft`.

### Standard rejection reasons (optional helper)

| Key | Label |
|---|---|
| `agunan_kurang` | Agunan tidak mencukupi |
| `arus_kas` | Arus kas tidak mendukung angsuran |
| `kredit_buruk` | Riwayat kredit buruk (SLIK) |
| `dokumen` | Dokumen tidak lengkap |
| `usaha` | Usaha dinilai tidak layak |
| `bmpk` | Melebihi BMPK |
| `lainnya` | Lainnya |

### Approver views

- **Queue:** `pending` evaluations — name, amount, scheme, AO, sent time, [Tinjau] → read-only view with decision buttons.
- **Pipeline:** all evaluations (`view all data`) with status and stage progress (e.g. `→ Cash Flow [3/6]`).

### Notifications

- Keep v1 `EvaluationNotification` marquee messages exactly.
- v2 addition: database notification + FCM to the assigned AO on approve / reject / Kembalikan, linking to the evaluation.

---

## Feature: Perpanjang Pinjaman (Loan Renewal)

> Renewal = "start from what we know, flag what must change".

`RenewalService::renew()` creates a new `evaluations_v2` row from an **approved** evaluation.

| Section | Action |
|---|---|
| Customer, business, employment | ✅ Copy |
| Loan amount / term / rate | ❌ Blank — must re-enter |
| SLIK loans | ⚠️ Copy with `is_verified = false` |
| Cash flow, balance sheet | ✅ Copy rows as starting point |
| Collaterals | ✅ Re-attach same records; pivot price pre-filled from **previous evaluation's pivot** |
| Scoring | ❌ Not copied — recalculated |
| `stage_completed_at` | **Empty** — officer walks every stage again (all pre-filled) |
| `stage_warnings` | Empty |
| `approval_status` | `draft` |
| `renewed_from_id` | Previous evaluation ID |

Why empty completion: the officer re-confirms each pre-filled stage with one "Simpan & Lanjut". Blank loan amount forces a real Data stage review. This avoids the old bug where warnings on copied stages could never be displayed.

### SLIK in renewal

```
⚠️ BRI — Rp 50jt (dari evaluasi Jun 2024 — perlu diverifikasi)
   Outstanding: Rp 32jt — update sesuai SLIK terbaru     [Edit] [Konfirmasi] [Hapus]
✓  Mandiri — Rp 30jt (dikonfirmasi)                      [Edit] [Hapus]
```

`SlikStageService::complete()` fails while any loan is unverified. Editing a loan marks it verified.

### Banner on Data stage

```
📋 Evaluasi Perpanjangan
Data disalin dari evaluasi sebelumnya (Jun 2024). Periksa dan perbarui sebelum melanjutkan.
```

### Job type guard (before creating renewal)

```
"Apakah status pekerjaan/usaha nasabah masih sama seperti evaluasi sebelumnya?"
[Ya, lanjutkan perpanjangan]   [Tidak, buat evaluasi baru]
```

| What changed | Renewal? |
|---|---|
| Loan amount/term, salary, new external loan, collateral re-valued | ✅ |
| Same job, different company | ✅ update details |
| Employee ↔ entrepreneur, business closed/new | ❌ start fresh |

Entry point: [🔄 Perpanjang Pinjaman] in the index dropdown, approved evaluations only (policy `renew`).

---

## Authorization Matrix (= v1)

| Action | Permission | Extra condition |
|---|---|---|
| List / view | `view evaluations` | list limited to own `user_id` unless `view all data` |
| Create | `create evaluations` | — |
| Edit stages | `update evaluations` | **assigned AO only**, status `draft` |
| Send for approval | `create evaluations` | **assigned AO only**, status `draft`, all stages complete, no warnings |
| Tarik kembali | `update evaluations` | **assigned AO only**, status `pending` |
| Setujui / Tolak / Kembalikan | `approve evaluations` | status `pending` |
| Batalkan keputusan | `approve evaluations` | status `approved`/`rejected`, ≤ 24h |
| Read-only form when not draft | `approve evaluations` | role `Admin` not forced read-only |
| Print | `view evaluations` | same visibility as view |
| Delete / restore | `delete evaluations` | deleted list needs `restore evaluations` |
| Renew (v2 addition) | `create evaluations` | status `approved` |
| Survey / edit collateral (v2 addition) | `create evaluations` (edit: surveyor or `update evaluations`) | `CollateralV2Policy` |

---

## Audit Trail

- Install `spatie/laravel-activitylog`.
- Log: evaluation created, each stage save (changed fields), loan/collateral add/edit/remove, submit, each decision, renewal created.
- `submitted_snapshot` preserves what the supervisor actually reviewed.
- `evaluation_v2_reviews` preserves every decision, including multiple return cycles.

---

## Mobile App (Flutter)

### Why Flutter

- Most officer phones are **Android 8 (API 26)** — supported by Flutter; own rendering engine gives consistent behavior on old devices.
- PWA not used as main client (old Chrome/WebView, weaker camera/GPS/push).

### v1 scope

| Feature | Mode |
|---|---|
| Login (Sanctum token in secure storage) | online |
| **Collateral survey** — type, owner, GPS, camera, details, estimate | **offline-capable** |
| Collateral search / detail | online |
| My evaluations list + status + stage progress (read-only) | online, lazy |
| Evaluation print view | online, on demand |
| Supervisor queue + approve / reject / Kembalikan (`approve evaluations`) | online |
| Push notifications (FCM) for decisions | online |

Full stage-by-stage evaluation entry stays on **web** for v1. The API supports it, so it can be added to Flutter later.

### Offline survey sync

- Local DB: Drift (SQLite). Each survey gets a `client_uuid` on the device.
- Photos saved as local files, compressed (e.g. max 1600px, JPEG ~70%).
- Sync queue: create survey (idempotent on `client_uuid`) → upload photos one by one (idempotent on photo `client_uuid`), retry with backoff.
- UI shows sync state per survey: ⏳ waiting · ⬆️ uploading · ✓ synced · ⚠️ failed (tap to retry).

### Lazy loading

- `ListView.builder` + infinite scroll on paginated endpoints (`?page=&per_page=20`).
- Slim list resources; detail, stages and print fetched only when opened.
- Server-side collateral search with ~400ms debounce.
- Cached network images; thumbnails in lists, full size on tap.

### Old-device performance

- Shallow widget trees, `const` widgets, minimal packages.
- `flutter build apk --split-per-abi`.
- State management: **Riverpod** (decided Phase 0).
- Test login, FCM and camera on a **real Android 8 device** early.

---

## v1 Archive (replaces "drop tables")

After v2 is verified in production:

1. Swap routes: `evaluations-v2` → `evaluations`; remove v1 routes.
2. Delete v1 views (`evaluations/create.blade.php`, `partials/form-script.blade.php`) and v1 controller store/edit/update.
3. **Rename** v1 tables: `evaluations` → `archived_evaluations`, `external_loans` → `archived_external_loans`, `collaterals` → `archived_collaterals`.
4. Keep a read-only archive view for historical evaluations.

Optional: `php artisan v2:import-collaterals` — one-way copy of v1 collaterals into `collaterals_v2` (with photos into `collateral_v2_photos`) so they can be reused in v2 evaluations. v1 tables are read, never modified.

> [!CAUTION]
> Never drop v1 tables. Rename only, after a full backup.

---

## Decisions (Phase 0 — 2026-10-03)

| # | Question | Decision |
|---|---|---|
| 1 | Who can edit / send / pull back | **Assigned AO only** (`user_id`) + v1 permission |
| 2 | HRD with `approve evaluations` | **Not intended.** Remove the permission from HRD via the existing Role screen (production data change, done manually by admin — not by a migration). Approver = **Kabag**. |
| 3 | Photo storage | **Local private disk** (`Storage::disk('local')`), served via `MediaController` like v1. Thumbnails generated on upload (check GD/Imagick on the hosting server). |
| 4 | Flutter state management | **Riverpod** — less boilerplate than Bloc, good for small teams, works well with Dio and Drift. |

## Open Items

1. **v1 JS vs PHP formula differences** — record any found during Phase 2; decide before porting.
2. **Cashflow / neraca / guarantor columns** — copy exact list from v1 migrations in Phase 1.
3. **HRD's other permissions** (`manage users`, `manage roles`, `delete evaluations`, …) — review separately; not part of this refactor.
