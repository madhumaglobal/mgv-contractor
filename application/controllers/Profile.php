<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Signed-in user: edit own name, email and password. */
class Profile extends Auth_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model('User_model');
	}

	public function index()
	{
		$id = (int) current_user('id');
		$u = $this->User_model->find($id) OR show_404();
		$rules = array(
			array('field' => 'name', 'label' => 'Name', 'rules' => 'trim|required|max_length[120]'),
			array('field' => 'email', 'label' => 'Email', 'rules' => 'trim|required|valid_email|max_length[191]|callback__unique_email'),
			array('field' => 'password', 'label' => 'New password', 'rules' => 'min_length[10]|max_length[200]'),
			array('field' => 'password_confirm', 'label' => 'Confirm password', 'rules' => 'matches[password]'),
		);
		if ($this->input->method() === 'post' && $this->validate($rules))
		{
			$data = array(
				'name' => (string) $this->input->post('name'),
				'email' => strtolower((string) $this->input->post('email')),
			);
			if ((string) $this->input->post('password') !== '')
			{
				$data['password_hash'] = password_hash((string) $this->input->post('password'), PASSWORD_DEFAULT);
			}
			$this->User_model->update($id, $data);
			$this->session->set_userdata('user', array(
				'id' => $id,
				'name' => $data['name'],
				'email' => $data['email'],
				'role' => current_user('role'),
			));
			$this->log_activity('update', 'user', $id, 'Updated own profile');
			$this->flash('success', 'Profile saved.');
			redirect('profile');
		}
		$this->render('profile/index', array(
			'page_title' => 'My profile',
			'u' => $u,
		));
	}

	public function _unique_email($email)
	{
		if ($this->User_model->email_taken($email, (int) current_user('id')))
		{
			$this->form_validation->set_message('_unique_email', 'That email is already used.');
			return FALSE;
		}
		return TRUE;
	}
}
