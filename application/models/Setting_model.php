<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Setting_model extends CI_Model
{
	private $cache = NULL;

	public function all()
	{
		if ($this->cache === NULL)
		{
			$this->cache = array();
			if ($this->db->table_exists('settings'))
			{
				foreach ($this->db->get('settings')->result_array() as $r)
				{
					$this->cache[$r['name']] = $r['value'];
				}
			}
		}
		return $this->cache;
	}

	public function get($name, $default = '')
	{
		$all = $this->all();
		return (isset($all[$name]) && $all[$name] !== '') ? $all[$name] : $default;
	}

	public function set_many(array $values)
	{
		foreach ($values as $k => $v)
		{
			$exists = $this->db->where('name', $k)->count_all_results('settings') > 0;
			if ($exists)
			{
				$this->db->where('name', $k)->update('settings', array('value' => $v));
			}
			else
			{
				$this->db->insert('settings', array('name' => $k, 'value' => $v));
			}
		}
		$this->cache = NULL;
	}
}
