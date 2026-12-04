<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div>
		<div class="small text-muted"><a href="<?= site_url('quotations') ?>">Quotations</a> / <a href="<?= site_url('sites/'.$doc['site_id']) ?>"><?= e($doc['site_name']) ?></a></div>
		<h2><?= e($doc['number']) ?> <?= status_badge($doc['status']) ?></h2>
		<div class="sub">Dated <?= e(fmt_date($doc['quote_date'])) ?> · valid until <?= e(fmt_date($doc['valid_until'])) ?> · <?= e(inr($doc['total'])) ?></div>
	</div>
	<div class="actions">
		<?php if ($doc['status'] === 'accepted' && empty($doc['converted_invoice_id'])): ?>
			<?= form_open('quotations/convert/'.$doc['id'], array('class' => 'd-inline', 'data-confirm' => 'Create a draft invoice from this quotation?')) ?><button class="btn btn-success" type="submit"><i class="bi bi-arrow-left-right"></i> Convert to invoice</button><?= form_close() ?>
		<?php elseif ($doc['converted_invoice_id']): ?>
			<a class="btn btn-outline-success" href="<?= site_url('invoices/'.$doc['converted_invoice_id']) ?>"><i class="bi bi-receipt"></i> View invoice</a>
		<?php endif; ?>
		<a class="btn btn-outline-primary" href="<?= site_url('quotations/pdf/'.$doc['id']) ?>" target="_blank" rel="noopener"><i class="bi bi-filetype-pdf"></i> PDF</a>
		<a class="btn btn-outline-primary" href="<?= site_url('quotations/print-view/'.$doc['id']) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Print</a>
		<?php if (Billing_rules::quotation_editable($doc['status'], $doc['converted_invoice_id'])): ?><a class="btn btn-light" href="<?= site_url('quotations/edit/'.$doc['id']) ?>"><i class="bi bi-pencil"></i> Edit</a><?php endif; ?>
		<?= form_open('quotations/duplicate/'.$doc['id'], array('class' => 'd-inline')) ?><button class="btn btn-light" type="submit"><i class="bi bi-copy"></i> Duplicate</button><?= form_close() ?>
		<?php if (is_admin() OR $doc['status'] === 'draft') echo delete_button('quotations/delete/'.$doc['id'], 'Delete quotation '.$doc['number'].'?', 'Delete', 'btn btn-outline-danger'); ?>
	</div>
</div>
<?php if ( ! Billing_rules::quotation_editable($doc['status'], $doc['converted_invoice_id'])): ?>
<div class="alert alert-light border small" role="note"><i class="bi bi-lock"></i> This quotation has been <?= empty($doc['converted_invoice_id']) ? 'sent' : 'converted' ?> and is locked. Only its status can change<?= empty($doc['converted_invoice_id']) ? '' : ' (not after conversion)' ?>; use <strong>Duplicate</strong> to change anything else.</div>
<?php endif; ?>
<?php if (empty($doc['converted_invoice_id'])): ?>
<div class="card mb-3"><div class="card-body d-flex flex-wrap align-items-center gap-2">
	<span class="text-muted small me-1">Set status:</span>
	<?php foreach (Quotation_model::$statuses as $s): if ( ! Billing_rules::quotation_status_allowed($doc['status'], $s, $doc['converted_invoice_id'], Quotation_model::$statuses)) continue; ?>
		<?= form_open('quotations/status/'.$doc['id'], array('class' => 'd-inline')) ?><input type="hidden" name="status" value="<?= e($s) ?>"><button class="btn btn-sm btn-<?= $s === 'accepted' ? 'success' : ($s === 'rejected' ? 'outline-danger' : 'outline-secondary') ?>" type="submit"><?= e(ucfirst($s)) ?></button><?= form_close() ?>
	<?php endforeach; ?>
</div></div>
<?php endif; ?>
<?php $this->load->view('docs/summary'); ?>
