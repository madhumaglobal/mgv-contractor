<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head"><div><h2>Users</h2><div class="sub">Admins manage settings, users and deletions. Staff handle day-to-day billing.</div></div>
	<div class="actions"><a class="btn btn-primary" href="<?= site_url('users/create') ?>"><i class="bi bi-person-plus"></i> New user</a></div></div>
<div class="card"><div class="table-responsive" data-scroll-label="Users"><table class="table table-hover align-middle table-stack">
	<thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last sign-in</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
	<tbody><?php foreach ($rows as $u): ?>
		<tr><td data-label="Name"><strong><?= e($u['name']) ?></strong></td><td data-label="Email"><?= e($u['email']) ?></td><td data-label="Role"><span class="badge rounded-pill badge-soft-<?= $u['role'] === 'admin' ? 'primary' : 'secondary' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
		<td data-label="Status"><?= status_badge($u['is_active'] ? 'active' : 'inactive') ?></td><td data-label="Last sign-in" class="small"><?= e($u['last_login_at'] ? fmt_date($u['last_login_at'], 'd M Y H:i') : 'Never') ?></td>
		<td class="text-end"><a class="btn btn-sm btn-light" href="<?= site_url('users/edit/'.$u['id']) ?>"><i class="bi bi-pencil"></i> Edit</a></td></tr>
	<?php endforeach; ?></tbody>
</table></div></div>
