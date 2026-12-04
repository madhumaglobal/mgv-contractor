<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Expense_model extends MY_Model
{
	protected $table = 'expenses';

	public function find_full($id)
	{
		return $this->db->select('e.*, s.name AS site_name, s.client_id, c.name AS client_name, cat.name AS category_name, u.name AS user_name')
			->from('expenses e')->join('sites s', 's.id = e.site_id')->join('clients c', 'c.id = s.client_id')
			->join('expense_categories cat', 'cat.id = e.category_id')->join('users u', 'u.id = e.created_by', 'left')
			->where('e.id', (int) $id)->where('e.deleted_at IS NULL', NULL, FALSE)->get()->row_array();
	}

	private function filters(array $f)
	{
		$this->db->from('expenses e')->join('sites s', 's.id = e.site_id')->join('clients c', 'c.id = s.client_id')
			->join('expense_categories cat', 'cat.id = e.category_id')->where('e.deleted_at IS NULL', NULL, FALSE);
		if ( ! empty($f['site_id'])) $this->db->where('e.site_id', (int) $f['site_id']);
		if ( ! empty($f['client_id'])) $this->db->where('s.client_id', (int) $f['client_id']);
		if ( ! empty($f['category_id'])) $this->db->where('e.category_id', (int) $f['category_id']);
		if ( ! empty($f['from'])) $this->db->where('e.expense_date >=', $f['from']);
		if ( ! empty($f['to'])) $this->db->where('e.expense_date <=', $f['to']);
		if ( ! empty($f['q']))
		{
			$this->db->group_start()->like('e.vendor', $f['q'])->or_like('e.notes', $f['q'])->or_like('e.reference', $f['q'])->group_end();
		}
	}

	public function count_filtered(array $f)
	{
		$this->filters($f);
		return $this->db->count_all_results();
	}

	public function sum_filtered(array $f)
	{
		$this->filters($f);
		return round((float) $this->db->select('COALESCE(SUM(e.total),0) AS t', FALSE)->get()->row()->t, 2);
	}

	public function list_filtered(array $f, $limit = 25, $offset = 0)
	{
		$this->filters($f);
		return $this->db->select('e.*, s.name AS site_name, c.name AS client_name, cat.name AS category_name')
			->order_by('e.expense_date', 'DESC')->order_by('e.id', 'DESC')->limit((int) $limit, (int) $offset)->get()->result_array();
	}

	public function for_site($site_id)
	{
		return $this->list_filtered(array('site_id' => $site_id), 500);
	}

	public static function compute($amount, $gst_rate)
	{
		$amount = round((float) $amount, 2);
		$gst = round($amount * (float) $gst_rate / 100, 2);
		return array('amount' => $amount, 'gst_rate' => round((float) $gst_rate, 2), 'gst_amount' => $gst, 'total' => round($amount + $gst, 2));
	}
}
