<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model('User_model');
	}

	public function login()
	{
		if (is_array($this->session->userdata('user')))
		{
			redirect('dashboard');
		}
		$data = array('page_title' => 'Sign in', 'error' => NULL);
		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email|max_length[191]');
			$this->form_validation->set_rules('password', 'Password', 'required|max_length[200]');
			if ($this->form_validation->run())
			{
				$email = strtolower($this->input->post('email', TRUE));
				$ip = $this->input->ip_address();
				if ($this->User_model->too_many_attempts($ip, $email))
				{
					$data['error'] = 'Too many failed attempts. Please wait 15 minutes and try again.';
				}
				else
				{
					$user = $this->User_model->by_email($email);
					$password = (string) $this->input->post('password');
					if ($user && (int) $user['is_active'] === 1 && password_verify($password, $user['password_hash']))
					{
						if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT))
						{
							$this->User_model->update($user['id'], array('password_hash' => password_hash($password, PASSWORD_DEFAULT)));
						}
						$this->User_model->clear_failures($email);
						$this->session->sess_regenerate(TRUE);
						$this->session->set_userdata(array(
							'user' => array('id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']),
							'fp' => hash('sha256', (string) $this->input->user_agent().'|'.config_item('encryption_key')),
							'last_seen' => time(),
						));
						$this->db->where('id', $user['id'])->update('users', array('last_login_at' => date('Y-m-d H:i:s')));
						$this->Activity_model->log('login', 'user', $user['id'], $user['name'].' signed in');
						// Only local app paths; never "//host" or "/\host" (CI-005).
						redirect(Billing_rules::safe_next($this->input->get('next')));
					}
					$this->User_model->record_failure($ip, $email);
					$data['error'] = 'Email or password is incorrect.';
				}
			}
		}
		$this->load->view('auth/login', $data);
	}

	public function logout()
	{
		$this->require_post();
		$this->session->sess_destroy();
		redirect('login');
	}
}
