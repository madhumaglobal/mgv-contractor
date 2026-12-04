<?php

/**
 * Boots CodeIgniter far enough for the web installer to migrate and create
 * the first administrator. The public front controller is not used, because
 * that request is the setup form itself.
 */
if (getenv('MGV_INSTALLING') !== '1')
{
	http_response_code(404);
	exit('Not found');
}

if ( ! defined('ENVIRONMENT'))
{
	define('ENVIRONMENT', getenv('CI_ENV') ?: 'production');
}

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);
ini_set('display_errors', '0');

$system_path = dirname(__DIR__).DIRECTORY_SEPARATOR.'system'.DIRECTORY_SEPARATOR;
$application_folder = dirname(__DIR__).DIRECTORY_SEPARATOR.'application';

if ( ! is_dir($system_path))
{
	throw new RuntimeException('The system folder is missing.');
}

define('SELF', 'index.php');
define('BASEPATH', $system_path);
define('FCPATH', dirname(__DIR__).DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR);
define('SYSDIR', basename(BASEPATH));
define('APPPATH', $application_folder.DIRECTORY_SEPARATOR);
define('VIEWPATH', APPPATH.'views'.DIRECTORY_SEPARATOR);

$routing = array(
	'directory' => '',
	'controller' => 'install_task',
	'function' => 'run',
);

chdir(FCPATH);

require_once BASEPATH.'core/CodeIgniter.php';
