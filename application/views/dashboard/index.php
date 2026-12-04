<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div>
		<h2>Hello, <?= e(current_user('name')) ?></h2>
		<div class="sub">Here is how your sites are doing in <?= e($kpi['month_label']) ?>.</div>
	</div>
	<div class="actions">
		<a class="btn btn-outline-primary" href="<?= site_url('reports') ?>"><i class="bi bi-bar-chart-line"></i> Reports</a>
		<a class="btn btn-primary" href="<?= site_url('invoices/create') ?>"><i class="bi bi-plus-lg"></i> New invoice</a>
	</div>
</div>

<div class="kpi-grid">
	<?php echo kpi_tile('Invoiced this month', inr($kpi['invoiced']), 'bi-receipt', 'primary', 'Issued invoices dated this month'); ?>
	<?php echo kpi_tile('Received this month', inr($kpi['received']), 'bi-cash-coin', 'success', 'Payments recorded this month'); ?>
	<?php echo kpi_tile('Expenses this month', inr($kpi['expenses']), 'bi-wallet2', 'warning', 'Including GST'); ?>
	<?php echo kpi_tile('Outstanding', inr($kpi['outstanding']), 'bi-hourglass-split', 'info', 'All unpaid balances'); ?>
	<?php echo kpi_tile('Overdue invoices', (string) $kpi['overdue_count'], 'bi-exclamation-octagon', 'danger', inr($kpi['overdue_amount']).' past due'); ?>
</div>

<div class="row g-3">
	<div class="col-xl-8">
		<div class="card h-100">
			<div class="card-header"><i class="bi bi-graph-up"></i> Last 6 months</div>
			<div class="card-body">
				<?php $chart = array('type' => 'bar', 'data' => array(
					'labels' => array_column($monthly, 'label'),
					'datasets' => array(
						array('label' => 'Invoiced', 'data' => array_column($monthly, 'invoiced'), 'backgroundColor' => '#6366f1', 'borderRadius' => 6),
						array('label' => 'Received', 'data' => array_column($monthly, 'received'), 'backgroundColor' => '#22c55e', 'borderRadius' => 6),
						array('label' => 'Expenses', 'data' => array_column($monthly, 'expenses'), 'backgroundColor' => '#f59e0b', 'borderRadius' => 6),
					))); ?>
				<div class="chart-box"><canvas data-chart="<?= e(json_encode($chart)) ?>" aria-label="Invoiced, received and expenses for the last six months" role="img"></canvas></div>
			</div>
		</div>
	</div>
	<div class="col-xl-4">
		<div class="card h-100">
			<div class="card-header"><i class="bi bi-clock-history"></i> Recent activity</div>
			<div class="card-body pt-1">
				<?php if ( ! $activity): ?><div class="empty"><i class="bi bi-inbox"></i>No activity yet</div><?php endif; ?>
				<ul class="activity">
					<?php foreach ($activity as $a): ?>
					<li>
						<span class="dot"><i class="bi bi-<?= e(array('create' => 'plus', 'update' => 'pencil', 'delete' => 'trash', 'payment' => 'cash', 'login' => 'box-arrow-in-right', 'convert' => 'arrow-left-right', 'status' => 'flag')[$a['action']] ?? 'dot') ?>"></i></span>
						<div class="small">
							<div><?= e($a['description']) ?></div>
							<div class="text-muted"><?= e($a['user_name'] ?: 'System') ?> · <?= e(date('d M, H:i', strtotime($a['created_at']))) ?></div>
						</div>
					</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</div>

	<div class="col-lg-6">
		<div class="card h-100">
			<div class="card-header"><i class="bi bi-exclamation-octagon text-danger"></i> Overdue <div class="actions"><a class="btn btn-sm btn-light" href="<?= site_url('invoices?status=overdue') ?>">View all</a></div></div>
			<div class="table-responsive" data-scroll-label="Overdue invoices">
				<table class="table table-hover align-middle table-stack">
					<thead><tr><th>Invoice</th><th>Client / site</th><th>Due</th><th class="num">Balance</th></tr></thead>
					<tbody>
					<?php foreach ($overdue as $i): ?>
						<tr>
							<td data-label="Invoice"><a class="row-link" href="<?= site_url('invoices/'.$i['id']) ?>"><?= e($i['number']) ?></a></td>
							<td data-label="Client"><?= e($i['client_name']) ?><div class="small text-muted"><?= e($i['site_name']) ?></div></td>
							<td data-label="Due"><?= e(fmt_date($i['due_date'])) ?></td>
							<td data-label="Balance" class="num text-danger fw-semibold"><?= e(inr($i['balance_due'])) ?></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( ! $overdue): ?><tr><td colspan="4" class="empty"><i class="bi bi-emoji-smile"></i>Nothing overdue</td></tr><?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
	<div class="col-lg-6">
		<div class="card h-100">
			<div class="card-header"><i class="bi bi-receipt"></i> Recent invoices <div class="actions"><a class="btn btn-sm btn-light" href="<?= site_url('invoices') ?>">View all</a></div></div>
			<div class="table-responsive" data-scroll-label="Recent invoices">
				<table class="table table-hover align-middle table-stack">
					<thead><tr><th>Invoice</th><th>Client / site</th><th>Status</th><th class="num">Total</th></tr></thead>
					<tbody>
					<?php foreach ($recent_invoices as $i): ?>
						<tr>
							<td data-label="Invoice"><a class="row-link" href="<?= site_url('invoices/'.$i['id']) ?>"><?= e($i['number']) ?></a><div class="small text-muted"><?= e(fmt_date($i['invoice_date'])) ?></div></td>
							<td data-label="Client"><?= e($i['client_name']) ?><div class="small text-muted"><?= e($i['site_name']) ?></div></td>
							<td data-label="Status"><?= status_badge($i['status']) ?></td>
							<td data-label="Total" class="num fw-semibold"><?= e(inr($i['total'])) ?></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( ! $recent_invoices): ?><tr><td colspan="4" class="empty"><i class="bi bi-receipt"></i>No invoices yet</td></tr><?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
