<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($a) { return set_value($k, isset($a[$k]) ? $a[$k] : ''); };
$cancel = site_url('labour/'.$l['id']);
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?></h2>
		<div class="sub">Payment to <strong><?= e($l['name']) ?></strong> — reduces payable (not a site expense).</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors', array('extra_errors' => $upload_error ? array($upload_error) : array())); ?>
<?php if ( ! $accounts): ?>
<div class="alert alert-info">No active accounts yet. <a href="<?= site_url('labour/account/'.$l['id']) ?>">Add a bank or UPI account</a> before recording a payment (optional but recommended).</div>
<?php endif; ?>
<?= form_open_multipart(current_url()) ?>
<input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $max_bytes ?>">
<div class="form-shell">
	<div class="card">
		<div class="card-header"><i class="bi bi-cash-coin"></i> Payment details</div>
		<div class="card-body row g-3">
			<div class="col-12">
				<label class="form-label" for="site_id">Site <span class="req">*</span></label>
				<select class="form-select" id="site_id" name="site_id" required>
					<option value="">Select site</option>
					<?php foreach ($sites as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (string) $v('site_id') === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['client_name'].' — '.$s['name']) ?></option><?php endforeach; ?>
				</select>
			</div>
			<div class="col-12">
				<label class="form-label" for="account_id">Pay to account</label>
				<select class="form-select" id="account_id" name="account_id" data-labour-advance-account>
					<option value="">— Not specified —</option>
					<?php foreach ($accounts as $acc): ?>
						<option value="<?= (int) $acc['id'] ?>" data-account-type="<?= e($acc['type']) ?>"<?= (string) $v('account_id') === (string) $acc['id'] ? ' selected' : '' ?>><?= e(Labour_account_model::display($acc)) ?><?= (int) $acc['is_primary'] === 1 ? ' (primary)' : '' ?></option>
					<?php endforeach; ?>
				</select>
				<div class="form-text"><a href="<?= site_url('labour/account/'.$l['id']) ?>">Add / manage accounts</a></div>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="advance_date">Date <span class="req">*</span></label>
				<input class="form-control" type="date" id="advance_date" name="advance_date" required value="<?= e($v('advance_date')) ?>">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="amount">Amount (₹) <span class="req">*</span></label>
				<input class="form-control text-end" type="number" id="amount" name="amount" required min="0.01" step="0.01" value="<?= e($v('amount')) ?>" placeholder="0.00">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="mode">Mode <span class="req">*</span></label>
				<select class="form-select" id="mode" name="mode" required data-labour-advance-mode>
					<?php foreach (payment_modes() as $k => $label): ?><option value="<?= e($k) ?>"<?= $v('mode') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="reference">Reference</label>
				<input class="form-control" id="reference" name="reference" maxlength="100" value="<?= e($v('reference')) ?>" placeholder="UPI ref / NEFT UTR">
			</div>
			<div class="col-12">
				<label class="form-label" for="notes">Notes</label>
				<textarea class="form-control" id="notes" name="notes" rows="2"><?= e($v('notes')) ?></textarea>
			</div>
			<div class="col-12"><hr class="form-divider"><div class="form-section-title">Payment screenshot</div></div>
			<div class="col-12">
				<?php if ( ! empty($a['screenshot_file']) && ! empty($a['id'])): ?>
					<div class="labour-shot-preview mb-3">
						<a href="<?= site_url('labour/screenshot/'.$a['id']) ?>" target="_blank" rel="noopener">
							<img src="<?= site_url('labour/screenshot/'.$a['id']) ?>" alt="Payment screenshot">
						</a>
						<div class="small text-muted mt-1"><?= e($a['screenshot_name']) ?></div>
					</div>
					<div class="form-check mb-3">
						<input class="form-check-input" type="checkbox" value="1" id="remove_screenshot" name="remove_screenshot">
						<label class="form-check-label" for="remove_screenshot">Remove current screenshot</label>
					</div>
				<?php endif; ?>
				<label class="form-label" for="screenshot"><?= ! empty($a['screenshot_file']) ? 'Replace screenshot' : 'Upload screenshot' ?></label>
				<input class="form-control" type="file" id="screenshot" name="screenshot" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" capture="environment" aria-describedby="screenshot_help" data-max-bytes="<?= (int) $max_bytes ?>">
				<div class="invalid-feedback" data-size-error aria-live="polite"></div>
				<div class="form-text" id="screenshot_help">UPI / bank transfer confirmation screenshot. JPG, PNG or WEBP, up to <?= e(Billing_rules::human_bytes($max_bytes)) ?>. Stored privately.</div>
			</div>
		</div>
		<div class="form-actions">
			<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
			<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save payment</button>
		</div>
	</div>
</div>
<?= form_close() ?>
