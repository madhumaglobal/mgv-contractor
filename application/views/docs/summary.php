<?php defined('BASEPATH') OR exit('No direct script access allowed'); /* on-screen document body: $doc, $breakup */ ?>
<div class="doc-paper">
	<div class="row g-3 mb-3">
		<div class="col-md-6">
			<div class="text-muted small text-uppercase fw-semibold">Bill to</div>
			<?php $b = doc_buyer($doc); ?>
			<div class="fw-semibold"><a href="<?= site_url('clients/'.$doc['client_id']) ?>"><?= e($b['company'] ?: $b['name']) ?></a></div>
			<div class="small"><?= nl2br(e($b['address'])) ?><br><?= e(trim($b['city'].' '.$b['pincode'])) ?></div>
			<div class="small">State: <?= e(state_name($b['state'])) ?> (<?= e($b['state']) ?>)</div>
			<div class="small">GSTIN: <?= e($b['gstin'] ?: 'Unregistered') ?></div>
			<?php if ( ! empty($doc['issued_at'])): ?><div class="small text-muted">As at issue, <?= e(fmt_date(substr($doc['issued_at'], 0, 10))) ?></div><?php endif; ?>
		</div>
		<div class="col-md-6">
			<div class="text-muted small text-uppercase fw-semibold">Site</div>
			<div class="fw-semibold"><a href="<?= site_url('sites/'.$doc['site_id']) ?>"><?= e($doc['site_name']) ?></a></div>
			<div class="small"><?= e($doc['site_domain']) ?></div>
			<div class="small"><?= nl2br(e($doc['site_address'])) ?></div>
			<div class="small mt-1">Place of supply: <?= e(state_name($doc['place_of_supply'])) ?> · <?= $doc['is_interstate'] ? 'IGST' : 'CGST + SGST' ?></div>
		</div>
	</div>
	<div class="table-responsive" data-scroll-label="Line items">
	<table class="table align-middle table-stack">
		<thead><tr><th>#</th><th>Description</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">GST</th><th class="num">Taxable</th><th class="num">Tax</th><th class="num">Amount</th></tr></thead>
		<tbody>
		<?php foreach ($doc['items'] as $n => $it): ?>
			<tr>
				<td data-label="#"><?= $n + 1 ?></td>
				<td data-label="Description"><?= e($it['description']) ?></td>
				<td data-label="Qty" class="num"><?= e(rtrim(rtrim($it['qty'], '0'), '.')) ?> <?= e($it['unit']) ?></td>
				<td data-label="Rate" class="num"><?= e(inr($it['rate'])) ?></td>
				<td data-label="GST" class="num"><?= e((float) $it['gst_rate']) ?>%</td>
				<td data-label="Taxable" class="num"><?= e(inr($it['taxable_amount'])) ?></td>
				<td data-label="Tax" class="num"><?= e(inr($it['tax_amount'])) ?></td>
				<td data-label="Amount" class="num fw-semibold"><?= e(inr($it['taxable_amount'] + $it['tax_amount'])) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	</div>
	<div class="row g-3 mt-1">
		<div class="col-md-7">
			<?php if ($breakup): ?>
			<div class="small text-muted text-uppercase fw-semibold mb-1">Tax breakup</div>
			<div class="table-responsive" data-scroll-label="Tax breakup"><table class="table table-sm small">
				<thead><tr><th>Rate</th><th class="num">Taxable</th><?php if ($doc['is_interstate']): ?><th class="num">IGST</th><?php else: ?><th class="num">CGST</th><th class="num">SGST</th><?php endif; ?></tr></thead>
				<tbody><?php foreach ($breakup as $b): ?><tr><td><?= e((float) $b['rate']) ?>%</td><td class="num"><?= e(inr($b['taxable'])) ?></td><?php if ($doc['is_interstate']): ?><td class="num"><?= e(inr($b['igst'])) ?></td><?php else: ?><td class="num"><?= e(inr($b['cgst'])) ?></td><td class="num"><?= e(inr($b['sgst'])) ?></td><?php endif; ?></tr><?php endforeach; ?></tbody>
			</table></div>
			<?php endif; ?>
			<?php if ($doc['notes']): ?><div class="small"><strong>Notes:</strong> <?= nl2br(e($doc['notes'])) ?></div><?php endif; ?>
			<?php if ($doc['terms']): ?><div class="small mt-2"><strong>Terms:</strong><br><?= nl2br(e($doc['terms'])) ?></div><?php endif; ?>
		</div>
		<div class="col-md-5">
			<div class="totals-box">
				<div class="row-t"><span>Subtotal</span><span><?= e(inr($doc['subtotal'])) ?></span></div>
				<?php if ($doc['discount'] > 0): ?><div class="row-t"><span>Discount</span><span>−<?= e(inr($doc['discount'])) ?></span></div><?php endif; ?>
				<div class="row-t"><span>Taxable value</span><span><?= e(inr($doc['taxable_amount'])) ?></span></div>
				<?php if ($doc['is_interstate']): ?>
					<div class="row-t"><span>IGST</span><span><?= e(inr($doc['igst'])) ?></span></div>
				<?php else: ?>
					<div class="row-t"><span>CGST</span><span><?= e(inr($doc['cgst'])) ?></span></div>
					<div class="row-t"><span>SGST</span><span><?= e(inr($doc['sgst'])) ?></span></div>
				<?php endif; ?>
				<div class="row-t grand"><span>Total</span><span><?= e(inr($doc['total'])) ?></span></div>
				<?php if (isset($doc['amount_paid'])): ?>
					<div class="row-t text-success"><span>Paid</span><span><?= e(inr($doc['amount_paid'])) ?></span></div>
					<div class="row-t fw-bold <?= $doc['balance_due'] > 0 ? 'text-danger' : '' ?>"><span>Balance due</span><span><?= e(inr($doc['balance_due'])) ?></span></div>
				<?php endif; ?>
				<div class="small text-muted mt-2"><?= e(amount_in_words($doc['total'])) ?></div>
			</div>
		</div>
	</div>
</div>
