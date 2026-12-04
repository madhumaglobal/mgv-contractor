<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div><h2><?= e($client['name']) ?> <?= status_badge($client['status']) ?></h2><div class="sub"><?= e($client['company']) ?></div></div>
	<div class="actions">
		<a class="btn btn-primary" href="<?= site_url('sites/create?client_id='.$client['id']) ?>"><i class="bi bi-geo-alt"></i> Add site</a>
		<a class="btn btn-outline-primary" href="<?= site_url('clients/edit/'.$client['id']) ?>"><i class="bi bi-pencil"></i> Edit</a>
		<?php if (is_admin()) echo delete_button('clients/delete/'.$client['id'], 'Delete this client? This only works when it has no sites.', 'Delete', 'btn btn-outline-danger'); ?>
	</div>
</div>
<div class="kpi-grid">
	<?php echo kpi_tile('Quoted', inr($totals['quoted']), 'bi-file-earmark-text', 'dark', 'Sent + accepted'); ?>
	<?php echo kpi_tile('Invoiced', inr($totals['invoiced']), 'bi-receipt', 'primary'); ?>
	<?php echo kpi_tile('Received', inr($totals['received']), 'bi-cash-coin', 'success'); ?>
	<?php echo kpi_tile('Outstanding', inr($totals['outstanding']), 'bi-hourglass-split', 'danger'); ?>
	<?php echo kpi_tile('Expenses', inr($totals['expenses']), 'bi-wallet2', 'warning'); ?>
	<?php echo kpi_tile('Profit', inr($totals['profit']), 'bi-graph-up-arrow', $totals['profit'] >= 0 ? 'success' : 'danger', 'Received − expenses'); ?>
</div>
<div class="row g-3">
	<div class="col-xl-4">
		<div class="card h-100"><div class="card-header"><i class="bi bi-person-vcard"></i> Details</div><div class="card-body">
			<dl class="dl-grid">
				<dt>Email</dt><dd><?= $client['email'] ? '<a href="mailto:'.e($client['email']).'">'.e($client['email']).'</a>' : '—' ?></dd>
				<dt>Phone</dt><dd><?= e($client['phone'] ?: '—') ?></dd>
				<dt>GSTIN</dt><dd><?= e($client['gstin'] ?: 'Unregistered') ?></dd>
				<dt>State</dt><dd><?= e(state_name($client['state_code'])) ?> <span class="text-muted">(<?= e($client['state_code']) ?>)</span></dd>
				<dt>GST type</dt><dd><?= ($client['state_code'] && setting('company_state') && $client['state_code'] !== setting('company_state')) ? 'IGST (inter-state)' : 'CGST + SGST (intra-state)' ?></dd>
				<dt>Address</dt><dd><?= nl2br(e($client['billing_address'] ?: '—')) ?><br><?= e(trim($client['city'].' '.$client['pincode'])) ?></dd>
				<dt>Notes</dt><dd><?= nl2br(e($client['notes'] ?: '—')) ?></dd>
			</dl>
		</div></div>
	</div>
	<div class="col-xl-8">
		<div class="card h-100"><div class="card-header"><i class="bi bi-geo-alt"></i> Sites (<?= count($sites) ?>)<div class="actions"><a class="btn btn-sm btn-primary" href="<?= site_url('sites/create?client_id='.$client['id']) ?>"><i class="bi bi-plus-lg"></i> Site</a></div></div>
			<div class="table-responsive" data-scroll-label="Sites"><table class="table table-hover align-middle table-stack">
				<thead><tr><th>Site</th><th>Status</th><th class="num">Invoiced</th><th class="num">Received</th><th class="num">Outstanding</th><th class="num">Expenses</th><th class="num">Profit</th></tr></thead>
				<tbody>
				<?php foreach ($sites as $s): $m = $s['summary']; ?>
					<tr>
						<td data-label="Site"><a class="row-link" href="<?= site_url('sites/'.$s['id']) ?>"><?= e($s['name']) ?></a><div class="small text-muted"><?= e($s['domain'] ?: $s['address']) ?></div></td>
						<td data-label="Status"><?= status_badge($s['status']) ?></td>
						<td data-label="Invoiced" class="num"><?= e(inr($m['invoiced'])) ?></td>
						<td data-label="Received" class="num"><?= e(inr($m['received'])) ?></td>
						<td data-label="Outstanding" class="num"><?= e(inr($m['outstanding'])) ?></td>
						<td data-label="Expenses" class="num"><?= e(inr($m['expenses'])) ?></td>
						<td data-label="Profit" class="num fw-semibold <?= $m['profit'] >= 0 ? 'text-profit' : 'text-loss' ?>"><?= e(inr($m['profit'])) ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $sites): ?><tr><td colspan="7" class="empty"><i class="bi bi-geo"></i>No sites yet. <a href="<?= site_url('sites/create?client_id='.$client['id']) ?>">Add the first site</a></td></tr><?php endif; ?>
				</tbody>
			</table></div>
		</div>
	</div>
	<div class="col-lg-6"><?php $this->load->view('partials/doc_list', array('title' => 'Recent invoices', 'icon' => 'bi-receipt', 'rows' => $invoices, 'kind' => 'invoices', 'date' => 'invoice_date', 'more' => 'invoices?client_id='.$client['id'], 'new' => '', 'hide_site' => FALSE)); ?></div>
	<div class="col-lg-6"><?php $this->load->view('partials/doc_list', array('title' => 'Recent quotations', 'icon' => 'bi-file-earmark-text', 'rows' => $quotations, 'kind' => 'quotations', 'date' => 'quote_date', 'more' => 'quotations?client_id='.$client['id'], 'new' => '', 'hide_site' => FALSE)); ?></div>
</div>
