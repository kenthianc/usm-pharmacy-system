# Regression test plan

Run each retest on a freshly provisioned synthetic fixture, and repeat the threaded tests on a disposable InnoDB instance. Record the release revision, fixture identity, expected and actual results and evidence per defect.

| Priority | Defects and UAT scope | Required retest |
| --- | --- | --- |
| P0 | BUG-001 · UAT-18, 15, 19 | Submit each eligible dose once, then double-submit, retry after transient failure and repeat concurrently from separate sessions. Exactly one transaction and one set of lot movements may commit. Verify collector and charge reference, refreshed chart, safe errors, FEFO split, expired batch rejection and rollback of a multi-line failure. Preserve competing OTC balance and never allow negative inventory. |
| P0 | BUG-002 · UAT-04 to 06, 08, 11 | Exercise both classification options, all compatible/incompatible bed classes, no available isolation bed, concurrent assignment and transfer. Incompatibility must prevent admission, occupancy change and endorsement. A compliant choice must update both staff workspaces with the expected handoff. |
| P1 | BUG-005, BUG-006 · UAT-05, 08 | After correcting the double-booked seed, cross-check both authorized boards with DB state and confirm patient, category, physician and respiratory data, plus status/ward filters. |
| P1 | BUG-008 · UAT-14, 17 | Route several orders from distinct nurse stations at known times across both order types. Check grouping and arrival order, ALL/Inpatient/Outpatient controls, missing, known and unknown allergy display, FEFO order and Prepared transition. |
| P1 | BUG-011, BUG-012 · UAT-20, 25, 26, 32, 33 | Reconcile and dispose documented quantities and assert signed movement, unit-cost loss and rollup. Run independent 30-day CR, DOH, DTE, ROP, SR, ER and value-at-risk calculations at zero stock, zero use, expiry boundaries, equal ordering constraints, three lead settings and after delivery/dispense. Compare manual and scheduled paths under the approved formula. |
| P1 | BUG-015 · UAT-34 | Use the three documented stock states, newly active and inactive products and distinct prices. Search each product, compare browser data to the current inventory and verify changes after delivery and sale. |
| P2 | BUG-003, BUG-004, BUG-007 · UAT-03, 06, 14 | Verify generated IDs, duplicate institutional IDs, occupied/active admission notice and reason validation and persistence for cancellation. |
| P2 | BUG-009, BUG-010 · UAT-19, 20 | Exercise each discount and tender below, exactly equal to and above the net. Compare tender, change, receipt and stock. Filter each risk tier and verify read-only Pharmacist behavior. |
| P2 | BUG-013, BUG-014 · UAT-27, 33 | Compare matching, disjoint and empty search and date filters in printable output. Verify role, action and dates across common history, then compare UI and exported aggregates. |
| P2 | BUG-016 · UAT-35, 36 | Verify that stock, discounts, IDs and computed prices match POS via both fallback and a QA-configured live provider. Confirm disclaimer and 15-message cap. Retest exact referral and non-prescribing semantics, provider outage fallback and API failure behavior. |

Rerun the exact v6 sign-in and RBAC cases from a clean fixture. Add permanent coverage for confirmed reproducible defects after remediation approval, then rerun the complete Pest suite and all 36 official scenarios. Mobile retest remains a separate run.
