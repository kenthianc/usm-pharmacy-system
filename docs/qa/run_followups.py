"""Collect targeted readback and negative-path evidence after the baseline."""

from hashlib import sha256
from io import BytesIO
import json

from pypdf import PdfReader

from run_http import CASES, EVIDENCE, HTTP, admission, batch, identity, medicine, note, patient, row, rows


def pdf_text(document):
    return "\n".join(page.extract_text() for page in PdfReader(BytesIO(document)).pages)


def main():
    admission_staff, nurse, pharmacy, stock, admin = (HTTP() for _ in range(5))
    for session, role in zip([admission_staff, nurse, pharmacy, stock, admin],
                             ["admission", "nurse", "pharmacist", "stock", "admin"], strict=True):
        session.login(*identity(role))

    juan = patient("USM-2024-00142")
    admission_staff.request(f"/admission/admit/{juan['id']}")
    note("03.already_admitted_http", admission_staff.status == 200,
         {"http": admission_staff.status, "path": admission_staff.path})
    isolation = admission(patient("QA-EMPLOYEE")["id"])
    if isolation:
        ward = row("select ward_type,occupancy_status from beds join wards on beds.ward_id=wards.id where beds.id=?",
                   isolation["bed_id"])
        note("06.infectious_assignment", ward.get("ward_type") == "isolation",
             {"clinical_classification": isolation["respiratory_status"], "assigned_ward": ward,
              "endorsement": row("select acknowledgment_status,nurse_station from patient_endorsements where admission_id=?",
                                 isolation["id"])})

    duplicates = rows("select prescription_id,count(*) transactions,sum(total_amount) billing_total from pos_transactions "
                      "where prescription_id is not null group by prescription_id having count(*)>1")
    for duplicate in duplicates:
        lines = rows("select batch_id,quantity,reference_type,reference_id from stock_movements where "
                     "reference_type='inpatient_dispensation' and reference_id=? order by id", duplicate["prescription_id"])
        note("18.duplicate_readback", False, {**duplicate, "dispense_movements": lines})

    def stock_state():
        return {"transactions": row("select count(*) n from pos_transactions")["n"],
                "movements": row("select count(*) n from stock_movements")["n"],
                "pcm_available_batch": batch("BATCH-PCM-2026A")["quantity_remaining"]}

    pharmacy.request("/pos")
    before = stock_state()
    failure = pharmacy.request("/pos/otc", {
        "payment_method": "cash", "items": [
            {"medicine_id": medicine("PAR-500-TAB")["id"], "quantity": 1},
            {"medicine_id": medicine("AMX-500-CAP")["id"], "quantity": 9},
        ],
    }, api=True)
    after = stock_state()
    note("19.partial_sale_rollback", pharmacy.status == 422 and before == after,
         {"http": pharmacy.status, "response": failure, "before": before, "after": after})

    amx = medicine("AMX-500-CAP")
    nurse.request("/prescriptions/create")
    nurse.request("/prescriptions", {
        "patient_id": juan["id"], "doctor_name": "QA Prescriber", "order_type": "inpatient",
        "admission_id": admission(juan["id"])["id"], "room_bed_number": "ER-Bay 1 Bed 01",
        "items[0][medicine_id]": amx["id"], "items[0][quantity]": 8,
        "items[0][dosage_instructions]": "QA placeholder",
    })
    prescription = row("select id,status from prescriptions where patient_id=? order by id desc limit 1", juan["id"])
    if prescription.get("status") == "pending":
        source = batch("BATCH-AMX-2026A")
        stock.request(f"/inventory/medicines/{amx['id']}")
        stock.request(f"/inventory/batches/{source['id']}/adjust", {"new_quantity": 7, "reason": "QA route boundary"})
        nurse.request(f"/prescriptions/{prescription['id']}")
        html = nurse.request(f"/prescriptions/{prescription['id']}/route", {})
        status = row("select status from prescriptions where id=?", prescription["id"])["status"]
        note("13.stock_recheck_at_route", status == "pending", {
            "status": status, "warning_rendered": "Insufficient stock" in html,
            "available_after_reconciliation": batch("BATCH-AMX-2026A")["quantity_remaining"],
        })

    snapshot = {}
    for lead in [3, 7, 14]:
        telemetry = stock.request(f"/inventory/risk-engine?lead_time={lead}", api=True)
        snapshot[str(lead)] = {
            "lead_days": telemetry.get("telemetry", {}).get("lead_time_days"),
            "azithromycin": next((item for item in telemetry.get("stockout_insights", [])
                                  if item["code"] == "AZI-500-TAB"), None),
            "high_stockout": telemetry.get("telemetry", {}).get("high_stockout_count"),
            "financial_risk": telemetry.get("telemetry", {}).get("total_financial_loss_at_risk"),
        }
    note("26.lead_and_restock_readback", all(snapshot[str(lead)]["lead_days"] == lead for lead in [3, 7, 14]),
         snapshot)
    expected_loss = round(149 * 28 * 0.7, 2)
    html = stock.request("/inventory/movements?search=QA+damaged+batch")
    note("25.disposal_loss", "2,920.40" in html, {
        "expected_loss_from_fixture_cost": expected_loss,
        "visible_value": "2,920.40" in html,
        "visible_price_label": "Financial Loss" in html,
    })

    reports = {}
    for query in ["search=Paracetamol", "search=qa-no-matching-item"]:
        pdf = stock.request("/inventory/export-pdf?" + query)
        report = pdf_text(pdf)
        reports[query] = {
            "text_sha256": sha256(report.encode()).hexdigest(),
            "shows_unrelated_amoxicillin": "Amoxicillin" in report,
            "shows_paracetamol": "Paracetamol" in report,
        }
    note("27.pdf_content_filter", len({data["text_sha256"] for data in reports.values()}) > 1, reports)

    for action in ["user_created", "user_updated", "user_status_toggled", "deactivated_login_attempt"]:
        records = rows("select action,metadata from audit_logs where action=? order by id desc limit 1", action)
        note("29" if action == "user_created" else "30" if action == "user_updated" else "31",
             bool(records), records)
    html = admin.request("/admin/audit-logs?action=user_updated")
    note("33.action_filter", "QA Edited Staff" in html and "Created new staff account: QA Temporary Staff" not in html,
         {"edited_staff_visible": "QA Edited Staff" in html,
          "nonmatching_create_action_visible": "Created new staff account: QA Temporary Staff" in html})
    (EVIDENCE / "followups.json").write_text(json.dumps(CASES, ensure_ascii=False, indent=2), encoding="utf-8")


if __name__ == "__main__":
    main()
