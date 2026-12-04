<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($client) { return set_value($k, isset($client[$k]) ? $client[$k] : ''); };
$cancel = site_url(isset($client['id']) ? 'clients/'.$client['id'] : 'clients');
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?></h2>
		<div class="sub">Contact details, billing address and GST — used on quotations and invoices.</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors'); ?>
<?= form_open(current_url()) ?>
<div class="row g-3">
	<div class="col-lg-8">
		<div class="card">
			<div class="card-header"><i class="bi bi-person"></i> Client details</div>
			<div class="card-body row g-3">
				<div class="col-md-6">
					<label class="form-label" for="name">Contact / client name <span class="req">*</span></label>
					<input class="form-control" id="name" name="name" required maxlength="150" value="<?= e($v('name')) ?>" autocomplete="name">
				</div>
				<div class="col-md-6">
					<label class="form-label" for="company">Company (legal name)</label>
					<input class="form-control" id="company" name="company" maxlength="191" value="<?= e($v('company')) ?>" autocomplete="organization">
				</div>
				<div class="col-md-6">
					<label class="form-label" for="email">Email</label>
					<input class="form-control" type="email" id="email" name="email" maxlength="191" value="<?= e($v('email')) ?>" autocomplete="email">
				</div>
				<div class="col-md-6">
					<label class="form-label" for="phone">Phone</label>
					<input class="form-control" type="tel" id="phone" name="phone" maxlength="30" value="<?= e($v('phone')) ?>" autocomplete="tel">
				</div>
				<div class="col-12">
					<label class="form-label" for="billing_address">Billing address</label>
					<textarea class="form-control" id="billing_address" name="billing_address" rows="3" placeholder="Street, area, landmark"><?= e($v('billing_address')) ?></textarea>
				</div>
				<div class="col-md-4">
					<label class="form-label" for="city">City</label>
					<input class="form-control" id="city" name="city" maxlength="100" value="<?= e($v('city')) ?>">
				</div>
				<div class="col-md-5">
					<label class="form-label" for="state_code">State <span class="req">*</span></label>
					<select class="form-select" id="state_code" name="state_code" required>
						<option value="">Select state</option>
						<?php foreach (gst_states() as $c => $n): ?><option value="<?= e($c) ?>"<?= (string) $v('state_code') === (string) $c ? ' selected' : '' ?>><?= e($c.' · '.$n) ?></option><?php endforeach; ?>
					</select>
					<div class="form-text">Decides CGST+SGST vs IGST on documents.</div>
				</div>
				<div class="col-md-3">
					<label class="form-label" for="pincode">PIN code</label>
					<input class="form-control" id="pincode" name="pincode" maxlength="10" inputmode="numeric" value="<?= e($v('pincode')) ?>">
				</div>
			</div>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="form-side">
			<div class="card mb-3">
				<div class="card-header"><i class="bi bi-bank"></i> Tax &amp; status</div>
				<div class="card-body">
					<div class="mb-3">
						<label class="form-label" for="gstin">GSTIN</label>
						<input class="form-control text-uppercase" id="gstin" name="gstin" maxlength="15" value="<?= e($v('gstin')) ?>" placeholder="Leave blank if unregistered" autocomplete="off">
					</div>
					<div class="mb-3">
						<label class="form-label" for="status">Status</label>
						<select class="form-select" id="status" name="status">
							<?php foreach (array('active', 'inactive') as $s): ?><option value="<?= e($s) ?>"<?= $v('status') === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
						</select>
					</div>
					<div>
						<label class="form-label" for="notes">Notes</label>
						<textarea class="form-control" id="notes" name="notes" rows="4" placeholder="Internal notes (not printed)"><?= e($v('notes')) ?></textarea>
					</div>
				</div>
			</div>
			<div class="form-actions form-actions-stack">
				<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save client</button>
				<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
			</div>
		</div>
	</div>
</div>
<?= form_close() ?>
