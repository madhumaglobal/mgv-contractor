<?php defined('BASEPATH') OR exit('No direct script access allowed'); $inv = $kind === 'invoices'; ?>
<div class="page-head">
	<div><h2><?= e($label) ?>s</h2><div class="sub"><?= $inv ? 'Bills raised per site, with GST and payments.' : 'Estimates sent to clients per site.' ?></div></div>
	<div class="actions"><a class="btn btn-primary" href="<?= site_url($kind.'/create') ?>"><i class="bi bi-plus-lg"></i> New <?= strtolower($label) ?></a></div>
</div>
<ul class="nav nav-pills nav-pills-soft mb-3 flex-nowrap scroll-x">
	<?php $q = $f; unset($q['status']); ?>
	<li class="nav-item"><a class="nav-link<?= $f['status'] === '' ? ' active' : '' ?>" href="?<?= e(http_build_query($q)) ?>">All</a></li>
	<?php foreach ($statuses as $s): $q['status'] = $s; ?>
		<li class="nav-item"><a class="nav-link text-nowrap<?= $f['status'] === $s ? ' active' : '' ?>" href="?<?= e(http_build_query($q)) ?>"><?= e(ucwords(str_replace('_', ' ', $s))) ?></a></li>
	<?php endforeach; ?>
</ul>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="filters" data-autosubmit role="search">
		<input type="hidden" name="status" value="<?= e($f['status']) ?>">
		<div><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Number, client, site"></div>
		<div><label class="form-label" for="client_id">Client</label><select class="form-select" id="client_id" name="client_id" data-client-filter="#site_id"><option value="">All clients</option>
			<?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['client_id'] == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="site_id">Site</label><select class="form-select" id="site_id" name="site_id"><option value="">All sites</option>
			<?php foreach ($sites as $s): ?><option value="<?= (int) $s['id'] ?>" data-client="<?= (int) $s['client_id'] ?>"<?= $f['site_id'] == $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
		<div><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
		<div class="d-flex gap-2"><button class="btn btn-outline-primary flex-fill" type="submit"><i class="bi bi-search"></i> Filter</button><a class="btn btn-light" href="<?= site_url($kind) ?>">Reset</a></div>
	</form>
</div></div>
<div class="card"><div class="table-responsive" data-scroll-label="<?= e($label) ?>s">
	<table class="table table-hover align-middle table-stack">
		<thead><tr><th>Number</th><th>Date</th><th>Client / site</th><th><?= $inv ? 'Due' : 'Valid until' ?></th><th>Status</th><th class="num">Total</th><?php if ($inv): ?><th class="num">Balance</th><?php endif; ?></tr></thead>
		<tbody>
		<?php foreach ($rows as $r): ?>
			<tr>
				<td data-label="Number"><a class="row-link" href="<?= site_url($kind.'/'.$r['id']) ?>"><?= e($r['number']) ?></a></td>
				<td data-label="Date"><?= e(fmt_date($r[$date_field])) ?></td>
				<td data-label="Client"><?= e($r['client_name']) ?><div class="small text-muted"><a class="text-muted" href="<?= site_url('sites/'.$r['site_id']) ?>"><?= e($r['site_name']) ?></a></div></td>
				<td data-label="<?= $inv ? 'Due' : 'Valid until' ?>"><?= e(fmt_date($inv ? $r['due_date'] : $r['valid_until'])) ?></td>
				<td data-label="Status"><?= status_badge($r['status']) ?><?php if ( ! $inv && $r['converted_invoice_id']): ?> <span class="badge rounded-pill badge-soft-primary">Invoiced</span><?php endif; ?></td>
				<td data-label="Total" class="num fw-semibold"><?= e(inr($r['total'])) ?></td>
				<?php if ($inv): ?><td data-label="Balance" class="num <?= $r['balance_due'] > 0 ? 'text-danger' : 'text-muted' ?>"><?= e(inr($r['balance_due'])) ?></td><?php endif; ?>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $rows): ?><tr><td colspan="7" class="empty"><i class="bi bi-inbox"></i>Nothing here yet.</td></tr><?php endif; ?>
		</tbody>
	</table>
</div></div>
<?php $this->load->view('partials/pagination', array('query' => $f)); ?>
