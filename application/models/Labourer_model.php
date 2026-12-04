<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Labourer_model extends MY_Model
{
	protected $table = 'labourers';

	private function filters(array $f)
	{
		$this->scope('l');
		if ( ! empty($f['q']))
		{
			$q = $f['q'];
			$this->db->group_start()
				->like('l.name', $q)->or_like('l.mobile', $q)->or_like('l.address', $q)
				->or_like('l.bank_account_number', $q)->group_end();
		}
		if (isset($f['is_active']) && $f['is_active'] !== '' && $f['is_active'] !== NULL)
		{
			$this->db->where('l.is_active', (int) $f['is_active']);
		}
	}

	public function count_filtered(array $f)
	{
		$this->filters($f);
		return $this->db->from('labourers l')->count_all_results();
	}

	public function list_filtered(array $f, $limit, $offset)
	{
		$wages = $this->db->select('labourer_id, COALESCE(SUM(total_amount),0) AS earned', FALSE)
			->from('labour_work')->where('deleted_at IS NULL', NULL, FALSE)
			->group_by('labourer_id')->get_compiled_select();
		$adv = $this->db->select('labourer_id, COALESCE(SUM(amount),0) AS advanced', FALSE)
			->from('labour_advances')->where('deleted_at IS NULL', NULL, FALSE)
			->group_by('labourer_id')->get_compiled_select();

		$this->filters($f);
		return $this->db->select('l.*, COALESCE(w.earned,0) AS earned, COALESCE(a.advanced,0) AS advanced', FALSE)
			->from('labourers l')
			->join('('.$wages.') w', 'w.labourer_id = l.id', 'left', FALSE)
			->join('('.$adv.') a', 'a.labourer_id = l.id', 'left', FALSE)
			->order_by('l.name', 'ASC')->limit((int) $limit, (int) $offset)->get()->result_array();
	}

	public function options($active_only = TRUE)
	{
		$this->scope();
		if ($active_only)
		{
			$this->db->where('is_active', 1);
		}
		return $this->db->select('id, name, mobile')->order_by('name')->get('labourers')->result_array();
	}

	public function totals($labourer_id)
	{
		$labourer_id = (int) $labourer_id;
		$earned = (float) $this->db->select('COALESCE(SUM(total_amount),0) AS t', FALSE)
			->where('labourer_id', $labourer_id)->where('deleted_at IS NULL', NULL, FALSE)
			->get('labour_work')->row()->t;
		$advanced = (float) $this->db->select('COALESCE(SUM(amount),0) AS t', FALSE)
			->where('labourer_id', $labourer_id)->where('deleted_at IS NULL', NULL, FALSE)
			->get('labour_advances')->row()->t;
		return array(
			'earned' => round($earned, 2),
			'advanced' => round($advanced, 2),
			'payable' => round($earned - $advanced, 2),
		);
	}

	public function has_activity($id)
	{
		$id = (int) $id;
		$w = $this->db->where('labourer_id', $id)->where('deleted_at IS NULL', NULL, FALSE)->count_all_results('labour_work');
		$a = $this->db->where('labourer_id', $id)->where('deleted_at IS NULL', NULL, FALSE)->count_all_results('labour_advances');
		return ($w + $a) > 0;
	}
}
