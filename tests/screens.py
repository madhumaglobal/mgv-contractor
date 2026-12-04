#!/usr/bin/env python3
"""Capture docs/screens/*.png at 1280px and 390px from a running dev server with demo data.
   SB_BASE=http://127.0.0.1:8080 SB_PASSWORD=... python3 tests/screens.py"""
import os
from playwright.sync_api import sync_playwright
BASE = os.environ.get("SB_BASE", "http://127.0.0.1:8080")
PW = os.environ["SB_PASSWORD"]
OUT = os.path.join(os.path.dirname(__file__), "..", "docs", "screens")
os.makedirs(OUT, exist_ok=True)
SHOTS = [
    ("01-login", "/login", False),
    ("02-dashboard", "/dashboard", True),
    ("03-clients", "/clients", True),
    ("04-client-detail", "/clients/1", True),
    ("05-site-dashboard", "/sites/2", True),
    ("06-quotation", "/quotations/7", True),
    ("07-quotation-editor", "/quotations/edit/5", True),  # the demo draft (sent ones are locked)
    ("08-invoice", "/invoices/2", True),
    ("09-invoice-print", "/invoices/print-view/2", True),
    ("10-expenses", "/expenses", True),
    ("11-expense-form", "/expenses/create?site_id=2", True),
    ("12-report-site-pl", "/reports?r=site_pl", True),
    ("13-report-aging", "/reports?r=aging", True),
    ("14-report-gst", "/reports?r=gst", True),
    ("15-settings", "/settings", True),
]
with sync_playwright() as p:
    b = p.chromium.launch()
    for w, h, tag in [(1280, 800, "1280"), (390, 844, "390")]:
        ctx = b.new_context(viewport={"width": w, "height": h}, device_scale_factor=1 if w > 500 else 2)
        pg = ctx.new_page()
        pg.goto(BASE + "/login"); pg.screenshot(path=f"{OUT}/01-login-{tag}.png")
        pg.fill("#email", "admin@example.com"); pg.fill("#password", PW); pg.click("button[type=submit]")
        for name, url, auth in SHOTS[1:]:
            pg.goto(BASE + url); pg.wait_for_load_state("networkidle"); pg.wait_for_timeout(700)
            pg.screenshot(path=f"{OUT}/{name}-{tag}.png", full_page=True)
            print("saved", name, tag)
        ctx.close()
    b.close()
