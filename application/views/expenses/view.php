<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div><div class="small text-muted"><a href="<?= site_url('expenses') ?>">Expenses</a> / <a href="<?= site_url('sites/'.$x['site_id']) ?>"><?= e($x['site_name']) ?></a></div>
		<h2><?= e(inr($x['total'])) ?> <span class="badge rounded-pill badge-soft-warning"><?= e($x['category_name']) ?></span></h2>
		<div class="sub"><?= e(fmt_date($x['expense_date'])) ?> · <?= e($x['vendor'] ?: 'No vendor') ?></div></div>
	<div class="actions"><a class="btn btn-outline-primary" href="<?= site_url('expenses/edit/'.$x['id']) ?>"><i class="bi bi-pencil"></i> Edit</a>
		<?php if (is_admin()) echo delete_button('expenses/delete/'.$x['id'], 'Delete this expense?', 'Delete', 'btn btn-outline-danger'); ?></div>
</div>
<div class="row g-3">
	<div class="col-lg-7"><div class="card"><div class="card-body"><dl class="dl-grid">
		<dt>Client</dt><dd><a href="<?= site_url('clients/'.$x['client_id']) ?>"><?= e($x['client_name']) ?></a></dd>
		<dt>Site</dt><dd><a href="<?= site_url('sites/'.$x['site_id']) ?>"><?= e($x['site_name']) ?></a></dd>
		<dt>Category</dt><dd><?= e($x['category_name']) ?></dd>
		<dt>Vendor</dt><dd><?= e($x['vendor'] ?: '—') ?><?= $x['vendor_gstin'] ? ' · GSTIN '.e($x['vendor_gstin']) : '' ?></dd>
		<dt>Amount</dt><dd><?= e(inr($x['amount'])) ?></dd>
		<dt>GST</dt><dd><?= e((float) $x['gst_rate']) ?>% = <?= e(inr($x['gst_amount'])) ?></dd>
		<dt>Total</dt><dd class="fw-bold"><?= e(inr($x['total'])) ?></dd>
		<dt>Paid by</dt><dd><?= e(mode_label($x['payment_mode'])) ?></dd>
		<dt>Reference</dt><dd><?= e($x['reference'] ?: '—') ?></dd>
		<dt>Notes</dt><dd><?= nl2br(e($x['notes'] ?: '—')) ?></dd>
		<dt>Added by</dt><dd><?= e($x['user_name'] ?: '—') ?> · <?= e(fmt_date($x['created_at'], 'd M Y H:i')) ?></dd>
	</dl></div></div></div>
	<div class="col-lg-5"><div class="card"><div class="card-header"><i class="bi bi-paperclip"></i> Receipt</div><div class="card-body">
		<?php if ($x['receipt_file']): ?>
			<?php if (strpos($x['receipt_mime'], 'image/') === 0): ?><img class="img-fluid rounded border mb-2" src="<?= site_url('expenses/receipt/'.$x['id']) ?>" alt="Receipt image"><?php endif; ?>
			<div class="d-flex gap-2"><a class="btn btn-outline-primary btn-sm" href="<?= site_url('expenses/receipt/'.$x['id']) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Open</a>
			<a class="btn btn-light btn-sm" href="<?= site_url('expenses/receipt/'.$x['id'].'?download=1') ?>"><i class="bi bi-download"></i> Download</a></div>
			<div class="small text-muted mt-2"><?= e($x['receipt_name']) ?></div>
		<?php else: ?><div class="empty"><i class="bi bi-file-earmark-x"></i>No receipt attached. <a href="<?= site_url('expenses/edit/'.$x['id']) ?>">Upload one</a></div><?php endif; ?>
	</div></div></div>
</div>
