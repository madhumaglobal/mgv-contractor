<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Site_model extends MY_Model
{
	protected $table = 'sites';
	public static $statuses = array('planned', 'active', 'on_hold', 'completed', 'cancelled');

	public function find_full($id)
	{
		return $this->db->select('s.*, c.name AS client_name, c.company AS client_company, c.state_code AS client_state, c.gstin AS client_gstin')
			->from('sites s')->join('clients c', 'c.id = s.client_id')
			->where('s.id', (int) $id)->where('s.deleted_at IS NULL', NULL, FALSE)->get()->row_array();
	}

	private function filters(array $f)
	{
		$this->db->from('sites s')->join('clients c', 'c.id = s.client_id')
			->where('s.deleted_at IS NULL', NULL, FALSE)->where('c.deleted_at IS NULL', NULL, FALSE);
		if ( ! empty($f['client_id']))
		{
			$this->db->where('s.client_id', (int) $f['client_id']);
		}
		if ( ! empty($f['status']) && in_array($f['status'], self::$statuses, TRUE))
		{
			$this->db->where('s.status', $f['status']);
		}
		if ( ! empty($f['q']))
		{
			$this->db->group_start()->like('s.name', $f['q'])->or_like('s.domain', $f['q'])
				->or_like('s.address', $f['q'])->or_like('c.name', $f['q'])->group_end();
		}
	}

	public function count_filtered(array $f)
	{
		$this->filters($f);
		return $this->db->count_all_results();
	}

	public function list_filtered(array $f, $limit = 500, $offset = 0)
	{
		$this->filters($f);
		return $this->db->select('s.*, c.name AS client_name')->order_by('c.name')->order_by('s.name')
			->limit((int) $limit, (int) $offset)->get()->result_array();
	}

	public function for_client($client_id)
	{
		$rows = $this->list_filtered(array('client_id' => $client_id));
		foreach ($rows as &$r)
		{
			$r['summary'] = $this->summary($r['id']);
		}
		return $rows;
	}

	/** Options for selects: id, label (Client — Site). */
	public function options($client_id = NULL)
	{
		$this->db->select('s.id, s.name, s.client_id, c.name AS client_name')->from('sites s')
			->join('clients c', 'c.id = s.client_id')
			->where('s.deleted_at IS NULL', NULL, FALSE)->where('c.deleted_at IS NULL', NULL, FALSE);
		if ($client_id)
		{
			$this->db->where('s.client_id', (int) $client_id);
		}
		return $this->db->order_by('c.name')->order_by('s.name')->get()->result_array();
	}

	public function summary($site_id)
	{
		$site_id = (int) $site_id;
		$q = $this->db->select('COALESCE(SUM(total),0) AS t', FALSE)->where('site_id', $site_id)
			->where('deleted_at IS NULL', NULL, FALSE)->where_in('status', array('sent', 'accepted'))
			->get('quotations')->row()->t;
		$i = $this->db->select('COALESCE(SUM(total),0) AS invoiced, COALESCE(SUM(balance_due),0) AS outstanding', FALSE)
			->where('site_id', $site_id)->where('deleted_at IS NULL', NULL, FALSE)
			->where_in('status', Invoice_model::ISSUED)->get('invoices')->row_array();
		$p = $this->db->select('COALESCE(SUM(p.amount),0) AS t', FALSE)->from('payments p')
			->join('invoices i', 'i.id = p.invoice_id')->where('i.site_id', $site_id)
			->where('p.deleted_at IS NULL', NULL, FALSE)->where('i.deleted_at IS NULL', NULL, FALSE)
			->where('i.status !=', 'cancelled')->get()->row()->t;
		$e = $this->db->select('COALESCE(SUM(total),0) AS t', FALSE)->where('site_id', $site_id)
			->where('deleted_at IS NULL', NULL, FALSE)->get('expenses')->row()->t;
		return array(
			'quoted' => round((float) $q, 2),
			'invoiced' => round((float) $i['invoiced'], 2),
			'received' => round((float) $p, 2),
			'outstanding' => round((float) $i['outstanding'], 2),
			'expenses' => round((float) $e, 2),
			'profit' => round((float) $p - (float) $e, 2),
		);
	}

	/** What blocks moving this site to another client (CI-001). */
	public function move_counts($id)
	{
		$id = (int) $id;
		return array(
			'issued_quotations' => $this->db->where('site_id', $id)->where('deleted_at IS NULL', NULL, FALSE)
				->group_start()->where('status !=', 'draft')->or_where('converted_invoice_id IS NOT NULL', NULL, FALSE)->group_end()
				->count_all_results('quotations'),
			'issued_invoices' => $this->db->where('site_id', $id)->where('deleted_at IS NULL', NULL, FALSE)
				->where('status !=', 'draft')->count_all_results('invoices'),
			'payments' => $this->db->from('payments p')->join('invoices i', 'i.id = p.invoice_id')
				->where('i.site_id', $id)->where('p.deleted_at IS NULL', NULL, FALSE)->count_all_results(),
		);
	}

	public function has_documents($id)
	{
		$id = (int) $id;
		foreach (array('quotations', 'invoices', 'expenses') as $t)
		{
			if ($this->db->where('site_id', $id)->where('deleted_at IS NULL', NULL, FALSE)->count_all_results($t) > 0)
			{
				return TRUE;
			}
		}
		return FALSE;
	}
}
