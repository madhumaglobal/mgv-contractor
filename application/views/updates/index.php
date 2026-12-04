<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div>
		<h2>Updates</h2>
		<div class="sub"><?= $available_update === NULL ? 'This site is running the latest release.' : e(PRODUCT_NAME).' '.e($available_update['version']).' is ready to install.' ?></div>
	</div>
</div>

<div class="card" style="max-width:42rem">
	<div class="card-body">
		<?php if ($available_update === NULL): ?>
			<p class="mb-2">Version <strong><?= e($installed_version) ?></strong> is the latest release.</p>
			<p class="text-muted mb-0">A check runs once a day. Use the button below to look again now.</p>
		<?php else: ?>
			<div class="update-summary">
				<div class="update-summary-item update-summary-next">
					<span>Ready to install</span>
					<strong><?= e($available_update['version']) ?></strong>
				</div>
				<div class="update-summary-item">
					<span>Currently installed</span>
					<strong><?= e($installed_version) ?></strong>
				</div>
			</div>
			<p class="mb-3">Update now saves a backup, installs <?= e($available_update['version']) ?>, and runs the database updates. If the update does not finish, the backup is restored.</p>
			<?php if ($available_update['notes'] !== ''): ?>
				<p class="update-notes"><?= e($available_update['notes']) ?></p>
			<?php endif; ?>
			<p class="text-muted mb-0">Your settings and uploaded files stay in place. The update can take a few minutes. Leave this page open until it finishes.</p>
		<?php endif; ?>
	</div>
	<div class="card-footer bg-white d-flex justify-content-end gap-2">
		<?php if ($available_update !== NULL): ?>
			<?= form_open('updates/install', array('class' => 'm-0', 'data-confirm' => 'Update this site now? A backup is saved first.')) ?>
				<button type="submit" class="btn btn-primary"><i class="bi bi-download"></i> Update now</button>
			<?= form_close() ?>
		<?php endif; ?>
		<?= form_open('updates/check', array('class' => 'm-0')) ?>
			<button type="submit" class="btn btn-outline-primary"><i class="bi bi-arrow-clockwise"></i> Check again</button>
		<?= form_close() ?>
	</div>
</div>
