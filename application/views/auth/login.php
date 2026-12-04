<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<title>Sign in · <?= e(PRODUCT_NAME) ?></title>
	<link rel="icon" type="image/png" href="<?= base_url('assets/img/mg-logo.png') ?>">
	<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
	<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
	<link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=18') ?>">
</head>
<body>
<main class="auth-wrap">
	<div class="auth-card">
		<div class="d-flex align-items-center gap-2 mb-4">
			<img class="brand-logo" src="<?= base_url('assets/img/mg-logo.png') ?>" alt="<?= e(PRODUCT_NAME) ?> logo" width="34" height="34">
			<div>
				<div class="fw-bold"><?= e(PRODUCT_NAME) ?></div>
				<?php if (setting('company_name')): ?><div class="text-muted small"><?= e(setting('company_name')) ?></div><?php endif; ?>
			</div>
		</div>
		<h1 class="h4 fw-bold mb-1">Welcome back</h1>
		<p class="text-muted mb-4">Sign in to continue.</p>
		<?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div><?php endif; ?>
		<?php if (validation_errors()): ?><div class="alert alert-danger py-2" role="alert"><?= validation_errors('<div>', '</div>') ?></div><?php endif; ?>
		<?= form_open(current_url().($this->input->get('next') ? '?next='.rawurlencode($this->input->get('next')) : ''), array('novalidate' => 'novalidate')) ?>
			<div class="mb-3">
				<label class="form-label" for="email">Email <span class="req">*</span></label>
				<input class="form-control form-control-lg" type="email" id="email" name="email" autocomplete="username" required value="<?= e(set_value('email')) ?>" placeholder="you@company.com">
			</div>
			<div class="mb-4">
				<label class="form-label" for="password">Password <span class="req">*</span></label>
				<input class="form-control form-control-lg" type="password" id="password" name="password" autocomplete="current-password" required>
			</div>
			<button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-box-arrow-in-right"></i> Sign in</button>
		<?= form_close() ?>
		<p class="text-muted small mt-4 mb-0"><i class="bi bi-shield-lock"></i> Accounts are created by an administrator.</p>
		<p class="text-muted small mt-3 mb-0">Build with <a href="<?= e(PRODUCT_URL) ?>" target="_blank" rel="noopener noreferrer"><?= e(PRODUCT_NAME) ?></a></p>
	</div>
</main>
</body>
</html>
