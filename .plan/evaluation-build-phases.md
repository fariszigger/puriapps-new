# Evaluation V2 — Build Phases

> Companion to `evaluation-refactor-plan.md` (revised October 2026).
> Previous version: `.plan/archive/evaluation-build-phases.2026-10-03.bak.md`
> Run each phase as a separate `/goal` task. Verify before moving to the next phase.
> **Do NOT modify any v1 evaluation files or tables during any phase.**

---

## How to Run Phases with `/goal`

1. **One `/goal` per phase.** Never run multiple phases in one goal.
2. Every goal prompt ends with **"Stop after Phase N. Do not start Phase N+1."**
3. Before each goal: commit or branch (`git checkout -b v2/phase-N`) so the phase can be rolled back.
4. Use a **local/dev database only**, never production.
5. After each goal: review the diff yourself and re-run the verify checklist before starting the next phase.

### Model tiers

| Tier | Use for | Examples |
|---|---|---|
| **Fast** | Mechanical work with a precise spec | Gemini Flash (High) |
| **Strong** | Formula porting, subtle logic, large-file extraction | Claude Opus, Gemini Pro |
| **Manual** | Decisions or irreversible operations | You |

| Phase | Suggested model | Why |
|---|---|---|
| 0 | Manual | Business decisions |
| 1 | Fast | Schema and models fully specified |
| 2 | **Strong** | Formula extraction from 1,949-line JS; numbers must match v1 |
| 3 | Fast | Standard CRUD + idempotent API |
| 4 | Fast (Strong if Livewire 4 issues) | UI from spec; watch for Livewire 3 patterns |
| 5 | **Strong** | Calculation wiring and v1 parity |
| 6 | Fast | Small, well-defined |
| 7 | Fast | Status flow is specified; review policy carefully |
| 8 | **Strong** | Offline sync, retries, deduplication |
| 9 | Fast | Copy rules are specified |
| 10 | Manual | Irreversible production operation |

---

## Phase 0 — Resolve Open Items (no code)

**Suggested model:** Manual — no `/goal`. Record answers in the refactor plan's *Open Items* section.

- [x] **Edit / send / pull back:** assigned AO only
- [x] **HRD:** should not have `approve evaluations` → admin removes it in the Role screen (manual, production) — approver = Kabag
- [x] **Photo storage:** local private disk, served via `MediaController`
- [x] **Flutter state management:** Riverpod
- [ ] Check the hosting server has **GD or Imagick** (needed for photo thumbnails)

---

## Phase 1 — Schema, Models, Policy, API Foundation

**Suggested model:** Fast

```
/goal Execute Phase 1 of .plan/evaluation-build-phases.md.
Read only the files and plan sections listed in Phase 1 "Read first".
Do not modify any v1 evaluation files, tables, or routes. Use the local database only.
Done when every item in "Verify before Phase 2" passes, including
`php artisan migrate` and `php artisan test --filter=EvaluationV2`.
Stop after Phase 1. Do not start Phase 2.
```

### Read first
- v1 migrations for `evaluations`, `external_loans`, `collaterals`, guarantors, custom assets, scores — copy exact column names/types
- `app/Models/Evaluation.php`, `app/Models/Collateral.php`
- `EvaluationController@store` — every field v1 saves (build a field checklist)
- `app/Livewire/EvaluationsTable.php` — list scoping (`view all data`)
- Refactor plan → **v1 Parity Rules**, **Database Schema**, **Stages**, **Policy** sections

### Build

**Packages**
1. `composer require laravel/sanctum` + `php artisan install:api` (creates `routes/api.php`)
2. `composer require spatie/laravel-activitylog` + publish/migrate

**Migrations (in order)**
3. `create_evaluations_v2_table` — core, stage tracking JSON, v1 status + decision columns (`approval_note`, `approved_amount`, `approved_tenor`, `approved_interest_rate`, `approval_user_id`), `decided_at`, snapshot, renewed_from_id, soft deletes
4. `create_evaluation_v2_cashflows_table` — 1:1, v1 cashflow columns + calculated columns
5. `create_evaluation_v2_balance_sheets_table` — 1:1, v1 neraca columns + calculated columns
6. `create_evaluation_v2_loans_table`
7. `create_evaluation_v2_guarantors_table` — same columns as v1
8. `create_evaluation_v2_custom_assets_table` — same columns as v1
9. `create_evaluation_v2_scores_table`
10. `create_collaterals_v2_table` — with `client_uuid`
11. `create_collateral_v2_photos_table`
12. `create_collateral_evaluation_v2_table` — pivot, composite PK
13. `create_evaluation_v2_reviews_table`

**Models**
14. `EvaluationV2` (SoftDeletes) — `STAGE_ORDER`, `STAGE_LABELS`, casts, `isStageCompleted()`, `getStageStatus()`, `currentStage()`, `isEditable()`, `canSubmit()`; relations: `customer`, `user`, `approvalUser`, `cashflow` (hasOne), `balanceSheet` (hasOne), `loans`, `guarantors`, `customAssets`, `scores`, `collaterals` (belongsToMany with pivot values), `reviews`, `renewedFrom`
15. `EvaluationV2Cashflow`, `EvaluationV2BalanceSheet`, `EvaluationV2Loan`, `EvaluationV2Guarantor`, `EvaluationV2CustomAsset`, `EvaluationV2Score`, `EvaluationV2Review`
16. `CollateralV2` (photos, surveyor, evaluations), `CollateralV2Photo`

**Authorization**
17. `EvaluationV2Policy` exactly as in the refactor plan (permission-based: viewAny, view, create, update, viewReadonly, send, pullBack, decide, revokeDecision, delete, restore, renew) and `CollateralV2Policy`

**Field checklist**
18. `.plan/v1-field-checklist.md` — every field saved by v1 `store()` mapped to its v2 table/column; none missing

**Tests**
19. Unit tests for `getStageStatus()` / `currentStage()` / `canSubmit()` covering: fresh draft, partial, all complete, with warnings, pending status
20. Policy tests per permission using the real role → permission mapping: Kabag can decide, AO cannot, Admin not read-only, 24h revoke window, **another AO with `update evaluations` cannot edit/send/pull back** (assigned AO only)

### Verify before Phase 2
```bash
php artisan migrate
php artisan test --filter=EvaluationV2
```
- All 11 new tables exist; no v1 table altered (`git diff database/` shows only new files)
- Field checklist complete — every v1 field has a v2 home
- `routes/api.php` exists, Sanctum installed

---

## Phase 2 — Services, FormRequests, Resources

**Suggested model:** Strong

```
/goal Execute Phase 2 of .plan/evaluation-build-phases.md.
Read only the files and plan sections listed in Phase 2 "Read first".
Port every formula exactly from v1 (form-script.blade.php, EvaluationController@store/update,
CreditScoringService). Do not invent or "fix" formulas; list any v1 JS/PHP inconsistency in Open Items and stop to ask.
Do not modify any v1 evaluation files, tables, or routes.
Create a parity test: pick 3 real evaluations from the v1 data, record the values v1 produced,
and assert the v2 calculators produce the same results.
Done when every item in "Verify before Phase 3" passes and the parity test passes.
Stop after Phase 2. Do not start Phase 3.
```

### Read first
- Refactor plan → **v1 Parity Rules**, **Backend Architecture**, **Stage Warning System**, **Calculation Strategy**, **Stage Summaries**
- `resources/views/evaluations/partials/form-script.blade.php` — extract cashflow, loan, SLIK, neraca, scoring formulas to PHP
- `EvaluationController@store` / `@update` — server-side calculations and value normalization (e.g. thousand separators)
- `app/Services/CreditScoringService.php`

### Build

**Calculators**
1. `SlikCalculatorService` — ported exactly from v1 JS
2. `LoanCalculatorService` — installment (angsuran/anuitas/musiman) + max loan, ported exactly from v1
3. `StageWarningService` — `DEPENDENCIES` map, only warns **completed** downstream stages

**Stage services** (`app/Services/Evaluations/`, all return `StageResult`, wrapped in DB transactions, write structured `stage_summaries`, log activity)
4. `DataStageService` — includes guarantors and assigned AO (`user_id`)
5. `SlikStageService` — storeLoan, updateLoan, verifyLoan, destroyLoan, complete (blocks on unverified)
6. `CashFlowStageService`
7. `NeracaStageService` — uses SLIK totals; includes custom assets
8. `AgunanStageService` — attach, detach, updateValue (bank value rule from v1), complete (coverage ratio)
9. `ScoringStageService` — calls `CreditScoringService`, upserts scores

**FormRequests** (`app/Http/Requests/EvaluationV2/`) — one per stage action; validation rules taken from v1 `store()`/`update()`; reused by Livewire

**API Resources** (`app/Http/Resources/V2/`) — slim list resources + detail/stage resources

**Tests**
10. Parity test: 3 real v1 evaluations → v2 calculators give identical results
11. Warning tests: edit loan amount after cashflow completed → `cashflow`, `scoring` warned; re-save cashflow clears it

### Verify before Phase 3
```bash
php artisan test --filter=Parity
php artisan test --filter=Calculator
```
- Every calculated value matches v1 for the sample evaluations (no tolerance unless v1 itself rounds differently)

---

## Phase 3 — Collateral Survey Module (web + API)

**Suggested model:** Fast

```
/goal Execute Phase 3 of .plan/evaluation-build-phases.md.
Read only the plan sections listed in Phase 3 "Read first".
Use Livewire 4 conventions (check the installed version in composer.lock, not Livewire 3 patterns).
Do not modify any v1 evaluation files, tables, or routes.
Done when every item in "Verify before Phase 4" passes, with feature tests for
idempotent collateral create and photo upload.
Stop after Phase 3. Do not start Phase 4.
```

> Built early: it is independent, needed by the Agunan stage, and is the Flutter v1 core feature.

### Read first
- Refactor plan → **Feature: Standalone Collateral Survey**, **API Layer** (collateral routes)

### Build
1. Livewire `CollateralsV2\Index` — paginated search (owner, type, surveyor, area), "Disurvei oleh: [AO] — [tanggal]"
2. Livewire `CollateralsV2\Form` — create/edit, type-specific fields, photo upload (multiple), auto bank value
3. Photo handling: private `local` disk, served via `MediaController` (v1 pattern), generate thumbnail on upload, delete
4. API: `CollateralController` (index/store/show/update, idempotent `client_uuid`), `CollateralPhotoController` (single photo per request, idempotent)
5. API auth: `AuthController` (login rate-limited, logout, me)
6. Web routes `v2.collaterals.*`; API routes for collaterals + auth

### Verify before Phase 4
- Create survey on web with 3 photos → appears in search with thumbnail ✓
- `POST /api/v2/collaterals` twice with same `client_uuid` → one record ✓
- Photo upload retry with same `client_uuid` → no duplicate ✓
- Edit allowed for surveyor or users with `update evaluations` only ✓

---

## Phase 4 — Evaluation Shell + Data + SLIK Stages (Livewire)

**Suggested model:** Fast (switch to Strong if Livewire 4 issues appear)

```
/goal Execute Phase 4 of .plan/evaluation-build-phases.md.
Read only the files and plan sections listed in Phase 4 "Read first".
Use Livewire 4 conventions. Every save action must call $this->authorize('update', $evaluation).
Do not modify any v1 evaluation files, tables, or routes.
Done when every item in "Verify before Phase 5" passes, with Livewire feature tests
for data save, loan add/edit/delete, 403 for a non-assigned user, and list scoping by `view all data`.
Stop after Phase 4. Do not start Phase 5.
```

### Read first
- Refactor plan → **v1 Parity Rules**, **Web Layer**, **Stages**
- `resources/views/evaluations/create.blade.php` — data-stage fields, guarantors, AO selection, SLIK fields
- `app/Livewire/EvaluationsTable.php` — list columns, search and scoping

### Build
1. Web routes `v2.evaluations.*` (index, create, show, print) — do not touch v1 routes
2. `EvaluationsV2\Index` — paginated list (scoped like v1), status badges, stage dropdown (✓ ⚠️ → 🔒 🖨️), [Buat Evaluasi Baru] (`create evaluations`), deleted list (`restore evaluations`)
3. `EvaluationsV2\Create` — choose customer + assigned AO → create draft → redirect to Show
4. `EvaluationsV2\Show` — sequential reveal; collapsed summary cards for completed stages; `?stage=` opens a stage; listens for `stage-saved`; read-only mode when not draft (policy `viewReadonly`)
5. `Stages\DataStage` — all v1 customer/loan/employment fields + guarantors; renewal banner if `renewed_from_id`
6. `Stages\SlikStage` — loan list, inline add/edit, Alpine installment hint (same formula as v1), [Konfirmasi] for unverified, [Lanjut ke Cash Flow]
7. `$this->authorize('update', $evaluation)` in every save action

### Verify before Phase 5
- Create evaluation → Data saved → SLIK opens ✓
- Add/edit/delete loans individually ✓
- Edit Data after SLIK complete → warnings only per dependency map ✓
- Only the assigned AO can save stages; any other user (even with `update evaluations`) gets 403; AO without `view all data` sees only own evaluations ✓
- Non-draft evaluation opens read-only for approvers; others redirected (same as v1) ✓

---

## Phase 5 — Cash Flow, Neraca, Scoring Stages + Print

**Suggested model:** Strong

```
/goal Execute Phase 5 of .plan/evaluation-build-phases.md.
Read only the files and plan sections listed in Phase 5 "Read first".
All calculated values must come from the Phase 2 PHP services (no JS formulas).
Do not modify any v1 evaluation files, tables, or routes.
Extend the Phase 2 parity test to cover the full cashflow, neraca and scoring results
for the same 3 real evaluations.
Done when every item in "Verify before Phase 6" passes and the parity test passes.
Stop after Phase 5. Do not start Phase 6.
```

### Read first
- Refactor plan → **v1 Parity Rules**, **Calculation Strategy**, **Stage Summaries**
- `form-script.blade.php` — cashflow, neraca, scoring UI behavior
- `resources/views/evaluations/print.blade.php` — all content the print must keep

### Build
1. `Stages\CashflowStage` — live calculation via PHP calculators (`wire:model.live.debounce.400ms`)
2. `Stages\NeracaStage` — DAR / DER using SLIK totals; custom assets
3. `Stages\ScoringStage` — 5C scoring, final score display (same components as v1 `CreditScoringComponent`)
4. `PrintView` — same content as v1 print, new layout, print CSS, works at any stage (partial print), shows decision history
5. Index dropdown shows full status per stage

### Verify before Phase 6
- Data → SLIK → Cash Flow → Neraca → (Agunan placeholder) → Scoring ✓
- Parity test passes for cashflow, neraca and scoring ✓
- Edit loan after cashflow completed → ⚠️ on Cash Flow, Neraca, Scoring ✓
- Print contains every section and number the v1 print shows ✓

---

## Phase 6 — Agunan Stage

**Suggested model:** Fast

```
/goal Execute Phase 6 of .plan/evaluation-build-phases.md.
Read only the plan sections listed in Phase 6 "Read first".
Do not modify any v1 evaluation files, tables, or routes.
Done when every item in "Verify before Phase 7" passes, with feature tests for
attach, price change (survey record unchanged), detach, and the scoring warning.
Stop after Phase 6. Do not start Phase 7.
```

### Read first
- Refactor plan → **Agunan stage UI**, `AgunanStageService`

### Build
1. `Stages\AgunanStage` — search `collaterals_v2` → [Pilih] → attached list with editable market value, auto bank value, [Lepas]
2. [+ Survey Agunan Baru] — opens collateral form (modal or inline), on save auto-attaches
3. [Simpan & Lanjut ke Scoring] → `AgunanStageService::complete()`
4. Changing attached collaterals after completion → ⚠️ Scoring

### Verify before Phase 7
- Attach surveyed collateral, pivot price pre-filled from survey estimate ✓
- Change pivot price → survey record unchanged ✓
- New survey from inside stage → attached automatically ✓
- Full evaluation can now reach "ready to submit" ✓

---

## Phase 7 — Send + Approval Workflow + Notifications

**Suggested model:** Fast (review the policy and status transitions yourself)

```
/goal Execute Phase 7 of .plan/evaluation-build-phases.md.
Read only the files and plan sections listed in Phase 7 "Read first".
Approval access and statuses must match v1 exactly (permissions, draft/pending/approved/rejected,
pull back, 24h revoke, Admin read-only exception, EvaluationNotification messages), plus Kembalikan.
Do not modify any v1 evaluation files, tables, or routes.
Done when every item in "Verify before Phase 8" passes, with feature tests for every transition
and 403 cases (web and API).
Stop after Phase 7. Do not start Phase 8.
```

### Read first
- Refactor plan → **v1 Parity Rules**, **Feature: Approval Workflow**, **Audit Trail**
- `EvaluationController@sendForApproval`, `@revokeApproval`, `@processApproval`, `@edit` (read-only rule)

### Build
1. `SubmissionService` — send (`draft → pending`, all stages complete, no warnings), pull back (`pending → draft`), `submitted_snapshot`, v1 notification message
2. `ApprovalService` — approve / reject (v1 columns + `decided_at`), Kembalikan (`pending → draft` + note), revoke decision (≤ 24h, clears decision fields); every action writes an `evaluation_v2_reviews` row
3. Livewire `Approvals\Queue`, `Approvals\Pipeline`, `Approvals\DecisionForm` (Setujui / Tolak / Kembalikan / Batalkan keputusan)
4. Read-only view: decision buttons visible only when policy `decide` / `revokeDecision` allows
5. Kembalikan note shown as a banner on the Show page while in draft
6. Notifications: v1 `EvaluationNotification` marquee messages + database notification to assigned AO (FCM added in Phase 8)
7. API: `ApprovalController` (queue, approve, reject, return, revoke), `EvaluationController` (index, show, print, send, pull back), `StageController` (show/save stages, loans, agunan)

### Verify before Phase 8
- AO sends → status `pending`, appears in Kabag queue, v1 marquee message created ✓
- Send blocked while warnings exist or stages incomplete ✓
- AO pulls back pending → draft ✓
- Kabag approves with different amount/tenor/rate → v1 columns set, `approval_user_id` set ✓
- Kabag rejects with note → status `rejected` ✓
- Kabag revokes within 24h → back to `pending`, fields cleared; after 24h → refused ✓
- Kembalikan with note → draft, AO sees note, edits, re-sends ✓
- AO (no `approve evaluations`) cannot decide (403); non-assigned users cannot pull back (403); nobody can edit non-draft (403) ✓
- Activity log and review history show every transition ✓

---

## Phase 8 — Flutter App v1

**Suggested model:** Strong

> Consider splitting into two goals: **8a** backend additions + Flutter auth/lists/supervisor, **8b** offline survey sync.

```
/goal Execute Phase 8 of .plan/evaluation-build-phases.md.
Read only the plan sections listed in Phase 8 "Read first".
Create the Flutter app in a separate folder outside the Laravel app (e.g. ../puriapps-mobile).
minSdk 26. Use the state management chosen in Phase 0.
Do not modify any v1 evaluation files, tables, or routes.
Done when the backend tests pass, the app builds with `flutter build apk --split-per-abi`,
and an automated test proves offline survey sync creates exactly one record and no duplicate photos
after repeated retries. List what must still be checked manually on a real Android 8 device.
Stop after Phase 8. Do not start Phase 9.
```

### Read first
- Refactor plan → **Mobile App (Flutter)**, **API Layer**

### Backend additions
1. `DeviceTokenController` + `device_tokens` table; FCM notification channel for decisions
2. Confirm all list endpoints are paginated and use slim resources

### Flutter app
3. Project setup: minSdk 26, **Riverpod**, Dio, flutter_secure_storage, Drift, cached_network_image, image compression, geolocator, camera/image_picker, firebase_messaging
4. Login → token in secure storage
5. **Collateral survey (offline-capable):** form, GPS, camera, local compression, Drift queue with `client_uuid`, photo upload queue with retry/backoff, per-item sync status
6. Collateral search/detail (online, debounced)
7. My evaluations: lazy list (`ListView.builder` + infinite scroll), status + stage progress, print view on demand
8. Approver (`approve evaluations`): queue, read-only view, Setujui / Tolak / Kembalikan forms
9. Push notifications → open the related evaluation
10. Build: `flutter build apk --split-per-abi`

### Verify before Phase 9
- Runs smoothly on a **real Android 8 device** ✓
- Survey offline (airplane mode) → reconnect → synced once, photos uploaded, no duplicates ✓
- Lists paginate; detail/print load only when opened ✓
- Supervisor decision on phone → AO receives push ✓

---

## Phase 9 — Loan Renewal

**Suggested model:** Fast

```
/goal Execute Phase 9 of .plan/evaluation-build-phases.md.
Read only the plan sections listed in Phase 9 "Read first".
Do not modify any v1 evaluation files, tables, or routes.
Done when every item in "Verify before Phase 10" passes, with feature tests for
the copy rules, unverified SLIK blocking, previous pivot price, and policy denial for non-approved evaluations.
Stop after Phase 9. Do not start Phase 10.
```

### Read first
- Refactor plan → **Feature: Perpanjang Pinjaman**

### Build
1. `RenewalService::renew()` — copy per table in plan; loans `is_verified = false`; re-attach collaterals with previous pivot price; `stage_completed_at` empty; `renewed_from_id` set
2. Job-type guard prompt before creating
3. Index dropdown: [🔄 Perpanjang Pinjaman] for approved evaluations (policy `renew`)
4. API: `POST /api/v2/evaluations/{evaluation}/renew`

### Verify before Phase 10
- Renew approved evaluation → new draft, loan amount blank, all stages open in sequence ✓
- SLIK "Lanjut" blocked until every copied loan is confirmed/edited/deleted ✓
- Agunan pivot price = previous evaluation's pivot price, editable ✓
- Draft / rejected evaluations cannot be renewed ✓

---

## Phase 10 — Swap & Archive v1

**Suggested model:** Manual — **no `/goal`**. You may use an agent to prepare the route swap and rename migration, but you review and run them yourself after a verified backup.

> Only after all phases are verified end-to-end in production use.

1. Full database backup
2. Routes: `evaluations-v2` → `evaluations`; remove v1 routes (add redirects from old URLs if bookmarked)
3. Delete v1 views (`evaluations/create.blade.php`, `partials/form-script.blade.php`) and v1 controller store/edit/update methods
4. **Rename** v1 tables → `archived_evaluations`, `archived_external_loans`, `archived_collaterals`
5. Read-only archive page for historical v1 evaluations
6. Optional: `php artisan v2:import-collaterals` (one-way copy into `collaterals_v2`)

> [!CAUTION]
> Never drop v1 tables. Rename only, after a verified backup.
