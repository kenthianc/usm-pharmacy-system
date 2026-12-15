# Evidence index

The files in this directory were captured during the 7 December 2026 isolated QA run. Patient names in browser or PDF artifacts are synthetic fixtures from the repository. Test credentials, sessions and application keys are absent from the evidence.

| Artifact | Contents |
| --- | --- |
| database-target.txt, runtime-target.txt, migrations-and-seeding.txt, fixture-audit.json, routes.txt | SQLite isolation, migration and seed output, fixture counts and collisions, input hash and Laravel routes |
| http-baseline.json, followups.json, cross-module.json | Live authenticated/public HTTP checks, database observations, corrected inpatient-movement and audit matches, PDF text comparison and integrated workflows |
| documented-accounts.json, admission-browser.png | Exact sign-in/RBAC retest after QA-only provisioning, and original browser evidence of documented credentials absent from the seed |
| browser-staff.txt, admission-bed-filter.png, risk-hub.png | Actual Edge status filters, clinical intake, pharmacy and admin inspection |
| browser-guest.txt, guest-catalogue.png, guest-emergency.png, guest-cap.png, chatbot-responses.json | Edge search, guest quota and actual deterministic local responses |
| inventory-export.pdf, nurse-medication-summary.pdf, nurse-medication-summary.png, admin-print-report.pdf | Dompdf inventory export, actual browser print outputs and summary screenshot |
| risk-insights.json, schedule.txt, mysql-risk-command.txt | Live initial risk payload, registered schedule and isolated command invocation |
| mysql-target.txt, mysql-migrations.txt, mysql-concurrency.json | Dedicated MySQL environment and results from separate PHP listeners; internal connection and SQL details were trimmed from the recorded deadlock error |
| pest.txt, pest-targeted.txt | Full Pest summary and targeted framework results; rendered HTML with ephemeral CSRF values was removed from the full-suite failure |

The raw HTTP probes' matched flags indicate the selected checks, including negative and diagnostic probes. The [execution report](../UAT_EXECUTION_REPORT.md) records the reconciled official classifications.
