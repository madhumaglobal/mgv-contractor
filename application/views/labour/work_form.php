<?php defined('BASEPATH') OR exit('No direct script access allowed');
$month_val = set_value('work_month', isset($w['work_month']) ? substr($w['work_month'], 0, 7) : date('Y-m'));
$v = function ($k) use ($w) { return set_value($k, isset($w[$k]) ? $w[$k] : ''); };
$days = $v('days_worked'); $rate = $v('daily_rate');
$preview = (is_numeric($days) && is_numeric($rate)) ? round((float) $days * (float) $rate, 2) : NULL;
$cancel = site_url('labour/'.$l['id']);
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?></h2>
		<div class="sub">For <strong><?= e($l['name']) ?></strong> — total = days × daily amount (posted as a site expense).</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors'); ?>
<?= form_open(current_url(), array('id' => 'labour-work-form')) ?>
<div class="form-shell">
	<div class="card">
		<div class="card-header"><i class="bi bi-calendar3"></i> Work month</div>
		<div class="card-body row g-3">
			<div class="col-12">
				<label class="form-label" for="site_id">Site <span class="req">*</span></label>
				<select class="form-select" id="site_id" name="site_id" required>
					<option value="">Select site</option>
					<?php foreach ($sites as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (string) $v('site_id') === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['client_name'].' — '.$s['name']) ?></option><?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-6">
				<label class="form-label" for="work_month">Month <span class="req">*</span></label>
				<input class="form-control" type="month" id="work_month" name="work_month" required value="<?= e($month_val) ?>">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="days_worked">Days worked <span class="req">*</span></label>
				<input class="form-control" type="number" id="days_worked" name="days_worked" required min="0.5" max="31" step="0.5" value="<?= e($days) ?>" data-labour-calc="days">
			</div>
			<div class="col-md-6">
				<label class="form-label" for="daily_rate">Daily amount (₹) <span class="req">*</span></label>
				<input class="form-control text-end" type="number" id="daily_rate" name="daily_rate" required min="0" step="0.01" value="<?= e($rate) ?>" data-labour-calc="rate" placeholder="0.00">
			</div>
			<div class="col-md-6">
				<label class="form-label">Total amount</label>
				<div class="calc-box py-2">
					<div class="calc-label">Payable</div>
					<div class="calc-value fs-5" id="labour-total"><?= $preview !== NULL ? e(inr($preview)) : '—' ?></div>
				</div>
				<div class="form-text">Calculated automatically · posted as site expense</div>
			</div>
			<div class="col-12">
				<label class="form-label" for="notes">Notes</label>
				<textarea class="form-control" id="notes" name="notes" rows="2"><?= e($v('notes')) ?></textarea>
			</div>
		</div>
		<div class="form-actions">
			<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
			<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save work</button>
		</div>
	</div>
</div>
<?= form_close() ?>
