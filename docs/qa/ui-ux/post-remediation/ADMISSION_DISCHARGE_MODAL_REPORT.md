# Admission Discharge Modal Remediation

## Issue

The Admission dashboard used a browser-native `confirm()` prompt for discharge. Although it prevented accidental submission, it did not provide a consistent in-application confirmation experience or a styled, accessible dialog presentation.

## Resolution

- Replaced the native prompt with the existing Alpine modal pattern.
- Added explicit `Cancel` and `Confirm discharge` actions.
- Included the patient ID and bed location in the confirmation copy.
- Added `role="alertdialog"`, labelled title/description, Escape handling, focus behavior, and responsive stacked actions.
- Preserved the existing POST route and discharge transaction.

## Verification

- Feature test: admission dashboard renders the modal and no longer renders the native `confirm()` handler.
- Admission workflow suite: 16 passed, 101 assertions.
- Full suite: pending final run.
- Desktop screenshot: `../evidence/admission-discharge-modal-desktop.png`.
- Mobile screenshot: `../evidence/admission-discharge-modal-390x844.png`.
- Live accessibility snapshot exposes `alertdialog "Confirm patient discharge"`, `Cancel`, and `Confirm discharge`.
- Browser console: no application errors or warnings.

## Post-remediation issue

| ID | Role | Component | Severity | Status |
|---|---|---|---|---|
| UX-002 | Admission Staff | Admission dashboard discharge action | MEDIUM | FIXED |

