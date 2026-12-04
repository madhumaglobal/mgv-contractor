<?php
if ( ! defined('MGV_INSTALL_PAGE'))
{
	http_response_code(404);
	exit('Not found');
}

/**
 * Installer screen. Variables come from MGVInstaller::render().
 *
 * @var list<array{label: string, ok: bool, detail: string}> $requirements
 * @var array<string, string> $errors
 * @var array<string, string> $old
 * @var array{company_name: string, admin_email: string, login_url: string}|null $done
 * @var string $token
 * @var bool $blocked
 */
$e = function ($value) {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$field = function ($name) use ($old) {
	return htmlspecialchars((string) (isset($old[$name]) ? $old[$name] : ''), ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $done !== NULL ? 'Installation complete' : 'Install MGV Contractor' ?></title>
	<style>
		:root { color-scheme: light; --ink:#1d2433; --muted:#555e72; --line:#e6e9f2; --blue:#4f46e5; --bg:#f4f6fb; }
		* { box-sizing: border-box; }
		body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background:var(--bg); color:var(--ink); }
		main { max-width: 760px; margin: 0 auto; padding: 32px 16px 64px; }
		h1 { font-size: 1.8rem; margin: 0 0 8px; }
		h2 { font-size: 1.05rem; margin: 0 0 12px; }
		p { color: var(--muted); line-height: 1.5; }
		.card { background:#fff; border:1px solid var(--line); border-radius:14px; padding:20px; margin-top:16px; }
		.grid { display:grid; grid-template-columns: 1fr 1fr; gap: 12px; }
		label { display:block; font-size:.9rem; font-weight:600; margin-bottom:6px; }
		input { width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:10px 12px; font:inherit; }
		input:focus { outline:2px solid #c7c9f7; border-color:var(--blue); }
		.full { grid-column: 1 / -1; }
		.error { color:#b91c1c; font-size:.82rem; margin-top:4px; }
		.banner { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:12px; }
		.ok { color:#166534; }
		.bad { color:#b91c1c; }
		ul.reqs { list-style:none; padding:0; margin:0; }
		ul.reqs li { display:flex; justify-content:space-between; gap:12px; padding:8px 0; border-bottom:1px solid var(--line); font-size:.92rem; }
		button, .button { display:inline-block; background:var(--blue); color:#fff; border:0; border-radius:8px; padding:12px 18px; font:inherit; font-weight:650; text-decoration:none; cursor:pointer; }
		button:disabled { opacity:.5; cursor:not-allowed; }
		.actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:8px; }
		@media (max-width: 640px) { .grid { grid-template-columns: 1fr; } }
	</style>
</head>
<body>
<main>
	<?php if ($done !== NULL): ?>
		<h1>MGV Contractor is installed</h1>
		<p><?= $e($done['company_name']) ?> is ready. Sign in with the administrator account you just created. Clients, sites, and documents start empty.</p>
		<div class="card">
			<h2>Administrator</h2>
			<p>Email <strong><?= $e($done['admin_email']) ?></strong><br>Use the password you chose on the setup form.</p>
			<div class="actions">
				<a class="button" href="<?= $e($done['login_url']) ?>">Sign in</a>
			</div>
		</div>
	<?php else: ?>
		<h1>Install MGV Contractor</h1>
		<p>Create an empty MySQL database first, then enter its details, your company name, and the first administrator. Setup creates the tables and that admin account.</p>

		<?php if (isset($errors['form'])): ?>
			<div class="banner"><?= $e($errors['form']) ?></div>
		<?php endif; ?>

		<div class="card">
			<h2>Server</h2>
			<ul class="reqs">
				<?php foreach ($requirements as $item): ?>
					<li>
						<span><?= $e($item['label']) ?></span>
						<span class="<?= $item['ok'] ? 'ok' : 'bad' ?>"><?= $item['ok'] ? 'Ready' : $e($item['detail']) ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<form method="post" action="" class="card" autocomplete="off">
			<input type="hidden" name="install_token" value="<?= $e($token) ?>">
			<h2>Database</h2>
			<div class="grid">
				<div>
					<label for="db_host">Database host</label>
					<input id="db_host" name="db_host" value="<?= $field('db_host') ?>" required>
					<?php if (isset($errors['db_host'])): ?><div class="error"><?= $e($errors['db_host']) ?></div><?php endif; ?>
				</div>
				<div>
					<label for="db_port">Port</label>
					<input id="db_port" name="db_port" value="<?= $field('db_port') ?>" inputmode="numeric" required>
					<?php if (isset($errors['db_port'])): ?><div class="error"><?= $e($errors['db_port']) ?></div><?php endif; ?>
				</div>
				<div>
					<label for="db_name">Database name</label>
					<input id="db_name" name="db_name" value="<?= $field('db_name') ?>" required>
					<?php if (isset($errors['db_name'])): ?><div class="error"><?= $e($errors['db_name']) ?></div><?php endif; ?>
				</div>
				<div>
					<label for="db_user">Username</label>
					<input id="db_user" name="db_user" value="<?= $field('db_user') ?>" autocomplete="off" required>
					<?php if (isset($errors['db_user'])): ?><div class="error"><?= $e($errors['db_user']) ?></div><?php endif; ?>
				</div>
				<div class="full">
					<label for="db_pass">Password</label>
					<input id="db_pass" name="db_pass" type="password" value="" autocomplete="new-password">
					<?php if (isset($errors['db_pass'])): ?><div class="error"><?= $e($errors['db_pass']) ?></div><?php endif; ?>
				</div>
			</div>

			<h2 style="margin-top:24px;">Company</h2>
			<div class="grid">
				<div>
					<label for="company_name">Company name</label>
					<input id="company_name" name="company_name" value="<?= $field('company_name') ?>" required>
					<?php if (isset($errors['company_name'])): ?><div class="error"><?= $e($errors['company_name']) ?></div><?php endif; ?>
				</div>
				<div>
					<label for="site_url">Site URL</label>
					<input id="site_url" name="site_url" value="<?= $field('site_url') ?>" required>
					<?php if (isset($errors['site_url'])): ?><div class="error"><?= $e($errors['site_url']) ?></div><?php endif; ?>
				</div>
			</div>

			<h2 style="margin-top:24px;">Administrator</h2>
			<div class="grid">
				<div>
					<label for="admin_name">Name</label>
					<input id="admin_name" name="admin_name" value="<?= $field('admin_name') ?>" required>
					<?php if (isset($errors['admin_name'])): ?><div class="error"><?= $e($errors['admin_name']) ?></div><?php endif; ?>
				</div>
				<div>
					<label for="admin_email">Email</label>
					<input id="admin_email" name="admin_email" type="email" value="<?= $field('admin_email') ?>" autocomplete="off" required>
					<?php if (isset($errors['admin_email'])): ?><div class="error"><?= $e($errors['admin_email']) ?></div><?php endif; ?>
				</div>
				<div>
					<label for="admin_password">Password</label>
					<input id="admin_password" name="admin_password" type="password" autocomplete="new-password" required>
					<?php if (isset($errors['admin_password'])): ?><div class="error"><?= $e($errors['admin_password']) ?></div><?php endif; ?>
				</div>
				<div>
					<label for="admin_password_confirm">Confirm password</label>
					<input id="admin_password_confirm" name="admin_password_confirm" type="password" autocomplete="new-password" required>
					<?php if (isset($errors['admin_password_confirm'])): ?><div class="error"><?= $e($errors['admin_password_confirm']) ?></div><?php endif; ?>
				</div>
			</div>
			<p>At least 10 characters. This account can change company details and install later updates.</p>
			<div class="actions">
				<button type="submit"<?= $blocked ? ' disabled' : '' ?>>Install</button>
			</div>
		</form>
	<?php endif; ?>
</main>
</body>
</html>
