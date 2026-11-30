# Roadmap

Phased execution plan aligning the codebase, evaluation artifacts, and capstone manuscript with `docs/REVISED_PAPER_SECTIONS.md`.

---

## Phase 1: Chatbot & Storefront Safeguard Alignment (Immediate)
- [ ] Update `MAX_GUEST_MSGS` from `50` to `15` in `resources/views/welcome.blade.php` with live remaining-query counter (`X/15 messages left`).
- [ ] Add dedicated priority **Clinical Red-Flag & Emergency Screening** (`chest pain`, `difficulty breathing`, `severe bleeding`, `loss of consciousness`, `seizure`) in `welcome.blade.php` and `ChatbotController.php` returning an immediate emergency warning badge and clinic contacts.
- [ ] Automatically append the mandatory statutory non-medical disclaimer to all OTC medicine responses.
- [ ] Add Pest feature tests in `tests/Feature/StorefrontTest.php` verifying red-flag bypass and rate-limit behavior.

## Phase 2: Dual-Risk Engine Mathematical Alignment (Sprint 5 Verification)
- [x] Enhance `RiskPredictionService` to compute FEFO queue-aware depletion ($D_b = \frac{Q_{prior} + Q_b}{DUR}$) from usable, earlier-expiring batches.
- [x] Align $ER_b = D_b / E_b$, Unsold Units at Risk ($Q_{risk}$), and purchase-cost Value at Risk ($VaR$) formulas with Part 2 of `docs/REVISED_PAPER_SECTIONS.md`.
- [ ] Support dynamic Safety Stock ($SS = Z \times \sigma_d \times \sqrt{L}$, $Z = 1.65$) alongside configured `reorder_level`.
- [x] Add a deterministic Pest feature benchmark verifying FEFO queue accumulation and expiry-risk outputs in `tests/Feature/DualRiskPredictionEngineTest.php`.
- [ ] Validate the engine against the broader manual spreadsheet benchmark datasets.

## Phase 3: UAT Execution & Staging Preparation
- [ ] Reset staging database with strictly synthetic records (`php artisan migrate:fresh --seed`) for RA 10173 compliance.
- [ ] Administer the ISTQB-aligned UAT Task Sheets (`docs/TESTING.md`) across all 5 stakeholder groups ($N = 17\text{–}24$).
- [ ] Log Round 1 defects in the Defect Resolution Matrix, remediate in code, and re-verify until $TAR = 100\%$.

## Phase 4: Manuscript & Defense Deck Finalization
- [ ] Transfer revised Part 1–3 sections into `FINAL_PAPER_OUTLINE.docx` and purge all Likert-scale / Cronbach's $\alpha$ references.
- [ ] Build the defense slide deck using the blueprint in Part 4 of `docs/REVISED_PAPER_SECTIONS.md`.

## Post-Capstone (Future Release)
- [ ] Expose Laravel Sanctum REST API endpoints for external hospital/clinic integrations.
