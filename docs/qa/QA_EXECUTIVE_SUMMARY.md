# QA executive summary

**USM Hospital Management System with Dual Risk Prediction Using Consumption Rate Forecasting**  
**Baseline date:** 7 December 2026, Asia/Manila  
**Readiness:** Withhold operational sign-off pending correction and verification of the critical findings.

| Official UAT metric | Result |
| --- | ---: |
| Total scenarios | 36 |
| Pass | 21 |
| Fail | 15 |
| Blocked | 0 |
| Not tested | 0 |
| Execution coverage | 100.00% |
| Executed-scenario pass rate | 58.33% |
| Overall verified acceptance | 58.33% |

Sixteen confirmed defects comprise 2 Critical, 6 High, 8 Medium and 0 Low. Scenario and defect counts differ because multiple scenarios can share one defect and a scenario can have more than one defect. [Per-role results](UAT_EXECUTION_REPORT.md) · [Defect register](DEFECT_REGISTER.md)

1. **Protect dispensing and clinical placement.** A repeated inpatient dispense created a second billing transaction and repeated inventory movements. This reproduced on both SQLite and MySQL. The Admission form also allowed an isolation-required intake into a non-isolation emergency ward and wrote the occupied bed and handoff. Resolve BUG-001 and BUG-002 before clinical field use. [InnoDB result](evidence/mysql-concurrency.json) · [Isolation readback](evidence/followups.json)
2. **Align clinical and inventory decisions with the acceptance requirements.** Add the ward and pharmacy context required for staff decisions, correct disposal cost rollups, align forecast classifications with the documented model, and serve availability from live inventory. The independent benchmark found Mefenamic Acid classified Moderate where the paper requires High at the tested lead time. [Risk comparison](RISK_AND_INTEGRATION.md) · [Defect register](DEFECT_REGISTER.md)
3. **Repeat UAT with a reproducible fixture and verify optional integrations independently.** The initial seed omitted the five official staff accounts. The provisioned QA-only accounts all passed their exact v6 checks. Live Gemini and the USM mobile application were unverified. Public emergency redirection, local chat refusal and the browser quota were exercised in the running web app. [Credential retest](evidence/documented-accounts.json) · [Mobile validation](MOBILE_VALIDATION.md) · [Browser chat](evidence/browser-guest.txt)

The existing Pest suite returned 150 pass and one fail across 151 tests. The failing admission dashboard assertion expected the phrase “Clinical Intake Live.” A targeted two-file run returned 25 pass. The official scenario results use live execution and persisted state independently of those counts. [Full suite](evidence/pest.txt) · [Targeted suite](evidence/pest-targeted.txt)

The baseline used synthetic data in disposable SQLite and MySQL. Production logic and the source UAT instrument were preserved. The completed copy includes verified binary marks, remarks and numeric tallies. Evaluator and approval fields are blank. [Completed v6 UAT copy](USM_Hospital_UAT_v6_QA_Baseline.docx) · [Regression plan](REGRESSION_TEST_PLAN.md)
