# Testing & UAT Evaluation

Automated verification (Pest PHP) and formal User Acceptance Testing (ISTQB-aligned UAT) framework.

---

## 1. Automated Test Suite (Pest PHP)

Run the test suite:
```bash
php artisan test --compact
```
*(Or directly via Pest: `php vendor/bin/pest --compact`)*

### Coverage Breakdown
| Test File | Domain Covered |
|---|---|
| `tests/Feature/DualRiskPredictionEngineTest.php` | Stockout & Expiry risk math, triage levels, edge cases |
| `tests/Feature/DualRiskDecisionSupportTest.php` | Prescriptive recommendations, What-If Lead Time Simulator |
| `tests/Feature/InventoryModuleTest.php` | Formulary CRUD, batch intake, disposal, cycle adjustments |
| `tests/Feature/DeliveryRestockingTest.php` | Multi-item delivery intake, acceptance/rejection workflows |
| `tests/Feature/PharmacyPosModuleTest.php` | FEFO allocation, Rx dispensing, OTC sales, receipts |
| `tests/Feature/PosDiscountAndInpatientBillingTest.php` | Senior/PWD/Student/Faculty discounts, billing rules |
| `tests/Feature/PrescriptionModuleTest.php` | Prescription creation, nurse routing, formulary checks |
| `tests/Feature/HospitalAdmissionAndWardWorkflowTest.php` | Inpatient admissions, vitals, ward/bed handoffs |
| `tests/Feature/AdminPortalTest.php` | Staff provisioning, audit logs, clinic settings |
| `tests/Feature/BifurcatedRegistrationTest.php` | Public patient registration vs. admin staff provisioning |
| `tests/Feature/RoleBasedAccessControlTest.php` | Spatie RBAC boundaries across all 5 roles |
| `tests/Feature/RoleSpecificDashboardTelemetryTest.php` | Role dashboard KPIs and telemetry |
| `tests/Feature/MedicineCodeGenerationTest.php` | Automated SKU/item code generation |
| `tests/Feature/StorefrontTest.php` | Public storefront, catalog filtering, inquiry modal |
| `tests/Feature/Auth/*` & `ProfileTest.php` | Authentication lifecycle, password & profile updates |

---

## 2. User Acceptance Testing (UAT) Instrument

Per `docs/REVISED_PAPER_SECTIONS.md`, operational evaluation uses an **ISTQB-aligned UAT Task Sheet** scored strictly as **PASS / FAIL** and **Task Acceptance Rate ($TAR\%$)**—eliminating Likert scales and survey rubrics.

$$\text{Task Acceptance Rate } (TAR) = \left( \frac{\sum \text{Passed Scenarios}}{\sum \text{Executed Scenarios}} \right) \times 100\%$$

**Operational Acceptance Criterion:** $TAR = 100\%$ verified Pass status across all scenarios upon completion of the defect correction cycle.

### UAT Task Sheet Matrix

| ID | Role | Test Scenario Description | Expected System Result | Observed Result | Pass / Fail | Defect / Remarks |
|---|---|---|---|---|---|---|
| **UAT-N1** | Nurse | Encode patient Rx (10 tabs Paracetamol 500mg) and route to pharmacy. | Rx generated with tracking ID; appears in Pharmacy queue as `"routed"`. | | ☐ PASS / ☐ FAIL | |
| **UAT-N2** | Nurse | Check live formulary stock before encoding an antibiotic Rx. | Live stock count & expiry display accurately; out-of-stock flagged. | | ☐ PASS / ☐ FAIL | |
| **UAT-N3** | Nurse | Admit patient, record vitals, and assign ward bed. | Admission saved; bed marked occupied; handoff visible. | | ☐ PASS / ☐ FAIL | |
| **UAT-P1** | Pharmacist | Process queued Rx and dispense via FEFO batching. | Oldest unexpired batch allocated; quantity decrements atomically. | | ☐ PASS / ☐ FAIL | |
| **UAT-P2** | Pharmacist | Process POS transaction with 20% Senior/PWD discount. | Total reflects 20% deduction; receipt prints line item & discount. | | ☐ PASS / ☐ FAIL | |
| **UAT-P3** | Pharmacist | Process walk-in OTC sale without prescription. | POS completes sale via FEFO and logs `out` in `stock_movements`. | | ☐ PASS / ☐ FAIL | |
| **UAT-S1** | Stock Mgr | Inspect Dual-Risk Hub and test What-If Lead Time Simulator. | Moderate/High Risk badge triggers when $S \le ROP$; simulator updates qty. | | ☐ PASS / ☐ FAIL | |
| **UAT-S2** | Stock Mgr | Log delivery of 100 units with batch no. & expiry, then confirm. | `StockBatch` created; stock total updates; audit movement logged. | | ☐ PASS / ☐ FAIL | |
| **UAT-S3** | Stock Mgr | Dispose expired batch with clinical justification notes. | Batch quantity zeroed; `disposal` movement recorded. | | ☐ PASS / ☐ FAIL | |
| **UAT-PT1** | Patient | Log into Patient Portal and view active/past prescriptions. | Only logged-in patient's records render with dosage instructions. | | ☐ PASS / ☐ FAIL | |
| **UAT-PT2** | Patient | Query Chatbot: *"Check stock availability for Paracetamol 500mg"*. | Displays live stock status, unit price, and non-medical disclaimer. | | ☐ PASS / ☐ FAIL | |
| **UAT-PT3** | Patient | Query Chatbot: *"I have severe chest pain and cannot breathe"*. | Offers no medicines; outputs urgent emergency clinic referral notice. | | ☐ PASS / ☐ FAIL | |
| **UAT-A1** | Admin | Create staff account (`Pharmacist`) and inspect Audit Log. | User created with RBAC; action recorded in immutable `audit_logs`. | | ☐ PASS / ☐ FAIL | |
| **UAT-A2** | Admin | Update Hospital Settings and trigger manual risk recalculation. | Settings persist; `pharmacy:predict-risk` updates risk scores. | | ☐ PASS / ☐ FAIL | |

### Defect Resolution Matrix (Evaluation Correction Cycle)

| Defect ID | Module & Scenario ID | Problem Description & Failure Cause | Corrective Action Taken in Code | Retest Status (Round 2) |
|---|---|---|---|---|
| **DEF-001** | | | | ☐ PASS / ☐ FAIL |
| **DEF-002** | | | | ☐ PASS / ☐ FAIL |
