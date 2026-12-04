<?php defined('BASEPATH') OR exit('No direct script access allowed');
$q = $f; $q['r'] = $r;
$fy = (int) date('n') >= 4 ? (int) date('Y') : (int) date('Y') - 1;
$presets = array(
	'This month' => array(date('Y-m-01'), date('Y-m-d')),
	'Last month' => array(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))),
	'This FY' => array($fy.'-04-01', date('Y-m-d')),
	'Last FY' => array(($fy - 1).'-04-01', $fy.'-03-31'),
);
$chart = function ($cfg, $label) { return '<div class="chart-box"><canvas role="img" aria-label="'.e($label).'" data-chart="'.e(json_encode($cfg)).'"></canvas></div>'; };
$palette = array('#6366f1', '#22c55e', '#f59e0b', '#ef4444', '#06b6d4', '#8b5cf6', '#ec4899', '#84cc16', '#64748b', '#14b8a6');
$report_title = $reports[$r][0];
$report_desc = isset($reports[$r][2]) ? $reports[$r][2] : '';
$period_label = $r === 'aging'
	? 'As of '.fmt_date($f['to'])
	: fmt_date($f['from']).' – '.fmt_date($f['to']);
?>
<div class="reports-layout">
	<nav class="reports-nav" aria-label="Report list">
		<ul class="reports-nav-list">
			<?php foreach ($reports as $k => $meta):
				$qq = $q; $qq['r'] = $k;
				$active = $k === $r;
			?>
				<li>
					<a class="<?= $active ? 'active' : '' ?>" href="?<?= e(http_build_query($qq)) ?>"<?= $active ? ' aria-current="page"' : '' ?> title="<?= e(isset($meta[2]) ? $meta[2] : $meta[0]) ?>">
						<span class="nav-ico" aria-hidden="true"><i class="bi <?= e($meta[1]) ?>"></i></span>
						<span class="nav-label"><?= e($meta[0]) ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>

	<div class="reports-main">
		<div class="page-head">
			<div>
				<h2><?= e($report_title) ?></h2>
				<div class="sub"><?= e($period_label) ?><?= $report_desc ? ' · '.e($report_desc) : '' ?> · draft and cancelled invoices are excluded</div>
			</div>
			<div class="actions">
				<a class="btn btn-outline-primary" href="<?= site_url('reports/csv?'.http_build_query($q)) ?>"><i class="bi bi-filetype-csv"></i> Export CSV</a>
			</div>
		</div>

		<div class="reports-filters">
			<form method="get" class="filters">
				<input type="hidden" name="r" value="<?= e($r) ?>">
				<div>
					<label class="form-label" for="from">From</label>
					<input class="form-control" type="date" id="from" name="from" value="<?= e($f['from']) ?>">
				</div>
				<div>
					<label class="form-label" for="to"><?= $r === 'aging' ? 'As of' : 'To' ?></label>
					<input class="form-control" type="date" id="to" name="to" value="<?= e($f['to']) ?>">
				</div>
				<div>
					<label class="form-label" for="client_id">Client</label>
					<select class="form-select" id="client_id" name="client_id" data-client-filter="#site_id">
						<option value="">All clients</option>
						<?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['client_id'] == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
					</select>
				</div>
				<div>
					<label class="form-label" for="site_id">Site</label>
					<select class="form-select" id="site_id" name="site_id">
						<option value="">All sites</option>
						<?php foreach ($sites as $s): ?><option value="<?= (int) $s['id'] ?>" data-client="<?= (int) $s['client_id'] ?>"<?= $f['site_id'] == $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
					</select>
				</div>
				<div>
					<button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel"></i> Apply</button>
				</div>
			</form>
			<div class="reports-presets" role="group" aria-label="Date presets">
				<?php foreach ($presets as $lbl => $p):
					$qq = $q; $qq['from'] = $p[0]; $qq['to'] = $p[1];
					$is_preset = $f['from'] === $p[0] && $f['to'] === $p[1];
				?>
					<a class="btn btn-sm btn-light<?= $is_preset ? ' active-preset' : '' ?>" href="?<?= e(http_build_query($qq)) ?>"><?= e($lbl) ?></a>
				<?php endforeach; ?>
			</div>
		</div>

<?php if ($r === 'site_pl'): $t = $data['totals']; ?>
	<div class="kpi-grid">
		<?php echo kpi_tile('Invoiced', inr($t['invoiced']), 'bi-receipt', 'primary'); ?>
		<?php echo kpi_tile('Received', inr($t['received']), 'bi-cash-coin', 'success'); ?>
		<?php echo kpi_tile('Expenses', inr($t['expenses']), 'bi-wallet2', 'warning'); ?>
		<?php echo kpi_tile('Profit', inr($t['profit']), 'bi-graph-up-arrow', $t['profit'] >= 0 ? 'success' : 'danger', 'Received − expenses'); ?>
	</div>
	<?php $rows = array_values(array_filter($data['rows'], function ($x) { return $x['invoiced'] || $x['received'] || $x['expenses']; })); ?>
	<div class="card mb-3"><div class="card-header"><i class="bi bi-bar-chart"></i> Received vs expenses by site</div><div class="card-body">
		<?= $chart(array('type' => 'bar', 'data' => array('labels' => array_column($rows, 'name'), 'datasets' => array(
			array('label' => 'Received', 'data' => array_column($rows, 'received'), 'backgroundColor' => '#22c55e', 'borderRadius' => 6),
			array('label' => 'Expenses', 'data' => array_column($rows, 'expenses'), 'backgroundColor' => '#f59e0b', 'borderRadius' => 6),
			array('label' => 'Profit', 'data' => array_column($rows, 'profit'), 'backgroundColor' => '#6366f1', 'borderRadius' => 6),
		))), 'Received, expenses and profit by site') ?>
	</div></div>
	<div class="card"><div class="table-responsive" data-scroll-label="Profit and loss by site"><table class="table table-hover align-middle table-stack">
		<thead><tr><th>Site</th><th>Client</th><th class="num">Invoiced</th><th class="num">GST</th><th class="num">Received</th><th class="num">Expenses</th><th class="num">Profit</th><th class="num">Margin</th></tr></thead>
		<tbody><?php foreach ($data['rows'] as $x): ?>
			<tr><td data-label="Site"><a class="row-link" href="<?= site_url('sites/'.$x['id']) ?>"><?= e($x['name']) ?></a></td><td data-label="Client"><?= e($x['client_name']) ?></td>
			<td data-label="Invoiced" class="num"><?= e(inr($x['invoiced'])) ?></td><td data-label="GST" class="num"><?= e(inr($x['tax'])) ?></td><td data-label="Received" class="num"><?= e(inr($x['received'])) ?></td><td data-label="Expenses" class="num"><?= e(inr($x['expenses'])) ?></td>
			<td data-label="Profit" class="num fw-semibold <?= $x['profit'] >= 0 ? 'text-profit' : 'text-loss' ?>"><?= e(inr($x['profit'])) ?></td><td data-label="Margin" class="num"><?= $x['margin'] === NULL ? '—' : e($x['margin']).'%' ?></td></tr>
		<?php endforeach; ?></tbody>
		<tfoot><tr><td colspan="2">Total</td><td class="num"><?= e(inr($t['invoiced'])) ?></td><td class="num"><?= e(inr($t['tax'])) ?></td><td class="num"><?= e(inr($t['received'])) ?></td><td class="num"><?= e(inr($t['expenses'])) ?></td><td class="num"><?= e(inr($t['profit'])) ?></td><td></td></tr></tfoot>
	</table></div></div>
	<p class="small text-muted mt-2">Invoiced counts issued invoices dated in the range; received counts payments dated in the range; expenses include GST paid.</p>

<?php elseif ($r === 'outstanding'): $t = $data['totals']; ?>
	<div class="kpi-grid">
		<?php echo kpi_tile('Invoiced', inr($t['invoiced']), 'bi-receipt', 'primary'); ?>
		<?php echo kpi_tile('Received', inr($t['received']), 'bi-cash-coin', 'success'); ?>
		<?php echo kpi_tile('Outstanding', inr($t['outstanding']), 'bi-hourglass-split', 'info'); ?>
		<?php echo kpi_tile('Of which overdue', inr($t['overdue']), 'bi-exclamation-octagon', 'danger'); ?>
	</div>
	<?php $rows = array_values(array_filter($data['rows'], function ($x) { return $x['outstanding'] > 0; })); ?>
	<?php if ($rows): ?><div class="card mb-3"><div class="card-header"><i class="bi bi-pie-chart"></i> Outstanding by client</div><div class="card-body">
		<?= $chart(array('type' => 'doughnut', 'data' => array('labels' => array_column($rows, 'name'), 'datasets' => array(array('data' => array_column($rows, 'outstanding'), 'backgroundColor' => array_slice($palette, 0, count($rows)))))), 'Outstanding by client') ?>
	</div></div><?php endif; ?>
	<div class="card"><div class="table-responsive" data-scroll-label="Outstanding by client"><table class="table table-hover align-middle table-stack">
		<thead><tr><th>Client</th><th class="num">Invoices</th><th class="num">Invoiced</th><th class="num">Received</th><th class="num">Outstanding</th><th class="num">Overdue</th></tr></thead>
		<tbody><?php foreach ($data['rows'] as $x): ?>
			<tr><td data-label="Client"><a class="row-link" href="<?= site_url('clients/'.$x['id']) ?>"><?= e($x['name']) ?></a></td><td data-label="Invoices" class="num"><?= (int) $x['invoice_count'] ?> <span class="text-muted small">(<?= (int) $x['open_count'] ?> open)</span></td>
			<td data-label="Invoiced" class="num"><?= e(inr($x['invoiced'])) ?></td><td data-label="Received" class="num"><?= e(inr($x['received'])) ?></td><td data-label="Outstanding" class="num fw-semibold"><?= e(inr($x['outstanding'])) ?></td><td data-label="Overdue" class="num text-danger"><?= e(inr($x['overdue'])) ?></td></tr>
		<?php endforeach; ?><?php if ( ! $data['rows']): ?><tr><td colspan="6" class="empty">No issued invoices in this range.</td></tr><?php endif; ?></tbody>
		<tfoot><tr><td colspan="2">Total</td><td class="num"><?= e(inr($t['invoiced'])) ?></td><td class="num"><?= e(inr($t['received'])) ?></td><td class="num"><?= e(inr($t['outstanding'])) ?></td><td class="num"><?= e(inr($t['overdue'])) ?></td></tr></tfoot>
	</table></div></div>
	<p class="small text-muted mt-2">Invoices dated in the range; balances are as of today.</p>

<?php elseif ($r === 'aging'): $t = $data['totals']; $b = $data['buckets']; ?>
	<div class="kpi-grid">
		<?php $tones = array('current' => 'info', 'b0_30' => 'warning', 'b31_60' => 'warning', 'b61_90' => 'danger', 'b90' => 'danger');
		foreach ($b as $k => $lbl) echo kpi_tile($lbl, inr($t[$k]), 'bi-calendar3', $tones[$k]); ?>
	</div>
	<div class="card mb-3"><div class="card-header"><i class="bi bi-bar-chart"></i> Open balance by age (as of <?= e(fmt_date($data['asof'])) ?>)</div><div class="card-body">
		<?= $chart(array('type' => 'bar', 'data' => array('labels' => array_values($b), 'datasets' => array(array('label' => 'Balance due', 'data' => array_values(array_intersect_key($t, $b)), 'backgroundColor' => array('#06b6d4', '#f59e0b', '#fb923c', '#ef4444', '#991b1b'), 'borderRadius' => 6))), 'options' => array('plugins' => array('legend' => array('display' => FALSE)))), 'Aging buckets') ?>
	</div></div>
	<div class="card mb-3"><div class="card-header">By client</div><div class="table-responsive" data-scroll-label="Aging by client"><table class="table align-middle table-stack">
		<thead><tr><th>Client</th><?php foreach ($b as $lbl): ?><th class="num"><?= e($lbl) ?></th><?php endforeach; ?><th class="num">Total</th></tr></thead>
		<tbody><?php foreach ($data['rows'] as $x): ?><tr><td data-label="Client"><?= e($x['client_name']) ?></td><?php foreach ($b as $k => $lbl): ?><td data-label="<?= e($lbl) ?>" class="num"><?= e(inr($x[$k])) ?></td><?php endforeach; ?><td data-label="Total" class="num fw-semibold"><?= e(inr($x['total'])) ?></td></tr><?php endforeach; ?>
		<?php if ( ! $data['rows']): ?><tr><td colspan="7" class="empty">No open balances.</td></tr><?php endif; ?></tbody>
		<tfoot><tr><td>Total</td><?php foreach ($b as $k => $lbl): ?><td class="num"><?= e(inr($t[$k])) ?></td><?php endforeach; ?><td class="num"><?= e(inr($t['total'])) ?></td></tr></tfoot>
	</table></div></div>
	<div class="card"><div class="card-header">Open invoices</div><div class="table-responsive" data-scroll-label="Open invoices"><table class="table table-hover align-middle table-stack">
		<thead><tr><th>Invoice</th><th>Client / site</th><th>Due</th><th class="num">Days past due</th><th>Bucket</th><th class="num">Balance</th></tr></thead>
		<tbody><?php foreach ($data['invoices'] as $x): ?><tr><td data-label="Invoice"><a class="row-link" href="<?= site_url('invoices/'.$x['id']) ?>"><?= e($x['number']) ?></a></td><td data-label="Client"><?= e($x['client_name']) ?><div class="small text-muted"><?= e($x['site_name']) ?></div></td><td data-label="Due"><?= e(fmt_date($x['due_date'])) ?></td><td data-label="Days" class="num"><?= max(0, (int) $x['days_past_due']) ?></td><td data-label="Bucket"><?= e($b[$x['bucket']]) ?></td><td data-label="Balance" class="num fw-semibold"><?= e(inr($x['balance_due'])) ?></td></tr><?php endforeach; ?></tbody>
	</table></div></div>
	<p class="small text-muted mt-2">Age is days past the due date as of the “As of” date. The From date limits invoices by invoice date.</p>

<?php elseif ($r === 'expenses'): $t = $data['totals']; ?>
	<div class="row g-3">
		<div class="col-lg-5"><div class="card h-100"><div class="card-header"><i class="bi bi-pie-chart"></i> Share by category</div><div class="card-body">
			<?php if ($data['rows']) echo $chart(array('type' => 'doughnut', 'data' => array('labels' => array_column($data['rows'], 'name'), 'datasets' => array(array('data' => array_column($data['rows'], 'total'), 'backgroundColor' => array_slice($palette, 0, count($data['rows'])))))), 'Expense share by category'); else echo '<div class="empty">No expenses</div>'; ?>
		</div></div></div>
		<div class="col-lg-7"><div class="card h-100"><div class="table-responsive" data-scroll-label="Expenses by category"><table class="table table-hover align-middle table-stack">
			<thead><tr><th>Category</th><th class="num">Count</th><th class="num">Amount</th><th class="num">GST</th><th class="num">Total</th><th class="num">Share</th></tr></thead>
			<tbody><?php foreach ($data['rows'] as $x): ?><tr><td data-label="Category"><a class="row-link" href="<?= site_url('expenses?'.http_build_query(array('category_id' => $x['id'], 'from' => $f['from'], 'to' => $f['to'], 'site_id' => $f['site_id'] ?: '', 'client_id' => $f['client_id'] ?: ''))) ?>"><?= e($x['name']) ?></a></td><td data-label="Count" class="num"><?= (int) $x['cnt'] ?></td><td data-label="Amount" class="num"><?= e(inr($x['amount'])) ?></td><td data-label="GST" class="num"><?= e(inr($x['gst'])) ?></td><td data-label="Total" class="num fw-semibold"><?= e(inr($x['total'])) ?></td><td data-label="Share" class="num"><?= e($x['share']) ?>%</td></tr><?php endforeach; ?>
			<?php if ( ! $data['rows']): ?><tr><td colspan="6" class="empty">No expenses in this range.</td></tr><?php endif; ?></tbody>
			<tfoot><tr><td>Total</td><td class="num"><?= (int) $t['cnt'] ?></td><td class="num"><?= e(inr($t['amount'])) ?></td><td class="num"><?= e(inr($t['gst'])) ?></td><td class="num"><?= e(inr($t['total'])) ?></td><td class="num">100%</td></tr></tfoot>
		</table></div></div></div>
	</div>

<?php elseif ($r === 'labour'): $t = $data['totals'];
	$chart_rows = array_slice($data['rows'], 0, 12);
	$fmt_days = function ($d) {
		$d = (float) $d;
		return rtrim(rtrim(number_format($d, 2, '.', ''), '0'), '.') ?: '0';
	};
?>
	<div class="kpi-grid">
		<?php echo kpi_tile('Labourers', (string) $t['labourers'], 'bi-person-badge', 'dark', (int) $t['months'].' work month(s)'); ?>
		<?php echo kpi_tile('Earned wages', inr($t['earned']), 'bi-calendar-check', 'primary', $fmt_days($t['days']).' day(s)'); ?>
		<?php echo kpi_tile('Payments', inr($t['paid']), 'bi-cash-stack', 'warning', (int) $t['payments_count'].' payment(s)'); ?>
		<?php echo kpi_tile('Period payable', inr($t['payable']), 'bi-wallet2', $t['payable'] >= 0 ? 'success' : 'danger', 'Earned − payments in range'); ?>
	</div>
	<?php if ($chart_rows): ?>
	<div class="card mb-3"><div class="card-header"><i class="bi bi-bar-chart"></i> Earned vs payments by labourer</div><div class="card-body">
		<?= $chart(array('type' => 'bar', 'data' => array('labels' => array_column($chart_rows, 'name'), 'datasets' => array(
			array('label' => 'Earned', 'data' => array_column($chart_rows, 'earned'), 'backgroundColor' => '#6366f1', 'borderRadius' => 6),
			array('label' => 'Payments', 'data' => array_column($chart_rows, 'paid'), 'backgroundColor' => '#f59e0b', 'borderRadius' => 6),
			array('label' => 'Payable', 'data' => array_column($chart_rows, 'payable'), 'backgroundColor' => '#22c55e', 'borderRadius' => 6),
		))), 'Earned wages, payments and payable by labourer') ?>
	</div></div>
	<?php endif; ?>
	<div class="card"><div class="table-responsive" data-scroll-label="Labour-wise report"><table class="table table-hover align-middle table-stack">
		<thead><tr><th>Labourer</th><th class="num">Months</th><th class="num">Days</th><th class="num">Sites</th><th class="num">Earned</th><th class="num">Payments</th><th class="num">Payable</th></tr></thead>
		<tbody>
		<?php foreach ($data['rows'] as $x): ?>
			<tr>
				<td data-label="Labourer">
					<div class="d-flex align-items-center gap-2">
						<?php if ( ! empty($x['photo_file'])): ?>
							<span class="labour-avatar"><img src="<?= site_url('labour/photo/'.$x['id']) ?>" alt=""></span>
						<?php else: ?>
							<span class="labour-avatar labour-avatar-empty" aria-hidden="true"><i class="bi bi-person"></i></span>
						<?php endif; ?>
						<div class="min-w-0">
							<a class="row-link" href="<?= site_url('labour/'.$x['id']) ?>"><?= e($x['name']) ?></a>
							<div class="small text-muted"><?= e($x['mobile']) ?> · <?= status_badge($x['is_active'] ? 'active' : 'inactive') ?></div>
						</div>
					</div>
				</td>
				<td data-label="Months" class="num"><?= (int) $x['months'] ?></td>
				<td data-label="Days" class="num"><?= e($fmt_days($x['days'])) ?></td>
				<td data-label="Sites" class="num"><?= (int) $x['sites'] ?></td>
				<td data-label="Earned" class="num"><?= e(inr($x['earned'])) ?></td>
				<td data-label="Payments" class="num"><?= e(inr($x['paid'])) ?><div class="small text-muted"><?= (int) $x['payments_count'] ?> txn</div></td>
				<td data-label="Payable" class="num fw-semibold <?= $x['payable'] >= 0 ? 'text-profit' : 'text-loss' ?>"><?= e(inr($x['payable'])) ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $data['rows']): ?><tr><td colspan="7" class="empty"><i class="bi bi-person-badge"></i>No day labour work or payments in this range.</td></tr><?php endif; ?>
		</tbody>
		<?php if ($data['rows']): ?>
		<tfoot><tr>
			<td>Total (<?= (int) $t['labourers'] ?>)</td>
			<td class="num"><?= (int) $t['months'] ?></td>
			<td class="num"><?= e($fmt_days($t['days'])) ?></td>
			<td></td>
			<td class="num"><?= e(inr($t['earned'])) ?></td>
			<td class="num"><?= e(inr($t['paid'])) ?></td>
			<td class="num"><?= e(inr($t['payable'])) ?></td>
		</tr></tfoot>
		<?php endif; ?>
	</table></div></div>
	<p class="small text-muted mt-2">Work months whose month falls in the date range; payments by payment date. Payable here is earned − payments <em>in this period</em> (not lifetime balance). Filter by client or site to narrow.</p>

<?php elseif ($r === 'gst'): $o = $data['output']; $i = $data['input']; $n = $data['net']; ?>
	<div class="kpi-grid">
		<?php echo kpi_tile('Output tax', inr($o['tax']), 'bi-box-arrow-up-right', 'primary', 'On '.(int) $o['cnt'].' issued invoice(s)'); ?>
		<?php echo kpi_tile('Input tax', inr($i['tax']), 'bi-box-arrow-in-down-left', 'success', 'On '.(int) $i['cnt'].' expense(s)'); ?>
		<?php echo kpi_tile($n['tax'] >= 0 ? 'Net payable' : 'Net credit', inr(abs($n['tax'])), 'bi-bank', $n['tax'] >= 0 ? 'danger' : 'info', 'Output − input (indicative)'); ?>
	</div>
	<div class="card mb-3"><div class="card-header"><i class="bi bi-bar-chart"></i> Output vs input</div><div class="card-body">
		<?= $chart(array('type' => 'bar', 'data' => array('labels' => array('CGST', 'SGST', 'IGST'), 'datasets' => array(
			array('label' => 'Output', 'data' => array($o['cgst'], $o['sgst'], $o['igst']), 'backgroundColor' => '#6366f1', 'borderRadius' => 6),
			array('label' => 'Input', 'data' => array($i['cgst'], $i['sgst'], $i['igst']), 'backgroundColor' => '#22c55e', 'borderRadius' => 6),
		))), 'Output and input tax by head') ?>
	</div></div>
	<div class="card mb-3"><div class="table-responsive" data-scroll-label="GST summary"><table class="table align-middle table-stack">
		<thead><tr><th>Section</th><th class="num">Taxable value</th><th class="num">CGST</th><th class="num">SGST</th><th class="num">IGST</th><th class="num">Total tax</th></tr></thead>
		<tbody>
			<tr><td data-label="Section"><strong>Output</strong> <span class="text-muted small">(sales invoices)</span></td><td data-label="Taxable" class="num"><?= e(inr($o['taxable'])) ?></td><td data-label="CGST" class="num"><?= e(inr($o['cgst'])) ?></td><td data-label="SGST" class="num"><?= e(inr($o['sgst'])) ?></td><td data-label="IGST" class="num"><?= e(inr($o['igst'])) ?></td><td data-label="Total" class="num fw-semibold"><?= e(inr($o['tax'])) ?></td></tr>
			<tr><td data-label="Section"><strong>Input</strong> <span class="text-muted small">(expenses)</span></td><td data-label="Taxable" class="num"><?= e(inr($i['taxable'])) ?></td><td data-label="CGST" class="num"><?= e(inr($i['cgst'])) ?></td><td data-label="SGST" class="num"><?= e(inr($i['sgst'])) ?></td><td data-label="IGST" class="num"><?= e(inr($i['igst'])) ?></td><td data-label="Total" class="num fw-semibold"><?= e(inr($i['tax'])) ?></td></tr>
		</tbody>
		<tfoot><tr><td>Net (output − input)</td><td></td><td class="num"><?= e(inr($n['cgst'])) ?></td><td class="num"><?= e(inr($n['sgst'])) ?></td><td class="num"><?= e(inr($n['igst'])) ?></td><td class="num"><?= e(inr($n['tax'])) ?></td></tr></tfoot>
	</table></div></div>
	<div class="row g-3">
		<div class="col-md-6"><div class="card"><div class="card-header">Output by rate</div><div class="table-responsive" data-scroll-label="Output tax by rate"><table class="table table-sm align-middle mb-0">
			<thead><tr><th>Rate</th><th class="num">Taxable</th><th class="num">Tax</th></tr></thead>
			<tbody><?php foreach ($data['output_rows'] as $x): ?><tr><td><?= e((float) $x['rate']) ?>%</td><td class="num"><?= e(inr($x['taxable'])) ?></td><td class="num"><?= e(inr($x['tax'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
		<div class="col-md-6"><div class="card"><div class="card-header">Input by rate</div><div class="table-responsive" data-scroll-label="Input tax by rate"><table class="table table-sm align-middle mb-0">
			<thead><tr><th>Rate</th><th class="num">Taxable</th><th class="num">Tax</th></tr></thead>
			<tbody><?php foreach ($data['input_rows'] as $x): ?><tr><td><?= e((float) $x['rate']) ?>%</td><td class="num"><?= e(inr($x['taxable'])) ?></td><td class="num"><?= e(inr($x['tax'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
	</div>
	<p class="small text-muted mt-2">Indicative summary for your accountant, not a GST return. Input tax is split as IGST when the vendor GSTIN state differs from your company state; eligibility of input credit is not checked.</p>

<?php elseif ($r === 'quotations'): $d = $data; ?>
	<div class="kpi-grid">
		<?php echo kpi_tile('Quotations', (string) $d['total'], 'bi-file-earmark-text', 'dark', inr($d['total_value']).' total value'); ?>
		<?php echo kpi_tile('Accepted', (string) $d['accepted'], 'bi-check2-circle', 'success', inr($d['accepted_value'])); ?>
		<?php echo kpi_tile('Win rate', $d['win_rate'] === NULL ? '—' : $d['win_rate'].'%', 'bi-trophy', 'primary', 'Accepted ÷ (accepted + rejected + expired)'); ?>
		<?php echo kpi_tile('Converted to invoice', $d['conversion_rate'] === NULL ? '—' : $d['conversion_rate'].'%', 'bi-arrow-left-right', 'info', $d['converted'].' of '.$d['issued'].' issued'); ?>
	</div>
	<div class="row g-3">
		<div class="col-lg-5"><div class="card h-100"><div class="card-header"><i class="bi bi-funnel"></i> By status</div><div class="card-body">
			<?= $chart(array('type' => 'doughnut', 'data' => array('labels' => array_map('ucfirst', array_column($d['rows'], 'status')), 'datasets' => array(array('data' => array_column($d['rows'], 'value'), 'backgroundColor' => array('#94a3b8', '#06b6d4', '#22c55e', '#ef4444', '#334155'))))), 'Quotation value by status') ?>
		</div></div></div>
		<div class="col-lg-7"><div class="card h-100"><div class="table-responsive" data-scroll-label="Quotations by status"><table class="table align-middle table-stack">
			<thead><tr><th>Status</th><th class="num">Count</th><th class="num">Value</th><th class="num">Invoiced</th></tr></thead>
			<tbody><?php foreach ($d['rows'] as $x): ?><tr><td data-label="Status"><?= status_badge($x['status']) ?></td><td data-label="Count" class="num"><?= (int) $x['cnt'] ?></td><td data-label="Value" class="num"><?= e(inr($x['value'])) ?></td><td data-label="Invoiced" class="num"><?= (int) $x['converted'] ?></td></tr><?php endforeach; ?></tbody>
			<tfoot><tr><td>Total</td><td class="num"><?= (int) $d['total'] ?></td><td class="num"><?= e(inr($d['total_value'])) ?></td><td class="num"><?= (int) $d['converted'] ?></td></tr></tfoot>
		</table></div></div></div>
	</div>
<?php endif; ?>

	</div><!-- /.reports-main -->
</div><!-- /.reports-layout -->
