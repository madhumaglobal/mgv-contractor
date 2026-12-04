<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * CI-017: when a POST body is bigger than post_max_size, PHP throws away the
 * whole body (no fields, no files, no CSRF token), and CodeIgniter's CSRF
 * check would answer "The action you have requested is not allowed.".
 *
 * This pre_system hook runs before the CSRF check. It only acts on that exact
 * case (POST, Content-Length over post_max_size, $_POST and $_FILES empty),
 * never processes the request, and sends the browser back to the same path
 * with a GET (?too_large=1), where the layout shows a friendly message. Normal
 * requests, including POSTs with a missing or forged token, are untouched and
 * still go through CSRF. Nothing is saved and no state changes, so this does
 * not weaken CSRF. The browser-side check in app.js (data-max-bytes) stops
 * oversized files before submit, which keeps everything typed in the form.
 */
class Post_limit
{
	public function check()
	{
		if (is_cli() OR ! Billing_rules_loader::load())
		{
			return;
		}
		$len = isset($_SERVER['CONTENT_LENGTH']) ? $_SERVER['CONTENT_LENGTH'] : 0;
		$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
		if ( ! Billing_rules::post_too_large($method, $len, ini_get('post_max_size'), count($_POST), count($_FILES)))
		{
			return;
		}
		$uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
		$target = Billing_rules::too_large_target($uri);
		log_message('info', 'POST of '.(int) $len.' bytes exceeded post_max_size; redirected to '.$target);
		if ( ! headers_sent())
		{
			header('Location: '.$target, TRUE, 303);
			header('Cache-Control: no-store');
			exit(0);
		}
		// Headers already sent (e.g. PHP printed its startup warning): fall back to a meta refresh.
		$t = htmlspecialchars($target, ENT_QUOTES, 'UTF-8');
		echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta http-equiv="refresh" content="0;url='.$t.'"><title>File too large</title></head>'
			.'<body><main><h1>File too large</h1><p>The file was larger than this server accepts, so nothing was saved. <a href="'.$t.'">Go back to the form</a>.</p></main></body></html>';
		exit(0);
	}
}

/** pre_system runs before autoload, so load the pure rules class by hand. */
class Billing_rules_loader
{
	public static function load()
	{
		if ( ! class_exists('Billing_rules', FALSE))
		{
			require_once APPPATH.'libraries/Billing_rules.php';
		}
		return TRUE;
	}
}
