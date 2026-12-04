<?php

/**
 * First-run installer for MGV Contractor.
 *
 * Loaded before CodeIgniter boots. A fresh copy has no `.env` file, so the
 * first visit shows this setup wizard. After it finishes, `.env` and
 * writable/installed.lock exist and the normal application handles requests.
 */
final class MGVInstaller
{
	private const MIN_PHP = '8.1.0';

	/** @var list<string> */
	private const EXTENSIONS = array('mysqli', 'mbstring', 'json', 'curl', 'openssl', 'fileinfo', 'zip');

	public static function needsInstall($root)
	{
		$root = rtrim($root, DIRECTORY_SEPARATOR);

		if (is_file($root.DIRECTORY_SEPARATOR.'writable'.DIRECTORY_SEPARATOR.'installed.lock'))
		{
			return FALSE;
		}

		return ! is_file($root.DIRECTORY_SEPARATOR.'.env');
	}

	public static function serve($root)
	{
		$root = rtrim($root, DIRECTORY_SEPARATOR);

		if (session_status() !== PHP_SESSION_ACTIVE)
		{
			session_name('mgv_install');
			session_start();
		}

		$requirements = self::requirements($root);
		$errors = array();
		$old = array();
		$done = NULL;

		if ((isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET') === 'POST')
		{
			$token = (string) (isset($_POST['install_token']) ? $_POST['install_token'] : '');

			if ($token === '' OR ! hash_equals((string) (isset($_SESSION['install_token']) ? $_SESSION['install_token'] : ''), $token))
			{
				$errors['form'] = 'The setup form expired. Please submit it again.';
			}
			elseif (self::failedRequirements($requirements) !== array())
			{
				$errors['form'] = 'Fix the server requirements below before installing.';
			}
			else
			{
				$old = self::submitted();
				$errors = self::validate($old);

				if ($errors === array())
				{
					try
					{
						$done = self::install($root, $old);
					}
					catch (Throwable $e)
					{
						$errors['form'] = $e->getMessage();
					}
				}
			}
		}

		self::render($requirements, $errors, $old, $done);
	}

	/**
	 * @param array<string, string> $input
	 * @return array{company_name: string, admin_email: string, login_url: string}
	 */
	public static function install($root, array $input)
	{
		$root = rtrim($root, DIRECTORY_SEPARATOR);

		if ( ! self::needsInstall($root))
		{
			throw new RuntimeException('MGV Contractor is already installed.');
		}

		$input = self::normalize($input);
		$errors = self::validate($input);

		if ($errors !== array())
		{
			throw new RuntimeException((string) reset($errors));
		}

		self::assertDatabaseIsEmpty($input);

		$encryption_key = bin2hex(random_bytes(32));
		self::exportInstallEnvironment($input, $encryption_key);

		if (session_status() === PHP_SESSION_ACTIVE)
		{
			session_write_close();
		}

		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_SERVER['REQUEST_URI'] = '/';
		$_SERVER['QUERY_STRING'] = '';

		$buffer = ob_get_level();
		ob_start();

		try
		{
			require __DIR__.DIRECTORY_SEPARATOR.'bootstrap.php';
		}
		catch (Throwable $e)
		{
			while (ob_get_level() > $buffer)
			{
				ob_end_clean();
			}
			self::forgetSecretEnvironment();
			throw new RuntimeException('Setup could not start. '.$e->getMessage());
		}

		$output = '';
		while (ob_get_level() > $buffer)
		{
			$output .= ob_get_clean();
		}

		self::forgetSecretEnvironment();

		if (strpos($output, 'INSTALL_OK') === FALSE)
		{
			$message = 'Setup did not finish.';
			if (preg_match('/INSTALL_FAIL:(.+)/', $output, $match))
			{
				$message = trim($match[1]);
			}
			throw new RuntimeException($message.' If tables were created, empty the database and run setup again.');
		}

		$env = self::renderEnv($input, $encryption_key);

		if (file_put_contents($root.DIRECTORY_SEPARATOR.'.env', $env, LOCK_EX) === FALSE)
		{
			throw new RuntimeException('The database was created, but .env could not be written. Make the site folder writable by PHP and run setup again with an empty database.');
		}

		@chmod($root.DIRECTORY_SEPARATOR.'.env', 0640);

		$lock = $root.DIRECTORY_SEPARATOR.'writable'.DIRECTORY_SEPARATOR.'installed.lock';
		file_put_contents($lock, 'installed_at='.gmdate('c')."\n", LOCK_EX);

		$login = rtrim($input['site_url'], '/').'/';
		if ($input['index_page'] !== '')
		{
			$login .= $input['index_page'].'/';
		}
		$login .= 'login';

		return array(
			'company_name' => $input['company_name'],
			'admin_email' => $input['admin_email'],
			'login_url' => $login,
		);
	}

	/**
	 * @return list<array{label: string, ok: bool, detail: string}>
	 */
	public static function requirements($root)
	{
		$root = rtrim($root, DIRECTORY_SEPARATOR);
		$items = array(array(
			'label' => 'PHP '.self::MIN_PHP.' or newer',
			'ok' => version_compare(PHP_VERSION, self::MIN_PHP, '>='),
			'detail' => 'Current version: '.PHP_VERSION,
		));

		foreach (self::EXTENSIONS as $extension)
		{
			$items[] = array(
				'label' => 'PHP extension: '.$extension,
				'ok' => extension_loaded($extension),
				'detail' => extension_loaded($extension) ? 'Loaded' : 'Missing',
			);
		}

		$dirs = array(
			$root.'/writable',
			$root.'/writable/cache',
			$root.'/writable/logs',
			$root.'/writable/sessions',
			$root.'/writable/uploads',
			$root.'/writable/uploads/logo',
			$root.'/writable/uploads/receipts',
			$root.'/writable/updates',
			$root.'/writable/backups',
		);

		foreach ($dirs as $path)
		{
			if ( ! is_dir($path))
			{
				@mkdir($path, 0755, TRUE);
			}
		}

		$writable = array(
			$root => 'Site folder (so setup can write .env)',
			$root.'/writable' => 'writable/',
			$root.'/writable/cache' => 'writable/cache/',
			$root.'/writable/logs' => 'writable/logs/',
			$root.'/writable/sessions' => 'writable/sessions/',
			$root.'/writable/uploads' => 'writable/uploads/',
			$root.'/writable/updates' => 'writable/updates/',
			$root.'/writable/backups' => 'writable/backups/',
		);

		foreach ($writable as $path => $label)
		{
			$items[] = array(
				'label' => $label.' is writable',
				'ok' => is_dir($path) && is_writable($path),
				'detail' => is_dir($path) ? $path : 'Missing directory',
			);
		}

		return $items;
	}

	/**
	 * @param array<string, string> $input
	 * @return array<string, string>
	 */
	public static function validate(array $input)
	{
		$input = self::normalize($input);
		$errors = array();

		if (preg_match('/^[A-Za-z0-9.-]{1,253}$/', $input['db_host']) !== 1)
		{
			$errors['db_host'] = 'Enter a valid database host.';
		}

		$port = (int) $input['db_port'];

		if ($port < 1 OR $port > 65535)
		{
			$errors['db_port'] = 'Enter a database port from 1 to 65535.';
		}

		if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $input['db_name']) !== 1)
		{
			$errors['db_name'] = 'Use a database name with letters, numbers, dashes, or underscores.';
		}

		if ($input['db_user'] === '' OR strlen($input['db_user']) > 80 OR preg_match('/[\r\n]/', $input['db_user']) === 1)
		{
			$errors['db_user'] = 'Enter the database username.';
		}

		if (strlen($input['db_pass']) > 200 OR preg_match('/[\r\n]/', $input['db_pass']) === 1)
		{
			$errors['db_pass'] = 'The database password cannot contain line breaks.';
		}

		if (strlen($input['company_name']) < 2 OR strlen($input['company_name']) > 150)
		{
			$errors['company_name'] = 'Enter a company name between 2 and 150 characters.';
		}

		if (filter_var($input['site_url'], FILTER_VALIDATE_URL) === FALSE OR ! preg_match('#\Ahttps?://#i', $input['site_url']))
		{
			$errors['site_url'] = 'Enter the full site URL, including http:// or https://.';
		}

		if (strlen($input['admin_name']) < 2 OR strlen($input['admin_name']) > 150)
		{
			$errors['admin_name'] = 'Enter the administrator name.';
		}

		if (filter_var($input['admin_email'], FILTER_VALIDATE_EMAIL) === FALSE OR strlen($input['admin_email']) > 191)
		{
			$errors['admin_email'] = 'Enter a valid administrator email address.';
		}

		if (strlen($input['admin_password']) < 10)
		{
			$errors['admin_password'] = 'Use at least 10 characters.';
		}

		if ($input['admin_password'] !== $input['admin_password_confirm'])
		{
			$errors['admin_password_confirm'] = 'The passwords do not match.';
		}

		if ($errors === array() && ! isset($input['skip_connection_check']))
		{
			$connection = self::connectError($input);

			if ($connection !== NULL)
			{
				$errors['db_host'] = $connection;
			}
		}

		return $errors;
	}

	/**
	 * @param array<string, string> $input
	 */
	public static function renderEnv(array $input, $encryption_key)
	{
		$input = self::normalize($input);
		$https = strpos(strtolower($input['site_url']), 'https://') === 0;

		$lines = array(
			'CI_ENV='.self::encodeEnv('production'),
			'APP_URL='.self::encodeEnv($input['site_url']),
			'APP_INDEX_PAGE='.self::encodeEnv($input['index_page']),
			'APP_KEY='.self::encodeEnv($encryption_key),
			'COOKIE_SECURE='.self::encodeEnv($https ? 'true' : 'false'),
			'LOG_THRESHOLD='.self::encodeEnv('1'),
			'DB_HOST='.self::encodeEnv($input['db_host']),
			'DB_PORT='.self::encodeEnv((string) (int) $input['db_port']),
			'DB_NAME='.self::encodeEnv($input['db_name']),
			'DB_USER='.self::encodeEnv($input['db_user']),
			'DB_PASS='.self::encodeEnv($input['db_pass']),
			'APP_TIMEZONE='.self::encodeEnv('Asia/Kolkata'),
			'',
		);

		return implode("\n", $lines);
	}

	public static function encodeEnv($value)
	{
		return '"'.str_replace(array('\\', '"'), array('\\\\', '\\"'), (string) $value).'"';
	}

	public static function detectedSiteUrl()
	{
		$https = ( ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
			OR ((isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : '') === 'https');
		$host = (string) (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
		$dir = str_replace('\\', '/', dirname((string) (isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/')));
		$dir = rtrim($dir, '/');

		if (substr($dir, -7) === '/public')
		{
			$dir = substr($dir, 0, -7);
		}

		return ($https ? 'https' : 'http').'://'.$host.($dir === '' ? '/' : $dir.'/');
	}

	/**
	 * @param list<array{label: string, ok: bool, detail: string}> $requirements
	 * @param array<string, string> $errors
	 * @param array<string, string> $old
	 * @param array{company_name: string, admin_email: string, login_url: string}|null $done
	 */
	private static function render(array $requirements, array $errors, array $old, $done)
	{
		if (session_status() === PHP_SESSION_ACTIVE && session_name() !== 'mgv_install')
		{
			session_write_close();
		}

		if (session_status() !== PHP_SESSION_ACTIVE)
		{
			session_name('mgv_install');
			session_start();
		}

		$_SESSION['install_token'] = bin2hex(random_bytes(16));
		$token = $_SESSION['install_token'];
		$old = $old === array() ? self::defaults() : $old;
		$blocked = self::failedRequirements($requirements) !== array();

		if ( ! defined('MGV_INSTALL_PAGE'))
		{
			define('MGV_INSTALL_PAGE', TRUE);
		}

		if ( ! headers_sent())
		{
			header('Cache-Control: no-store, no-cache, must-revalidate');
			header('X-Frame-Options: DENY');
			header('X-Content-Type-Options: nosniff');
			header('Referrer-Policy: same-origin');
			header("Content-Security-Policy: default-src 'self'; style-src 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
		}

		require __DIR__.DIRECTORY_SEPARATOR.'page.php';
	}

	/**
	 * @param list<array{label: string, ok: bool, detail: string}> $requirements
	 * @return list<array{label: string, ok: bool, detail: string}>
	 */
	private static function failedRequirements(array $requirements)
	{
		return array_values(array_filter($requirements, function ($item) {
			return $item['ok'] !== TRUE;
		}));
	}

	/**
	 * @return array<string, string>
	 */
	private static function defaults()
	{
		$uri = (string) (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '');

		return array(
			'db_host' => 'localhost',
			'db_port' => '3306',
			'db_name' => '',
			'db_user' => '',
			'db_pass' => '',
			'company_name' => '',
			'site_url' => self::detectedSiteUrl(),
			'index_page' => (strpos($uri, 'index.php') !== FALSE) ? 'index.php' : '',
			'admin_name' => '',
			'admin_email' => '',
		);
	}

	/**
	 * @return array<string, string>
	 */
	private static function submitted()
	{
		$fields = array('db_host', 'db_port', 'db_name', 'db_user', 'db_pass', 'company_name', 'site_url', 'admin_name', 'admin_email', 'admin_password', 'admin_password_confirm');
		$values = array();

		foreach ($fields as $field)
		{
			$value = isset($_POST[$field]) ? $_POST[$field] : '';
			$values[$field] = is_string($value) ? trim($value) : '';
		}

		$uri = (string) (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '');
		$values['index_page'] = (strpos($uri, 'index.php') !== FALSE) ? 'index.php' : '';

		return $values;
	}

	/**
	 * @param array<string, string> $input
	 * @return array<string, string>
	 */
	private static function normalize(array $input)
	{
		$input['db_host'] = strtolower(trim((string) (isset($input['db_host']) ? $input['db_host'] : '')));
		$input['db_port'] = trim((string) (isset($input['db_port']) ? $input['db_port'] : '3306'));
		$input['db_name'] = trim((string) (isset($input['db_name']) ? $input['db_name'] : ''));
		$input['db_user'] = trim((string) (isset($input['db_user']) ? $input['db_user'] : ''));
		$input['db_pass'] = (string) (isset($input['db_pass']) ? $input['db_pass'] : '');
		$input['company_name'] = trim((string) (isset($input['company_name']) ? $input['company_name'] : ''));
		$input['site_url'] = rtrim(trim((string) (isset($input['site_url']) ? $input['site_url'] : '')), '/').'/';
		$input['index_page'] = trim((string) (isset($input['index_page']) ? $input['index_page'] : ''));
		$input['admin_name'] = trim((string) (isset($input['admin_name']) ? $input['admin_name'] : ''));
		$input['admin_email'] = strtolower(trim((string) (isset($input['admin_email']) ? $input['admin_email'] : '')));
		$input['admin_password'] = (string) (isset($input['admin_password']) ? $input['admin_password'] : '');
		$input['admin_password_confirm'] = (string) (isset($input['admin_password_confirm']) ? $input['admin_password_confirm'] : '');

		if ($input['site_url'] === '/')
		{
			$input['site_url'] = '';
		}

		return $input;
	}

	/**
	 * @param array<string, string> $input
	 */
	private static function connectError(array $input)
	{
		$connection = self::connect($input);

		if ($connection instanceof mysqli)
		{
			$connection->close();

			return NULL;
		}

		return $connection;
	}

	/**
	 * @param array<string, string> $input
	 */
	private static function assertDatabaseIsEmpty(array $input)
	{
		$connection = self::connect($input);

		if ( ! $connection instanceof mysqli)
		{
			throw new RuntimeException($connection);
		}

		$tables = $connection->query('SHOW TABLES');
		$exists = $tables instanceof mysqli_result && $tables->num_rows > 0;
		$connection->close();

		if ($exists)
		{
			throw new RuntimeException('That database is not empty. Create an empty database and use that.');
		}
	}

	/**
	 * @param array<string, string> $input
	 * @return mysqli|string
	 */
	private static function connect(array $input)
	{
		mysqli_report(MYSQLI_REPORT_OFF);
		$connection = mysqli_init();

		if ($connection === FALSE)
		{
			return 'PHP could not start a database connection.';
		}

		$connection->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
		$connected = @$connection->real_connect(
			$input['db_host'],
			$input['db_user'],
			$input['db_pass'],
			$input['db_name'],
			(int) $input['db_port']
		);

		if ($connected !== TRUE)
		{
			return 'Could not connect to the database. Check the host, database name, username, and password. Create the empty database before continuing.';
		}

		if ( ! $connection->set_charset('utf8mb4'))
		{
			$connection->close();

			return 'The database server does not accept the utf8mb4 character set.';
		}

		return $connection;
	}

	/**
	 * @param array<string, string> $input
	 */
	private static function exportInstallEnvironment(array $input, $encryption_key)
	{
		$https = strpos(strtolower($input['site_url']), 'https://') === 0;
		$vars = array(
			'CI_ENV' => 'production',
			'APP_URL' => $input['site_url'],
			'APP_INDEX_PAGE' => $input['index_page'],
			'APP_KEY' => $encryption_key,
			'COOKIE_SECURE' => $https ? 'true' : 'false',
			'LOG_THRESHOLD' => '1',
			'DB_HOST' => $input['db_host'],
			'DB_PORT' => (string) (int) $input['db_port'],
			'DB_NAME' => $input['db_name'],
			'DB_USER' => $input['db_user'],
			'DB_PASS' => $input['db_pass'],
			'APP_TIMEZONE' => 'Asia/Kolkata',
			'MGV_INSTALLING' => '1',
			'MGV_COMPANY_NAME' => $input['company_name'],
			'MGV_ADMIN_NAME' => $input['admin_name'],
			'MGV_ADMIN_EMAIL' => $input['admin_email'],
			'MGV_ADMIN_PASSWORD' => $input['admin_password'],
		);

		foreach ($vars as $name => $value)
		{
			$_ENV[$name] = $value;
			$_SERVER[$name] = $value;
			putenv($name.'='.$value);
		}
	}

	private static function forgetSecretEnvironment()
	{
		foreach (array('MGV_INSTALLING', 'MGV_ADMIN_PASSWORD', 'MGV_ADMIN_NAME', 'MGV_ADMIN_EMAIL', 'MGV_COMPANY_NAME') as $name)
		{
			unset($_ENV[$name], $_SERVER[$name]);
			putenv($name);
		}
	}
}
