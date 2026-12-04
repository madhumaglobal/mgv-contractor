<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($acc) { return set_value($k, isset($acc[$k]) ? $acc[$k] : ''); };
$type = $v('type') ?: 'bank';
$cancel = site_url('labour/'.$l['id']);
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?></h2>
		<div class="sub">For <strong><?= e($l['name']) ?></strong> — bank transfer or UPI for payments.</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors'); ?>
<?= form_open(current_url(), array('id' => 'labour-account-form')) ?>
<div class="form-shell">
	<div class="card">
		<div class="card-header"><i class="bi bi-bank"></i> Account details</div>
		<div class="card-body row g-3">
			<div class="col-md-6">
				<label class="form-label" for="type">Type <span class="req">*</span></label>
				<select class="form-select" id="type" name="type" required data-labour-account-type>
					<?php foreach (Labour_account_model::types() as $k => $label): ?><option value="<?= e($k) ?>"<?= $type === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="label">Label</label>
				<input class="form-control" id="label" name="label" maxlength="100" value="<?= e($v('label')) ?>" placeholder="e.g. Salary account / PhonePe">
			</div>
			<div class="col-12">
				<label class="form-label" for="account_holder">Account holder name</label>
				<input class="form-control" id="account_holder" name="account_holder" maxlength="150" value="<?= e($v('account_holder')) ?>" autocomplete="name">
			</div>

			<div class="col-12 labour-acc-bank"<?= $type === 'upi' ? ' hidden' : '' ?>>
				<div class="field-group">
					<div class="form-section-title mb-2">Bank details</div>
					<div class="row g-3">
						<div class="col-md-6">
							<label class="form-label" for="bank_name">Bank name <span class="req">*</span></label>
							<input class="form-control" id="bank_name" name="bank_name" maxlength="100" value="<?= e($v('bank_name')) ?>">
						</div>
						<div class="col-md-6">
							<label class="form-label" for="account_number">Account number <span class="req">*</span></label>
							<input class="form-control" id="account_number" name="account_number" maxlength="40" value="<?= e($v('account_number')) ?>" autocomplete="off" inputmode="numeric">
						</div>
						<div class="col-md-6">
							<label class="form-label" for="ifsc">IFSC <span class="req">*</span></label>
							<input class="form-control text-uppercase" id="ifsc" name="ifsc" maxlength="20" value="<?= e($v('ifsc')) ?>" placeholder="SBIN0001234" autocomplete="off">
						</div>
						<div class="col-md-6">
							<label class="form-label" for="branch">Branch</label>
							<input class="form-control" id="branch" name="branch" maxlength="100" value="<?= e($v('branch')) ?>">
						</div>
					</div>
				</div>
			</div>

			<div class="col-12 labour-acc-upi"<?= $type === 'bank' ? ' hidden' : '' ?>>
				<div class="field-group">
					<div class="form-section-title mb-2">UPI</div>
					<label class="form-label" for="upi_id">UPI ID <span class="req">*</span></label>
					<input class="form-control" id="upi_id" name="upi_id" maxlength="100" value="<?= e($v('upi_id')) ?>" placeholder="name@upi">
					<div class="form-text">Used when paying by UPI.</div>
				</div>
			</div>

			<div class="col-md-6">
				<label class="form-label" for="is_primary">Primary</label>
				<select class="form-select" id="is_primary" name="is_primary">
					<option value="0">No</option>
					<option value="1"<?= (string) $v('is_primary') === '1' ? ' selected' : '' ?>>Yes — default for payments</option>
				</select>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="is_active">Status</label>
				<select class="form-select" id="is_active" name="is_active">
					<option value="1">Active</option>
					<option value="0"<?= (string) $v('is_active') === '0' ? ' selected' : '' ?>>Inactive</option>
				</select>
			</div>
		</div>
		<div class="form-actions">
			<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
			<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save account</button>
		</div>
	</div>
</div>
<?= form_close() ?>
