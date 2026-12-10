# Evaluation V2 - Build Phases

> Companion to `evaluation-refactor-plan.md`
> Run each phase as a separate `/goal` task. Verify before moving to the next phase.
> **Do NOT touch any existing evaluation files during any phase.**

---

## Phase 1 - Migrations & Models

### Read first
- `database/migrations/*_create_evaluations_table.php` - copy all cashflow + neraca column names/types into `evaluations_v2`
- `app/Models/Evaluation.php` - understand existing model structure
- `app/Models/Collateral.php` - understand existing collateral structure
- `.plan/evaluation-refactor-plan.md` - Database Changes section

### Build

**Migrations (create in this order):**

1. `create_evaluations_v2_table`
   - All columns from plan Database Changes section
   - Copy cashflow + neraca columns from existing `evaluations` migration exactly
   - All new columns nullable or have defaults

2. `create_evaluation_v2_loans_table`
   - FK: `evaluation_v2_id` ? `evaluations_v2`

3. `create_collaterals_v2_table`
   - Standalone survey table - full schema from "Feature: Standalone Collateral Survey" section
   - FK: `surveyed_by` ? `users`
   - No `evaluation_id` column

4. `create_evaluation_collateral_table`
   - Pivot: `evaluation_id` ? `evaluations_v2`, `collateral_id` ? `collaterals_v2`
   - Composite primary key

5. `create_evaluation_v2_scores_table`
   - FK: `evaluation_v2_id` ? `evaluations_v2`

**Models:**

6. `app/Models/EvaluationV2.php`
   - `const STAGES` array
   - `const STAGE_ORDER` array
   - `getStageStatus(string $stage): string` method
   - Relationships: `loans()`, `collaterals()` (via pivot), `scores()`, `customer()`, `user()`
   - Casts: `stage_warnings` ? array, `stage_summaries` ? array

7. `app/Models/EvaluationV2Loan.php` - Belongs to `EvaluationV2`
8. `app/Models/CollateralV2.php` - BelongsToMany `EvaluationV2` via pivot, Belongs to `User`
9. `app/Models/EvaluationV2Score.php` - Belongs to `EvaluationV2`

### Verify before Phase 2
```bash
php artisan migrate
php artisan tinker
Schema::hasTable('evaluations_v2')        # true
Schema::hasTable('evaluation_v2_loans')   # true
Schema::hasTable('collaterals_v2')        # true
Schema::hasTable('evaluation_collateral') # true
Schema::hasTable('evaluation_v2_scores')  # true
```

---

## Phase 2 - Services

### Read first
- `.plan/evaluation-refactor-plan.md` - Backend Services section (full)
- `resources/views/evaluations/partials/form-script.blade.php` - extract cashflow + loan calculation formulas to convert to PHP

### Build

**Shared calculator services:**

1. `app/Services/SlikCalculatorService.php`
   - `calculateInstallment(float $outstanding, float $annualRate, int $remainingMonths, string $method): float`
   - anuitas: `P * r / (1 - (1+r)^-n)` | flat: `(P/n) + (P*r)`

2. `app/Services/LoanCalculatorService.php`
   - `calculateInstallment(float $principal, float $annualRate, int $termMonths, string $method): array`
   - `calculateMaxLoan(float $netCashFlow, float $rpcRatio, int $termMonths, float $annualRate, string $method): float`
   - Extract formulas from existing `form-script.blade.php`

3. `app/Services/StageWarningService.php`
   - `setWarnings(EvaluationV2 $evaluation, string $changedStage, array $changedFields): void`
   - `clearWarning(EvaluationV2 $evaluation, string $stage): void`
   - IMPORTANT: Use `STAGE_ORDER` index comparison - never string `>` comparison

**Stage services in `app/Services/Evaluations/`:**

4. `DataStageService.php` - save + summary + advance stage
5. `SlikStageService.php` - storeLoan, updateLoan, destroyLoan, advanceStage
6. `CashFlowStageService.php` - cashflow calc, calls LoanCalculatorService
7. `NeracaStageService.php` - DAR, DER using SLIK totals + neraca data
8. `AgunanStageService.php` - attach, detach, updateValue, save (Simpan & Lanjut)
9. `ScoringStageService.php` - calls CreditScoringService, saves to evaluation_v2_scores

### Verify before Phase 3
```bash
php artisan tinker
app(App\Services\SlikCalculatorService::class)->calculateInstallment(50000000, 0.12, 24, 'anuitas')
# Expected: ~2,354,000
```

---

## Phase 3 - Routes + Stage 1 (Data) + Stage 2 (SLIK)

### Read first
- `routes/web.php` - find where to add v2 routes without conflict
- `resources/views/evaluations/create.blade.php` - understand current data stage fields
- `.plan/evaluation-refactor-plan.md` - Routes section, SLIK Stage section

### Build

1. **Add v2 routes to `routes/web.php`** - prefix: `evaluations-v2`, name: `v2.evaluations.*`
   - Do NOT modify existing evaluation routes

2. **`app/Http/Controllers/EvaluationV2Controller.php`**
   - `store()`, `editData()`, `saveData()` - calls DataStageService
   - `editSlik()`, `storeLoan()`, `updateLoan()`, `destroyLoan()`, `advanceSlik()` - calls SlikStageService
   - Stub remaining methods (editCashflow, saveNeraca, etc.) - return placeholder view

3. **`resources/views/evaluations-v2/stages/data.blade.php`**
   - All customer + loan + employment fields
   - Shows renewal banner if `$evaluation->renewed_from_id` is set
   - [Simpan & Lanjut ke SLIK] button

4. **`resources/views/evaluations-v2/stages/slik.blade.php`**
   - List of existing loans
   - [+ Tambah Pinjaman] inline form with JS installment auto-calc
   - Per-item [Simpan Pinjaman], [Edit], [Hapus]
   - [Lanjut ke Cash Flow ?] button

5. **`resources/views/evaluations-v2/index.blade.php`**
   - List with stage dropdown + [Buat Evaluasi Baru] button

### Verify before Phase 4
- Create a new evaluation at `/evaluations-v2/create`
- Fill Data stage ? save ? redirects to SLIK ?
- Add loans in SLIK ? each saves individually ?
- JS installment auto-calculates as officer types ?
- Lanjut ? current_stage advances to `cashflow` ?

---

## Phase 4 - Stages 3-6 + Print

### Read first
- `.plan/evaluation-refactor-plan.md` - Calculation Strategy, all remaining stage sections
- `resources/views/evaluations/partials/form-script.blade.php` - cashflow + neraca + scoring formulas

### Build

1. **`editCashflow()` + `saveCashflow()`** - calls CashFlowStageService
2. **`resources/views/evaluations-v2/stages/cashflow.blade.php`** - - live calc, ? on save
3. **`editNeraca()` + `saveNeraca()`** - calls NeracaStageService
4. **`resources/views/evaluations-v2/stages/neraca.blade.php`**
5. **`editScoring()` + `saveScoring()`** - calls ScoringStageService
6. **`resources/views/evaluations-v2/stages/scoring.blade.php`**
7. **`submit()`** - sets `approval_status = 'submitted'`, locks all stages
8. **`resources/views/evaluations-v2/print.blade.php`** - full read-only document
9. **Update index dropdown** - full ? / ?? / ? / ?? / ??? status icons

### Verify before Phase 5
- Complete full evaluation: data ? slik ? cashflow ? neraca ? agunan (skip) ? scoring ? submit
- Print view shows all stages and calculations ?
- `stage_summaries` populated on each save ?
- `stage_warnings` trigger correctly (edit loan amount after cashflow filled) ?

---

## Phase 5 - Collateral Survey Module (Agunan Stage)

### Read first
- `.plan/evaluation-refactor-plan.md` - Feature: Standalone Collateral Survey section
- `app/Models/Collateral.php` - existing collateral fields to mirror in collaterals_v2

### Build

1. **`app/Http/Controllers/CollateralV2Controller.php`**
   - `index()` - searchable list by owner name
   - `store()` - saves new survey record
   - `edit()`, `update()` - edit survey data

2. **`resources/views/collaterals-v2/`**
   - `index.blade.php` - searchable list with "Disurvei oleh: [AO] - [date]"
   - `create.blade.php` / `edit.blade.php` - full survey form

3. **Implement `AgunanStageService`** fully - attach, detach, updateValue, save

4. **`resources/views/evaluations-v2/stages/agunan.blade.php`**
   - Search bar ? results ? [Pilih]
   - Selected list with market_value (editable), bank_value (auto 80%/50%)
   - [+ Survey Agunan Baru] inline option
   - [Simpan & Lanjut ke Scoring]

5. **Add collateral routes:** `Route::resource('collaterals-v2', CollateralV2Controller::class)`

### Verify before Phase 6
- Survey collateral at `/collaterals-v2/create` ?
- Search and attach in agunan stage ?
- Bank value auto-calculates ?
- Simpan & Lanjut ? stage advances ?

---

## Phase 6 - Supervisor Approval Workflow

### Read first
- `.plan/evaluation-refactor-plan.md` - Feature: Supervisor Approval Workflow section

### Build

1. **`app/Http/Controllers/ApprovalController.php`**
   - `queue()` - submitted evaluations for supervisor
   - `pipeline()` - all evaluations with stage progress
   - `approve()` - saves approved amount + notes
   - `reject()` - saves rejection reason + notes

2. **`resources/views/approvals/`**
   - `queue.blade.php`, `pipeline.blade.php`
   - Approval + rejection forms (modal or page)

3. **Role gate** - supervisor only can access approval routes

4. **Notifications** - AO notified on approve/reject

5. **Update print view** - Setujui / Tolak buttons visible to supervisor role only

### Verify before Phase 7
- Submit evaluation as AO ? appears in supervisor queue ?
- Supervisor approves with different amount ? status = `approved`, AO notified ?
- Supervisor rejects with reason ? AO sees reason ?

---

## Phase 7 - Loan Renewal Feature

### Read first
- `.plan/evaluation-refactor-plan.md` - Feature: Perpanjang Pinjaman section

### Build

1. **`renew()` method in `EvaluationV2Controller`**
   - Copy all data (except loan amount/term/rate)
   - Re-attach collaterals via pivot with previous price pre-filled
   - Copy SLIK loans with `is_verified = false`
   - Set `stage_warnings = ['slik']`, `renewed_from_id`
   - Ask officer: "Apakah status pekerjaan masih sama?" - shows confirmation prompt

2. **Route:** `POST /evaluations-v2/{evaluation}/renew`

3. **Index dropdown** - show [?? Perpanjang Pinjaman] for `approved` evaluations only

4. **SLIK stage** - show ?? on unverified loans, disable Lanjut until all verified

### Verify
- Perpanjang from approved evaluation ?
- New evaluation pre-filled, SLIK entries unverified ?
- Agunan stage shows previous price (editable) ?
- Loan amount blank ?

---

## Phase 8 - API Endpoints (mobile prep)

### Read first
- `.plan/evaluation-refactor-plan.md` - API routes section

### Build

1. **`app/Http/Controllers/Api/EvaluationV2Controller.php`**
   - Same stage services, returns JSON
2. **`app/Http/Controllers/Api/ApprovalController.php`**
3. **`POST /api/v2/slik/calculate-installment`** - calls SlikCalculatorService
4. **`POST /api/v2/evaluations/calculate`** - live preview, no save
5. **Sanctum middleware** on all API routes

### Verify
- All endpoints return correct JSON ?
- SLIK installment calculation correct ?

---

## Phase 8b - Mobile App Decisions (Flutter)

> Decided in discussion. Applies when building the mobile client against the Phase 8 API.

### Framework: Flutter (Dart)
- Most officer phones are old (Android 8 / API 26). Flutter supports this and bundles its own engine, so it behaves consistently on old devices.
- PWA is not recommended as the main client (depends on old Chrome/WebView; weaker camera/GPS/push).
- The API stays stack-agnostic (Sanctum), so the client choice does not change Phase 8.

### Lazy loading
- **Lists:** `ListView.builder` for evaluation index, supervisor queue, collateral search, SLIK loans.
- **Pagination:** infinite scroll on Laravel `paginate()` (`?page=&per_page=20`).
- **Slim list resources:** list endpoints return summary fields only (name, amount, stage, AO, stage_summaries). Full detail is fetched when a row or stage is opened.
- **Stages:** load each stage's data only when opened.
- **Print view:** separate endpoint, fetched only when opened.
- **Search:** server-side collateral search with debounce.
- **Images:** cached network images, thumbnails in lists, full size on tap. Compress collateral photos before upload.

### Old-device performance
- Shallow widget trees, `const` widgets, avoid heavy packages.
- Build with `--split-per-abi` to reduce APK size.
- Lightweight state management (Riverpod or Bloc).
- Store Sanctum token in secure storage.
- Test FCM push and login on a real Android 8 device early.

### Open question
- Offline drafts with local DB (Drift/Isar) and sync? Not decided. If yes, lists read from local DB first.

### Verify
- Prototype runs smoothly on a real Android 8 device
- List endpoints are paginated and return slim payloads
- Stage detail and print view load on demand

---
## Phase 9 - Cleanup

> Only run after ALL phases verified and working end-to-end.

```bash
# 1. Swap routes
# routes/web.php: rename prefix 'evaluations-v2' ? 'evaluations'
# Remove old evaluation routes

# 2. Delete old files
rm resources/views/evaluations/create.blade.php
rm resources/views/evaluations/partials/form-script.blade.php
# Remove old EvaluationController store/edit/update methods

# 3. Drop old tables
php artisan tinker
Schema::drop('external_loans');
Schema::drop('evaluations');
```

> [!CAUTION]
> Do NOT run Phase 9 until everything works correctly on v2. Once tables are dropped, training data is gone permanently.
