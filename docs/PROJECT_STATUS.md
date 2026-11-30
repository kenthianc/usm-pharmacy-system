# Project Status

**Last Updated:** 2026-11-30  
**Current Version:** v2.5.0  
**Overall Readiness:** Core clinical, pharmacy, inventory, ward, and admin modules are implemented; final alignment with `docs/REVISED_PAPER_SECTIONS.md` (Chatbot safeguards & FEFO $Q_{prior}$ math) is tracked in `docs/ROADMAP.md`.

---

## Module Implementation Matrix

| Module / Subsystem | Lead Domain | Status | Key Capabilities |
|---|---|---|---|
| **Auth & RBAC** | Security / Auth | **Done (100%)** | Spatie RBAC (`nurse`, `pharmacist`, `stock_manager`, `patient`, `admin`), bifurcated registration, account deactivation gates. |
| **Nurse Clinical Workstation & Wards** | Nursing / Triage | **Done (100%)** | `<x-nurse-layout>`, floating prescription encoder, live formulary check, inpatient admissions, vitals, collapsible ward/bed board, shift endorsements. |
| **Pharmacy POS & FEFO Dispensing** | Pharmacy / POS | **Done (100%)** | Routed queue, FEFO batch allocation, `DB::transaction` + `lockForUpdate()`, statutory discounts (SC/PWD 20%, Student 10%, Faculty 15%), OTC sales, thermal-ready receipts. |
| **Inventory & Delivery Logistics** | Logistics | **Done (100%)** | Medicine catalog CRUD, multi-item deliveries (`pending` → `received`/`rejected`), quarantine disposals, cycle count adjustments, `stock_movements` ledger, PDF export. |
| **Dual-Risk Prediction Engine** | Data Science | **Core Done (90%)** | `RiskPredictionService`, 30-day $D_c$, Stockout & Expiry triage, What-If Lead Time Simulator, `pharmacy:predict-risk` daily schedule. *(Pending: $Q_{prior}$ FEFO queue math alignment).* |
| **Hospital Admin & Governance** | Administration | **Done (100%)** | `<x-admin-layout>`, staff provisioning, immutable `audit_logs`, `clinic_settings`, executive KPI cards. |
| **Patient Self-Service Portal** | Patient Services | **Done (100%)** | Personal dashboard, active/past prescriptions, dosage guides, demographic profile. |
| **Public Storefront & AI Chatbot** | Public Informatics | **Core Done (85%)** | Branded landing page, searchable formulary showcase, Gemini + local fallback assistant. *(Pending: 15-message guest cap, emergency red-flag badge, OTC disclaimer).* |
| **External REST API** | Future | **Planned** | Service layer decoupled; ready for Laravel Sanctum endpoints post-capstone. |
