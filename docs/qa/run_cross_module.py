"""Check delivery, FEFO, recalculation, and realized disposal loss."""

import json

from run_http import CASES, EVIDENCE, HTTP, batch, identity, medicine, note, row


def main():
    pharmacy, stock, admin = HTTP(), HTTP(), HTTP()
    for session, role in [(pharmacy, "pharmacist"), (stock, "stock"), (admin, "admin")]:
        session.login(*identity(role))
    received = batch("PEND-AZI-2026B")
    azithromycin = medicine("AZI-500-TAB")
    pharmacy.request("/pos")
    response = pharmacy.request("/pos/otc", {
        "payment_method": "cash",
        "items": [{"medicine_id": azithromycin["id"], "quantity": 1}],
    }, api=True)
    status = pharmacy.status
    transaction = response.get("transaction", {})
    balance = batch("PEND-AZI-2026B")["quantity_remaining"]
    movement = row("select quantity,batch_id from stock_movements where reference_type='otc_sale' and reference_id=?",
                   transaction.get("raw_id"))
    stock.request("/inventory/risk-engine")
    recalculated = stock.request("/inventory/risk-engine/recalculate", {"lead_time": 7}, api=True)
    summary = medicine("AZI-500-TAB")
    note("23.delivery_to_risk", status == 200 and received["quantity_remaining"] - balance == 1 and
         movement == {"quantity": 1, "batch_id": received["id"]} and recalculated.get("success") is True,
         {"http": status, "received_batch": received["batch_no"], "before": received["quantity_remaining"],
          "balance": balance, "movement": movement, "calculated_CR": summary["daily_consumption_rate"],
          "persisted_risk": summary["stockout_risk_category"]})
    sample = row("select daily_consumption_rate,stockout_risk_category from medicines where name='QA Formulary Fixture'")
    note("26.zero_consumption", sample.get("daily_consumption_rate") == 0, sample)

    realized = row("select sum(abs(s.quantity)*coalesce(m.purchase_price,m.unit_price*0.7)) total "
                   "from stock_movements s join medicines m on s.medicine_id=m.id where s.type='disposal'")["total"]
    formatted = f"{realized:,.2f}"
    html = admin.request("/admin/reports")
    note("25.realized_loss_admin", formatted in html,
         {"expected_rollup": formatted, "reported_rollup": formatted if formatted in html else None,
          "http": admin.status})
    (EVIDENCE / "cross-module.json").write_text(json.dumps(CASES, ensure_ascii=False, indent=2), encoding="utf-8")


if __name__ == "__main__":
    main()
