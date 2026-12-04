<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Site_type_model extends MY_Model
{
	protected $table = 'site_types';

	public function all_with_usage()
	{
		return $this->db->select('t.*, COUNT(s.id) AS site_count', FALSE)
			->from('site_types t')
			->join('sites s', 's.site_type = t.code AND s.deleted_at IS NULL', 'left')
			->where('t.deleted_at IS NULL', NULL, FALSE)
			->group_by('t.id')
			->order_by('t.sort_order', 'ASC')
			->order_by('t.name', 'ASC')
			->get()->result_array();
	}

	/** Active types as code => name (for selects). */
	public function map($active_only = TRUE)
	{
		$this->scope();
		if ($active_only)
		{
			$this->db->where('is_active', 1);
		}
		$rows = $this->db->order_by('sort_order', 'ASC')->order_by('name', 'ASC')->get('site_types')->result_array();
		$out = array();
		foreach ($rows as $r)
		{
			$out[$r['code']] = $r['name'];
		}
		return $out;
	}

	public function find_by_code($code)
	{
		$this->scope();
		return $this->db->where('code', (string) $code)->get('site_types')->row_array();
	}

	public function name_taken($name, $except = 0)
	{
		return $this->db->where('name', trim($name))->where('id !=', (int) $except)
			->where('deleted_at IS NULL', NULL, FALSE)->count_all_results('site_types') > 0;
	}

	public function code_taken($code, $except = 0)
	{
		return $this->db->where('code', trim($code))->where('id !=', (int) $except)
			->where('deleted_at IS NULL', NULL, FALSE)->count_all_results('site_types') > 0;
	}

	public function make_code($name, $except = 0)
	{
		$base = strtolower(trim((string) $name));
		$base = preg_replace('/[^a-z0-9]+/', '_', $base);
		$base = trim($base, '_');
		if ($base === '')
		{
			$base = 'type';
		}
		$base = substr($base, 0, 36);
		$code = $base;
		$n = 2;
		while ($this->code_taken($code, $except))
		{
			$suffix = '_'.$n;
			$code = substr($base, 0, 40 - strlen($suffix)).$suffix;
			$n++;
		}
		return $code;
	}

	public function usage_count($code)
	{
		return (int) $this->db->where('site_type', (string) $code)
			->where('deleted_at IS NULL', NULL, FALSE)->count_all_results('sites');
	}
}
