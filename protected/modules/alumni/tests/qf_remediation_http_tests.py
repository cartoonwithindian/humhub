#!/usr/bin/env python3
"""HTTP + database regression tests for CampusConnect QF-01..QF-05 remediation.

Target: isolated HumHub test server (http://127.0.0.1:8081) backed by
database ``humhub_qf_test``. Never run this script against production ``humhub``.

Run from the host:
    python3 humhub/protected/modules/alumni/tests/qf_remediation_http_tests.py
"""

import os
import re
import subprocess
import sys
import time
import uuid
from pathlib import Path

import requests
from bs4 import BeautifulSoup

ROOT = Path("/home/hackersage/alumni")
REPO = ROOT / "humhub"
DYNAMIC_CONFIG = REPO / "protected/config/dynamic.php"
BASE = os.environ.get("QF_BASE", "http://127.0.0.1:8081/index.php")
DB = os.environ.get("QF_DB", "humhub_qf_test")
assert DB != "humhub", "Refusing to run destructive tests against the production database"

PASSWORD = "QfPass!2345"
STAMP = uuid.uuid4().hex[:8]
PREFIX = "qf_" + STAMP
CLI_PATH = "/var/www/html/protected/modules/alumni/tests/qf_cli.php"

DB_PASSWORD = os.environ.get("HUMHUB_DB_PASSWORD")
if not DB_PASSWORD and DYNAMIC_CONFIG.exists():
    m = re.search(r"'password'\s*=>\s*'([^']*)'", DYNAMIC_CONFIG.read_text())
    if m:
        DB_PASSWORD = m.group(1)
if not DB_PASSWORD:
    sys.exit("Cannot determine DB password")

MYSQL = ["mariadb", "-h127.0.0.1", "-uroot", "-prootpass", DB, "-N", "-B", "--raw", "-e"]

results = []


def check(name, ok, detail=""):
    results.append((name, bool(ok), str(detail)))
    print(("PASS: " if ok else "FAIL: ") + name + (f" [{detail}]" if detail and not ok else ""), flush=True)
    return bool(ok)


def sql(query):
    proc = subprocess.run(MYSQL + [query], capture_output=True, text=True, timeout=60)
    if proc.returncode != 0:
        raise RuntimeError(f"SQL failed: {query}\n{proc.stderr}")
    out = proc.stdout.rstrip("\n")
    return [line.split("\t") for line in out.splitlines()] if out else []


def scalar(query, default=None):
    rows = sql(query)
    return rows[0][0] if rows and rows[0] else default


def sq(value):
    return "'" + str(value).replace("\\", "\\\\").replace("'", "\\'") + "'"


def cli(*args):
    cmd = [
        "podman", "exec",
        "-e", f"HUMHUB_CONFIG__COMPONENTS__DB__DSN=mysql:host=127.0.0.1;port=;dbname={DB}",
        "-e", "HUMHUB_CONFIG__COMPONENTS__DB__USERNAME=humhub",
        "-e", f"HUMHUB_CONFIG__COMPONENTS__DB__PASSWORD={DB_PASSWORD}",
        "-e", "HUMHUB_CONFIG__RUNTIME_PATH=/var/www/html/protected/runtime-qf-test",
        "humhub-web", "php", CLI_PATH, *args,
    ]
    proc = subprocess.run(cmd, capture_output=True, text=True, timeout=120)
    lines = [l for l in (proc.stdout + proc.stderr).splitlines() if "graph driver" not in l]
    return proc.returncode, "\n".join(lines).strip()


def set_setting(name, value):
    rc, out = cli("set-setting", name, str(value))
    if rc != 0:
        raise RuntimeError(f"set-setting {name}={value} failed: {out}")


def create_user(username, firstname, lastname, member_type="student", verified=False):
    rc, out = cli("create-user", username, PASSWORD, firstname, lastname, member_type, "1" if verified else "0")
    if rc != 0:
        raise RuntimeError(f"create-user {username} failed: {out}")
    return int(out.splitlines()[-1])


users = []


def make_user(username, firstname, lastname, member_type="student", verified=False):
    users.append(username)
    return create_user(username, firstname, lastname, member_type, verified)


def cleanup_user(username):
    rows = sql(f"SELECT id, contentcontainer_id FROM user WHERE username={sq(username)}")
    if not rows:
        return
    uid = int(rows[0][0])
    cc = int(rows[0][1])
    sql(f"DELETE FROM contentcontainer_blocked_users WHERE user_id={uid} OR contentcontainer_id={cc}")
    sql(f"DELETE FROM alumni_message WHERE sender_id={uid} OR recipient_id={uid}")
    sql(f"DELETE FROM alumni_listing WHERE user_id={uid}")
    sql(f"DELETE FROM alumni_member WHERE user_id={uid}")
    sql(f"DELETE FROM profile WHERE user_id={uid}")
    sql(f"DELETE FROM user_password WHERE user_id={uid}")
    sql(f"DELETE FROM group_user WHERE user_id={uid}")
    sql(f"DELETE FROM user_follow WHERE user_id={uid} OR object_id={uid}")
    sql(f"DELETE FROM contentcontainer_blocked_users WHERE user_id={uid} OR contentcontainer_id={cc}")
    sql(f"DELETE FROM user WHERE id={uid}")
    sql(f"DELETE FROM contentcontainer WHERE id={cc}")


class Client:
    def __init__(self):
        self.s = requests.Session()
        self.s.headers.update({"User-Agent": "campusconnect-qf-tests/1.0"})

    def get(self, route, allow_redirects=True, **params):
        return self.s.get(BASE, params={"r": route, **params}, timeout=30, allow_redirects=allow_redirects)

    def csrf(self, html):
        m = re.search(r'<meta name="csrf-token" content="([^"]+)"', html) or re.search(r'name="_csrf" value="([^"]+)"', html)
        if not m:
            raise AssertionError("No CSRF token in HTML")
        return m.group(1)

    def token(self, route="user/auth/login"):
        r = self.get(route)
        return self.csrf(r.text)

    def post(self, route, data, follow=False, csrf_token=None):
        payload = dict(data)
        payload["_csrf"] = csrf_token or self.token()
        return self.s.post(BASE, params={"r": route}, data=payload, timeout=30, allow_redirects=follow)

    def login(self, username, password, follow=False):
        self.s.cookies.clear()
        r = self.get("user/auth/login")
        r = self.s.post(BASE, params={"r": "user/auth/login"}, data={"_csrf": self.csrf(r.text), "Login[username]": username}, timeout=30)
        if "Login[password]" not in r.text and 'name="Login[password]"' not in r.text:
            return False, r
        tok = self.csrf(r.text)
        r = self.s.post(
            BASE, params={"r": "user/auth/password"},
            data={"_csrf": tok, "Login[username]": username, "Login[password]": password, "Login[rememberMe]": "0"},
            timeout=30, allow_redirects=True,
        )
        d = self.get("alumni/dashboard/index", allow_redirects=False)
        if d.status_code in (301, 302):
            loc = d.headers.get("Location", "")
            if "login" in loc.lower() or "auth" in loc.lower():
                return False, r
            d = self.get("alumni/dashboard/index")
        ok = d.status_code == 200 and 'id="login_username"' not in d.text and "login-form" not in d.text
        return ok, r

    def is_guest(self):
        d = self.get("alumni/dashboard/index", allow_redirects=False)
        if d.status_code in (301, 302):
            loc = d.headers.get("Location", "")
            return "login" in loc.lower() or "auth" in loc.lower()
        return d.status_code == 200 and 'id="login_username"' in d.text

    def form_fields(self, html, operation="save_profile"):
        soup = BeautifulSoup(html, "html.parser")
        for form in soup.find_all("form"):
            op = form.find("input", {"name": "operation"})
            if op is not None and op.get("value") == operation and form.find("input", {"name": "Profile[firstname]"}) is not None:
                data = {}
                for el in form.find_all(["input", "select", "textarea"]):
                    name = el.get("name")
                    if not name:
                        continue
                    if el.name == "input":
                        typ = el.get("type", "text")
                        if typ in ("checkbox", "radio"):
                            if el.has_attr("checked"):
                                data[name] = el.get("value", "1")
                        elif typ == "submit":
                            continue
                        else:
                            data[name] = el.get("value", "")
                    elif el.name == "select":
                        chosen = el.find("option", selected=True) or el.find("option")
                        data[name] = chosen.get("value", "") if chosen else ""
                    else:
                        data[name] = el.get_text()
                return data
        raise AssertionError("Profile edit form not found")


def profile_row(uid):
    cols = ["firstname", "lastname", "title", "gender", "street", "zip", "city", "country", "state", "birthday", "about", "phone_private", "url"]
    rows = sql(f"SELECT {','.join(cols)} FROM profile WHERE user_id={uid}")
    if not rows:
        return {}
    return {c: (None if v == "NULL" else v) for c, v in zip(cols, rows[0])}


def member_row(uid):
    cols = ["member_type", "verification_status", "verified_by", "verified_at", "department_id", "course_id",
            "graduation_year_id", "joining_year", "current_city", "country", "hometown", "chapter", "company",
            "designation", "work_industry", "skills", "other_institute", "other_degree", "user_id"]
    rows = sql(f"SELECT {','.join(cols)} FROM alumni_member WHERE user_id={uid}")
    if not rows:
        return {}
    return {c: (None if v == "NULL" else v) for c, v in zip(cols, rows[0])}


def test_qf01_qf02():
    print("\n== QF-01 / QF-02: registration settings, approval and privilege hardening ==", flush=True)
    set_setting("auth.anonymousRegistration", 1)
    set_setting("auth.needApproval", 1)

    # --- QF-01: signup must enter native approval queue, not auto-enable/login.
    username = PREFIX + "_pending"
    users.append(username)
    c = Client()
    reg = c.get("alumni/registration/index")
    token = c.csrf(reg.text)
    data = {
        "SignupForm[username]": username,
        "SignupForm[firstname]": "QfPending",
        "SignupForm[lastname]": "Applicant",
        "SignupForm[email]": username + "@example.test",
        "SignupForm[password]": PASSWORD,
        "SignupForm[passwordConfirm]": PASSWORD,
        # Privilege escalation attempts must be ignored.
        "Member[verification_status]": "verified",
        "Member[verified_by]": "1",
        "Member[member_type]": "faculty",
        "GroupUser[group_id]": "1",
        "User[status]": "1",
        "status": "1",
    }
    post_kwargs = dict(csrf_token=token)
    r = c.post("alumni/registration/index", data, **post_kwargs)
    user_row = sql(f"SELECT id, status, contentcontainer_id FROM user WHERE username={sq(username)}")
    exists = bool(user_row)
    uid = int(user_row[0][0]) if exists else 0
    check("QF-01: pending signup creates a user row", exists, f"status={r.status_code} loc={r.headers.get('Location','')}")
    status = int(user_row[0][1]) if exists else 0
    check("QF-01: signup with needApproval=1 stores STATUS_NEED_APPROVAL (2)", status == 2, f"status={status}")
    check("QF-01: signup with needApproval=1 does not auto-login", c.is_guest(), f"post_status={r.status_code} loc={r.headers.get('Location','')}")
    if exists:
        mem = member_row(uid)
        check("QF-01: signup creates unverified member record", mem.get("verification_status") == "unverified", str(mem.get("verification_status")))
        check("QF-01: signup ignores forged verification/member_type", mem.get("member_type") == "student" and mem.get("verified_by") is None and mem.get("verified_at") is None, str(mem))
        admin_groups = scalar(f"SELECT COUNT(*) FROM group_user gu JOIN `group` g ON g.id=gu.group_id WHERE gu.user_id={uid} AND g.is_admin_group=1", "0")
        check("QF-01: signup cannot assign privileged admin group", admin_groups == "0", f"admin_groups={admin_groups}")
        # Pending account cannot log in before approval.
        c_login = Client()
        ok, _ = c_login.login(username, PASSWORD)
        check("QF-01: pending account cannot log in before approval", not ok)
        # Approval restores normal login and default group assignment.
        rc, out = cli("approve-user", username)
        check("QF-01: approved fixture can be approved in test DB", rc == 0, out)
        c_after = Client()
        ok2, _ = c_after.login(username, PASSWORD)
        check("QF-01: approved account can log in", ok2)
        default_group = scalar(f"SELECT g.name FROM group_user gu JOIN `group` g ON g.id=gu.group_id WHERE gu.user_id={uid} LIMIT 1", "")
        check("QF-01: approval assigns the default Students group", default_group == "Students", default_group)
    else:
        for name in [
            "QF-01: signup creates unverified member record",
            "QF-01: signup ignores forged verification/member_type",
            "QF-01: signup cannot assign privileged admin group",
            "QF-01: pending account cannot log in before approval",
            "QF-01: approved fixture can be approved in test DB",
            "QF-01: approved account can log in",
            "QF-01: approval assigns the default Students group",
        ]:
            check(name, False, "user row missing")

    # --- QF-02: auth.anonymousRegistration=0 must block all alumni signup paths.
    set_setting("auth.anonymousRegistration", 0)
    c = Client()
    login_page = c.get("user/auth/login")
    stale_token = c.csrf(login_page.text)
    get_signup = c.get("alumni/registration/index", allow_redirects=False)
    check("QF-02: disabled registration GET is rejected (redirect to login)", get_signup.status_code in (301, 302) and "login" in get_signup.headers.get("Location", "").lower(), f"status={get_signup.status_code} loc={get_signup.headers.get('Location','')}")
    check("QF-02: disabled registration does not render the signup form", "signup-username" not in get_signup.text and "SignupForm[username]" not in get_signup.text)
    core_register = c.get("user/auth/register", allow_redirects=False)
    check("QF-02: core /user/auth/register also redirects when disabled", core_register.status_code in (301, 302) and "login" in core_register.headers.get("Location", "").lower(), f"status={core_register.status_code}")
    check("QF-02: login page hides Sign Up entry when disabled", "register-button" not in login_page.text and "register-link" not in login_page.text)

    username2 = PREFIX + "_disabled"
    users.append(username2)
    data2 = {
        "SignupForm[username]": username2,
        "SignupForm[firstname]": "QfDisabled",
        "SignupForm[lastname]": "Applicant",
        "SignupForm[email]": username2 + "@example.test",
        "SignupForm[password]": PASSWORD,
        "SignupForm[passwordConfirm]": PASSWORD,
    }
    r2 = c.post("alumni/registration/index", data2, csrf_token=stale_token)
    exists2 = scalar(f"SELECT COUNT(*) FROM user WHERE username={sq(username2)}", "0")
    check("QF-02: disabled registration POST creates no user", exists2 == "0", f"count={exists2} status={r2.status_code} loc={r2.headers.get('Location','')}")
    check("QF-02: disabled registration POST does not log the visitor in", c.is_guest(), f"status={r2.status_code} loc={r2.headers.get('Location','')}")
    set_setting("auth.anonymousRegistration", 1)


def test_qf03():
    print("\n== QF-03: symmetric native blocklist enforcement ==", flush=True)
    set_setting("auth.blockUsers", 1)
    ua, ub, uc = PREFIX + "_blk_a", PREFIX + "_blk_b", PREFIX + "_blk_c"
    ida = make_user(ua, "QfAlpha", "Blocker")
    idb = make_user(ub, "QfBeta", "Target")
    idc = make_user(uc, "QfGamma", "Observer")
    blocked_city = "QfBlockedCity" + STAMP
    sql(f"UPDATE alumni_member SET current_city={sq(blocked_city)}, chapter={sq('QfBlockedChapter' + STAMP)}, company='BlockedCo' WHERE user_id={idb}")
    sql(f"UPDATE profile SET firstname='QfBeta', lastname='Target', city={sq(blocked_city)} WHERE user_id={idb}")

    rc, out = cli("block", ua, ub)
    check("QF-03: native block relation created (A blocks B)", rc == 0, out)
    rel = scalar(
        "SELECT COUNT(*) FROM contentcontainer_blocked_users b JOIN user u ON u.contentcontainer_id=b.contentcontainer_id "
        f"WHERE u.username={sq(ua)} AND b.user_id={idb}", "0")
    check("QF-03: native contentcontainer_blocked_users row present", rel == "1", f"rows={rel}")

    ca, cb, cc = Client(), Client(), Client()
    check("QF-03: fixture A can log in", ca.login(ua, PASSWORD)[0])
    check("QF-03: fixture B can log in", cb.login(ub, PASSWORD)[0])
    check("QF-03: fixture C can log in", cc.login(uc, PASSWORD)[0])

    # Directory: both directions excluded, third party unaffected.
    da = ca.get("alumni/directory/index", keyword=ub)
    db = cb.get("alumni/directory/index", keyword=ua)
    dc = cc.get("alumni/directory/index", keyword=ub)
    check("QF-03: directory hides B from blocker A (keyword search)", f"id={idb}" not in da.text and "QfBeta" not in da.text, f"status={da.status_code}")
    check("QF-03: directory hides A from blocked B (both directions)", f"id={ida}" not in db.text and "QfAlpha" not in db.text, f"status={db.status_code}")
    check("QF-03: directory still shows B to unrelated C", f"id={idb}" in dc.text or "QfBeta" in dc.text, f"status={dc.status_code}")
    oa = ca.get("alumni/directory/index")
    oc = cc.get("alumni/directory/index")
    check("QF-03: directory filter options hide blocked user's unique city from A", blocked_city not in oa.text)
    check("QF-03: directory filter options still available to C", blocked_city in oc.text)

    # Profile direct IDs both directions.
    pa = ca.get("alumni/profile/index", allow_redirects=False, id=idb)
    pb = cb.get("alumni/profile/index", allow_redirects=False, id=ida)
    pc = cc.get("alumni/profile/index", allow_redirects=False, id=idb)
    check("QF-03: blocked profile id rejected for blocker A (404)", pa.status_code == 404, f"status={pa.status_code}")
    check("QF-03: blocker profile id rejected for blocked B (404)", pb.status_code == 404, f"status={pb.status_code}")
    check("QF-03: profile still visible to unrelated C", pc.status_code == 200, f"status={pc.status_code}")
    na = ca.get("alumni/profile/network", allow_redirects=False, id=idb)
    nb = cb.get("alumni/profile/network", allow_redirects=False, id=ida)
    check("QF-03: blocked user's network rejected for A (404)", na.status_code == 404, f"status={na.status_code}")
    check("QF-03: blocker's network rejected for B (404)", nb.status_code == 404, f"status={nb.status_code}")

    # Existing conversation rows (one each direction) should be hidden from legacy Messaging UI.
    body1 = "QfExistingAB" + STAMP
    body2 = "QfExistingBA" + STAMP
    sql(f"INSERT INTO alumni_message (sender_id, recipient_id, body, created_at) VALUES ({ida},{idb},{sq(body1)},NOW())")
    sql(f"INSERT INTO alumni_message (sender_id, recipient_id, body, created_at) VALUES ({idb},{ida},{sq(body2)},NOW())")
    ia = ca.get("alumni/messages/index")
    ib = cb.get("alumni/messages/index")
    check("QF-03: existing conversation hidden from A's message list", ub not in ia.text and "QfBeta" not in ia.text, f"status={ia.status_code}")
    check("QF-03: existing conversation hidden from B's message list", ua not in ib.text and "QfAlpha" not in ib.text, f"status={ib.status_code}")

    # Direct compose URL and suggestions.
    comp_ab = ca.get("alumni/messages/compose", allow_redirects=False, to=idb)
    comp_ba = cb.get("alumni/messages/compose", allow_redirects=False, to=ida)
    check("QF-03: direct compose URL A->B rejected (404)", comp_ab.status_code == 404, f"status={comp_ab.status_code}")
    check("QF-03: direct compose URL B->A rejected (404)", comp_ba.status_code == 404, f"status={comp_ba.status_code}")
    sug_a = ca.get("alumni/messages/compose")
    sug_b = cb.get("alumni/messages/compose")
    check("QF-03: compose suggestions exclude blocked B for A", "QfBeta" not in sug_a.text)
    check("QF-03: compose suggestions exclude blocker A for B", "QfAlpha" not in sug_b.text)

    # Direct send requests both directions.
    body_send_ab = "QfSendAB" + STAMP
    body_send_ba = "QfSendBA" + STAMP
    sa = ca.post("alumni/messages/send", {"recipient_id": idb, "body": body_send_ab})
    sb = cb.post("alumni/messages/send", {"recipient_id": ida, "body": body_send_ba})
    cnt_ab = scalar(f"SELECT COUNT(*) FROM alumni_message WHERE body={sq(body_send_ab)}", "0")
    cnt_ba = scalar(f"SELECT COUNT(*) FROM alumni_message WHERE body={sq(body_send_ba)}", "0")
    check("QF-03: direct send A->B is rejected", cnt_ab == "0", f"count={cnt_ab} status={sa.status_code}")
    check("QF-03: direct send B->A is rejected", cnt_ba == "0", f"count={cnt_ba} status={sb.status_code}")

    # Unrelated messaging still works.
    body_ok = "QfSendAC" + STAMP
    soc = ca.post("alumni/messages/send", {"recipient_id": idc, "body": body_ok})
    cnt_ok = scalar(f"SELECT COUNT(*) FROM alumni_message WHERE body={sq(body_ok)}", "0")
    check("QF-03: unblocked legacy messaging A->C still works", cnt_ok == "1", f"count={cnt_ok} status={soc.status_code}")
    # Native Messenger pages still load for unrelated users.
    mail_a = ca.get("mail/mail/index", allow_redirects=False)
    mail_c = cc.get("mail/mail/index", allow_redirects=False)
    check("QF-03: native Messenger still available to unrelated users", mail_a.status_code in (200, 302) and mail_c.status_code in (200, 302), f"a={mail_a.status_code} c={mail_c.status_code}")


def test_qf04():
    print("\n== QF-04: returnUrl / redirect validation ==", flush=True)
    ua = PREFIX + "_url"
    ida = make_user(ua, "QfUrl", "Tester")
    c = Client()
    check("QF-04: fixture can log in", c.login(ua, PASSWORD)[0])

    unsafe = [
        r"/\evil.example/path",
        r"\\evil.example/path",
        "//evil.example/path",
        "/%5Cevil.example/path",
        "/%2F%2Fevil.example/path",
        "/%255Cevil.example/path",
        "https://evil.example/path",
        "http://evil.example/path",
        "javascript:alert(1)",
        "/%0d%0aLocation:%20https://evil.example",
        "/\tevil",
        " /\\evil.example",
    ]
    safe = [
        "/index.php?r=alumni/dashboard/index",
        "/index.php?r=alumni/profile/edit",
        "/alumni/dashboard/index",
    ]

    def create_listing(return_url, title):
        token = c.token("alumni/dashboard/index")
        r = c.post("alumni/listing/create", {
            "type": "job",
            "Listing[title]": title,
            "Listing[description]": "QF-04 redirect test listing",
            "returnUrl": return_url,
        }, csrf_token=token)
        return r

    for i, payload in enumerate(unsafe):
        title = f"QF04 unsafe {STAMP} {i}"
        r = create_listing(payload, title)
        loc = r.headers.get("Location", "")
        bad = ("evil.example" in loc) or (not loc)
        check(f"QF-04 unsafe returnUrl rejected: {payload!r}", r.status_code in (301, 302) and not bad and ("alumni%2Fdashboard" in loc or "alumni/dashboard" in loc), f"status={r.status_code} loc={loc}")
    for i, payload in enumerate(safe):
        title = f"QF04 safe {STAMP} {i}"
        r = create_listing(payload, title)
        loc = r.headers.get("Location", "")
        ok_loc = (("alumni%2Fprofile%2Fedit" in loc or "alumni/profile/edit" in loc) if "profile/edit" in payload else "dashboard" in loc)
        check(f"QF-04 safe internal returnUrl preserved: {payload!r}", r.status_code in (301, 302) and ok_loc and "evil" not in loc, f"status={r.status_code} loc={loc}")

    # Delete action uses the same logic: unsafe returnUrl must not redirect off-site.
    token = c.token("alumni/dashboard/index")
    title = f"QF04 delete {STAMP}"
    r = c.post("alumni/listing/create", {"type": "job", "Listing[title]": title, "Listing[description]": "delete test"}, csrf_token=token)
    lid = scalar(f"SELECT id FROM alumni_listing WHERE title={sq(title)} LIMIT 1")
    if lid:
        token = c.token("alumni/dashboard/index")
        rd = c.post(f"alumni/listing/delete", {"id": lid, "returnUrl": r"/\evil.example/x"}, csrf_token=token)
        loc = rd.headers.get("Location", "")
        check("QF-04 delete action rejects unsafe returnUrl", rd.status_code in (301, 302) and "evil.example" not in loc and ("dashboard" in loc), f"status={rd.status_code} loc={loc}")

    # Direct helper unit checks for malformed encoded variants.
    payloads = unsafe + ["/%2e%2e/%2e%2e//evil.example", "/\\/evil.example", "/%5c%5cevil.example", "/legit?a=1&b=2", "/"]
    expected_safe = [False] * (len(unsafe) + 3) + [True, True]
    rc, out = cli("url-check", "/index.php?r=alumni/dashboard/index")
    if rc in (0, 2):
        for payload, want in zip(payloads, expected_safe):
            rc, out = cli("url-check", payload)
            got = out.strip() == "SAFE"
            check(f"QF-04 isSafeReturnUrl({payload!r}) == {want}", got == want, out)
    else:
        check("QF-04 isSafeReturnUrl helper available", False, out)
    sql(f"DELETE FROM alumni_listing WHERE user_id={ida}")


def test_qf05():
    print("\n== QF-05: profile edit persistence and the four max-length fields ==", flush=True)
    u = PREFIX + "_prof"
    uid = make_user(u, "QfProf", "Tester")
    c = Client()
    check("QF-05: fixture can log in", c.login(u, PASSWORD)[0])

    sql(
        "UPDATE profile SET gender='female', street='HiddenStreetValue', zip='12345', state='HiddenState', "
        f"phone_private='999000111', url='https://hidden.example.com' WHERE user_id={uid}"
    )
    sql(
        f"UPDATE alumni_member SET department_id=1, course_id=1, graduation_year_id=1, joining_year=2018, "
        f"current_city='OldCity', country='OldCountry', hometown='OldTown', chapter='OldChapter', company='OldCo', "
        f"designation='OldRole', work_industry='OldIndustry', skills='OldSkills', other_institute='OldInst', "
        f"other_degree='OldDegree' WHERE user_id={uid}"
    )

    page = c.get("alumni/profile/edit")
    soup = BeautifulSoup(page.text, "html.parser")
    maxlens = {}
    for el in soup.find_all("input"):
        name = el.get("name", "")
        if name.startswith("Profile["):
            maxlens[name] = el.get("maxlength")
    expected_max = {
        "Profile[firstname]": "20",
        "Profile[lastname]": "30",
        "Profile[title]": "50",
        "Profile[city]": "100",
    }
    for name, want in expected_max.items():
        check(f"QF-05: form maxlength for {name} matches profile_field config ({want})", maxlens.get(name) == want, f"got={maxlens.get(name)}")
    role_editable = soup.find("select", {"name": "Member[member_type]"}) is not None or soup.find("input", {"name": "Member[member_type]"}) is not None
    check("QF-05: role/member_type is not self-editable in profile form", not role_editable)

    # Full valid save with every editable field changed plus privilege-forging extras.
    fields = c.form_fields(page.text)
    fields.update({
        "Profile[firstname]": "QfFirst20",
        "Profile[lastname]": "QfLast30",
        "Profile[title]": "QfHeadline50",
        "Profile[city]": "QfCity100",
        "Profile[country]": "IN",
        "Profile[birthday]": "1991-02-03",
        "Profile[about]": "Qf updated about text",
        "Member[department_id]": "1",
        "Member[course_id]": "1",
        "Member[graduation_year_id]": "1",
        "Member[joining_year]": "2019",
        "Member[current_city]": "QfCurrent",
        "Member[country]": "QfCountry",
        "Member[hometown]": "QfTown",
        "Member[chapter]": "QfChapter",
        "Member[company]": "QfCompany",
        "Member[designation]": "QfRole",
        "Member[work_industry]": "QfIndustry",
        "Member[skills]": "QfSkills",
        "Member[other_institute]": "QfInst",
        "Member[other_degree]": "QfDegree",
        # Privilege-forging attempts:
        "Member[member_type]": "faculty",
        "Member[verification_status]": "verified",
        "Member[verified_by]": "1",
        "Member[verified_at]": "2027-01-01 00:00:00",
        "Member[user_id]": "1",
    })
    r = c.post("alumni/profile/edit", fields, follow=False)
    check("QF-05: valid profile save redirects on success", r.status_code in (301, 302), f"status={r.status_code}")
    p = profile_row(uid)
    check("QF-05: firstname persists", p.get("firstname") == "QfFirst20", str(p.get("firstname")))
    check("QF-05: lastname persists", p.get("lastname") == "QfLast30", str(p.get("lastname")))
    check("QF-05: title persists", p.get("title") == "QfHeadline50", str(p.get("title")))
    check("QF-05: city persists", p.get("city") == "QfCity100", str(p.get("city")))
    check("QF-05: about/country/birthday persist", p.get("about") == "Qf updated about text" and p.get("country") == "IN" and p.get("birthday") == "1991-02-03", str(p))
    check("QF-05: hidden native fields are preserved on custom save",
          p.get("gender") == "female" and p.get("street") == "HiddenStreetValue" and p.get("zip") == "12345"
          and p.get("state") == "HiddenState" and p.get("phone_private") == "999000111" and p.get("url") == "https://hidden.example.com",
          str(p))
    m = member_row(uid)
    check("QF-05: editable Member fields persist",
          m.get("current_city") == "QfCurrent" and m.get("skills") == "QfSkills" and m.get("department_id") == "1" and m.get("joining_year") == "2019",
          str(m))
    check("QF-05: forged verification/member_type/user_id are ignored",
          m.get("member_type") == "student" and m.get("verification_status") == "unverified"
          and m.get("verified_by") is None and m.get("verified_at") is None and m.get("user_id") == str(uid),
          str(m))

    # Individual regression: each of the four reported fields persists on its own.
    field_limits = [("Profile[firstname]", "firstname", 20), ("Profile[lastname]", "lastname", 30), ("Profile[title]", "title", 50), ("Profile[city]", "city", 100)]
    for idx, (field, column, limit) in enumerate(field_limits):
        page = c.get("alumni/profile/edit")
        fields = c.form_fields(page.text)
        value = f"Qf{column}{STAMP}"[:limit]
        fields[field] = value
        r = c.post("alumni/profile/edit", fields, follow=False)
        got = profile_row(uid).get(column)
        check(f"QF-05: regression field '{column}' persists (limit {limit})", r.status_code in (301, 302) and got == value, f"status={r.status_code} got={got!r} want={value!r}")

    # Validation unchanged: over-limit values are still rejected and previous data remains.
    for field, column, limit in field_limits:
        page = c.get("alumni/profile/edit")
        before = profile_row(uid).get(column)
        fields = c.form_fields(page.text)
        fields[field] = "X" * (limit + 1)
        r = c.post("alumni/profile/edit", fields, follow=False)
        after = profile_row(uid).get(column)
        err_ok = ("at most %d characters" % limit) in r.text
        check(f"QF-05: over-limit '{column}' rejected with unchanged validation", r.status_code == 200 and err_ok and after == before, f"status={r.status_code} err={err_ok} before={before!r} after={after!r}")

    # Editing an unrelated field must not clear existing hidden/legacy data.
    long_street = "S" * 160
    sql(f"UPDATE profile SET street={sq(long_street)}, phone_private='legacy-phone', gender='female' WHERE user_id={uid}")
    page = c.get("alumni/profile/edit")
    fields = c.form_fields(page.text)
    fields["Profile[about]"] = "QF05 unrelated edit about"
    r = c.post("alumni/profile/edit", fields, follow=False)
    p = profile_row(uid)
    check("QF-05: unrelated edit saves while preserving legacy/over-limit hidden fields",
          r.status_code in (301, 302) and p.get("about") == "QF05 unrelated edit about"
          and p.get("street") == long_street and p.get("phone_private") == "legacy-phone" and p.get("gender") == "female",
          f"status={r.status_code} about={p.get('about')!r} street_len={len(p.get('street') or '')} phone={p.get('phone_private')!r} gender={p.get('gender')!r}")


def main():
    print(f"BASE={BASE} DB={DB} stamps={STAMP}", flush=True)
    # Verify target is the isolated test DB.
    total_users = scalar("SELECT COUNT(*) FROM user", "0")
    print(f"test DB user count before: {total_users}", flush=True)
    try:
        test_qf01_qf02()
        test_qf03()
        test_qf04()
        test_qf05()
    finally:
        try:
            set_setting("auth.anonymousRegistration", 1)
            set_setting("auth.needApproval", 1)
            set_setting("auth.blockUsers", 1)
        except Exception as exc:
            print("WARN: setting restore failed:", exc)
        sql(f"DELETE FROM alumni_listing WHERE title LIKE 'QF04%%{STAMP}%%'")
        sql(f"DELETE FROM alumni_message WHERE body LIKE 'Qf%%{STAMP}%%'")
        for username in users:
            try:
                cleanup_user(username)
            except Exception as exc:
                print("WARN: cleanup failed for", username, exc)
    passed = sum(1 for _n, ok, _d in results if ok)
    failed = len(results) - passed
    print(f"\nRESULT: {passed} passed, {failed} failed, {len(results)} total", flush=True)
    return 0 if failed == 0 else 1


if __name__ == "__main__":
    sys.exit(main())
