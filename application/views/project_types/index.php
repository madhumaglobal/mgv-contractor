<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div>
		<h2>Project types</h2>
		<div class="sub">Hotel area types shown when adding or editing a site. Inactive types are hidden from new sites.</div>
	</div>
</div>
<div class="row g-3">
	<div class="col-lg-4">
		<div class="card">
			<div class="card-header"><i class="bi bi-<?= $edit ? 'pencil' : 'plus-lg' ?>"></i> <?= $edit ? 'Edit type' : 'Add type' ?></div>
			<?= form_open('project-types/save'.($edit ? '/'.$edit['id'] : '')) ?>
			<div class="card-body row g-3">
				<div class="col-12">
					<label class="form-label" for="name">Name <span class="req">*</span></label>
					<input class="form-control" id="name" name="name" required maxlength="100" value="<?= e($edit['name'] ?? '') ?>" placeholder="e.g. Guest rooms / suites">
				</div>
				<div class="col-12">
					<label class="form-label" for="description">Description</label>
					<input class="form-control" id="description" name="description" maxlength="255" value="<?= e($edit['description'] ?? '') ?>">
				</div>
				<div class="col-12">
					<label class="form-label" for="sort_order">Sort order</label>
					<input class="form-control" type="number" min="0" max="9999" id="sort_order" name="sort_order" value="<?= e(isset($edit['sort_order']) ? $edit['sort_order'] : '0') ?>">
					<div class="form-text">Lower numbers appear first in the site form.</div>
				</div>
				<div class="col-12">
					<label class="form-label" for="is_active">Status</label>
					<select class="form-select" id="is_active" name="is_active">
						<option value="1">Active</option>
						<option value="0"<?= isset($edit['is_active']) && ! $edit['is_active'] ? ' selected' : '' ?>>Inactive (hidden from new sites)</option>
					</select>
				</div>
				<?php if ($edit): ?><div class="col-12 small text-muted">Internal code: <code><?= e($edit['code']) ?></code> (kept so existing sites stay linked)</div><?php endif; ?>
			</div>
			<div class="form-actions">
				<?php if ($edit): ?><a class="btn btn-light" href="<?= site_url('project-types') ?>">Cancel</a><?php endif; ?>
				<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save</button>
			</div>
			<?= form_close() ?>
		</div>
	</div>
	<div class="col-lg-8">
		<div class="card">
			<div class="table-responsive" data-scroll-label="Project types">
				<table class="table table-hover align-middle table-stack">
					<thead><tr><th>Name</th><th>Status</th><th class="num">Order</th><th class="num">Sites</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
					<tbody>
					<?php if ( ! $rows): ?><tr><td colspan="5" class="empty">No project types yet.</td></tr><?php endif; ?>
					<?php foreach ($rows as $t): ?>
						<tr>
							<td data-label="Name"><strong><?= e($t['name']) ?></strong><div class="small text-muted"><?= e($t['description'] ?: $t['code']) ?></div></td>
							<td data-label="Status"><?= status_badge($t['is_active'] ? 'active' : 'inactive') ?></td>
							<td data-label="Order" class="num"><?= (int) $t['sort_order'] ?></td>
							<td data-label="Sites" class="num"><?= (int) $t['site_count'] ?></td>
							<td class="text-end text-nowrap"><a class="btn btn-sm btn-light" href="<?= site_url('project-types?edit='.$t['id']) ?>"><i class="bi bi-pencil"></i> Edit</a>
								<?= delete_button('project-types/delete/'.$t['id'], 'Delete project type '.$t['name'].'?', '', 'btn btn-sm btn-light text-danger') ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
