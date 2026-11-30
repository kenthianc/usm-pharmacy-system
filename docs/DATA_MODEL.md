# Data Model

Relational database schema, entity relationships, and table reference for the **USM Hospital Pharmacy Management & Dual-Risk Inventory Prediction System**.

All tables live in the `usm_pharmacy_system` MySQL 8.0+ database and are defined in `database/migrations/` (also modeled in `docs/schema.dbml`).

---

## Entity Relationship Overview

```
users (1) ──────────< (1) patients (1) ──────────< (N) admissions >── (1) beds >── (1) wards
  │                         │                               │
  │                         │                               └──< (N) patient_endorsements
  │                         │
  │                         └──────────< (N) prescriptions (1) ──< (N) prescription_items >── (1) medicines
  │                                               │                                                 │
  ├──< (N) stock_movements                        └──< (1) pos_transactions (1)                     │
  │                                                           │                                     │
  ├──< (N) audit_logs                                         └──< (N) pos_transaction_items >── (1) stock_batches
  │                                                                                                 ▲
  └──< (N) deliveries ──< (N) delivery_items ───────────────────────────────────────────────────────┘
```

---

## Core Tables Reference

### 1. Authentication & Governance
| Table | Purpose | Key Columns |
|---|---|---|
| `users` | Central authentication identity | `id`, `name`, `email`, `role_id` (FK $\rightarrow$ `roles.id`), `is_active`, `password` |
| `roles` / `permissions` | Spatie Laravel-Permission RBAC | `nurse`, `pharmacist`, `stock_manager`, `patient`, `admin` |
| `audit_logs` | Immutable security & operational audit trail | `id`, `user_id`, `action`, `description`, `ip_address`, `user_agent` |
| `clinic_settings` | Configurable hospital operational parameters | `id`, `key` (unique), `value` (e.g., lead time, near-expiry threshold) |

### 2. Clinical & Ward Management
| Table | Purpose | Key Columns |
|---|---|---|
| `patients` | Patient demographics & clinical intake | `id`, `user_id`, `name`, `patient_type` (`student`, `faculty`, `resident`, `community`), `id_number`, `contact_number`, `blood_type`, `allergies`, `medical_history` |
| `wards` | Hospital wards | `id`, `name`, `classification` |
| `beds` | Ward beds & occupancy status | `id`, `ward_id`, `bed_number`, `status` |
| `admissions` | Inpatient admissions & vitals | `id`, `patient_id`, `bed_id`, `admitted_by`, vitals & respiratory status |
| `patient_endorsements` | Nurse station shift handoffs | `id`, `admission_id`, `endorsed_by`, `acknowledged_by` |

### 3. Formulary & Inventory Logistics
| Table | Purpose | Key Columns |
|---|---|---|
| `medicines` | Master pharmaceutical catalog | `id`, `code` / `item_code`, `name`, `generic_name`, `category`, `unit`, `unit_price`, `purchase_price`, `reorder_level`, `is_active`, `stockout_risk_score`, `stockout_risk_category`, `daily_consumption_rate` |
| `stock_batches` | Lot-level stock tracking for FEFO & Expiry Risk | `id`, `medicine_id`, `batch_no`, `quantity_received`, `quantity_remaining`, `expiry_date`, `status` (`pending`, `received`, `rejected`), `expiry_risk_score`, `expiry_risk_category` |
| `deliveries` | Multi-item supplier shipment headers | `id`, `reference_no`, `supplier`, `received_by`, `status` |
| `delivery_items` | Line items per supplier delivery | `id`, `delivery_id`, `medicine_id`, `batch_no`, `quantity`, `expiry_date` |
| `stock_movements` | Immutable inventory ledger | `id`, `medicine_id`, `batch_id`, `type` (`in`, `out`, `disposal`, `adjustment`), `quantity`, `notes`, `created_by` |

### 4. Prescriptions & Point-of-Sale (POS)
| Table | Purpose | Key Columns |
|---|---|---|
| `prescriptions` | Clinical prescription header | `id`, `patient_id`, `admission_id` (nullable), `encoded_by`, `status` (`pending`, `routed`, `dispensed`, `cancelled`) |
| `prescription_items` | Prescribed medicine line items | `id`, `prescription_id`, `medicine_id`, `quantity`, `dosage_instructions` |
| `pos_transactions` | POS receipts (`prescription_id` null = OTC sale) | `id`, `prescription_id` (nullable), `cashier_id`, `discount_type`, `discount_amount`, `total_amount` |
| `pos_transaction_items` | Batch-linked sale line items | `id`, `pos_transaction_id`, `medicine_id`, `batch_id`, `quantity`, `unit_price`, `subtotal` |
