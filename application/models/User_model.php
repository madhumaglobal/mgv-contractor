<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends MY_Model
{
	protected $table = 'users';

	public function by_email($email)
	{
		return $this->scope()->where('email', strtolower(trim((string) $email)))->get('users')->row_array();
	}

	public function all_users()
	{
		return $this->scope()->select('id, name, email, role, is_active, last_login_at, created_at')
			->order_by('name')->get('users')->result_array();
	}

	public function email_taken($email, $except_id = 0)
	{
		return $this->db->where('email', strtolower(trim($email)))->where('id !=', (int) $except_id)
			->count_all_results('users') > 0;
	}

	public function too_many_attempts($ip, $email)
	{
		$since = date('Y-m-d H:i:s', time() - 900);
		$by_ip = $this->db->where('ip_address', $ip)->where('attempted_at >=', $since)->count_all_results('login_attempts');
		$by_email = $this->db->where('email', $email)->where('attempted_at >=', $since)->count_all_results('login_attempts');
		return $by_ip >= 20 OR $by_email >= 5;
	}

	public function record_failure($ip, $email)
	{
		$this->db->insert('login_attempts', array('ip_address' => $ip, 'email' => mb_substr($email, 0, 191), 'attempted_at' => $this->now()));
	}

	public function clear_failures($email)
	{
		$this->db->where('email', $email)->delete('login_attempts');
	}
}
