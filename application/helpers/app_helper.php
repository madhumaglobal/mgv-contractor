<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('e'))
{
	/** HTML-escape any value for output. */
	function e($value)
	{
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}
}

/**
 * Indian digit grouping: 1234567.5 -> "12,34,567.50".
 */
function inr_number($amount, $decimals = 2)
{
	$amount = round((float) $amount, $decimals);
	$neg = $amount < 0;
	$parts = explode('.', number_format(abs($amount), $decimals, '.', ''));
	$int = $parts[0];
	$dec = isset($parts[1]) ? $parts[1] : '';
	if (strlen($int) > 3)
	{
		$last3 = substr($int, -3);
		$rest = substr($int, 0, -3);
		$rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
		$int = $rest.','.$last3;
	}
	return ($neg ? '-' : '').$int.($decimals > 0 ? '.'.$dec : '');
}

/** Currency with symbol from settings (₹ by default, "Rs." for PDFs). */
function inr($amount, $symbol = NULL)
{
	if ($symbol === NULL)
	{
		$symbol = setting('currency_symbol', '₹');
	}
	$s = inr_number($amount);
	if ($s !== '' && $s[0] === '-')
	{
		return '-'.$symbol.substr($s, 1);
	}
	return $symbol.$s;
}

function setting($name, $default = '')
{
	$CI =& get_instance();
	return $CI->Setting_model->get($name, $default);
}

function fmt_date($date, $format = 'd M Y')
{
	if (empty($date) OR $date === '0000-00-00')
	{
		return '—';
	}
	$ts = strtotime($date);
	return $ts ? date($format, $ts) : '—';
}

function current_user($key = NULL)
{
	$CI =& get_instance();
	$u = $CI->session->userdata('user');
	if ($key === NULL)
	{
		return $u;
	}
	return is_array($u) && isset($u[$key]) ? $u[$key] : NULL;
}

function is_admin()
{
	return current_user('role') === 'admin';
}

/** Indian states / UTs with GST state codes. */
function gst_states()
{
	return array(
		'01' => 'Jammu and Kashmir', '02' => 'Himachal Pradesh', '03' => 'Punjab', '04' => 'Chandigarh',
		'05' => 'Uttarakhand', '06' => 'Haryana', '07' => 'Delhi', '08' => 'Rajasthan', '09' => 'Uttar Pradesh',
		'10' => 'Bihar', '11' => 'Sikkim', '12' => 'Arunachal Pradesh', '13' => 'Nagaland', '14' => 'Manipur',
		'15' => 'Mizoram', '16' => 'Tripura', '17' => 'Meghalaya', '18' => 'Assam', '19' => 'West Bengal',
		'20' => 'Jharkhand', '21' => 'Odisha', '22' => 'Chhattisgarh', '23' => 'Madhya Pradesh', '24' => 'Gujarat',
		'26' => 'Dadra and Nagar Haveli and Daman and Diu', '27' => 'Maharashtra', '29' => 'Karnataka', '30' => 'Goa',
		'31' => 'Lakshadweep', '32' => 'Kerala', '33' => 'Tamil Nadu', '34' => 'Puducherry',
		'35' => 'Andaman and Nicobar Islands', '36' => 'Telangana', '37' => 'Andhra Pradesh', '38' => 'Ladakh',
		'97' => 'Other Territory', '96' => 'Outside India (export)',
	);
}

function state_name($code)
{
	$s = gst_states();
	return isset($s[$code]) ? $s[$code] : '—';
}

function status_badge($status)
{
	$map = array(
		'draft' => 'secondary', 'sent' => 'info', 'accepted' => 'success', 'rejected' => 'danger', 'expired' => 'dark',
		'unpaid' => 'warning', 'partially_paid' => 'primary', 'paid' => 'success', 'overdue' => 'danger', 'cancelled' => 'dark',
		'active' => 'success', 'inactive' => 'secondary', 'planned' => 'info', 'on_hold' => 'warning', 'completed' => 'primary',
	);
	$c = isset($map[$status]) ? $map[$status] : 'secondary';
	return '<span class="badge rounded-pill badge-soft-'.$c.'">'.e(ucwords(str_replace('_', ' ', $status))).'</span>';
}

function payment_modes()
{
	return array('bank_transfer' => 'Bank transfer / NEFT / RTGS', 'upi' => 'UPI', 'cash' => 'Cash', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other');
}

function mode_label($mode)
{
	$m = payment_modes();
	return isset($m[$mode]) ? $m[$mode] : ucfirst((string) $mode);
}

/**
 * Project / site types for selects. Loaded from the site_types table
 * (admin-managed). $extra_code keeps an inactive/missing type visible when
 * editing an existing site.
 */
function site_types($active_only = TRUE, $extra_code = NULL)
{
	$CI =& get_instance();
	if ( ! isset($CI->Site_type_model))
	{
		$CI->load->model('Site_type_model');
	}
	$map = $CI->Site_type_model->map($active_only);
	if ($extra_code && ! isset($map[$extra_code]))
	{
		$row = $CI->Site_type_model->find_by_code($extra_code);
		$map[$extra_code] = $row ? $row['name'] : $extra_code;
	}
	return $map;
}

function gst_rates()
{
	$rates = array_filter(array_map('trim', explode(',', setting('gst_rates', '0,5,12,18,28'))), 'strlen');
	return array_values(array_map('floatval', $rates));
}

function is_valid_gstin($gstin)
{
	return (bool) preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', (string) $gstin);
}

/** Clamp a Y-m-d string, returning $default if invalid. */
function valid_ymd($s, $default = NULL)
{
	if (is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s))
	{
		list($y, $m, $d) = array_map('intval', explode('-', $s));
		if (checkdate($m, $d, $y))
		{
			return $s;
		}
	}
	return $default;
}

/** Sidebar active state. */
function nav_active($segment)
{
	$CI =& get_instance();
	return $CI->uri->segment(1, 'dashboard') === $segment ? ' active' : '';
}

/** Amount in words (Indian system) for invoices. */
function amount_in_words($amount)
{
	$amount = round((float) $amount, 2);
	$rupees = (int) floor($amount);
	$paise = (int) round(($amount - $rupees) * 100);
	$words = _num_words_in($rupees);
	$out = ($words === '' ? 'Zero' : $words).' Rupees';
	if ($paise > 0)
	{
		$out .= ' and '._num_words_in($paise).' Paise';
	}
	return $out.' Only';
}

function _num_words_in($n)
{
	$ones = array('', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
		'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen');
	$tens = array('', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety');
	$two = function ($x) use ($ones, $tens) {
		if ($x < 20) return $ones[$x];
		return trim($tens[intdiv($x, 10)].' '.$ones[$x % 10]);
	};
	$three = function ($x) use ($two, $ones) {
		$h = intdiv($x, 100); $r = $x % 100;
		return trim(($h ? $ones[$h].' Hundred ' : '').$two($r));
	};
	if ($n === 0) return '';
	$parts = array();
	$crore = intdiv($n, 10000000); $n %= 10000000;
	$lakh = intdiv($n, 100000); $n %= 100000;
	$thousand = intdiv($n, 1000); $n %= 1000;
	if ($crore) $parts[] = _num_words_in($crore).' Crore';
	if ($lakh) $parts[] = $two($lakh).' Lakh';
	if ($thousand) $parts[] = $two($thousand).' Thousand';
	if ($n) $parts[] = $three($n);
	return trim(implode(' ', $parts));
}

/** KPI tile (helper, not a view, so no variables leak between tiles). */
function kpi_tile($label, $value, $icon, $tone = 'primary', $hint = '')
{
	return '<div class="kpi kpi-'.e($tone).'"><div class="kpi-icon"><i class="bi '.e($icon).'"></i></div><div class="kpi-body">'
		.'<div class="kpi-label">'.e($label).'</div><div class="kpi-value">'.e($value).'</div>'
		.($hint !== '' ? '<div class="kpi-hint">'.e($hint).'</div>' : '').'</div></div>';
}

/** POST delete form with CSRF token and a confirm prompt. */
function delete_button($action, $confirm, $label = 'Delete', $class = 'btn btn-outline-danger btn-sm')
{
	return form_open($action, array('class' => 'd-inline', 'data-confirm' => $confirm))
		.'<button type="submit" class="'.e($class).'"'.($label === '' ? ' aria-label="Delete"' : '').'><i class="bi bi-trash"></i>'.($label !== '' ? ' '.e($label) : '').'</button>'
		.form_close();
}

/**
 * Buyer shown on a document: the snapshot frozen when it was issued, or the
 * live client for drafts.
 */
function doc_buyer(array $doc)
{
	if ( ! empty($doc['issued_at']))
	{
		return array('name' => $doc['bill_name'], 'company' => $doc['bill_company'], 'gstin' => $doc['bill_gstin'],
			'address' => $doc['bill_address'], 'city' => $doc['bill_city'], 'state' => $doc['bill_state'], 'pincode' => $doc['bill_pincode']);
	}
	return array('name' => $doc['client_name'], 'company' => $doc['client_company'], 'gstin' => $doc['client_gstin'],
		'address' => $doc['client_address'], 'city' => $doc['client_city'], 'state' => $doc['client_state'], 'pincode' => $doc['client_pincode']);
}

/** Site block to print: the snapshot on an issued document, the live site on a draft (CI-016). */
function doc_site(array $doc)
{
	if ( ! empty($doc['issued_at']) && ! empty($doc['site_snapshot']))
	{
		$s = (array) json_decode($doc['site_snapshot'], TRUE);
		return array('name' => (string) @$s['name'], 'domain' => (string) @$s['domain'], 'address' => (string) @$s['address']);
	}
	return array('name' => (string) @$doc['site_name'], 'domain' => (string) @$doc['site_domain'], 'address' => (string) @$doc['site_address']);
}

/**
 * Newer release for the signed-in admin, or NULL.
 * Also restores a backup when a previous update stopped halfway.
 *
 * @return array{version: string, url: string, notes: string}|null
 */
function release_notice()
{
	if ( ! is_admin())
	{
		return NULL;
	}

	$CI = get_instance();
	$CI->load->library('release_updater');
	$CI->release_updater->recover_if_needed();
	$CI->load->library('update_check');

	return $CI->update_check->available();
}
