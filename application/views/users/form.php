<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($u) { return set_value($k, isset($u[$k]) ? $u[$k] : ''); };
$cancel = site_url('users');
$editing = isset($u['id']);
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?></h2>
		<div class="sub"><?= $editing ? 'Update name, role, status or password.' : 'Create a staff or admin login.' ?></div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors'); ?>
<?= form_open(current_url()) ?>
<div class="form-shell">
	<div class="card">
		<div class="card-header"><i class="bi bi-person-gear"></i> User account</div>
		<div class="card-body row g-3">
			<div class="col-md-6">
				<label class="form-label" for="name">Name <span class="req">*</span></label>
				<input class="form-control" id="name" name="name" required maxlength="120" value="<?= e($v('name')) ?>" autocomplete="name">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="email">Email <span class="req">*</span></label>
				<input class="form-control" type="email" id="email" name="email" required maxlength="191" value="<?= e($v('email')) ?>" autocomplete="off">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="role">Role</label>
				<select class="form-select" id="role" name="role">
					<?php foreach (array('staff', 'admin') as $r): ?><option value="<?= e($r) ?>"<?= $v('role') === $r ? ' selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
				</select>
				<div class="form-text">Admins manage settings, users and deletions.</div>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="is_active">Status</label>
				<select class="form-select" id="is_active" name="is_active">
					<option value="1">Active</option>
					<option value="0"<?= (string) $v('is_active') === '0' ? ' selected' : '' ?>>Inactive</option>
				</select>
			</div>
			<div class="col-12"><hr class="form-divider"><div class="form-section-title">Password</div></div>
			<div class="col-md-6">
				<label class="form-label" for="password"><?= $editing ? 'New password' : 'Password' ?><?= $editing ? '' : ' <span class="req">*</span>' ?></label>
				<input class="form-control" type="password" id="password" name="password" minlength="10" autocomplete="new-password"<?= $editing ? '' : ' required' ?>>
				<div class="form-text"><?= $editing ? 'Leave blank to keep the current password.' : 'At least 10 characters.' ?></div>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="password_confirm">Confirm password<?= $editing ? '' : ' <span class="req">*</span>' ?></label>
				<input class="form-control" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">
			</div>
		</div>
		<div class="form-actions">
			<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
			<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save user</button>
		</div>
	</div>
</div>
<?= form_close() ?>
