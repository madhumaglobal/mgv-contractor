<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div class="d-flex align-items-center gap-3 min-w-0">
		<?php if ( ! empty($l['photo_file'])): ?>
			<a class="labour-avatar labour-avatar-lg" href="<?= site_url('labour/photo/'.$l['id']) ?>" target="_blank" rel="noopener" title="View photo">
				<img src="<?= site_url('labour/photo/'.$l['id']) ?>" alt="Photo of <?= e($l['name']) ?>">
			</a>
		<?php else: ?>
			<span class="labour-avatar labour-avatar-lg labour-avatar-empty" aria-hidden="true"><i class="bi bi-person"></i></span>
		<?php endif; ?>
		<div class="min-w-0">
			<h2><?= e($l['name']) ?> <?= status_badge($l['is_active'] ? 'active' : 'inactive') ?></h2>
			<div class="sub"><i class="bi bi-phone"></i> <?= e($l['mobile']) ?><?php if (empty($l['photo_file'])): ?> · <a href="<?= site_url('labour/edit/'.$l['id']) ?>">Add photo</a><?php endif; ?></div>
		</div>
	</div>
	<div class="actions">
		<a class="btn btn-primary" href="<?= site_url('labour/work/'.$l['id']) ?>"><i class="bi bi-calendar-plus"></i> Work month</a>
		<a class="btn btn-outline-primary" href="<?= site_url('labour/payment/'.$l['id']) ?>"><i class="bi bi-cash-coin"></i> Payment</a>
		<a class="btn btn-outline-primary" href="<?= site_url('labour/statement/'.$l['id']) ?>"><i class="bi bi-filetype-pdf"></i> Statement</a>
		<a class="btn btn-outline-primary" href="<?= site_url('labour/account/'.$l['id']) ?>"><i class="bi bi-bank"></i> Add account</a>
		<a class="btn btn-light" href="<?= site_url('labour/edit/'.$l['id']) ?>"><i class="bi bi-pencil"></i> Edit</a>
		<?= delete_button('labour/delete/'.$l['id'], 'Delete this labourer? Only possible with no work or payments.', 'Delete', 'btn btn-outline-danger') ?>
	</div>
</div>
<div class="kpi-grid">
	<?php echo kpi_tile('Earned wages', inr($totals['earned']), 'bi-calendar-check', 'primary', 'Days × daily rate'); ?>
	<?php echo kpi_tile('Payments', inr($totals['advanced']), 'bi-cash-stack', 'warning'); ?>
	<?php echo kpi_tile('Payable', inr($totals['payable']), 'bi-wallet2', $totals['payable'] >= 0 ? 'success' : 'danger', 'Earned − payments'); ?>
</div>
<div class="row g-3 mb-3">
	<div class="col-lg-5">
		<div class="card mb-3"><div class="card-header"><i class="bi bi-person-vcard"></i> Details</div><div class="card-body">
			<?php if ( ! empty($l['photo_file'])): ?>
				<div class="labour-photo-preview mb-3">
					<a href="<?= site_url('labour/photo/'.$l['id']) ?>" target="_blank" rel="noopener">
						<img src="<?= site_url('labour/photo/'.$l['id']) ?>" alt="Photo of <?= e($l['name']) ?>">
					</a>
				</div>
			<?php endif; ?>
			<dl class="dl-grid">
				<dt>Mobile</dt><dd><?= e($l['mobile']) ?></dd>
				<dt>Address</dt><dd><?= nl2br(e($l['address'] ?: '—')) ?></dd>
				<dt>Notes</dt><dd><?= nl2br(e($l['notes'] ?: '—')) ?></dd>
				<?php if ( ! empty($l['photo_file'])): ?><dt>Photo</dt><dd><a href="<?= site_url('labour/photo/'.$l['id']) ?>" target="_blank" rel="noopener"><?= e($l['photo_name'] ?: 'View photo') ?></a></dd><?php endif; ?>
			</dl>
		</div></div>
		<div class="card"><div class="card-header"><i class="bi bi-bank"></i> Accounts (<?= count($accounts) ?>)<div class="actions"><a class="btn btn-sm btn-primary" href="<?= site_url('labour/account/'.$l['id']) ?>"><i class="bi bi-plus-lg"></i> Add</a></div></div>
			<div class="table-responsive" data-scroll-label="Accounts"><table class="table table-hover align-middle table-stack">
				<thead><tr><th>Account</th><th>Type</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
				<tbody>
				<?php foreach ($accounts as $acc): ?>
					<tr>
						<td data-label="Account"><strong><?= e(Labour_account_model::display($acc)) ?></strong>
							<?php if ((int) $acc['is_primary'] === 1): ?><span class="badge text-bg-light ms-1">Primary</span><?php endif; ?>
							<?php if ($acc['type'] === 'bank' && $acc['account_holder']): ?><div class="small text-muted"><?= e($acc['account_holder']) ?></div><?php endif; ?>
							<?php if ($acc['type'] === 'upi'): ?><div class="small text-muted"><?= e($acc['upi_id']) ?></div><?php endif; ?>
						</td>
						<td data-label="Type"><?= e($acc['type'] === 'upi' ? 'UPI' : 'Bank') ?></td>
						<td data-label="Status"><?= status_badge($acc['is_active'] ? 'active' : 'inactive') ?></td>
						<td class="text-end text-nowrap">
							<a class="btn btn-sm btn-light" href="<?= site_url('labour/account/'.$l['id'].'/'.$acc['id']) ?>"><i class="bi bi-pencil"></i></a>
							<?= delete_button('labour/delete_account/'.$acc['id'], 'Delete this account?', '', 'btn btn-sm btn-light text-danger') ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $accounts): ?><tr><td colspan="4" class="empty">No accounts yet. <a href="<?= site_url('labour/account/'.$l['id']) ?>">Add bank or UPI</a></td></tr><?php endif; ?>
				</tbody>
			</table></div>
		</div>
	</div>
	<div class="col-lg-7">
		<ul class="nav nav-pills nav-pills-soft mb-3 flex-nowrap scroll-x" role="tablist">
			<li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#t-work" type="button" role="tab">Work months <span class="badge text-bg-light"><?= count($work) ?></span></button></li>
			<li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#t-adv" type="button" role="tab">Payments <span class="badge text-bg-light"><?= count($advances) ?></span></button></li>
		</ul>
		<div class="tab-content">
			<div class="tab-pane fade show active" id="t-work" role="tabpanel">
				<div class="card"><div class="card-header"><i class="bi bi-calendar3"></i> Work months<div class="actions"><a class="btn btn-sm btn-primary" href="<?= site_url('labour/work/'.$l['id']) ?>"><i class="bi bi-plus-lg"></i> Add</a></div></div>
					<div class="table-responsive" data-scroll-label="Work months"><table class="table table-hover align-middle table-stack">
						<thead><tr><th>Month</th><th>Site</th><th class="num">Days</th><th class="num">Daily</th><th class="num">Total</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
						<tbody>
						<?php foreach ($work as $w): ?>
							<tr>
								<td data-label="Month"><?= e(date('M Y', strtotime($w['work_month']))) ?></td>
								<td data-label="Site"><a href="<?= site_url('sites/'.$w['site_id']) ?>"><?= e($w['site_name']) ?></a><div class="small text-muted"><?= e($w['client_name']) ?></div></td>
								<td data-label="Days" class="num"><?= e(rtrim(rtrim(number_format((float) $w['days_worked'], 2, '.', ''), '0'), '.') ?: '0') ?></td>
								<td data-label="Daily" class="num"><?= e(inr($w['daily_rate'])) ?></td>
								<td data-label="Total" class="num fw-semibold"><?= e(inr($w['total_amount'])) ?>
									<?php if ($w['expense_id']): ?><div class="small"><a href="<?= site_url('expenses/'.$w['expense_id']) ?>">Expense</a></div><?php endif; ?></td>
								<td class="text-end text-nowrap">
									<a class="btn btn-sm btn-light" href="<?= site_url('labour/work/'.$l['id'].'/'.$w['id']) ?>"><i class="bi bi-pencil"></i></a>
									<?= delete_button('labour/delete_work/'.$w['id'], 'Delete this work month and its site expense?', '', 'btn btn-sm btn-light text-danger') ?>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $work): ?><tr><td colspan="6" class="empty">No work months yet. <a href="<?= site_url('labour/work/'.$l['id']) ?>">Add days worked</a></td></tr><?php endif; ?>
						</tbody>
					</table></div>
				</div>
			</div>
			<div class="tab-pane fade" id="t-adv" role="tabpanel">
				<div class="card"><div class="card-header"><i class="bi bi-cash-coin"></i> Payments<div class="actions"><a class="btn btn-sm btn-primary" href="<?= site_url('labour/payment/'.$l['id']) ?>"><i class="bi bi-plus-lg"></i> Add</a></div></div>
					<div class="table-responsive" data-scroll-label="Payments"><table class="table table-hover align-middle table-stack">
						<thead><tr><th>Date</th><th>Site</th><th>Paid to</th><th>Mode</th><th class="num">Amount</th><th>Proof</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
						<tbody>
						<?php foreach ($advances as $a):
							$paid = $a['account_id'] ? Labour_account_model::display(array(
								'type' => $a['account_type'], 'label' => $a['account_label'],
								'bank_name' => $a['bank_name'], 'account_number' => $a['account_number'],
								'upi_id' => $a['upi_id'], 'ifsc' => isset($a['ifsc']) ? $a['ifsc'] : '',
							)) : '—';
						?>
							<tr>
								<td data-label="Date"><?= e(fmt_date($a['advance_date'])) ?></td>
								<td data-label="Site"><a href="<?= site_url('sites/'.$a['site_id']) ?>"><?= e($a['site_name']) ?></a></td>
								<td data-label="Paid to"><span class="small"><?= e($paid) ?></span></td>
								<td data-label="Mode"><?= e(mode_label($a['mode'])) ?><?php if ($a['reference']): ?><div class="small text-muted"><?= e($a['reference']) ?></div><?php endif; ?></td>
								<td data-label="Amount" class="num fw-semibold"><?= e(inr($a['amount'])) ?></td>
								<td data-label="Proof"><?php if ( ! empty($a['screenshot_file'])): ?><a href="<?= site_url('labour/screenshot/'.$a['id']) ?>" target="_blank" rel="noopener" aria-label="View payment screenshot"><i class="bi bi-image"></i></a><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
								<td class="text-end text-nowrap">
									<a class="btn btn-sm btn-light" href="<?= site_url('labour/payment/'.$l['id'].'/'.$a['id']) ?>"><i class="bi bi-pencil"></i></a>
									<?= delete_button('labour/delete_payment/'.$a['id'], 'Delete this payment?', '', 'btn btn-sm btn-light text-danger') ?>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( ! $advances): ?><tr><td colspan="7" class="empty">No payments yet. <a href="<?= site_url('labour/payment/'.$l['id']) ?>">Record a payment</a></td></tr><?php endif; ?>
						</tbody>
						<?php if ($advances): ?><tfoot><tr><td colspan="4">Total payments</td><td class="num"><?= e(inr(array_sum(array_column($advances, 'amount')))) ?></td><td colspan="2"></td></tr></tfoot><?php endif; ?>
					</table></div>
				</div>
			</div>
		</div>
	</div>
</div>
