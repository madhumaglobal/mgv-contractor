<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'dashboard';
$route['404_override'] = 'errors/not_found';
$route['translate_uri_dashes'] = TRUE;

$route['login'] = 'auth/login';
$route['logout'] = 'auth/logout';
$route['profile'] = 'profile/index';
$route['clients/(:num)'] = 'clients/view/$1';
$route['sites/(:num)'] = 'sites/view/$1';
$route['quotations/(:num)'] = 'quotations/view/$1';
$route['invoices/(:num)'] = 'invoices/view/$1';
$route['expenses/(:num)'] = 'expenses/view/$1';
$route['labour/photo/(:num)'] = 'labour/photo/$1';
$route['labour/screenshot/(:num)'] = 'labour/screenshot/$1';
$route['labour/statement/(:num)'] = 'labour/statement/$1';
$route['labour/pdf/(:num)'] = 'labour/pdf/$1';
$route['labour/(:num)'] = 'labour/view/$1';
$route['labour/work/(:num)'] = 'labour/work/$1';
$route['labour/work/(:num)/(:num)'] = 'labour/work/$1/$2';
$route['labour/payment/(:num)'] = 'labour/payment/$1';
$route['labour/payment/(:num)/(:num)'] = 'labour/payment/$1/$2';
$route['labour/advance/(:num)'] = 'labour/payment/$1';
$route['labour/advance/(:num)/(:num)'] = 'labour/payment/$1/$2';
$route['labour/account/(:num)'] = 'labour/account/$1';
$route['labour/account/(:num)/(:num)'] = 'labour/account/$1/$2';
