<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Command line tasks (never reachable over HTTP):
 *   php public/index.php cli migrate
 *   php public/index.php cli seed            (demo data, empty DB only)
 *   php public/index.php cli create_admin EMAIL NAME
 *   php public/index.php cli daily           (cron: overdue + expiry)
 *   php public/index.php cli reset_test_db   (only for *_test databases)
 *   php public/index.php cli migrate_test_db N  (only for *_test databases; tests)
 */
class Cli extends CI_Controller
{
	public function __construct()
	{
		parent::__construct();
		if ( ! is_cli())
		{
			show_404();
		}
	}

	public function migrate()
	{
		$this->load->library('migration');
		if ($this->migration->latest() === FALSE)
		{
			fwrite(STDERR, $this->migration->error_string().PHP_EOL);
			exit(1);
		}
		echo 'Migrated to latest version.'.PHP_EOL;
	}

	/** Drops and recreates all tables. Refuses unless the database name ends in _test. */
	public function reset_test_db()
	{
		if ( ! preg_match('/_test$/', $this->db->database))
		{
			fwrite(STDERR, 'Refusing: reset_test_db only runs on a database whose name ends in _test.'.PHP_EOL);
			exit(1);
		}
		$this->load->library('migration');
		$this->migration->version(0);
		$this->migration->latest();
		echo 'Test database reset.'.PHP_EOL;
	}

	/** Moves a *_test database to schema version N (used by tests/migration.php). */
	public function migrate_test_db($version = '')
	{
		if ( ! preg_match('/_test$/', $this->db->database) OR ! ctype_digit((string) $version))
		{
			fwrite(STDERR, 'Refusing: needs a *_test database and a numeric version.'.PHP_EOL);
			exit(1);
		}
		$this->load->library('migration');
		if ($this->migration->version((int) $version) === FALSE)
		{
			fwrite(STDERR, $this->migration->error_string().PHP_EOL);
			exit(1);
		}
		echo 'Test database at version '.(int) $version.'.'.PHP_EOL;
	}

	public function seed($with_demo = 'demo')
	{
		$this->load->library('seeder');
		$pw = $this->seeder->run($with_demo === 'demo');
		if ($pw !== NULL)
		{
			echo "ADMIN_PASSWORD=$pw".PHP_EOL;
		}
		echo 'Seed complete.'.PHP_EOL;
	}

	public function create_admin($email = '', $name = 'Administrator')
	{
		$this->load->model('User_model');
		$email = strtolower(trim($email));
		if ( ! filter_var($email, FILTER_VALIDATE_EMAIL))
		{
			fwrite(STDERR, "Usage: php public/index.php cli create_admin you@example.com \"Your Name\"".PHP_EOL);
			exit(1);
		}
		if ($this->User_model->email_taken($email))
		{
			fwrite(STDERR, 'That email already exists.'.PHP_EOL);
			exit(1);
		}
		$pw = bin2hex(random_bytes(9));
		$this->User_model->insert(array('name' => urldecode($name), 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1));
		echo "Created admin $email with password: $pw".PHP_EOL.'Change it after first login.'.PHP_EOL;
	}

	/**
	 * Sets a new random password for an existing user (e.g. a forgotten admin password) and clears failed-login lockouts.
	 * Pass the email URL-encoded, since CLI arguments can't contain "@":
	 *   php public/index.php cli reset_password admin%40example.com
	 */
	public function reset_password($email = '')
	{
		$this->load->model('User_model');
		$email = strtolower(trim(urldecode($email)));
		$user = $email !== '' ? $this->User_model->by_email($email) : NULL;
		if ( ! $user)
		{
			fwrite(STDERR, "Usage: php public/index.php cli reset_password admin%40example.com (no such user)".PHP_EOL);
			exit(1);
		}
		$pw = bin2hex(random_bytes(9));
		$this->User_model->update($user['id'], array('password_hash' => password_hash($pw, PASSWORD_DEFAULT)));
		$this->User_model->clear_failures($email);
		echo "Password reset for $email. New password: $pw".PHP_EOL.'Change it after signing in.'.PHP_EOL;
	}

	public function daily()
	{
		$this->load->model('Quotation_model');
		$o = $this->Invoice_model->mark_overdue();
		$x = $this->Quotation_model->expire_old();
		echo date('c')." overdue-checked=$o quotations-expired=$x".PHP_EOL;
	}
}
