#!/usr/bin/env python3
"""
CI-022 on demo data: ordinary words, GSTINs and e-mail addresses are never
split mid-word, the page never scrolls sideways and axe finds nothing, on the
listed screens at 1280/768/390/320. tests/run-e2e.sh runs it after e2e.py on a
freshly demo-seeded *_test database (admin password in E2E_PASSWORD).
"""
import os, re, sys, json
from playwright.sync_api import sync_playwright
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from layout_checks import midword, OVERFLOW_JS, DESC_SHARE_JS

BASE = os.environ.get("E2E_BASE", "http://127.0.0.1:8081")
PW = os.environ["E2E_PASSWORD"]
AXE = open(os.path.join(os.path.dirname(__file__), "vendor", "axe-core", "axe.min.js")).read()
results = []

def ok(name, cond, detail=""):
    results.append((name, bool(cond)))
    print(("  ok   " if cond else "  FAIL ") + name + ("" if cond else f"  [{detail}]"))

with sync_playwright() as p:
    b = p.chromium.launch()
    ctx = b.new_context(viewport={"width": 1280, "height": 900}); pg = ctx.new_page()
    pg.goto(BASE + "/login"); pg.fill("#email", "admin@example.com"); pg.fill("#password", PW); pg.click("button[type=submit]")
    ok("demo: admin signs in", "/dashboard" in pg.url, pg.url)
    def first(list_url, pattern):
        pg.goto(BASE + list_url)
        for h in pg.locator("a.row-link").evaluate_all("as => as.map(a => a.getAttribute('href'))"):
            m = re.search(pattern, h or "")
            if m: return m.group(0)
    client = first("/clients", r"/clients/\d+$"); site = first("/sites", r"/sites/\d+$")
    inv = first("/invoices", r"/invoices/\d+$"); quo = first("/quotations", r"/quotations/\d+$")
    pages = ["/dashboard", "/clients", client, "/sites", site, "/invoices", inv, inv.replace("/invoices/", "/invoices/print-view/"),
             "/quotations", quo, quo.replace("/quotations/", "/quotations/print-view/"), "/payments", "/expenses",
             "/reports?r=site_pl", "/reports?r=aging", "/reports?r=gst", "/reports?r=outstanding", "/reports?r=expenses", "/users", "/categories"]
    print("CI-022 demo data")
    for w in (1280, 768, 390, 320):
        c = b.new_context(viewport={"width": w, "height": 900}, storage_state=ctx.storage_state()); tp = c.new_page()
        split, over, bad = [], [], {}
        for u in pages:
            tp.goto(BASE + u)
            mw = midword(tp)
            if mw: split.append((u, mw[:3]))
            o = tp.evaluate(OVERFLOW_JS)
            if o > 1: over.append((u, o))
            tp.evaluate(AXE)
            for v in tp.evaluate("async () => (await axe.run(document, {resultTypes: ['violations']})).violations.map(v => ({id: v.id, t: v.nodes[0].target.join(' ')}))"):
                bad.setdefault(v["id"], []).append((u, v["t"]))
        ok(f"demo: no word split mid-word on {len(pages)} pages at {w}px", not split, split[:4])
        ok(f"demo: no sideways page scroll at {w}px", not over, over)
        ok(f"demo: axe zero violations of any impact at {w}px", not bad, {k: v[:2] for k, v in bad.items()})
        tp.goto(BASE + inv.replace("/invoices/", "/invoices/print-view/"))
        share = tp.evaluate(DESC_SHARE_JS)
        ok(f"demo: print Description column >= 30% at {w}px", share >= 0.30, share)
        c.close()
    b.close()

passed = sum(1 for r in results if r[1]); failed = len(results) - passed
print(f"\n{passed} passed, {failed} failed")
sys.exit(1 if failed else 0)
