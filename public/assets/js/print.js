document.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

/* CI-019: a wrapper that scrolls sideways must be reachable by keyboard
   (axe scrollable-region-focusable). Only wrappers that actually scroll get
   tabindex=0 + role=region + a label; others stay out of the tab order. */
(function () {
	'use strict';
	var sel = '.table-responsive, .items-wrap, [data-scroll-label]';
	function clean(t) { return (t || '').replace(/\s+/g, ' ').trim().slice(0, 80); }
	// CI-021 / round 5: names come from the region's own label, its caption or
	// its heading only (never from table contents, buttons, badges or totals).
	function ownText(h) {
		var c = h.cloneNode(true);
		c.querySelectorAll('.actions, .badge, button, .btn, .visually-hidden, table').forEach(function (x) { x.remove(); });
		return clean(c.textContent);
	}
	function label(el) {
		if (el.dataset.scrollLabel) { return clean(el.dataset.scrollLabel); }
		var cap = el.querySelector('caption');
		if (cap && clean(cap.textContent)) { return clean(cap.textContent); }
		var t = el.querySelector('table[aria-label]');
		if (t) { return clean(t.getAttribute('aria-label')); }
		var card = el.closest('.card');
		var hdr = card && card.querySelector(':scope > .card-header');
		if (hdr && ownText(hdr)) { return ownText(hdr); }
		for (var p = el.previousElementSibling; p; p = p.previousElementSibling) {
			if (p.matches('h1, h2, h3, h4, h5, h6') && ownText(p)) { return ownText(p); }
		}
		return 'Table';
	}
	function update() {
		document.querySelectorAll(sel).forEach(function (el) {
			var scrolls = el.scrollWidth > el.clientWidth + 1;
			if (scrolls && !el.hasAttribute('tabindex')) {
				el.setAttribute('tabindex', '0');
				el.setAttribute('role', 'region');
				el.dataset.sbScroll = '1';
			} else if (!scrolls && el.dataset.sbScroll === '1') {
				el.removeAttribute('tabindex');
				el.removeAttribute('role');
				el.removeAttribute('aria-label');
				delete el.dataset.sbScroll;
			}
		});
		// every region gets a unique name: "Line items", "Tax breakup", or "Payments (2)" if two share one
		var seen = {};
		document.querySelectorAll('[data-sb-scroll]').forEach(function (el) {
			var base = label(el), name = base, i = 1;
			while (seen[name]) { i += 1; name = base + ' (' + i + ')'; }
			seen[name] = true;
			el.setAttribute('aria-label', name);
		});
	}
	var timer;
	window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(update, 100); });
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', update); } else { update(); }
	window.sbUpdateScrollRegions = update;
})();
