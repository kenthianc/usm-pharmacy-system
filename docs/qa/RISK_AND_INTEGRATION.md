# Risk and integration validation

## Stockout model comparison

The [revised paper](../REVISED_PAPER_SECTIONS.md) specifies a 30-day moving rate, usable stock divided by rate for DOH, safety stock of 1.65 × daily standard deviation × square root of lead time, and reorder point of lead demand plus safety stock. If DOH is within lead time, the paper classifies the item as High. The paper specifies a No Recent Usage state for the zero-consumption boundary. The workbook or specification did not settle population versus sample standard deviation. The expected ROP below uses population standard deviation over all 30 daily buckets, including zero-use days. Mefenamic Acid's High classification follows from the lead horizon with either variance convention.

The expected values were derived independently from the original synthetic database movements using Python and SQLite. The actual pre-run measures were read from the live risk JSON and the actual recalculated fields from the database.

| Medicine | Initial usable stock | Hub showcase CR before recalc | Outbound units / 30 days | Independent CR | Independent DOH | Paper ROP at 7 days | Paper tier | Actual persisted CR and tier |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | --- | --- |
| AZI-500-TAB | 0 | 12.0 | 50 | 1.6667 | 0.00 | 30.27 | High | 1.6667, High |
| AMX-500-CAP | 8 | 8.2 | 292 | 9.7333 | 0.82 | 176.46 | High | 9.7333, High |
| MEF-500-CAP | 35 | 4.5 | 215 | 7.1667 | 4.88 | 129.96 | High | 7.1667, Moderate |
| AMX-CLV-625 | 150 | 1.0 | 50 | 1.6667 | 90.00 | 30.27 | Low | 1.6667, Low |

The static reorder levels for these items were 20, 30, 30 and 30. The initial dashboard showed Mefenamic Acid ROP 61.5 using its 4.5/day showcase input. After recalculation with 7.1667/day it persisted score 56.34 and Moderate. The source uses unfilled percentage against lead demand and static reorder level, with score thresholds for classification. This is the observed discrepancy behind BUG-012. [Initial hub](evidence/risk-insights.json) · [Recalculated comparison](evidence/http-baseline.json)

## Batch expiry and financial exposure

The paper uses earlier eligible FEFO lot quantity plus current lot quantity divided by daily demand and days to expiry. Loss quantity is the remaining units that cannot be sold before expiry, capped at the lot balance. For initial BATCH-AMXCLV-2026A, DTE was 10, earlier eligible stock was 0, and the showcase CR was 1.0. Independent projected depletion was 150 days and the ratio was 15.0. Forecast loss was 140 units at unit cost 28.00 × 0.70 = 19.60, yielding 2,744.00. All those showcase values matched the live hub. Using movement-derived CR 1.6667 instead gives about 90 days, ratio 9.0 and approximately 133.33 at-risk units. This latter comparison distinguishes the two fixture inputs. The projected exposure and actual 149-unit disposal loss are different measures. [Initial batch JSON](evidence/risk-insights.json) · [Disposal comparison](evidence/cross-module.json)

The isolated QA medicine with no outbound movements persisted CR 0 and a High stockout tier with zero stock, without a divide-by-zero error. The original seed had no past-expired batch. The targeted Pest run exercises expired-batch rejection, FEFO-aware expiry value, score clamp, zero rates and command persistence on its own fixtures. [Zero-rate readback](evidence/cross-module.json) · [Targeted Pest run](evidence/pest-targeted.txt)

Changing lead-time inputs to 3, 7 and 14 days propagated to the live hub, with changing High counts. Manual recalculation succeeded and persisted updated scores. The isolated MySQL command processed 9 medicines and 13 batches. Artisan listed the midnight schedule. A resident scheduler execution at midnight was unverified. [Lead-time evidence](evidence/followups.json) · [MySQL command](evidence/mysql-risk-command.txt) · [Schedule](evidence/schedule.txt)

## Linked workflows and transaction integrity

| Check | Observed result | Evidence |
| --- | --- | --- |
| Admission → Nurse → Rx → Pharmacy → medication record | New admission occupied ER-Bay 1 Bed 02, delivered a pending endorsement, and the Nurse acknowledged it with identity and time. The Nurse routed a new order, Pharmacy prepared and dispensed it into hospital billing, and the medication summary showed the batch and price. Duplicate submission added a second set of financial and stock records. | [Baseline](evidence/http-baseline.json) · [Readback](evidence/followups.json) · [Medication print](evidence/nurse-medication-summary.pdf) |
| Supplier delivery → Inventory → FEFO → movement → risk | Pending REQ-2026-0041 posted 140 units into PEND-AZI-2026B. A subsequent POS sale selected that lot, left 139 and wrote one outbound movement. Recalculation recorded 1.7 units/day and Low stockout. | [Baseline](evidence/http-baseline.json) · [Cross-module](evidence/cross-module.json) |
| Two simultaneous six-unit OTC requests against eight units | Independent MySQL HTTP listeners received the two submissions. One sale succeeded, one returned insufficient stock, and two units remained. | [InnoDB evidence](evidence/mysql-concurrency.json) |
| Concurrent and sequential retry on the same prepared prescription | The simultaneous run committed one set of movements and billing. One caller received an InnoDB deadlock and internal database details. A later retry on the same prescription then committed a second billing transaction. Two SQLite cases also showed duplication during sequential retries. | [InnoDB evidence](evidence/mysql-concurrency.json) · [SQLite readback](evidence/followups.json) |
| Partial transaction failure | A two-line OTC sale with insufficient second-line stock returned 422. Transactions, movements and the earlier eligible batch quantity were unchanged. | [Rollback readback](evidence/followups.json) |
| Role and audit integrity | Admission/Nurse access checks returned 403 for restricted workspaces after exact credential provisioning. Admin lifecycle audit and blocked inactive login were verified. Pharmacist could read risk data and its recalculation action was refused. | [Exact roles](evidence/documented-accounts.json) · [Audit and stock](evidence/followups.json) · [Pharmacist check](evidence/http-baseline.json) |

Review of PatientPortalController found the single-prescription lookup scoped to the signed-in patient's prescription relationship. Staff prescription policies enforce roles. The UAT instrument did not define a per-ward or per-station permission matrix for staff records. Complete runtime proof of patient ownership, staff record scope and revocation of an already-active session remain separate verification items.
