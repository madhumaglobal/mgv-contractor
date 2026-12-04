<?php defined('BASEPATH') OR exit('No direct script access allowed');
$m = function ($n) use ($sym) { return inr($n, $sym); };
// CI-026: item amounts print without the currency symbol (it is in the column header) and
// very long figures (crore and up) use a smaller font so neighbouring columns keep a gap.
$nc = function ($n) { return strlen(inr_number($n)) > 14 ? 'r long-num' : 'r'; };
$is_inv = $kind === 'invoices';
$b = doc_buyer($doc);
// CI-016: issued documents print the seller frozen at issue time; drafts print today's settings.
list($seller, $title) = Billing_rules::print_identity($doc, $is_inv, get_instance()->Setting_model->all());
$co = function ($k) use ($seller) { return isset($seller[$k]) ? $seller[$k] : ''; };
$site = doc_site($doc);
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($label.' '.$doc['number']) ?></title>
<style>
	@page { size: A4; margin: 14mm 12mm; }
	* { box-sizing: border-box; }
	body { font-family: <?= $pdf ? '"DejaVu Sans", sans-serif' : 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif' ?>; color: #1f2937; font-size: <?= $pdf ? '9.5pt' : '13px' ?>; margin: 0; background: <?= $pdf ? '#fff' : '#eef0f5' ?>; }
	.sheet { background: #fff; max-width: 820px; margin: <?= $pdf ? '0' : '24px auto' ?>; padding: <?= $pdf ? '0' : '36px 40px' ?>; <?= $pdf ? '' : 'box-shadow: 0 10px 30px rgba(0,0,0,.08); border-radius: 10px;' ?> }
	table { width: 100%; border-collapse: collapse; }
	.top td { vertical-align: top; }
	.brand { font-size: 17pt; font-weight: bold; color: #111827; }
	.muted { color: #6b7280; }
	.doc-title { margin: 0; font-size: 15pt; font-weight: bold; letter-spacing: 1px; color: #4338ca; text-align: right; }
	.meta td { padding: 2px 0; }
	.meta td.k { color: #6b7280; text-align: right; padding-right: 8px; }
	.meta td.v { text-align: right; font-weight: bold; width: 1%; white-space: nowrap; }
	.box { border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 12px; vertical-align: top; }
	.lbl { font-size: 7.5pt; text-transform: uppercase; letter-spacing: .6px; color: #6b7280; font-weight: bold; margin-bottom: 3px; }
	.items th { background: #f3f4f6; color: #374151; font-size: 8pt; text-transform: uppercase; letter-spacing: .4px; padding: 7px 6px; text-align: left; border-bottom: 1px solid #d1d5db; }
	.items td { padding: 7px 6px; border-bottom: 1px solid #eceef2; vertical-align: top; }
	.r { text-align: right; white-space: nowrap; }
	.tot td { padding: 4px 6px; }
	.tot .grand td { border-top: 2px solid #111827; font-weight: bold; font-size: 11pt; padding-top: 7px; }
	.small { font-size: 8pt; }
	.bd td, .bd th { border: 1px solid #e5e7eb; padding: 4px 6px; font-size: 8pt; }
	.bd th { background: #f9fafb; }
	.sign { text-align: right; padding-top: 40px; }
	.toolbar { max-width: 820px; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; }
	.toolbar a, .toolbar button { font: inherit; padding: 8px 14px; border-radius: 8px; border: 1px solid #c7c9f7; background: #fff; color: #3730a3; text-decoration: none; cursor: pointer; }
	.toolbar button { background: #4f46e5; color: #fff; border-color: #4f46e5; }
	.stamp { display: inline-block; padding: 3px 10px; border: 2px solid; border-radius: 4px; font-weight: bold; font-size: 9pt; letter-spacing: 1px; text-transform: uppercase; }
	@media print { body { background: #fff; } .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; } .toolbar { display: none; } }
<?php if ( ! $pdf): /* screen only; Dompdf ignores this */ ?>
	.items-wrap { overflow-x: auto; position: relative; }
	.items-wrap:focus-visible { outline: 3px solid #4f46e5; outline-offset: 2px; }
	@media (max-width: 600px) {
		.sheet { padding: 18px 14px; margin: 0; border-radius: 0; }
		.toolbar { padding: 0 10px; flex-wrap: wrap; }
		.stack > tbody > tr > td, .stack > tr > td { display: block; width: 100% !important; }
		.stack > tbody > tr > td + td { margin-top: 10px; }
		.doc-title, .meta td.k, .meta td.v, .sign { text-align: left; }
		.meta td.v { width: auto; }
		.items { font-size: 11px; }
		.items th, .items td { padding: 6px 4px; }
	}
<?php endif; ?>
	/* CI-020 / CI-022: long URLs / e-mail addresses wrap inside the sheet, ordinary
	   words never break mid-word. break-word does not shrink min-content; the
	   layout tables use table-layout:fixed so their percentage widths hold and a
	   long token wraps inside its column (screen and Dompdf). */
	.sheet, .sheet td, .sheet th, .box, .lbl { word-wrap: break-word; overflow-wrap: break-word; }
	.sheet td.r, .sheet th.r, .items .r { word-wrap: normal; overflow-wrap: normal; }
	table.stack { table-layout: fixed; }
	table.items, table.pay { table-layout: fixed; }
<?php if ($pdf): ?>
	/* CI-024: lakh/crore amounts fit their columns with a clear gap (Dompdf) */
	.items td.r { font-size: 8pt; }
	.items td.long-num { font-size: 7pt; }
	.items th, .items td { padding-left: 4px; padding-right: 4px; }
	.items td.r, .items th.r { padding-left: 6px; }
<?php endif; ?>
<?php if ( ! $pdf): ?>
	/* on a phone the items table keeps readable columns and scrolls inside .items-wrap */
	table.items { min-width: 600px; }
	.items td.long-num { font-size: .92em; }
<?php endif; ?>
</style>
</head>
<body>
<?php if ( ! $pdf): ?>
<nav class="toolbar" aria-label="Document actions">
	<a href="<?= site_url($kind.'/'.$doc['id']) ?>">← Back</a>
	<a href="<?= site_url($kind.'/pdf/'.$doc['id'].'?download=1') ?>">Download PDF</a>
	<button type="button" data-print>Print</button>
</nav>
<?php endif; ?>
<?= $pdf ? '<div class="sheet">' : '<main class="sheet">' ?>
	<table class="top stack"><tr>
		<td style="width:60%">
			<?php if ($logo_src): ?><img src="<?= e($logo_src) ?>" alt="" style="max-height:56px; max-width:200px; margin-bottom:6px"><br><?php endif; ?>
			<div class="brand"><?= e($co('company_name')) ?></div>
			<div class="muted small">
				<?= nl2br(e($co('company_address'))) ?><?= $co('company_address') ? '<br>' : '' ?>
				<?= e(trim($co('company_city').' '.$co('company_pincode'))) ?><?= $co('company_state') ? ', '.e(state_name($co('company_state'))) : '' ?><br>
				<?php if ($co('company_gstin')): ?>GSTIN: <strong><?= e($co('company_gstin')) ?></strong><br><?php endif; ?>
				<?php if ($co('company_pan')): ?>PAN: <?= e($co('company_pan')) ?><br><?php endif; ?>
				<?= e(implode(' · ', array_filter(array($co('company_phone'), $co('company_email'), $co('company_website'))))) ?>
			</div>
		</td>
		<td style="width:40%">
			<h1 class="doc-title"><?= e($title) ?></h1>
			<table class="meta" style="margin-top:6px">
				<tr><td class="k">Number</td><td class="v"><?= e($doc['number']) ?></td></tr>
				<tr><td class="k">Date</td><td class="v"><?= e(fmt_date($is_inv ? $doc['invoice_date'] : $doc['quote_date'])) ?></td></tr>
				<tr><td class="k"><?= $is_inv ? 'Due date' : 'Valid until' ?></td><td class="v"><?= e(fmt_date($is_inv ? $doc['due_date'] : $doc['valid_until'])) ?></td></tr>
				<tr><td class="k">Place of supply</td><td class="v"><?= e(state_name($doc['place_of_supply'])) ?> (<?= e($doc['place_of_supply']) ?>)</td></tr>
			</table>
			<?php if ($is_inv && in_array($doc['status'], array('paid', 'cancelled', 'draft'), TRUE)): $c = $doc['status'] === 'paid' ? '#15803d' : ($doc['status'] === 'draft' ? '#6b7280' : '#b91c1c'); ?>
				<div style="text-align:right; margin-top:8px"><span class="stamp" style="color:<?= e($c) ?>; border-color:<?= e($c) ?>"><?= e($doc['status']) ?></span></div>
			<?php endif; ?>
		</td>
	</tr></table>

	<table class="stack" style="margin-top:16px"><tr>
		<td class="box" style="width:50%">
			<div class="lbl">Bill to</div>
			<strong><?= e($b['company'] ?: $b['name']) ?></strong><br>
			<?php if ($b['company']): ?><?= e($b['name']) ?><br><?php endif; ?>
			<span class="small"><?= $b['address'] ? nl2br(e($b['address'])).'<br>' : '' ?><?= e(implode(', ', array_filter(array(trim($b['city'].' '.$b['pincode']), $b['state'] ? state_name($b['state']) : '')))) ?><br>
			GSTIN: <?= e($b['gstin'] ?: 'Unregistered') ?></span>
		</td>
		<td style="width:2%"></td>
		<td class="box" style="width:48%">
			<div class="lbl">Site / project</div>
			<strong><?= e($site['name']) ?></strong><br>
			<span class="small"><?= e($site['domain']) ?><?= $site['domain'] && $site['address'] ? '<br>' : '' ?><?= nl2br(e($site['address'])) ?></span>
		</td>
	</tr></table>

	<div class="items-wrap" data-scroll-label="Line items"><table class="items" style="margin-top:16px">
		<thead><tr><th style="width:4%">#</th><th style="width:35%">Description</th><th class="r" style="width:9%">Qty</th><th class="r" style="width:14%">Rate (<?= e(trim($sym)) ?>)</th><th class="r" style="width:6%">GST</th><th class="r" style="width:16%">Taxable (<?= e(trim($sym)) ?>)</th><th class="r" style="width:16%">Amount (<?= e(trim($sym)) ?>)</th></tr></thead>
		<tbody>
		<?php foreach ($doc['items'] as $n => $it): ?>
			<tr>
				<td><?= $n + 1 ?></td>
				<td><?= e($it['description']) ?></td>
				<td class="r"><?= e(rtrim(rtrim($it['qty'], '0'), '.')) ?> <?= e($it['unit']) ?></td>
				<td class="<?= $nc($it['rate']) ?>"><?= e(inr_number($it['rate'])) ?></td>
				<td class="r"><?= e((float) $it['gst_rate']) ?>%</td>
				<td class="<?= $nc($it['taxable_amount']) ?>"><?= e(inr_number($it['taxable_amount'])) ?></td>
				<td class="<?= $nc($it['taxable_amount'] + $it['tax_amount']) ?>"><?= e(inr_number($it['taxable_amount'] + $it['tax_amount'])) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>

	<table class="stack" style="margin-top:12px"><tr>
		<td style="width:56%; vertical-align:top; padding-right:12px">
			<table class="bd">
				<tr><th>GST rate</th><th class="r">Taxable</th><?php if ($doc['is_interstate']): ?><th class="r">IGST</th><?php else: ?><th class="r">CGST</th><th class="r">SGST</th><?php endif; ?></tr>
				<?php foreach ($breakup as $b): ?>
				<tr><td><?= e((float) $b['rate']) ?>%<?= $doc['is_interstate'] ? '' : ' ('.e((float) $b['rate'] / 2).'% + '.e((float) $b['rate'] / 2).'%)' ?></td><td class="r"><?= e($m($b['taxable'])) ?></td><?php if ($doc['is_interstate']): ?><td class="r"><?= e($m($b['igst'])) ?></td><?php else: ?><td class="r"><?= e($m($b['cgst'])) ?></td><td class="r"><?= e($m($b['sgst'])) ?></td><?php endif; ?></tr>
				<?php endforeach; ?>
			</table>
			<p class="small" style="margin-top:10px"><strong>Amount in words:</strong> <?= e(amount_in_words($doc['total'])) ?></p>
		</td>
		<td style="width:44%; vertical-align:top">
			<table class="tot">
				<tr><td>Subtotal</td><td class="r"><?= e($m($doc['subtotal'])) ?></td></tr>
				<?php if ($doc['discount'] > 0): ?><tr><td>Discount</td><td class="r">−<?= e($m($doc['discount'])) ?></td></tr><?php endif; ?>
				<tr><td>Taxable value</td><td class="r"><?= e($m($doc['taxable_amount'])) ?></td></tr>
				<?php if ($doc['is_interstate']): ?>
					<tr><td>IGST</td><td class="r"><?= e($m($doc['igst'])) ?></td></tr>
				<?php else: ?>
					<tr><td>CGST</td><td class="r"><?= e($m($doc['cgst'])) ?></td></tr>
					<tr><td>SGST</td><td class="r"><?= e($m($doc['sgst'])) ?></td></tr>
				<?php endif; ?>
				<tr class="grand"><td>Total</td><td class="r"><?= e($m($doc['total'])) ?></td></tr>
				<?php if ($is_inv && $doc['status'] !== 'draft'): ?>
					<tr><td class="muted">Paid</td><td class="r muted"><?= e($m($doc['amount_paid'])) ?></td></tr>
					<tr><td><strong>Balance due</strong></td><td class="r"><strong><?= e($m($doc['balance_due'])) ?></strong></td></tr>
				<?php endif; ?>
			</table>
		</td>
	</tr></table>

	<?php if ($is_inv && $payments): ?>
	<div class="lbl" style="margin-top:14px">Payments received</div>
	<table class="bd pay"><tr><th style="width:20%">Date</th><th style="width:22%">Mode</th><th style="width:36%">Reference</th><th class="r" style="width:22%">Amount</th></tr>
		<?php foreach ($payments as $p): ?><tr><td><?= e(fmt_date($p['payment_date'])) ?></td><td><?= e(mode_label($p['mode'])) ?></td><td><?= e($p['reference']) ?></td><td class="r"><?= e($m($p['amount'])) ?></td></tr><?php endforeach; ?>
	</table>
	<?php endif; ?>

	<table class="stack" style="margin-top:16px"><tr>
		<td style="width:60%; vertical-align:top" class="small">
			<?php if ($doc['notes']): ?><div class="lbl">Notes</div><div><?= nl2br(e($doc['notes'])) ?></div><br><?php endif; ?>
			<?php if ($doc['terms']): ?><div class="lbl">Terms &amp; conditions</div><div><?= nl2br(e($doc['terms'])) ?></div><br><?php endif; ?>
			<?php if ($is_inv && ($co('bank_account_number') OR $co('upi_id'))): ?>
				<div class="lbl">Payment details</div>
				<div>
					<?php if ($co('bank_account_number')): ?>
					<?= e($co('bank_account_name')) ?><br>
					<?= e($co('bank_name')) ?><?= $co('bank_branch') ? ', '.e($co('bank_branch')) : '' ?><br>
					A/c: <?= e($co('bank_account_number')) ?> · IFSC: <?= e($co('bank_ifsc')) ?><br>
					<?php endif; ?>
					<?php if ($co('upi_id')): ?>UPI: <?= e($co('upi_id')) ?><?php endif; ?>
				</div>
			<?php endif; ?>
		</td>
		<td style="width:40%" class="sign small">
			For <strong><?= e($co('company_name')) ?></strong><br><br><br><br>
			Authorised signatory
		</td>
	</tr></table>
	<p class="muted small" style="text-align:center; margin-top:18px">This is a computer-generated document.</p>
<?= $pdf ? '</div>' : '</main>' ?>
<?php if ( ! $pdf): ?><script src="<?= base_url('assets/js/print.js?v=4') ?>"></script><?php endif; ?>
</body>
</html>
