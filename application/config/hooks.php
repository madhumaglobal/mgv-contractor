<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$hook['pre_system'][] = array(
	'class'    => 'Security_headers',
	'function' => 'send',
	'filename' => 'Security_headers.php',
	'filepath' => 'hooks',
);

// CI-017: friendly "file too large" before the CSRF check (see hooks/Post_limit.php).
$hook['pre_system'][] = array(
	'class'    => 'Post_limit',
	'function' => 'check',
	'filename' => 'Post_limit.php',
	'filepath' => 'hooks',
);
