<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($site) { return set_value($k, isset($site[$k]) ? $site[$k] : ''); };
$cancel = site_url(isset($site['id']) ? 'sites/'.$site['id'] : 'sites');
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?></h2>
		<div class="sub">A site is a hotel project area you bill against — rooms, lobby, F&amp;B, banquet, spa, and so on.</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors'); ?>
<?php if ( ! $clients): ?><div class="alert alert-info">Add a client first. <a href="<?= site_url('clients/create') ?>">New client</a></div><?php endif; ?>
<?= form_open(current_url()) ?>
<div class="row g-3">
	<div class="col-lg-8">
		<div class="card">
			<div class="card-header"><i class="bi bi-geo-alt"></i> Site</div>
			<div class="card-body row g-3">
				<div class="col-md-6">
					<label class="form-label" for="client_id">Client <span class="req">*</span></label>
					<select class="form-select" id="client_id" name="client_id" required>
						<option value="">Select client</option>
						<?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $v('client_id') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
					</select>
					<?php if ( ! empty($move_block)): ?><div class="form-text"><i class="bi bi-lock"></i> <?= e($move_block) ?></div><?php endif; ?>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="name">Site / project name <span class="req">*</span></label>
					<input class="form-control" id="name" name="name" required maxlength="150" value="<?= e($v('name')) ?>" placeholder="e.g. Grand Plaza — Floor 3 guest rooms">
				</div>
				<div class="col-md-6">
					<label class="form-label" for="site_type">Area / project type <span class="req">*</span></label>
					<select class="form-select" id="site_type" name="site_type" required>
						<?php foreach ($site_type_options as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('site_type') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
					</select>
					<?php if (is_admin()): ?><div class="form-text"><a href="<?= site_url('project-types') ?>">Manage project types</a></div><?php endif; ?>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="domain">Floor / wing / area ref</label>
					<input class="form-control" id="domain" name="domain" maxlength="191" value="<?= e($v('domain')) ?>" placeholder="e.g. Wing A, Floors 2–4">
				</div>
				<div class="col-12">
					<label class="form-label" for="address">Property / site address</label>
					<textarea class="form-control" id="address" name="address" rows="2" placeholder="Hotel property address"><?= e($v('address')) ?></textarea>
				</div>
				<div class="col-12">
					<label class="form-label" for="notes">Notes</label>
					<textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Internal notes"><?= e($v('notes')) ?></textarea>
				</div>
			</div>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="form-side">
			<div class="card mb-3">
				<div class="card-header"><i class="bi bi-sliders"></i> Plan</div>
				<div class="card-body">
					<div class="mb-3">
						<label class="form-label" for="start_date">Start date</label>
						<input class="form-control" type="date" id="start_date" name="start_date" value="<?= e($v('start_date')) ?>">
					</div>
					<div class="mb-3">
						<label class="form-label" for="status">Status</label>
						<select class="form-select" id="status" name="status">
							<?php foreach (Site_model::$statuses as $s): ?><option value="<?= e($s) ?>"<?= $v('status') === $s ? ' selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?>
						</select>
					</div>
					<div>
						<label class="form-label" for="budget">Budget (₹)</label>
						<input class="form-control text-end" type="number" min="0" step="0.01" id="budget" name="budget" value="<?= e($v('budget')) ?>" placeholder="0.00">
					</div>
				</div>
			</div>
			<div class="form-actions form-actions-stack">
				<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save site</button>
				<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
			</div>
		</div>
	</div>
</div>
<?= form_close() ?>
