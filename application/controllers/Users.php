<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Users extends Auth_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_admin();
		$this->load->model('User_model');
	}

	public function index()
	{
		$this->render('users/index', array('page_title' => 'Users', 'rows' => $this->User_model->all_users()));
	}

	public function create()
	{
		$this->form(NULL);
	}

	public function edit($id)
	{
		$u = $this->User_model->find($id) OR show_404();
		$this->form($u);
	}

	private function form($u)
	{
		$id = $u ? (int) $u['id'] : 0;
		$rules = array(
			array('field' => 'name', 'label' => 'Name', 'rules' => 'trim|required|max_length[120]'),
			array('field' => 'email', 'label' => 'Email', 'rules' => 'trim|required|valid_email|max_length[191]|callback__unique_email['.$id.']'),
			array('field' => 'role', 'label' => 'Role', 'rules' => 'required|in_list[admin,staff]'),
			array('field' => 'is_active', 'label' => 'Active', 'rules' => 'required|in_list[0,1]'),
			array('field' => 'password', 'label' => 'Password', 'rules' => ($u ? '' : 'required|').'min_length[10]|max_length[200]'),
			array('field' => 'password_confirm', 'label' => 'Confirm password', 'rules' => 'matches[password]'),
		);
		if ($this->input->method() === 'post' && $this->validate($rules))
		{
			$data = array('name' => $this->input->post('name'), 'email' => strtolower($this->input->post('email')),
				'role' => $this->input->post('role'), 'is_active' => (int) $this->input->post('is_active'));
			if ($u && $id === (int) current_user('id') && ($data['role'] !== 'admin' OR ! $data['is_active']))
			{
				$this->flash('warning', 'You cannot remove your own admin access or deactivate yourself.');
				redirect('users/edit/'.$id);
			}
			if ((string) $this->input->post('password') !== '')
			{
				$data['password_hash'] = password_hash((string) $this->input->post('password'), PASSWORD_DEFAULT);
			}
			if ($u)
			{
				$this->User_model->update($id, $data);
				$this->log_activity('update', 'user', $id, 'Updated user '.$data['email']);
			}
			else
			{
				$id = $this->User_model->insert($data);
				$this->log_activity('create', 'user', $id, 'Added user '.$data['email']);
			}
			$this->flash('success', 'User saved.');
			redirect('users');
		}
		$this->render('users/form', array('page_title' => $u ? 'Edit user' : 'New user', 'u' => $u ?: array('role' => 'staff', 'is_active' => 1)));
	}

	public function _unique_email($email, $id)
	{
		if ($this->User_model->email_taken($email, (int) $id))
		{
			$this->form_validation->set_message('_unique_email', 'That email is already used.');
			return FALSE;
		}
		return TRUE;
	}
}
