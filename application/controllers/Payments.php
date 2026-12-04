<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Read-only list of all payments across sites (record them on an invoice). */
class Payments extends Auth_Controller
{
	public function index()
	{
		$this->load->model(array('Client_model', 'Site_model'));
		$f = array(
			'client_id' => (int) $this->input->get('client_id'),
			'site_id' => (int) $this->input->get('site_id'),
			'mode' => array_key_exists((string) $this->input->get('mode'), payment_modes()) ? (string) $this->input->get('mode') : '',
			'from' => valid_ymd($this->input->get('from'), date('Y-m-01', strtotime('-5 months'))),
			'to' => valid_ymd($this->input->get('to'), date('Y-m-d')),
		);
		$this->db->select('p.*, i.number AS invoice_number, s.name AS site_name, c.name AS client_name')->from('payments p')
			->join('invoices i', 'i.id = p.invoice_id')->join('sites s', 's.id = i.site_id')->join('clients c', 'c.id = i.client_id')
			->where('p.deleted_at IS NULL', NULL, FALSE)->where('i.deleted_at IS NULL', NULL, FALSE)
			->where('p.payment_date >=', $f['from'])->where('p.payment_date <=', $f['to']);
		if ($f['client_id']) $this->db->where('i.client_id', $f['client_id']);
		if ($f['site_id']) $this->db->where('i.site_id', $f['site_id']);
		if ($f['mode']) $this->db->where('p.mode', $f['mode']);
		$rows = $this->db->order_by('p.payment_date', 'DESC')->order_by('p.id', 'DESC')->limit(500)->get()->result_array();
		$this->render('payments/index', array('page_title' => 'Payments', 'rows' => $rows, 'f' => $f,
			'clients' => $this->Client_model->options(), 'sites' => $this->Site_model->options()));
	}
}
