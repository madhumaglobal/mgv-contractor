<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="page-head">
	<div><h2>Expenses</h2><div class="sub">Costs booked against each site, with input GST and receipts.</div></div>
	<div class="actions"><a class="btn btn-light" href="<?= site_url('categories') ?>"><i class="bi bi-tags"></i> Categories</a><a class="btn btn-primary" href="<?= site_url('expenses/create'.($f['site_id'] ? '?site_id='.$f['site_id'] : '')) ?>"><i class="bi bi-plus-lg"></i> New expense</a></div>
</div>
<div class="card mb-3"><div class="card-body">
	<form method="get" class="filters" data-autosubmit role="search">
		<div><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Vendor, notes, reference"></div>
		<div><label class="form-label" for="client_id">Client</label><select class="form-select" id="client_id" name="client_id" data-client-filter="#site_id"><option value="">All clients</option>
			<?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['client_id'] == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="site_id">Site</label><select class="form-select" id="site_id" name="site_id"><option value="">All sites</option>
			<?php foreach ($sites as $s): ?><option value="<?= (int) $s['id'] ?>" data-client="<?= (int) $s['client_id'] ?>"<?= $f['site_id'] == $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id"><option value="">All</option>
			<?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['category_id'] == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
		<div><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
		<div><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
		<div class="d-flex gap-2"><button class="btn btn-outline-primary flex-fill" type="submit"><i class="bi bi-search"></i> Filter</button><a class="btn btn-light" href="<?= site_url('expenses') ?>">Reset</a></div>
	</form>
</div></div>
<div class="card"><div class="card-header"><i class="bi bi-wallet2"></i> <?= (int) $total ?> expense(s)<div class="actions"><span class="fw-bold">Total <?= e(inr($sum)) ?></span></div></div><div class="table-responsive" data-scroll-label="Expenses">
	<table class="table table-hover align-middle table-stack">
		<thead><tr><th>Date</th><th>Site</th><th>Category</th><th>Vendor</th><th>Mode</th><th class="num">Amount</th><th class="num">GST</th><th class="num">Total</th><th><span class="visually-hidden">Receipt</span></th></tr></thead>
		<tbody>
		<?php foreach ($rows as $x): ?>
			<tr>
				<td data-label="Date"><a class="row-link" href="<?= site_url('expenses/'.$x['id']) ?>"><?= e(fmt_date($x['expense_date'])) ?></a></td>
				<td data-label="Site"><a href="<?= site_url('sites/'.$x['site_id']) ?>"><?= e($x['site_name']) ?></a><div class="small text-muted"><?= e($x['client_name']) ?></div></td>
				<td data-label="Category"><?= e($x['category_name']) ?></td>
				<td data-label="Vendor"><?= e($x['vendor']) ?></td>
				<td data-label="Mode" class="small"><?= e(mode_label($x['payment_mode'])) ?></td>
				<td data-label="Amount" class="num"><?= e(inr($x['amount'])) ?></td>
				<td data-label="GST" class="num"><?= e(inr($x['gst_amount'])) ?></td>
				<td data-label="Total" class="num fw-semibold"><?= e(inr($x['total'])) ?></td>
				<td><?= $x['receipt_file'] ? '<a href="'.site_url('expenses/receipt/'.$x['id']).'" target="_blank" rel="noopener" aria-label="View receipt"><i class="bi bi-paperclip"></i></a>' : '' ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $rows): ?><tr><td colspan="9" class="empty"><i class="bi bi-wallet"></i>No expenses match.</td></tr><?php endif; ?>
		</tbody>
	</table>
</div></div>
<?php $this->load->view('partials/pagination', array('query' => $f)); ?>
