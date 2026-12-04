<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($s) { return set_value($k, isset($s[$k]) ? $s[$k] : ''); };
$field = function ($k, $label, $attrs = '', $help = '', $req = FALSE, $extra_class = '') use ($v) {
	$star = $req ? ' <span class="req">*</span>' : '';
	$cls = 'form-control'.($extra_class !== '' ? ' '.$extra_class : '');
	return '<label class="form-label" for="'.$k.'">'.e($label).$star.'</label>'
		.'<input class="'.e($cls).'" id="'.$k.'" name="'.$k.'" value="'.e($v($k)).'" '.$attrs.'>'
		.($help ? '<div class="form-text">'.e($help).'</div>' : '');
}; ?>
<div class="page-head">
	<div>
		<h2>Settings</h2>
		<div class="sub">Company profile, numbering, tax and document defaults.</div>
	</div>
</div>
<?php $this->load->view('partials/form_errors', array('extra_errors' => $extra_errors)); ?>
<?= form_open_multipart('settings') ?>
<div class="row g-3">
	<div class="col-lg-6">
		<div class="card mb-3">
			<div class="card-header"><i class="bi bi-building"></i> Company profile</div>
			<div class="card-body row g-3">
				<div class="col-12">
					<?= $field('company_name', 'Company name', 'required maxlength="150"', '', TRUE) ?>
					<div class="form-text">Shown on invoices and under <?= e(PRODUCT_NAME) ?> in the app. The product name itself is fixed.</div>
				</div>
				<div class="col-12">
					<label class="form-label" for="company_address">Address</label>
					<textarea class="form-control" id="company_address" name="company_address" rows="2"><?= e($v('company_address')) ?></textarea>
				</div>
				<div class="col-md-4"><?= $field('company_city', 'City') ?></div>
				<div class="col-md-5">
					<label class="form-label" for="company_state">State <span class="req">*</span></label>
					<select class="form-select" id="company_state" name="company_state" required>
						<?php foreach (gst_states() as $c => $n): ?><option value="<?= e($c) ?>"<?= (string) $v('company_state') === (string) $c ? ' selected' : '' ?>><?= e($c.' · '.$n) ?></option><?php endforeach; ?>
					</select>
					<div class="form-text">GST home state</div>
				</div>
				<div class="col-md-3"><?= $field('company_pincode', 'PIN code') ?></div>
				<div class="col-md-6"><?= $field('company_gstin', 'GSTIN', 'maxlength="15"', '', FALSE, 'text-uppercase') ?></div>
				<div class="col-md-6"><?= $field('company_pan', 'PAN', 'maxlength="10"', '', FALSE, 'text-uppercase') ?></div>
				<div class="col-md-6"><?= $field('company_email', 'Email', 'type="email"') ?></div>
				<div class="col-md-6"><?= $field('company_phone', 'Phone', 'type="tel"') ?></div>
				<div class="col-12"><?= $field('company_website', 'Website') ?></div>
				<div class="col-12">
					<label class="form-label" for="logo">Logo <small class="text-muted">(PNG/JPG, max 1 MB)</small></label>
					<?php if ( ! empty($s['company_logo'])): ?>
						<div class="d-flex align-items-center gap-3 mb-2">
							<img src="<?= site_url('media/logo') ?>" alt="Current logo" style="max-height:48px" class="border rounded p-1 bg-white">
							<div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1"><label class="form-check-label" for="remove_logo">Remove</label></div>
						</div>
					<?php else: ?>
						<div class="d-flex align-items-center gap-3 mb-2">
							<img src="<?= base_url('assets/img/mg-logo.png') ?>" alt="Default logo (<?= e(PRODUCT_NAME) ?>)" style="max-height:48px" class="border rounded p-1 bg-white">
							<span class="small text-muted">Default logo. Upload one to replace it.</span>
						</div>
					<?php endif; ?>
					<input class="form-control" type="file" id="logo" name="logo" accept="image/png,image/jpeg" data-max-bytes="<?= (int) min(1048576, Billing_rules::upload_limit(1048576, ini_get('upload_max_filesize'), ini_get('post_max_size'))) ?>">
					<div class="invalid-feedback" data-size-error aria-live="polite"></div>
				</div>
			</div>
		</div>
		<div class="card">
			<div class="card-header"><i class="bi bi-bank"></i> Bank details <span class="card-header-meta">Printed on invoices</span></div>
			<div class="card-body row g-3">
				<div class="col-md-6"><?= $field('bank_account_name', 'Account name') ?></div>
				<div class="col-md-6"><?= $field('bank_name', 'Bank') ?></div>
				<div class="col-md-6"><?= $field('bank_account_number', 'Account number', 'inputmode="numeric"') ?></div>
				<div class="col-md-6"><?= $field('bank_ifsc', 'IFSC', 'maxlength="11"', '', FALSE, 'text-uppercase') ?></div>
				<div class="col-md-6"><?= $field('bank_branch', 'Branch') ?></div>
				<div class="col-md-6"><?= $field('upi_id', 'UPI ID', '', 'e.g. name@bank') ?></div>
			</div>
		</div>
	</div>
	<div class="col-lg-6">
		<div class="form-side">
			<div class="card mb-3">
				<div class="card-header"><i class="bi bi-123"></i> Numbering &amp; currency</div>
				<div class="card-body row g-3">
					<div class="col-md-4"><?= $field('quotation_prefix', 'Quotation prefix', 'required maxlength="10"', 'QT → QT-2026-0001', TRUE) ?></div>
					<div class="col-md-4"><?= $field('invoice_prefix', 'Invoice prefix', 'required maxlength="10"', 'INV → INV-2026-0001', TRUE) ?></div>
					<div class="col-md-4"><?= $field('number_padding', 'Number digits', 'type="number" min="1" max="8" required', '', TRUE) ?></div>
					<div class="col-md-6"><?= $field('currency_symbol', 'Currency symbol (screen)', 'required maxlength="5"', 'Currency is INR, Indian digit grouping', TRUE) ?></div>
					<div class="col-md-6"><?= $field('pdf_currency_symbol', 'Currency symbol (PDF)', 'required maxlength="5"', '“Rs.” prints reliably in all PDF viewers', TRUE) ?></div>
					<div class="col-12 small text-muted">Numbers restart at 0001 each calendar year and are never reused, even after deletion.</div>
				</div>
			</div>
			<div class="card mb-3">
				<div class="card-header"><i class="bi bi-percent"></i> Tax &amp; defaults</div>
				<div class="card-body row g-3">
					<div class="col-md-8"><?= $field('gst_rates', 'GST rates offered (%)', 'required', 'Comma separated, e.g. 0,5,12,18,28', TRUE) ?></div>
					<div class="col-md-4"><?= $field('default_gst_rate', 'Default GST %', 'required', '', TRUE) ?></div>
					<div class="col-md-6"><?= $field('invoice_due_days', 'Invoice due in (days)', 'type="number" min="0" max="365" required', '', TRUE) ?></div>
					<div class="col-md-6"><?= $field('quotation_validity_days', 'Quotation valid for (days)', 'type="number" min="1" max="365" required', '', TRUE) ?></div>
				</div>
			</div>
			<div class="card mb-3">
				<div class="card-header"><i class="bi bi-card-text"></i> Default terms</div>
				<div class="card-body row g-3">
					<div class="col-12">
						<label class="form-label" for="quotation_terms">Quotation terms</label>
						<textarea class="form-control" id="quotation_terms" name="quotation_terms" rows="4"><?= e($v('quotation_terms')) ?></textarea>
					</div>
					<div class="col-12">
						<label class="form-label" for="invoice_terms">Invoice terms</label>
						<textarea class="form-control" id="invoice_terms" name="invoice_terms" rows="4"><?= e($v('invoice_terms')) ?></textarea>
					</div>
				</div>
			</div>
			<div class="form-actions form-actions-stack">
				<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save settings</button>
			</div>
		</div>
	</div>
</div>
<?= form_close() ?>
