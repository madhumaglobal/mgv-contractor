<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[AllowDynamicProperties]
class MY_Controller extends CI_Controller
{
	protected $data = array();

	public function __construct()
	{
		parent::__construct();
		$this->data['page_title'] = '';
	}

	protected function flash($type, $message)
	{
		$this->session->set_flashdata('flash', array('type' => $type, 'message' => $message));
	}

	protected function render($view, array $data = array(), $layout = 'layouts/app')
	{
		$data = array_merge($this->data, $data);
		$data['content_view'] = $view;
		$this->load->view($layout, $data);
	}

	protected function require_post()
	{
		if ($this->input->method() !== 'post')
		{
			show_error('Method not allowed', 405);
		}
	}
}

/**
 * Base for every signed-in screen.
 */
#[AllowDynamicProperties]
class Auth_Controller extends MY_Controller
{
	const IDLE_TIMEOUT = 3600;

	public function __construct()
	{
		parent::__construct();
		$user = $this->session->userdata('user');
		$fp = $this->session->userdata('fp');
		$last = (int) $this->session->userdata('last_seen');

		$valid = is_array($user)
			&& hash_equals((string) $fp, $this->fingerprint())
			&& (time() - $last) < self::IDLE_TIMEOUT;

		if ($valid)
		{
			// Re-check the account is still active.
			$row = $this->db->select('id, name, email, role, is_active')->where('id', (int) $user['id'])
				->where('deleted_at IS NULL', NULL, FALSE)->get('users')->row_array();
			$valid = $row && (int) $row['is_active'] === 1;
			if ($valid)
			{
				unset($row['is_active']);
				$this->session->set_userdata(array('user' => $row, 'last_seen' => time()));
			}
		}

		if ( ! $valid)
		{
			if (is_array($user))
			{
				$this->session->sess_destroy();
			}
			if ($this->input->is_ajax_request())
			{
				$this->output->set_status_header(401)->set_output('Session expired');
				$this->output->_display();
				exit;
			}
			redirect(uri_string() === '' ? 'login' : 'login?next='.rawurlencode(uri_string()));
		}
	}

	public function fingerprint()
	{
		return hash('sha256', (string) $this->input->user_agent().'|'.config_item('encryption_key'));
	}

	protected function require_admin()
	{
		if ( ! is_admin())
		{
			show_error('Only administrators can do this.', 403, 'Not allowed');
		}
	}

	protected function log_activity($action, $type, $id, $description)
	{
		$this->Activity_model->log($action, $type, $id, $description);
	}

	/** Run form validation with rules array; returns bool. */
	protected function validate(array $rules)
	{
		$this->form_validation->reset_validation();
		$this->form_validation->set_rules($rules);
		return $this->form_validation->run() === TRUE;
	}
}
