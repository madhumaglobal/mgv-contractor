<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Activity_model extends CI_Model
{
	public function log($action, $type, $id, $description)
	{
		$u = $this->session->userdata('user');
		$this->db->insert('activity_log', array(
			'user_id' => is_array($u) ? (int) $u['id'] : NULL,
			'action' => substr((string) $action, 0, 30),
			'entity_type' => $type,
			'entity_id' => $id ? (int) $id : NULL,
			'description' => mb_substr((string) $description, 0, 255),
			'created_at' => date('Y-m-d H:i:s'),
		));
	}

	public function recent($limit = 10, $include_logins = FALSE)
	{
		if ( ! $include_logins)
		{
			$this->db->where('a.action !=', 'login');
		}
		return $this->db->select('a.*, u.name AS user_name')->from('activity_log a')
			->join('users u', 'u.id = a.user_id', 'left')
			->order_by('a.id', 'DESC')->limit((int) $limit)->get()->result_array();
	}
}
