# Mobile validation

The USM mobile application could not be identified in the supplied checkout. It contains Laravel and web assets, with no Android, Flutter or React Native project or separate mobile API routes. The machine has Flutter, Android SDK and adb. No physical device or running emulator was listed. The locally located Flutter workspace and configured Android virtual device were for Campus Facility Maintenance and Service Request Management, which uses a separate Django API. That app was excluded from the UAT assessment.

The actual mobile feature-to-UAT mapping awaits the USM app source or installable build, its release identity, supported roles and a QA service endpoint. The following checks are supplementary and did not enter the 36-scenario tally.

| Mobile check | Applies if the client supports | Candidate official references | Result |
| --- | --- | --- | --- |
| MOB-01 Sign-in, role routing, sign-out and inactive account | Native or embedded staff/patient authentication | UAT-01, 02, 07, 16, 21, 28, 31 | Blocked |
| MOB-02 Admission, wards, handoff and chart | Staff wards and inpatient features | UAT-03 to 06, 08 to 12 | Blocked |
| MOB-03 Prescriptions, pharmacy and medication record | Patient record access or Nurse/Pharmacist workflow | UAT-13 to 19 | Blocked |
| MOB-04 Stock, alerts and staff reports | Staff inventory or administrative functions | UAT-20 to 27, 29 to 33 | Blocked |
| MOB-05 Public catalogue and guest chat | Public catalogue or health assistant | UAT-34 to 36 | Blocked |
| MOB-06 Service interruption, app restart and supported print/share flow | Offline error handling, persistence, or native report delivery | Supplementary | Blocked |

For the mobile run, record the artifact version, test device/API level, staging endpoint and authenticated role. Verify responses and persistence against the same synthetic fixture, then link native evidence separately.
