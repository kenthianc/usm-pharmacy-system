# Post-remediation QA readiness report

Date: 7 December 2026 (Asia/Manila)

## Result

The remediation code is ready for a controlled UAT rerun. It is not certified for 100% acceptance because the complete official 36-scenario live rerun has not yet been executed after the fixes.

## Automated verification

- Focused regression: **64 passed, 0 failed, 397 assertions** across storefront, inventory, admission, POS and prescription workflows.
- Full Pest suite after remediation: **159 passed, 0 failed, 931 assertions**. A stale dashboard expectation for `Clinical Intake Live` was corrected by restoring the meaningful live-status badge, and the final full rerun passed.
- Laravel Pint completed successfully.
- Vite production build completed successfully.

## Evidence and scope

The focused regression output and source changes are the post-remediation evidence for the transaction, isolation, queue, inventory, storefront, discount and reporting fixes. Initial QA evidence remains under `docs/qa/evidence/`; no baseline file was overwritten.

The first controlled post-remediation HTTP run executed against a fresh SQLite seed and recorded **32/53 individual checks passed** in `evidence/http-post-remediation.json`. This is partial evidence, not a 32/36 scenario disposition. The failed checks include fixture-sensitive probes that still expect the DOCX account identities, legacy admission seed IDs, or an Admission-only bed-board route. They are retained as failures/pending investigation rather than converted to passes.

Browser validation against the same listener confirmed the live catalogue, current stock quantities, guest emergency response and 390x844 mobile rendering. Browser console validation reported no application errors. Screenshots are retained as `evidence/post-guest-catalogue.png` and `evidence/post-mobile-home.png`.

## Pending checks

- Execute all 36 official UAT scenarios against a fresh post-remediation disposable database and retain separate evidence.
- Repeat MySQL concurrent-dispense verification and confirm one success plus one domain rejection without leaked SQL details.
- Repeat browser checks for Admission, Nurse, Pharmacist, Admin, POS and Guest flows at desktop and mobile viewport sizes.
- Configure a QA Gemini credential for provider-mode verification. Local deterministic fallback is covered by automated tests.
- Supply the mobile source/build and service endpoint for native validation.
- Verify the scheduled risk recalculation in the deployment environment.

The MySQL rerun was attempted but stopped by the script's safety check because the available port did not expose the expected post-remediation schema. No MySQL data was mutated.

## Release recommendation

Do not mark the release as fully accepted yet. Proceed to the controlled live UAT rerun, then update this report with scenario-by-scenario evidence and the final disposition.
