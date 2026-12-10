# V1 to V2 Field Checklist & Schema Mapping

This document provides a field-by-field verification checklist demonstrating that **every field stored by v1** (`evaluations`, `collaterals`, `customer_external_loans`, `evaluation_guarantors`, `evaluation_custom_assets`, `evaluation_scores`, `EvaluationController@store`) is fully accounted for in the V2 schema.

---

## 1. Core Evaluation (`evaluations_v2`)

| V1 Source Column / Form Field | V1 Data Type | V2 Table & Column | Status | Notes |
|---|---|---|---|---|
| `customer_id` | foreignId (customers) | `evaluations_v2.customer_id` | Included | Customer reference |
| `user_id` | foreignId (users) | `evaluations_v2.user_id` | Included | Assigned Account Officer (AO) |
| `application_id` | string (unique) | `evaluations_v2.application_id` | Included | Application identifier (e.g. BPRPURI/...) |
| `office_branch` | string | `evaluations_v2.office_branch` | Included | Branch (default 'Kantor Pusat') |
| `evaluation_date` | date | `evaluations_v2.evaluation_date` | Included | Date of evaluation |
| `loan_type` | string | `evaluations_v2.loan_type` | Included | Pinjaman Angsuran / Musiman |
| `loan_amount` | decimal(15,2) | `evaluations_v2.loan_amount` | Included | Requested loan principal |
| `loan_term_months` | integer | `evaluations_v2.loan_term_months` | Included | Requested tenor in months |
| `loan_interest_rate` | decimal(5,2) | `evaluations_v2.loan_interest_rate` | Included | Annual interest rate (percent) |
| `loan_scheme` | string | `evaluations_v2.loan_scheme` | Included | Skema 1, 2, etc. |
| `loan_purpose` | text | `evaluations_v2.loan_purpose` | Included | Purpose of loan |
| `seasonal_loan_repayment_source` | string | `evaluations_v2.seasonal_loan_repayment_source` | Included | Repayment source for seasonal loan |
| `old_loan_type` | string | `evaluations_v2.old_loan_type` | Included | Previous loan type |
| `old_loan_amount` | decimal(15,2) | `evaluations_v2.old_loan_amount` | Included | Previous loan amount |
| `old_loan_term_months` | integer | `evaluations_v2.old_loan_term_months` | Included | Previous loan tenor |
| `old_loan_interest_rate` | decimal(5,2) | `evaluations_v2.old_loan_interest_rate` | Included | Previous loan interest rate |
| `old_loan_purpose` | text | `evaluations_v2.old_loan_purpose` | Included | Previous loan purpose |
| `old_seasonal_loan_repayment_source` | string | `evaluations_v2.old_seasonal_loan_repayment_source` | Included | Previous seasonal repayment source |
| `customer_type` | string | `evaluations_v2.customer_type` | Included | Lama / Baru |
| `customer_status` | string | `evaluations_v2.customer_status` | Included | Wirausaha / Karyawan / Profesional |
| `customer_profile` | text | `evaluations_v2.customer_profile` | Included | Profile overview |
| `customer_dependents` | integer | `evaluations_v2.customer_dependents` | Included | Number of dependents (tanggungan) |
| `economic_sector` | string | `evaluations_v2.economic_sector` | Included | Sektor ekonomi |
| `economic_sector_code` | string | `evaluations_v2.economic_sector_code` | Included | Sektor ekonomi code |
| `non_bank_third_party` | string | `evaluations_v2.non_bank_third_party` | Included | Pihak ketiga bukan bank |
| `non_bank_third_party_code` | string | `evaluations_v2.non_bank_third_party_code` | Included | Pihak ketiga code |
| `customer_employment_status` | string | `evaluations_v2.customer_employment_status` | Included | Status pekerjaan karyawan |
| `customer_employee_status` | string | `evaluations_v2.customer_employee_status` | Included | Status pegawai (tetap/kontrak) |
| `customer_company_sector` | string | `evaluations_v2.customer_company_sector` | Included | Bidang/sektor perusahaan |
| `customer_company_employee_count` | string | `evaluations_v2.customer_company_employee_count` | Included | Jumlah karyawan perusahaan |
| `customer_company_salary_frequency` | string | `evaluations_v2.customer_company_salary_frequency` | Included | Frekuensi penerimaan gaji |
| `customer_company_payday` | date | `evaluations_v2.customer_company_payday` | Included | Tanggal gajian |
| `customer_company_name` | string | `evaluations_v2.customer_company_name` | Included | Nama perusahaan |
| `customer_company_address` | text | `evaluations_v2.customer_company_address` | Included | Alamat kantor |
| `customer_company_phone` | string | `evaluations_v2.customer_company_phone` | Included | Telepon kantor |
| `customer_company_position` | string | `evaluations_v2.customer_company_position` | Included | Jabatan karyawan |
| `customer_company_years` | string | `evaluations_v2.customer_company_years` | Included | Lama bekerja |
| `customer_entrepreneurship_status` | string | `evaluations_v2.customer_entrepreneurship_status` | Included | Status kewirausahaan |
| `customer_entreprenuership_type` | string | `evaluations_v2.customer_entreprenuership_type` | Included | Bidang usaha |
| `customer_entreprenuership_name` | string | `evaluations_v2.customer_entreprenuership_name` | Included | Nama usaha |
| `customer_entreprenuership_legality` | string | `evaluations_v2.customer_entreprenuership_legality` | Included | Legalitas usaha (Ada/Tidak) |
| `customer_entreprenuership_ownership` | string | `evaluations_v2.customer_entreprenuership_ownership` | Included | Kepemilikan tempat usaha |
| `customer_entreprenuership_year` | integer | `evaluations_v2.customer_entreprenuership_year` | Included | Lama usaha (tahun) |
| `customer_entreprenuership_tax_id` | string | `evaluations_v2.customer_entreprenuership_tax_id` | Included | NPWP usaha |
| `customer_entreprenuership_legality_id` | string | `evaluations_v2.customer_entreprenuership_legality_id` | Included | NIB usaha |
| `customer_entreprenuership_legality_register_id` | string | `evaluations_v2.customer_entreprenuership_legality_register_id` | Included | SKU / Nomor register usaha |
| `customer_entreprenuership_description` | text | `evaluations_v2.customer_entreprenuership_description` | Included | Deskripsi usaha |
| `customer_entreprenuership_products` | string | `evaluations_v2.customer_entreprenuership_products` | Included | Produk yang dijual |
| `customer_entreprenuership_place_status` | string | `evaluations_v2.customer_entreprenuership_place_status` | Included | Status tempat usaha |
| `customer_entreprenuership_phone` | string | `evaluations_v2.customer_entreprenuership_phone` | Included | Telepon tempat usaha |
| `customer_entreprenuership_employee_count` | string | `evaluations_v2.customer_entreprenuership_employee_count` | Included | Jumlah karyawan usaha |
| `business_latitude` | string | `evaluations_v2.business_latitude` | Included | Koordinat latitude tempat usaha/kerja |
| `business_longitude` | string | `evaluations_v2.business_longitude` | Included | Koordinat longitude tempat usaha/kerja |
| `business_village` | string | `evaluations_v2.business_village` | Included | Kelurahan/desa |
| `business_district` | string | `evaluations_v2.business_district` | Included | Kecamatan |
| `business_regency` | string | `evaluations_v2.business_regency` | Included | Kabupaten/kota |
| `business_province` | string | `evaluations_v2.business_province` | Included | Provinsi |
| `path_distance` | decimal(8,2) | `evaluations_v2.path_distance` | Included | Jarak ke kantor BPR (km) |
| `business_legality_path` | string | `evaluations_v2.business_legality_path` | Included | Foto legalitas usaha |
| `business_detail_1_path` | string | `evaluations_v2.business_detail_1_path` | Included | Foto usaha 1 |
| `business_detail_2_path` | string | `evaluations_v2.business_detail_2_path` | Included | Foto usaha 2 |
| `business_location_image_path` | string | `evaluations_v2.business_location_image_path` | Included | Map pin capture / screenshot |
| `document_checklist` | json | `evaluations_v2.document_checklist` | Included | Checklist dokumen kelengkapan |
| `status` / `approval_status` | string | `evaluations_v2.approval_status` | Included | draft, pending, approved, rejected |
| `approval_note` | text | `evaluations_v2.approval_note` | Included | Catatan persetujuan / revisi |
| `approved_amount` | decimal(15,2) | `evaluations_v2.approved_amount` | Included | Plafon disetujui |
| `approved_tenor` | integer | `evaluations_v2.approved_tenor` | Included | Tenor disetujui (bulan) |
| `approved_interest_rate` | decimal(5,2) | `evaluations_v2.approved_interest_rate` | Included | Suku bunga disetujui |
| `approval_user_id` | foreignId (users) | `evaluations_v2.approval_user_id` | Included | User yang memutuskan (Kabag) |
| (new v2) `decided_at` | timestamp | `evaluations_v2.decided_at` | Included | Timestamp persetujuan / penolakan (24h revoke window) |
| (new v2) `rejection_reason` | string | `evaluations_v2.rejection_reason` | Included | Standard rejection code |
| (new v2) `stage_completed_at` | json | `evaluations_v2.stage_completed_at` | Included | Timestamp completion per stage |
| (new v2) `stage_warnings` | json | `evaluations_v2.stage_warnings` | Included | Array of warned stage names |
| (new v2) `stage_summaries` | json | `evaluations_v2.stage_summaries` | Included | Key metrics frozen per stage |
| (new v2) `submitted_at` | timestamp | `evaluations_v2.submitted_at` | Included | Timestamp when submitted to Kabag |
| (new v2) `submitted_snapshot` | json | `evaluations_v2.submitted_snapshot` | Included | Frozen metrics snapshot upon submission |
| (new v2) `renewed_from_id` | foreignId | `evaluations_v2.renewed_from_id` | Included | Reference to previous evaluation |
| 5C Scores (`char_*`, `cap_*`, `capital_*`, `cond_*`, `col_*`, `final_score`) | integers & decimals | `evaluations_v2.*` + `evaluation_v2_scores` | Included | Maintained on core table for instant reporting and detailed rows in scores |

---

## 2. Cash Flow (`evaluation_v2_cashflows`)

| V1 Source Column | V1 Data Type | V2 Table & Column | Status |
|---|---|---|---|
| `min_monthly_cash_bank_balance` | decimal(15,2) | `evaluation_v2_cashflows.min_monthly_cash_bank_balance` | Included |
| `op_opening_balance_before` | decimal(15,2) | `evaluation_v2_cashflows.op_opening_balance_before` | Included |
| `op_opening_balance_after` | decimal(15,2) | `evaluation_v2_cashflows.op_opening_balance_after` | Included |
| `cash_in_salary_before` | decimal(15,2) | `evaluation_v2_cashflows.cash_in_salary_before` | Included |
| `cash_in_salary_after` | decimal(15,2) | `evaluation_v2_cashflows.cash_in_salary_after` | Included |
| `cash_in_business_before` | decimal(15,2) | `evaluation_v2_cashflows.cash_in_business_before` | Included |
| `cash_in_business_after` | decimal(15,2) | `evaluation_v2_cashflows.cash_in_business_after` | Included |
| `cash_in_other_before` | decimal(15,2) | `evaluation_v2_cashflows.cash_in_other_before` | Included |
| `cash_in_other_after` | decimal(15,2) | `evaluation_v2_cashflows.cash_in_other_after` | Included |
| `cash_in_other_details` | json | `evaluation_v2_cashflows.cash_in_other_details` | Included |
| `cash_in_total_before` | decimal(15,2) | `evaluation_v2_cashflows.cash_in_total_before` | Included |
| `cash_in_total_after` | decimal(15,2) | `evaluation_v2_cashflows.cash_in_total_after` | Included |
| `other_bank_installments_before` | decimal(15,2) | `evaluation_v2_cashflows.other_bank_installments_before` | Included |
| `other_bank_installments_after` | decimal(15,2) | `evaluation_v2_cashflows.other_bank_installments_after` | Included |
| `hh_living_before` / `hh_living_after` | decimal(15,2) | `evaluation_v2_cashflows.hh_living_before` / `after` | Included |
| `hh_utilities_before` / `hh_utilities_after` | decimal(15,2) | `evaluation_v2_cashflows.hh_utilities_before` / `after` | Included |
| `hh_education_before` / `hh_education_after` | decimal(15,2) | `evaluation_v2_cashflows.hh_education_before` / `after` | Included |
| `hh_telecom_before` / `hh_telecom_after` | decimal(15,2) | `evaluation_v2_cashflows.hh_telecom_before` / `after` | Included |
| `hh_transport_before` / `hh_transport_after` | decimal(15,2) | `evaluation_v2_cashflows.hh_transport_before` / `after` | Included |
| `hh_entertainment_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.hh_entertainment_before` / `after` | Included |
| `hh_rent_before` / `hh_rent_after` | decimal(15,2) | `evaluation_v2_cashflows.hh_rent_before` / `after` | Included |
| `hh_other_before` / `hh_other_after` | decimal(15,2) | `evaluation_v2_cashflows.hh_other_before` / `after` | Included |
| `hh_total_before` / `hh_total_after` | decimal(15,2) | `evaluation_v2_cashflows.hh_total_before` / `after` | Included |
| `biz_hpp_before` / `biz_hpp_after` | decimal(15,2) | `evaluation_v2_cashflows.biz_hpp_before` / `after` | Included |
| `biz_labor_before` / `biz_labor_after` | decimal(15,2) | `evaluation_v2_cashflows.biz_labor_before` / `after` | Included |
| `biz_telecom_before` / `biz_telecom_after` | decimal(15,2) | `evaluation_v2_cashflows.biz_telecom_before` / `after` | Included |
| `biz_transport_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.biz_transport_before` / `after` | Included |
| `biz_utilities_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.biz_utilities_before` / `after` | Included |
| `biz_rent_before` / `biz_rent_after` | decimal(15,2) | `evaluation_v2_cashflows.biz_rent_before` / `after` | Included |
| `biz_other_before` / `biz_other_after` | decimal(15,2) | `evaluation_v2_cashflows.biz_other_before` / `after` | Included |
| `biz_total_before` / `biz_total_after` | decimal(15,2) | `evaluation_v2_cashflows.biz_total_before` / `after` | Included |
| `other_expenses_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.other_expenses_before` / `after` | Included |
| `cash_out_total_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.cash_out_total_before` / `after` | Included |
| `net_cash_flow_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.net_cash_flow_before` / `after` | Included |
| `end_op_balance_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.end_op_balance_before` / `after` | Included |
| `capital_injection_amount` | decimal(15,2) | `evaluation_v2_cashflows.capital_injection_amount` | Included |
| `loan_provision_cost` | decimal(15,2) | `evaluation_v2_cashflows.loan_provision_cost` | Included |
| `loan_administration_cost` | decimal(15,2) | `evaluation_v2_cashflows.loan_administration_cost` | Included |
| `loan_duty_stamp_cost` | decimal(15,2) | `evaluation_v2_cashflows.loan_duty_stamp_cost` | Included |
| `loan_notary_public_cost` | decimal(15,2) | `evaluation_v2_cashflows.loan_notary_public_cost` | Included |
| `loan_insurance_cost` | decimal(15,2) | `evaluation_v2_cashflows.loan_insurance_cost` | Included |
| `loan_other_cost` | decimal(15,2) | `evaluation_v2_cashflows.loan_other_cost` | Included |
| `loan_provision_rate` | decimal(5,2) | `evaluation_v2_cashflows.loan_provision_rate` | Included |
| `loan_admin_rate` | decimal(5,2) | `evaluation_v2_cashflows.loan_admin_rate` | Included |
| `loan_total_cost` | decimal(15,2) | `evaluation_v2_cashflows.loan_total_cost` | Included |
| `rekomendasi_loan_provision_cost` | decimal(15,2) | `evaluation_v2_cashflows.rekomendasi_loan_provision_cost` | Included |
| `rekomendasi_loan_administration_cost` | decimal(15,2) | `evaluation_v2_cashflows.rekomendasi_loan_administration_cost` | Included |
| `rekomendasi_loan_duty_stamp_cost` | decimal(15,2) | `evaluation_v2_cashflows.rekomendasi_loan_duty_stamp_cost` | Included |
| `rekomendasi_loan_notary_public_cost` | decimal(15,2) | `evaluation_v2_cashflows.rekomendasi_loan_notary_public_cost` | Included |
| `rekomendasi_loan_insurance_cost` | decimal(15,2) | `evaluation_v2_cashflows.rekomendasi_loan_insurance_cost` | Included |
| `rekomendasi_loan_other_cost` | decimal(15,2) | `evaluation_v2_cashflows.rekomendasi_loan_other_cost` | Included |
| `installment_proposed_rate` | decimal(5,2) | `evaluation_v2_cashflows.installment_proposed_rate` | Included |
| `installment_proposed_term` | integer | `evaluation_v2_cashflows.installment_proposed_term` | Included |
| `installment_proposed_total` | decimal(15,2) | `evaluation_v2_cashflows.installment_proposed_total` | Included |
| `installment_proposed_interest` | decimal(15,2) | `evaluation_v2_cashflows.installment_proposed_interest` | Included |
| `installment_proposed_principal` | decimal(15,2) | `evaluation_v2_cashflows.installment_proposed_principal` | Included |
| `installment_proposed_amount` | decimal(15,2) | `evaluation_v2_cashflows.installment_proposed_amount` | Included |
| `cash_bank_total_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.cash_bank_total_before` / `after` | Included |
| `loan_rem_balance_before` / `after` | decimal(15,2) | `evaluation_v2_cashflows.loan_rem_balance_before` / `after` | Included |
| `roi_percent` | decimal(8,2) | `evaluation_v2_cashflows.roi_percent` | Included |
| `roe_percent` | decimal(8,2) | `evaluation_v2_cashflows.roe_percent` | Included |
| `dscr` | decimal(8,2) | `evaluation_v2_cashflows.dscr` | Included |
| `debt_to_income_ratio` | decimal(8,2) | `evaluation_v2_cashflows.debt_to_income_ratio` | Included |
| `net_profit_margin` | decimal(8,2) | `evaluation_v2_cashflows.net_profit_margin` | Included |
| `rpc_ratio` | decimal(5,2) | `evaluation_v2_cashflows.rpc_ratio` | Included |
| (new v2 authoritative) `net_cash_flow` | decimal(15,2) | `evaluation_v2_cashflows.net_cash_flow` | Included | Authoritative computed net cash flow |
| (new v2 authoritative) `dsr` | decimal(6,2) | `evaluation_v2_cashflows.dsr` | Included | Debt service ratio |
| (new v2 authoritative) `max_loan` | decimal(15,2) | `evaluation_v2_cashflows.max_loan` | Included | Maximum loan capability |
| (new v2 authoritative) `proposed_installment` | decimal(15,2) | `evaluation_v2_cashflows.proposed_installment` | Included | Computed monthly installment |

---

## 3. Balance Sheet (`evaluation_v2_balance_sheets`)

| V1 Source Column | V1 Data Type | V2 Table & Column | Status | Notes |
|---|---|---|---|---|
| `gold_before` / `gold_after` | decimal(15,2) | `evaluation_v2_balance_sheets.gold_before` / `after` | Included | Emas / Perhiasan |
| `receivables_before` / `after` | decimal(15,2) | `evaluation_v2_balance_sheets.receivables_before` / `after` | Included | Piutang |
| `other_assets_before` / `after` | decimal(15,2) | `evaluation_v2_balance_sheets.other_assets_before` / `after` | Included | Aset lain |
| `liab_third_party_before` / `after` | decimal(15,2) | `evaluation_v2_balance_sheets.liab_third_party_before` / `after` | Included | Hutang pihak ketiga |
| `liab_bpr_before` / `after` | decimal(15,2) | `evaluation_v2_balance_sheets.liab_bpr_before` / `after` | Included | Hutang BPR |
| `liab_other_before` / `after` | decimal(15,2) | `evaluation_v2_balance_sheets.liab_other_before` / `after` | Included | Hutang lainnya |
| `equity_own_before` / `after` | decimal(15,2) | `evaluation_v2_balance_sheets.equity_own_before` / `after` | Included | Modal sendiri |
| `profit_current_before` / `after` | decimal(15,2) | `evaluation_v2_balance_sheets.profit_current_before` / `after` | Included | Laba berjalan |
| `profit_past_before` / `after` | decimal(15,2) | `evaluation_v2_balance_sheets.profit_past_before` / `after` | Included | Laba ditahan |
| `kas_usaha` | decimal(15,2) | `evaluation_v2_balance_sheets.kas_usaha` | Included | Kas usaha |
| `piutang_usaha` | decimal(15,2) | `evaluation_v2_balance_sheets.piutang_usaha` | Included | Piutang usaha |
| `persediaan` | decimal(15,2) | `evaluation_v2_balance_sheets.persediaan` | Included | Persediaan barang dagangan |
| `kewajiban_lancar` | decimal(15,2) | `evaluation_v2_balance_sheets.kewajiban_lancar` | Included | Hutang lancar |
| `kewajiban_jangka_panjang` | decimal(15,2) | `evaluation_v2_balance_sheets.kewajiban_jangka_panjang` | Included | Hutang jangka panjang |
| `modal_usaha` | decimal(15,2) | `evaluation_v2_balance_sheets.modal_usaha` | Included | Modal usaha |
| (new v2 calculated) `total_assets` | decimal(15,2) | `evaluation_v2_balance_sheets.total_assets` | Included | Total aktiva / assets |
| (new v2 calculated) `dar` | decimal(6,2) | `evaluation_v2_balance_sheets.dar` | Included | Debt to Asset Ratio |
| (new v2 calculated) `der` | decimal(6,2) | `evaluation_v2_balance_sheets.der` | Included | Debt to Equity Ratio |

---

## 4. External Loans / SLIK (`evaluation_v2_loans`)

| V1 Source Column | V1 Data Type | V2 Table & Column | Status |
|---|---|---|---|
| `bank_name` | string | `evaluation_v2_loans.bank_name` | Included |
| `collectibility` | enum/string | `evaluation_v2_loans.collectibility` | Included |
| `realization_date` | date | `evaluation_v2_loans.realization_date` | Included |
| `maturity_date` | date | `evaluation_v2_loans.maturity_date` | Included |
| `original_amount` | decimal(15,2) | `evaluation_v2_loans.original_amount` | Included |
| `outstanding_balance` | decimal(15,2) | `evaluation_v2_loans.outstanding_balance` | Included |
| `term_months` | integer | `evaluation_v2_loans.term_months` | Included |
| `interest_rate` | decimal(5,2) | `evaluation_v2_loans.interest_rate` | Included |
| `interest_method` | string | `evaluation_v2_loans.interest_method` | Included |
| `installment_amount` | decimal(15,2) | `evaluation_v2_loans.installment_amount` | Included |
| (new v2) `is_verified` | boolean | `evaluation_v2_loans.is_verified` | Included |

---

## 5. Guarantors (`evaluation_v2_guarantors`)

| V1 Source Column | V1 Data Type | V2 Table & Column | Status |
|---|---|---|---|
| `name` | string | `evaluation_v2_guarantors.name` | Included |
| `relationship` | string | `evaluation_v2_guarantors.relationship` | Included |

---

## 6. Custom Assets (`evaluation_v2_custom_assets`)

| V1 Source Column | V1 Data Type | V2 Table & Column | Status |
|---|---|---|---|
| `name` | string | `evaluation_v2_custom_assets.name` | Included |
| `type` | string | `evaluation_v2_custom_assets.type` | Included |
| `estimated_price` | decimal(15,2) | `evaluation_v2_custom_assets.estimated_price` | Included |

---

## 7. Scores (`evaluation_v2_scores`)

| V1 Source Column | V1 Data Type | V2 Table & Column | Status |
|---|---|---|---|
| `component` / `credit_scoring_component_id` | string | `evaluation_v2_scores.component` | Included (character, capacity, capital, condition, collateral) |
| `score` | decimal(5,2) | `evaluation_v2_scores.score` | Included |
| `weight` | decimal(5,2) | `evaluation_v2_scores.weight` | Included |
| `weighted_value` | decimal(5,2) | `evaluation_v2_scores.weighted_score` | Included |
| `note` | text | `evaluation_v2_scores.notes` | Included |

---

## 8. Collaterals (`collaterals_v2`) & Photos (`collateral_v2_photos`)

| V1 Source Column | V1 Data Type | V2 Table & Column | Status | Notes |
|---|---|---|---|---|
| (new v2) `client_uuid` | uuid | `collaterals_v2.client_uuid` | Included | Offline mobile sync |
| `type` | string | `collaterals_v2.type` | Included | certificate, vehicle, deposit |
| `owner_name` | string | `collaterals_v2.owner_name` | Included | Owner name |
| `owner_ktp` | string | `collaterals_v2.owner_ktp` | Included | KTP number |
| `proof_type` | string | `collaterals_v2.proof_type` | Included | SHM, BPKB, etc. |
| `proof_number` | string | `collaterals_v2.proof_number` | Included | Sertifikat / BPKB number |
| `proof_number_2` | string | `collaterals_v2.proof_number_2` | Included | Surat ukur number |
| `proof_date` | date | `collaterals_v2.proof_date` | Included | Tanggal kepemilikan |
| `allocation` | string | `collaterals_v2.allocation` | Included | Peruntukan / penggunaan |
| `market_value` | decimal(15,2) | `collaterals_v2.market_value` | Included | Survey market value |
| `bank_value` | decimal(15,2) | `collaterals_v2.bank_value` | Included | Survey bank value |
| `vehicle_brand` | string | `collaterals_v2.vehicle_brand` | Included | Merk kendaraan |
| `vehicle_model` | string | `collaterals_v2.vehicle_model` | Included | Model kendaraan |
| `vehicle_plate_number` | string | `collaterals_v2.vehicle_plate_number` | Included | No polisi |
| `vehicle_year` | string | `collaterals_v2.vehicle_year` | Included | Tahun pembuatan |
| `vehicle_color` | string | `collaterals_v2.vehicle_color` | Included | Warna kendaraan |
| `vehicle_frame_number` | string | `collaterals_v2.vehicle_frame_number` | Included | No rangka |
| `vehicle_engine_number` | string | `collaterals_v2.vehicle_engine_number` | Included | No mesin |
| `vehicle_cc` | integer | `collaterals_v2.vehicle_cc` | Included | Kapasitas mesin (CC) |
| `property_address` | text | `collaterals_v2.property_address` | Included | Alamat sertifikat / tanah |
| `property_surface_area` | decimal(10,2) | `collaterals_v2.property_surface_area` | Included | Luas tanah |
| `property_building_area` | decimal(10,2) | `collaterals_v2.property_building_area` | Included | Luas bangunan |
| `peruntukan_tanah` | string | `collaterals_v2.peruntukan_tanah` | Included | Peruntukan tanah |
| `lebar_jalan` | decimal(8,2) | `collaterals_v2.lebar_jalan` | Included | Lebar jalan |
| `kondisi_bangunan` | string | `collaterals_v2.kondisi_bangunan` | Included | Kondisi bangunan |
| `material_pondasi` | string | `collaterals_v2.material_pondasi` | Included | Pondasi |
| `material_tembok` | string | `collaterals_v2.material_tembok` | Included | Tembok |
| `material_atap` | string | `collaterals_v2.material_atap` | Included | Atap |
| `material_kusen` | string | `collaterals_v2.material_kusen` | Included | Kusen |
| `material_daun_pintu` | string | `collaterals_v2.material_daun_pintu` | Included | Daun pintu |
| `latitude` / `longitude` | decimal(10,7) | `collaterals_v2.latitude` / `longitude` | Included | GPS coordinates |
| `location_address` | string | `collaterals_v2.location_address` | Included | Alamat titik lokasi |
| `village`, `district`, `regency`, `province` | strings | `collaterals_v2.village`, `district`, `regency`, `province` | Included | Administrasi wilayah |
| `path_distance` | decimal(10,2) | `collaterals_v2.path_distance` | Included | Jarak ke kantor (km) |
| `location_image` | string | `collaterals_v2.location_image` | Included | Map pin screenshot |
| `tax_approach_method` | string | `collaterals_v2.tax_approach_method` | Included | Metode taksasi |
| `tax_valuation_sources` | string | `collaterals_v2.tax_valuation_sources` | Included | JSON sumber pembanding |
| `tax_average_source_value` | decimal(15,2) | `collaterals_v2.tax_average_source_value` | Included | Rata-rata nilai pembanding |
| `value_according_to_rule` | decimal(15,2) | `collaterals_v2.value_according_to_rule` | Included | Nilai aturan |
| `value_according_to_liquidation` | decimal(15,2) | `collaterals_v2.value_according_to_liquidation` | Included | Nilai likuidasi |
| `tax_final_value` | decimal(15,2) | `collaterals_v2.tax_final_value` | Included | Nilai taksasi akhir |
| `notes` | text | `collaterals_v2.notes` | Included | Catatan agunan |
| (new v2) `surveyed_by` | foreignId (users) | `collaterals_v2.surveyed_by` | Included | Officer who surveyed collateral |
| (new v2) `survey_date` | date | `collaterals_v2.survey_date` | Included | Tanggal survey agunan |
| (new v2) `status` | string | `collaterals_v2.status` | Included | draft / surveyed |
| Photos (`property_image_*`, `vehicle_image_*`, `image_proof`, `image_owner`) | string paths | `collateral_v2_photos` | Normalized | Normalized photo table supporting multiple photos per kind, thumbnails, sort order |

---

## 9. Evaluation-Collateral Pivot (`collateral_evaluation_v2`)

| Field | Type | Description |
|---|---|---|
| `evaluation_v2_id` | foreignId (evaluations_v2) | Reference to evaluation |
| `collateral_v2_id` | foreignId (collaterals_v2) | Reference to collateral |
| `market_value` | decimal(15,2) | Specific market value for this evaluation |
| `bank_value` | decimal(15,2) | Specific bank value for this evaluation |
| `created_at`, `updated_at` | timestamps | Tracking timestamps |

---

## 10. Audit History (`evaluation_v2_reviews`)

| Field | Type | Description |
|---|---|---|
| `id` | id | Primary key |
| `evaluation_v2_id` | foreignId (evaluations_v2) | Reference to evaluation |
| `reviewer_id` | foreignId (users) | User who took action |
| `decision` | string | sent \| pulled_back \| approved \| rejected \| returned \| revoked |
| `approved_amount` | decimal(15,2) | Approved principal |
| `approved_tenor` | integer | Approved tenor |
| `approved_interest_rate` | decimal(5,2) | Approved interest rate |
| `rejection_reason` | string | Key from standard rejection list |
| `notes` | text | Notes, syarat persetujuan, atau catatan perbaikan |
| `created_at`, `updated_at` | timestamps | Audit trail timestamps |
