<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[AllowDynamicProperties]
class MY_Model extends CI_Model
{
	protected $table = '';
	protected $soft_delete = TRUE;

	protected function now()
	{
		return date('Y-m-d H:i:s');
	}

	protected function scope($alias = NULL)
	{
		if ($this->soft_delete)
		{
			$this->db->where(($alias ?: $this->table).'.deleted_at IS NULL', NULL, FALSE);
		}
		return $this->db;
	}

	public function find($id)
	{
		$this->scope();
		return $this->db->where($this->table.'.id', (int) $id)->get($this->table)->row_array();
	}

	public function insert(array $data)
	{
		$data['created_at'] = $data['updated_at'] = $this->now();
		$this->db->insert($this->table, $data);
		return (int) $this->db->insert_id();
	}

	public function update($id, array $data)
	{
		$data['updated_at'] = $this->now();
		return $this->db->where('id', (int) $id)->update($this->table, $data);
	}

	public function soft_delete($id)
	{
		return $this->db->where('id', (int) $id)->update($this->table, array('deleted_at' => $this->now()));
	}
}
