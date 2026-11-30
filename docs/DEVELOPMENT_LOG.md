# Development Log

Chronological engineering log of development sessions and milestones.

---

### Session 1 — 2026-09-17: Removal of Medical Secretary Role & Nurse Prescription Workflow
- Purged legacy `medical_secretary` role from Spatie database tables and application logic (`2026_09_17_101706_remove_medical_secretary_role.php`).
- Established the 5 canonical system roles: `nurse`, `pharmacist`, `stock_manager`, `patient`, `admin`.
- Transitioned prescription creation and routing exclusively to nursing staff (`role:nurse`).

### Session 2 — 2026-09-18: Nurse Portal UI/UX Overhaul & Floating Prescription Encoder
- Built `<x-nurse-layout>` with USM institutional accents and persistent desktop/mobile navigation.
- Added Alpine.js floating prescription modal (`partials/modal-create.blade.php`), live formulary cross-check (`/prescriptions/inventory`), and Patient Directory (`/prescriptions/patients`).

### Session 3 — 2026-09-19: Core Inventory Module Implementation
- Created `InventoryService` providing `receiveBatch()`, `disposeBatch()`, and `adjustStock()`.
- Created `InventoryController` under `role:stock_manager` guard with disposal modals and movement logs.

### Session 4 — 2026-09-20: Multi-Medicine Deliveries & Restocking Workflows
- Created `deliveries` and `delivery_items` tables (`2026_09_20_123518_create_deliveries_and_delivery_items_tables.php`).
- Implemented delivery acceptance/rejection (`confirmDeliveryRequest()`, `cancelDeliveryRequest()`), purchase price tracking, and printable PDF formulary export (`/inventory/export-pdf`).

### Session 5 — 2026-09-21: Dual-Risk Prediction Engine Implementation
- Added risk score columns (`2026_09_21_030000_add_risk_scores_to_medicines_and_stock_batches_tables.php`).
- Implemented `RiskPredictionService` ($D_c$, $S_r$, $E_r$), 3-tier triage matrix, and the Dual-Risk Analytics Hub (`/inventory/risk-engine`).

### Session 6 — 2026-09-22: POS Statutory Discounts, Admin Portal & Audit Trails
- Implemented Senior Citizen (20%), PWD (20%), USM Student (10%), and Faculty (15%) discounts in `DispensingService` and `PosController`.
- Built Admin Portal (`/admin/*`), immutable `audit_logs`, bifurcated registration, Patient Portal (`/patient/dashboard`), and login demo switch.

### Session 7 — 2026-09-24: Refactoring, POS UI Optimization & Hardening
- Decoupled inpatient discharge billing from pharmacy POS (`5ad9acb`).
- Added logout confirmation prompts across all clinical layouts (`25f870b`).
- Verified full Pest test suite (115 tests, 616 assertions) and Pint formatting.

### Session 8 — 2026-10-15 to 2026-11-22: Hospital Ward Expansion, What-If Simulator & Paper Revisions
- Expanded clinical workflows to include inpatient admissions, vitals tracking, collapsible ward accordions, and nurse station handoffs (`77e7a16`, `35f3b62`).
- Upgraded Dual-Risk Analytics Hub with prescriptive Decision Support and What-If Lead Time Simulator (`c473f9d`).
- Added `DummyHospitalDataSeeder` (`73cb78c`) and optimized role dashboards (`4b086de`).
- Drafted `docs/REVISED_PAPER_SECTIONS.md` aligning evaluation methodology to pure ISTQB UAT, formalizing FEFO $Q_{prior}$ expiry math, and tightening chatbot clinical safeguards.

### Session 9 — 2026-11-30: Build Fix & Documentation Standardization
- Resolved Vite/PostCSS Tailwind v4 conflict by removing unused `@tailwindcss/vite` from `package.json` and verifying `npm run build` on Tailwind CSS v3.4.19.
- Standardized `docs/` structure (`ARCHITECTURE.md`, `DATA_MODEL.md`, `DECISIONS.md`, `DEVELOPMENT_LOG.md`, `DEVELOPMENT_SETUP.md`, `PROJECT_STATUS.md`, `ROADMAP.md`, `SECURITY.md`, `TESTING.md`) and added root `CHANGELOG.md`.

### Session 10 — 2026-11-30: FEFO Queue-Aware Expiry Risk
- Updated `RiskPredictionService` to accumulate usable earlier-expiry stock in FEFO order and classify expiry risk using depletion days, expiry horizon, and the 60-day near-expiry threshold.
- Calculated unsold units at risk and financial exposure using the medicine's purchase-cost accessor.
- Added a deterministic benchmark feature test for `Q_prior`, depletion time, expiry-risk ratio, at-risk units, and value at risk; verified 28 affected feature tests (202 assertions).
