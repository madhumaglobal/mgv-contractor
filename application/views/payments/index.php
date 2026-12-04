<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head"><div><h2>Payments</h2><div class="sub">All money received. To record a payment, open the invoice.</div></div>
	<div class="actions"><a class="btn btn-primary" href="<?= site_url('invoices?status=unpaid') ?>"><i class="bi bi-receipt"></i> Open invoices</a></div></div>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="filters" data-autosubmit>
		<div><label class="form-label" for="client_id">Client</label><select class="form-select" id="client_id" name="client_id" data-client-filter="#site_id"><option value="">All clients</option>
			<?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['client_id'] == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="site_id">Site</label><select class="form-select" id="site_id" name="site_id"><option value="">All sites</option>
			<?php foreach ($sites as $s): ?><option value="<?= (int) $s['id'] ?>" data-client="<?= (int) $s['client_id'] ?>"<?= $f['site_id'] == $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="mode">Mode</label><select class="form-select" id="mode" name="mode"><option value="">All</option>
			<?php foreach (payment_modes() as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['mode'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
		<div><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
		<div><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-search"></i> Filter</button></div>
	</form>
</div></div>
<div class="card"><div class="table-responsive" data-scroll-label="Payments"><table class="table table-hover align-middle table-stack">
	<thead><tr><th>Date</th><th>Invoice</th><th>Client / site</th><th>Mode</th><th>Reference</th><th class="num">Amount</th></tr></thead>
	<tbody>
	<?php foreach ($rows as $p): ?>
		<tr><td data-label="Date"><?= e(fmt_date($p['payment_date'])) ?></td><td data-label="Invoice"><a class="row-link" href="<?= site_url('invoices/'.$p['invoice_id']) ?>"><?= e($p['invoice_number']) ?></a></td>
			<td data-label="Client"><?= e($p['client_name']) ?><div class="small text-muted"><?= e($p['site_name']) ?></div></td><td data-label="Mode"><?= e(mode_label($p['mode'])) ?></td><td data-label="Reference"><?= e($p['reference']) ?></td><td data-label="Amount" class="num fw-semibold"><?= e(inr($p['amount'])) ?></td></tr>
	<?php endforeach; ?>
	<?php if ( ! $rows): ?><tr><td colspan="6" class="empty"><i class="bi bi-cash"></i>No payments in this range.</td></tr><?php endif; ?>
	</tbody>
	<?php if ($rows): ?><tfoot><tr><td colspan="5">Total</td><td class="num"><?= e(inr(array_sum(array_column($rows, 'amount')))) ?></td></tr></tfoot><?php endif; ?>
</table></div></div>
