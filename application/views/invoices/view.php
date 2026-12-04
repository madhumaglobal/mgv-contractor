<?php defined('BASEPATH') OR exit('No direct script access allowed'); $open = in_array($doc['status'], array('unpaid', 'partially_paid', 'overdue'), TRUE); ?>
<div class="page-head">
	<div>
		<div class="small text-muted"><a href="<?= site_url('invoices') ?>">Invoices</a> / <a href="<?= site_url('sites/'.$doc['site_id']) ?>"><?= e($doc['site_name']) ?></a></div>
		<h2><?= e($doc['number']) ?> <?= status_badge($doc['status']) ?></h2>
		<div class="sub">Dated <?= e(fmt_date($doc['invoice_date'])) ?> · due <?= e(fmt_date($doc['due_date'])) ?><?php if ($quotation): ?> · from <a href="<?= site_url('quotations/'.$quotation['id']) ?>"><?= e($quotation['number']) ?></a><?php endif; ?></div>
	</div>
	<div class="actions">
		<?php if ($doc['status'] === 'draft'): ?>
			<?= form_open('invoices/issue/'.$doc['id'], array('class' => 'd-inline')) ?><button class="btn btn-success" type="submit"><i class="bi bi-send-check"></i> Issue invoice</button><?= form_close() ?>
		<?php endif; ?>
		<?php if ($open): ?><a class="btn btn-success" href="#payments"><i class="bi bi-cash-coin"></i> Record payment</a><?php endif; ?>
		<a class="btn btn-outline-primary" href="<?= site_url('invoices/pdf/'.$doc['id']) ?>" target="_blank" rel="noopener"><i class="bi bi-filetype-pdf"></i> PDF</a>
		<a class="btn btn-outline-primary" href="<?= site_url('invoices/print-view/'.$doc['id']) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Print</a>
		<?php if ($doc['status'] === 'draft'): ?><a class="btn btn-light" href="<?= site_url('invoices/edit/'.$doc['id']) ?>"><i class="bi bi-pencil"></i> Edit</a><?php endif; ?>
		<?= form_open('invoices/duplicate/'.$doc['id'], array('class' => 'd-inline')) ?><button class="btn btn-light" type="submit"><i class="bi bi-copy"></i> Duplicate</button><?= form_close() ?>
		<?php if ($doc['status'] === 'draft') echo delete_button('invoices/delete/'.$doc['id'], 'Delete draft invoice '.$doc['number'].'? Its number will not be reused.', 'Delete', 'btn btn-outline-danger'); ?>
	</div>
</div>
<?php if ($doc['status'] === 'cancelled'): ?>
<div class="alert alert-secondary" role="status"><i class="bi bi-x-octagon"></i> <strong>Cancelled</strong><?= $doc['cancelled_at'] ? ' on '.e(fmt_date(substr($doc['cancelled_at'], 0, 10))) : '' ?>. Reason: <?= e($doc['cancel_reason'] ?: 'not recorded') ?></div>
<?php elseif ($doc['status'] !== 'draft'): ?>
<div class="alert alert-light border small" role="note"><i class="bi bi-lock"></i> This invoice is issued and locked. Client, site, items, amounts, GST and dates cannot be edited by anyone. To correct it, an admin cancels it with a reason (after removing any payments), then use <strong>Duplicate</strong> to issue a new one.</div>
<?php endif; ?>
<div class="kpi-grid">
	<?php echo kpi_tile('Total', inr($doc['total']), 'bi-receipt', 'primary'); ?>
	<?php echo kpi_tile('Received', inr($doc['amount_paid']), 'bi-cash-coin', 'success', count($payments).' payment(s)'); ?>
	<?php echo kpi_tile('Balance due', inr($doc['balance_due']), 'bi-hourglass-split', $doc['balance_due'] > 0 ? 'danger' : 'success'); ?>
</div>
<?php $this->load->view('docs/summary'); ?>

<div class="card mt-3" id="payments"><div class="card-header"><i class="bi bi-cash-coin"></i> Payments</div>
	<div class="table-responsive" data-scroll-label="Payments"><table class="table align-middle table-stack">
		<thead><tr><th>Date</th><th>Mode</th><th>Reference</th><th>Notes</th><th>By</th><th class="num">Amount</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
		<tbody>
		<?php foreach ($payments as $p): ?>
			<tr>
				<td data-label="Date"><?= e(fmt_date($p['payment_date'])) ?></td>
				<td data-label="Mode"><?= e(mode_label($p['mode'])) ?></td>
				<td data-label="Reference"><?= e($p['reference']) ?></td>
				<td data-label="Notes" class="small"><?= e($p['notes']) ?></td>
				<td data-label="By" class="small text-muted"><?= e($p['user_name'] ?: '—') ?></td>
				<td data-label="Amount" class="num fw-semibold"><?= e(inr($p['amount'])) ?></td>
				<td class="text-end"><?php if (is_admin()) echo delete_button('invoices/delete-payment/'.$doc['id'].'/'.$p['id'], 'Delete this payment of '.inr($p['amount']).'?', '', 'btn btn-sm btn-light text-danger'); ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $payments): ?><tr><td colspan="7" class="empty"><i class="bi bi-cash"></i>No payments recorded</td></tr><?php endif; ?>
		</tbody>
	</table></div>
	<?php if ($open): ?>
	<div class="card-body border-top">
		<div class="inline-form-panel">
			<div class="form-section-title mb-2">Record payment · balance <?= e(inr($doc['balance_due'])) ?></div>
			<?= form_open('invoices/add-payment/'.$doc['id'], array('class' => 'row g-3 align-items-end')) ?>
				<div class="col-6 col-md-2">
					<label class="form-label" for="payment_date">Date <span class="req">*</span></label>
					<input class="form-control" type="date" id="payment_date" name="payment_date" required min="<?= e($doc['invoice_date']) ?>" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
				</div>
				<div class="col-6 col-md-2">
					<label class="form-label" for="amount">Amount (₹) <span class="req">*</span></label>
					<input class="form-control text-end" type="number" step="0.01" min="0.01" max="<?= e($doc['balance_due']) ?>" id="amount" name="amount" required value="<?= e($doc['balance_due']) ?>">
				</div>
				<div class="col-6 col-md-2">
					<label class="form-label" for="mode">Mode</label>
					<select class="form-select" id="mode" name="mode"><?php foreach (payment_modes() as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
				</div>
				<div class="col-6 col-md-2">
					<label class="form-label" for="reference">Reference / UTR</label>
					<input class="form-control" id="reference" name="reference" maxlength="100" placeholder="NEFT / UPI ref">
				</div>
				<div class="col-12 col-md-2">
					<label class="form-label" for="pnotes">Notes</label>
					<input class="form-control" id="pnotes" name="notes" maxlength="1000">
				</div>
				<div class="col-12 col-md-2">
					<button class="btn btn-success w-100" type="submit"><i class="bi bi-plus-lg"></i> Add payment</button>
				</div>
			<?= form_close() ?>
		</div>
	</div>
	<?php endif; ?>
</div>
<?php if (is_admin() && ! in_array($doc['status'], array('draft', 'cancelled'), TRUE)): ?>
<div class="card mt-3" id="cancel"><div class="card-header"><i class="bi bi-x-octagon"></i> Cancel this invoice</div>
	<div class="card-body">
	<?php if ((float) $doc['amount_paid'] > 0): ?>
		<p class="small mb-0">This invoice has payments. Delete them first if it really has to be cancelled.</p>
	<?php else: ?>
		<?= form_open('invoices/cancel/'.$doc['id'], array('data-confirm' => 'Cancel invoice '.$doc['number'].'? It will be excluded from totals and cannot be reopened.')) ?>
			<label class="form-label" for="cancel_reason">Reason <span class="req">*</span></label>
			<textarea class="form-control mb-3" id="cancel_reason" name="reason" rows="2" minlength="5" maxlength="500" required placeholder="Why this invoice is being cancelled"></textarea>
			<div class="form-text mb-3">Kept on the invoice for audit.</div>
			<button class="btn btn-outline-danger" type="submit"><i class="bi bi-x-octagon"></i> Cancel invoice</button>
		<?= form_close() ?>
	<?php endif; ?>
	</div>
</div>
<?php endif; ?>
