# Changelog

All notable changes to the **USM Hospital Pharmacy Management & Dual-Risk Inventory Prediction System** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and entries are grounded in the repository commit history.

---

## [Unreleased] — Pre-Defense & Paper Alignment
### Fixed
- **Frontend Build (`package.json`, `package-lock.json`):** Removed conflicting `@tailwindcss/vite` (`^4.0.0`) devDependency that pulled in Tailwind CSS v4 alongside the project's Tailwind CSS v3 PostCSS configuration, resolving the `[plugin:vite:css] [postcss]` runtime overlay error.

### Pending (Tracked in `docs/SYSTEM_AUDIT_AND_DECISION_LOG.md`)
- Align Virtual Health Assistant guest limit (`MAX_GUEST_MSGS`) from `50` to `15`, add dedicated emergency red-flag keyword screening, and append statutory non-medical disclaimers to OTC responses.
- Upgrade `RiskPredictionService::calculateExpiryRisk` to incorporate FEFO queue awareness ($Q_{prior}$) for batch-level depletion days ($D_b$).

---

## [2.5.0] — Hospital Ward Expansion, Decision Support & UI Hardening
### Added
- **Hospital Admission & Ward Board (`77e7a16`, `35f3b62`):** Expanded system into a unified USM Hospital Management workflow featuring inpatient admissions, vitals recording, collapsible ward accordions, classification filters, and nurse station handoffs.
- **Dual-Risk Decision Support & What-If Simulator (`c473f9d`):** Upgraded the Dual-Risk Analytics Hub (`/inventory/risk-engine`) with prescriptive reorder recommendations, 1-line priority action summaries, and a dynamic What-If Lead Time Simulator.
- **Comprehensive Demo Seeder (`73cb78c`):** Added `DummyHospitalDataSeeder` populating realistic, synthetic hospital records across wards, prescriptions, batches, and POS transactions for evaluation and defense demonstrations.
- **Glanceable Role Telemetry (`4b086de`):** Optimized role-specific dashboards with above-the-fold operational KPIs.

### Changed
- **SRS & Diagram Alignment (`ed66ea1`):** Aligned routes, status transitions, and workflows with the final System Requirements Specification (SRS), Activity Diagrams, and Use Case specifications.
- **Branding & Login Cleanup (`3918496`, `98fffed`, `31b5453`):** Replaced default Laravel titles/headings with *USM Hospital Nurse Station Hub* and streamlined the sign-in screen by removing redundant patient demo autofill and registration cards.

### Fixed
- **Modal Responsiveness (`b99973c`):** Made patient registration, user management, ward provisioning, and restock modals responsive across all viewport heights.

---

## [2.4.0] — POS Discounts, Admin Governance & Dual-Risk Core (2026-09-24)
### Added
- **Dual-Risk Prediction Engine:** Implemented `App\Services\RiskPredictionService` with 30-day moving average consumption ($D_c$), Stockout Risk ($S_r$), Batch Expiry Risk ($E_r$), 3-tier triage categorization, and automated daily recalculation via `pharmacy:predict-risk`.
- **Pharmacy POS & Statutory Discounts (`dff8d42`):** Added automated Senior Citizen (20%), PWD (20%), USM Student (10%), and USM Faculty/Staff (15%) discount calculations with concurrency-safe `DB::transaction` + `lockForUpdate` FEFO batch deduction.
- **Hospital Admin Portal:** Added `/admin/*` management views for staff provisioning, role assignment, immutable `audit_logs`, and `clinic_settings`.
- **Multi-Item Delivery Intake:** Added `deliveries` and `delivery_items` workflows with two-stage batch inspection (`pending` → `received` / `rejected`) and printable PDF inventory export.

### Changed
- **POS Scope Decoupling (`5ad9acb`):** Removed general hospital discharge billing from the pharmacy POS module to keep pharmacy transactions strictly focused on medication dispensing.
- **Logout Safety (`25f870b`):** Added confirmation prompts to logout forms across all clinical layouts.

---

## [1.0.0] — Initial Foundation & Core Clinical Modules (2026-09-05 to 2026-09-19)
### Added
- Initialized Laravel + Breeze + Spatie Laravel-Permission RBAC with 5 canonical roles (`nurse`, `pharmacist`, `stock_manager`, `patient`, `admin`).
- Built Nurse Clinical Workstation (`<x-nurse-layout>`) with floating prescription encoder and live formulary cross-check.
- Built core Inventory Management (`InventoryService`, `StockBatch`, `StockMovement`) and Public Storefront with Virtual Health Assistant (`ChatbotController` + local deterministic fallback).
