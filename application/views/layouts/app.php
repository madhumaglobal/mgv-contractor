<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<title><?= e($page_title) ?> · <?= e(PRODUCT_NAME) ?></title>
	<link rel="icon" type="image/png" href="<?= base_url('assets/img/mg-logo.png') ?>">
	<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
	<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
	<link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=20') ?>">
</head>
<body>
<?php
	$nav_item = function ($seg, $url, $icon, $label) {
		$active = nav_active($seg);
		return '<a class="nav-link'.$active.'" href="'.site_url($url).'">'
			.'<span class="nav-ico" aria-hidden="true"><i class="bi '.$icon.'"></i></span>'
			.'<span>'.e($label).'</span></a>';
	};
	$user_name = (string) current_user('name');
	$user_initial = function_exists('mb_substr')
		? mb_strtoupper(mb_substr($user_name, 0, 1))
		: strtoupper(substr($user_name, 0, 1));
	$tenant_company = setting('company_name', '');
?>
<a class="visually-hidden-focusable skip-link" href="#content">Skip to content</a>
<div class="app">
	<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Main navigation">
		<div class="sidebar-inner">
		<div class="sidebar-brand">
			<img class="brand-logo" src="<?= base_url('assets/img/mg-logo.png') ?>" alt="" aria-hidden="true" width="34" height="34">
			<div class="brand-text">
				<strong><?= e(PRODUCT_NAME) ?></strong>
				<?php if ($tenant_company !== ''): ?><small><?= e($tenant_company) ?></small><?php endif; ?>
			</div>
			<button type="button" class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close menu"></button>
		</div>
		<nav class="sidebar-nav">
			<?= $nav_item('dashboard', 'dashboard', 'bi-grid-1x2', 'Dashboard') ?>
			<div class="nav-section">Manage</div>
			<?= $nav_item('clients', 'clients', 'bi-people', 'Clients') ?>
			<?= $nav_item('sites', 'sites', 'bi-geo-alt', 'Sites') ?>
			<?php if (is_admin()): ?>
			<?= $nav_item('labour', 'labour', 'bi-person-badge', 'Day labour') ?>
			<?php endif; ?>
			<div class="nav-section">Billing</div>
			<?= $nav_item('quotations', 'quotations', 'bi-file-earmark-text', 'Quotations') ?>
			<?= $nav_item('invoices', 'invoices', 'bi-receipt', 'Invoices') ?>
			<?= $nav_item('payments', 'payments', 'bi-cash-coin', 'Payments') ?>
			<?= $nav_item('expenses', 'expenses', 'bi-wallet2', 'Expenses') ?>
			<div class="nav-section">Insights</div>
			<?= $nav_item('reports', 'reports', 'bi-bar-chart-line', 'Reports') ?>
			<div class="nav-section">Setup</div>
			<?= $nav_item('categories', 'categories', 'bi-tags', 'Expense categories') ?>
			<?php if (is_admin()): ?>
			<?= $nav_item('project-types', 'project-types', 'bi-building', 'Project types') ?>
			<?= $nav_item('settings', 'settings', 'bi-gear', 'Settings') ?>
			<?= $nav_item('updates', 'updates', 'bi-arrow-repeat', 'Updates') ?>
			<?= $nav_item('users', 'users', 'bi-person-gear', 'Users') ?>
			<?php endif; ?>
		</nav>
		</div>
	</aside>

	<div class="main">
		<header class="topbar">
			<button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu"><i class="bi bi-list"></i></button>
			<h1 class="topbar-title"><?= e($page_title) ?></h1>
			<div class="topbar-actions">
				<div class="dropdown">
					<button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="New"><i class="bi bi-plus-lg"></i><span class="d-none d-sm-inline"> New</span></button>
					<ul class="dropdown-menu dropdown-menu-end shadow">
						<li><a class="dropdown-item" href="<?= site_url('quotations/create') ?>"><i class="bi bi-file-earmark-text me-2"></i>Quotation</a></li>
						<li><a class="dropdown-item" href="<?= site_url('invoices/create') ?>"><i class="bi bi-receipt me-2"></i>Invoice</a></li>
						<li><a class="dropdown-item" href="<?= site_url('expenses/create') ?>"><i class="bi bi-wallet2 me-2"></i>Expense</a></li>
						<li><hr class="dropdown-divider"></li>
						<li><a class="dropdown-item" href="<?= site_url('clients/create') ?>"><i class="bi bi-person-plus me-2"></i>Client</a></li>
						<li><a class="dropdown-item" href="<?= site_url('sites/create') ?>"><i class="bi bi-geo-alt me-2"></i>Site</a></li>
					</ul>
				</div>
				<div class="dropdown">
					<button class="btn topbar-user" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
						<span class="topbar-user-avatar" aria-hidden="true"><?= e($user_initial) ?></span>
						<span class="topbar-user-text d-none d-sm-flex">
							<span class="topbar-user-name"><?= e($user_name) ?></span>
							<span class="topbar-user-role"><?= e(ucfirst(current_user('role'))) ?></span>
						</span>
						<i class="bi bi-chevron-down topbar-user-caret" aria-hidden="true"></i>
					</button>
					<ul class="dropdown-menu dropdown-menu-end shadow topbar-user-menu">
						<li class="px-3 py-2">
							<div class="fw-semibold text-truncate"><?= e($user_name) ?></div>
							<div class="small text-muted text-truncate"><?= e(current_user('email')) ?></div>
						</li>
						<li><hr class="dropdown-divider"></li>
						<li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="bi bi-person me-2"></i>My profile</a></li>
						<?php if (is_admin()): ?>
						<li><a class="dropdown-item" href="<?= site_url('settings') ?>"><i class="bi bi-gear me-2"></i>Settings</a></li>
						<li><a class="dropdown-item" href="<?= site_url('users') ?>"><i class="bi bi-people me-2"></i>Users</a></li>
						<li><hr class="dropdown-divider"></li>
						<?php endif; ?>
						<li>
							<?= form_open('logout') ?>
								<button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
							<?= form_close() ?>
						</li>
					</ul>
				</div>
			</div>
		</header>
		<main class="content" id="content" tabindex="-1">
			<?php $available_update = release_notice(); if (is_array($available_update)): ?>
				<div class="update-banner" role="status">
					<div class="update-banner-copy">
						<span class="update-banner-mark" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></span>
						<div>
							<p class="update-banner-title"><?= e(PRODUCT_NAME) ?> <?= e($available_update['version']) ?> is ready to install</p>
							<p class="update-banner-meta">This site is currently on version <?= e(PRODUCT_VERSION) ?>.</p>
						</div>
					</div>
					<a class="btn btn-sm btn-warning" href="<?= site_url('updates') ?>">Review update</a>
				</div>
			<?php endif; ?>
			<?php $flash = $this->session->flashdata('flash'); if ($flash): ?>
				<div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
					<?= e($flash['message']) ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
				</div>
			<?php endif; ?>
			<?php if ($this->input->get('too_large') === '1'): ?>
				<div class="alert alert-danger" role="alert" data-too-large>
					<strong>File too large.</strong> The upload was bigger than this server accepts (<?= e(Billing_rules::human_bytes(Billing_rules::ini_bytes(ini_get('post_max_size')))) ?> per request), so nothing was saved. Please choose a smaller file and submit the form again.
				</div>
			<?php endif; ?>
			<?php $this->load->view($content_view); ?>
		</main>
		<footer class="app-footer">
			<span class="app-footer-credit">Build with <a href="<?= e(PRODUCT_URL) ?>" target="_blank" rel="noopener noreferrer"><?= e(PRODUCT_NAME) ?></a></span>
			<span class="app-footer-version">Version <?= e(PRODUCT_VERSION) ?></span>
		</footer>
	</div>
</div>
<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<?php if ( ! empty($use_charts)): ?><script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script><?php endif; ?>
<script src="<?= base_url('assets/js/app.js?v=8') ?>"></script>
</body>
</html>
