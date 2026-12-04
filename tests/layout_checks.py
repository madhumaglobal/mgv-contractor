"""Shared layout checks for the e2e suites (CI-020 / CI-022)."""

# Every visible token of 2-40 characters (ordinary words, amounts, dates,
# GSTINs, normal e-mail addresses) must sit on one line. A line break is only
# accepted right after '-' or '/' (a normal break opportunity). Longer tokens
# (the 100-character URLs/e-mails of the long-data tests) may wrap.
MIDWORD_JS = r"""() => {
  const out = [];
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  let n;
  while ((n = walker.nextNode())) {
    const el = n.parentElement;
    if (!el || !el.getClientRects().length || el.closest('script, style, .visually-hidden, option, select, textarea')) continue;
    const t = n.textContent, re = /\S+/g; let m;
    while ((m = re.exec(t))) {
      const w = m[0];
      if (w.length < 2 || w.length > 40 || /[<>=]/.test(w)) continue;
      const r = document.createRange(); r.setStart(n, m.index); r.setEnd(n, m.index + w.length);
      const tops = new Set([...r.getClientRects()].filter(x => x.width > 0).map(x => Math.round(x.top)));
      if (tops.size < 2) continue;
      let prev = null;
      for (let i = 0; i < w.length; i++) {
        const cr = document.createRange(); cr.setStart(n, m.index + i); cr.setEnd(n, m.index + i + 1);
        const rr = [...cr.getClientRects()].filter(x => x.width > 0)[0]; if (!rr) continue;
        const top = Math.round(rr.top);
        if (prev !== null && top > prev + 2 && !/[-\/]/.test(w[i - 1])) {
          out.push(w.slice(0, i) + '|' + w.slice(i) + ' @' + el.tagName.toLowerCase() + '.' + String(el.className || '').split(' ')[0]);
          break;
        }
        prev = top;
      }
    }
  }
  return [...new Set(out)].slice(0, 8);
}"""

OVERFLOW_JS = "document.documentElement.scrollWidth - document.documentElement.clientWidth"

# Description column share of the print-view items table.
DESC_SHARE_JS = """() => { const t = document.querySelector('table.items'); const th = t && t.querySelectorAll('thead th')[1];
  return t && th ? th.getBoundingClientRect().width / t.getBoundingClientRect().width : 0; }"""


def midword(pg):
    return pg.evaluate(MIDWORD_JS)
