# Post-remediation defect register

Remediation record for the 7 December 2026 QA baseline. The original `docs/qa/DEFECT_REGISTER.md` and v6 instrument are unchanged.

| Severity | Defects | Remediation status | Verification |
| --- | --- | --- | --- |
| Critical | BUG-001, BUG-002 | Fixed | Focused Pest regression and source-level transaction checks passed |
| High | BUG-005, BUG-006, BUG-008, BUG-011, BUG-012, BUG-015 | Fixed | Focused Pest regression passed; browser/live rerun pending |
| Medium | BUG-003, BUG-004, BUG-007, BUG-009, BUG-010, BUG-013, BUG-014, BUG-016 | Fixed | Focused Pest regression passed; browser/live rerun pending |

## Fix summary

- BUG-001 now locks and claims a prescription inside the dispensing transaction and rejects a second submission without duplicate billing or stock movement.
- BUG-002 applies isolation compatibility in both the intake UI and the server transaction, including nurse transfer handling.
- BUG-003 and BUG-004 generate optional patient IDs and correctly return the already-admitted redirect response.
- BUG-005 and BUG-006 add attending/respiratory data and expose the authorized shared ward board to nurses.
- BUG-007 persists a required cancellation reason and displays it on the order.
- BUG-008 records routing time, groups the queue by station, provides order-type filters and exposes allergies with unknown-data handling.
- BUG-009 adds cash tender/change persistence, validation and receipt data.
- BUG-010 adds severity filtering to the dual-risk view.
- BUG-011 records disposal movements consistently and calculates historical disposal loss from the frozen unit cost.
- BUG-012 uses dated outbound movements, variability-based safety stock and depletion-aware risk classification.
- BUG-013 applies identical filters to inventory HTML and PDF export.
- BUG-014 records event-time actor roles and supports role filtering in audit logs.
- BUG-015 renders active database catalogue records and live stock rather than stale static quantities.
- BUG-016 shares the POS statutory discount calculation with chatbot and storefront price estimates.

## Remaining verification limits

The focused and full automated suites do not replace the official live UAT. A fresh 36-scenario browser/MySQL rerun, live Gemini-provider check and native mobile run remain outstanding. These are recorded as pending rather than being marked passed.

The first controlled HTTP rerun is available in `evidence/http-post-remediation.json` with 32/53 checks passing. The remaining checks are currently split between fixture/harness mismatches and environment failures. No new product defect is opened from those checks until each mismatch is reproduced against the current route and seeded data contract.
