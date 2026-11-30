# Architectural Decision Records (ADR)

Key technical, clinical, and methodological decisions made during the development of the **USM Hospital Pharmacy Management & Dual-Risk Inventory Prediction System**.

---

## ADR-001: Modular Monolith with Service Layer Isolation
- **Status:** Accepted
- **Context:** The application handles clinical triage, FEFO dispensing, multi-batch inventory, and predictive analytics across 5 distinct user roles.
- **Decision:** Keep HTTP controllers thin and encapsulate domain logic inside dedicated service classes (`DispensingService`, `InventoryService`, `RiskPredictionService`).
- **Consequence:** Business rules are reusable across web controllers, Artisan console commands (`pharmacy:predict-risk`), and Pest feature tests.

## ADR-002: Pessimistic Row-Level Locking (`lockForUpdate`) for FEFO Dispensing
- **Status:** Accepted
- **Context:** Concurrent POS checkout or simultaneous nurse/pharmacist actions on the same `StockBatch` can cause negative stock or race conditions.
- **Decision:** Wrap all dispensing, adjustment, and disposal mutations inside `DB::transaction()` with `StockBatch::lockForUpdate()`, sorting active unexpired batches by `expiry_date ASC`.
- **Consequence:** Guarantees atomic stock decrements and consistent `stock_movements` audit trails.

## ADR-003: Hybrid AI + Deterministic Local Fallback for Virtual Health Assistant
- **Status:** Accepted
- **Context:** Relying solely on an external LLM API (`ChatbotController::queryGemini`) introduces latency, quota limits, and potential hallucination of non-formulary drugs.
- **Decision:** Use Gemini API when configured (`services.gemini.api_key`) with strict live formulary JSON context, backed by a deterministic local engine in `ChatbotController::buildLocalResponse()` and `resources/views/welcome.blade.php`.
- **Consequence:** Zero downtime during offline/sandboxed demos while keeping responses grounded in live `medicines` inventory.

## ADR-004: Tailwind CSS v3 Standardization
- **Status:** Accepted (2026-11-30)
- **Context:** The project is configured for Tailwind CSS v3 (`postcss.config.js`, `tailwind.config.js`, `@tailwind` directives in `resources/css/app.css`). An unused `@tailwindcss/vite: ^4.0.0` entry in `package.json` risked hoisting Tailwind v4 and triggering PostCSS plugin errors.
- **Decision:** Remove `@tailwindcss/vite` from `package.json` and standardize strictly on `tailwindcss@^3.1.0` (`3.4.19` installed) with PostCSS.

## ADR-005: Pure UAT Evaluation Instrument (Replacing Likert Surveys)
- **Status:** Accepted (2026-10-15, per `docs/REVISED_PAPER_SECTIONS.md`)
- **Context:** Evaluating a clinical/hospital workflow system via subjective 1–5 Likert scales triggers psychometric validation requirements (Cronbach's $\alpha$, external validators).
- **Decision:** Adopt an ISTQB-aligned User Acceptance Testing (UAT) Task Sheet scored strictly as **Pass/Fail** and **Task Acceptance Rate ($TAR\%$)** in a synthetic staging environment (RA 10173 compliant).
