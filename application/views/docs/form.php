<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($doc) { return set_value($k, isset($doc[$k]) ? $doc[$k] : ''); };
$post = $this->input->method() === 'post';
$rates = gst_rates();
$cancel = site_url(isset($doc['id']) ? $kind.'/'.$doc['id'] : $kind);
$row = function ($it) use ($rates) { ob_start(); ?>
	<tr>
		<td data-label="Description" class="col-desc"><input class="form-control" name="item_description[]" maxlength="500" required value="<?= e($it['description']) ?>" aria-label="Description" placeholder="Item or work description"></td>
		<td data-label="Qty"><input class="form-control text-end" name="item_qty[]" type="number" step="0.001" min="0.001" required value="<?= e($it['qty'] === '' ? '' : rtrim(rtrim(number_format((float) $it['qty'], 3, '.', ''), '0'), '.')) ?>" aria-label="Quantity"></td>
		<td data-label="Unit"><input class="form-control" name="item_unit[]" maxlength="20" value="<?= e($it['unit']) ?>" placeholder="nos" aria-label="Unit"></td>
		<td data-label="Rate (₹)"><input class="form-control text-end" name="item_rate[]" type="number" step="0.01" min="0" required value="<?= e($it['rate']) ?>" aria-label="Rate" placeholder="0.00"></td>
		<td data-label="GST %"><select class="form-select" name="item_gst[]" aria-label="GST rate">
			<?php foreach ($rates as $r): ?><option value="<?= e($r) ?>"<?= (float) $it['gst_rate'] === (float) $r ? ' selected' : '' ?>><?= e(rtrim(rtrim(number_format($r, 2), '0'), '.')) ?>%</option><?php endforeach; ?>
		</select></td>
		<td data-label="Amount" class="num pt-3"><span data-line-amount>₹0.00</span></td>
		<td class="text-end"><button type="button" class="btn btn-sm btn-light text-danger" data-remove-row aria-label="Remove line"><i class="bi bi-x-lg"></i></button></td>
	</tr>
<?php return ob_get_clean(); };
if ($post)
{
	$items = array();
	foreach ((array) $this->input->post('item_description') as $i => $d)
	{
		$items[] = array('description' => $d, 'qty' => $this->input->post('item_qty')[$i] ?? '', 'unit' => $this->input->post('item_unit')[$i] ?? '', 'rate' => $this->input->post('item_rate')[$i] ?? '', 'gst_rate' => $this->input->post('item_gst')[$i] ?? 0);
	}
}
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?><?= isset($doc['number']) ? ' '.e($doc['number']) : '' ?></h2>
		<div class="sub">Number is assigned automatically on first save.</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors', array('extra_errors' => $extra_errors)); ?>
<?php if ( ! $sites): ?><div class="alert alert-info">Create a client and a site first. <a href="<?= site_url('sites/create') ?>">New site</a></div><?php endif; ?>
<?= form_open(current_url().(isset($doc['id']) ? '' : ($this->input->get('site_id') ? '?site_id='.(int) $this->input->get('site_id') : ''))) ?>
<div class="row g-3">
	<div class="col-xxl-9">
		<div class="card mb-3">
			<div class="card-header"><i class="bi bi-file-earmark-text"></i> Document</div>
			<div class="card-body row g-3">
				<div class="col-md-6">
					<label class="form-label" for="site_id">Client · site <span class="req">*</span></label>
					<select class="form-select" id="site_id" name="site_id" required>
						<option value="">Select site</option>
						<?php foreach ($sites as $s): ?><option value="<?= (int) $s['id'] ?>" data-state="<?= e($client_states[$s['client_id']] ?? '') ?>"<?= (string) $v('site_id') === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['client_name'].' · '.$s['name']) ?></option><?php endforeach; ?>
					</select>
					<div class="form-text" data-interstate></div>
				</div>
				<div class="col-6 col-md-3">
					<label class="form-label" for="<?= e($date_field) ?>"><?= $kind === 'invoices' ? 'Invoice date' : 'Quote date' ?> <span class="req">*</span></label>
					<input class="form-control" type="date" id="<?= e($date_field) ?>" name="<?= e($date_field) ?>" required value="<?= e($v($date_field)) ?>">
				</div>
				<div class="col-6 col-md-3">
					<label class="form-label" for="<?= e($second_date) ?>"><?= e($second_label) ?> <span class="req">*</span></label>
					<input class="form-control" type="date" id="<?= e($second_date) ?>" name="<?= e($second_date) ?>" required value="<?= e($v($second_date)) ?>">
				</div>
			</div>
		</div>

		<div class="card mb-3">
			<div class="card-header">
				<i class="bi bi-list-ul"></i> Line items
				<div class="actions"><button type="button" class="btn btn-sm btn-outline-primary" data-add-row><i class="bi bi-plus-lg"></i> Add line</button></div>
			</div>
			<div class="card-body p-0 p-md-2">
				<div class="table-responsive items-scroll" data-scroll-label="Line items">
				<table class="table items-table align-middle mb-0" data-items-editor data-company-state="<?= e(setting('company_state', '')) ?>">
					<thead><tr><th>Description</th><th style="width:84px">Qty</th><th style="width:90px">Unit</th><th style="width:145px">Rate (₹)</th><th style="width:112px">GST</th><th class="num" style="width:120px">Amount</th><th style="width:44px"><span class="visually-hidden">Remove</span></th></tr></thead>
					<tbody><?php foreach ($items as $it) echo $row($it); ?></tbody>
				</table>
				</div>
				<template id="item-row-template"><?= $row(array('description' => '', 'qty' => 1, 'unit' => '', 'rate' => '', 'gst_rate' => setting('default_gst_rate', '18'))) ?></template>
			</div>
		</div>

		<div class="card">
			<div class="card-header"><i class="bi bi-card-text"></i> Terms &amp; notes</div>
			<div class="card-body row g-3">
				<div class="col-md-7">
					<label class="form-label" for="terms">Terms &amp; conditions</label>
					<textarea class="form-control" id="terms" name="terms" rows="4"><?= e($v('terms')) ?></textarea>
				</div>
				<div class="col-md-5">
					<label class="form-label" for="notes">Notes <small class="text-muted">(shown on document)</small></label>
					<textarea class="form-control" id="notes" name="notes" rows="4"><?= e($v('notes')) ?></textarea>
				</div>
			</div>
		</div>
	</div>
	<div class="col-xxl-3">
		<div class="form-side doc-side">
			<div class="totals-box mb-3" aria-live="polite">
				<div class="row-t"><span>Subtotal</span><span data-total="subtotal">₹0.00</span></div>
				<div class="row-t align-items-center"><label class="form-label mb-0" for="discount">Discount (₹)</label><input class="form-control form-control-sm text-end w-50" type="number" min="0" step="0.01" id="discount" name="discount" value="<?= e($v('discount') !== '' ? $v('discount') : '0') ?>"></div>
				<div class="small text-danger" data-discount-error hidden role="alert">Discount cannot be more than the subtotal.</div>
				<div class="row-t text-muted small"><span>Discount applied</span><span data-total="discount">₹0.00</span></div>
				<div class="row-t"><span>Taxable value</span><span data-total="taxable">₹0.00</span></div>
				<div class="row-t" data-intra><span>CGST</span><span data-total="cgst">₹0.00</span></div>
				<div class="row-t" data-intra><span>SGST</span><span data-total="sgst">₹0.00</span></div>
				<div class="row-t" data-inter hidden><span>IGST</span><span data-total="igst">₹0.00</span></div>
				<div class="row-t grand"><span>Total</span><span data-total="total">₹0.00</span></div>
				<div class="small text-muted mt-2">Preview only — totals are recalculated on the server when saved.</div>
			</div>
			<?php if ($kind === 'quotations'): ?>
				<div class="card mb-3">
					<div class="card-body">
						<label class="form-label" for="status">Status</label>
						<select class="form-select" id="status" name="status">
							<?php foreach (Quotation_model::$statuses as $s): ?><option value="<?= e($s) ?>"<?= $v('status') === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="form-actions form-actions-stack">
					<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save quotation</button>
					<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
				</div>
			<?php elseif (empty($doc['id'])): ?>
				<div class="form-actions form-actions-stack">
					<button class="btn btn-primary" type="submit" name="issue_now" value="1"><i class="bi bi-send-check"></i> Save &amp; issue</button>
					<button class="btn btn-outline-primary" type="submit" name="issue_now" value="0"><i class="bi bi-file-earmark"></i> Save as draft</button>
					<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
				</div>
			<?php else: ?>
				<div class="form-actions form-actions-stack">
					<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save invoice</button>
					<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
<?= form_close() ?>
