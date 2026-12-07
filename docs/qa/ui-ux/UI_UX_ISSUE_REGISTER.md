# UI/UX Issue Register

No new CRITICAL, HIGH, or MEDIUM UI defect is confirmed by the evidence reviewed in this audit pass.

| ID | Role | Page/component | Category | Severity | Viewport | Reproduction/evidence | Expected | Actual | Status |
|---|---|---|---|---|---|---|---|---|---|
| A11Y-001 | Guest | Home chatbot send control | Accessibility | MEDIUM | Desktop snapshot | Public Playwright snapshot shows the send button with no accessible name in the accessibility tree. | An icon-only control has an accessible name such as “Send message”. | Button is exposed without a name in the captured snapshot. | CONFIRMED; remediation review |
| UX-001 | Guest | Home chatbot | Usability | ENHANCEMENT | Desktop | Snapshot shows an icon-only send control; visual icon meaning is not independently verified for assistive technology. | Visible and programmatic label identify the action. | Visual affordance exists, but programmatic naming is not evident. | CONFIRMED accessibility overlap; remediation review |

These entries are intentionally limited. Existing functional defects from `docs/qa/DEFECT_REGISTER.md` and remediation records are not reclassified as UI defects without a fresh visual reproduction.

Post-remediation status: `A11Y-001` is FIXED. The chatbot send control now exposes the accessible name `Send message`; verification is recorded in `post-remediation/`.

