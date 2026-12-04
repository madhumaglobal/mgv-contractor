<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($x) { return set_value($k, isset($x[$k]) ? $x[$k] : ''); };
$cancel = site_url(isset($x['id']) ? 'expenses/'.$x['id'] : 'expenses');
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?></h2>
		<div class="sub">Enter the amount before GST; GST and total are calculated automatically.</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors', array('extra_errors' => $upload_error ? array($upload_error) : array())); ?>
<?= form_open_multipart(current_url()) ?>
<input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $max_bytes ?>">
<div class="row g-3">
	<div class="col-lg-8">
		<div class="card">
			<div class="card-header"><i class="bi bi-wallet2"></i> Expense details</div>
			<div class="card-body row g-3">
				<div class="col-md-6">
					<label class="form-label" for="site_id">Client · site <span class="req">*</span></label>
					<select class="form-select" id="site_id" name="site_id" required>
						<option value="">Select site</option>
						<?php foreach ($sites as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (string) $v('site_id') === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['client_name'].' · '.$s['name']) ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="category_id">Category <span class="req">*</span></label>
					<select class="form-select" id="category_id" name="category_id" required>
						<option value="">Select category</option>
						<?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $v('category_id') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
					</select>
					<div class="form-text"><a href="<?= site_url('categories') ?>">Manage categories</a></div>
				</div>
				<div class="col-md-4">
					<label class="form-label" for="expense_date">Date <span class="req">*</span></label>
					<input class="form-control" type="date" id="expense_date" name="expense_date" required value="<?= e($v('expense_date')) ?>">
				</div>
				<div class="col-md-4">
					<label class="form-label" for="vendor">Vendor</label>
					<input class="form-control" id="vendor" name="vendor" maxlength="150" value="<?= e($v('vendor')) ?>">
				</div>
				<div class="col-md-4">
					<label class="form-label" for="vendor_gstin">Vendor GSTIN</label>
					<input class="form-control text-uppercase" id="vendor_gstin" name="vendor_gstin" maxlength="15" value="<?= e($v('vendor_gstin')) ?>">
					<div class="form-text">Splits input tax into IGST or CGST+SGST.</div>
				</div>
				<div class="col-12"><hr class="form-divider"><div class="form-section-title">Amount &amp; tax</div></div>
				<div class="col-md-4">
					<label class="form-label" for="amount">Amount before GST (₹) <span class="req">*</span></label>
					<input class="form-control text-end" type="number" min="0.01" step="0.01" id="amount" name="amount" required value="<?= e($v('amount')) ?>" data-expense-amount placeholder="0.00">
				</div>
				<div class="col-md-4">
					<label class="form-label" for="gst_rate">GST rate</label>
					<select class="form-select" id="gst_rate" name="gst_rate" data-expense-gst>
						<?php foreach (gst_rates() as $r): ?><option value="<?= e($r) ?>"<?= (float) $v('gst_rate') === (float) $r ? ' selected' : '' ?>><?= e($r) ?>%</option><?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-4">
					<label class="form-label" for="payment_mode">Paid by</label>
					<select class="form-select" id="payment_mode" name="payment_mode">
						<?php foreach (payment_modes() as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('payment_mode') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="col-12">
					<div class="calc-box" aria-live="polite">
						<div>
							<div class="calc-label">GST preview</div>
							<div class="calc-hint">Updates as you type</div>
						</div>
						<div class="calc-value" data-expense-total>—</div>
					</div>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="reference">Bill no. / reference</label>
					<input class="form-control" id="reference" name="reference" maxlength="100" value="<?= e($v('reference')) ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label" for="notes">Notes</label>
					<input class="form-control" id="notes" name="notes" maxlength="2000" value="<?= e($v('notes')) ?>">
				</div>
			</div>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="form-side">
			<div class="card mb-3">
				<div class="card-header"><i class="bi bi-paperclip"></i> Receipt</div>
				<div class="card-body">
					<?php if ( ! empty($x['receipt_file'])): ?>
						<p class="small mb-2">Current: <a href="<?= site_url('expenses/receipt/'.$x['id']) ?>" target="_blank" rel="noopener"><?= e($x['receipt_name']) ?></a></p>
						<div class="form-check mb-3">
							<input class="form-check-input" type="checkbox" value="1" id="remove_receipt" name="remove_receipt">
							<label class="form-check-label" for="remove_receipt">Remove current receipt</label>
						</div>
					<?php endif; ?>
					<label class="form-label" for="receipt">Upload file</label>
					<input class="form-control" type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" aria-describedby="receipt_help" data-max-bytes="<?= (int) $max_bytes ?>">
					<div class="invalid-feedback" data-size-error aria-live="polite"></div>
					<div class="form-text" id="receipt_help">JPG, PNG, WEBP or PDF, up to <?= e(Billing_rules::human_bytes($max_bytes)) ?>. Stored privately.</div>
				</div>
			</div>
			<div class="form-actions form-actions-stack">
				<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save expense</button>
				<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
			</div>
		</div>
	</div>
</div>
<?= form_close() ?>
