# Defect register

Open baseline defects from the 7 December 2026 run. Reproduction uses only the disposable QA databases and synthetic records. Fixture issues QA-DATA-01 through QA-DATA-03 are recorded in the [test plan](UAT_TEST_PLAN.md).

| Severity | Count | Defects |
| --- | ---: | --- |
| Critical | 2 | BUG-001, BUG-002 |
| High | 6 | BUG-005, BUG-006, BUG-008, BUG-011, BUG-012, BUG-015 |
| Medium | 8 | BUG-003, BUG-004, BUG-007, BUG-009, BUG-010, BUG-013, BUG-014, BUG-016 |
| Low | 0 | — |

## BUG-001 · Critical · One prescription can dispense and bill twice

**UAT-18.** Prepare a routed synthetic inpatient order and dispense it to a synthetic collector using hospital billing. A repeated submission should preserve the original billing and stock outcome. SQLite returned success twice for each of two orders and wrote two transactions and two sets of deductions. In MySQL, simultaneous submissions yielded one success and one deadlock response that exposed internal database details. A subsequent ordinary retry succeeded and raised the transaction count from one to two.

**Confirmed cause.** DispensingService enters stock and billing work without atomically checking and claiming the prescription's eligible status. PosController returns the caught exception message to the client. Enforce the state transition in the transaction, apply an appropriate uniqueness or idempotency rule, and return the existing outcome or a domain error on retry. Normalize transient database errors at the HTTP boundary. Affected files include app/Services/DispensingService.php and app/Http/Controllers/PosController.php. [SQLite readback](evidence/followups.json) · [InnoDB readback](evidence/mysql-concurrency.json)

## BUG-002 · Critical · Isolation-required admission can occupy an emergency ward bed

**UAT-06.** Select Infectious Respiratory Case for a synthetic intake, select the available ER-Bay 1 Bed 03 and confirm. The allocation should enforce the documented isolation requirement. The browser allowed selection, the server saved the admission in an emergency ward, and the bed became occupied with a pending Station 1 handoff.

**Confirmed cause.** The intake form lists all available beds and storeAdmission checks availability without applying respiratory compatibility. Apply the hospital-approved compatibility rule to the options and enforce it server-side before writing the admission, bed and endorsement. Affected files include app/Http/Controllers/AdmissionController.php and resources/views/admission/create.blade.php. [Browser result](evidence/browser-staff.txt) · [Persisted assignment](evidence/followups.json)

## BUG-003 · Medium · Patient registration requires a manually supplied ID

**UAT-03.** Submit a new synthetic patient with name and classification and leave the Patient ID absent. V6 requires a generated unique Patient ID. The application rejected the submission with HTTP 422 and saved all three classifications only when a unique institutional ID was supplied.

**Confirmed cause.** AdmissionController validates id_number as required and unique, then stores the submitted value. The database primary key is internal. Confirm the relationship between the documented generated patient identifier and institutional ID, then implement the generated identifier required by the instrument. Affected files include app/Http/Controllers/AdmissionController.php, app/Models/Patient.php and resources/views/admission/patients.blade.php. [Validation responses](evidence/http-baseline.json)

## BUG-004 · Medium · Already-admitted patient intake returns HTTP 500

**UAT-03.** Open the seeded already-admitted patient from the normal Admission intake URL. The user should receive the duplicate/already-admitted notice. The authenticated request returned HTTP 500. Duplicate registration by ID separately returned validation feedback.

**Confirmed cause.** AdmissionController::createAdmission declares a View return type, but its active-admission branch returns a RedirectResponse. Allow the redirect return type and check the notice after navigation. Affected file is app/Http/Controllers/AdmissionController.php. [HTTP result](evidence/followups.json)

## BUG-005 · High · Occupied bed cards omit clinical identification fields

**UAT-05.** Filter the Admission bed board to occupied beds and inspect the seeded card. The expected details include patient name, category, attending physician and respiratory tag. The board displayed name, institutional ID and classification, without physician or respiratory details.

**Confirmed cause.** The occupied-card template renders a subset of admission data. The admission model/schema has no attending-physician field in this baseline. Confirm the source of attending physician data and render it with the recorded respiratory status. Affected files include resources/views/admission/beds.blade.php, app/Models/Admission.php and app/Http/Controllers/AdmissionController.php. [Browser filter](evidence/admission-bed-filter.png) · [HTTP evidence](evidence/http-baseline.json)

## BUG-006 · High · Nurse has no detailed ward and bed board

**UAT-08.** Open Nurse Station and use the navigation to look for ward and bed availability. The expected board displays live available, occupied and maintenance/sanitation states with occupied-bed details. The nurse dashboard showed aggregate counts and an inpatient roster. Its navigation offered no detailed board, and the existing Admission board returned HTTP 403.

**Confirmed cause.** The detailed board is under the Admission role route group and the Nurse dashboard provides aggregate telemetry. Expose an appropriately authorized nurse board with the required fields and statuses. Affected files include routes/web.php, app/Http/Controllers/NurseStationController.php and the Nurse dashboard/layout views. [HTTP evidence](evidence/http-baseline.json) · [Navigation result](evidence/browser-staff.txt)

## BUG-007 · Medium · Prescription cancellation loses the reason

**UAT-14.** Cancel a pending synthetic prescription with a reason and reopen the order. The order should retain its reason as part of the cancellation. It became Cancelled and the reason was absent.

**Confirmed cause.** PrescriptionController::cancel updates only status and does not validate or persist a reason. Add a reason field to the action, persist it with attribution, and display it with the cancellation. Affected files include app/Http/Controllers/PrescriptionController.php, app/Models/Prescription.php and resources/views/prescriptions/show.blade.php. [Cancellation check](evidence/http-baseline.json)

## BUG-008 · High · Pharmacy queue lacks station grouping, required filters and allergy information

**UAT-14, UAT-17.** Route a synthetic Nurse prescription, open the queue as Pharmacist and open a seeded routed order. The queue should group by station and arrival time, offer the three order filters, and expose allergies in the patient dossier. The FIFO queue and earliest-expiry suggestion rendered and Prepared persisted. The tested queue lacked station grouping and treatment-type filters, and the opened prescription view had no allergy label.

**Confirmed cause.** PosController and POS views provide a flat routed queue and render a limited set of patient details. Carry station and arrival metadata into sorting/grouping, add the documented filters and show verified allergies and unknown-data status in the dossier. Affected files include app/Http/Controllers/PosController.php, resources/views/pos/index.blade.php and resources/views/pos/process.blade.php. [Queue and browser evidence](evidence/browser-staff.txt) · [Preparation and routing](evidence/http-baseline.json)

## BUG-009 · Medium · POS cannot capture cash tender or calculate change

**UAT-19.** Open the OTC terminal and price a 50.00 basket. The four expected totals matched. The cashier could choose cash as a payment method but had no tender or change field. The sale response did not return change when the check supplied a tender value.

**Confirmed cause.** The terminal and OTC request/response omit the cash settlement fields. Add cash tender validation and change calculation tied to the actual payable total, and include both on the receipt. Affected files include resources/views/pos/index.blade.php, resources/views/pos/otc.blade.php, app/Http/Requests/OtcSaleRequest.php and app/Http/Controllers/PosController.php. [Pricing and receipts](evidence/http-baseline.json) · [Terminal inspection](evidence/browser-staff.txt)

## BUG-010 · Medium · Pharmacist risk view lacks severity filtering

**UAT-20.** Open Dual-Risk as Pharmacist and attempt to filter by High, Moderate or Low. Telemetry and Stockout/Expiry tabs rendered. The browser showed the lead selector and metric tabs without a tier filter.

**Confirmed cause.** The risk view has metric tabs and text search, with no selection model for the three requested tiers. Add the documented filter and verify results and empty states for each tier. Affected files include resources/views/inventory/risk-engine.blade.php and app/Http/Controllers/InventoryController.php. [Browser controls](evidence/browser-staff.txt) · [Risk screenshot](evidence/risk-hub.png)

## BUG-011 · High · Disposal loss is omitted from reports

**UAT-25, UAT-33.** Dispose of the synthetic 149-unit near-expiry lot after reconciliation. The expected lot loss is 149 × 19.60 = 2,920.40. The stock movement saved with zero remaining stock, but the realized loss was absent in stock output and Admin reports.

**Confirmed cause.** InventoryService writes movement type disposal, while AdminReportController and AdminDashboardController query disposed. The stock movement screen also has no realized loss value. Use the persisted movement type consistently and reconcile realized loss against the recorded unit cost. Affected files include app/Services/InventoryService.php, both Admin controllers and the report/movement views. [Disposal readback](evidence/followups.json) · [Independent rollup](evidence/cross-module.json) · [Admin PDF](evidence/admin-print-report.pdf)

## BUG-012 · High · Stockout classification differs from the documented model

**UAT-26.** Compare the seven-day risk calculation to the revised paper using dated synthetic stock movements. Mefenamic Acid had 35 units and 7.1667 units/day, or 4.88 days on hand. The paper calls that High because it depletes inside lead time. Recalculation persisted Moderate, score 56.34.

**Confirmed cause.** RiskPredictionService calculates a relative deficit against lead demand plus the medicine's static reorder level and maps percentages to tiers. The paper uses lead demand, variability-based safety stock and a depletion threshold. Agree on the authoritative acceptance formula, align the implementation and its fixture data, and test the boundary cases with an independent calculator. Affected files include app/Services/RiskPredictionService.php, app/Http/Controllers/InventoryController.php and docs/REVISED_PAPER_SECTIONS.md. [Calculation and cross-check](RISK_AND_INTEGRATION.md) · [Persisted risk probe](evidence/http-baseline.json)

## BUG-013 · Medium · Inventory PDF ignores the applied search

**UAT-27.** Compare an export for a specific medicine with an export for a search that matches nothing. The resulting PDF should reflect the filter and aggregates. The two PDFs' extracted text was identical and included unrelated items.

**Confirmed cause.** InventoryController::exportPdf queries the complete formulary separately from the filtered view. Reuse the relevant authorized query scope and compute totals from the exported result set. Affected files include app/Http/Controllers/InventoryController.php and resources/views/inventory/report-pdf.blade.php. [Extracted text hashes](evidence/followups.json) · [Generated PDF](evidence/inventory-export.pdf)

## BUG-014 · Medium · Admin audit cannot filter by role

**UAT-33.** Open audit logs and inspect the filters. Date and action filtering worked. The filters expose search, module, action and dates without the documented role selector or query.

**Confirmed cause.** AdminAuditController and its view have no role handling. Agree which role is represented at event time and expose that field as an auditable filter. Affected files include app/Http/Controllers/Admin/AdminAuditController.php and resources/views/admin/audit-logs.blade.php. [Browser fields](evidence/browser-staff.txt) · [Filter checks](evidence/followups.json)

## BUG-015 · High · Public catalogue displays stale availability and omits a seeded medicine

**UAT-34.** As Guest search for Paracetamol, Amoxicillin and Azithromycin. The guest card data should reflect active catalogue records, prices and inventory state. Paracetamol and Amoxicillin displayed 1,400 and 620 units respectively while the initial database held 750 and 8. The visible Paracetamol stock remained inconsistent with live stock after dispensing. Azithromycin had no result even after its received batch was active.

**Confirmed cause.** WelcomeController overlays matched database rows onto static cards by name or generic name. Unmatched static values stay visible and active database medicines with no static match never enter the collection. Render active database medicines with stable identity, correct stock and the documented states. Affected files include app/Http/Controllers/WelcomeController.php and resources/views/medicines.blade.php. [Guest search](evidence/browser-guest.txt) · [Initial inventory](evidence/fixture-audit.json) · [Delivery readback](evidence/cross-module.json)

## BUG-016 · Medium · Chatbot OTC discount estimate conflicts with POS

**UAT-35.** Ask the Guest assistant for the Paracetamol price and then for the Senior/PWD discount policy. The price reply quoted 4.00 from a 5.00 unit price. Its discount-policy reply specifies 20% off the VAT-exempt amount. A ten-unit POS basket totaled 35.71 for both Senior and PWD, whereas the chatbot's quote implies 40.00.

**Confirmed cause.** ChatbotController applies 0.80 directly to the raw price in its local price reply. POS removes VAT before applying the discount. Share the approved calculation or show policy without an inconsistent quote. Affected files include app/Http/Controllers/ChatbotController.php, resources/views/welcome.blade.php and app/Services/DispensingService.php. [Chat replies](evidence/chatbot-responses.json) · [POS price checks](evidence/http-baseline.json)
