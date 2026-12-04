#!/usr/bin/env python3
"""
End-to-end test through the real UI (headless Chromium via Playwright).
Run with tests/run-e2e.sh, which resets the *_test database, seeds it (no demo data),
starts `php -S` on :8081 and passes the admin password in E2E_PASSWORD.
"""
import os, re, sys, struct, zlib, datetime, csv, io, json
from playwright.sync_api import sync_playwright
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from layout_checks import midword, DESC_SHARE_JS
import subprocess

BASE = os.environ.get("E2E_BASE", "http://127.0.0.1:8081")
PW = os.environ["E2E_PASSWORD"]
TMP = os.environ.get("E2E_TMP", "/tmp/sb-e2e")
os.makedirs(TMP, exist_ok=True)
TODAY = datetime.date.today()
Y = TODAY.year
results = []

def ok(name, cond, detail=""):
    results.append((name, bool(cond), detail))
    print(("  ok   " if cond else "  FAIL ") + name + ("" if cond else f"  [{detail}]"))

def money(txt):
    return float(re.sub(r"[^0-9.\-]", "", txt))

def png_bytes():
    raw = b"".join(b"\x00" + b"\xff\x00\x00" * 4 for _ in range(4))
    def chunk(t, d): return struct.pack(">I", len(d)) + t + d + struct.pack(">I", zlib.crc32(t + d) & 0xffffffff)
    return b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", 4, 4, 8, 2, 0, 0, 0)) + chunk(b"IDAT", zlib.compress(raw)) + chunk(b"IEND", b"")

good = os.path.join(TMP, "receipt.png"); open(good, "wb").write(png_bytes())
bad = os.path.join(TMP, "evil.png"); open(bad, "wb").write(b"<?php echo 'pwned'; ?>")

AXE = open(os.path.join(os.path.dirname(__file__), "vendor", "axe-core", "axe.min.js")).read()

def axe(pg):
    """Run axe-core (WCAG 2.x A/AA + best practice) on the current page; returns violations."""
    if not pg.evaluate("typeof window.axe !== 'undefined'"):
        pg.evaluate(AXE)  # via DevTools, so the app's CSP (script-src 'self') does not block it
    return pg.evaluate("""async () => (await axe.run(document, {resultTypes: ['violations']})).violations
        .map(v => ({id: v.id, impact: v.impact, n: v.nodes.length, t: v.nodes.slice(0, 2).map(x => x.target.join(' '))}))""")

def csrf(c):
    return [k for k in c.cookies() if k["name"] == "sb_csrf_cookie"][0]["value"]

def big_png(path, w, h):
    """Valid, incompressible PNG (random pixels) of roughly w*h*3 bytes."""
    raw = b"".join(b"\x00" + os.urandom(w * 3) for _ in range(h))
    def chunk(t, dd): return struct.pack(">I", len(dd)) + t + dd + struct.pack(">I", zlib.crc32(t + dd) & 0xffffffff)
    open(path, "wb").write(b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", w, h, 8, 2, 0, 0, 0)) + chunk(b"IDAT", zlib.compress(raw, 0)) + chunk(b"IEND", b""))
    return path

def d(offset):
    return (TODAY + datetime.timedelta(days=offset)).isoformat()

with sync_playwright() as p:
    browser = p.chromium.launch()
    ctx = browser.new_context(viewport={"width": 1280, "height": 900})
    page = ctx.new_page()
    errors = []
    page.on("pageerror", lambda e: errors.append(str(e)))
    page.on("console", lambda m: errors.append(m.text) if m.type == "error" else None)
    page.on("dialog", lambda dlg: dlg.accept())

    print("Auth")
    r = page.goto(BASE + "/dashboard")
    ok("unauthenticated redirects to login", "/login" in page.url)
    # CSRF: post without token is rejected
    resp = ctx.request.post(BASE + "/login", form={"email": "admin@example.com", "password": PW})
    ok("login POST without CSRF token is rejected (403)", resp.status == 403, resp.status)
    page.fill("#email", "admin@example.com"); page.fill("#password", "wrong-password"); page.click("button[type=submit]")
    ok("wrong password shows error", page.locator(".alert-danger").count() == 1)
    page.fill("#email", "admin@example.com"); page.fill("#password", PW); page.click("button[type=submit]")
    ok("admin can sign in", page.url.rstrip("/").endswith("/dashboard"), page.url)
    cookies = {c["name"]: c for c in ctx.cookies()}
    ok("session cookie is HttpOnly", cookies.get("sb_session", {}).get("httpOnly") is True)
    hdr = ctx.request.get(BASE + "/dashboard").headers
    ok("CSP + X-Frame-Options headers present", "content-security-policy" in hdr and hdr.get("x-frame-options") == "DENY")

    print("Settings")
    page.goto(BASE + "/settings")
    page.fill("#company_gstin", "23AAAAA9999A1Z5")
    page.fill("#bank_account_number", "000000000000")
    page.fill("#bank_ifsc", "TEST0000000")
    page.click("button:has-text('Save settings')")
    ok("settings save", page.locator(".alert-success").count() == 1)

    print("Clients")
    def make_client(name, state, gstin):
        page.goto(BASE + "/clients/create")
        page.fill("#name", name); page.fill("#company", name + " Pvt Ltd (TEST)")
        page.fill("#email", "test@example.com"); page.fill("#phone", "+91 90000 99999")
        page.select_option("#state_code", state); page.fill("#gstin", gstin)
        page.click("button:has-text('Save client')")
        m = re.search(r"/clients/(\d+)$", page.url)
        return int(m.group(1)) if m else None
    # validation
    page.goto(BASE + "/clients/create"); page.evaluate("document.querySelectorAll('form').forEach(f => f.noValidate = true)"); page.select_option("#state_code", "23"); page.fill("#gstin", "27AAAAA0000A1Z5"); page.click("button:has-text('Save client')")
    ok("client validation: name required + GSTIN state mismatch", page.locator(".alert-danger li").count() >= 2)
    xss = '<script>alert(1)</script>Intra Co'
    c1 = make_client(xss, "23", "23BBBBB0000B1Z5")
    ok("create intra-state client", c1)
    ok("client name is HTML-escaped", "&lt;script&gt;alert(1)&lt;/script&gt;" in page.content() and page.locator("script:has-text('alert(1)')").count() == 0)
    c2 = make_client("Inter Co TEST", "27", "27CCCCC0000C1Z5")
    ok("create inter-state client", c2)
    page.goto(BASE + "/clients?q=Inter")
    ok("client search filter", page.locator("a.row-link").count() == 1)

    print("Sites")
    def make_site(client_id, name, budget):
        page.goto(BASE + f"/sites/create?client_id={client_id}")
        page.fill("#name", name); page.fill("#budget", str(budget)); page.fill("#domain", "test.example.com")
        page.click("button:has-text('Save site')")
        m = re.search(r"/sites/(\d+)$", page.url)
        return int(m.group(1)) if m else None
    s1 = make_site(c1, "Intra Site", 10000)
    s2 = make_site(c2, "Inter Site", 5000)
    ok("create sites", s1 and s2)

    print("Quotation (intra-state, discount, two GST rates)")
    page.goto(BASE + f"/quotations/create?site_id={s1}")
    rows = page.locator("tbody tr")
    page.locator("[name='item_description[]']").nth(0).fill("Design work")
    page.locator("[name='item_qty[]']").nth(0).fill("2")
    page.locator("[name='item_rate[]']").nth(0).fill("1000")
    page.locator("[name='item_gst[]']").nth(0).select_option("18")
    page.click("[data-add-row]")
    page.locator("[name='item_description[]']").nth(1).fill("Printing")
    page.locator("[name='item_qty[]']").nth(1).fill("1")
    page.locator("[name='item_rate[]']").nth(1).fill("500")
    page.locator("[name='item_gst[]']").nth(1).select_option("5")
    page.fill("#discount", "250")
    preview_total = money(page.locator("[data-total=total]").inner_text())
    ok("live JS preview total = 2,596.50", abs(preview_total - 2596.5) < 0.001, preview_total)
    ok("IGST row hidden for intra-state", page.locator("[data-inter]").is_hidden())
    page.click("button:has-text('Save quotation')")
    q1 = int(re.search(r"/quotations/(\d+)$", page.url).group(1))
    body = page.content()
    ok(f"auto number QT-{Y}-0001", f"QT-{Y}-0001" in body)
    box = page.locator(".totals-box").inner_text()
    ok("server totals: taxable 2,250 / CGST 173.25 / SGST 173.25 / total 2,596.50",
       all(x in box for x in ["₹2,250.00", "₹173.25", "₹2,596.50"]) and "IGST" not in box, box.replace("\n", " | "))

    print("Duplicate + statuses")
    page.click("button:has-text('Duplicate')")
    ok(f"duplicate creates QT-{Y}-0002 draft", f"QT-{Y}-0002" in page.content() and "/quotations/edit/" in page.url)
    page.goto(BASE + f"/quotations/{q1}")
    page.click("form[action$='/quotations/status/%d'] button:has-text('Sent')" % q1)
    ok("mark sent", "Sent" in page.locator("h2").inner_text())
    page.click("form[action$='/quotations/status/%d'] button:has-text('Accepted')" % q1)
    ok("mark accepted", "Accepted" in page.locator("h2").inner_text())

    print("Quotation → invoice")
    page.click("button:has-text('Convert to invoice')")
    inv1 = int(re.search(r"/invoices/(\d+)$", page.url).group(1))
    ok(f"converted to draft INV-{Y}-0001", f"INV-{Y}-0001" in page.locator("h2").inner_text() and "Draft" in page.locator("h2").inner_text())
    ok("invoice total carried over", "₹2,596.50" in page.locator(".totals-box").inner_text())
    page.goto(BASE + f"/quotations/{q1}")
    ok("quotation links to invoice; convert button gone", page.locator("text=View invoice").count() == 1 and page.locator("text=Convert to invoice").count() == 0)
    r = ctx.request.post(BASE + f"/quotations/convert/{q1}", form={"sb_csrf": [c for c in ctx.cookies() if c["name"] == "sb_csrf_cookie"][0]["value"]})
    page.goto(BASE + "/invoices")
    ok("double conversion blocked (still one invoice)", page.locator("a.row-link").count() == 1)

    print("Payments")
    page.goto(BASE + f"/invoices/{inv1}")
    page.click("button:has-text('Issue invoice')")
    ok("issue → Unpaid", "Unpaid" in page.locator("h2").inner_text())
    page.fill("#amount", "1000"); page.select_option("#mode", "upi"); page.fill("#reference", "UTR-TEST-1")
    page.click("button:has-text('Add payment')")
    h = page.locator("h2").inner_text()
    ok("partial payment → Partially Paid, balance 1,596.50", "Partially Paid" in h and "₹1,596.50" in page.locator(".kpi-grid").inner_text(), h)
    page.fill("#amount", "5000")
    page.evaluate("document.querySelectorAll('form').forEach(f => f.noValidate = true)")
    page.click("button:has-text('Add payment')")
    ok("overpayment rejected", page.locator(".alert-danger").count() == 1 and "Partially Paid" in page.locator("h2").inner_text())
    page.fill("#amount", "1596.50"); page.select_option("#mode", "bank_transfer")
    page.click("button:has-text('Add payment')")
    ok("second payment → Paid, balance 0", "Paid" in page.locator("h2").inner_text() and page.locator("#payments tbody tr").count() == 2)
    ok("no payment form on paid invoice", page.locator("button:has-text('Add payment')").count() == 0)

    print("Inter-state invoice (IGST) + overdue")
    page.goto(BASE + f"/invoices/create?site_id={s2}")
    page.fill("#invoice_date", d(-40)); page.fill("#due_date", d(-35))
    page.locator("[name='item_description[]']").nth(0).fill("Consulting")
    page.locator("[name='item_qty[]']").nth(0).fill("3")
    page.locator("[name='item_rate[]']").nth(0).fill("1500")
    page.locator("[name='item_gst[]']").nth(0).select_option("18")
    ok("IGST row shown for inter-state", page.locator("[data-inter]").first.is_visible())
    page.click("button:has-text('Save & issue')")
    inv2 = int(re.search(r"/invoices/(\d+)$", page.url).group(1))
    box = page.locator(".totals-box").inner_text()
    ok(f"INV-{Y}-0002 IGST 810, total 5,310", f"INV-{Y}-0002" in page.locator("h2").inner_text() and "IGST" in box and "₹810.00" in box and "₹5,310.00" in box and "CGST" not in box, box.replace("\n", " | "))
    ok("past-due issued invoice is Overdue", "Overdue" in page.locator("h2").inner_text())
    page.fill("#amount", "310"); page.click("button:has-text('Add payment')")
    ok("partial payment on overdue keeps Overdue, balance 5,000", "Overdue" in page.locator("h2").inner_text() and "₹5,000.00" in page.locator(".kpi-grid").inner_text())

    print("Invoice validation")
    page.goto(BASE + f"/invoices/create?site_id={s1}")
    page.fill("#invoice_date", d(0)); page.fill("#due_date", d(-1))
    page.evaluate("document.querySelectorAll('form').forEach(f => f.noValidate = true)")
    page.locator("[name='item_description[]']").nth(0).fill("x"); page.locator("[name='item_rate[]']").nth(0).fill("10")
    page.click("button:has-text('Save as draft')")
    ok("due date before invoice date rejected", page.locator(".alert-danger").count() == 1)
    page.goto(BASE + f"/invoices/edit/{inv1}")
    ok("paid invoice: edit refused with lock message", page.url.endswith(f"/invoices/{inv1}") and "locked" in page.locator(".alert-warning").inner_text())

    print("Expenses + receipts")
    page.goto(BASE + f"/expenses/create?site_id={s1}")
    page.select_option("#category_id", index=1)
    page.fill("#vendor", "Vendor TEST"); page.fill("#vendor_gstin", "23DDDDD0000D1Z5")
    page.fill("#amount", "1000"); page.select_option("#gst_rate", "18")
    ok("expense GST preview", "1,180.00" in page.locator("[data-expense-total]").inner_text())
    page.set_input_files("#receipt", bad)
    page.click("button:has-text('Save expense')")
    ok("fake image (PHP code) rejected", page.locator(".alert-danger").count() == 1 and "/expenses/create" in page.url)
    page.select_option("#category_id", index=1)
    page.set_input_files("#receipt", good)
    page.click("button:has-text('Save expense')")
    ok("expense saved with receipt", re.search(r"/expenses/\d+$", page.url) and "₹1,180.00" in page.locator("h2").inner_text())
    exp1 = int(page.url.rsplit("/", 1)[1])
    rec = ctx.request.get(BASE + f"/expenses/receipt/{exp1}")
    ok("receipt served to signed-in user as image/png", rec.status == 200 and rec.headers["content-type"].startswith("image/png"))
    anon = p.request.new_context()
    ar = anon.get(BASE + f"/expenses/receipt/{exp1}", max_redirects=0)
    ok("receipt not served to anonymous user", ar.status in (302, 303, 307))
    ok("writable/ not reachable over HTTP", anon.get(BASE + "/writable/uploads/receipts/").status == 404 and anon.get(BASE + "/../.env").status in (400, 404))
    page.goto(BASE + f"/expenses/create?site_id={s2}")
    page.select_option("#category_id", index=2); page.fill("#vendor_gstin", "27EEEEE0000E1Z5")
    page.fill("#amount", "2000"); page.select_option("#gst_rate", "12"); page.fill("#expense_date", d(-1))
    page.click("button:has-text('Save expense')")
    ok("second expense (inter-state vendor)", re.search(r"/expenses/\d+$", page.url))

    print("Categories")
    page.goto(BASE + "/categories")
    page.fill("#name", "Test category"); page.click("button:has-text('Save')")
    ok("add category", page.locator("td:has-text('Test category')").count() == 1)
    page.fill("#name", "Test category"); page.click("button:has-text('Save')")
    ok("duplicate category name rejected", page.locator(".alert-danger").count() == 1)

    print("Site dashboard")
    page.goto(BASE + f"/sites/{s1}")
    k = page.locator(".kpi-grid").inner_text()
    ok("site KPIs: invoiced 2,596.50 / received 2,596.50 / expenses 1,180 / profit 1,416.50",
       all(x in k for x in ["₹2,596.50", "₹1,180.00", "₹1,416.50"]), k.replace("\n", " | "))
    ok("site lists invoices/quotations/payments/expenses", page.locator("#t-pay tbody tr").count() == 2 and page.locator("#t-quo tbody tr").count() == 2)

    print("Reports")
    rng = f"from={d(-60)}&to={d(0)}"
    page.goto(BASE + f"/reports?r=site_pl&{rng}")
    foot = page.locator("tfoot").inner_text()
    ok("P&L totals: invoiced 7,906.50 received 2,906.50 expenses 3,420 profit -513.50",
       all(x in foot for x in ["₹7,906.50", "₹2,906.50", "₹3,420.00", "-₹513.50"]), foot.replace("\t", " "))
    page.goto(BASE + f"/reports?r=outstanding&{rng}")
    ok("outstanding total 5,000 (all overdue)", page.locator("tfoot").inner_text().count("₹5,000.00") == 2)
    page.goto(BASE + f"/reports?r=aging&{rng}")
    ok("aging: 5,000 in 31–60 bucket", "₹5,000.00" in page.locator(".kpi").nth(2).inner_text())
    page.goto(BASE + f"/reports?r=gst&{rng}")
    t = page.locator("table").first.inner_text()
    ok("GST output: CGST 173.25 SGST 173.25 IGST 810 → 1,156.50", all(x in t for x in ["₹173.25", "₹810.00", "₹1,156.50"]), t.replace("\n", " | "))
    ok("GST input: CGST 90 SGST 90 IGST 240 → 420; net 736.50", all(x in t for x in ["₹90.00", "₹240.00", "₹420.00", "₹736.50"]))
    page.goto(BASE + f"/reports?r=quotations&{rng}")
    k = page.locator(".kpi-grid").inner_text()
    ok("quotation conversion: 2 quotes, 1 accepted, win 100%, conversion 100%", "100%" in k and "1 of 1 issued" in k, k.replace("\n", " | "))
    page.goto(BASE + f"/reports?r=expenses&{rng}")
    ok("expense by category total 3,420", "₹3,420.00" in page.locator("tfoot").inner_text())
    ok("charts rendered (canvas sized)", page.evaluate("Array.from(document.querySelectorAll('canvas')).every(c => c.width > 0)"))
    csvs = {}
    for r in ["site_pl", "outstanding", "aging", "expenses", "gst", "quotations"]:
        resp = ctx.request.get(BASE + f"/reports/csv?r={r}&{rng}")
        csvs[r] = resp.text()
        ok(f"CSV export {r}", resp.status == 200 and "text/csv" in resp.headers["content-type"] and "attachment" in resp.headers.get("content-disposition", ""))
    rows = list(csv.reader(io.StringIO(csvs["site_pl"].lstrip("\ufeff"))))
    tot = [r for r in rows if r and r[0] == "TOTAL"][0]
    ok("CSV P&L TOTAL row matches screen", float(tot[5]) == 2906.5 and float(tot[6]) == 3420.0 and float(tot[7]) == -513.5, tot)

    print("PDF / print")
    pdf = ctx.request.get(BASE + f"/invoices/pdf/{inv1}")
    ok("invoice PDF renders", pdf.status == 200 and pdf.headers["content-type"].startswith("application/pdf") and pdf.body()[:4] == b"%PDF")
    open(os.path.join(TMP, "invoice.pdf"), "wb").write(pdf.body())
    qpdf = ctx.request.get(BASE + f"/quotations/pdf/{q1}")
    ok("quotation PDF renders", qpdf.status == 200 and qpdf.body()[:4] == b"%PDF")
    page.goto(BASE + f"/invoices/print-view/{inv1}")
    ok("print view shows TAX INVOICE + bank details", "TAX INVOICE" in page.content() and "TEST0000000" in page.content())

    print("Dashboard")
    page.goto(BASE + "/dashboard")
    k = page.locator(".kpi-grid").inner_text()
    ok("dashboard outstanding 5,000 + 1 overdue", "₹5,000.00" in k and re.search(r"overdue invoices\s*1", k, re.I), k.replace("\n", " | "))
    ok("recent activity listed", page.locator(".activity li").count() >= 5)

    print("Roles")
    page.goto(BASE + "/users/create")
    page.fill("#name", "Staff TEST"); page.fill("#email", "staff.test@example.com")
    page.fill("#password", "staff-pass-12345"); page.fill("#password_confirm", "staff-pass-12345")
    page.click("button:has-text('Save user')")
    ok("admin creates staff user", page.locator("td:has-text('staff.test@example.com')").count() == 1)
    sctx = browser.new_context(); sp = sctx.new_page(); sp.on("dialog", lambda dlg: dlg.accept())
    sp.goto(BASE + "/login"); sp.fill("#email", "staff.test@example.com"); sp.fill("#password", "staff-pass-12345"); sp.click("button[type=submit]")
    ok("staff can sign in", sp.url.rstrip("/").endswith("/dashboard"))
    ok("staff has no Settings link", sp.locator("a.nav-link:has-text('Settings')").count() == 0)
    ok("staff blocked from settings (403)", sp.goto(BASE + "/settings").status == 403)
    sp.goto(BASE + f"/expenses/{exp1}")
    ok("staff cannot see delete on expenses", sp.locator("button:has-text('Delete')").count() == 0)
    sp.click("button:has-text('Sign out')")
    ok("logout returns to login", "/login" in sp.url)
    ok("after logout, pages redirect to login", "/login" in (sp.goto(BASE + "/clients") and sp.url))
    sctx.close()

    print("QA regressions (round 1)")
    def site_received(site_id):
        page.goto(BASE + f"/sites/{site_id}")
        kp = page.locator(".kpi-grid").inner_text()
        rec = money(re.search(r"Received\s*(\S+)", kp, re.I).group(1))
        listed = sum(money(t) for t in page.locator("#t-pay tbody tr td[data-label='Amount']").all_inner_texts())
        return rec, listed, kp

    # CI-001: site with an issued invoice cannot move to another client
    s3 = make_site(c1, "Move Test Site", 0)
    page.goto(BASE + f"/invoices/create?site_id={s3}")
    page.locator("[name='item_description[]']").nth(0).fill("Move test line")
    page.locator("[name='item_rate[]']").nth(0).fill("10000")
    page.locator("[name='item_gst[]']").nth(0).select_option("18")
    page.click("button:has-text('Save & issue')")
    inv3 = int(re.search(r"/invoices/(\d+)$", page.url).group(1))
    page.goto(BASE + f"/sites/edit/{s3}")
    ok("CI-001 site form explains the lock", "cannot be moved" in page.locator("main").inner_text())
    page.select_option("#client_id", str(c2)); page.click("button:has-text('Save site')")
    ok("CI-001 moving site with issued invoice is blocked", page.locator(".alert-danger").count() == 1 and "cannot be moved" in page.locator(".alert-danger").inner_text() and "/sites/edit/" in page.url)
    page.goto(BASE + f"/invoices/print-view/{inv3}")
    pv = page.locator(".sheet").inner_text()
    ok("CI-001 print: buyer still in-state, CGST+SGST, no out-of-state buyer", "Inter Co TEST" not in pv and "Maharashtra" not in pv and "CGST" in pv and "Place of supply" in pv)
    # drafts follow a site that moves
    s4 = make_site(c1, "Draft Move Site", 0)
    page.goto(BASE + f"/invoices/create?site_id={s4}")
    page.locator("[name='item_description[]']").nth(0).fill("Draft line"); page.locator("[name='item_rate[]']").nth(0).fill("1000")
    page.locator("[name='item_gst[]']").nth(0).select_option("18")
    page.click("button:has-text('Save as draft')")
    inv4 = int(re.search(r"/invoices/(\d+)$", page.url).group(1))
    page.goto(BASE + f"/sites/edit/{s4}"); page.select_option("#client_id", str(c2)); page.click("button:has-text('Save site')")
    ok("CI-001 site with drafts only can move", page.url.endswith(f"/sites/{s4}") and page.locator(".alert-success").count() == 1)
    page.goto(BASE + f"/invoices/{inv4}")
    box = page.locator(".totals-box").inner_text()
    ok("CI-001 moved draft is re-taxed for the new client (IGST 180)", "IGST" in box and "₹180.00" in box and "CGST" not in box, box.replace("\n", " | "))

    # CI-002: payments follow the invoice's site; site/expense site changes blocked
    page.goto(BASE + f"/invoices/edit/{inv4}")
    page.select_option("#site_id", str(s2)); page.click("button:has-text('Save invoice')")
    ok("CI-002 draft invoice may change site", page.url.endswith(f"/invoices/{inv4}") and "Inter Site" in page.locator(".doc-paper").inner_text())
    r = ctx.request.post(BASE + f"/invoices/edit/{inv2}", form={"sb_csrf": csrf(ctx), "site_id": str(s1), "invoice_date": d(-40), "due_date": d(-35),
        "discount": "0", "terms": "", "notes": "", "item_description[]": "Consulting", "item_qty[]": "3", "item_unit[]": "", "item_rate[]": "1500", "item_gst[]": "18"})
    page.goto(BASE + f"/invoices/{inv2}")
    ok("CI-002 issued invoice with payment cannot change site (direct POST)", "Inter Site" in page.locator(".doc-paper").inner_text())
    for sid in (s1, s2):
        rec, listed, kp = site_received(sid)
        ok(f"CI-002 site {sid}: Received = sum of its invoices' payments", abs(rec - listed) < 0.005, (rec, listed))
        inv_amt = money(re.search(r"Invoiced\s*(\S+)", kp, re.I).group(1)); out = money(re.search(r"Outstanding\s*(\S+)", kp, re.I).group(1))
        ok(f"CI-002 site {sid}: invoiced - received = outstanding", abs(inv_amt - rec - out) < 0.005, kp.replace("\n", " | "))
    page.goto(BASE + f"/reports?r=site_pl&from={d(-400)}&to={d(0)}")
    pl = page.locator("table").first.inner_text()
    ok("CI-002 Site P&L received matches site page", "₹2,596.50" in pl and "₹310.00" in pl, pl.replace("\n", " | ")[:300])
    page.goto(BASE + f"/expenses/edit/{exp1}")
    page.select_option("#site_id", str(s4)); page.click("button:has-text('Save expense')")
    ok("CI-002 expense on a billed site cannot change site", page.locator(".alert-danger").count() == 1 and "cannot be changed" in page.locator(".alert-danger").inner_text())

    # CI-003: issued documents locked for everyone; cancel with reason; duplicate
    before = page.goto(BASE + f"/invoices/{inv1}") and page.locator(".totals-box").inner_text()
    ok("CI-003 issued invoice has no Edit button", page.locator("a:has-text('Edit')").count() == 0 and page.locator("text=issued and locked").count() == 1)
    r = ctx.request.post(BASE + f"/invoices/edit/{inv1}", form={"sb_csrf": csrf(ctx), "site_id": str(s1), "invoice_date": f"{Y-1}-03-01", "due_date": f"{Y-1}-03-15",
        "discount": "0", "terms": "", "notes": "", "item_description[]": "Design work", "item_qty[]": "2", "item_unit[]": "", "item_rate[]": "1500", "item_gst[]": "18"})
    page.goto(BASE + f"/invoices/{inv1}")
    ok("CI-003 admin POST edit on paid invoice changes nothing", page.locator(".totals-box").inner_text() == before and "Paid" in page.locator("h2").inner_text())
    sctx = browser.new_context(); sp = sctx.new_page()
    sp.goto(BASE + "/login"); sp.fill("#email", "staff.test@example.com"); sp.fill("#password", "staff-pass-12345"); sp.click("button[type=submit]")
    sp.goto(BASE + f"/invoices/edit/{inv1}")
    ok("CI-003 staff edit of paid invoice refused", sp.url.endswith(f"/invoices/{inv1}") and "locked" in sp.locator(".alert-warning").inner_text())
    r = sctx.request.post(BASE + f"/invoices/edit/{inv1}", form={"sb_csrf": csrf(sctx), "site_id": str(s1), "invoice_date": f"{Y-1}-03-01", "due_date": f"{Y-1}-03-15",
        "discount": "0", "item_description[]": "x", "item_qty[]": "1", "item_rate[]": "1", "item_gst[]": "18"})
    page.goto(BASE + f"/invoices/{inv1}")
    ok("CI-003 staff POST edit changes nothing", page.locator(".totals-box").inner_text() == before)
    r = sctx.request.post(BASE + f"/invoices/cancel/{inv3}", form={"sb_csrf": csrf(sctx), "reason": "staff tries"}, max_redirects=0)
    ok("CI-003 staff cannot cancel (403)", r.status == 403, r.status)
    sctx.close()
    page.goto(BASE + f"/quotations/edit/{q1}")
    ok("CI-003 converted quotation edit refused", page.url.endswith(f"/quotations/{q1}") and "locked" in page.locator(".alert-warning").inner_text())
    page.goto(BASE + f"/invoices/{inv3}")
    page.evaluate("document.querySelectorAll('form').forEach(f => f.noValidate = true)")
    page.click("#cancel button:has-text('Cancel invoice')")
    ok("CI-003 cancel without reason refused", page.locator(".alert-danger").count() == 1 and "Cancelled" not in page.locator("h2").inner_text())
    page.fill("#cancel_reason", "Wrong rate, re-issuing (TEST)"); page.click("#cancel button:has-text('Cancel invoice')")
    ok("CI-003 admin cancels with reason; reason shown", "Cancelled" in page.locator("h2").inner_text() and "Wrong rate, re-issuing (TEST)" in page.content())
    page.click("button:has-text('Duplicate')")
    ok("CI-003 duplicate gives a new editable draft", "/invoices/edit/" in page.url)
    page.fill("#invoice_date", f"{Y-1}-12-01"); page.fill("#due_date", f"{Y-1}-12-15"); page.click("button:has-text('Save invoice')")
    ok("CI-003 draft date cannot leave the number's year", page.locator(".alert-danger").count() == 1 and "belongs to that year" in page.locator(".alert-danger").inner_text())
    r = ctx.request.post(BASE + f"/invoices/delete/{inv2}", form={"sb_csrf": csrf(ctx)})
    page.goto(BASE + f"/invoices/{inv2}")
    ok("CI-003 issued invoice cannot be deleted, even by admin", "Overdue" in page.locator("h2").inner_text())

    # CI-004: stored markup in a category name stays inert everywhere
    payload = "QAXSS<img src=x onerror=alert('xss')>\"'><svg onload=alert(2)>"
    page.goto(BASE + "/categories"); page.fill("#name", payload); page.click("button:has-text('Save')")
    page.goto(BASE + "/categories")
    ok("CI-004 no injected svg/img elements on categories", page.evaluate("document.querySelectorAll('svg[onload], img[onerror]').length") == 0)
    row = page.locator("tr", has_text="QAXSS")
    ok("CI-004 row intact: name shown as text, delete button visible", row.count() == 1 and row.locator("button[type=submit]").count() >= 1 and row.locator("button[type=submit]").first.is_visible())
    page.goto(BASE + f"/expenses/create")
    ok("CI-004 no injected elements in expense form", page.evaluate("document.querySelectorAll('svg[onload], img[onerror]').length") == 0)

    # CI-005: post-login next only accepts local paths
    for nxt, want in [("//2130706433/qa", "/dashboard"), ("//x", "/dashboard"), ("/\\evil", "/dashboard"), ("invoices", "/invoices")]:
        c5 = browser.new_context(); p5 = c5.new_page()
        p5.goto(BASE + "/login?next=" + nxt.replace("/", "%2F").replace("\\", "%5C"))
        p5.fill("#email", "admin@example.com"); p5.fill("#password", PW); p5.click("button[type=submit]")
        ok(f"CI-005 next={nxt} lands on {want}", p5.url.rstrip("/").endswith(want) and p5.url.startswith(BASE), p5.url)
        c5.close()

    # CI-008: discount above subtotal is a form error
    page.goto(BASE + f"/quotations/create?site_id={s1}")
    page.locator("[name='item_description[]']").nth(0).fill("Over-discount"); page.locator("[name='item_rate[]']").nth(0).fill("100")
    page.locator("[name='item_gst[]']").nth(0).select_option("18"); page.fill("#discount", "500")
    ok("CI-008 live warning for discount above subtotal", page.locator("[data-discount-error]").is_visible())
    page.click("button:has-text('Save quotation')")
    ok("CI-008 discount above subtotal rejected, nothing saved", "/quotations/create" in page.url and "cannot be more than the subtotal" in page.locator(".alert-danger").inner_text())

    # CI-009: pro-rata discount never makes a line negative
    page.goto(BASE + f"/quotations/create?site_id={s1}")
    for i, (desc, rate) in enumerate([("A", "1"), ("B", "1"), ("C", "1"), ("Free item", "0")]):
        if i: page.click("[data-add-row]")
        page.locator("[name='item_description[]']").nth(i).fill(desc); page.locator("[name='item_rate[]']").nth(i).fill(rate)
        page.locator("[name='item_gst[]']").nth(i).select_option("18")
    page.fill("#discount", "1"); page.click("button:has-text('Save quotation')")
    taxable = page.locator(".doc-paper table").first.locator("td[data-label='Taxable']").all_inner_texts()
    ok("CI-009 no negative taxable line; free line ₹0.00", all("-" not in t and "−" not in t for t in taxable) and taxable[-1].strip() == "₹0.00", taxable)
    ok("CI-009 taxable value 2.00", "₹2.00" in page.locator(".totals-box").inner_text())

    # CI-010: odd paisa to SGST, as README says
    page.goto(BASE + f"/quotations/create?site_id={s1}")
    page.locator("[name='item_description[]']").nth(0).fill("Paisa"); page.locator("[name='item_rate[]']").nth(0).fill("0.10")
    page.locator("[name='item_gst[]']").nth(0).select_option("5"); page.click("button:has-text('Save quotation')")
    tb = page.locator(".totals-box").inner_text()
    ok("CI-010 CGST 0.00 / SGST 0.01", re.search(r"CGST\s*₹0\.00", tb) and re.search(r"SGST\s*₹0\.01", tb), tb.replace("\n", " | "))

    # CI-011: real upload limit (5 MB) - 3 MB accepted, 6 MB rejected with the limit stated
    page.goto(BASE + f"/expenses/create?site_id={s1}")
    ok("CI-011 form states 5 MB limit", "up to 5 MB" in page.locator("main").inner_text())
    page.select_option("#category_id", index=1); page.fill("#amount", "10")
    page.set_input_files("#receipt", big_png(os.path.join(TMP, "r3mb.png"), 1000, 1050))
    page.click("button:has-text('Save expense')")
    ok("CI-011 3 MB receipt accepted", re.search(r"/expenses/\d+$", page.url), page.url)
    page.goto(BASE + f"/expenses/create?site_id={s1}")
    page.select_option("#category_id", index=1); page.fill("#amount", "10")
    page.set_input_files("#receipt", big_png(os.path.join(TMP, "r6mb.png"), 1000, 2100))
    page.click("button:has-text('Save expense')")
    ok("CI-011 6 MB receipt stopped in the browser with the real limit", "/expenses/create" in page.url and "5 MB" in page.locator("[data-size-error]").inner_text())
    # server-side check too (browser check switched off)
    page.evaluate("() => { const i = document.getElementById('receipt'); i.setCustomValidity(''); i.removeAttribute('data-max-bytes'); i.form.noValidate = true; }")
    page.click("button:has-text('Save expense')")
    ok("CI-011 6 MB receipt rejected by the server with the real limit", "/expenses/create" in page.url and "5 MB" in page.locator(".alert-danger").inner_text())

    # CI-015: payment date between invoice date and today
    page.goto(BASE + f"/invoices/{inv2}")
    for bad_date, why in [(d(-41), "before invoice date"), (d(1), "in the future")]:
        page.evaluate("document.querySelectorAll('form').forEach(f => f.noValidate = true)")
        page.fill("#payment_date", bad_date); page.fill("#amount", "10"); page.click("button:has-text('Add payment')")
        ok(f"CI-015 payment dated {why} rejected", page.locator(".alert-danger").count() == 1 and page.locator("#payments tbody tr").count() == 1)

    # CI-012 / CI-013: tablet editor and phone print view fit the viewport
    for w in (768, 820):
        t = browser.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
        tp.goto(BASE + f"/quotations/create?site_id={s1}")
        tp.locator("[name='item_rate[]']").nth(0).fill("1234567.89")
        over = tp.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
        clip = tp.evaluate("Array.from(document.querySelectorAll('[name=\"item_rate[]\"], [name=\"item_gst[]\"]')).filter(i => i.scrollWidth > i.clientWidth + 1).length")
        ok(f"CI-012 editor at {w}px: no sideways scroll, rate/GST readable", over <= 1 and clip == 0, (over, clip))
        t.close()
    for w in (320, 390):
        t = browser.new_context(viewport={"width": w, "height": 800}, storage_state=ctx.storage_state()); tp = t.new_page()
        tp.goto(BASE + f"/invoices/print-view/{inv1}")
        over = tp.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
        ok(f"CI-013 print view at {w}px fits", over <= 1, over)
        t.close()


    print("QA regressions (round 2)")
    # CI-016: seller details are frozen on issued documents; drafts follow settings
    def set_settings(**kv):
        page.goto(BASE + "/settings")
        logo = kv.pop("logo", None)
        for k, v in kv.items():
            page.fill(f"#{k}", v)
        if logo:
            page.set_input_files("#logo", logo)
        page.click("button:has-text('Save settings')")
        return page.locator(".alert-success").count() == 1
    page.goto(BASE + "/settings")
    orig = {k: page.input_value(f"#{k}") for k in ("company_name", "company_gstin", "bank_ifsc")}
    logo_old = os.path.join(TMP, "logo-old.png"); open(logo_old, "wb").write(png_bytes())
    logo_new = big_png(os.path.join(TMP, "logo-new.png"), 12, 12)
    ok("CI-016 settings: unregistered seller saved", set_settings(company_name="Old Seller TEST", company_gstin="", bank_ifsc="OLDB0000001", logo=logo_old))
    s5 = make_site(c1, "Snapshot Site OLD", 0)
    def issue_invoice(site_id, desc, issue=True):
        page.goto(BASE + f"/invoices/create?site_id={site_id}")
        page.locator("[name='item_description[]']").nth(0).fill(desc); page.locator("[name='item_rate[]']").nth(0).fill("1000")
        page.locator("[name='item_gst[]']").nth(0).select_option("18")
        page.click("button:has-text('Save & issue')" if issue else "button:has-text('Save as draft')")
        return int(re.search(r"/invoices/(\d+)$", page.url).group(1))
    inv_old = issue_invoice(s5, "Snapshot old")
    inv_draft = issue_invoice(s5, "Snapshot draft", issue=False)
    page.goto(BASE + f"/invoices/print-view/{inv_old}")
    logo_old_src = page.locator(".sheet img").first.get_attribute("src")
    ok("CI-016 issued while unregistered prints INVOICE", page.locator("h1.doc-title").inner_text().strip() == "INVOICE")
    page.goto(BASE + f"/sites/edit/{s5}"); page.fill("#name", "Snapshot Site NEW"); page.click("button:has-text('Save site')")
    ok("CI-016 settings: now GST-registered with new name, bank and logo",
       set_settings(company_name="New Seller TEST", company_gstin="23AAAAA9999A1Z5", bank_ifsc="NEWB0000002", logo=logo_new))
    page.goto(BASE + f"/invoices/print-view/{inv_old}")
    sheet = page.locator(".sheet").inner_text()
    ok("CI-016 old invoice still titled INVOICE after GSTIN added", page.locator("h1.doc-title").inner_text().strip() == "INVOICE", page.locator("h1.doc-title").inner_text())
    ok("CI-016 old invoice keeps old seller name and bank, no GSTIN", "Old Seller TEST" in sheet and "OLDB0000001" in sheet and "New Seller TEST" not in sheet
       and "NEWB0000002" not in sheet and "23AAAAA9999A1Z5" not in sheet, sheet[:300])
    ok("CI-016 old invoice keeps the site name it was issued with", "Snapshot Site OLD" in sheet and "Snapshot Site NEW" not in sheet)
    src = page.locator(".sheet img").first.get_attribute("src")
    ok("CI-016 old invoice keeps its logo", src == logo_old_src and ctx.request.get(BASE + src if src.startswith("/") else src).body() == png_bytes(), src)
    opdf = ctx.request.get(BASE + f"/invoices/pdf/{inv_old}")
    open(os.path.join(TMP, "old-invoice.pdf"), "wb").write(opdf.body())
    import subprocess
    ptxt = subprocess.run(["pdftotext", "-layout", os.path.join(TMP, "old-invoice.pdf"), "-"], capture_output=True, text=True).stdout
    ok("CI-016 old invoice PDF: INVOICE, old seller, no GSTIN", "INVOICE" in ptxt and "TAX INVOICE" not in ptxt and "Old Seller TEST" in ptxt
       and "New Seller TEST" not in ptxt and "23AAAAA9999A1Z5" not in ptxt, ptxt[:300])
    page.goto(BASE + f"/invoices/print-view/{inv_draft}")
    dsheet = page.locator(".sheet").inner_text()
    ok("CI-016 draft prints current settings (TAX INVOICE, new seller, GSTIN)", page.locator("h1.doc-title").inner_text().strip() == "TAX INVOICE"
       and "New Seller TEST" in dsheet and "23AAAAA9999A1Z5" in dsheet and "NEWB0000002" in dsheet and "Snapshot Site NEW" in dsheet)
    ok("CI-016 draft uses the current logo", page.locator(".sheet img").first.get_attribute("src") != logo_old_src)
    page.goto(BASE + f"/invoices/{inv_draft}"); page.click("button:has-text('Issue invoice')")
    page.goto(BASE + f"/invoices/print-view/{inv_draft}")
    ok("CI-016 invoice issued now prints TAX INVOICE + new GSTIN", page.locator("h1.doc-title").inner_text().strip() == "TAX INVOICE" and "23AAAAA9999A1Z5" in page.locator(".sheet").inner_text())
    set_settings(company_name="Changed Again TEST", company_gstin="", bank_ifsc="CHGB0000003")
    page.goto(BASE + f"/invoices/print-view/{inv_draft}")
    sheet = page.locator(".sheet").inner_text()
    ok("CI-016 that invoice keeps TAX INVOICE + GSTIN after GSTIN removed", page.locator("h1.doc-title").inner_text().strip() == "TAX INVOICE" and "23AAAAA9999A1Z5" in sheet
       and "New Seller TEST" in sheet and "Changed Again TEST" not in sheet)
    page.goto(BASE + f"/quotations/print-view/{q1}")
    ok("CI-016 issued quotation keeps the seller it was sent with", "Changed Again TEST" not in page.locator(".sheet").inner_text() and page.locator("h1.doc-title").inner_text().strip() == "QUOTATION")
    ok("CI-016 /media/logo rejects path tricks", ctx.request.get(BASE + "/media/logo/..%2F..%2F.env").status == 404 and ctx.request.get(BASE + "/media/logo/nope.png").status == 404)
    ok("CI-016 settings restored", set_settings(**orig))

    # CI-017: POST over post_max_size gives a friendly message, not a CSRF error
    huge = big_png(os.path.join(TMP, "r9mb.png"), 1000, 3150)
    r = ctx.request.post(BASE + f"/expenses/create?site_id={s1}", multipart={"sb_csrf": csrf(ctx), "vendor": "Huge TEST", "amount": "10",
        "receipt": {"name": "r9mb.png", "mimeType": "image/png", "buffer": open(huge, "rb").read()}}, max_redirects=0)
    ok("CI-017 9 MB POST: 303 back to the same form (not 403)", r.status == 303 and r.headers.get("location", "").endswith("/expenses/create?too_large=1"), (r.status, r.headers.get("location")))
    page.goto(BASE + r.headers.get("location", "/"))
    msg = page.locator("[data-too-large]")
    ok("CI-017 friendly 'File too large' message on the form", msg.count() == 1 and "File too large" in msg.inner_text() and "not allowed" not in page.content() and "Warning" not in page.content(), page.content()[:200])
    ok("CI-017 nothing was saved", page.goto(BASE + "/expenses?q=Huge").ok and "Huge TEST" not in page.locator("main").inner_text())
    r = ctx.request.post(BASE + f"/expenses/create", form={"vendor": "No token TEST", "amount": "10"}, max_redirects=0)
    ok("CI-017 CSRF unchanged: small POST without token still 403", r.status == 403, r.status)
    r = ctx.request.post(BASE + f"/expenses/create", form={"sb_csrf": "forged", "vendor": "Forged TEST", "amount": "10"}, max_redirects=0)
    ok("CI-017 CSRF unchanged: forged token still 403", r.status == 403, r.status)
    r = ctx.request.post(BASE + f"/expenses/create", multipart={"vendor": "Mid TEST", "amount": "10", "receipt": {"name": "r6mb.png", "mimeType": "image/png",
        "buffer": open(os.path.join(TMP, "r6mb.png"), "rb").read()}}, max_redirects=0)
    ok("CI-017 CSRF unchanged: 6 MB POST (under post_max_size) without token still 403", r.status == 403, r.status)
    # in the browser the oversized file is stopped before submit and the typed input stays
    page.goto(BASE + f"/expenses/create?site_id={s1}")
    page.select_option("#category_id", index=1); page.fill("#vendor", "Keep me TEST"); page.fill("#amount", "77")
    page.set_input_files("#receipt", huge)
    page.click("button:has-text('Save expense')")
    ok("CI-017 browser: oversized file blocked before upload, message shown", "/expenses/create" in page.url and "File too large" in page.locator("[data-size-error]").inner_text()
       and page.evaluate("document.getElementById('receipt').validity.valid") is False)
    ok("CI-017 browser: typed input kept", page.input_value("#vendor") == "Keep me TEST" and page.input_value("#amount") == "77")
    page.set_input_files("#receipt", good); page.click("button:has-text('Save expense')")
    ok("CI-017 browser: smaller file then saves", re.search(r"/expenses/\d+$", page.url), page.url)

    # CI-018: long vendor/category names never make the Expenses page scroll sideways
    long_cat = "Category " + "C" * 51
    page.goto(BASE + "/categories"); page.fill("#name", long_cat); page.click("button:has-text('Save')")
    page.goto(BASE + f"/expenses/create?site_id={s1}")
    page.select_option("#category_id", label=long_cat); page.fill("#vendor", "Vendor " + "V" * 53); page.fill("#amount", "12")
    page.click("button:has-text('Save expense')")
    ok("CI-018 expense with 60-char vendor and category saved", re.search(r"/expenses/\d+$", page.url), page.url)
    for w in (1280, 768, 390, 320):
        t = browser.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
        for u in ["/expenses", f"/sites/{s1}", "/reports?r=expenses", "/payments", "/invoices", "/quotations", "/clients", "/sites", "/categories"]:
            tp.goto(BASE + u)
            over = tp.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
            ok(f"CI-018 no sideways page scroll at {w}px: {u}", over <= 1, over)
        t.close()


    print("QA regressions (round 3)")
    # CI-020: 100-character unbroken words (a URL and an e-mail address) never widen any page, print view or PDF
    LURL = "https://www.example.com/" + "u" * 76
    LMAIL = "a" * 60 + "@" + "b" * 27 + ".example.com"
    assert len(LURL) == 100 and len(LMAIL) == 100
    page.goto(BASE + "/clients/create")
    page.fill("#name", LURL); page.fill("#company", LMAIL); page.fill("#email", LMAIL); page.fill("#phone", "+91 90000 99999")
    page.select_option("#state_code", "23"); page.fill("#billing_address", LURL + "\n" + LMAIL)
    page.click("button:has-text('Save client')")
    cl = int(re.search(r"/clients/(\d+)$", page.url).group(1))
    page.goto(BASE + f"/sites/create?client_id={cl}")
    page.fill("#name", LURL); page.fill("#budget", "0"); page.fill("#domain", LURL); page.fill("#address", LMAIL)
    page.click("button:has-text('Save site')")
    sl = int(re.search(r"/sites/(\d+)$", page.url).group(1))
    def long_doc(kind, issue):
        page.goto(BASE + f"/{kind}/create?site_id={sl}")
        page.locator("[name='item_description[]']").nth(0).fill(LURL + " " + LMAIL); page.locator("[name='item_rate[]']").nth(0).fill("1000")
        page.locator("[name='item_gst[]']").nth(0).select_option("18")
        page.click("[data-add-row]")
        page.locator("[name='item_description[]']").nth(1).fill(LMAIL); page.locator("[name='item_rate[]']").nth(1).fill("10")
        page.locator("[name='item_gst[]']").nth(1).select_option("5")
        page.fill("#terms", LURL); page.fill("#notes", LMAIL)
        page.click(f"button:has-text('{issue}')")
        return int(re.search(rf"/{kind}/(\d+)$", page.url).group(1))
    invl = long_doc("invoices", "Save & issue")
    ql = long_doc("quotations", "Save quotation")
    ok("CI-020 long-word client, site, invoice and quotation created", cl and sl and invl and ql)
    long_pages = [f"/clients/{cl}", f"/sites/{sl}", f"/invoices/{invl}", f"/quotations/{ql}", f"/invoices/print-view/{invl}",
                  f"/quotations/print-view/{ql}", "/clients", "/sites", "/invoices", "/quotations", "/dashboard", "/payments",
                  "/reports?r=outstanding", "/reports?r=site_pl", f"/clients/edit/{cl}", f"/sites/edit/{sl}"]
    for w in (1280, 768, 390, 320):
        t = browser.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
        over_pages, bad_axe, dup_labels, split_words = [], {}, [], []
        for u in long_pages:
            tp.goto(BASE + u)
            over = tp.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
            if over > 1: over_pages.append((u, over))
            if "print-view" in u:
                # nothing may stick out of the paper sheet (the round-3 'Site / project' label did)
                out = tp.evaluate("""() => { const s = document.querySelector('.sheet').getBoundingClientRect();
                    return Array.from(document.querySelectorAll('.sheet *')).filter(e => { const r = e.getBoundingClientRect();
                    return r.width && (r.right > s.right + 1 || r.left < s.left - 1) && !e.closest('.items-wrap'); }).map(e => e.tagName + '.' + e.className).slice(0, 3); }""")
                if out: over_pages.append((u, "outside sheet", out))
            for v in axe(tp):
                bad_axe.setdefault(v["id"], []).append((u, v["impact"], v["t"]))
            mw = midword(tp)
            if mw: split_words.append((u, mw[:3]))
            labels = tp.evaluate("Array.from(document.querySelectorAll('[role=region]')).map(e => e.getAttribute('aria-label'))")
            if len(labels) != len(set(labels)): dup_labels.append((u, labels))
        ok(f"CI-020 100-char URL/e-mail: no sideways scroll at {w}px on {len(long_pages)} pages", not over_pages, over_pages[:4])
        ok(f"CI-020 axe on long-data pages at {w}px: no violations of any impact (moderate included)", not bad_axe, {k: v[:2] for k, v in bad_axe.items()})
        ok(f"CI-021 scroll regions have unique labels at {w}px", not dup_labels and "landmark-unique" not in bad_axe, dup_labels[:2])
        ok(f"CI-022 long-data pages: no ordinary word split mid-word at {w}px", not split_words, split_words[:4])
        t.close()
    # CI-021: on a narrow invoice both wrappers scroll and get distinct, meaningful names
    t = browser.new_context(viewport={"width": 320, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
    tp.goto(BASE + f"/invoices/{invl}")
    tp.evaluate("document.querySelectorAll('.doc-paper .table-responsive').forEach(e => { e.style.maxWidth = '120px'; }); window.sbUpdateScrollRegions()")
    labels = tp.evaluate("Array.from(document.querySelectorAll('.doc-paper [role=region]')).map(e => e.getAttribute('aria-label'))")
    ok("CI-021 invoice regions named 'Line items' and 'Tax breakup'", len(labels) == 2 and any("Line items" in l for l in labels) and any("Tax breakup" in l for l in labels), labels)
    ok("CI-021 axe landmark-unique = 0 with both regions scrolling", "landmark-unique" not in [v["id"] for v in axe(tp)])
    t.close()
    # CI-020 in the Dompdf PDF: the long words are complete and nothing runs off the page
    import subprocess
    for kind, did in (("invoices", invl), ("quotations", ql)):
        fn = os.path.join(TMP, f"long-{kind}.pdf"); open(fn, "wb").write(ctx.request.get(BASE + f"/{kind}/pdf/{did}").body())
        txt = re.sub(r"\s+", "", subprocess.run(["pdftotext", fn, "-"], capture_output=True, text=True).stdout)
        bbox = subprocess.run(["pdftotext", "-bbox", fn, "-"], capture_output=True, text=True).stdout
        pw_ = [float(x) for x in re.findall(r'<page width="([\d.]+)"', bbox)]
        xmax = max([float(x) for x in re.findall(r'xMax="([\d.]+)"', bbox)] or [0])
        ok(f"CI-020 {kind} PDF keeps the whole URL and e-mail", LURL in txt and LMAIL in txt and txt.count(LMAIL) >= 2, txt[:200])
        ok(f"CI-020 {kind} PDF: no text past the page edge", pw_ and xmax <= min(pw_) - 10, (xmax, pw_[:1]))
        words = re.findall(r'<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="[\d.]+">([^<]*)</word>', bbox)
        hdr = [float(y) for x0, y, x1, wd in words if wd.upper() == "DESCRIPTION"]
        item_w = [float(x1) - float(x0) for x0, y, x1, wd in words if wd.startswith("https://w") and hdr and float(y) > hdr[0]]
        ok(f"CI-020 {kind} PDF: description column stays readable (wide, not one letter per line)", item_w and max(item_w) > 120, item_w[:4])


    print("QA regressions (round 4)")
    # CI-022: ordinary words, GSTINs and e-mails are never broken mid-word (normal data)
    normal_pages = ["/clients", f"/clients/{c1}", "/sites", f"/sites/{s1}", "/expenses", "/reports?r=site_pl", "/reports?r=aging",
                    "/reports?r=gst", "/reports?r=outstanding", "/invoices", "/quotations", "/payments", "/users", "/categories", "/dashboard",
                    f"/invoices/{inv1}", f"/invoices/print-view/{inv1}", f"/quotations/print-view/{q1}"]
    for w in (1280, 768, 390, 320):
        t = browser.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
        split_words = []
        for u in normal_pages:
            tp.goto(BASE + u)
            mw = midword(tp)
            if mw: split_words.append((u, mw[:3]))
        ok(f"CI-022 normal data: no word split mid-word on {len(normal_pages)} pages at {w}px", not split_words, split_words[:4])
        tp.goto(BASE + f"/invoices/print-view/{inv1}")
        share = tp.evaluate(DESC_SHARE_JS)
        ok(f"CI-022 print view: Description column >= 30% of the items table at {w}px", share >= 0.30, share)
        head = tp.evaluate("document.querySelectorAll('table.items thead th')[1].getClientRects().length && (() => { const r = document.createRange(); r.selectNodeContents(document.querySelectorAll('table.items thead th')[1]); return new Set([...r.getClientRects()].map(x => Math.round(x.top))).size; })()")
        ok(f"CI-022 print view: 'Description' header on one line at {w}px", head == 1, head)
        tp.goto(BASE + f"/sites/{s1}")
        tabs = tp.evaluate("Array.from(document.querySelectorAll('[role=tablist] .nav-link')).map(b => { const n = [...b.childNodes].find(c => c.nodeType === 3 && c.textContent.trim()); const r = document.createRange(); r.selectNodeContents(n); return new Set([...r.getClientRects()].filter(x => x.width).map(x => Math.round(x.top))).size; })")
        ok(f"CI-022 site tabs (Invoices, Quotations, Payments...) each on one line at {w}px", tabs and max(tabs) == 1, tabs)
        t.close()


    print("QA regressions (round 5)")
    # CI-023: a cell's grey second line (company, domain, client...) sits on its own line under the main text
    SUBLINE_JS = """() => { const bad = [];
      document.querySelectorAll('.table td > div').forEach(dv => {
        if (!dv.getClientRects().length || !dv.textContent.trim()) return;
        const r = document.createRange(); r.setStart(dv.parentNode, 0); r.setEndBefore(dv);
        const rs = [...r.getClientRects()].filter(x => x.width > 0 && x.height > 0); if (!rs.length) return;
        const bottom = Math.max(...rs.map(x => x.bottom)); const top = dv.getBoundingClientRect().top;
        if (top < bottom - 1) bad.push(location.pathname + ': ' + dv.textContent.trim().slice(0, 30) + ' (top ' + Math.round(top) + ' < ' + Math.round(bottom) + ')'); });
      return bad.slice(0, 4); }"""
    list_pages = ["/clients", "/sites", "/expenses", "/invoices", "/quotations", "/payments", "/dashboard", "/users", "/categories",
                  "/reports?r=site_pl", "/reports?r=outstanding", "/reports?r=aging", "/reports?r=expenses", "/reports?r=quotations",
                  f"/clients/{c1}", f"/sites/{s1}", f"/clients/{cl}", f"/sites/{sl}"]
    for w in (1280, 768, 390, 320):
        t = browser.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
        bad, count = [], 0
        for u in list_pages:
            tp.goto(BASE + u)
            count += tp.evaluate("document.querySelectorAll('.table td > div').length")
            bad += tp.evaluate(SUBLINE_JS)
        ok(f"CI-023 sub-lines start below the main text in every list table at {w}px ({count} checked)", count > 10 and not bad, bad[:4])
        t.close()

    # CI-024: PDF number columns keep a clear gap with lakh/crore amounts; Description keeps >= 35%
    sbig = make_site(c1, "PDF Columns Site", 0)
    page.goto(BASE + f"/invoices/create?site_id={sbig}")
    rows_ = [("Large amount line", "1", "nos", "9999999.99", "28"), ("Second line", "1", "nos", "123456.78", "18"),
             ("Crore line", "9999", "nos", "99999.99", "18"), ("Extreme line", "9", "nos", "111111111.11", "28")]
    for i, (dsc, q, un, rt, g) in enumerate(rows_):
        if i: page.click("[data-add-row]")
        page.locator("[name='item_description[]']").nth(i).fill(dsc); page.locator("[name='item_qty[]']").nth(i).fill(q)
        page.locator("[name='item_unit[]']").nth(i).fill(un); page.locator("[name='item_rate[]']").nth(i).fill(rt)
        page.locator("[name='item_gst[]']").nth(i).select_option(g)
    page.click("button:has-text('Save as draft')")
    invbig = int(re.search(r"/invoices/(\d+)$", page.url).group(1))
    fn = os.path.join(TMP, "big-amounts.pdf"); open(fn, "wb").write(ctx.request.get(BASE + f"/invoices/pdf/{invbig}").body())
    bb = subprocess.run(["pdftotext", "-bbox", fn, "-"], capture_output=True, text=True).stdout
    words = [(float(a), float(b_), float(c), wd) for a, b_, c, wd in re.findall(r'<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="[\d.]+">([^<]*)</word>', bb)]
    for dsc in ("Large", "Second", "Crore", "Extreme"):
        y = [w_[1] for w_ in words if w_[3] == dsc][0]
        row = sorted([w_ for w_ in words if abs(w_[1] - y) < 3], key=lambda w_: w_[0])
        nums = row[[i for i, w_ in enumerate(row) if w_[3] == "nos"][0]:]
        gaps = [round(nums[i + 1][0] - nums[i][2], 1) for i in range(len(nums) - 1)]
        ok(f"CI-024 PDF '{dsc}' row: qty, rate, GST, taxable, amount each >= 4pt apart", len(nums) == 5 and min(gaps) >= 4, list(zip([n[3] for n in nums], gaps + [None])))
    txt = subprocess.run(["pdftotext", fn, "-"], capture_output=True, text=True).stdout
    ok("CI-024 PDF shows the full amounts", "99,99,999.99" in txt and "1,27,99,999.99" in txt and "28%" in txt, txt[:200])
    ok("CI-026 PDF shows crore figures whole (99,98,99,900.01 / 1,17,98,81,882.01 / 99,99,99,999.99 / 1,27,99,99,999.99)",
       all(x in txt for x in ("99,98,99,900.01", "1,17,98,81,882.01", "99,99,99,999.99", "1,27,99,99,999.99")), txt[:300])
    ok("CI-026 item columns name the currency in the header; totals keep Rs.", "RATE (RS.)" in txt.upper() and "AMOUNT (RS.)" in txt.upper() and re.search(r"Total\s+Rs\.", txt), txt[:300])
    page.goto(BASE + f"/invoices/print-view/{invbig}")
    ok("CI-024 Description column >= 35% of the items table", page.evaluate(DESC_SHARE_JS) >= 0.35, page.evaluate(DESC_SHARE_JS))

    # CI-025: site tabs - edge cue while they overflow; the focused/selected tab is always fully visible
    for w in (390, 320):
        t = browser.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
        tp.goto(BASE + f"/sites/{s1}")
        st = "document.querySelector('[role=tablist]')"
        info = tp.evaluate(f"(() => {{ const x = {st}; return {{over: x.scrollWidth > x.clientWidth + 1, end: x.classList.contains('sb-more-end'), mask: getComputedStyle(x).maskImage || getComputedStyle(x).webkitMaskImage}}; }})()")
        ok(f"CI-025 tabs overflow at {w}px and show the end cue", info["over"] and info["end"] and info["mask"] not in (None, "", "none"), info)
        tp.locator("[role=tablist] .nav-link").first.focus()
        n_tabs = tp.locator("[role=tablist] .nav-link").count()
        visible = []
        for _ in range(n_tabs - 1):
            tp.keyboard.press("ArrowRight"); tp.wait_for_timeout(250)
            visible.append(tp.evaluate(f"""(() => {{ const a = document.activeElement, x = {st}, r = a.getBoundingClientRect(), s = x.getBoundingClientRect();
                return r.left >= Math.max(0, s.left) - 1 && r.right <= Math.min(innerWidth, s.right) + 1 && a.getAttribute('aria-selected') === 'true'; }})()"""))
        ok(f"CI-025 each tab reached by ArrowRight is selected and fully visible at {w}px", visible and all(visible), visible)
        info = tp.evaluate(f"(() => {{ const x = {st}; return {{start: x.classList.contains('sb-more-start'), end: x.classList.contains('sb-more-end')}}; }})()")
        ok(f"CI-025 at the last tab the cue moves to the start edge at {w}px", info["start"] and not info["end"], info)
        tp.locator("[role=tablist] .nav-link").first.click(); tp.wait_for_timeout(300)
        ok(f"CI-025 clicking the first tab scrolls it back into view at {w}px", tp.evaluate(f"{st}.scrollLeft") <= 1)
        t.close()
    # CI-027: keyboard focus ring on the site tabs: >= 3:1 contrast, drawn fully inside the visible strip
    RING_JS = r"""() => { const a = document.activeElement, x = document.querySelector('[role=tablist]'), cs = getComputedStyle(a);
      const rgb = c => (c.match(/[\d.]+/g) || []).map(Number);
      const lum = c => { const v = rgb(c).slice(0, 3).map(u => { u /= 255; return u <= 0.03928 ? u / 12.92 : Math.pow((u + 0.055) / 1.055, 2.4); }); return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]; };
      const ratio = (f, b) => { const L1 = lum(f), L2 = lum(b); return (Math.max(L1, L2) + 0.05) / (Math.min(L1, L2) + 0.05); };
      const bgOf = el => { for (let e = el; e; e = e.parentElement) { const c = getComputedStyle(e).backgroundColor; const v = rgb(c); if (v.length && (v.length < 4 || v[3] > 0.5)) return c; } return 'rgb(255,255,255)'; };
      const w = parseFloat(cs.outlineWidth) || 0, off = parseFloat(cs.outlineOffset) || 0, ext = Math.max(0, w + off);
      const r = a.getBoundingClientRect(), s = x.getBoundingClientRect();
      return {style: cs.outlineStyle, width: w, own: ratio(cs.outlineColor, bgOf(a)), page: ratio(cs.outlineColor, bgOf(x)),
              inside: r.left - ext >= s.left - 0.5 && r.right + ext <= s.right + 0.5 && r.top - ext >= s.top - 0.5 && r.bottom + ext <= s.bottom + 0.5}; }"""
    for w in (390, 320):
        t = browser.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
        tp.goto(BASE + f"/sites/{s1}")
        tp.locator("[role=tablist] .nav-link").first.focus(); tp.keyboard.press("ArrowLeft"); tp.keyboard.press("ArrowRight")
        rings = []
        for i in range(tp.locator("[role=tablist] .nav-link").count()):
            if i: tp.keyboard.press("ArrowRight")
            tp.wait_for_timeout(250)
            rings.append(tp.evaluate(RING_JS))
        ok(f"CI-027 tab focus ring is a solid outline >= 2px at {w}px", all(r_["style"] == "solid" and r_["width"] >= 2 for r_ in rings), rings[:2])
        ok(f"CI-027 tab focus ring contrast >= 3:1 against the tab and the page at {w}px", all(r_["own"] >= 3 and r_["page"] >= 3 for r_ in rings), [(round(r_["own"], 2), round(r_["page"], 2)) for r_ in rings])
        ok(f"CI-027 tab focus ring never clipped by the strip edge at {w}px", all(r_["inside"] for r_ in rings), rings)
        t.close()
    t = browser.new_context(viewport={"width": 1280, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
    tp.goto(BASE + f"/sites/{s1}")
    ok("CI-025 no cue at 1280px when the tabs fit", tp.evaluate("(() => { const x = document.querySelector('[role=tablist]'); return !x.classList.contains('sb-more-end') && !x.classList.contains('sb-more-start'); })()"))
    t.close()

    # Scroll-region names: heading/caption text only, never table contents, counts, totals or buttons
    names = []
    t = browser.new_context(viewport={"width": 320, "height": 900}, storage_state=ctx.storage_state()); tp = t.new_page()
    for u in list_pages + [f"/invoices/{invl}", f"/invoices/{inv1}", f"/invoices/print-view/{inv1}", f"/quotations/create?site_id={s1}", "/reports?r=gst"]:
        tp.goto(BASE + u)
        tp.evaluate("document.querySelectorAll('.table-responsive, .items-wrap').forEach(e => { e.style.maxWidth = '150px'; }); window.sbUpdateScrollRegions && window.sbUpdateScrollRegions()")
        names += [(u, n) for n in tp.evaluate("Array.from(document.querySelectorAll('[data-sb-scroll]')).map(e => e.getAttribute('aria-label'))")]
    dirty = [(u, n) for u, n in names if not n or n == "Table" or len(n) > 40 or re.search(r"₹|Rs\.|View all|\bNew\b|Total|\d", re.sub(r" \(\d+\)$", "", n))]
    ok(f"region names are clean heading/caption text ({len(names)} regions)", len(names) >= 10 and not dirty, dirty[:5])
    tp.goto(BASE + "/dashboard")
    fallback = tp.evaluate("""() => { const m = document.querySelector('main'); m.insertAdjacentHTML('beforeend',
        '<div class="card" id="fx"><div class="card-header">Fixture list <span class="badge">7</span><div class="actions"><a class="btn" href="#">View all</a></div></div>' +
        '<div class="table-responsive" style="max-width:120px"><table class="table"><tbody><tr><td>CELLTEXT-LONG-CONTENT-HERE</td><td>More</td></tr></tbody></table></div></div>');
        window.sbUpdateScrollRegions(); const r = document.querySelector('#fx .table-responsive').getAttribute('aria-label'); document.getElementById('fx').remove(); return r; }""")
    ok("region name fallback uses the card heading only (no badge, buttons or cells)", fallback == "Fixture list", fallback)
    t.close()

    # Quotation status: only a sent quotation can be accepted
    page.goto(BASE + f"/quotations/create?site_id={s1}")
    page.locator("[name='item_description[]']").nth(0).fill("Status rule line"); page.locator("[name='item_rate[]']").nth(0).fill("100")
    page.locator("[name='item_gst[]']").nth(0).select_option("18"); page.click("button:has-text('Save quotation')")
    qs_id = int(re.search(r"/quotations/(\d+)$", page.url).group(1))
    r = ctx.request.post(BASE + f"/quotations/status/{qs_id}", form={"sb_csrf": csrf(ctx), "status": "accepted"})
    page.goto(BASE + f"/quotations/{qs_id}")
    ok("quote: draft cannot jump to accepted", "Draft" in page.locator("h2").inner_text())
    page.click(f"form[action$='/quotations/status/{qs_id}'] button:has-text('Sent')")
    page.click(f"form[action$='/quotations/status/{qs_id}'] button:has-text('Rejected')")
    ok("quote: rejected offers no Accepted button", "Rejected" in page.locator("h2").inner_text()
       and page.locator(f"form[action$='/quotations/status/{qs_id}'] button:has-text('Accepted')").count() == 0)
    r = ctx.request.post(BASE + f"/quotations/status/{qs_id}", form={"sb_csrf": csrf(ctx), "status": "accepted"})
    page.goto(BASE + f"/quotations/{qs_id}")
    ok("quote: rejected -> accepted refused by direct POST", "Rejected" in page.locator("h2").inner_text() and "Accepted" not in page.locator("h2").inner_text())
    page.click(f"form[action$='/quotations/status/{qs_id}'] button:has-text('Expired')")
    ctx.request.post(BASE + f"/quotations/status/{qs_id}", form={"sb_csrf": csrf(ctx), "status": "accepted"})
    page.goto(BASE + f"/quotations/{qs_id}")
    ok("quote: expired -> accepted refused (button hidden, direct POST refused)", "Expired" in page.locator("h2").inner_text()
       and page.locator(f"form[action$='/quotations/status/{qs_id}'] button:has-text('Accepted')").count() == 0)
    page.click(f"form[action$='/quotations/status/{qs_id}'] button:has-text('Sent')")
    page.click(f"form[action$='/quotations/status/{qs_id}'] button:has-text('Accepted')")
    ok("quote: re-sent quotation can be accepted", "Accepted" in page.locator("h2").inner_text())

    # CI-006 / CI-007 / CI-014 / CI-019: axe-core on every screen, print views included, at 320/390/768/1280
    screens = ["/dashboard", "/clients", f"/clients/{c1}", f"/clients/edit/{c1}", "/sites", f"/sites/{s1}", f"/sites/edit/{s1}",
               "/quotations", f"/quotations/{q1}", f"/quotations/create?site_id={s1}", "/invoices", f"/invoices/{inv1}", f"/invoices/{inv2}",
               f"/invoices/{inv3}", f"/invoices/{inv_draft}", f"/invoices/create?site_id={s1}", "/payments", "/expenses", f"/expenses/{exp1}",
               f"/expenses/edit/{exp1}", f"/expenses/create?site_id={s1}", "/categories",
               "/reports?r=site_pl", "/reports?r=outstanding", "/reports?r=aging", "/reports?r=expenses", "/reports?r=gst", "/reports?r=quotations",
               "/settings", "/users", "/users/create",
               f"/invoices/print-view/{inv1}", f"/invoices/print-view/{inv3}", f"/invoices/print-view/{inv_old}", f"/quotations/print-view/{q1}"]
    for w in (1280, 768, 390, 320):
        a = browser.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); ap = a.new_page()
        bad_by_rule = {}
        for u in screens:
            ap.goto(BASE + u)
            for v in axe(ap):
                bad_by_rule.setdefault(v["id"], []).append((u, v["impact"], v["t"]))
        for rule, issue in [("button-name", "CI-006"), ("color-contrast", "CI-007"), ("empty-table-header", "CI-014"),
                            ("scrollable-region-focusable", "CI-019"), ("landmark-one-main", "CI-019"), ("page-has-heading-one", "CI-019"), ("region", "CI-019")]:
            ok(f"{issue} axe {rule} = 0 on {len(screens)} screens at {w}px", rule not in bad_by_rule, bad_by_rule.get(rule, [])[:3])
        ok(f"axe: no violations of any impact at {w}px ({len(screens)} screens incl. print views)", not bad_by_rule, {k: v[:2] for k, v in bad_by_rule.items()})
        # every wrapper that scrolls sideways can be reached by keyboard
        unreachable = []
        for u in [f"/invoices/{inv1}", f"/invoices/{inv3}", f"/quotations/{q1}", "/reports?r=aging", "/expenses", f"/invoices/print-view/{inv1}"]:
            ap.goto(BASE + u)
            unreachable += ap.evaluate("""() => Array.from(document.querySelectorAll('.table-responsive, .items-wrap'))
                .filter(e => e.scrollWidth > e.clientWidth + 1 && !(e.tabIndex >= 0 && e.getAttribute('aria-label')))
                .map(e => location.pathname + ' ' + e.className)""")
        ok(f"CI-019 sideways-scrolling tables are focusable + labelled at {w}px", not unreachable, unreachable[:3])
        if w != 320:
            ap.goto(BASE + "/dashboard"); ap.keyboard.press("Tab")
            ok(f"CI-014 first Tab stop is 'Skip to content' at {w}px", ap.evaluate("document.activeElement.textContent.trim()") == "Skip to content")
            ap.keyboard.press("Enter")
            ok(f"CI-014 skip link moves focus to main at {w}px", ap.evaluate("document.activeElement.id") == "content")
        a.close()

    print("Delete (soft) with confirm")
    page.goto(BASE + f"/quotations/{q1}")
    page.goto(BASE + "/quotations?status=draft")
    qd = page.locator("a.row-link").first.get_attribute("href")
    page.goto(qd)
    page.click("button:has-text('Delete')")
    ok("draft quotation deleted (soft)", "/sites/" in page.url and page.locator(".alert-success").count() == 1)
    page.goto(BASE + f"/clients/{c1}")
    page.click("button:has-text('Delete')")
    ok("client with sites cannot be deleted", page.locator(".alert-warning").count() == 1)

    print("Mobile 390px")
    m = browser.new_context(viewport={"width": 390, "height": 844}, storage_state=ctx.storage_state())
    mp = m.new_page()
    for u in ["/dashboard", f"/sites/{s1}", f"/invoices/{inv1}", f"/quotations/create?site_id={s1}", "/reports?r=gst", "/expenses"]:
        mp.goto(BASE + u)
        over = mp.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
        ok(f"no horizontal overflow at 390px: {u}", over <= 1, over)
    mp.goto(BASE + "/dashboard"); mp.click("button[aria-label='Open menu']"); mp.wait_for_timeout(400)
    ok("mobile menu opens", mp.locator("#sidebar a.nav-link:has-text('Clients')").is_visible())
    m.close()

    ok("no JavaScript errors in console", not errors, errors[:3])
    browser.close()

passed = sum(1 for r in results if r[1]); failed = len(results) - passed
print(f"\n{passed} passed, {failed} failed")
json.dump([{"name": n, "ok": o, "detail": str(dd)} for n, o, dd in results], open(os.path.join(TMP, "e2e-results.json"), "w"), indent=1)
sys.exit(1 if failed else 0)
