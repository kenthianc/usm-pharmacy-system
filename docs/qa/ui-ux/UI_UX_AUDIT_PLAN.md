# UI/UX Audit Plan

## Scope

Visual and interaction QA of the Laravel Blade/Tailwind application and the separately referenced mobile application. The audit preserves business logic, schemas, routes, authentication, and validated UAT results.

## Method

- Inspect routes, Blade views, shared components, package versions, prior QA/UAT evidence, and seeded demo accounts.
- Execute reachable public and authenticated workflows in a real browser where the local test listener permits it.
- Capture genuine screenshots and browser logs under `docs/qa/ui-ux/evidence/` or reference prior evidence under `docs/qa/evidence/`.
- Test representative desktop and mobile widths; record unsupported or unavailable environments as `BLOCKED` or `NOT TESTED`.
- Report only reproducible defects as confirmed issues; label design preferences and hypotheses separately.

## Exit criteria

Every discoverable page has a disposition, every issue has a unique ID and severity, and mobile/native/provider checks are explicitly bounded by available evidence.

