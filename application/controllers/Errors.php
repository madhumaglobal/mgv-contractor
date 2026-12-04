<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Errors extends MY_Controller
{
	public function not_found()
	{
		$this->output->set_status_header(404);
		if (is_array($this->session->userdata('user')))
		{
			$this->render('errors/not_found', array('page_title' => 'Not found'));
		}
		else
		{
			$this->load->view('errors/not_found_plain');
		}
	}
}
