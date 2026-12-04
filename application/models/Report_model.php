<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * All report queries. Filters: from, to (Y-m-d), client_id, site_id.
 * Draft and cancelled invoices are never counted.
 */
class Report_model extends CI_Model
{
	private function site_scope(array $f, $site_col = 's.id', $client_col = 's.client_id')
	{
		if ( ! empty($f['site_id'])) $this->db->where($site_col, (int) $f['site_id']);
		if ( ! empty($f['client_id'])) $this->db->where($client_col, (int) $f['client_id']);
	}

	private function range($col, array $f)
	{
		if ( ! empty($f['from'])) $this->db->where($col.' >=', $f['from']);
		if ( ! empty($f['to'])) $this->db->where($col.' <=', $f['to']);
	}

	public function site_pl(array $f)
	{
		$this->db->select('s.id, s.name, s.status, c.id AS client_id, c.name AS client_name')->from('sites s')
			->join('clients c', 'c.id = s.client_id')->where('s.deleted_at IS NULL', NULL, FALSE);
		$this->site_scope($f);
		$sites = $this->db->order_by('c.name')->order_by('s.name')->get()->result_array();

		$inv = $this->keyed_sum('invoices', 'site_id', 'total', 'invoice_date', $f, array('status' => Invoice_model::ISSUED));
		$tax = $this->keyed_sum('invoices', 'site_id', 'tax_total', 'invoice_date', $f, array('status' => Invoice_model::ISSUED));

		$this->db->select('i.site_id AS k, SUM(p.amount) AS v', FALSE)->from('payments p')->join('invoices i', 'i.id = p.invoice_id')
			->where('p.deleted_at IS NULL', NULL, FALSE)->where('i.deleted_at IS NULL', NULL, FALSE)->where('i.status !=', 'cancelled');
		$this->range('p.payment_date', $f);
		$rec = $this->pairs($this->db->group_by('i.site_id')->get()->result_array());

		$exp = $this->keyed_sum('expenses', 'site_id', 'total', 'expense_date', $f);

		$rows = array();
		$tot = array('invoiced' => 0, 'tax' => 0, 'received' => 0, 'expenses' => 0, 'profit' => 0);
		foreach ($sites as $s)
		{
			$r = $s + array(
				'invoiced' => $this->v($inv, $s['id']),
				'tax' => $this->v($tax, $s['id']),
				'received' => $this->v($rec, $s['id']),
				'expenses' => $this->v($exp, $s['id']),
			);
			$r['profit'] = round($r['received'] - $r['expenses'], 2);
			$r['margin'] = $r['received'] > 0 ? round($r['profit'] / $r['received'] * 100, 1) : NULL;
			foreach ($tot as $k => $_) $tot[$k] = round($tot[$k] + $r[$k], 2);
			$rows[] = $r;
		}
		return array('rows' => $rows, 'totals' => $tot);
	}

	private function keyed_sum($table, $key, $col, $date_col, array $f, array $where_in = array())
	{
		$this->db->select('t.'.$key.' AS k, SUM(t.'.$col.') AS v', FALSE)->from($table.' t')
			->join('sites s', 's.id = t.site_id')->where('t.deleted_at IS NULL', NULL, FALSE);
		foreach ($where_in as $c => $vals) $this->db->where_in('t.'.$c, $vals);
		$this->range('t.'.$date_col, $f);
		$this->site_scope($f);
		return $this->pairs($this->db->group_by('t.'.$key)->get()->result_array());
	}

	private function pairs(array $rows)
	{
		$o = array();
		foreach ($rows as $r) $o[$r['k']] = round((float) $r['v'], 2);
		return $o;
	}

	private function v(array $a, $k)
	{
		return isset($a[$k]) ? $a[$k] : 0.0;
	}

	public function client_outstanding(array $f)
	{
		$today = date('Y-m-d');
		$this->db->select("c.id, c.name, c.company, COUNT(i.id) AS invoice_count,
				SUM(i.total) AS invoiced, SUM(i.amount_paid) AS received, SUM(i.balance_due) AS outstanding,
				SUM(CASE WHEN i.balance_due > 0 THEN 1 ELSE 0 END) AS open_count,
				SUM(CASE WHEN i.balance_due > 0 AND i.due_date < ".$this->db->escape($today)." THEN i.balance_due ELSE 0 END) AS overdue", FALSE)
			->from('invoices i')->join('clients c', 'c.id = i.client_id')->join('sites s', 's.id = i.site_id')
			->where('i.deleted_at IS NULL', NULL, FALSE)->where_in('i.status', Invoice_model::ISSUED);
		$this->range('i.invoice_date', $f);
		$this->site_scope($f);
		$rows = $this->db->group_by('c.id')->order_by('outstanding', 'DESC')->get()->result_array();
		$tot = array('invoiced' => 0, 'received' => 0, 'outstanding' => 0, 'overdue' => 0);
		foreach ($rows as &$r)
		{
			foreach ($tot as $k => $_)
			{
				$r[$k] = round((float) $r[$k], 2);
				$tot[$k] = round($tot[$k] + $r[$k], 2);
			}
		}
		return array('rows' => $rows, 'totals' => $tot);
	}

	/** Aging of open balances by days past due, as of $f['to'] or today. */
	public function aging(array $f)
	{
		$asof = ! empty($f['to']) ? $f['to'] : date('Y-m-d');
		$this->db->select('i.id, i.number, i.invoice_date, i.due_date, i.total, i.balance_due, c.id AS client_id, c.name AS client_name, s.name AS site_name')
			->from('invoices i')->join('clients c', 'c.id = i.client_id')->join('sites s', 's.id = i.site_id')
			->where('i.deleted_at IS NULL', NULL, FALSE)->where_in('i.status', Invoice_model::ISSUED)
			->where('i.balance_due >', 0)->where('i.invoice_date <=', $asof);
		if ( ! empty($f['from'])) $this->db->where('i.invoice_date >=', $f['from']);
		$this->site_scope($f);
		$list = $this->db->order_by('i.due_date')->get()->result_array();

		$buckets = array('current' => 'Not yet due', 'b0_30' => '0–30 days', 'b31_60' => '31–60 days', 'b61_90' => '61–90 days', 'b90' => '90+ days');
		$by_client = array();
		$tot = array_fill_keys(array_keys($buckets), 0.0) + array('total' => 0.0);
		$asof_ts = strtotime($asof);
		foreach ($list as &$i)
		{
			$due = $i['due_date'] ?: $i['invoice_date'];
			$days = (int) floor(($asof_ts - strtotime($due)) / 86400);
			$i['days_past_due'] = $days;
			if ($days <= 0) $b = 'current';
			elseif ($days <= 30) $b = 'b0_30';
			elseif ($days <= 60) $b = 'b31_60';
			elseif ($days <= 90) $b = 'b61_90';
			else $b = 'b90';
			$i['bucket'] = $b;
			$cid = $i['client_id'];
			if ( ! isset($by_client[$cid]))
			{
				$by_client[$cid] = array('client_name' => $i['client_name']) + array_fill_keys(array_keys($buckets), 0.0) + array('total' => 0.0);
			}
			$amt = (float) $i['balance_due'];
			$by_client[$cid][$b] = round($by_client[$cid][$b] + $amt, 2);
			$by_client[$cid]['total'] = round($by_client[$cid]['total'] + $amt, 2);
			$tot[$b] = round($tot[$b] + $amt, 2);
			$tot['total'] = round($tot['total'] + $amt, 2);
		}
		return array('asof' => $asof, 'buckets' => $buckets, 'rows' => array_values($by_client), 'invoices' => $list, 'totals' => $tot);
	}

	public function expense_by_category(array $f)
	{
		$this->db->select('cat.id, cat.name, COUNT(e.id) AS cnt, SUM(e.amount) AS amount, SUM(e.gst_amount) AS gst, SUM(e.total) AS total', FALSE)
			->from('expenses e')->join('expense_categories cat', 'cat.id = e.category_id')->join('sites s', 's.id = e.site_id')
			->where('e.deleted_at IS NULL', NULL, FALSE);
		$this->range('e.expense_date', $f);
		$this->site_scope($f);
		$rows = $this->db->group_by('cat.id')->order_by('total', 'DESC')->get()->result_array();
		$tot = array('cnt' => 0, 'amount' => 0, 'gst' => 0, 'total' => 0);
		foreach ($rows as &$r)
		{
			foreach ($tot as $k => $_)
			{
				$r[$k] = $k === 'cnt' ? (int) $r[$k] : round((float) $r[$k], 2);
				$tot[$k] = round($tot[$k] + $r[$k], 2);
			}
		}
		foreach ($rows as &$r)
		{
			$r['share'] = $tot['total'] > 0 ? round($r['total'] / $tot['total'] * 100, 1) : 0;
		}
		return array('rows' => $rows, 'totals' => $tot);
	}

	public function gst_summary(array $f)
	{
		// Output tax by rate from invoice lines.
		$this->db->select('it.gst_rate AS rate, SUM(it.taxable_amount) AS taxable, SUM(it.tax_amount) AS tax,
				SUM(CASE WHEN i.is_interstate = 1 THEN it.tax_amount ELSE 0 END) AS igst,
				SUM(CASE WHEN i.is_interstate = 0 THEN it.tax_amount ELSE 0 END) AS intra', FALSE)
			->from('invoice_items it')->join('invoices i', 'i.id = it.invoice_id')->join('sites s', 's.id = i.site_id')
			->where('i.deleted_at IS NULL', NULL, FALSE)->where_in('i.status', Invoice_model::ISSUED);
		$this->range('i.invoice_date', $f);
		$this->site_scope($f);
		$out_rows = $this->db->group_by('it.gst_rate')->order_by('it.gst_rate')->get()->result_array();

		// Header totals are the source of truth for CGST/SGST split.
		$this->db->select('COUNT(*) AS cnt, SUM(i.taxable_amount) AS taxable, SUM(i.cgst) AS cgst, SUM(i.sgst) AS sgst, SUM(i.igst) AS igst, SUM(i.tax_total) AS tax', FALSE)
			->from('invoices i')->join('sites s', 's.id = i.site_id')
			->where('i.deleted_at IS NULL', NULL, FALSE)->where_in('i.status', Invoice_model::ISSUED);
		$this->range('i.invoice_date', $f);
		$this->site_scope($f);
		$output = array_map(function ($v) { return round((float) $v, 2); }, $this->db->get()->row_array());

		// Input tax from expenses: IGST when vendor GSTIN state differs from company state.
		$company = setting('company_state', '');
		$this->db->select('e.vendor_gstin, e.gst_rate, e.amount, e.gst_amount')->from('expenses e')->join('sites s', 's.id = e.site_id')
			->where('e.deleted_at IS NULL', NULL, FALSE)->where('e.gst_amount >', 0);
		$this->range('e.expense_date', $f);
		$this->site_scope($f);
		$input = array('cnt' => 0, 'taxable' => 0.0, 'cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0, 'tax' => 0.0);
		$in_rates = array();
		foreach ($this->db->get()->result_array() as $e)
		{
			$g = (float) $e['gst_amount'];
			$vendor_state = strlen((string) $e['vendor_gstin']) >= 2 ? substr($e['vendor_gstin'], 0, 2) : '';
			if ($vendor_state !== '' && $company !== '' && $vendor_state !== $company)
			{
				$input['igst'] += $g;
			}
			else
			{
				$c = round($g / 2, 2);
				$input['cgst'] += $c;
				$input['sgst'] += round($g - $c, 2);
			}
			$input['cnt']++;
			$input['taxable'] += (float) $e['amount'];
			$input['tax'] += $g;
			$k = number_format((float) $e['gst_rate'], 2, '.', '');
			if ( ! isset($in_rates[$k])) $in_rates[$k] = array('rate' => $k, 'taxable' => 0.0, 'tax' => 0.0);
			$in_rates[$k]['taxable'] += (float) $e['amount'];
			$in_rates[$k]['tax'] += $g;
		}
		foreach ($input as $k => $v) $input[$k] = $k === 'cnt' ? $v : round($v, 2);
		ksort($in_rates, SORT_NUMERIC);

		$net = array();
		foreach (array('cgst', 'sgst', 'igst', 'tax') as $k)
		{
			$net[$k] = round((float) $output[$k] - $input[$k], 2);
		}
		return array('output_rows' => $out_rows, 'output' => $output, 'input' => $input, 'input_rows' => array_values($in_rates), 'net' => $net);
	}

	public function quotation_conversion(array $f)
	{
		$this->db->select('q.status, COUNT(*) AS cnt, SUM(q.total) AS value, SUM(CASE WHEN q.converted_invoice_id IS NOT NULL THEN 1 ELSE 0 END) AS converted', FALSE)
			->from('quotations q')->join('sites s', 's.id = q.site_id')->where('q.deleted_at IS NULL', NULL, FALSE);
		$this->range('q.quote_date', $f);
		$this->site_scope($f);
		$rows = $this->db->group_by('q.status')->get()->result_array();
		$by = array();
		foreach (Quotation_model::$statuses as $s) $by[$s] = array('status' => $s, 'cnt' => 0, 'value' => 0.0, 'converted' => 0);
		foreach ($rows as $r)
		{
			$by[$r['status']] = array('status' => $r['status'], 'cnt' => (int) $r['cnt'], 'value' => round((float) $r['value'], 2), 'converted' => (int) $r['converted']);
		}
		$total = array_sum(array_column($by, 'cnt'));
		$decided = $by['accepted']['cnt'] + $by['rejected']['cnt'] + $by['expired']['cnt'];
		$issued = $total - $by['draft']['cnt'];
		$converted = array_sum(array_column($by, 'converted'));
		return array(
			'rows' => array_values($by),
			'total' => $total,
			'total_value' => round(array_sum(array_column($by, 'value')), 2),
			'issued' => $issued,
			'accepted' => $by['accepted']['cnt'],
			'converted' => $converted,
			'win_rate' => $decided > 0 ? round($by['accepted']['cnt'] / $decided * 100, 1) : NULL,
			'conversion_rate' => $issued > 0 ? round($converted / $issued * 100, 1) : NULL,
			'accepted_value' => $by['accepted']['value'],
		);
	}

	/**
	 * Day labour by labourer for a period.
	 * Work months counted when the month-start falls in the from/to month range.
	 * Payments counted by advance_date. Site/client filters apply via work/payment sites.
	 */
	public function labour_wise(array $f)
	{
		$from_month = ! empty($f['from']) ? date('Y-m-01', strtotime($f['from'])) : NULL;
		$to_month = ! empty($f['to']) ? date('Y-m-01', strtotime($f['to'])) : NULL;

		$this->db->select('l.id, l.name, l.mobile, l.is_active, l.photo_file', FALSE)
			->from('labourers l')->where('l.deleted_at IS NULL', NULL, FALSE);
		$labourers = $this->db->order_by('l.name')->get()->result_array();

		// Work: days, earned, month count, site count — filtered by work_month + site
		$this->db->select('w.labourer_id AS k,
				COUNT(w.id) AS months,
				COALESCE(SUM(w.days_worked),0) AS days,
				COALESCE(SUM(w.total_amount),0) AS earned,
				COUNT(DISTINCT w.site_id) AS sites', FALSE)
			->from('labour_work w')
			->join('sites s', 's.id = w.site_id')
			->where('w.deleted_at IS NULL', NULL, FALSE);
		if ($from_month) $this->db->where('w.work_month >=', $from_month);
		if ($to_month) $this->db->where('w.work_month <=', $to_month);
		$this->site_scope($f);
		$work = array();
		foreach ($this->db->group_by('w.labourer_id')->get()->result_array() as $r)
		{
			$work[(int) $r['k']] = array(
				'months' => (int) $r['months'],
				'days' => round((float) $r['days'], 2),
				'earned' => round((float) $r['earned'], 2),
				'sites' => (int) $r['sites'],
			);
		}

		// Payments in date range
		$this->db->select('a.labourer_id AS k,
				COUNT(a.id) AS payments_count,
				COALESCE(SUM(a.amount),0) AS paid', FALSE)
			->from('labour_advances a')
			->join('sites s', 's.id = a.site_id')
			->where('a.deleted_at IS NULL', NULL, FALSE);
		$this->range('a.advance_date', $f);
		$this->site_scope($f);
		$pay = array();
		foreach ($this->db->group_by('a.labourer_id')->get()->result_array() as $r)
		{
			$pay[(int) $r['k']] = array(
				'payments_count' => (int) $r['payments_count'],
				'paid' => round((float) $r['paid'], 2),
			);
		}

		$rows = array();
		$tot = array(
			'months' => 0, 'days' => 0.0, 'earned' => 0.0,
			'payments_count' => 0, 'paid' => 0.0, 'payable' => 0.0, 'labourers' => 0,
		);
		foreach ($labourers as $l)
		{
			$id = (int) $l['id'];
			$w = isset($work[$id]) ? $work[$id] : array('months' => 0, 'days' => 0.0, 'earned' => 0.0, 'sites' => 0);
			$p = isset($pay[$id]) ? $pay[$id] : array('payments_count' => 0, 'paid' => 0.0);
			if ($w['months'] === 0 && $p['payments_count'] === 0)
			{
				continue;
			}
			$payable = round($w['earned'] - $p['paid'], 2);
			$row = array(
				'id' => $id,
				'name' => $l['name'],
				'mobile' => $l['mobile'],
				'is_active' => (int) $l['is_active'],
				'photo_file' => $l['photo_file'],
				'months' => $w['months'],
				'days' => $w['days'],
				'sites' => $w['sites'],
				'earned' => $w['earned'],
				'payments_count' => $p['payments_count'],
				'paid' => $p['paid'],
				'payable' => $payable,
			);
			$tot['months'] += $row['months'];
			$tot['days'] = round($tot['days'] + $row['days'], 2);
			$tot['earned'] = round($tot['earned'] + $row['earned'], 2);
			$tot['payments_count'] += $row['payments_count'];
			$tot['paid'] = round($tot['paid'] + $row['paid'], 2);
			$tot['payable'] = round($tot['payable'] + $row['payable'], 2);
			$tot['labourers']++;
			$rows[] = $row;
		}
		usort($rows, function ($a, $b) {
			if ($a['earned'] === $b['earned']) return strcmp($a['name'], $b['name']);
			return ($a['earned'] < $b['earned']) ? 1 : -1;
		});
		return array('rows' => $rows, 'totals' => $tot);
	}

	/** Dashboard KPIs. */
	public function kpis()
	{
		$from = date('Y-m-01');
		$to = date('Y-m-t');
		$f = array('from' => $from, 'to' => $to);
		$invoiced = array_sum($this->keyed_sum('invoices', 'site_id', 'total', 'invoice_date', $f, array('status' => Invoice_model::ISSUED)));
		$this->db->select('COALESCE(SUM(p.amount),0) AS t', FALSE)->from('payments p')->join('invoices i', 'i.id = p.invoice_id')
			->where('p.deleted_at IS NULL', NULL, FALSE)->where('i.deleted_at IS NULL', NULL, FALSE)->where('i.status !=', 'cancelled');
		$this->range('p.payment_date', $f);
		$received = (float) $this->db->get()->row()->t;
		$expenses = array_sum($this->keyed_sum('expenses', 'site_id', 'total', 'expense_date', $f));
		$o = $this->db->select('COALESCE(SUM(balance_due),0) AS outstanding, SUM(CASE WHEN status = \'overdue\' THEN 1 ELSE 0 END) AS overdue_count, COALESCE(SUM(CASE WHEN status = \'overdue\' THEN balance_due ELSE 0 END),0) AS overdue_amount', FALSE)
			->where('deleted_at IS NULL', NULL, FALSE)->where_in('status', Invoice_model::ISSUED)->get('invoices')->row_array();
		return array(
			'month_label' => date('F Y'),
			'invoiced' => round($invoiced, 2),
			'received' => round($received, 2),
			'expenses' => round($expenses, 2),
			'outstanding' => round((float) $o['outstanding'], 2),
			'overdue_count' => (int) $o['overdue_count'],
			'overdue_amount' => round((float) $o['overdue_amount'], 2),
		);
	}

	/** Monthly series for the last N months. */
	public function monthly($months = 6)
	{
		$out = array();
		for ($i = $months - 1; $i >= 0; $i--)
		{
			$ts = strtotime(date('Y-m-01').' -'.$i.' months');
			$f = array('from' => date('Y-m-01', $ts), 'to' => date('Y-m-t', $ts));
			$inv = array_sum($this->keyed_sum('invoices', 'site_id', 'total', 'invoice_date', $f, array('status' => Invoice_model::ISSUED)));
			$this->db->select('COALESCE(SUM(p.amount),0) AS t', FALSE)->from('payments p')->join('invoices i', 'i.id = p.invoice_id')
				->where('p.deleted_at IS NULL', NULL, FALSE)->where('i.deleted_at IS NULL', NULL, FALSE)->where('i.status !=', 'cancelled');
			$this->range('p.payment_date', $f);
			$rec = (float) $this->db->get()->row()->t;
			$exp = array_sum($this->keyed_sum('expenses', 'site_id', 'total', 'expense_date', $f));
			$out[] = array('label' => date('M Y', $ts), 'invoiced' => round($inv, 2), 'received' => round($rec, 2), 'expenses' => round($exp, 2));
		}
		return $out;
	}
}
