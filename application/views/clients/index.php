<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div><h2>Clients</h2><div class="sub">Everyone you bill. Each client can have many sites.</div></div>
	<div class="actions"><a class="btn btn-primary" href="<?= site_url('clients/create') ?>"><i class="bi bi-person-plus"></i> New client</a></div>
</div>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="filters" data-autosubmit role="search">
		<div><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Name, company, email, phone, GSTIN"></div>
		<div><label class="form-label" for="status">Status</label>
			<select class="form-select" id="status" name="status"><option value="">All</option>
				<?php foreach (array('active', 'inactive') as $s): ?><option value="<?= e($s) ?>"<?= $f['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
			</select></div>
		<div><label class="form-label" for="state">State</label>
			<select class="form-select" id="state" name="state"><option value="">All states</option>
				<?php foreach (gst_states() as $c => $n): ?><option value="<?= e($c) ?>"<?= $f['state'] === (string) $c ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
			</select></div>
		<div class="d-flex gap-2"><button class="btn btn-outline-primary flex-fill" type="submit"><i class="bi bi-search"></i> Filter</button><a class="btn btn-light" href="<?= site_url('clients') ?>">Reset</a></div>
	</form>
</div></div>
<div class="card">
	<div class="table-responsive" data-scroll-label="Clients">
		<table class="table table-hover align-middle table-stack">
			<thead><tr><th>Client</th><th>Contact</th><th>State</th><th class="num">Sites</th><th class="num">Invoiced</th><th class="num">Outstanding</th><th>Status</th></tr></thead>
			<tbody>
			<?php foreach ($clients as $c): ?>
				<tr>
					<td data-label="Client"><a class="row-link" href="<?= site_url('clients/'.$c['id']) ?>"><?= e($c['name']) ?></a><div class="small text-muted"><?= e($c['company']) ?></div></td>
					<td data-label="Contact"><div class="small"><?= e($c['email']) ?></div><div class="small text-muted"><?= e($c['phone']) ?></div></td>
					<td data-label="State"><?= e(state_name($c['state_code'])) ?><?php if ($c['gstin']): ?><div class="small text-muted"><?= e($c['gstin']) ?></div><?php endif; ?></td>
					<td data-label="Sites" class="num"><?= (int) $c['site_count'] ?></td>
					<td data-label="Invoiced" class="num"><?= e(inr($c['invoiced'])) ?></td>
					<td data-label="Outstanding" class="num <?= $c['outstanding'] > 0 ? 'text-danger fw-semibold' : '' ?>"><?= e(inr($c['outstanding'])) ?></td>
					<td data-label="Status"><?= status_badge($c['status']) ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $clients): ?><tr><td colspan="7" class="empty"><i class="bi bi-people"></i>No clients match. <a href="<?= site_url('clients/create') ?>">Add a client</a></td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
<?php $this->load->view('partials/pagination', array('query' => $f)); ?>
