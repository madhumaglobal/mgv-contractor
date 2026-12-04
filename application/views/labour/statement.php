<?php defined('BASEPATH') OR exit('No direct script access allowed');
$m = function ($n) use ($sym) { return inr($n, $sym); };
$fmt_days = function ($d) {
	$d = (float) $d;
	return rtrim(rtrim(number_format($d, 2, '.', ''), '0'), '.') ?: '0';
};
$q = array('from' => $from, 'to' => $to);
$fy = (int) date('n') >= 4 ? (int) date('Y') : (int) date('Y') - 1;
$presets = array(
	'This month' => array(date('Y-m-01'), date('Y-m-d')),
	'Last month' => array(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))),
	'This FY' => array($fy.'-04-01', date('Y-m-d')),
	'Last FY' => array(($fy - 1).'-04-01', $fy.'-03-31'),
);
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Labour statement · <?= e($l['name']) ?></title>
<style>
	@page { size: A4; margin: 14mm 12mm; }
	* { box-sizing: border-box; }
	body { font-family: <?= $pdf ? '"DejaVu Sans", sans-serif' : 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif' ?>; color: #1f2937; font-size: <?= $pdf ? '9.5pt' : '13px' ?>; margin: 0; background: <?= $pdf ? '#fff' : '#eef0f5' ?>; }
	.sheet { background: #fff; max-width: 820px; margin: <?= $pdf ? '0' : '24px auto' ?>; padding: <?= $pdf ? '0' : '36px 40px' ?>; <?= $pdf ? '' : 'box-shadow: 0 10px 30px rgba(0,0,0,.08); border-radius: 10px;' ?> }
	table { width: 100%; border-collapse: collapse; }
	.top td { vertical-align: top; }
	.brand { font-size: 17pt; font-weight: bold; color: #111827; }
	.muted { color: #6b7280; }
	.doc-title { margin: 0; font-size: 14pt; font-weight: bold; letter-spacing: .5px; color: #4338ca; text-align: right; }
	.meta td { padding: 2px 0; }
	.meta td.k { color: #6b7280; text-align: right; padding-right: 8px; }
	.meta td.v { text-align: right; font-weight: bold; width: 1%; white-space: nowrap; }
	.box { border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 12px; vertical-align: top; }
	.lbl { font-size: 7.5pt; text-transform: uppercase; letter-spacing: .6px; color: #6b7280; font-weight: bold; margin-bottom: 3px; }
	table.items { table-layout: fixed; width: 100%; }
	.items th { background: #f3f4f6; color: #374151; font-size: 8pt; text-transform: uppercase; letter-spacing: .4px; padding: 7px 6px; text-align: left; border-bottom: 1px solid #d1d5db; vertical-align: bottom; }
	.items td, .items tfoot td { padding: 7px 6px; border-bottom: 1px solid #eceef2; vertical-align: top; text-align: left; }
	.items tfoot td { border-bottom: 0; border-top: 1px solid #d1d5db; background: #fafafa; }
	.items th.r, .items td.r, .items tfoot td.r { text-align: right; white-space: nowrap; }
	.r { text-align: right; white-space: nowrap; }
	.section { margin-top: 18px; }
	.section-title { font-size: 10pt; font-weight: bold; color: #111827; margin: 0 0 8px; padding-bottom: 4px; border-bottom: 2px solid #e5e7eb; }
	.kpi { width: 100%; margin-top: 14px; }
	.kpi td { border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 12px; text-align: center; width: 33.33%; }
	.kpi .k { font-size: 7.5pt; text-transform: uppercase; letter-spacing: .5px; color: #6b7280; font-weight: bold; }
	.kpi .v { font-size: 13pt; font-weight: bold; margin-top: 2px; }
	.small { font-size: 8pt; }
	.sign { text-align: right; padding-top: 36px; }
	.toolbar { max-width: 820px; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap; align-items: center; }
	.toolbar a, .toolbar button, .toolbar .btn { font: inherit; padding: 8px 14px; border-radius: 8px; border: 1px solid #c7c9f7; background: #fff; color: #3730a3; text-decoration: none; cursor: pointer; }
	.toolbar button, .toolbar .btn-primary, .toolbar a.btn-primary { background: #4f46e5; color: #fff; border-color: #4f46e5; }
	.filters { max-width: 820px; margin: 12px auto 0; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px 14px; display: flex; flex-wrap: wrap; gap: 10px; align-items: end; }
	.filters label { display: block; font-size: 11px; font-weight: 600; color: #6b7280; margin-bottom: 3px; }
	.filters input { font: inherit; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 8px; min-height: 38px; }
	.filters button, .filters .btn-primary {
		font: inherit;
		padding: 8px 16px;
		min-height: 38px;
		border-radius: 8px;
		border: 1px solid #4f46e5;
		background: #4f46e5;
		color: #fff;
		font-weight: 600;
		cursor: pointer;
	}
	.filters button:hover, .filters .btn-primary:hover { background: #4338ca; border-color: #4338ca; }
	.presets { max-width: 820px; margin: 8px auto 0; display: flex; flex-wrap: wrap; gap: 6px; }
	.presets a { font-size: 12px; padding: 4px 10px; border-radius: 6px; background: #fff; border: 1px solid #e5e7eb; color: #374151; text-decoration: none; }
	.photo { width: 56px; height: 56px; border-radius: 8px; object-fit: cover; border: 1px solid #e5e7eb; }
	.foot { margin-top: 18px; color: #6b7280; font-size: 8pt; border-top: 1px solid #e5e7eb; padding-top: 8px; }
	.empty { text-align: center; color: #9ca3af; padding: 14px; }
	@media print { body { background: #fff; } .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; } .toolbar, .filters, .presets { display: none !important; } }
	.sheet, .sheet td, .sheet th, .box { word-wrap: break-word; overflow-wrap: break-word; }
	.sheet td.r, .sheet th.r { word-wrap: normal; overflow-wrap: normal; }
</style>
</head>
<body>
<?php if ( ! $pdf): ?>
<nav class="toolbar" aria-label="Statement actions">
	<a href="<?= site_url('labour/'.$l['id']) ?>">← Back</a>
	<a class="btn-primary" href="<?= site_url('labour/pdf/'.$l['id'].'?'.http_build_query($q + array('download' => 1))) ?>">Download PDF</a>
	<button type="button" onclick="window.print()">Print</button>
</nav>
<form class="filters" method="get" action="<?= site_url('labour/statement/'.$l['id']) ?>">
	<div>
		<label for="from">From</label>
		<input type="date" id="from" name="from" value="<?= e($from) ?>" required>
	</div>
	<div>
		<label for="to">To</label>
		<input type="date" id="to" name="to" value="<?= e($to) ?>" required>
	</div>
	<div>
		<button class="btn-primary" type="submit">Apply period</button>
	</div>
</form>
<div class="presets">
	<?php foreach ($presets as $lbl => $p):
		$pq = array('from' => $p[0], 'to' => $p[1]);
	?>
		<a href="<?= site_url('labour/statement/'.$l['id'].'?'.http_build_query($pq)) ?>"><?= e($lbl) ?></a>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<?= $pdf ? '<div class="sheet">' : '<main class="sheet">' ?>
	<table class="top"><tr>
		<td style="width:58%">
			<?php if ($logo_src): ?><img src="<?= e($logo_src) ?>" alt="" style="max-height:52px; max-width:180px; margin-bottom:6px"><br><?php endif; ?>
			<div class="brand"><?= e(setting('company_name', 'Company')) ?></div>
			<div class="muted small">
				<?= nl2br(e(setting('company_address', ''))) ?><?= setting('company_address') ? '<br>' : '' ?>
				<?= e(trim(setting('company_city', '').' '.setting('company_pincode', ''))) ?>
				<?php if (setting('company_phone') OR setting('company_email')): ?><br><?= e(implode(' · ', array_filter(array(setting('company_phone'), setting('company_email'))))) ?><?php endif; ?>
			</div>
		</td>
		<td style="width:42%">
			<h1 class="doc-title">LABOUR STATEMENT</h1>
			<table class="meta" style="margin-top:6px">
				<tr><td class="k">Period</td><td class="v"><?= e(fmt_date($from)) ?> – <?= e(fmt_date($to)) ?></td></tr>
				<tr><td class="k">Generated</td><td class="v"><?= e(fmt_date(substr($generated_at, 0, 10))) ?></td></tr>
				<tr><td class="k">By</td><td class="v"><?= e($generated_by) ?></td></tr>
			</table>
		</td>
	</tr></table>

	<table style="margin-top:16px"><tr>
		<td class="box" style="width:<?= $photo_src ? '70%' : '100%' ?>">
			<div class="lbl">Labourer</div>
			<div style="font-size:12pt; font-weight:bold"><?= e($l['name']) ?></div>
			<div class="small muted" style="margin-top:4px">
				Mobile: <strong><?= e($l['mobile']) ?></strong><br>
				<?php if ($l['address']): ?>Address: <?= nl2br(e($l['address'])) ?><br><?php endif; ?>
				Status: <?= (int) $l['is_active'] === 1 ? 'Active' : 'Inactive' ?>
			</div>
			<?php if ($accounts): ?>
				<div class="small" style="margin-top:8px">
					<div class="lbl">Payment accounts</div>
					<?php foreach ($accounts as $acc): ?>
						<div><?= e(Labour_account_model::display($acc)) ?><?= (int) $acc['is_primary'] === 1 ? ' (primary)' : '' ?></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</td>
		<?php if ($photo_src): ?>
		<td class="box" style="width:30%; text-align:center">
			<div class="lbl">Photo</div>
			<img class="photo" src="<?= e($photo_src) ?>" alt="Photo of <?= e($l['name']) ?>">
		</td>
		<?php endif; ?>
	</tr></table>

	<table class="kpi"><tr>
		<td>
			<div class="k">Earned wages</div>
			<div class="v"><?= e($m($totals['earned'])) ?></div>
			<div class="small muted"><?= e($fmt_days($totals['days'])) ?> day(s) · <?= (int) $totals['work_count'] ?> month(s)</div>
		</td>
		<td>
			<div class="k">Payments</div>
			<div class="v"><?= e($m($totals['paid'])) ?></div>
			<div class="small muted"><?= (int) $totals['payment_count'] ?> payment(s)</div>
		</td>
		<td>
			<div class="k">Payable</div>
			<div class="v" style="color:<?= $totals['payable'] >= 0 ? '#15803d' : '#b91c1c' ?>"><?= e($m($totals['payable'])) ?></div>
			<div class="small muted">Earned − payments in period</div>
		</td>
	</tr></table>

	<div class="section">
		<h2 class="section-title">Work months</h2>
		<table class="items">
			<colgroup>
				<col style="width:16%">
				<col style="width:40%">
				<col style="width:12%">
				<col style="width:16%">
				<col style="width:16%">
			</colgroup>
			<thead>
				<tr>
					<th>Month</th>
					<th>Site / client</th>
					<th class="r">Days</th>
					<th class="r">Daily</th>
					<th class="r">Total</th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ($work as $w): ?>
				<tr>
					<td><?= e(date('M Y', strtotime($w['work_month']))) ?></td>
					<td><?= e($w['site_name']) ?><div class="small muted"><?= e($w['client_name']) ?></div></td>
					<td class="r"><?= e($fmt_days($w['days_worked'])) ?></td>
					<td class="r"><?= e($m($w['daily_rate'])) ?></td>
					<td class="r"><strong><?= e($m($w['total_amount'])) ?></strong></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $work): ?><tr><td colspan="5" class="empty">No work months in this period</td></tr><?php endif; ?>
			</tbody>
			<?php if ($work): ?>
			<tfoot>
				<tr>
					<td colspan="2"><strong>Total</strong></td>
					<td class="r"><strong><?= e($fmt_days($totals['days'])) ?></strong></td>
					<td class="r"></td>
					<td class="r"><strong><?= e($m($totals['earned'])) ?></strong></td>
				</tr>
			</tfoot>
			<?php endif; ?>
		</table>
	</div>

	<div class="section">
		<h2 class="section-title">Payments</h2>
		<table class="items">
			<colgroup>
				<col style="width:14%">
				<col style="width:26%">
				<col style="width:30%">
				<col style="width:14%">
				<col style="width:16%">
			</colgroup>
			<thead>
				<tr>
					<th>Date</th>
					<th>Site</th>
					<th>Paid to</th>
					<th>Mode</th>
					<th class="r">Amount</th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ($payments as $a):
				$paid_to = ! empty($a['account_id']) ? Labour_account_model::display(array(
					'type' => $a['account_type'], 'label' => $a['account_label'],
					'bank_name' => $a['bank_name'], 'account_number' => $a['account_number'],
					'upi_id' => $a['upi_id'], 'ifsc' => isset($a['ifsc']) ? $a['ifsc'] : '',
				)) : '—';
			?>
				<tr>
					<td><?= e(fmt_date($a['advance_date'])) ?></td>
					<td><?= e($a['site_name']) ?><div class="small muted"><?= e($a['client_name']) ?></div></td>
					<td class="small"><?= e($paid_to) ?><?php if ($a['reference']): ?><div class="muted">Ref: <?= e($a['reference']) ?></div><?php endif; ?></td>
					<td><?= e(mode_label($a['mode'])) ?></td>
					<td class="r"><strong><?= e($m($a['amount'])) ?></strong></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $payments): ?><tr><td colspan="5" class="empty">No payments in this period</td></tr><?php endif; ?>
			</tbody>
			<?php if ($payments): ?>
			<tfoot>
				<tr>
					<td colspan="4"><strong>Total payments</strong></td>
					<td class="r"><strong><?= e($m($totals['paid'])) ?></strong></td>
				</tr>
			</tfoot>
			<?php endif; ?>
		</table>
	</div>

	<table style="margin-top:16px"><tr>
		<td class="box" style="width:55%">
			<div class="lbl">Summary</div>
			<table class="meta" style="width:100%">
				<tr><td class="k" style="text-align:left">Earned wages</td><td class="v"><?= e($m($totals['earned'])) ?></td></tr>
				<tr><td class="k" style="text-align:left">Less: payments</td><td class="v"><?= e($m($totals['paid'])) ?></td></tr>
				<tr><td class="k" style="text-align:left; font-weight:bold; color:#111827">Balance payable</td><td class="v" style="font-size:12pt"><?= e($m($totals['payable'])) ?></td></tr>
			</table>
			<div class="small muted" style="margin-top:8px">Payable is for this period only (earned − payments between the dates above).</div>
		</td>
		<td style="width:10%"></td>
		<td style="width:35%" class="sign">
			<div class="muted small">Authorised signatory</div>
			<div style="border-top:1px solid #9ca3af; margin-top:48px; padding-top:6px"><?= e(setting('company_name', '')) ?></div>
		</td>
	</tr></table>

	<div class="foot">
		Generated on <?= e($generated_at) ?> by <?= e($generated_by) ?>.
		Amounts in INR<?= $pdf ? ' ('.$sym.')' : '' ?>.
	</div>
<?= $pdf ? '</div>' : '</main>' ?>
</body>
</html>
