<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div>
		<h2>Expense categories</h2>
		<div class="sub">Group costs for the expense-by-category report.</div>
	</div>
</div>
<div class="row g-3">
	<div class="col-lg-4">
		<div class="card">
			<div class="card-header"><i class="bi bi-<?= $edit ? 'pencil' : 'plus-lg' ?>"></i> <?= $edit ? 'Edit category' : 'Add category' ?></div>
			<?= form_open('categories/save'.($edit ? '/'.$edit['id'] : '')) ?>
			<div class="card-body row g-3">
				<div class="col-12">
					<label class="form-label" for="name">Name <span class="req">*</span></label>
					<input class="form-control" id="name" name="name" required maxlength="100" value="<?= e($edit['name'] ?? '') ?>">
				</div>
				<div class="col-12">
					<label class="form-label" for="description">Description</label>
					<input class="form-control" id="description" name="description" maxlength="255" value="<?= e($edit['description'] ?? '') ?>">
				</div>
				<div class="col-12">
					<label class="form-label" for="is_active">Status</label>
					<select class="form-select" id="is_active" name="is_active">
						<option value="1">Active</option>
						<option value="0"<?= isset($edit['is_active']) && ! $edit['is_active'] ? ' selected' : '' ?>>Inactive (hidden from new expenses)</option>
					</select>
				</div>
			</div>
			<div class="form-actions">
				<?php if ($edit): ?><a class="btn btn-light" href="<?= site_url('categories') ?>">Cancel</a><?php endif; ?>
				<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save</button>
			</div>
			<?= form_close() ?>
		</div>
	</div>
	<div class="col-lg-8">
		<div class="card">
			<div class="table-responsive" data-scroll-label="Expense categories">
				<table class="table table-hover align-middle table-stack">
					<thead><tr><th>Name</th><th>Status</th><th class="num">Expenses</th><th class="num">Total</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
					<tbody>
					<?php foreach ($rows as $c): ?>
						<tr>
							<td data-label="Name"><strong><?= e($c['name']) ?></strong><div class="small text-muted"><?= e($c['description']) ?></div></td>
							<td data-label="Status"><?= status_badge($c['is_active'] ? 'active' : 'inactive') ?></td>
							<td data-label="Expenses" class="num"><?= (int) $c['expense_count'] ?></td>
							<td data-label="Total" class="num"><?= e(inr($c['expense_total'])) ?></td>
							<td class="text-end text-nowrap"><a class="btn btn-sm btn-light" href="<?= site_url('categories?edit='.$c['id']) ?>"><i class="bi bi-pencil"></i> Edit</a>
								<?php if (is_admin()) echo delete_button('categories/delete/'.$c['id'], 'Delete category '.$c['name'].'?', '', 'btn btn-sm btn-light text-danger'); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
