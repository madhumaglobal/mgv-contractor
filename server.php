<?php
/**
 * Router for PHP's built-in dev server only:
 *   php -d upload_max_filesize=6M -d post_max_size=8M -S 127.0.0.1:8080 -t public server.php
 * (the built-in server does not read public/.user.ini, so pass the upload
 * limits with -d).
 * Not used on Apache/cPanel (public/.htaccess does the same job).
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__.'/public'.$path;
// Never serve dotfiles (.htaccess, .user.ini) or anything under a dot folder.
if (strpos($path, '/.') !== FALSE)
{
	http_response_code(404);
	echo 'Not found';
	return TRUE;
}
if ($path !== '/' && is_file($file) && strpos(realpath($file), __DIR__.'/public/') === 0)
{
	return FALSE;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/public/index.php';
chdir(__DIR__.'/public');
require __DIR__.'/public/index.php';
