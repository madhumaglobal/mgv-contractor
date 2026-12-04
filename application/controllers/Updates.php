<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Updates extends Auth_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_admin();
		$this->load->library(array('update_check', 'release_updater'));
	}

	public function index()
	{
		$update = $this->update_check->available();
		$this->render('updates/index', array(
			'page_title' => 'Updates',
			'installed_version' => PRODUCT_VERSION,
			'available_update' => $update,
		));
	}

	public function check()
	{
		$this->require_post();
		$this->update_check->forget();
		$this->update_check->available();
		$this->flash('success', 'Checked for a new release.');
		redirect('updates');
	}

	public function install()
	{
		$this->require_post();
		$update = $this->update_check->available();

		if ($update === NULL)
		{
			$this->flash('danger', 'There is no update to install.');
			redirect('updates');
		}

		try
		{
			$this->release_updater->install($update['version']);
		}
		catch (Update_exception $exception)
		{
			$this->flash('danger', $exception->getMessage());
			redirect('updates');
		}
		catch (Throwable $exception)
		{
			log_message('error', 'Release install failed: '.$exception->getMessage());
			$this->flash('danger', 'The update could not be installed. Nothing was changed.');
			redirect('updates');
		}

		$this->update_check->forget();
		$this->flash('success', PRODUCT_NAME.' '.$update['version'].' is installed. A backup of the previous release was saved first.');
		redirect('updates');
	}
}
