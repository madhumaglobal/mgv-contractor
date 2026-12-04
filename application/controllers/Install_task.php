<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Runs once, from the web installer, after the setup form has been accepted.
 * Not usable as a normal page: MGV_INSTALLING is set only for that request.
 */
class Install_task extends CI_Controller
{
	public function run(...$ignored)
	{
		if (getenv('MGV_INSTALLING') !== '1')
		{
			show_404();
			return;
		}

		try
		{
			$this->load->library('migration');
			if ($this->migration->latest() === FALSE)
			{
				throw new RuntimeException('Database migrations could not be completed.');
			}

			$this->load->library('seeder');
			$this->seeder->install_site(
				(string) getenv('MGV_COMPANY_NAME'),
				(string) getenv('MGV_ADMIN_NAME'),
				(string) getenv('MGV_ADMIN_EMAIL'),
				(string) getenv('MGV_ADMIN_PASSWORD')
			);
			echo 'INSTALL_OK';
		}
		catch (Throwable $e)
		{
			echo 'INSTALL_FAIL:'.$e->getMessage();
		}
	}
}
