<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tells an admin when a newer MGV Contractor release has been published.
 *
 * The source of truth is the latest stable GitHub release. The result is cached
 * for a day, including "nothing newer" and "GitHub could not be reached", so an
 * admin page does not call out on every request.
 */
class Update_check
{
	const CACHE_TTL = 86400;

	private $resolved = FALSE;

	/** @var array{version: string, url: string, notes: string}|null */
	private $resolved_update = NULL;

	/**
	 * @return array{version: string, url: string, notes: string}|null
	 */
	public function available()
	{
		if ($this->resolved)
		{
			return $this->resolved_update;
		}

		$this->resolved = TRUE;
		$this->resolved_update = $this->lookup();

		return $this->resolved_update;
	}

	public function forget()
	{
		$file = $this->cacheFile();
		if (is_file($file))
		{
			@unlink($file);
		}
		$this->resolved = FALSE;
		$this->resolved_update = NULL;
	}

	/**
	 * @return array{version: string, url: string, notes: string}|null
	 */
	private function lookup()
	{
		if (ENVIRONMENT === 'testing')
		{
			return NULL;
		}

		$preview = $this->previewUpdate();
		if ($preview !== NULL)
		{
			return $preview;
		}

		$cached = $this->readCache();
		if (is_array($cached) && array_key_exists('update', $cached))
		{
			return $cached['update'] === NULL ? NULL : $this->notice($cached['update']);
		}

		try
		{
			$release = $this->fetchLatestRelease();
		}
		catch (Throwable $e)
		{
			$release = NULL;
		}

		$update = is_array($release) ? $this->noticeFromRelease($release) : NULL;
		$this->writeCache($update);

		return $update;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function fetchLatestRelease()
	{
		$repo = $this->repo();
		if ($repo === NULL OR ! function_exists('curl_init'))
		{
			return NULL;
		}

		$url = 'https://api.github.com/repos/'.$repo.'/releases/latest';
		$curl = curl_init($url);
		if ($curl === FALSE)
		{
			return NULL;
		}

		curl_setopt_array($curl, array(
			CURLOPT_RETURNTRANSFER => TRUE,
			CURLOPT_FOLLOWLOCATION => FALSE,
			CURLOPT_CONNECTTIMEOUT => 2,
			CURLOPT_TIMEOUT => 3,
			CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
			CURLOPT_HTTPHEADER => array(
				'Accept: application/vnd.github+json',
				'User-Agent: MGV-Contractor/'.PRODUCT_VERSION,
				'X-GitHub-Api-Version: 2022-11-28',
			),
		));

		$body = curl_exec($curl);
		$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
		curl_close($curl);

		if ($body === FALSE OR $status !== 200)
		{
			return NULL;
		}

		$decoded = json_decode((string) $body, TRUE);

		return is_array($decoded) ? $decoded : NULL;
	}

	/**
	 * @param array<string, mixed> $release
	 * @return array{version: string, url: string, notes: string}|null
	 */
	private function noticeFromRelease(array $release)
	{
		if ( ! empty($release['draft']) OR ! empty($release['prerelease']))
		{
			return NULL;
		}

		$version = $this->normalizeVersion(isset($release['tag_name']) ? $release['tag_name'] : NULL);
		if ($version === NULL OR version_compare(PRODUCT_VERSION, $version, '>='))
		{
			return NULL;
		}

		return array(
			'version' => $version,
			'url' => $this->releasePage($version),
			'notes' => $this->plainNotes(isset($release['body']) ? $release['body'] : ''),
		);
	}

	/**
	 * @return array{version: string, url: string, notes: string}|null
	 */
	private function notice($cached)
	{
		if ( ! is_array($cached))
		{
			return NULL;
		}

		$version = $this->normalizeVersion(isset($cached['version']) ? $cached['version'] : NULL);
		$url = isset($cached['url']) ? $cached['url'] : NULL;

		if ($version === NULL OR $url !== $this->releasePage($version))
		{
			return NULL;
		}

		if (version_compare(PRODUCT_VERSION, $version, '>='))
		{
			return NULL;
		}

		return array(
			'version' => $version,
			'url' => $url,
			'notes' => $this->plainNotes(isset($cached['notes']) ? $cached['notes'] : ''),
		);
	}

	private function plainNotes($body)
	{
		if ( ! is_string($body))
		{
			return '';
		}

		$without_code = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $body);
		$notes = strip_tags($without_code === NULL ? '' : $without_code);
		$notes = preg_replace('#https?://(?:www\.)?github\.com/\S+#i', '', $notes);
		$notes = preg_replace('/\bGitHub\b/i', '', $notes === NULL ? '' : $notes);
		$notes = trim(preg_replace('/\s+/u', ' ', $notes === NULL ? '' : $notes));
		$notes = trim(preg_replace('/(?:\s+\b(?:see|on|at|via)\b)+\s*\.?\s*$/i', '', $notes === NULL ? '' : $notes));

		if ($notes === '')
		{
			return '';
		}

		return function_exists('mb_substr') ? mb_substr($notes, 0, 2000) : substr($notes, 0, 2000);
	}

	/**
	 * @return array{version: string, url: string, notes: string}|null
	 */
	private function previewUpdate()
	{
		$version = $this->normalizeVersion(getenv('APP_PREVIEW_UPDATE') ?: '');
		if ($version === NULL OR version_compare(PRODUCT_VERSION, $version, '>='))
		{
			return NULL;
		}

		return array(
			'version' => $version,
			'url' => $this->releasePage($version),
			'notes' => 'Temporary preview of the update notice. Remove APP_PREVIEW_UPDATE from .env when you are finished reviewing it.',
		);
	}

	private function normalizeVersion($tag)
	{
		if ( ! is_string($tag))
		{
			return NULL;
		}

		$version = preg_replace('/^[vV]/', '', trim($tag));
		if ( ! is_string($version) OR ! preg_match('/^\d+\.\d+\.\d+(?:[-.][0-9A-Za-z.]+)?$/', $version))
		{
			return NULL;
		}

		return $version;
	}

	private function repo()
	{
		$repo = defined('PRODUCT_REPO') ? PRODUCT_REPO : '';

		return preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo) === 1 ? $repo : NULL;
	}

	private function releasePage($version)
	{
		return 'https://github.com/'.$this->repo().'/releases/tag/v'.$version;
	}

	private function cacheFile()
	{
		return dirname(APPPATH).DIRECTORY_SEPARATOR.'writable'.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'mgv_release_check.json';
	}

	private function readCache()
	{
		$file = $this->cacheFile();
		if ( ! is_file($file))
		{
			return NULL;
		}

		$decoded = json_decode((string) file_get_contents($file), TRUE);
		if ( ! is_array($decoded) OR (int) (isset($decoded['expires']) ? $decoded['expires'] : 0) < time())
		{
			return NULL;
		}

		return $decoded;
	}

	private function writeCache($update)
	{
		$file = $this->cacheFile();
		$dir = dirname($file);
		if ( ! is_dir($dir))
		{
			@mkdir($dir, 0755, TRUE);
		}

		$payload = json_encode(array(
			'expires' => time() + self::CACHE_TTL,
			'update' => $update,
		));

		if (is_string($payload))
		{
			file_put_contents($file, $payload, LOCK_EX);
		}
	}
}
