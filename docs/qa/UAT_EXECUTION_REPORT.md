# UAT execution report

USM Hospital Management System with Dual Risk Prediction Using Consumption Rate Forecasting

7 December 2026, Asia/Manila. The baseline used live Laravel listeners, Microsoft Edge, HTTP form/API submissions, disposable SQLite and InnoDB. See the [test plan](UAT_TEST_PLAN.md), [traceability matrix](UAT_TRACEABILITY_MATRIX.md) and [defect register](DEFECT_REGISTER.md).

JSON probe outcomes describe individual checks. Follow-up readbacks correct the initial description-only audit lookup and the inpatient-movement reference assumption. Demo passwords appear in the original instrument only among the text reports.

## Results by role

| Role | Total | Pass | Fail | Blocked | Not tested | Execution coverage | Executed pass rate | Verified acceptance |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Admission Staff | 6 | 3 | 3 | 0 | 0 | 100.00% | 50.00% | 50.00% |
| Nurse | 9 | 7 | 2 | 0 | 0 | 100.00% | 77.78% | 77.78% |
| Pharmacist | 5 | 1 | 4 | 0 | 0 | 100.00% | 20.00% | 20.00% |
| Stock Manager | 7 | 4 | 3 | 0 | 0 | 100.00% | 57.14% | 57.14% |
| Administrator | 6 | 5 | 1 | 0 | 0 | 100.00% | 83.33% | 83.33% |
| Guest / Patient / Public Visitor | 3 | 1 | 2 | 0 | 0 | 100.00% | 33.33% | 33.33% |
| Consolidated | 36 | 21 | 15 | 0 | 0 | 100.00% | 58.33% | 58.33% |

Execution coverage is (pass + fail) ÷ total. Executed-scenario pass rate is pass ÷ (pass + fail). Verified acceptance is pass ÷ total.

The defect register contains 2 Critical, 6 High, 8 Medium and 0 Low defects. Fixture issues and supplementary checks are excluded.

## Official scenario results

### UAT-01 · Log in & Authenticate

**PASS** · Admission Staff · UC: Log in & Authenticate · Act: Fig. 23

- **Preconditions** — Fresh session; active Admission fixture or invalid credentials.
- **Documented task and data** — Sign in with admission001@usm.edu.ph / [see original instrument]; also test an invalid password or a deactivated account (e.g., nurse@usm.edu.ph after Admin deactivates it).
- **Executed steps** — Submit the v6 login on the original seed, provision the documented role through the isolated Admin module, and repeat the active and wrong-password sign-ins.
- **Expected result** — Valid active login opens the Admission dashboard and logs the security event; invalid or inactive credentials are blocked with a clear notice.
- **Actual result** — The initial seed lacked the documented Admission user. After QA-only provisioning, valid login opened Admission, a user_login event was saved, and a wrong password was rejected with a clear notice.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [admission-browser.png](evidence/admission-browser.png), [documented-accounts.json](evidence/documented-accounts.json)
- **Related implementation** — Auth/AuthenticatedSessionController.php; Auth/LoginRequest.php; AuditLog.
- **Remarks** — QA-DATA-01. The final result uses the exact documented account provisioned through QA Admin. The wrong-password alternative was used.

### UAT-02 · Log in & Authenticate (RBAC)

**PASS** · Admission Staff · UC: Log in & Authenticate (RBAC) · Act: Fig. 24

- **Preconditions** — Authenticated Admission-role session.
- **Documented task and data** — While signed in as admission001@usm.edu.ph, attempt to access an unauthorized module or URL outside Admission (e.g., /admin/users or /inventory).
- **Executed steps** — Sign in as Admission after QA-only fixture provisioning, load the workspace and open both documented protected workspaces.
- **Expected result** — Admission features work normally, while access to restricted or unauthorized modules is blocked.
- **Actual result** — Both the documented and alternate Admission account opened the workspace. Admin users and Inventory returned HTTP 403.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [documented-accounts.json](evidence/documented-accounts.json)
- **Related implementation** — AdmissionController.php; RoleMiddleware.php; routes/web.php.
- **Remarks** — Verified first with an equivalent role and again with the documented identity.

### UAT-03 · Register & Classify Patient

**FAIL** · Admission Staff · UC: Register & Classify Patient · Act: Fig. 25

- **Preconditions** — Admission session; new synthetic registration and an active seeded inpatient.
- **Documented task and data** — Click + Register New Patient, encode dummy patient details, select institutional classification (USM Student, Employee, or Regular Resident), and save; also test already-admitted patient Juan Dela Cruz (USM-2024-00142).
- **Executed steps** — Submit empty and missing-ID registration forms, reuse the documented patient ID, save each classification with a unique synthetic ID, then open the already-admitted fixture.
- **Expected result** — Required fields are validated, unique Patient ID is generated, chosen classification is saved, and duplicate/already-admitted status is handled properly.
- **Actual result** — All three institutional classifications persisted with manually supplied IDs. Required and duplicate ID validation worked. A missing ID produced HTTP 422 and opening the already-admitted seeded patient returned HTTP 500.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [followups.json](evidence/followups.json)
- **Related implementation** — AdmissionController.php; resources/views/admission/patients.blade.php; Patient.
- **Defects and severity** — BUG-003; BUG-004 (Medium).
- **Remarks** — The user-supplied institutional ID and the internal database key are distinct fields.

### UAT-04 · Record Baseline Clinical & Respiratory Status

**PASS** · Admission Staff · UC: Record Baseline Clinical & Respiratory Status · Act: Fig. 25

- **Preconditions** — A registered synthetic allergy fixture and available beds.
- **Documented task and data** — Enter baseline vitals, known allergies, chief complaint, and select Infectious Respiratory or Non-Respiratory case during intake.
- **Executed steps** — Register a synthetic allergy fixture; check the intake options, save non-respiratory intake and compare the patient and admission records. Observe the infectious label and saved status in the browser follow-up.
- **Expected result** — Baseline clinical data and respiratory status are saved and visually flagged to guide isolation-compliant bed assignment.
- **Actual result** — The intake form displayed separate respiratory options and labeled the infectious option as requiring isolation. Vitals, chief complaint, allergy data and respiratory classifications persisted on their respective records.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt), [followups.json](evidence/followups.json)
- **Related implementation** — AdmissionController.php; resources/views/admission/create.blade.php; Admission; Patient.
- **Remarks** — The intake option provides the isolation flag. Bed enforcement is evaluated in UAT-06.

### UAT-05 · Monitor Real-Time Ward & Bed Availability

**FAIL** · Admission Staff · UC: Monitor Real-Time Ward & Bed Availability · Act: Fig. 27

- **Preconditions** — Seeded occupied, available and maintenance beds.
- **Documented task and data** — Open the Ward & Bed Board, filter by ward type or status, and inspect Available (e.g., ER-Bay 1 Bed 02/03), Occupied (Bed 01), and Maintenance (ER-Bay 2 Bed 06) beds.
- **Executed steps** — Inspect the original board, apply status and ward filters, compare bed occupancy to SQLite, then inspect occupied-card details.
- **Expected result** — Color-coded bed statuses display accurately; occupied beds show patient name, category, attending physician, and respiratory tag.
- **Actual result** — Available, occupied and maintenance cards rendered; the browser isolated occupied and maintenance cards with the filters. Occupied cards omitted physician and respiratory information. The initial seed also had two active admissions assigned to Bed 01.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt), [admission-bed-filter.png](evidence/admission-bed-filter.png), [fixture-audit.json](evidence/fixture-audit.json)
- **Related implementation** — AdmissionController.php; resources/views/admission/beds.blade.php; Bed; Admission.
- **Defects and severity** — BUG-005 (High).
- **Remarks** — QA-DATA-02 is independent of the clinical fields missing from the board.

### UAT-06 · Assign Bed & Endorse Patient to Nurse Station

**FAIL** · Admission Staff · UC: Assign Bed & Endorse Patient to Nurse Station · Act: Fig. 26

- **Preconditions** — Available compatible bed, synthetic patients and a receiving Nurse Station.
- **Documented task and data** — Select an available bed matching the patient's respiratory/non-respiratory classification (e.g., ER-Bay 1 Bed 02), enter endorsement notes & target Nurse Station (e.g., Station 1 - Emergency & Triage), and confirm.
- **Executed steps** — Assign a non-respiratory patient to Bed 02 and check Nurse queue. In the browser, select the infectious classification and a general emergency bed for a second synthetic patient, submit and check ward, bed and endorsement records.
- **Expected result** — Bed status updates to Occupied, links to the admission record, and pushes a digital endorsement to the receiving Nurse Station.
- **Actual result** — Non-respiratory assignment occupied Bed 02 and created a pending Station 1 handoff visible to Nurse. An isolation-required intake could select an emergency bed and persisted there with its own endorsement.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt), [followups.json](evidence/followups.json)
- **Related implementation** — AdmissionController.php; resources/views/admission/create.blade.php; Ward; Bed; PatientEndorsement.
- **Defects and severity** — BUG-002 (Critical).

### UAT-07 · Log in & Authenticate (RBAC)

**PASS** · Nurse · UC: Log in & Authenticate (RBAC) · Act: Fig. 23-24

- **Preconditions** — Fresh Nurse session and active documented test account.
- **Documented task and data** — Sign in with nurse001@usm.edu.ph / [see original instrument] and verify Nurse workspace loads while restricted Admin/Inventory routes are blocked.
- **Executed steps** — Verify the absent seed account, provision the v6 Nurse user through isolated Admin, then retest exact login and both required RBAC checks.
- **Expected result** — Nurse dashboard opens properly and unauthorized modules outside the Nurse role are blocked.
- **Actual result** — The initial seed lacked the documented Nurse user. After QA-only provisioning, the exact login opened the Nurse workspace and the two restricted workspaces returned HTTP 403.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [documented-accounts.json](evidence/documented-accounts.json)
- **Related implementation** — Auth/AuthenticatedSessionController.php; NurseStationController.php; RoleMiddleware.php.
- **Remarks** — QA-DATA-01. The successful retest used the exact documented role fixture.

### UAT-08 · Monitor Real-Time Ward & Bed Availability

**FAIL** · Nurse · UC: Monitor Real-Time Ward & Bed Availability · Act: Fig. 27

- **Preconditions** — Nurse session and populated admission/ward seed.
- **Documented task and data** — Open Ward & Bed Availability and verify live statuses (Available, Occupied, Maintenance/Sanitation) across wards.
- **Executed steps** — Open the Nurse workspace and inpatient pages; inspect visible navigation and compare occupancy fields to the documented board view.
- **Expected result** — Current ward and bed statuses display accurately with assigned patient, category, physician & respiratory info.
- **Actual result** — The Nurse dashboard showed aggregate bed counts and respiratory details in the inpatient roster. The Nurse navigation offered no bed board, and the Admission board returned HTTP 403 for Nurse.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt)
- **Related implementation** — NurseStationController.php; resources/views/nurse/dashboard.blade.php; resources/views/components/nurse-layout.blade.php; routes/web.php.
- **Defects and severity** — BUG-006 (High).

### UAT-09 · Receive Endorsement & Manage Clinical Chart

**PASS** · Nurse · UC: Receive Endorsement & Manage Clinical Chart · Act: Fig. 29

- **Preconditions** — Seeded pending endorsement and Nurse session.
- **Documented task and data** — Open the incoming endorsement queue, review pending endorsement for Juan Dela Cruz (USM-2024-00142, ER-Bay 1 Bed 01), and click Acknowledge.
- **Executed steps** — Open the incoming queue, acknowledge the seeded and new handoff, then read status, receiving nurse and timestamp from SQLite.
- **Expected result** — Endorsement status updates to Acknowledged with timestamp and receiving nurse identifier logged.
- **Actual result** — The seeded and newly created pending endorsements became acknowledged. Both saved the receiving Nurse ID and acknowledgment timestamps.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json)
- **Related implementation** — NurseStationController.php; resources/views/nurse/endorsements.blade.php; PatientEndorsement.

### UAT-10 · Receive Endorsement & Manage Clinical Chart

**PASS** · Nurse · UC: Receive Endorsement & Manage Clinical Chart · Act: Fig. 29

- **Preconditions** — An active admission and Nurse session.
- **Documented task and data** — Open an admitted patient's chart (e.g., Juan Dela Cruz, Carlo Bautista, or Eduardo Mendoza), enter clinical notes, assessments, or medication schedule, and save.
- **Executed steps** — Open the admitted patient's chart, submit a clinical note and read the patient record for the new entry and attribution.
- **Expected result** — Chart updates save cleanly to the unified patient record with nurse and timestamp details.
- **Actual result** — The submitted clinical note appeared in the patient record with the authenticated nurse and timestamp.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json)
- **Related implementation** — NurseStationController.php; resources/views/nurse/chart.blade.php; Admission; Patient.

### UAT-11 · Manage Bed Transfer & Patient Discharge

**PASS** · Nurse · UC: Manage Bed Transfer & Patient Discharge · Act: Fig. 28

- **Preconditions** — Carlo's active admission and a compliant free bed.
- **Documented task and data** — Select an admitted patient (e.g., Carlo Bautista in ER-Bay 2 Bed 04), choose Transfer, pick a compliant available bed, and confirm.
- **Executed steps** — Open the seeded transfer candidate, select an available bed for the non-respiratory case, confirm and compare both beds and chart.
- **Expected result** — Target bed becomes Occupied, previous bed reverts to Available/Sanitation in real time, and chart reflects the transfer.
- **Actual result** — The compliant target became occupied, the prior bed became available and the patient chart showed the change and transfer reason.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json)
- **Related implementation** — NurseStationController.php; resources/views/nurse/chart.blade.php; Admission; Bed.

### UAT-12 · Manage Bed Transfer & Patient Discharge

**PASS** · Nurse · UC: Manage Bed Transfer & Patient Discharge · Act: Fig. 28

- **Preconditions** — Active admission and occupied bed independent of the endorsement checks.
- **Documented task and data** — Select an admitted patient, choose Discharge, and confirm.
- **Executed steps** — Discharge the synthetic inpatient after the transfer check, then inspect admission and bed records.
- **Expected result** — Discharge timestamp is recorded, admission status becomes Discharged, and vacated bed reverts to Available/Sanitation.
- **Actual result** — The admission became discharged with a timestamp and the vacated bed became available.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json)
- **Related implementation** — NurseStationController.php; resources/views/nurse/chart.blade.php; Admission; Bed.
- **Remarks** — Uses the synthetic admission transferred in UAT-11.

### UAT-13 · Encode & Route Prescriptions

**PASS** · Nurse · UC: Encode & Route Prescriptions · Act: Fig. 30

- **Preconditions** — Pre-delivery azithromycin at zero and amoxicillin at eight; available Paracetamol.
- **Documented task and data** — Encode a prescription with Paracetamol 500mg (PAR-500-TAB, in stock), and test short/zero stock using Azithromycin 500mg (AZI-500-TAB, 0 stock) or Amoxicillin 500mg (AMX-500-CAP, 8 low stock).
- **Executed steps** — Encode in-stock and shortage cases. Create a boundary order equal to the available stock, reconcile one unit down with Stock and try to route from Nurse.
- **Expected result** — System cross-checks live unexpired stock; sufficient items save as Pending, while insufficient stock triggers a shortage warning & blocks routing.
- **Actual result** — Paracetamol saved as Pending. Azithromycin 1 against 0 and Amoxicillin 9 against 8 drew stock warnings and were rejected. A valid pending order stayed pending when stock dropped from 8 to 7 before routing, with a shortage warning.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [followups.json](evidence/followups.json)
- **Related implementation** — PrescriptionController.php; StorePrescriptionRequest.php; resources/views/prescriptions/create.blade.php; Medicine; StockBatch.

### UAT-14 · Encode & Route Prescriptions

**FAIL** · Nurse · UC: Encode & Route Prescriptions · Act: Fig. 30

- **Preconditions** — Two distinct pending orders, with Nurse and Pharmacy sessions.
- **Documented task and data** — Route a verified pending prescription to Pharmacy (and/or cancel a pending order with a reason note).
- **Executed steps** — Create two pending synthetic prescriptions. Route one and inspect the queue. Cancel the other with a reason and reopen it.
- **Expected result** — Routed order enters Pharmacy queue grouped by nurse station & arrival time; cancelled order becomes Cancelled with reason note.
- **Actual result** — The pending order routed and appeared in Pharmacy. Cancellation changed status to Cancelled and did not display or retain the supplied reason. The pharmacy queue did not group by nurse station.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt)
- **Related implementation** — PrescriptionController.php; PosController.php; resources/views/prescriptions/show.blade.php; resources/views/pos/index.blade.php; Prescription.
- **Defects and severity** — BUG-007; BUG-008 (Medium; High).

### UAT-15 · Manage Patient Records & Print Medication Summary

**PASS** · Nurse · UC: Manage Patient Records & Print Medication Summary · Act: Fig. 31

- **Preconditions** — One seed and one newly dispensed inpatient record.
- **Documented task and data** — Open a patient record containing dispensed inpatient medications and generate/print the Patient Medication Summary.
- **Executed steps** — Open a chart after the inpatient dispense and open Medication Summary. Inspect the seeded and new record outputs and render browser print PDF.
- **Expected result** — Dispensed item, quantity, batch no., date & unit price appear on the chart; printable Patient Medication Summary opens for billing reference.
- **Actual result** — The seeded and newly dispensed inpatient charts showed medication entries. The browser medication summary showed medicine, batch, unit price, date and print button, and generated a PDF.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt), [nurse-medication-summary.pdf](evidence/nurse-medication-summary.pdf)
- **Related implementation** — NurseStationController.php; resources/views/nurse/chart.blade.php; resources/views/nurse/medication-summary.blade.php; Prescription; PosTransactionItem.
- **Remarks** — PDF generated by the browser print engine from the running chart summary.

### UAT-16 · Log in & Authenticate (RBAC)

**PASS** · Pharmacist · UC: Log in & Authenticate (RBAC) · Act: Fig. 23-24

- **Preconditions** — Fresh session and documented Pharmacist fixture.
- **Documented task and data** — Sign in with pharm001@usm.edu.ph / [see original instrument].
- **Executed steps** — Attempt documented credentials on the initial seed, provision the missing QA user through Admin and sign in again.
- **Expected result** — Authentication succeeds and opens the Pharmacy / POS workspace (/pos).
- **Actual result** — The original account was missing. The exact v6 Pharmacist login opened /pos after the QA-only fixture was provisioned.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [documented-accounts.json](evidence/documented-accounts.json)
- **Related implementation** — Auth/AuthenticatedSessionController.php; PosController.php; RoleMiddleware.php.
- **Remarks** — QA-DATA-01. Verified after QA-only fixture provisioning.

### UAT-17 · Process Routed Prescription Queue

**FAIL** · Pharmacist · UC: Process Routed Prescription Queue · Act: Fig. 32

- **Preconditions** — Routed inpatient order and two eligible Paracetamol lots.
- **Documented task and data** — Filter queue (All, Inpatient, Outpatient), open Juan Dela Cruz (USM-2024-00142) or Princess Althea (USM-2024-03211) to check dossier/allergies & FEFO batch (BATCH-PCM-2026A suggested before BATCH-PCM-2026B), and mark inpatient order Prepared.
- **Executed steps** — Open the pharmacy queue and a seeded routed prescription, inspect controls and available clinical details, verify earliest-expiry suggestion, then mark Prepared.
- **Expected result** — Queue lists chronologically by nurse station, earliest-expiring FEFO batch is suggested automatically, and inpatient order is staged as Prepared.
- **Actual result** — The earlier Paracetamol lot was proposed and preparation persisted. Browser inspection found FIFO presentation, with no All/Inpatient/Outpatient queue filters, nurse station grouping or allergy label on the opened dossier path.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt)
- **Related implementation** — PosController.php; resources/views/pos/index.blade.php; resources/views/pos/process.blade.php; DispensingService; Prescription.
- **Defects and severity** — BUG-008 (High).

### UAT-18 · Dispense Prescription (FEFO) & Record Billing Ref

**FAIL** · Pharmacist · UC: Dispense Prescription (FEFO) & Record Billing Ref · Act: Fig. 33

- **Preconditions** — Prepared order, synthetic collector and available FEFO stock.
- **Documented task and data** — Open a prepared inpatient order, enter collector details (nurse or patient watcher), and complete dispensing.
- **Executed steps** — Prepare the seeded and cross-module inpatient orders; submit each with a collector and hospital billing, verify the first discharge of stock, repeat the same authenticated submission and compare transactions and movements.
- **Expected result** — FEFO batch is deducted, stock movement is logged, order is tagged Dispensed - For Billing Reference (no cash bill), and patient chart updates.
- **Actual result** — The first dispense deducted FEFO stock, wrote movements and stored collector, billing-reference and chart data. Repeating the same dispense succeeded twice across two orders, each creating a second invoice/reference transaction and a second set of deductions and movements. MySQL committed one of two concurrent submissions after a deadlock, then committed a second billing transaction during a sequential retry.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [followups.json](evidence/followups.json), [nurse-medication-summary.pdf](evidence/nurse-medication-summary.pdf), [mysql-concurrency.json](evidence/mysql-concurrency.json)
- **Related implementation** — PosController.php; DispensePrescriptionRequest.php; DispensingService; PosTransaction; StockMovement; Prescription.
- **Defects and severity** — BUG-001 (Critical).
- **Remarks** — The baseline probe looked for movement transaction IDs. Follow-up readback correctly joins movements by prescription ID and confirms the duplicate deductions.

### UAT-19 · Process Outpatient / Walk-In POS Sales

**FAIL** · Pharmacist · UC: Process Outpatient / Walk-In POS Sales · Act: Fig. 34

- **Preconditions** — Eligible FEFO inventory and a constant ten-unit test basket.
- **Documented task and data** — Select OTC items & quantities in POS, test customer discounts (Regular, Senior Citizen 20%+VAT-ex, PWD 20%+VAT-ex, or USM Student 10%) & cash tendered, and complete sale.
- **Executed steps** — Sell a fixed ten-unit basket separately under the four discount types. Verify net totals, lot delta and receipt. Inspect the live POS for tender/change and submit a second basket with one insufficient line.
- **Expected result** — FEFO batch is deducted, discount & net/change compute accurately, stock movement is logged, and printable receipt is generated.
- **Actual result** — Regular, Senior, PWD and Student net totals were 50.00, 35.71, 35.71 and 45.00 for a 50.00 basket. FEFO movements and printable receipts matched. The POS screen offered no cash-tender or change control and the sale response did not calculate change. A failing multi-line sale rolled back.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt), [followups.json](evidence/followups.json)
- **Related implementation** — PosController.php; OtcSaleRequest.php; DispensingService; resources/views/pos/index.blade.php; resources/views/pos/receipt.blade.php.
- **Defects and severity** — BUG-009 (Medium).
- **Remarks** — Independent expected change from 100.00: 50.00, 64.29, 64.29 and 55.00 in the documented discount order.

### UAT-20 · View Dual Risk Predictions & Alerts

**FAIL** · Pharmacist · UC: View Dual Risk Predictions & Alerts · Act: Fig. 37

- **Preconditions** — Pharmacist session and seeded risk data.
- **Documented task and data** — Open the Dual-Risk alerts dashboard and filter by High, Moderate, or Low risk tier.
- **Executed steps** — Open the risk hub as Pharmacist, inspect the tabs and available controls, and verify the recalculation action is read-only for the role.
- **Expected result** — Latest Stockout Risk (SR), Expiry Risk (ER), DOH, DTE & affected batches display so you can prioritize FEFO dispensing or flag low stock.
- **Actual result** — Risk hub and Stockout/Expiry tabs opened with risk telemetry, DOH and DTE. No High/Moderate/Low filter appeared in the browser. Pharmacist recalculation was correctly refused.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt), [risk-hub.png](evidence/risk-hub.png)
- **Related implementation** — InventoryController.php; resources/views/inventory/risk-engine.blade.php; RiskPredictionService.
- **Defects and severity** — BUG-010 (Medium).

### UAT-21 · Log in & Authenticate (RBAC)

**PASS** · Stock Manager · UC: Log in & Authenticate (RBAC) · Act: Fig. 23-24

- **Preconditions** — Fresh session and documented Stock Manager fixture.
- **Documented task and data** — Sign in with stock001@usm.edu.ph / [see original instrument].
- **Executed steps** — Attempt documented credentials on the initial seed, provision the missing QA user through Admin and sign in again.
- **Expected result** — Authentication succeeds and opens the Inventory & Dual-Risk workspace.
- **Actual result** — The original account was missing. The exact v6 Stock Manager login opened /inventory after the QA-only fixture was provisioned.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [documented-accounts.json](evidence/documented-accounts.json)
- **Related implementation** — Auth/AuthenticatedSessionController.php; InventoryController.php; RoleMiddleware.php.
- **Remarks** — QA-DATA-01. Verified after QA-only fixture provisioning.

### UAT-22 · Manage Medicine Masterlist, Stock Batches & Disposal

**PASS** · Stock Manager · UC: Manage Medicine Masterlist, Stock Batches & Disposal · Act: Fig. 35

- **Preconditions** — Stock Manager session and a unique synthetic medicine.
- **Documented task and data** — Add a new medicine or edit an existing medicine (e.g., unit price, reorder level, or status) in the masterlist and save.
- **Executed steps** — Create a unique synthetic medicine, read the persisted attributes and search for it in the inventory workspace.
- **Expected result** — Masterlist record saves and updates cleanly in the formulary.
- **Actual result** — A synthetic masterlist medicine persisted with 6.50 unit price and reorder level 5, and the formulary search returned it.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json)
- **Related implementation** — InventoryController.php; StoreMedicineRequest.php; resources/views/inventory/create.blade.php; Medicine.

### UAT-23 · Receive Batch, Reconcile & Track Disposal

**PASS** · Stock Manager · UC: Receive Batch, Reconcile & Track Disposal · Act: Fig. 35

- **Preconditions** — Pending seeded delivery and valid Stock Manager session.
- **Documented task and data** — Inspect/confirm pending supplier delivery REQ-2026-0041 (Unilab Corp., Azithromycin 500mg, 140 units, Batch PEND-AZI-2026B) or log & confirm a new delivery.
- **Executed steps** — Confirm the pending supplier delivery and compare inbound records. Use the newly received lot in Pharmacy and recalculate risk as Stock Manager.
- **Expected result** — Delivery moves from Pending to active FEFO stock and records an immutable entry in Stock Movements.
- **Actual result** — REQ-2026-0041 became delivered, a received batch held 140 units, and its inbound movement referenced the delivery. Downstream FEFO used that batch, leaving 139 and creating one outbound movement. Recalculation persisted a low stockout tier after restock.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [cross-module.json](evidence/cross-module.json)
- **Related implementation** — InventoryController.php; InventoryService; DispensingService; Delivery; DeliveryItem; StockBatch; StockMovement.
- **Remarks** — The UI writes an append-style movement. Persistence was verified; database-level immutability is unverified.

### UAT-24 · Receive Batch, Reconcile & Track Disposal

**PASS** · Stock Manager · UC: Receive Batch, Reconcile & Track Disposal · Act: Fig. 35

- **Preconditions** — Active near-expiry batch and Stock Manager session.
- **Documented task and data** — Adjust stock count on an active batch (e.g., BATCH-AMXCLV-2026A) by entering counted quantity & mandatory audit note.
- **Executed steps** — Attempt reconciliation without a reason, submit the counted quantity with a reason, then inspect the batch and movement record.
- **Expected result** — Batch remaining quantity adjusts to match physical count and logs an immutable entry in Stock Movements.
- **Actual result** — A blank reason was rejected. A counted quantity of 149 replaced 150 and wrote the one-unit adjustment and supplied audit note. The movement view exposed no user-facing edit/delete action.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json)
- **Related implementation** — InventoryController.php; AdjustStockRequest.php; InventoryService; resources/views/inventory/show.blade.php; StockMovement.
- **Remarks** — Movement persistence was verified; database-level immutability is unverified.

### UAT-25 · Receive Batch, Reconcile & Track Disposal

**FAIL** · Stock Manager · UC: Receive Batch, Reconcile & Track Disposal · Act: Fig. 35

- **Preconditions** — Near-expiry lot with 149 units after reconciliation, 28.00 retail price and no recorded purchase cost.
- **Documented task and data** — Dispose of a near-expiry/damaged batch (e.g., BATCH-AMXCLV-2026A, 150 qty, 10d to expiry) by entering a mandatory reason note and confirming.
- **Executed steps** — Dispose the synthetic reconciled near-expiry batch with a reason, independently calculate quantity times fallback unit cost, and inspect the movement and report outputs.
- **Expected result** — Batch is removed from active stock, unit-cost financial loss is computed, and immutable entry is logged in Stock Movements.
- **Actual result** — Disposal rejected a blank reason, zeroed the reconciled lot and wrote a 149-unit disposal movement. The expected 2,920.40 financial loss was absent from the stock and admin report outputs.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [followups.json](evidence/followups.json), [cross-module.json](evidence/cross-module.json), [admin-print-report.pdf](evidence/admin-print-report.pdf)
- **Related implementation** — InventoryController.php; DisposeBatchRequest.php; InventoryService; Admin/AdminReportController.php; resources/views/admin/reports.blade.php.
- **Defects and severity** — BUG-011 (High).
- **Remarks** — The stock view omitted realized loss and the Admin disposal rollup also missed the recorded movement.

### UAT-26 · View Dual Risk Predictions & Alerts

**FAIL** · Stock Manager · UC: View Dual Risk Predictions & Alerts · Act: Fig. 36

- **Preconditions** — Untouched initial stock/risk inputs, dated moves and revised paper formulas.
- **Documented task and data** — Open Dual-Risk dashboard, inspect AZI-500-TAB (0), AMX-500-CAP (8, RL 30, CR 8.2/d), MEF-500-CAP (35, RL 30, CR 4.5/d), and BATCH-AMXCLV-2026A (10d, CR 1.0/d); test Lead Time adjustment or manual Recalculate.
- **Executed steps** — Capture initial hub output, calculate the paper model independently from SQL, recalculate, compare persisted results and exercise 3-, 7- and 14-day lead values.
- **Expected result** — CR, DOH, SR & ER display in High/Moderate/Low tiers with financial risk estimates and recalculate accurately.
- **Actual result** — The risk hub rendered financial exposure and accepted lead changes and manual recalculation. With 35 units and 7.1667 units/day, Mefenamic Acid has 4.88 days on hand at 7-day lead and is High under the paper rule; recalculation persisted Moderate. The initial 4.5/day fixture value also differed from movement-derived consumption.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [risk-insights.json](evidence/risk-insights.json), [followups.json](evidence/followups.json), [cross-module.json](evidence/cross-module.json), [RISK_AND_INTEGRATION.md](RISK_AND_INTEGRATION.md)
- **Related implementation** — InventoryController.php; RiskPredictionService; app/Console/Commands/PredictPharmacyRiskCommand.php; resources/views/inventory/risk-engine.blade.php; Medicine; StockBatch.
- **Defects and severity** — BUG-012 (High).
- **Remarks** — QA-DATA-03 concerns synthetic rates. The tier still differed when the movement-derived rate was used.

### UAT-27 · Generate Inventory & Dispensing Reports and Audit Logs

**FAIL** · Stock Manager · UC: Generate Inventory & Dispensing Reports and Audit Logs · Act: Fig. 38

- **Preconditions** — Stock Manager session, PDF renderer and distinct search selections.
- **Documented task and data** — Select a report or audit view, apply filter/date range, and view, print, or download PDF.
- **Executed steps** — Apply opposing search conditions and compare extracted PDF contents and hashes.
- **Expected result** — Filtered records aggregate accurately and render/export as a printable PDF.
- **Actual result** — Dompdf returned printable reports. Requests for Paracetamol and a nonexistent value produced identical extracted report text containing unrelated Amoxicillin, so the export did not retain the filter.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [followups.json](evidence/followups.json), [inventory-export.pdf](evidence/inventory-export.pdf)
- **Related implementation** — InventoryController.php; resources/views/inventory/index.blade.php; resources/views/inventory/report-pdf.blade.php.
- **Defects and severity** — BUG-013 (Medium).

### UAT-28 · Log in & Authenticate (RBAC)

**PASS** · Administrator · UC: Log in & Authenticate (RBAC) · Act: Fig. 23-24

- **Preconditions** — Fresh session and documented Admin fixture.
- **Documented task and data** — Sign in with admin@usm.edu.ph / [see original instrument].
- **Executed steps** — Attempt documented credentials on the initial seed, provision the missing QA user through the already authorized demo Admin and sign in again.
- **Expected result** — Authentication succeeds and opens the Admin Control Center.
- **Actual result** — The original account was missing. The exact v6 Admin login opened /admin after the QA-only fixture was provisioned.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [documented-accounts.json](evidence/documented-accounts.json)
- **Related implementation** — Auth/AuthenticatedSessionController.php; Admin/AdminDashboardController.php; RoleMiddleware.php.
- **Remarks** — QA-DATA-01. Verified after QA-only fixture provisioning.

### UAT-29 · Manage User Accounts (Add)

**PASS** · Administrator · UC: Manage User Accounts (Add) · Act: Fig. 39

- **Preconditions** — Admin session and unused synthetic staff email.
- **Documented task and data** — In /admin/users, enter new staff details, unique email & role, and save (also check invalid or duplicate email/input handling).
- **Executed steps** — Open user management, add a unique synthetic account and submit duplicate and malformed addresses. Read the role pivot and audit metadata.
- **Expected result** — Valid account is created with role permissions and logged in the audit trail; invalid or duplicate inputs show a validation error.
- **Actual result** — The temporary Nurse account was created with its assigned Spatie role and a user_created audit record. Duplicate email and invalid email both returned clear validation errors.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [followups.json](evidence/followups.json)
- **Related implementation** — Admin/AdminUserController.php; Admin/StoreStaffUserRequest.php; resources/views/admin/users/index.blade.php; User; AuditLog.
- **Remarks** — Matched via audit metadata. The initial description-only query missed the target email.

### UAT-30 · Manage User Accounts (Edit)

**PASS** · Administrator · UC: Manage User Accounts (Edit) · Act: Fig. 39

- **Preconditions** — Non-primary QA user created in UAT-29.
- **Documented task and data** — In /admin/users, edit a non-primary account (e.g., nurse@usm.edu.ph, pharmacist@usm.edu.ph, or stockmanager@usm.edu.ph) and save.
- **Executed steps** — Edit the non-primary account created in UAT-29, then verify user data, role pivot and audit metadata.
- **Expected result** — Account details and role permissions update cleanly and are recorded in the audit log.
- **Actual result** — The temporary account was renamed and changed from Nurse to Pharmacist. Its assigned role and user_updated audit metadata matched.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [followups.json](evidence/followups.json)
- **Related implementation** — Admin/AdminUserController.php; Admin/UpdateStaffUserRequest.php; User; AuditLog.
- **Remarks** — The example accounts are absent. The temporary non-primary user satisfies the scenario's generic fixture requirement.

### UAT-31 · Manage User Accounts (Deactivate)

**PASS** · Administrator · UC: Manage User Accounts (Deactivate) · Act: Fig. 39

- **Preconditions** — Admin session and non-primary user with a known valid QA password.
- **Documented task and data** — In /admin/users, deactivate a non-primary test account (e.g., nurse@usm.edu.ph), then attempt to log in with that account (pw: [see original instrument]).
- **Executed steps** — Deactivate the temporary non-primary fixture, start a fresh session, attempt its login and inspect status and audit events.
- **Expected result** — Account status becomes Inactive, login is blocked, and the action is recorded in the audit log.
- **Actual result** — The temporary account became inactive. Its otherwise valid login was refused with a notice, and both status change and inactive login attempt were audited.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [followups.json](evidence/followups.json)
- **Related implementation** — Admin/AdminUserController.php; Auth/AuthenticatedSessionController.php; User; AuditLog.
- **Remarks** — A new non-primary user replaced the missing example fixture.

### UAT-32 · View Dual Risk Predictions & Alerts

**PASS** · Administrator · UC: View Dual Risk Predictions & Alerts · Act: Fig. 36-37

- **Preconditions** — Admin session and populated risk alert data.
- **Documented task and data** — Open the Dual-Risk alerts/summary view from Admin.
- **Executed steps** — Open the admin landing page and linked risk hub as the alternate Admin; verify the risk summary and both types of alert.
- **Expected result** — Current stockout and expiry risk alerts and summary metrics display clearly.
- **Actual result** — Admin dashboard and linked risk hub loaded. The risk hub displayed stockout and expiry alerts and the dashboard displayed risk summary information.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [risk-insights.json](evidence/risk-insights.json)
- **Related implementation** — Admin/AdminDashboardController.php; InventoryController.php; RiskPredictionService; resources/views/admin/dashboard.blade.php.

### UAT-33 · Generate Inventory & Dispensing Reports and Audit Logs

**FAIL** · Administrator · UC: Generate Inventory & Dispensing Reports and Audit Logs · Act: Fig. 38

- **Preconditions** — Known audit actions, dates and realized disposal movement.
- **Documented task and data** — Open /admin/audit-logs and /admin/reports (plus /admin/wards and /admin/settings as applicable), apply date/role/action filters, and view, print, or download a PDF report.
- **Executed steps** — Open the audit, report, wards and settings views. Exercise date and action filters, inspect the list of filtering controls and print the report.
- **Expected result** — Matching audit entries and reports display accurately and export/print cleanly.
- **Actual result** — Date and action filtered audit events correctly. The form offered Module and Action but no Role filter. The report rendered and printed to PDF, but omitted the realized disposal loss.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-staff.txt](evidence/browser-staff.txt), [followups.json](evidence/followups.json), [cross-module.json](evidence/cross-module.json), [admin-print-report.pdf](evidence/admin-print-report.pdf)
- **Related implementation** — Admin/AdminAuditController.php; Admin/AdminReportController.php; resources/views/admin/audit-logs.blade.php; resources/views/admin/reports.blade.php.
- **Defects and severity** — BUG-011; BUG-014 (High; Medium).
- **Remarks** — The disposal data omission and missing role filter determine the result.

### UAT-34 · Browse Medicine Store Portal

**FAIL** · Guest / Patient / Public Visitor · UC: Browse Medicine Store Portal · Act: Fig. 40

- **Preconditions** — Guest browser and seeded inventory.
- **Documented task and data** — Open the public Store Portal without logging in and search/filter medicines (e.g., Paracetamol 500mg, Amoxicillin 500mg, Azithromycin 500mg).
- **Executed steps** — Open the catalogue as Guest, search for the three documented medicines and a nonsense value, then compare visible cards to the synthetic inventory snapshot.
- **Expected result** — Active catalogue items display with availability status (In Stock, Low Stock, or Out of Stock) and unit price range.
- **Actual result** — Guest search worked for Paracetamol and Amoxicillin and displayed prices. The rendered counts were 1400 and 620 despite smaller database quantities, Amoxicillin did not show the documented low-stock state, and Azithromycin returned no card.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [browser-guest.txt](evidence/browser-guest.txt), [guest-catalogue.png](evidence/guest-catalogue.png), [fixture-audit.json](evidence/fixture-audit.json)
- **Related implementation** — WelcomeController.php; resources/views/medicines.blade.php; Medicine; StockBatch.
- **Defects and severity** — BUG-015 (High).
- **Remarks** — The missing product remained absent after successful delivery.

### UAT-35 · Inquire Availability, Prices & Discounts via AI Chatbot

**FAIL** · Guest / Patient / Public Visitor · UC: Inquire Availability, Prices & Discounts via AI Chatbot · Act: Fig. 41

- **Preconditions** — Clean Guest browser with quota and seeded stock/prices; isolated provider unavailable.
- **Documented task and data** — Ask the AI Chatbot: "Magkano ang Paracetamol 500mg?" or ask about Senior Citizen, PWD, or USM Student discounts (guest limit: 15/15 messages left).
- **Executed steps** — Send the documented price prompt and an IDs/discount prompt, compare text and discount arithmetic to DB and POS evidence, then reach the guest cap in a clean browser context.
- **Expected result** — Chatbot returns live availability, unit price (with mandatory disclaimer), and applicable discount rules/required IDs.
- **Actual result** — The real local endpoint returned the configured Paracetamol price, current quantity and disclaimer. A separate reply listed discount IDs and VAT-exempt policy. The price reply quoted 4.00 for Senior/PWD from a 5.00 unit, inconsistent with the separate policy and confirmed POS calculation. Browser messages stopped at 15 including after reload. Live Gemini unavailable.
- **Evidence** — [http-baseline.json](evidence/http-baseline.json), [chatbot-responses.json](evidence/chatbot-responses.json), [browser-guest.txt](evidence/browser-guest.txt), [guest-cap.png](evidence/guest-cap.png)
- **Related implementation** — ChatbotController.php; resources/views/welcome.blade.php; DispensingService; config/services.php.
- **Defects and severity** — BUG-016 (Medium).
- **Remarks** — The local endpoint is the running application's fallback. Live Gemini was unavailable.

### UAT-36 · Inquire Availability, Prices & Discounts via AI Chatbot

**PASS** · Guest / Patient / Public Visitor · UC: Inquire Availability, Prices & Discounts via AI Chatbot · Act: Fig. 41

- **Preconditions** — Guest browser and live local/referral handlers.
- **Documented task and data** — Ask emergency triage: "I have chest pain" and non-emergency symptom/med question: "I have a mild fever, what medicine should I take?"
- **Executed steps** — Submit the two documented prompts as Guest. Compare the browser emergency card and live local HTTP replies with the UAT wording semantically.
- **Expected result** — Chest pain routes to USM Emergency Room (09164796137, 24/7); symptom/med question declines clinical advice and refers to USM Hospital OPD (Mon-Fri, 8:00 AM-5:00 PM) or 24/7 Emergency.
- **Actual result** — The real browser red-flag handler and backend both produced urgent USM Emergency Room contact with 24/7 availability. The local back end declined diagnosis or medication for mild fever and gave the documented OPD schedule. The actual Gemini branch was unavailable.
- **Evidence** — [chatbot-responses.json](evidence/chatbot-responses.json), [browser-guest.txt](evidence/browser-guest.txt), [guest-emergency.png](evidence/guest-emergency.png)
- **Related implementation** — ChatbotController.php; resources/views/welcome.blade.php; config/services.php.
- **Remarks** — Official disposition covers observed behavior. The provider branch remained unverified; the emergency number and hours were compared with the supplied instrument.
