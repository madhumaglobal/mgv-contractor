<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports extends Auth_Controller
{
	private $reports = array(
		'site_pl' => array('Site-wise profit & loss', 'bi-geo-alt', 'Invoiced, received, expenses and profit by site'),
		'outstanding' => array('Client-wise outstanding', 'bi-people', 'Open balances and overdue by client'),
		'aging' => array('Invoice aging', 'bi-hourglass-split', 'Open invoices by days past due'),
		'expenses' => array('Expense by category', 'bi-pie-chart', 'Spend share across expense categories'),
		'labour' => array('Labour-wise', 'bi-person-badge', 'Earned wages, payments and payable'),
		'gst' => array('GST summary', 'bi-bank', 'Output vs input tax (indicative)'),
		'quotations' => array('Quotation conversion', 'bi-funnel', 'Win rate and invoice conversion'),
	);

	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('Report_model', 'Client_model', 'Site_model', 'Quotation_model'));
		// Day labour is admin-only; hide the report tab from staff.
		if ( ! is_admin())
		{
			unset($this->reports['labour']);
		}
	}

	private function filters()
	{
		$fy_start = (int) date('n') >= 4 ? date('Y').'-04-01' : (date('Y') - 1).'-04-01';
		$f = array(
			'from' => valid_ymd($this->input->get('from'), $fy_start),
			'to' => valid_ymd($this->input->get('to'), date('Y-m-d')),
			'client_id' => (int) $this->input->get('client_id'),
			'site_id' => (int) $this->input->get('site_id'),
		);
		if ($f['from'] > $f['to'])
		{
			list($f['from'], $f['to']) = array($f['to'], $f['from']);
		}
		return $f;
	}

	private function key()
	{
		$r = (string) $this->input->get('r');
		return isset($this->reports[$r]) ? $r : 'site_pl';
	}

	private function data($r, array $f)
	{
		switch ($r)
		{
			case 'outstanding': return $this->Report_model->client_outstanding($f);
			case 'aging': return $this->Report_model->aging($f);
			case 'expenses': return $this->Report_model->expense_by_category($f);
			case 'labour': return $this->Report_model->labour_wise($f);
			case 'gst': return $this->Report_model->gst_summary($f);
			case 'quotations': return $this->Report_model->quotation_conversion($f);
			default: return $this->Report_model->site_pl($f);
		}
	}

	public function index()
	{
		$this->Invoice_model->mark_overdue();
		$r = $this->key();
		$f = $this->filters();
		$this->render('reports/index', array(
			'page_title' => 'Reports', 'reports' => $this->reports, 'r' => $r, 'f' => $f,
			'data' => $this->data($r, $f), 'use_charts' => TRUE,
			'clients' => $this->Client_model->options(), 'sites' => $this->Site_model->options(),
		));
	}

	public function csv()
	{
		$r = $this->key();
		$f = $this->filters();
		$d = $this->data($r, $f);
		$rows = array();
		switch ($r)
		{
			case 'site_pl':
				$rows[] = array('Client', 'Site', 'Status', 'Invoiced (incl GST)', 'GST in invoices', 'Received', 'Expenses (incl GST)', 'Profit (received - expenses)', 'Margin %');
				foreach ($d['rows'] as $x) $rows[] = array($x['client_name'], $x['name'], $x['status'], $x['invoiced'], $x['tax'], $x['received'], $x['expenses'], $x['profit'], $x['margin']);
				$t = $d['totals']; $rows[] = array('TOTAL', '', '', $t['invoiced'], $t['tax'], $t['received'], $t['expenses'], $t['profit'], '');
				break;
			case 'outstanding':
				$rows[] = array('Client', 'Company', 'Invoices', 'Invoiced', 'Received', 'Outstanding', 'Overdue amount', 'Open invoices');
				foreach ($d['rows'] as $x) $rows[] = array($x['name'], $x['company'], $x['invoice_count'], $x['invoiced'], $x['received'], $x['outstanding'], $x['overdue'], $x['open_count']);
				$t = $d['totals']; $rows[] = array('TOTAL', '', '', $t['invoiced'], $t['received'], $t['outstanding'], $t['overdue'], '');
				break;
			case 'aging':
				$rows[] = array('Invoice', 'Client', 'Site', 'Invoice date', 'Due date', 'Days past due', 'Bucket', 'Balance due');
				foreach ($d['invoices'] as $x) $rows[] = array($x['number'], $x['client_name'], $x['site_name'], $x['invoice_date'], $x['due_date'], $x['days_past_due'], $d['buckets'][$x['bucket']], $x['balance_due']);
				$rows[] = array();
				$rows[] = array_merge(array('Client'), array_values($d['buckets']), array('Total'));
				foreach ($d['rows'] as $x) { $line = array($x['client_name']); foreach ($d['buckets'] as $k => $_) $line[] = $x[$k]; $line[] = $x['total']; $rows[] = $line; }
				$line = array('TOTAL'); foreach ($d['buckets'] as $k => $_) $line[] = $d['totals'][$k]; $line[] = $d['totals']['total']; $rows[] = $line;
				$rows[] = array('As of', $d['asof']);
				break;
			case 'expenses':
				$rows[] = array('Category', 'Count', 'Amount (before GST)', 'GST', 'Total', 'Share %');
				foreach ($d['rows'] as $x) $rows[] = array($x['name'], $x['cnt'], $x['amount'], $x['gst'], $x['total'], $x['share']);
				$t = $d['totals']; $rows[] = array('TOTAL', $t['cnt'], $t['amount'], $t['gst'], $t['total'], 100);
				break;
			case 'labour':
				$rows[] = array('Labourer', 'Mobile', 'Status', 'Work months', 'Days', 'Sites', 'Earned wages', 'Payments count', 'Payments', 'Period payable');
				foreach ($d['rows'] as $x) $rows[] = array($x['name'], $x['mobile'], $x['is_active'] ? 'active' : 'inactive', $x['months'], $x['days'], $x['sites'], $x['earned'], $x['payments_count'], $x['paid'], $x['payable']);
				$t = $d['totals']; $rows[] = array('TOTAL', '', '', $t['months'], $t['days'], '', $t['earned'], $t['payments_count'], $t['paid'], $t['payable']);
				break;
			case 'gst':
				$rows[] = array('Section', 'Documents', 'Taxable value', 'CGST', 'SGST', 'IGST', 'Total tax');
				$o = $d['output']; $i = $d['input']; $n = $d['net'];
				$rows[] = array('Output tax (sales invoices)', $o['cnt'], $o['taxable'], $o['cgst'], $o['sgst'], $o['igst'], $o['tax']);
				$rows[] = array('Input tax (expenses)', $i['cnt'], $i['taxable'], $i['cgst'], $i['sgst'], $i['igst'], $i['tax']);
				$rows[] = array('Net (output - input)', '', '', $n['cgst'], $n['sgst'], $n['igst'], $n['tax']);
				$rows[] = array();
				$rows[] = array('Output by rate', 'Rate %', 'Taxable value', 'Tax', 'Intra-state tax', 'IGST');
				foreach ($d['output_rows'] as $x) $rows[] = array('', $x['rate'], round($x['taxable'], 2), round($x['tax'], 2), round($x['intra'], 2), round($x['igst'], 2));
				break;
			case 'quotations':
				$rows[] = array('Status', 'Count', 'Value', 'Converted to invoice');
				foreach ($d['rows'] as $x) $rows[] = array($x['status'], $x['cnt'], $x['value'], $x['converted']);
				$rows[] = array('TOTAL', $d['total'], $d['total_value'], $d['converted']);
				$rows[] = array('Win rate % (accepted / decided)', $d['win_rate']);
				$rows[] = array('Conversion % (invoiced / issued)', $d['conversion_rate']);
				break;
		}
		$name = $r.'_'.$f['from'].'_to_'.$f['to'].'.csv';
		$fh = fopen('php://temp', 'w+');
		fwrite($fh, "\xEF\xBB\xBF");
		fputcsv($fh, array($this->reports[$r][0], 'From '.$f['from'].' to '.$f['to'], 'Amounts in INR'));
		foreach ($rows as $row)
		{
			fputcsv($fh, array_map(array($this, 'csv_cell'), $row));
		}
		rewind($fh);
		$csv = stream_get_contents($fh);
		fclose($fh);
		$this->output->set_content_type('text/csv', 'utf-8')
			->set_header('Content-Disposition: attachment; filename="'.$name.'"')
			->set_header('Cache-Control: private, no-store')
			->set_output($csv);
	}

	/** Neutralise spreadsheet formula injection in text cells. */
	public function csv_cell($v)
	{
		if ($v === NULL) return '';
		if (is_int($v) OR is_float($v)) return $v;
		$v = (string) $v;
		if ($v !== '' && ! is_numeric($v) && in_array($v[0], array('=', '+', '-', '@', "\t", "\r"), TRUE))
		{
			return "'".$v;
		}
		return $v;
	}
}
