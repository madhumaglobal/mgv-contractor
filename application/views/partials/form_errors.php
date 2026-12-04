<?php defined('BASEPATH') OR exit('No direct script access allowed');
$errs = validation_errors('<li>', '</li>');
if ( ! empty($extra_errors)) foreach ($extra_errors as $x) $errs .= '<li>'.e($x).'</li>';
if ($errs): ?>
<div class="alert alert-danger" role="alert">
	<div class="d-flex gap-2 align-items-start">
		<i class="bi bi-exclamation-triangle-fill mt-1"></i>
		<div>
			<strong>Please fix the following:</strong>
			<ul class="mb-0 mt-1"><?= $errs ?></ul>
		</div>
	</div>
</div>
<?php endif; ?>
