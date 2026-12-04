<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div><h2>Day labour</h2><div class="sub">Labourer profiles, monthly site work and payments. Wages post as site expenses.</div></div>
	<div class="actions"><a class="btn btn-primary" href="<?= site_url('labour/create') ?>"><i class="bi bi-plus-lg"></i> New labourer</a></div>
</div>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="filters" data-autosubmit role="search">
		<div><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Name, mobile, account"></div>
		<div><label class="form-label" for="is_active">Status</label><select class="form-select" id="is_active" name="is_active">
			<option value="1"<?= (string) $f['is_active'] === '1' ? ' selected' : '' ?>>Active</option>
			<option value="0"<?= (string) $f['is_active'] === '0' ? ' selected' : '' ?>>Inactive</option>
			<option value="all"<?= (string) $f['is_active'] === 'all' ? ' selected' : '' ?>>All</option>
		</select></div>
		<div class="d-flex gap-2"><button class="btn btn-outline-primary flex-fill" type="submit"><i class="bi bi-search"></i> Filter</button><a class="btn btn-light" href="<?= site_url('labour') ?>">Reset</a></div>
	</form>
</div></div>
<div class="card"><div class="table-responsive" data-scroll-label="Day labour">
	<table class="table table-hover align-middle table-stack">
		<thead><tr><th>Labourer</th><th>Mobile</th><th>Status</th><th class="num">Earned</th><th class="num">Payments</th><th class="num">Payable</th></tr></thead>
		<tbody>
		<?php foreach ($rows as $r):
			$payable = round((float) $r['earned'] - (float) $r['advanced'], 2); ?>
			<tr>
				<td data-label="Labourer">
					<div class="d-flex align-items-center gap-2">
						<?php if ( ! empty($r['photo_file'])): ?>
							<span class="labour-avatar"><img src="<?= site_url('labour/photo/'.$r['id']) ?>" alt=""></span>
						<?php else: ?>
							<span class="labour-avatar labour-avatar-empty" aria-hidden="true"><i class="bi bi-person"></i></span>
						<?php endif; ?>
						<div class="min-w-0">
							<a class="row-link" href="<?= site_url('labour/'.$r['id']) ?>"><?= e($r['name']) ?></a>
							<div class="small text-muted"><?= e($r['mobile']) ?></div>
						</div>
					</div>
				</td>
				<td data-label="Mobile"><?= e($r['mobile']) ?></td>
				<td data-label="Status"><?= status_badge($r['is_active'] ? 'active' : 'inactive') ?></td>
				<td data-label="Earned" class="num"><?= e(inr($r['earned'])) ?></td>
				<td data-label="Payments" class="num"><?= e(inr($r['advanced'])) ?></td>
				<td data-label="Payable" class="num fw-semibold <?= $payable >= 0 ? 'text-profit' : 'text-loss' ?>"><?= e(inr($payable)) ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $rows): ?><tr><td colspan="6" class="empty"><i class="bi bi-person-badge"></i>No labourers yet. <a href="<?= site_url('labour/create') ?>">Add the first</a></td></tr><?php endif; ?>
		</tbody>
	</table>
</div>
<?php $this->load->view('partials/pagination', array('query' => $f)); ?>
</div>
