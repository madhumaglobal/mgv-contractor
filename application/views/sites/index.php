<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div><h2>Sites</h2><div class="sub">Every quotation, invoice and expense belongs to a project site.</div></div>
	<div class="actions"><a class="btn btn-primary" href="<?= site_url('sites/create'.($f['client_id'] ? '?client_id='.$f['client_id'] : '')) ?>"><i class="bi bi-plus-lg"></i> New site</a></div>
</div>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="filters" data-autosubmit role="search">
		<div><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Site, floor/wing, address, client"></div>
		<div><label class="form-label" for="client_id">Client</label><select class="form-select" id="client_id" name="client_id"><option value="">All clients</option>
			<?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['client_id'] == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All</option>
			<?php foreach (Site_model::$statuses as $s): ?><option value="<?= e($s) ?>"<?= $f['status'] === $s ? ' selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?></select></div>
		<div class="d-flex gap-2"><button class="btn btn-outline-primary flex-fill" type="submit"><i class="bi bi-search"></i> Filter</button><a class="btn btn-light" href="<?= site_url('sites') ?>">Reset</a></div>
	</form>
</div></div>
<div class="card"><div class="table-responsive" data-scroll-label="Sites">
	<table class="table table-hover align-middle table-stack">
		<thead><tr><th>Site</th><th>Client</th><th>Type</th><th>Status</th><th class="num">Invoiced</th><th class="num">Outstanding</th><th class="num">Expenses</th><th class="num">Profit</th></tr></thead>
		<tbody>
		<?php $types = site_types(FALSE); foreach ($sites as $s): $m = $s['summary']; ?>
			<tr>
				<td data-label="Site"><a class="row-link" href="<?= site_url('sites/'.$s['id']) ?>"><?= e($s['name']) ?></a><?php if ($s['domain'] || $s['address']): ?><div class="small text-muted text-truncate" style="max-width:260px"><?= e($s['domain'] ?: $s['address']) ?></div><?php endif; ?></td>
				<td data-label="Client"><a href="<?= site_url('clients/'.$s['client_id']) ?>"><?= e($s['client_name']) ?></a></td>
				<td data-label="Type"><?= e(isset($types[$s['site_type']]) ? $types[$s['site_type']] : $s['site_type']) ?></td>
				<td data-label="Status"><?= status_badge($s['status']) ?></td>
				<td data-label="Invoiced" class="num"><?= e(inr($m['invoiced'])) ?></td>
				<td data-label="Outstanding" class="num"><?= e(inr($m['outstanding'])) ?></td>
				<td data-label="Expenses" class="num"><?= e(inr($m['expenses'])) ?></td>
				<td data-label="Profit" class="num fw-semibold <?= $m['profit'] >= 0 ? 'text-profit' : 'text-loss' ?>"><?= e(inr($m['profit'])) ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $sites): ?><tr><td colspan="8" class="empty"><i class="bi bi-geo"></i>No sites found.</td></tr><?php endif; ?>
		</tbody>
	</table>
</div></div>
<?php $this->load->view('partials/pagination', array('query' => $f)); ?>
