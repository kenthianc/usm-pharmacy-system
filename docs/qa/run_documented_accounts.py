"""Provision and verify the missing documented accounts in the disposable fixture."""

import json

from run_http import CASES, EVIDENCE, HTTP, doc_credentials, identity, note, row, rows


def main():
    admin = HTTP()
    admin.login(*identity("admin"))
    admin.request("/admin/users")
    accounts = [
        ("01", "admission", "/admission"), ("07", "nurse", "/nurse/dashboard"),
        ("16", "pharmacist", "/pos"), ("21", "stock_manager", "/inventory"), ("28", "admin", "/admin"),
    ]
    for (case, role, target), (email, password) in zip(accounts, doc_credentials(), strict=True):
        before = row("select id from users where email=?", email)
        if not before:
            admin.request("/admin/users", {
                "name": "QA v6 " + role.replace("_", " ").title(),
                "email": email, "role": role, "password": password, "password_confirmation": password,
            })
        user = row("select id,is_active from users where email=?", email)
        session = HTTP()
        session.login(email, password)
        login_events = rows("select action from audit_logs where user_id=? and action='user_login'", user.get("id"))
        note(case + ".exact_login_with_fixture", session.path == target and session.status == 200
             and user.get("is_active") == 1 and bool(login_events),
             {"existed_before_provisioning": bool(before), "landed": session.path,
              "http": session.status, "active": user.get("is_active"), "login_audit": bool(login_events)})
        if role == "admission":
            failure = HTTP()
            body = failure.login(email, "invalid-fixture-password")
            note("01.exact_identity_wrong_password", failure.path == "/login" and "credentials do not match" in body,
                 {"landed": failure.path, "clear_notice": "credentials do not match" in body})
        if role in ("admission", "nurse"):
            for path in ["/admin/users", "/inventory"]:
                session.request(path)
                note(("02" if role == "admission" else case) + ".exact_account_role_boundary",
                     session.status == 403, {"path": path, "http": session.status})
    (EVIDENCE / "documented-accounts.json").write_text(json.dumps(CASES, indent=2), encoding="utf-8")


if __name__ == "__main__":
    main()
