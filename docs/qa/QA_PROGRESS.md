# QA handoff

Baseline run date: 7 December 2026, Asia/Manila. Working revision: `807b25d`, with the pre-existing local seed changes and v6 UAT instrument. The application and seeds were tested as present in the working tree.

## Checklist

- [x] Read the v6 instrument and identify all 36 official rows.
- [x] Verify the disposable SQLite connection, migrate an empty file, seed it, and retain an untouched seed snapshot.
- [x] Run the existing Pest suite with a separate in-memory connection.
- [x] Execute Admission, Nurse, Pharmacist, Stock Manager, Administrator and Guest checks with the live Laravel listener.
- [x] Capture browser evidence for Admission sign-in and bed filter, synthetic clinical intake, printable medication summary, pharmacist risk, admin report and guest catalogue/chat.
- [x] Confirm missing UAT accounts and capture role behavior with the supplied project's seeded demo users.
- [x] Capture deterministic chatbot responses and the browser's 15-message cap. Live Gemini is pending a QA provider configuration.
- [x] Inspect the available mobile tooling and candidate workspace. USM mobile runtime testing is pending the correct source/build and service configuration.
- [x] Provision the missing exact v6 identities in the disposable QA database and verify all five documented sign-ins and applicable role restrictions.
- [x] Verify transactions on a separate MySQL instance and execute the risk command. Confirm its schedule registration.
- [x] Reconcile the 36 official dispositions and prepare the completed v6 copy, detailed report, evidence and defect register.
- [x] Verify all 36 DOCX marks against the CSV, preserve six role tallies and verify unchanged original instrument and approval fields.

## Resume from evidence

Read the [execution report](UAT_EXECUTION_REPORT.md), [defect register](DEFECT_REGISTER.md), [risk and integration results](RISK_AND_INTEGRATION.md) and [evidence index](evidence/README.md). The final tally is 21 PASS and 15 FAIL across all 36. The five exact-account checks passed after QA-only provisioning. The test scripts and order are documented in the [test plan](UAT_TEST_PLAN.md).

The retained SQLite files are `%TEMP%\usm-uat-20261207\seed.sqlite` and `runtime.sqlite`. Only the runtime copy contains synthetic workflow mutations. The dedicated MySQL data directory sits under the same temporary folder. Listener ports and safe reset conditions are recorded in the plan.

Before repeating any stage, compare it with the evidence and check the fixture dependencies in the test plan. In particular, keep the original stock and pending orders for the benchmark, print after dispensing, reconcile before disposing during the full workflow, and use an independently restored seed for exact original disposal quantities or repeating the baseline.

## Outstanding verification

- The baseline is ready for defect review. Resume at the P0 defect retests after remediation is authorized.
- Provide the USM mobile source/build and its test service endpoint to resume supplementary native validation.
- Configure a QA Gemini credential and rerun provider-mode price, disclaimer and symptom checks. The local fallback and browser red-flag results are already recorded.
- Verify scheduled midnight execution in the deployment environment, and use an authorized staging fixture to extend object-level access, audit retention and physical print coverage.
- The completed DOCX passed package and scenario-content comparison. Word pagination was not visually verified.
