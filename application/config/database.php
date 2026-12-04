<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| Database settings come from environment variables (see .env.example).
| MySQL 5.7+/MariaDB 10.3+ with the mysqli driver is the supported target.
*/
$active_group = 'default';
$query_builder = TRUE;

$db['default'] = array(
	'dsn'          => '',
	'hostname'     => getenv('DB_HOST') ?: '127.0.0.1',
	'port'         => (int) (getenv('DB_PORT') ?: 3306),
	'username'     => getenv('DB_USER') ?: '',
	'password'     => getenv('DB_PASS') ?: '',
	'database'     => getenv('DB_NAME') ?: 'site_billing',
	'dbdriver'     => 'mysqli',
	'dbprefix'     => '',
	'pconnect'     => FALSE,
	'db_debug'     => (ENVIRONMENT !== 'production'),
	'cache_on'     => FALSE,
	'cachedir'     => '',
	'char_set'     => 'utf8mb4',
	'dbcollat'     => 'utf8mb4_unicode_ci',
	'swap_pre'     => '',
	'encrypt'      => FALSE,
	'compress'     => FALSE,
	'stricton'     => TRUE,
	'failover'     => array(),
	'save_queries' => (ENVIRONMENT !== 'production'),
);
