<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Client_model extends MY_Model
{
	protected $table = 'clients';

	private function filters(array $f)
	{
		$this->scope('c');
		if ( ! empty($f['q']))
		{
			$q = $f['q'];
			$this->db->group_start()
				->like('c.name', $q)->or_like('c.company', $q)->or_like('c.email', $q)
				->or_like('c.phone', $q)->or_like('c.gstin', $q)->or_like('c.city', $q)
				->group_end();
		}
		if ( ! empty($f['status']) && in_array($f['status'], array('active', 'inactive'), TRUE))
		{
			$this->db->where('c.status', $f['status']);
		}
		if ( ! empty($f['state']))
		{
			$this->db->where('c.state_code', $f['state']);
		}
	}

	public function count_filtered(array $f)
	{
		$this->filters($f);
		return $this->db->from('clients c')->count_all_results();
	}

	public function list_filtered(array $f, $limit, $offset)
	{
		$issued = Invoice_model::ISSUED;
		$inv = $this->db->select('client_id, SUM(total) AS invoiced, SUM(balance_due) AS outstanding', FALSE)
			->from('invoices')->where('deleted_at IS NULL', NULL, FALSE)->where_in('status', $issued)
			->group_by('client_id')->get_compiled_select();
		$sites = $this->db->select('client_id, COUNT(*) AS site_count', FALSE)->from('sites')
			->where('deleted_at IS NULL', NULL, FALSE)->group_by('client_id')->get_compiled_select();

		$this->filters($f);
		return $this->db->select('c.*, COALESCE(i.invoiced,0) AS invoiced, COALESCE(i.outstanding,0) AS outstanding, COALESCE(s.site_count,0) AS site_count', FALSE)
			->from('clients c')
			->join('('.$inv.') i', 'i.client_id = c.id', 'left', FALSE)
			->join('('.$sites.') s', 's.client_id = c.id', 'left', FALSE)
			->order_by('c.name', 'ASC')->limit((int) $limit, (int) $offset)->get()->result_array();
	}

	public function options()
	{
		return $this->scope()->select('id, name, company')->order_by('name')->get('clients')->result_array();
	}

	public function totals($client_id)
	{
		$client_id = (int) $client_id;
		$r = $this->db->select('COALESCE(SUM(total),0) AS invoiced, COALESCE(SUM(amount_paid),0) AS received, COALESCE(SUM(balance_due),0) AS outstanding', FALSE)
			->where('client_id', $client_id)->where('deleted_at IS NULL', NULL, FALSE)
			->where_in('status', Invoice_model::ISSUED)->get('invoices')->row_array();
		$r['quoted'] = (float) $this->db->select('COALESCE(SUM(total),0) AS t', FALSE)->where('client_id', $client_id)
			->where('deleted_at IS NULL', NULL, FALSE)->where_in('status', array('sent', 'accepted'))
			->get('quotations')->row()->t;
		$r['expenses'] = (float) $this->db->select('COALESCE(SUM(e.total),0) AS t', FALSE)->from('expenses e')
			->join('sites s', 's.id = e.site_id')->where('s.client_id', $client_id)
			->where('e.deleted_at IS NULL', NULL, FALSE)->get()->row()->t;
		$r['profit'] = round($r['received'] - $r['expenses'], 2);
		return $r;
	}

	public function has_sites($id)
	{
		return $this->db->where('client_id', (int) $id)->where('deleted_at IS NULL', NULL, FALSE)->count_all_results('sites') > 0;
	}
}
