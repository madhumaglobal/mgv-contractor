<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Labour_advance_model extends MY_Model
{
	protected $table = 'labour_advances';

	public function for_labourer($labourer_id)
	{
		return $this->db->select('a.*, s.name AS site_name, c.name AS client_name,
			acc.type AS account_type, acc.label AS account_label, acc.bank_name, acc.account_number, acc.upi_id, acc.ifsc')
			->from('labour_advances a')
			->join('sites s', 's.id = a.site_id')
			->join('clients c', 'c.id = s.client_id')
			->join('labour_accounts acc', 'acc.id = a.account_id', 'left')
			->where('a.labourer_id', (int) $labourer_id)
			->where('a.deleted_at IS NULL', NULL, FALSE)
			->order_by('a.advance_date', 'DESC')->order_by('a.id', 'DESC')
			->get()->result_array();
	}

	public function for_site($site_id)
	{
		return $this->db->select('a.*, l.name AS labourer_name, l.mobile,
			acc.type AS account_type, acc.label AS account_label, acc.upi_id, acc.account_number, acc.bank_name')
			->from('labour_advances a')
			->join('labourers l', 'l.id = a.labourer_id')
			->join('labour_accounts acc', 'acc.id = a.account_id', 'left')
			->where('a.site_id', (int) $site_id)
			->where('a.deleted_at IS NULL', NULL, FALSE)
			->order_by('a.advance_date', 'DESC')->order_by('a.id', 'DESC')
			->get()->result_array();
	}

	public function site_total($site_id)
	{
		return round((float) $this->db->select('COALESCE(SUM(amount),0) AS t', FALSE)
			->where('site_id', (int) $site_id)->where('deleted_at IS NULL', NULL, FALSE)
			->get('labour_advances')->row()->t, 2);
	}
}
