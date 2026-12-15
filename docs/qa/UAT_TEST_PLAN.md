# UAT test plan

## Objective and scope

Verify the 36 scenarios in the [v6 instrument](../USM_Hospital_UAT_Scenario_PassFail_Format-v6.docx) against the running USM Hospital Management System with Dual Risk Prediction Using Consumption Rate Forecasting. The instrument governs the scenario IDs, tasks, fixtures and expected results. [Mobile validation](MOBILE_VALIDATION.md) has a separate tally.

PASS requires evidence for all mandatory behavior. FAIL records a confirmed mismatch. BLOCKED records a missing prerequisite that prevented completion. NOT TESTED records an unattempted scenario. Automated regression and supplementary checks support the baseline.

## System and environment

- Laravel 13.30.1 on CLI PHP 8.3.16, with Blade, Tailwind CSS 3, Alpine.js 3 and Vite 8. The local Vite listener responded during browser verification.
- Laravel Breeze session authentication, CSRF-protected endpoints and Spatie Laravel Permission 8.3.0. The checkout has web routes under routes/web.php and routes/auth.php, including JSON for POS, risk and chatbot. It has no separate routes/api.php.
- The tested working copy was revision 807b25d with the existing local demo seed changes and v6 source instrument. Composer dependencies and compiled assets were present. Pest 4.7.8 ran on a separate SQLite in-memory database.

| Stage | Isolated environment | Purpose |
| --- | --- | --- |
| Live baseline | Laravel on loopback port 8876, with SQLite seed and runtime files under the temporary folder usm-uat-20261207 | HTTP and Edge role workflows, persisted readback and PDF |
| Concurrent transactions | Dedicated MySQL 8.4.3 instance on loopback port 33387 and schema usm_uat_20261207, with separate Laravel listeners on 8877 and 8878 | InnoDB concurrency, sequential retry and risk command |
| Regression | SQLite in-memory connection, with explicit DB URL override | Existing Pest request, service, role, inventory and risk tests |

QA processes used distinct session cookie names, inert mail, synchronous queue processing, array cache and no Gemini credential. Development and production data were excluded. The disposable databases were verified before mutations and reset. [SQLite target](evidence/database-target.txt) · [MySQL target](evidence/mysql-target.txt)

## Fixture audit

- **QA-DATA-01 — Accounts.** The initial seed lacked the five documented primary staff users and the three example non-primary accounts. Role-matched demo users enabled the first workflow run. The exact five v6 identities were then provisioned through the Admin module in the disposable database and retested. Admin edit and deactivation used a newly created synthetic non-primary account. [Initial run](evidence/http-baseline.json) · [Exact credential rerun](evidence/documented-accounts.json)
- **QA-DATA-02 — Bed fixture.** Two active seed admissions share ER-Bay 1 Bed 01. Distinct patients and available beds were used for the linked workflow and isolation check. [Fixture audit](evidence/fixture-audit.json)
- **QA-DATA-03 — Risk fixture.** The showcase CR values for Amoxicillin, Mefenamic Acid and Co-Amoxiclav differ from the CR reconstructed from outbound movements. The benchmark retains both sets of values. [Risk analysis](RISK_AND_INTEGRATION.md)
- The initial seed contained 16 users, 11 patients, 10 admissions, six wards, 30 beds, nine medicines, 13 batches, three prescriptions and four deliveries. There was no past-expired lot. The expired-batch Pest test creates its own expired fixture. [Fixture audit](evidence/fixture-audit.json) · [Targeted Pest run](evidence/pest-targeted.txt)

## Sequence and dependencies

1. Verify database isolation, assets, the route map and seed counts. Capture the initial risk view before movements alter stock or consumption.
2. Check Admission and Nurse role boundaries. Validate registrations and clinical intake, then create an independent endorsement. Preserve the seeded pending endorsement for UAT-09.
3. Acknowledge both handoffs and update a chart. Transfer and discharge the separate seeded candidate. Use distinct prescriptions for routing and cancellation. Run shortage checks before confirming the Azithromycin delivery.
4. Verify actual queue controls, FEFO, preparation, collection and billing. Return to Nurse for the printed medication summary. Use separate OTC purchases for each discount. Run parallel submissions in the separate MySQL instance.
5. Confirm the pending delivery and reconcile the near-expiry batch before disposal in the linked run. The disposal fixture had 149 units after reconciliation. Restore the original copy for an exact 150-unit disposal retest. Compare both PDF extracts and trace downstream delivery, FEFO, movement and recalculation.
6. Create, update and deactivate a unique non-primary staff account. Test invalid and duplicate inputs, inactive login, audit filters and browser print after the writes.
7. Search the public catalogue and exercise the real chatbot in a fresh Guest context. Compare responses with the specified content and consume the quota via the UI.

## Reproduction

Set DB_CONNECTION to sqlite, DB_URL to (null), APP_ENV to uat and APP_CONFIG_CACHE to a nonexistent path under the QA temporary directory. Set GEMINI_API_KEY to (null), MAIL_MAILER to array, QUEUE_CONNECTION to sync, CACHE_STORE to array and SESSION_DRIVER to file. Use an ephemeral application key, a QA cookie name and the loopback APP_URL. Set DB_DATABASE to the absolute path of the empty disposable seed file. Verify it with `php artisan config:show database.connections.sqlite --no-interaction`, then run `php artisan migrate --seed --no-interaction`. Preserve seed.sqlite. With the QA listener stopped, copy it to the verified runtime.sqlite location under that same temporary folder. Start `php artisan serve --host=127.0.0.1 --port=8876 --no-reload --no-interaction` with the runtime file selected.

1. Load the demo-role credential pairs from DemoUserSeeder into process-local USM_QA_DEMO_ADMISSION, USM_QA_DEMO_NURSE, USM_QA_DEMO_PHARMACIST, USM_QA_DEMO_STOCK and USM_QA_DEMO_ADMIN environment variables in email|password format. Set USM_QA_NEW_PASSWORD to a disposable valid password.
2. Run `python -X utf8 docs/qa/run_http.py` once per clean runtime copy.
3. Use Playwright CLI and Edge. Run browser_guest.js in a fresh context. Replace the staff credential placeholder in a temporary copy of browser_staff.js with role arrays in email, password, route order and supply it via run-code --filename. Retain only the CLI result. Run staff after the HTTP baseline because it uses synthetic records created in that run.
4. Run run_followups.py, run_cross_module.py and run_documented_accounts.py with Python. The PDF text comparison uses pypdf.
5. For concurrency, start a separate MySQL instance with --no-defaults, a dedicated data directory and the QA loopback port. Verify port, directory and schema through the client before migration or reset. Use the two QA PHP listeners, set USM_QA_MYSQL_CLIENT to the MySQL executable and run run_mysql_concurrency.py once against the fresh seed.
6. Run Pest with DB_CONNECTION=sqlite, DB_DATABASE=:memory:, DB_URL=(null), and GEMINI_API_KEY=(null), using `php vendor/bin/pest --compact --colors=never`.

## Limitations

- The live Gemini branch lacked a configured provider credential. The running fallback, browser emergency handler and backend emergency handler were exercised. Referral content was compared with v6.
- The production scheduler daemon and scheduled midnight run were outside scope. Schedule registration and direct invocation were verified.
- Audit persistence, role boundaries and inactive-account login were verified. Database-level audit privilege enforcement, patient record ownership across every endpoint and existing-session revocation remain outside the completed checks.
- Print tests used the browser PDF engine. Physical printers, peripherals and the USM mobile runtime remain unverified.
