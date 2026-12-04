<?php defined('BASEPATH') OR exit('No direct script access allowed');
$types = site_types(FALSE); $budget = (float) $site['budget']; ?>
<div class="page-head">
	<div>
		<div class="small text-muted"><a href="<?= site_url('clients/'.$site['client_id']) ?>"><i class="bi bi-person"></i> <?= e($site['client_name']) ?></a></div>
		<h2><?= e($site['name']) ?> <?= status_badge($site['status']) ?></h2>
		<div class="sub"><?= e(isset($types[$site['site_type']]) ? $types[$site['site_type']] : '') ?><?= $site['domain'] ? ' · '.e($site['domain']) : '' ?><?= $site['start_date'] ? ' · started '.e(fmt_date($site['start_date'])) : '' ?></div>
	</div>
	<div class="actions">
		<a class="btn btn-primary" href="<?= site_url('quotations/create?site_id='.$site['id']) ?>"><i class="bi bi-file-earmark-plus"></i> Quotation</a>
		<a class="btn btn-primary" href="<?= site_url('invoices/create?site_id='.$site['id']) ?>"><i class="bi bi-receipt"></i> Invoice</a>
		<a class="btn btn-outline-primary" href="<?= site_url('expenses/create?site_id='.$site['id']) ?>"><i class="bi bi-wallet2"></i> Expense</a>
		<a class="btn btn-light" href="<?= site_url('sites/edit/'.$site['id']) ?>"><i class="bi bi-pencil"></i> Edit</a>
		<a class="btn btn-light" href="<?= site_url('reports?site_id='.$site['id'].'&client_id='.$site['client_id']) ?>"><i class="bi bi-bar-chart"></i> Report</a>
		<?php if (is_admin()) echo delete_button('sites/delete/'.$site['id'], 'Delete this site? Only possible when it has no documents.', 'Delete', 'btn btn-outline-danger'); ?>
	</div>
</div>

<div class="kpi-grid">
	<?php echo kpi_tile('Quoted', inr($m['quoted']), 'bi-file-earmark-text', 'dark', 'Sent + accepted quotations'); ?>
	<?php echo kpi_tile('Invoiced', inr($m['invoiced']), 'bi-receipt', 'primary', 'Issued invoices, incl. GST'); ?>
	<?php echo kpi_tile('Received', inr($m['received']), 'bi-cash-coin', 'success'); ?>
	<?php echo kpi_tile('Outstanding', inr($m['outstanding']), 'bi-hourglass-split', 'danger'); ?>
	<?php echo kpi_tile('Expenses', inr($m['expenses']), 'bi-wallet2', 'warning', 'Incl. GST'); ?>
	<?php echo kpi_tile('Profit', inr($m['profit']), 'bi-graph-up-arrow', $m['profit'] >= 0 ? 'success' : 'danger', 'Received − expenses'); ?>
</div>

<div class="row g-3 mb-3">
	<div class="col-lg-4"><div class="card h-100"><div class="card-header"><i class="bi bi-info-circle"></i> Site details</div><div class="card-body">
		<dl class="dl-grid">
			<dt>Property / site address</dt><dd><?= nl2br(e($site['address'] ?: '—')) ?></dd>
			<dt>Floor / wing / area ref</dt><dd><?= e($site['domain'] ?: '—') ?></dd>
			<dt>GST</dt><dd><?= ($site['client_state'] && setting('company_state') && $site['client_state'] !== setting('company_state')) ? 'IGST (inter-state, '.e(state_name($site['client_state'])).')' : 'CGST + SGST (intra-state)' ?></dd>
			<dt>Notes</dt><dd><?= nl2br(e($site['notes'] ?: '—')) ?></dd>
		</dl>
	</div></div></div>
	<div class="col-lg-8"><div class="card h-100"><div class="card-header"><i class="bi bi-speedometer2"></i> Budget &amp; collection</div><div class="card-body">
		<?php if ($budget > 0): $pctI = min(100, round($m['invoiced'] / $budget * 100)); $pctE = min(100, round($m['expenses'] / $budget * 100)); ?>
			<div class="d-flex justify-content-between small"><span>Invoiced vs budget (<?= e(inr($budget)) ?>)</span><strong><?= (int) round($m['invoiced'] / $budget * 100) ?>%</strong></div>
			<div class="progress progress-thin mb-3" role="progressbar" aria-label="Invoiced vs budget" aria-valuenow="<?= $pctI ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-primary" style="width: <?= $pctI ?>%"></div></div>
			<div class="d-flex justify-content-between small"><span>Expenses vs budget</span><strong><?= (int) round($m['expenses'] / $budget * 100) ?>%</strong></div>
			<div class="progress progress-thin mb-3" role="progressbar" aria-label="Expenses vs budget" aria-valuenow="<?= $pctE ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-warning" style="width: <?= $pctE ?>%"></div></div>
		<?php else: ?><p class="text-muted small">No budget set. <a href="<?= site_url('sites/edit/'.$site['id']) ?>">Add one</a> to track usage.</p><?php endif; ?>
		<?php $pctC = $m['invoiced'] > 0 ? min(100, round($m['received'] / $m['invoiced'] * 100)) : 0; ?>
		<div class="d-flex justify-content-between small"><span>Collected of invoiced</span><strong><?= $pctC ?>%</strong></div>
		<div class="progress progress-thin" role="progressbar" aria-label="Collected of invoiced" aria-valuenow="<?= $pctC ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: <?= $pctC ?>%"></div></div>
	</div></div></div>
</div>

<ul class="nav nav-pills nav-pills-soft mb-3 flex-nowrap scroll-x" role="tablist">
	<li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#t-inv" type="button" role="tab">Invoices <span class="badge text-bg-light"><?= count($invoices) ?></span></button></li>
	<li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t-quo" type="button" role="tab">Quotations <span class="badge text-bg-light"><?= count($quotations) ?></span></button></li>
	<li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t-pay" type="button" role="tab">Payments <span class="badge text-bg-light"><?= count($payments) ?></span></button></li>
	<li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t-exp" type="button" role="tab">Expenses <span class="badge text-bg-light"><?= count($expenses) ?></span></button></li>
	<?php if (is_admin()): ?>
	<li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t-lab" type="button" role="tab">Labour <span class="badge text-bg-light"><?= count($labour_work) ?></span></button></li>
	<?php endif; ?>
</ul>
<div class="tab-content">
	<div class="tab-pane fade show active" id="t-inv" role="tabpanel"><?php $this->load->view('partials/doc_list', array('title' => 'Invoices', 'icon' => 'bi-receipt', 'rows' => $invoices, 'kind' => 'invoices', 'date' => 'invoice_date', 'hide_site' => TRUE, 'more' => '', 'new' => 'invoices/create?site_id='.$site['id'])); ?></div>
	<div class="tab-pane fade" id="t-quo" role="tabpanel"><?php $this->load->view('partials/doc_list', array('title' => 'Quotations', 'icon' => 'bi-file-earmark-text', 'rows' => $quotations, 'kind' => 'quotations', 'date' => 'quote_date', 'hide_site' => TRUE, 'more' => '', 'new' => 'quotations/create?site_id='.$site['id'])); ?></div>
	<div class="tab-pane fade" id="t-pay" role="tabpanel"><div class="card"><div class="card-header"><i class="bi bi-cash-coin"></i> Payments received</div><div class="table-responsive" data-scroll-label="Payments received">
		<table class="table table-hover align-middle table-stack"><thead><tr><th>Date</th><th>Invoice</th><th>Mode</th><th>Reference</th><th class="num">Amount</th></tr></thead><tbody>
		<?php foreach ($payments as $p): ?><tr><td data-label="Date"><?= e(fmt_date($p['payment_date'])) ?></td><td data-label="Invoice"><a href="<?= site_url('invoices/'.$p['invoice_id']) ?>"><?= e($p['invoice_number']) ?></a></td><td data-label="Mode"><?= e(mode_label($p['mode'])) ?></td><td data-label="Reference"><?= e($p['reference']) ?></td><td data-label="Amount" class="num fw-semibold"><?= e(inr($p['amount'])) ?></td></tr><?php endforeach; ?>
		<?php if ( ! $payments): ?><tr><td colspan="5" class="empty"><i class="bi bi-cash"></i>No payments yet</td></tr><?php endif; ?>
		</tbody><?php if ($payments): ?><tfoot><tr><td colspan="4">Total</td><td class="num"><?= e(inr(array_sum(array_column($payments, 'amount')))) ?></td></tr></tfoot><?php endif; ?></table></div></div></div>
	<div class="tab-pane fade" id="t-exp" role="tabpanel"><div class="card"><div class="card-header"><i class="bi bi-wallet2"></i> Expenses<div class="actions"><a class="btn btn-sm btn-primary" href="<?= site_url('expenses/create?site_id='.$site['id']) ?>"><i class="bi bi-plus-lg"></i> New</a></div></div><div class="table-responsive" data-scroll-label="Expenses">
		<table class="table table-hover align-middle table-stack"><thead><tr><th>Date</th><th>Category</th><th>Vendor</th><th class="num">Amount</th><th class="num">GST</th><th class="num">Total</th><th><span class="visually-hidden">Receipt</span></th></tr></thead><tbody>
		<?php foreach ($expenses as $x): ?><tr><td data-label="Date"><a class="row-link" href="<?= site_url('expenses/'.$x['id']) ?>"><?= e(fmt_date($x['expense_date'])) ?></a></td><td data-label="Category"><?= e($x['category_name']) ?></td><td data-label="Vendor"><?= e($x['vendor']) ?></td><td data-label="Amount" class="num"><?= e(inr($x['amount'])) ?></td><td data-label="GST" class="num"><?= e(inr($x['gst_amount'])) ?></td><td data-label="Total" class="num fw-semibold"><?= e(inr($x['total'])) ?></td><td><?= $x['receipt_file'] ? '<i class="bi bi-paperclip" title="Receipt attached"></i>' : '' ?></td></tr><?php endforeach; ?>
		<?php if ( ! $expenses): ?><tr><td colspan="7" class="empty"><i class="bi bi-wallet"></i>No expenses yet</td></tr><?php endif; ?>
		</tbody><?php if ($expenses): ?><tfoot><tr><td colspan="5">Total</td><td class="num"><?= e(inr(array_sum(array_column($expenses, 'total')))) ?></td><td></td></tr></tfoot><?php endif; ?></table></div></div></div>
	<?php if (is_admin()): ?>
	<div class="tab-pane fade" id="t-lab" role="tabpanel">
		<div class="row g-3 mb-3">
			<div class="col-md-4"><?php echo kpi_tile('Wages posted', inr($labour_wages), 'bi-calendar-check', 'primary', 'Day labour on this site'); ?></div>
			<div class="col-md-4"><?php echo kpi_tile('Payments', inr($labour_advanced), 'bi-cash-stack', 'warning'); ?></div>
			<div class="col-md-4 d-flex align-items-center"><a class="btn btn-outline-primary" href="<?= site_url('labour') ?>"><i class="bi bi-person-badge"></i> Manage day labour</a></div>
		</div>
		<div class="card mb-3"><div class="card-header"><i class="bi bi-calendar3"></i> Work months</div><div class="table-responsive" data-scroll-label="Site labour work">
			<table class="table table-hover align-middle table-stack"><thead><tr><th>Month</th><th>Labourer</th><th class="num">Days</th><th class="num">Daily</th><th class="num">Total</th></tr></thead><tbody>
			<?php foreach ($labour_work as $w): ?>
				<tr>
					<td data-label="Month"><a class="row-link" href="<?= site_url('labour/'.$w['labourer_id']) ?>"><?= e(date('M Y', strtotime($w['work_month']))) ?></a></td>
					<td data-label="Labourer"><?= e($w['labourer_name']) ?><div class="small text-muted"><?= e($w['mobile']) ?></div></td>
					<td data-label="Days" class="num"><?= e(rtrim(rtrim(number_format((float) $w['days_worked'], 2, '.', ''), '0'), '.') ?: '0') ?></td>
					<td data-label="Daily" class="num"><?= e(inr($w['daily_rate'])) ?></td>
					<td data-label="Total" class="num fw-semibold"><?= e(inr($w['total_amount'])) ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $labour_work): ?><tr><td colspan="5" class="empty">No day labour work on this site yet</td></tr><?php endif; ?>
			</tbody></table></div></div>
		<div class="card"><div class="card-header"><i class="bi bi-cash-coin"></i> Payments</div><div class="table-responsive" data-scroll-label="Site labour payments">
			<table class="table table-hover align-middle table-stack"><thead><tr><th>Date</th><th>Labourer</th><th>Paid to</th><th>Mode</th><th class="num">Amount</th><th>Proof</th></tr></thead><tbody>
			<?php foreach ($labour_advances as $a):
				$paid = ! empty($a['account_id']) ? Labour_account_model::display(array(
					'type' => $a['account_type'], 'label' => $a['account_label'],
					'bank_name' => $a['bank_name'], 'account_number' => $a['account_number'],
					'upi_id' => $a['upi_id'], 'ifsc' => '',
				)) : '—';
			?>
				<tr>
					<td data-label="Date"><?= e(fmt_date($a['advance_date'])) ?></td>
					<td data-label="Labourer"><a href="<?= site_url('labour/'.$a['labourer_id']) ?>"><?= e($a['labourer_name']) ?></a></td>
					<td data-label="Paid to"><span class="small"><?= e($paid) ?></span></td>
					<td data-label="Mode"><?= e(mode_label($a['mode'])) ?></td>
					<td data-label="Amount" class="num fw-semibold"><?= e(inr($a['amount'])) ?></td>
					<td data-label="Proof"><?php if ( ! empty($a['screenshot_file'])): ?><a href="<?= site_url('labour/screenshot/'.$a['id']) ?>" target="_blank" rel="noopener" aria-label="View payment screenshot"><i class="bi bi-image"></i></a><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $labour_advances): ?><tr><td colspan="6" class="empty">No payments for this site</td></tr><?php endif; ?>
			</tbody></table></div></div>
	</div>
	<?php endif; ?>
</div>
