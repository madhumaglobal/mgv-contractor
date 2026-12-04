<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($u) { return set_value($k, isset($u[$k]) ? $u[$k] : ''); };
?>
<div class="page-head">
	<div>
		<h2>My profile</h2>
		<div class="sub">Update your name, email or password. Role: <?= e(ucfirst(current_user('role'))) ?>.</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= site_url('dashboard') ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors'); ?>
<?= form_open(current_url()) ?>
<div class="form-shell">
	<div class="card">
		<div class="card-header"><i class="bi bi-person"></i> Account details</div>
		<div class="card-body row g-3">
			<div class="col-md-6">
				<label class="form-label" for="name">Name <span class="req">*</span></label>
				<input class="form-control" id="name" name="name" required maxlength="120" value="<?= e($v('name')) ?>" autocomplete="name">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="email">Email <span class="req">*</span></label>
				<input class="form-control" type="email" id="email" name="email" required maxlength="191" value="<?= e($v('email')) ?>" autocomplete="username">
			</div>
			<div class="col-12"><hr class="form-divider"><div class="form-section-title">Change password</div></div>
			<div class="col-md-6">
				<label class="form-label" for="password">New password</label>
				<input class="form-control" type="password" id="password" name="password" minlength="10" autocomplete="new-password">
				<div class="form-text">Leave blank to keep your current password. At least 10 characters.</div>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="password_confirm">Confirm new password</label>
				<input class="form-control" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">
			</div>
		</div>
		<div class="form-actions">
			<a class="btn btn-light" href="<?= site_url('dashboard') ?>">Cancel</a>
			<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save profile</button>
		</div>
	</div>
</div>
<?= form_close() ?>
