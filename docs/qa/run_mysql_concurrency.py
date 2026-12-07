"""Verify concurrent business operations on the dedicated MySQL instance."""

from concurrent.futures import ThreadPoolExecutor
import csv
import io
import json
import os
import subprocess
from threading import Barrier

from run_http import EVIDENCE, HTTP, identity


def read(sql):
    completed = subprocess.run([os.environ["USM_QA_MYSQL_CLIENT"], "--no-defaults", "--protocol=TCP",
                                "--host=127.0.0.1", "--port=33387", "--user=root",
                                "--database=usm_uat_20261207", "--batch", "--execute", sql],
                               capture_output=True, check=True, text=True)
    return list(csv.DictReader(io.StringIO(completed.stdout), delimiter="\t"))


def submit_together(sessions, url, payload):
    barrier = Barrier(2)

    def submit(session):
        barrier.wait(timeout=20)
        reply = session.request(url, payload, api=True)
        error = reply.get("error")
        exposed_details = bool(error and "SQLSTATE" in error)
        if exposed_details:
            error = error.split(" (Connection:", 1)[0]
        return {"http": session.status, "success": reply.get("success"), "error": error,
                "exposed_database_details": exposed_details}

    with ThreadPoolExecutor(max_workers=2) as executor:
        return list(executor.map(submit, sessions))


def main():
    target = read("select @@port port, @@datadir datadir, database() db")[0]
    if target["port"] != "33387" or target["db"] != "usm_uat_20261207" or "usm-uat-20261207" not in target["datadir"]:
        raise RuntimeError("Unexpected MySQL fixture")
    pharmacy = [HTTP(f"http://127.0.0.1:{port}") for port in (8877, 8878)]
    for session in pharmacy:
        session.login(*identity("pharmacist"))
        if session.path != "/pos" or session.status != 200:
            raise RuntimeError("Could not verify authenticated QA pharmacy workspace")
    order = read("select id from prescriptions where status='routed' and order_type='inpatient' order by id limit 1")[0]
    prescription_id = int(order["id"])
    allocations = read("select i.medicine_id,i.quantity,"
                       "(select b.id from stock_batches b where b.medicine_id=i.medicine_id and b.status='received' "
                       "and b.quantity_remaining>0 and date(b.expiry_date)>=current_date() "
                       "order by b.expiry_date,b.id limit 1) batch_id "
                       f"from prescription_items i where i.prescription_id={prescription_id}")
    prep = pharmacy[0].request(f"/pos/prescriptions/{prescription_id}/prepare", {}, api=True)
    if not prep.get("success"):
        raise RuntimeError("Could not prepare the seeded QA prescription")
    payload = {
        "payment_method": "hospital_bill",
        "collected_by": "QA Concurrency Collector",
        "allocations": {line["medicine_id"]: {line["batch_id"]: int(line["quantity"])} for line in allocations},
    }
    simultaneous = submit_together(pharmacy, f"/pos/{prescription_id}", payload)
    transactions = read(f"select count(*) n from pos_transactions where prescription_id={prescription_id}")
    movements = read("select count(*) n, sum(quantity) total from stock_movements where "
                     f"reference_type='inpatient_dispensation' and reference_id={prescription_id}")
    retry = pharmacy[0].request(f"/pos/{prescription_id}", payload, api=True)
    retry_status = pharmacy[0].status
    retry_transactions = read(f"select count(*) n from pos_transactions where prescription_id={prescription_id}")
    amoxicillin = read("select id from medicines where code='AMX-500-CAP'")[0]["id"]
    lot_query = "select quantity_remaining from stock_batches where batch_no='BATCH-AMX-2026A'"
    before = read(lot_query)
    otc = submit_together(pharmacy, "/pos/otc", {"payment_method": "cash", "items": [
        {"medicine_id": int(amoxicillin), "quantity": 6},
    ]})
    after = read(lot_query)
    (EVIDENCE / "mysql-concurrency.json").write_text(json.dumps({
        "db_port": target["port"], "db": target["db"],
        "duplicate_prescription": {"prescription_id": prescription_id, "responses": simultaneous,
                                   "transaction_count": transactions, "out_moves": movements,
                                   "sequential_retry": {"http": retry_status, "success": retry.get("success"),
                                                        "transaction_count": retry_transactions}},
        "competing_otc_stock": {"before": before, "responses": otc, "after": after},
    }, indent=2), encoding="utf-8")


if __name__ == "__main__":
    main()
