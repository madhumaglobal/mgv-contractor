<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Security_headers
{
	public function send()
	{
		if (is_cli() OR headers_sent())
		{
			return;
		}
		header('X-Frame-Options: DENY');
		header('X-Content-Type-Options: nosniff');
		header('Referrer-Policy: same-origin');
		header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
		header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
	}
}
