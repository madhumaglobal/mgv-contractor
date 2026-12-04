<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH.'libraries/Update_exception.php';

/**
 * Installs a newer MGV Contractor release from the admin Updates page.
 *
 * The site files and database are backed up first. Settings, uploads, and .env
 * stay in place. Database migrations run after the new files are in place.
 * If the install does not finish, the backup is put back. A later admin page
 * also restores a backup when a previous install stopped halfway.
 */
class Release_updater
{
	/** @var list<string> */
	private $preserve = array(
		'.env',
		'writable/uploads',
		'writable/backups',
		'writable/logs',
		'writable/sessions',
		'writable/cache',
		'writable/updates',
		'writable/installed.lock',
	);

	/**
	 * Restores the previous release when an install stopped after it had
	 * started changing the site. Does nothing while an install is still running.
	 */
	public function recover_if_needed()
	{
		if ( ! is_file($this->pendingPath()))
		{
			return;
		}

		$this->withLock(function () {
			$this->recoverUnlocked();
		}, TRUE);
	}

	public function install($version)
	{
		$this->withLock(function () use ($version) {
			$this->recoverUnlocked();
			$this->installUnlocked($version);
		});
	}

	private function installUnlocked($version)
	{
		@set_time_limit(0);
		ignore_user_abort(TRUE);

		$version = $this->normalizeVersion($version);
		if ($version === NULL)
		{
			throw new Update_exception('That release cannot be installed.');
		}

		$installed = $this->readVersion($this->root().'application'.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'constants.php');
		if ($installed !== NULL && version_compare($installed, $version, '>='))
		{
			throw new Update_exception('This site is already running that release.');
		}

		if ( ! class_exists('ZipArchive', FALSE))
		{
			throw new Update_exception('This server needs the PHP zip extension before an update can be installed. Nothing was changed.');
		}

		$this->ensureDirectory($this->root().'writable'.DIRECTORY_SEPARATOR.'updates');
		$package_zip = $this->root().'writable'.DIRECTORY_SEPARATOR.'updates'.DIRECTORY_SEPARATOR.'package.zip';
		$extracted = $this->root().'writable'.DIRECTORY_SEPARATOR.'updates'.DIRECTORY_SEPARATOR.'package';

		try
		{
			$this->download($version, $package_zip);
			$this->extract($package_zip, $extracted);
			$package_root = $this->packageRoot($extracted);
			$packaged = $this->readVersion($package_root.'application'.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'constants.php');

			if ($packaged !== $version)
			{
				throw new Update_exception('The downloaded release does not match the update. Nothing was changed.');
			}

			$backup_relative = 'writable/backups/release-'.$version.'-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
			$this->ensureDirectory($this->root().str_replace('/', DIRECTORY_SEPARATOR, $backup_relative).DIRECTORY_SEPARATOR.'files');
			$this->backupDatabase($this->root().str_replace('/', DIRECTORY_SEPARATOR, $backup_relative).DIRECTORY_SEPARATOR.'database.sql');

			$manifest = array('overwritten' => array(), 'created' => array());
			$this->savePending($backup_relative, $manifest);
			$this->applyPackage($package_root, $backup_relative, $manifest);
			$this->migrate();
			$this->clearPending();
		}
		catch (Update_exception $exception)
		{
			$this->restorePending($exception);
			throw $exception;
		}
		catch (Throwable $exception)
		{
			log_message('error', 'Release install failed: '.$exception->getMessage());
			$this->restorePending(NULL);
			throw new Update_exception('The update could not be installed.');
		}
		finally
		{
			$this->deleteTree($extracted);
			if (is_file($package_zip))
			{
				@unlink($package_zip);
			}
		}
	}

	private function restorePending($already)
	{
		if ( ! is_file($this->pendingPath()))
		{
			if ($already !== NULL)
			{
				return;
			}

			throw new Update_exception('The update could not be installed. Nothing was changed.');
		}

		try
		{
			$this->recoverUnlocked();
		}
		catch (Throwable $exception)
		{
			log_message('error', 'Release rollback failed: '.$exception->getMessage());
			throw new Update_exception('The update failed and the site could not be restored. A backup is still stored on the server.');
		}

		throw new Update_exception('The update did not finish, so this site was restored to the previous release.');
	}

	private function recoverUnlocked()
	{
		$pending = $this->pendingPath();
		if ( ! is_file($pending))
		{
			return;
		}

		$decoded = json_decode((string) file_get_contents($pending), TRUE);
		if ( ! is_array($decoded) OR ! is_string(isset($decoded['backup']) ? $decoded['backup'] : NULL))
		{
			throw new Update_exception('The backup could not be read.');
		}

		$backup = $this->safeRelative($decoded['backup']);
		$manifest = array(
			'overwritten' => $this->relativeList(isset($decoded['overwritten']) ? $decoded['overwritten'] : array()),
			'created' => $this->relativeList(isset($decoded['created']) ? $decoded['created'] : array()),
		);

		foreach (array_reverse($manifest['created']) as $relative)
		{
			$path = $this->path($relative);
			if (is_file($path))
			{
				@unlink($path);
			}
		}

		foreach ($manifest['overwritten'] as $relative)
		{
			$from = $this->root().str_replace('/', DIRECTORY_SEPARATOR, $backup).DIRECTORY_SEPARATOR.'files'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
			$to = $this->path($relative);

			if ( ! is_file($from) OR ! copy($from, $to))
			{
				throw new Update_exception('The previous files could not be restored.');
			}

			$this->invalidate($to);
		}

		$database = $this->root().str_replace('/', DIRECTORY_SEPARATOR, $backup).DIRECTORY_SEPARATOR.'database.sql';
		if ( ! is_file($database))
		{
			throw new Update_exception('The database backup could not be restored.');
		}

		$this->restoreDatabase($database);
		$this->clearPending();
	}

	private function relativeList($values)
	{
		if ( ! is_array($values))
		{
			throw new Update_exception('The backup could not be read.');
		}

		$relative = array();
		foreach ($values as $value)
		{
			if ( ! is_string($value))
			{
				throw new Update_exception('The backup could not be read.');
			}
			$relative[] = $this->safeRelative($value);
		}

		return $relative;
	}

	private function download($version, $target)
	{
		$repo = defined('PRODUCT_REPO') ? PRODUCT_REPO : '';
		if (preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo) !== 1)
		{
			throw new Update_exception('The release could not be downloaded.');
		}

		$url = 'https://github.com/'.$repo.'/archive/refs/tags/v'.$version.'.zip';
		$handle = fopen($target, 'wb');
		if ($handle === FALSE)
		{
			throw new Update_exception('The release could not be downloaded.');
		}

		$curl = curl_init($url);
		if ($curl === FALSE)
		{
			fclose($handle);
			throw new Update_exception('The release could not be downloaded.');
		}

		curl_setopt_array($curl, array(
			CURLOPT_FILE => $handle,
			CURLOPT_FOLLOWLOCATION => TRUE,
			CURLOPT_MAXREDIRS => 3,
			CURLOPT_CONNECTTIMEOUT => 15,
			CURLOPT_TIMEOUT => 180,
			CURLOPT_USERAGENT => 'MGV-Contractor/'.(defined('PRODUCT_VERSION') ? PRODUCT_VERSION : 'update'),
			CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
			CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
		));

		$ok = curl_exec($curl);
		$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
		curl_close($curl);
		fclose($handle);

		$header = is_file($target) ? (string) file_get_contents($target, FALSE, NULL, 0, 2) : '';
		if ($ok !== TRUE OR $status !== 200 OR $header !== 'PK')
		{
			@unlink($target);
			throw new Update_exception('The release could not be downloaded. Try again in a few minutes. Nothing was changed.');
		}
	}

	private function extract($zip_path, $destination)
	{
		$this->deleteTree($destination);
		$this->ensureDirectory($destination);

		$zip = new ZipArchive();
		if ($zip->open($zip_path) !== TRUE)
		{
			throw new Update_exception('The release archive is not valid.');
		}

		for ($index = 0; $index < $zip->numFiles; $index++)
		{
			$name = $zip->getNameIndex($index);
			if ( ! is_string($name) OR $this->unsafeArchiveName($name))
			{
				$zip->close();
				throw new Update_exception('The release archive is not valid.');
			}
		}

		$extracted = $zip->extractTo($destination);
		$zip->close();

		if ($extracted !== TRUE)
		{
			throw new Update_exception('The release archive is not valid.');
		}
	}

	private function unsafeArchiveName($name)
	{
		$name = str_replace('\\', '/', $name);

		return $name === ''
			OR strpos($name, '/') === 0
			OR strpos($name, '../') !== FALSE;
	}

	private function packageRoot($extracted)
	{
		$candidates = array(rtrim($extracted, '/\\'));

		foreach (scandir($extracted) ?: array() as $name)
		{
			if ($name === '.' OR $name === '..')
			{
				continue;
			}

			$path = $extracted.DIRECTORY_SEPARATOR.$name;
			if (is_dir($path))
			{
				$candidates[] = $path;
			}
		}

		foreach ($candidates as $directory)
		{
			$file = $directory.DIRECTORY_SEPARATOR.'application'.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'constants.php';
			if (is_file($file))
			{
				return $directory.DIRECTORY_SEPARATOR;
			}
		}

		throw new Update_exception('The release archive is not valid.');
	}

	private function applyPackage($package_root, $backup_relative, array &$manifest)
	{
		foreach ($this->packageFiles($package_root) as $relative)
		{
			$source = $package_root.str_replace('/', DIRECTORY_SEPARATOR, $relative);
			$destination = $this->path($relative);

			if (is_link($source) OR ! is_file($source))
			{
				continue;
			}

			if (is_file($destination))
			{
				$backup = $this->root().str_replace('/', DIRECTORY_SEPARATOR, $backup_relative).DIRECTORY_SEPARATOR.'files'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
				$this->ensureDirectory(dirname($backup));

				if ( ! copy($destination, $backup))
				{
					throw new Update_exception('The backup could not be saved.');
				}

				$manifest['overwritten'][] = $relative;
			}
			else
			{
				$manifest['created'][] = $relative;
			}

			$this->savePending($backup_relative, $manifest);
			$this->ensureDirectory(dirname($destination));

			if ( ! copy($source, $destination))
			{
				throw new Update_exception('The release could not be copied into place.');
			}

			$this->invalidate($destination);
		}
	}

	private function packageFiles($package_root)
	{
		$files = array();
		$walk = function ($directory, $prefix) use (&$walk, &$files) {
			foreach (scandir($directory) ?: array() as $name)
			{
				if ($name === '.' OR $name === '..' OR $name === '.git')
				{
					continue;
				}

				$relative = $prefix === '' ? $name : $prefix.'/'.$name;
				if ($this->preserved($relative))
				{
					continue;
				}

				$path = $directory.DIRECTORY_SEPARATOR.$name;
				if (is_link($path))
				{
					continue;
				}

				if (is_dir($path))
				{
					$walk($path, $relative);
				}
				elseif (is_file($path))
				{
					$files[] = $relative;
				}
			}
		};

		$walk(rtrim($package_root, '/\\'), '');

		return $files;
	}

	private function preserved($relative)
	{
		foreach ($this->preserve as $keep)
		{
			if ($relative === $keep OR strpos($relative, $keep.'/') === 0)
			{
				return TRUE;
			}
		}

		return FALSE;
	}

	private function migrate()
	{
		$CI = get_instance();
		$CI->load->library('migration');
		if ($CI->migration->latest() === FALSE)
		{
			throw new Update_exception('The database update did not finish.');
		}
	}

	private function backupDatabase($file)
	{
		$db = $this->database();
		$token = bin2hex(random_bytes(16));
		$handle = fopen($file, 'wb');
		if ($handle === FALSE)
		{
			throw new Update_exception('The database backup could not be created.');
		}

		$write = function ($sql) use ($handle, $token) {
			if (fwrite($handle, $token."\n".trim($sql)."\n") === FALSE)
			{
				throw new Update_exception('The database backup could not be created.');
			}
		};

		try
		{
			fwrite($handle, 'MGVBACKUP '.$token."\n");
			$write('SET FOREIGN_KEY_CHECKS=0');

			$listed = $db->list_tables();
			if ( ! is_array($listed))
			{
				throw new Update_exception('The database backup could not be created.');
			}

			foreach ($listed as $table)
			{
				$write('DROP TABLE IF EXISTS '.$db->protect_identifiers($table));
			}

			foreach ($listed as $table)
			{
				$write($this->createTableSql($db, $table));
				$this->writeInserts($db, $table, $write);
			}

			$write('SET FOREIGN_KEY_CHECKS=1');
		}
		catch (Update_exception $exception)
		{
			throw $exception;
		}
		catch (Throwable $exception)
		{
			log_message('error', 'Database backup failed: '.$exception->getMessage());
			throw new Update_exception('The database backup could not be created.');
		}
		finally
		{
			fclose($handle);
		}
	}

	private function writeInserts($db, $table, $write)
	{
		$query = $db->query('SELECT * FROM '.$db->protect_identifiers($table));
		if ($query === FALSE)
		{
			throw new Update_exception('The database backup could not be created.');
		}

		foreach ($query->result_array() as $row)
		{
			$columns = array();
			$values = array();

			foreach ($row as $column => $value)
			{
				$columns[] = $db->protect_identifiers((string) $column);
				$values[] = $db->escape($value);
			}

			$write(
				'INSERT INTO '.$db->protect_identifiers($table)
				.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).')'
			);
		}
	}

	private function createTableSql($db, $table)
	{
		$row = $db->query('SHOW CREATE TABLE '.$db->protect_identifiers($table))->row_array();
		if (is_array($row))
		{
			foreach ($row as $key => $value)
			{
				if (is_string($key) && strcasecmp($key, 'Create Table') === 0 && is_string($value) && $value !== '')
				{
					return $value;
				}
			}
		}

		throw new Update_exception('The database backup could not be created.');
	}

	private function restoreDatabase($file)
	{
		$raw = file_get_contents($file);
		if ( ! is_string($raw) OR preg_match('/\AMGVBACKUP ([a-f0-9]{32})\n/', $raw, $matches) !== 1)
		{
			throw new Update_exception('The database backup could not be restored.');
		}

		$parts = explode($matches[1]."\n", substr($raw, strlen($matches[0])));
		$db = $this->database();

		foreach ($parts as $statement)
		{
			$statement = trim($statement);
			if ($statement === '')
			{
				continue;
			}

			try
			{
				$result = $db->query($statement);
			}
			catch (Throwable $exception)
			{
				log_message('error', 'Database restore failed: '.$exception->getMessage());
				throw new Update_exception('The database backup could not be restored.');
			}

			if ($result === FALSE)
			{
				throw new Update_exception('The database backup could not be restored.');
			}
		}
	}

	private function database()
	{
		$CI = get_instance();

		return $CI->db;
	}

	private function savePending($backup_relative, array $manifest)
	{
		$payload = json_encode(array(
			'backup' => $this->safeRelative($backup_relative),
			'overwritten' => $manifest['overwritten'],
			'created' => $manifest['created'],
		));
		if ( ! is_string($payload))
		{
			throw new Update_exception('The backup could not be saved.');
		}

		$path = $this->pendingPath();
		$temp = $path.'.tmp';

		if (file_put_contents($temp, $payload) === FALSE OR ! rename($temp, $path))
		{
			throw new Update_exception('The backup could not be saved.');
		}
	}

	private function clearPending()
	{
		$path = $this->pendingPath();
		if ( ! is_file($path))
		{
			return;
		}

		if ( ! @unlink($path) && is_file($path))
		{
			@rename($path, $path.'.done');
		}
	}

	private function pendingPath()
	{
		return $this->root().'writable'.DIRECTORY_SEPARATOR.'updates'.DIRECTORY_SEPARATOR.'pending.json';
	}

	private function withLock($action, $quiet = FALSE)
	{
		$this->ensureDirectory($this->root().'writable'.DIRECTORY_SEPARATOR.'updates');
		$handle = fopen($this->root().'writable'.DIRECTORY_SEPARATOR.'updates'.DIRECTORY_SEPARATOR.'update.lock', 'c');

		if ($handle === FALSE OR ! flock($handle, LOCK_EX | LOCK_NB))
		{
			if (is_resource($handle))
			{
				fclose($handle);
			}

			if ($quiet)
			{
				return;
			}

			throw new Update_exception('An update is already running.');
		}

		try
		{
			$action();
		}
		catch (Throwable $exception)
		{
			if ( ! $quiet)
			{
				throw $exception;
			}

			log_message('error', 'Update recovery failed: '.$exception->getMessage());
		}
		finally
		{
			flock($handle, LOCK_UN);
			fclose($handle);
		}
	}

	private function readVersion($file)
	{
		$contents = @file_get_contents($file);
		if ( ! is_string($contents) OR preg_match("/define\\(\\s*'PRODUCT_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $contents, $matches) !== 1)
		{
			return NULL;
		}

		return $this->normalizeVersion($matches[1]);
	}

	private function normalizeVersion($version)
	{
		if ( ! is_string($version))
		{
			return NULL;
		}

		$version = preg_replace('/^[vV]/', '', trim($version));
		if ( ! is_string($version) OR ! preg_match('/^\d+\.\d+\.\d+(?:[-.][0-9A-Za-z.]+)?$/', $version))
		{
			return NULL;
		}

		return $version;
	}

	private function safeRelative($relative)
	{
		$relative = str_replace('\\', '/', $relative);

		if ($relative === ''
			OR strpos($relative, '/') === 0
			OR strpos($relative, "\0") !== FALSE
			OR preg_match('#(^|/)\.\.(/|$)#', $relative) === 1)
		{
			throw new Update_exception('The backup could not be read.');
		}

		return $relative;
	}

	private function path($relative)
	{
		return $this->root().str_replace('/', DIRECTORY_SEPARATOR, $this->safeRelative($relative));
	}

	private function root()
	{
		return dirname(rtrim(APPPATH, '/\\')).DIRECTORY_SEPARATOR;
	}

	private function ensureDirectory($directory)
	{
		if (is_dir($directory))
		{
			return;
		}

		if ( ! @mkdir($directory, 0755, TRUE) && ! is_dir($directory))
		{
			throw new Update_exception('The backup could not be saved.');
		}
	}

	private function invalidate($file)
	{
		if (function_exists('opcache_invalidate') && substr($file, -4) === '.php')
		{
			opcache_invalidate($file, TRUE);
		}
	}

	private function deleteTree($directory)
	{
		if ( ! is_dir($directory))
		{
			return;
		}

		$items = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
			RecursiveIteratorIterator::CHILD_FIRST
		);

		foreach ($items as $item)
		{
			$item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
		}

		@rmdir($directory);
	}
}
