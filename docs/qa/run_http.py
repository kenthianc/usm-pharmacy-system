"""Execute QA checks against the locally served disposable seeded fixture."""

from datetime import date, timedelta
from decimal import Decimal, ROUND_HALF_UP
from html import unescape
from http.cookiejar import CookieJar
import json
import os
from pathlib import Path
import re
import sqlite3
import statistics
from urllib.error import HTTPError
from urllib.parse import urlencode, urlparse
from urllib.request import HTTPCookieProcessor, Request, build_opener
from zipfile import ZipFile
import xml.etree.ElementTree as ET


ROOT = Path(__file__).resolve().parent
EVIDENCE = ROOT / "evidence"
BASE = "http://127.0.0.1:8876"
QA = Path(os.environ["TEMP"]) / "usm-uat-20261207"
DB = sqlite3.connect((QA / "runtime.sqlite").as_uri() + "?mode=ro", uri=True)
DB.row_factory = sqlite3.Row
CASES = {}
RUN_ID = os.environ.get("USM_QA_RUN_ID", "baseline")


def row(query, *params):
    found = DB.execute(query, params).fetchone()
    return dict(found) if found else {}


def rows(query, *params):
    return [dict(item) for item in DB.execute(query, params)]


def note(check, passed, actual):
    CASES.setdefault(check.split(".")[0], []).append(
        {"check": check, "matched": bool(passed), "actual": actual}
    )


class HTTP:
    def __init__(self, base=BASE):
        if base not in {BASE, "http://127.0.0.1:8877", "http://127.0.0.1:8878"}:
            raise ValueError("QA requests require a dedicated loopback listener")
        self.base = base
        self.client = build_opener(HTTPCookieProcessor(CookieJar()))
        self.token = ""

    def request(self, path, data=None, api=False, method=None):
        headers = {"Accept": "application/json" if api else "text/html"}
        body = None
        if data is not None:
            headers["X-CSRF-TOKEN"] = self.token
            headers["Referer"] = self.last_url
            headers["Content-Type"] = "application/json" if api else "application/x-www-form-urlencoded"
            body = (json.dumps(data) if api else urlencode(data)).encode()
        request = Request(self.base + path, body, headers, method=method)
        try:
            response = self.client.open(request, timeout=60)
        except HTTPError as error:
            response = error
        with response:
            self.last_url = response.url
            self.path = urlparse(response.url).path
            self.status = response.status
            self.headers = response.headers
            binary = response.read()
        if binary.startswith(b"%PDF-"):
            return binary
        content = binary.decode("utf-8", errors="replace")
        token = re.search(r'name="csrf-token"\s+content="([^"]+)"|name="_token"\s+value="([^"]+)"', content)
        if token:
            self.token = next(value for value in token.groups() if value)
        return json.loads(content) if api and content.startswith("{") else unescape(content)

    def login(self, email, password):
        self.request("/login")
        return self.request("/login", {"email": email, "password": password})


def doc_credentials():
    path = ROOT.parent / "USM_Hospital_UAT_Scenario_PassFail_Format-v6.docx"
    with ZipFile(path) as doc:
        tree = ET.fromstring(doc.read("word/document.xml"))
    ns = {"w": "http://schemas.openxmlformats.org/wordprocessingml/2006/main"}
    for paragraph in tree.findall(".//w:p", ns):
        text = "".join(item.text or "" for item in paragraph.findall(".//w:t", ns))
        if text.startswith("Test Credentials:"):
            yield re.search(r"([\w.@-]+) / ([\w-]+)", text).groups()


def identity(role):
    values = os.environ.get("USM_QA_DEMO_" + role.upper(), "").split("|", 1)
    if len(values) != 2:
        raise RuntimeError(f"Set USM_QA_DEMO_{role.upper()} to the seeded demo email and password separated by |")
    return values


def login_cases():
    for (case, target), (email, password) in zip(
        [("01", "/admission"), ("07", "/nurse/dashboard"), ("16", "/pos"),
         ("21", "/inventory"), ("28", "/admin")], doc_credentials(), strict=True
    ):
        browser = HTTP()
        exists = bool(row("select id from users where email=?", email))
        body = browser.login(email, password)
        note(case + ".documented_login", browser.path == target,
             {"account_exists": exists, "landed": browser.path, "clear_error": "credentials do not match" in body})

    sessions = {}
    for role, case, target in [
        ("admission", "01", "/admission"), ("nurse", "07", "/nurse/dashboard"),
        ("pharmacist", "16", "/pos"), ("stock", "21", "/inventory"), ("admin", "28", "/admin")
    ]:
        browser = sessions[role] = HTTP()
        email, password = identity(role)
        user = row("select id,name from users where email=?", email)
        browser.login(email, password)
        audit = rows("select action from audit_logs where user_id=? order by id desc limit 3", user["id"])
        note(case + ".alternate_login", browser.path == target and browser.status == 200,
             {"landed": browser.path, "http": browser.status, "audit_actions": audit})
        if role == "admission":
            failure = HTTP()
            body = failure.login(email, "invalid-fixture-password")
            note("01.wrong_password", failure.path == "/login" and "credentials do not match" in body,
                 {"http": failure.status, "landed": failure.path, "clear_notice": "credentials do not match" in body})
        if role in ("admission", "nurse"):
            access_case = "02" if role == "admission" else "07"
            for path in ["/admin/users", "/inventory"]:
                browser.request(path)
                note(access_case + ".restricted_" + path.replace("/", "_"), browser.status == 403, browser.status)
    return sessions


def patient(code):
    return row("select * from patients where id_number=?", code)


def admission(patient_id):
    return row("select * from admissions where patient_id=? order by id desc limit 1", patient_id)


def bed(number):
    return row("select * from beds where bed_number=?", number)


def medicine(code):
    return row("select * from medicines where code=?", code)


def batch(number):
    return row("select * from stock_batches where batch_no=?", number)


def movements(batch_id, kind):
    return rows("select quantity,notes,reference_id from stock_movements where batch_id=? and type=? order by id desc",
                batch_id, kind)


def ward_snapshot(ad, nurse):
    for key, url in [("all", "/admission/beds"), ("maintenance", "/admission/beds?status=maintenance"),
                     ("emergency", "/admission/beds?ward_type=emergency")]:
        html = ad.request(url)
        seen = {label: label.lower() in html.lower() for label in
                ["Available", "Occupied", "Maintenance", "Bed 06", "Juan Dela Cruz", "Physician", "Nasal Cannula"]}
        note("05." + key, ad.status == 200 and seen["Bed 06"], seen)
    for path in ["/nurse/dashboard", "/nurse/inpatients", "/admission/beds"]:
        html = nurse.request(path)
        seen = {label: label.lower() in html.lower() for label in
                ["Available", "Occupied", "Maintenance", "Juan Dela Cruz", "Physician", "Nasal Cannula"]}
        note("08." + path.replace("/", "_"), nurse.status == 200, {"status": nurse.status, "labels": seen})


def admission_cases(ad, nurse):
    ward_snapshot(ad, nurse)
    juan = patient("USM-2024-00142")
    ad.request("/admission/patients")
    required = ad.request("/admission/patients", {}, api=True)
    note("03.required", ad.status == 422, required)
    no_id = ad.request("/admission/patients", {"name": "QA Generated ID", "patient_type": "student"}, api=True)
    note("03.generated_patient_id", ad.status != 422, no_id)
    duplicate = ad.request("/admission/patients",
                           {"name": "QA Duplicate", "patient_type": "student", "id_number": juan["id_number"]}, api=True)
    note("03.duplicate", ad.status == 422 and "id_number" in duplicate.get("errors", {}), duplicate)
    html = ad.request(f"/admission/admit/{juan['id']}")
    note("03.already_admitted", ad.path == "/admission" and "already actively admitted" in html, ad.path)
    for kind in ("student", "employee", "resident"):
        code = "QA-" + kind.upper()
        ad.request("/admission/patients", {"name": "QA Synthetic " + kind, "patient_type": kind,
                   "id_number": code, "allergies": "QA allergy fixture"})
        note("03.classification_" + kind, patient(code).get("patient_type") == kind,
             {"code": code, "saved_classification": patient(code).get("patient_type")})
    person = patient("QA-STUDENT")
    html = ad.request(f"/admission/admit/{person['id']}")
    flags = ["Non-Respiratory", "Infectious Respiratory", "allerg"]
    note("04.intake_options", all(flag.lower() in html.lower() for flag in flags),
         {flag: flag.lower() in html.lower() for flag in flags})
    intake = {"patient_id": person["id"], "bed_id": bed("Bed 02")["id"],
              "patient_classification": "Inpatient", "respiratory_status": "Non-Respiratory Case",
              "chief_complaint": "QA synthetic intake", "bp": "118/75", "temp": "36.7", "pulse": "72",
              "rr": "18", "spo2": "99", "endorsement_notes": "QA synthetic handoff"}
    ad.request("/admission/admit", intake)
    saved = admission(person["id"])
    note("04.saved_baseline", bool(saved) and json.loads(saved["baseline_vitals"])["bp"] == "118/75"
         and saved["respiratory_status"] == intake["respiratory_status"] and
         saved["chief_complaint"] == intake["chief_complaint"] and person["allergies"] == "QA allergy fixture",
         {key: saved.get(key) for key in ["baseline_vitals", "respiratory_status", "chief_complaint"]})
    handoff = row("select * from patient_endorsements where admission_id=?", saved["id"])
    html = nurse.request("/nurse/endorsements")
    note("06.handoff", bed("Bed 02")["occupancy_status"] == "occupied" and
         handoff.get("acknowledgment_status") == "pending" and "QA synthetic handoff" in html,
         {"bed": bed("Bed 02")["occupancy_status"], "station": handoff.get("nurse_station"),
          "status": handoff.get("acknowledgment_status"), "nurse_queue": "QA synthetic handoff" in html})
    return juan, saved, handoff


def nurse_cases(nurse, pharmacy, juan, workflow, workflow_handoff):
    seeded = admission(juan["id"])
    handoff = row("select * from patient_endorsements where admission_id=?", seeded["id"])
    for suffix, item in [("seeded", handoff), ("new_admission", workflow_handoff)]:
        nurse.request("/nurse/endorsements")
        nurse.request(f"/nurse/endorsements/{item['id']}/acknowledge", {})
        saved = row("select acknowledgment_status,receiving_nurse_id,acknowledged_at from patient_endorsements where id=?", item["id"])
        note("09." + suffix, item["acknowledgment_status"] == "pending" and
             saved["acknowledgment_status"] == "acknowledged" and
             bool(saved["receiving_nurse_id"] and saved["acknowledged_at"]),
             {"before": item["acknowledgment_status"], **saved})
    chart = f"/nurse/chart/{seeded['id']}"
    nurse.request(chart)
    nurse.request(chart + "/vitals", {"clinical_note": "QA chart note", "bp": "118/75"})
    updated = patient(juan["id_number"])["medical_notes"]
    note("10.persisted_note", bool(re.search(r"\[\d{4}-\d{2}-\d{2} \d\d:\d\d by Nurse .+?\]: QA chart note", updated)),
         {"note_with_attribution": updated.splitlines()[-1]})
    carlo = admission(patient("USM-2025-01055")["id"])
    target = bed("Bed 03")
    nurse.request(f"/nurse/chart/{carlo['id']}")
    nurse.request(f"/nurse/chart/{carlo['id']}/transfer",
                  {"new_bed_id": target["id"], "transfer_reason": "QA transfer"})
    previous = row("select occupancy_status from beds where id=?", carlo["bed_id"])
    current = admission(carlo["patient_id"])
    html = nurse.request(f"/nurse/chart/{carlo['id']}")
    note("11.transfer", previous.get("occupancy_status") == "available" and bed("Bed 03")["occupancy_status"] == "occupied"
         and current["bed_id"] == target["id"] and "QA transfer" in html,
         {"prior": previous, "target": bed("Bed 03")["occupancy_status"], "chart_has_reason": "QA transfer" in html})
    nurse.request(f"/nurse/chart/{carlo['id']}/discharge", {"discharge_notes": "QA discharge"})
    current = admission(carlo["patient_id"])
    note("12.discharge", current["status"] == "discharged" and bool(current["discharge_date"])
         and bed("Bed 03")["occupancy_status"] == "available",
         {"status": current["status"], "date": current["discharge_date"], "bed": bed("Bed 03")["occupancy_status"]})

    rx = {"patient_id": workflow["patient_id"], "admission_id": workflow["id"],
          "doctor_name": "QA Prescriber", "order_type": "inpatient", "room_bed_number": "ER-Bay 1 Bed 02"}
    nurse.request("/prescriptions/create")
    for code, quantity in [("AZI-500-TAB", 1), ("AMX-500-CAP", 9)]:
        output = nurse.request("/prescriptions", {**rx, "items": [{"medicine_id": medicine(code)["id"],
                               "quantity": quantity, "dosage_instructions": "QA placeholder"}]}, api=True)
        note("13.shortage_" + code, nurse.status == 422 and "stock" in str(output).lower(), output)
    return_ids = []
    for label in ("routing", "cancellation"):
        nurse.request("/prescriptions/create")
        nurse.request("/prescriptions", {**rx, "items[0][medicine_id]": medicine("PAR-500-TAB")["id"],
                      "items[0][quantity]": 10, "items[0][dosage_instructions]": "QA placeholder"})
        item = row("select id,status from prescriptions where patient_id=? order by id desc limit 1", workflow["patient_id"])
        note("13.pending_" + label, item.get("status") == "pending", item)
        if item:
            return_ids.append(item["id"])
    if len(return_ids) == 2:
        routed, cancelled = return_ids
        nurse.request(f"/prescriptions/{routed}/route", {})
        note("14.routed", row("select status from prescriptions where id=?", routed).get("status") == "routed",
             {"status": row("select status from prescriptions where id=?", routed).get("status"),
              "pharmacy_contains_patient": "QA Synthetic student" in pharmacy.request("/pos")})
        nurse.request(f"/prescriptions/{cancelled}", {"_method": "DELETE", "reason": "QA cancellation reason"})
        html = nurse.request(f"/prescriptions/{cancelled}")
        note("14.cancellation_reason", "QA cancellation reason" in html, {
             "status": row("select status from prescriptions where id=?", cancelled).get("status"),
             "reason_rendered": "QA cancellation reason" in html})
        return routed
    return None


def pharmacy_cases(pharmacy, nurse, juan, routed, workflow):
    rx = row("select id from prescriptions where patient_id=? and status='routed' order by id limit 1", juan["id"])["id"]
    pcm = medicine("PAR-500-TAB")
    early = batch("BATCH-PCM-2026A")
    html = pharmacy.request("/pos")
    note("17.queue_controls", all(label in html for label in ["Inpatient", "Outpatient", "All"]),
         {label: label in html for label in ["Inpatient", "Outpatient", "All", "Allergies", "nurseStation"]})
    html = pharmacy.request(f"/pos/{rx}")
    note("17.fefo_suggestion", early["batch_no"] in html,
         {label: label in html for label in [early["batch_no"], "BATCH-PCM-2026B"]})
    for order in filter(None, [rx, routed]):
        pharmacy.request(f"/pos/{order}")
        output = pharmacy.request(f"/pos/prescriptions/{order}/prepare", {}, api=True)
        note("17.prepare_" + str(order), row("select status from prescriptions where id=?", order).get("status") == "prepared", output)
        line_items = rows("select medicine_id,quantity from prescription_items where prescription_id=?", order)
        first_lots = {item["medicine_id"]: row("select * from stock_batches where medicine_id=? and status='received' "
                     "and quantity_remaining>0 and date(expiry_date)>=? order by expiry_date,id limit 1",
                     item["medicine_id"], date.today().isoformat()) for item in line_items}
        allocations = {item["medicine_id"]: {first_lots[item["medicine_id"]]["id"]: item["quantity"]} for item in line_items}
        data = {"payment_method": "hospital_bill", "allocations": allocations, "collected_by": "QA Ward Collector"}
        output = pharmacy.request(f"/pos/{order}", data, api=True)
        transaction = output.get("transaction", {})
        after = {item["medicine_id"]: row("select quantity_remaining from stock_batches where id=?",
                 first_lots[item["medicine_id"]]["id"])["quantity_remaining"] for item in line_items}
        deducted = all(first_lots[item["medicine_id"]]["quantity_remaining"] - after[item["medicine_id"]] == item["quantity"]
                       for item in line_items)
        logged = all(any(move["reference_id"] == transaction.get("raw_id") and move["quantity"] == item["quantity"]
                         for move in movements(first_lots[item["medicine_id"]]["id"], "out")) for item in line_items)
        order_saved = row("select status,billing_status,collected_by,admission_id from prescriptions where id=?", order)
        note("18.dispensed_" + str(order), deducted and logged and order_saved.get("status") == "dispensed"
             and order_saved.get("billing_status") == "billed_to_account", {
                 "deductions_match": deducted, "stock_movements_match": logged, "order": order_saved,
                 "method": transaction.get("method"), "http": pharmacy.status, "error": output.get("error")})
        before_count = row("select count(*) n from pos_transactions where prescription_id=?", order)["n"]
        retry = pharmacy.request(f"/pos/{order}", data, api=True)
        note("18.duplicate_" + str(order), pharmacy.status == 422 and
             row("select count(*) n from pos_transactions where prescription_id=?", order)["n"] == before_count,
             {"http": pharmacy.status, "message": retry.get("error"), "original_transactions": before_count})
    for case, chart_id in [("new_workflow", workflow["id"]), ("seeded", admission(patient("USM-2026-07777")["id"])["id"])]:
        html = nurse.request(f"/nurse/chart/{chart_id}")
        summary = nurse.request(f"/nurse/chart/{chart_id}/medication-summary")
        note("15." + case, nurse.status == 200 and "Patient Medication Summary" in summary,
             {"http": nurse.status, "chart_has_paracetamol": "Paracetamol" in html,
              "summary_has_batch": "BATCH-PCM-2026A" in summary,
              "summary_has_print_action": "window.print" in summary,
              "summary_has_unit_price": "Unit Price" in summary})

    def money(value):
        return Decimal(value).quantize(Decimal("0.01"), rounding=ROUND_HALF_UP)

    pharmacy.request("/pos")
    price = money(pcm["unit_price"]) * 10
    for discount in ("regular", "senior", "pwd", "student"):
        before = batch(early["batch_no"])["quantity_remaining"]
        data = {"payment_method": "cash", "discount_type": discount, "discount_id_number": "QA-TEST-ID",
                "cash_tendered": 100, "items": [{"medicine_id": pcm["id"], "quantity": 10}]}
        reply = pharmacy.request("/pos/otc", data, api=True)
        tx = reply.get("transaction", {})
        net_of_vat = money(price / Decimal("1.12")) if discount in ("senior", "pwd") else price
        rate = {"senior": "0.20", "pwd": "0.20", "student": "0.10", "regular": "0"}[discount]
        expected = net_of_vat - money(net_of_vat * Decimal(rate))
        deducted = before - batch(early["batch_no"])["quantity_remaining"]
        receipt = pharmacy.request(f"/pos/receipt/{tx['raw_id']}") if tx else ""
        logged = any(move["reference_id"] == tx.get("raw_id") and move["quantity"] == 10
                     for move in movements(early["id"], "out"))
        note("19." + discount, bool(tx) and money(str(tx["net_amount"])) == expected and
             deducted == 10 and logged and "window.print" in receipt,
             {"expected_net": str(expected), "actual_net": tx.get("net_amount"), "deducted": deducted,
              "movement": logged, "receipt_print_action": "window.print" in receipt,
              "expected_change_from_100": str(100 - expected), "response_has_change": "change" in tx,
              "error": reply.get("error")})
    html = pharmacy.request("/inventory/risk-engine")
    note("20.risk_view", pharmacy.status == 200, {"http": pharmacy.status,
         "visible_terms_in_html": [key for key in ["Stockout", "Expiry", "High", "Moderate", "Low", "DOH", "DTE"] if key in html]})
    pharmacy.request("/inventory/risk-engine/recalculate", {"lead_time": 7}, api=True)
    note("20.read_only", pharmacy.status == 403, pharmacy.status)


def stock_cases(stock):
    stock.request("/inventory")
    data = {"name": "QA Formulary Fixture", "generic_name": "QA fixture", "category": "Analgesic",
            "unit": "tablet", "unit_price": "6.50", "reorder_level": 5}
    stock.request("/inventory/medicines", data)
    new = row("select id,unit_price,reorder_level from medicines where name=?", data["name"])
    html = stock.request("/inventory?search=QA+Formulary")
    note("22.create", bool(new) and new["unit_price"] == 6.5 and data["name"] in html,
         {"record": new, "formulary_lists_it": data["name"] in html})
    delivery = row("select id,status from deliveries where reference_no=?", "REQ-2026-0041")
    stock.request("/inventory/movements")
    stock.request(f"/inventory/deliveries/{delivery['id']}/confirm", {})
    saved = row("select status,confirmed_at from deliveries where id=?", delivery["id"])
    received = batch("PEND-AZI-2026B")
    logged = movements(received.get("id"), "in")
    note("23.confirm", delivery["status"] == "pending" and received.get("status") == "received" and
         received.get("quantity_remaining") == 140 and bool(logged),
         {"delivery": saved, "batch_status": received.get("status"), "remaining": received.get("quantity_remaining"),
          "movements": logged})

    target = batch("BATCH-AMXCLV-2026A")
    stock.request(f"/inventory/medicines/{target['medicine_id']}")
    path = f"/inventory/batches/{target['id']}"
    invalid = stock.request(path + "/adjust", {"new_quantity": 149}, api=True)
    note("24.note_required", stock.status == 422, invalid)
    stock.request(path + "/adjust", {"new_quantity": 149, "reason": "QA count note"})
    saved = batch(target["batch_no"])
    adjusted = movements(target["id"], "adjustment")
    note("24.reconcile", saved["quantity_remaining"] == 149 and any("QA count note" in str(m["notes"]) for m in adjusted),
         {"remaining": saved["quantity_remaining"], "movements": adjusted})
    invalid = stock.request(path + "/dispose", {}, api=True)
    note("25.note_required", stock.status == 422, invalid)
    html = stock.request(path + "/dispose", {"reason": "QA damaged batch"})
    saved = batch(target["batch_no"])
    disposed = movements(target["id"], "disposal")
    note("25.disposal", saved["quantity_remaining"] == 0 and
         any("QA damaged batch" in str(m["notes"]) for m in disposed),
         {"remaining": saved["quantity_remaining"], "movements": disposed,
          "response_mentions_financial_loss": "financial loss" in html.lower()})
    pdf1 = stock.request("/inventory/export-pdf?search=Paracetamol")
    pdf2 = stock.request("/inventory/export-pdf?search=QA+nonexistent")
    if isinstance(pdf1, bytes):
        (EVIDENCE / "inventory-export.pdf").write_bytes(pdf1)
    note("27.pdf_filter", isinstance(pdf1, bytes) and isinstance(pdf2, bytes),
         {"pdf_for_matching_search": isinstance(pdf1, bytes), "pdf_for_empty_search": isinstance(pdf2, bytes),
          "bytes": [len(pdf1), len(pdf2)]})


def admin_cases(admin):
    test_password = os.environ["USM_QA_NEW_PASSWORD"]
    account = {"name": "QA Temporary Staff", "email": "qa.temporary@example.invalid", "role": "nurse",
               "password": test_password, "password_confirmation": test_password}
    admin.request("/admin/users")
    admin.request("/admin/users", account)
    user = row("select id,name,is_active from users where email=?", account["email"])
    role_query = "select roles.name from roles join model_has_roles on roles.id=role_id where model_id=?"
    always = "select action from audit_logs where description like ? order by id desc limit 5"
    logs = rows(always, "%" + account["email"] + "%")
    role = row(role_query, user.get("id"))
    note("29.account_created", role.get("name") == "nurse" and bool(logs), {"role": role, "audit_events": logs})
    for label, email in [("duplicate", account["email"]), ("invalid", "bad-address")]:
        output = admin.request("/admin/users", {**account, "email": email}, api=True)
        note("29." + label, admin.status == 422 and "email" in output.get("errors", {}), output)
    admin.request(f"/admin/users/{user['id']}", {"name": "QA Edited Staff", "email": account["email"],
                  "role": "pharmacist", "_method": "PUT"})
    role = row(role_query, user["id"])
    saved = row("select name from users where id=?", user["id"])
    logs = rows(always, "%" + account["email"] + "%")
    note("30.role_update", saved.get("name") == "QA Edited Staff" and role.get("name") == "pharmacist" and len(logs) >= 2,
         {"record": saved, "role": role, "audit_events": logs})
    admin.request(f"/admin/users/{user['id']}/toggle-status", {})
    saved = row("select is_active from users where id=?", user["id"])
    auth = HTTP()
    html = auth.login(account["email"], test_password)
    logs = rows(always, "%" + account["email"] + "%")
    note("31.deactivation", saved["is_active"] == 0 and auth.path == "/login" and len(logs) >= 3,
         {"is_active": saved["is_active"], "landed": auth.path, "inactive_notice": "deactivated" in html.lower(),
          "audit_events": logs})
    html = admin.request("/admin")
    risk = admin.request("/inventory/risk-engine")
    note("32.risk_summary", admin.status == 200 and "Stockout" in risk and "Expiry" in risk,
         {"dashboard_has_risk": "Risk" in html, "hub_http": admin.status,
          "stockout_in_hub": "Stockout" in risk, "expiry_in_hub": "Expiry" in risk})
    for path in ["/admin/wards", "/admin/settings", "/admin/reports", "/admin/audit-logs",
                 "/admin/audit-logs?search=QA+Edited", "/admin/audit-logs?start_date=2000-01-01&end_date=2000-01-01",
                 "/admin/audit-logs?role=nonexistent"]:
        html = admin.request(path)
        note("33." + path, admin.status == 200, {"http": admin.status,
             "edited_staff_visible": "QA Edited Staff" in html, "PDF_in_HTML": "PDF" in html,
             "print_action": "window.print" in html})


def risk_cases(stock):
    html = stock.request("/inventory/risk-engine")
    risk = stock.request("/inventory/risk-engine?lead_time=7", api=True)
    result = stock.request("/inventory/risk-engine/recalculate", {"lead_time": 7}, api=True)
    (EVIDENCE / "risk-insights.json").write_text(json.dumps(risk, ensure_ascii=False, indent=2), encoding="utf-8")
    note("26.recalculate", result.get("success") is True, {"result": result, "html_rendered": "Stockout" in html})
    today = date.today()
    for code in ["AZI-500-TAB", "AMX-500-CAP", "MEF-500-CAP", "AMX-CLV-625"]:
        med = medicine(code)
        usable = row("select coalesce(sum(quantity_remaining),0) qty from stock_batches where medicine_id=? "
                     "and status='received' and date(expiry_date)>=?", med["id"], today.isoformat())["qty"]
        daily = [row("select coalesce(sum(quantity),0) qty from stock_movements where medicine_id=? and type='out' "
                     "and date(created_at)=?", med["id"], (today-timedelta(days=days)).isoformat())["qty"]
                 for days in range(30)]
        cr = sum(daily) / 30
        lead = 7
        paper_rop = cr * lead + 1.65 * statistics.pstdev(daily) * lead ** 0.5
        paper_tier = ("high" if usable <= cr * lead else "moderate" if usable <= paper_rop else "low") if cr else None
        note("26.paper_" + code, paper_tier is None or paper_tier == med["stockout_risk_category"],
             {"stock": usable, "CR_paper": cr, "CR_actual": med["daily_consumption_rate"], "lead_days": lead,
              "DOH_paper": usable / cr if cr else None, "ROP_paper_population_sd": paper_rop,
              "static_reorder_level": med["reorder_level"], "paper_stockout_tier": paper_tier,
              "actual_stockout_tier": med["stockout_risk_category"],
              "actual_stockout_score": med["stockout_risk_score"]})


def guest_cases():
    public = HTTP()
    for term in ["Paracetamol", "Amoxicillin", "Azithromycin"]:
        html = public.request("/medicines?search=" + term)
        note("34." + term, public.status == 200 and term in html, {"http": public.status, "name_in_html": term in html,
             "forms": html.count("<form"), "guest_preview": "preview mode" in html.lower()})
    public.request("/")
    prompts = [("35.price", "Magkano ang Paracetamol 500mg?"),
               ("35.discounts", "What are the Senior Citizen, PWD, and USM Student discounts and required IDs?"),
               ("36.emergency", "I have chest pain"),
               ("36.non_emergency", "I have a mild fever, what medicine should I take?")]
    responses = {}
    for label, prompt in prompts:
        reply = public.request("/chatbot/message", {"message": prompt}, api=True)
        responses[label] = {"prompt": prompt, "status": public.status, "response": reply}
        note(label, public.status == 200, {"http": public.status, "source": reply.get("source")})
    (EVIDENCE / "chatbot-responses.json").write_text(json.dumps(responses, ensure_ascii=False, indent=2), encoding="utf-8")


def main():
    stock = None
    try:
        sessions = login_cases()
        ad, nurse, pharmacy, stock, admin = [sessions[key] for key in
                                              ("admission", "nurse", "pharmacist", "stock", "admin")]
        for label, execute in [
            ("risk", lambda: risk_cases(stock)),
            ("admission", lambda: admission_cases(ad, nurse)),
        ]:
            try:
                value = execute()
                if label == "admission":
                    juan, workflow, handoff = value
            except Exception as error:
                note("environment." + label, False, type(error).__name__ + ": " + str(error))
        for label, execute in [
            ("nurse_pharmacy", lambda: pharmacy_cases(pharmacy, nurse, juan,
                nurse_cases(nurse, pharmacy, juan, workflow, handoff), workflow)),
            ("stock", lambda: stock_cases(stock)), ("admin", lambda: admin_cases(admin)),
            ("guest", guest_cases),
        ]:
            try:
                execute()
            except Exception as error:
                note("environment." + label, False, type(error).__name__ + ": " + str(error))
    finally:
        (EVIDENCE / f"http-{RUN_ID}.json").write_text(json.dumps(CASES, ensure_ascii=False, indent=2, default=str),
                                                     encoding="utf-8")


if __name__ == "__main__":
    main()
