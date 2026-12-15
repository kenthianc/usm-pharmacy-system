# UI/UX Page Inventory

| Area | Pages/routes represented | Evidence status |
|---|---|---|
| Public | `/`, `/medicines`, `/login`, `/register`, password and verification screens | Public home/catalogue browser evidence; auth screens not tested in this pass |
| Admission | `/admission`, `/admission/patients`, `/admission/beds`, admission form | Prior browser screenshots; full current rerun pending |
| Nurse | `/nurse/dashboard`, `/nurse/inpatients`, `/nurse/endorsements`, `/nurse/beds`, chart and medication summary | Medication-summary screenshot; full current rerun pending |
| Pharmacy/POS | `/prescriptions`, create/show/inventory/patients, `/pos`, OTC, process, reports, receipt | Prior automated/browser evidence; full current rerun pending |
| Inventory | `/inventory`, medicine CRUD, deliveries, movements, risk engine, PDF export | Risk-hub and export evidence; full current rerun pending |
| Admin | dashboard, users, wards, settings, reports, audit logs | Prior report/print evidence; full current rerun pending |
| Patient | dashboard, prescriptions, prescription detail, profile | Not tested in current browser pass |
| Mobile app | Native screens/build | BLOCKED: no available mobile build/service in prior report |

The route inventory was derived from `php artisan route:list --except-vendor` (97 routes); POST-only actions are represented by their owning page rather than counted as separate pages.

