<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Category_model extends MY_Model
{
	protected $table = 'expense_categories';

	public function all_with_usage()
	{
		return $this->db->select('c.*, COUNT(e.id) AS expense_count, COALESCE(SUM(e.total),0) AS expense_total', FALSE)
			->from('expense_categories c')
			->join('expenses e', 'e.category_id = c.id AND e.deleted_at IS NULL', 'left')
			->where('c.deleted_at IS NULL', NULL, FALSE)->group_by('c.id')->order_by('c.name')->get()->result_array();
	}

	public function options()
	{
		return $this->scope()->where('is_active', 1)->order_by('name')->get('expense_categories')->result_array();
	}

	public function name_taken($name, $except = 0)
	{
		return $this->db->where('name', trim($name))->where('id !=', (int) $except)->where('deleted_at IS NULL', NULL, FALSE)
			->count_all_results('expense_categories') > 0;
	}
}
