<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card h-100"><div class="card-header"><i class="bi <?= e($icon) ?>"></i> <?= e($title) ?><div class="actions">
	<?php if ( ! empty($new)): ?><a class="btn btn-sm btn-primary" href="<?= site_url($new) ?>"><i class="bi bi-plus-lg"></i> New</a><?php endif; ?>
	<?php if ( ! empty($more)): ?><a class="btn btn-sm btn-light" href="<?= site_url($more) ?>">View all</a><?php endif; ?></div></div>
	<div class="table-responsive" data-scroll-label="<?= e($title) ?>"><table class="table table-hover align-middle table-stack">
		<thead><tr><th>Number</th><th>Date</th><?php if (empty($hide_site)): ?><th>Site</th><?php endif; ?><th>Status</th><th class="num">Total</th><?php if ($kind === 'invoices'): ?><th class="num">Balance</th><?php endif; ?></tr></thead>
		<tbody>
		<?php foreach ($rows as $r): ?>
			<tr>
				<td data-label="Number"><a class="row-link" href="<?= site_url($kind.'/'.$r['id']) ?>"><?= e($r['number']) ?></a></td>
				<td data-label="Date"><?= e(fmt_date($r[$date])) ?></td>
				<?php if (empty($hide_site)): ?><td data-label="Site"><?= e($r['site_name']) ?></td><?php endif; ?>
				<td data-label="Status"><?= status_badge($r['status']) ?></td>
				<td data-label="Total" class="num"><?= e(inr($r['total'])) ?></td>
				<?php if ($kind === 'invoices'): ?><td data-label="Balance" class="num <?= $r['balance_due'] > 0 ? 'text-danger' : '' ?>"><?= e(inr($r['balance_due'])) ?></td><?php endif; ?>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $rows): ?><tr><td colspan="6" class="empty"><i class="bi <?= e($icon) ?>"></i>None yet</td></tr><?php endif; ?>
		</tbody>
	</table></div>
</div>
