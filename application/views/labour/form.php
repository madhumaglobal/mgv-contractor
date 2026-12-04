<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v = function ($k) use ($l) { return set_value($k, isset($l[$k]) ? $l[$k] : ''); };
$cancel = site_url(isset($l['id']) ? 'labour/'.$l['id'] : 'labour');
?>
<div class="page-head">
	<div>
		<h2><?= e($page_title) ?></h2>
		<div class="sub">Name, mobile, photo and address. Add bank and UPI accounts on the labourer page.</div>
	</div>
	<div class="actions"><a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a></div>
</div>
<?php $this->load->view('partials/form_errors', array('extra_errors' => $upload_error ? array($upload_error) : array())); ?>
<?= form_open_multipart(current_url()) ?>
<input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $max_bytes ?>">
<div class="row g-3">
	<div class="col-lg-8">
		<div class="card">
			<div class="card-header"><i class="bi bi-person-badge"></i> Profile</div>
			<div class="card-body row g-3">
				<div class="col-md-6">
					<label class="form-label" for="name">Name <span class="req">*</span></label>
					<input class="form-control" id="name" name="name" required maxlength="150" value="<?= e($v('name')) ?>" autocomplete="name">
				</div>
				<div class="col-md-6">
					<label class="form-label" for="mobile">Mobile <span class="req">*</span></label>
					<input class="form-control" id="mobile" name="mobile" required maxlength="30" value="<?= e($v('mobile')) ?>" placeholder="10-digit mobile" inputmode="tel" autocomplete="tel">
				</div>
				<div class="col-12">
					<label class="form-label" for="address">Address</label>
					<textarea class="form-control" id="address" name="address" rows="3" placeholder="Village / city, area"><?= e($v('address')) ?></textarea>
				</div>
				<div class="col-12">
					<label class="form-label" for="notes">Notes</label>
					<textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Internal notes"><?= e($v('notes')) ?></textarea>
				</div>
			</div>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="form-side">
			<div class="card mb-3">
				<div class="card-header"><i class="bi bi-camera"></i> Photo</div>
				<div class="card-body">
					<?php if ( ! empty($l['photo_file'])): ?>
						<div class="labour-photo-preview mb-3">
							<img src="<?= site_url('labour/photo/'.$l['id']) ?>" alt="Current photo of <?= e($l['name'] ?? 'labourer') ?>">
						</div>
						<div class="form-check mb-3">
							<input class="form-check-input" type="checkbox" value="1" id="remove_photo" name="remove_photo">
							<label class="form-check-label" for="remove_photo">Remove current photo</label>
						</div>
					<?php endif; ?>
					<label class="form-label" for="photo"><?= ! empty($l['photo_file']) ? 'Replace photo' : 'Upload photo' ?></label>
					<input class="form-control" type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" capture="environment" aria-describedby="photo_help" data-max-bytes="<?= (int) $max_bytes ?>">
					<div class="invalid-feedback" data-size-error aria-live="polite"></div>
					<div class="form-text" id="photo_help">JPG, PNG or WEBP, up to <?= e(Billing_rules::human_bytes($max_bytes)) ?>. Stored privately.</div>
				</div>
			</div>
			<div class="card mb-3">
				<div class="card-header"><i class="bi bi-sliders"></i> Status</div>
				<div class="card-body">
					<label class="form-label" for="is_active">Availability</label>
					<select class="form-select" id="is_active" name="is_active">
						<option value="1">Active</option>
						<option value="0"<?= (string) $v('is_active') === '0' ? ' selected' : '' ?>>Inactive</option>
					</select>
					<div class="form-text">Inactive labourers are hidden from new work and payments.</div>
				</div>
			</div>
			<div class="form-actions form-actions-stack">
				<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save labourer</button>
				<?php if (isset($l['id'])): ?><a class="btn btn-outline-primary" href="<?= site_url('labour/account/'.$l['id']) ?>"><i class="bi bi-bank"></i> Manage accounts</a><?php endif; ?>
				<a class="btn btn-light" href="<?= e($cancel) ?>">Cancel</a>
			</div>
		</div>
	</div>
</div>
<?= form_close() ?>
