/* Site Billing UI helpers (no inline scripts; CSP script-src 'self'). */
(function () {
	'use strict';

	// Confirm before destructive submits: <form data-confirm="...">
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (f.dataset && f.dataset.confirm && !window.confirm(f.dataset.confirm)) {
			e.preventDefault();
		}
	});

	// Auto-submit selects inside filter forms marked data-autosubmit
	document.querySelectorAll('form[data-autosubmit] select').forEach(function (s) {
		s.addEventListener('change', function () { s.form.submit(); });
	});

	// CI-025: sideways tab strips show an edge fade where more tabs are, and
	// keep the focused / activated tab in view (Bootstrap focuses with preventScroll).
	function cue(x) {
		var max = x.scrollWidth - x.clientWidth;
		x.classList.toggle('sb-more-start', max > 2 && x.scrollLeft > 2);
		x.classList.toggle('sb-more-end', max > 2 && x.scrollLeft < max - 2);
	}
	var strips = document.querySelectorAll('.scroll-x');
	strips.forEach(function (x) {
		cue(x);
		x.addEventListener('scroll', function () { cue(x); }, { passive: true });
		x.addEventListener('focusin', function (e) { e.target.scrollIntoView({ block: 'nearest', inline: 'nearest' }); });
		x.addEventListener('shown.bs.tab', function (e) { e.target.scrollIntoView({ block: 'nearest', inline: 'nearest' }); });
	});
	window.addEventListener('resize', function () { strips.forEach(cue); });

	// CI-017: stop files over the limit before submit, so nothing typed is lost.
	function human(b) { return b >= 1048576 ? (Math.round(b / 104857.6) / 10) + ' MB' : Math.round(b / 1024) + ' KB'; }
	document.querySelectorAll('input[type=file][data-max-bytes]').forEach(function (inp) {
		var box = inp.parentNode.querySelector('[data-size-error]');
		function check() {
			var f = inp.files && inp.files[0], msg = '', max = parseInt(inp.dataset.maxBytes, 10) || 0;
			if (f && max && f.size > max) {
				msg = 'File too large: ' + f.name + ' is ' + human(f.size) + '. The limit is ' + human(max) + '. Choose a smaller file.';
			}
			inp.setCustomValidity(msg);
			inp.classList.toggle('is-invalid', msg !== '');
			if (box) { box.textContent = msg; }
			return msg === '';
		}
		inp.addEventListener('change', check);
		if (inp.form) {
			inp.form.addEventListener('submit', function (e) {
				if (!check()) { e.preventDefault(); e.stopImmediatePropagation(); inp.focus(); }
			}, true);
		}
	});

	function inr(n) {
		var neg = n < 0; n = Math.abs(n);
		var parts = n.toFixed(2).split('.');
		var x = parts[0], last3 = x.slice(-3), rest = x.slice(0, -3);
		if (rest !== '') { last3 = ',' + last3; }
		rest = rest.replace(/\B(?=(\d{2})+(?!\d))/g, ',');
		return (neg ? '-' : '') + '₹' + rest + last3 + '.' + parts[1];
	}
	function r2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }

	// Line items editor (mirrors Gst_calc on the server; server is authoritative)
	var editor = document.querySelector('[data-items-editor]');
	if (editor) {
		var tbody = editor.querySelector('tbody');
		var tpl = document.getElementById('item-row-template');
		var interstateEl = document.querySelector('[data-interstate]');
		var siteSel = document.querySelector('select[name="site_id"]');
		var companyState = editor.dataset.companyState || '';

		var isInterstate = function () {
			if (siteSel && siteSel.selectedOptions[0]) {
				var st = siteSel.selectedOptions[0].dataset.state || '';
				return st !== '' && companyState !== '' && st !== companyState;
			}
			return false;
		};

		var recalc = function () {
			var rows = tbody.querySelectorAll('tr');
			var lines = [], subtotal = 0;
			rows.forEach(function (tr) {
				var q = parseFloat(tr.querySelector('[name="item_qty[]"]').value) || 0;
				var rate = parseFloat(tr.querySelector('[name="item_rate[]"]').value) || 0;
				var g = parseFloat(tr.querySelector('[name="item_gst[]"]').value) || 0;
				var amt = r2(q * rate);
				subtotal += amt;
				lines.push({ amt: amt, g: g, tr: tr });
				tr.querySelector('[data-line-amount]').textContent = inr(amt);
			});
			subtotal = r2(subtotal);
			var discEl = document.querySelector('[name="discount"]');
			var rawDisc = parseFloat(discEl && discEl.value) || 0;
			var disc = Math.max(0, Math.min(rawDisc, subtotal));
			var discMsg = document.querySelector('[data-discount-error]');
			if (discMsg) discMsg.hidden = !(r2(rawDisc) > subtotal);
			// Mirrors Gst_calc: pro-rata shares, remainder to the largest line,
			// tax split per rate with the odd paisa to SGST.
			var largest = 0, shares = [], taxable = 0, tax = 0, byRate = {};
			lines.forEach(function (l, i) {
				shares[i] = subtotal > 0 ? r2(disc * l.amt / subtotal) : 0;
				if (l.amt > lines[largest].amt) largest = i;
			});
			if (lines.length) shares[largest] = r2(shares[largest] + disc - shares.reduce(function (a, b) { return a + b; }, 0));
			lines.forEach(function (l, i) {
				var t = Math.max(0, r2(l.amt - shares[i])), lt = r2(t * l.g / 100);
				taxable += t; tax += lt; byRate[l.g] = (byRate[l.g] || 0) + lt;
			});
			taxable = r2(taxable); tax = r2(tax);
			var inter = isInterstate();
			var cg = 0;
			Object.keys(byRate).forEach(function (k) { cg += Math.floor(Math.round(byRate[k] * 100) / 2) / 100; });
			cg = inter ? 0 : r2(cg);
			var sg = inter ? 0 : r2(tax - cg), ig = inter ? tax : 0;
			var set = function (k, v) { var el = document.querySelector('[data-total="' + k + '"]'); if (el) el.textContent = inr(v); };
			set('subtotal', subtotal); set('discount', disc); set('taxable', taxable);
			set('cgst', cg); set('sgst', sg); set('igst', ig); set('total', r2(taxable + tax));
			document.querySelectorAll('[data-intra]').forEach(function (el) { el.hidden = inter; });
			document.querySelectorAll('[data-inter]').forEach(function (el) { el.hidden = !inter; });
			if (interstateEl) interstateEl.textContent = inter ? 'Inter-state supply: IGST applies' : 'Intra-state supply: CGST + SGST apply';
		};

		var addRow = function () {
			var node = tpl.content.firstElementChild.cloneNode(true);
			tbody.appendChild(node);
			recalc();
			node.querySelector('[name="item_description[]"]').focus();
		};

		editor.addEventListener('input', recalc);
		editor.addEventListener('change', recalc);
		document.addEventListener('input', function (e) { if (e.target.name === 'discount') recalc(); });
		if (siteSel) siteSel.addEventListener('change', recalc);
		editor.addEventListener('click', function (e) {
			var btn = e.target.closest('[data-remove-row]');
			if (btn) {
				if (tbody.querySelectorAll('tr').length > 1) { btn.closest('tr').remove(); } else {
					btn.closest('tr').querySelectorAll('input').forEach(function (i) { i.value = i.name === 'item_qty[]' ? '1' : ''; });
				}
				recalc();
			}
		});
		var addBtn = document.querySelector('[data-add-row]');
		if (addBtn) addBtn.addEventListener('click', addRow);
		if (!tbody.querySelector('tr')) addRow();
		recalc();
	}

	// Expense GST preview
	var expAmt = document.querySelector('[data-expense-amount]');
	if (expAmt) {
		var expGst = document.querySelector('[data-expense-gst]');
		var out = document.querySelector('[data-expense-total]');
		var upd = function () {
			var a = parseFloat(expAmt.value) || 0, g = parseFloat(expGst.value) || 0;
			var gst = r2(a * g / 100);
			out.textContent = 'GST ' + inr(gst) + ' · Total ' + inr(r2(a + gst));
		};
		expAmt.addEventListener('input', upd); expGst.addEventListener('change', upd); upd();
	}

	// Client → site dependent select (filters options by data-client)
	document.querySelectorAll('select[data-client-filter]').forEach(function (clientSel) {
		var target = document.querySelector(clientSel.dataset.clientFilter);
		if (!target) return;
		var apply = function () {
			var c = clientSel.value;
			Array.prototype.forEach.call(target.options, function (o) {
				if (!o.value) return;
				o.hidden = c !== '' && o.dataset.client !== c;
			});
			var sel = target.selectedOptions[0];
			if (sel && sel.hidden) target.value = '';
		};
		clientSel.addEventListener('change', apply); apply();
	});

	// Day labour account form: toggle bank vs UPI fields
	var accType = document.querySelector('[data-labour-account-type]');
	if (accType) {
		var toggleAcc = function () {
			var upi = accType.value === 'upi';
			document.querySelectorAll('.labour-acc-bank').forEach(function (el) { el.hidden = upi; });
			document.querySelectorAll('.labour-acc-upi').forEach(function (el) { el.hidden = !upi; });
			['bank_name', 'account_number', 'ifsc'].forEach(function (id) {
				var inp = document.getElementById(id);
				if (inp) inp.required = !upi;
			});
			var upiInp = document.getElementById('upi_id');
			if (upiInp) upiInp.required = upi;
		};
		accType.addEventListener('change', toggleAcc);
		toggleAcc();
	}

	// Labour payment form: suggest mode from selected account type
	var advAcc = document.querySelector('[data-labour-advance-account]');
	var advMode = document.querySelector('[data-labour-advance-mode]');
	if (advAcc && advMode) {
		advAcc.addEventListener('change', function () {
			var opt = advAcc.selectedOptions[0];
			if (!opt || !opt.value) return;
			var t = opt.getAttribute('data-account-type');
			if (t === 'upi') advMode.value = 'upi';
			else if (t === 'bank') advMode.value = 'bank_transfer';
		});
	}

	// Day labour work form: live total = days × daily rate
	function labourTotal() {
		var days = document.querySelector('[data-labour-calc="days"]');
		var rate = document.querySelector('[data-labour-calc="rate"]');
		var out = document.getElementById('labour-total');
		if (!days || !rate || !out) return;
		function run() {
			var d = parseFloat(days.value), r = parseFloat(rate.value);
			if (!isFinite(d) || !isFinite(r) || d < 0 || r < 0) {
				out.textContent = '—';
				return;
			}
			out.textContent = inr(Math.round(d * r * 100) / 100);
		}
		days.addEventListener('input', run);
		rate.addEventListener('input', run);
		run();
	}
	labourTotal();

	// Charts: <canvas data-chart='{"type":..,"data":..}'>
	if (window.Chart) {
		Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
		Chart.defaults.color = '#6b7489';
		document.querySelectorAll('canvas[data-chart]').forEach(function (c) {
			var cfg = JSON.parse(c.dataset.chart);
			cfg.options = cfg.options || {};
			cfg.options.responsive = true;
			cfg.options.maintainAspectRatio = false;
			cfg.options.plugins = cfg.options.plugins || {};
			cfg.options.plugins.tooltip = { callbacks: { label: function (ctx) {
				var v = ctx.parsed && typeof ctx.parsed === 'object' ? (ctx.parsed.y !== undefined ? ctx.parsed.y : ctx.parsed) : ctx.parsed;
				return (ctx.dataset.label ? ctx.dataset.label + ': ' : (ctx.label ? ctx.label + ': ' : '')) + inr(+v);
			} } };
			if (cfg.type === 'bar' || cfg.type === 'line') {
				cfg.options.scales = cfg.options.scales || { y: { beginAtZero: true, ticks: { callback: function (v) { return inr(v).replace('.00', ''); } }, grid: { color: '#eef0f6' } }, x: { grid: { display: false } } };
			}
			new Chart(c, cfg);
		});
	}
})();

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
