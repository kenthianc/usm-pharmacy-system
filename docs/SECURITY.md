# Security & Data Privacy

Security controls, access boundaries, and statutory privacy compliance for the **USM Hospital Pharmacy Management System**.

---

## 1. Role-Based Access Control (RBAC)

Enforced via **Spatie Laravel-Permission** and route-level `role:*` middleware across 5 canonical roles:

| Feature / Route Group | Nurse | Pharmacist | Stock Manager | Patient | Admin |
|---|:---:|:---:|:---:|:---:|:---:|
| Public Storefront (`/`, `/medicines`, `/chatbot/message`) | ✓ | ✓ | ✓ | ✓ | ✓ |
| Nurse Workstation & Wards (`/prescriptions`, `/wards`) | **Full** | View-Only | ✗ | ✗ | **Full** |
| Pharmacy POS & Dispensing (`/pos`) | ✗ | **Full** | ✗ | ✗ | **Full** |
| Inventory & Deliveries (`/inventory`) | View-Only | View-Only | **Full** | ✗ | **Full** |
| Dual-Risk Analytics (`/inventory/risk-engine`) | ✗ | Read-Only | **Full** | ✗ | **Full** |
| Patient Portal (`/patient/dashboard`) | ✗ | ✗ | ✗ | **Full** | ✗ |
| Admin Portal, Users & Audit Logs (`/admin/*`) | ✗ | ✗ | ✗ | ✗ | **Full** |

- **Bifurcated Onboarding:** Public registration (`/register`) creates only `patient` accounts. Staff accounts (`nurse`, `pharmacist`, `stock_manager`, `admin`) can only be provisioned inside `/admin/users`.
- **Account Deactivation Gate:** `users.is_active` blocks deactivated staff/users from accessing protected routes.

---

## 2. Data Privacy Act of 2012 (RA 10173) Compliance

- **Staging & Evaluation Isolation:** All UAT sessions and demonstrations must run in a dedicated staging environment populated strictly with anonymized, synthetic records (`DummyHospitalDataSeeder`).
- **Chatbot Privacy:** The Virtual Health Assistant collects **no PII** (no student IDs, names, or medical records are transmitted or stored during guest chat sessions).

---

## 3. Data Integrity & Concurrency Controls

- **Atomic Dispensing:** All POS and inventory mutations execute inside `DB::transaction()` with pessimistic row locks (`StockBatch::lockForUpdate()`) to prevent double-dispensing and negative stock.
- **Immutable Audit Trails:**
  - `stock_movements` records every `in`, `out`, `disposal`, and `adjustment` with `created_by` and justification notes.
  - `audit_logs` records administrative and security events (`user.create`, `batch.reject`, `stock.dispose`, settings changes) with `user_id`, `ip_address`, and `user_agent`.

---

## 4. Chatbot Clinical Safety Boundaries

- **Non-Diagnostic Scope:** Strictly limited to formulary OTC availability, pricing, clinic hours, and general first-aid guidance.
- **Emergency Screening & Disclaimer:** Prompts containing red-flag symptoms trigger clinic/ER referral rather than drug recommendations.
