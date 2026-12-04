<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Payment_model extends MY_Model
{
	protected $table = 'payments';

	public function for_invoice($invoice_id)
	{
		return $this->db->select('p.*, u.name AS user_name')->from('payments p')->join('users u', 'u.id = p.created_by', 'left')
			->where('p.invoice_id', (int) $invoice_id)->where('p.deleted_at IS NULL', NULL, FALSE)
			->order_by('p.payment_date')->order_by('p.id')->get()->result_array();
	}

	public function for_site($site_id)
	{
		return $this->db->select('p.*, i.number AS invoice_number')->from('payments p')->join('invoices i', 'i.id = p.invoice_id')
			->where('i.site_id', (int) $site_id)->where('p.deleted_at IS NULL', NULL, FALSE)
			->where('i.deleted_at IS NULL', NULL, FALSE)
			->order_by('p.payment_date', 'DESC')->get()->result_array();
	}
}
