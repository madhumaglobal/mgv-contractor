<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pure business rules (no database, no CI instance), so they can be unit
 * tested directly. Controllers and models call these instead of repeating
 * the conditions.
 */
class Billing_rules
{
	/** Settings frozen onto a document when it is issued (CI-016). */
	const SELLER_KEYS = array('company_name', 'company_address', 'company_city', 'company_pincode', 'company_state',
		'company_gstin', 'company_pan', 'company_phone', 'company_email', 'company_website', 'company_logo',
		'bank_account_name', 'bank_name', 'bank_branch', 'bank_account_number', 'bank_ifsc', 'upi_id');

	/** Seller block from a name => value settings map (missing keys become ''). */
	public static function seller_from_settings(array $settings)
	{
		$out = array();
		foreach (self::SELLER_KEYS as $k)
		{
			$out[$k] = isset($settings[$k]) ? (string) $settings[$k] : '';
		}
		return $out;
	}

	/** Printed heading: a registered supplier issues a TAX INVOICE, otherwise an INVOICE. */
	public static function doc_title($is_invoice, $company_gstin)
	{
		return $is_invoice ? (trim((string) $company_gstin) !== '' ? 'TAX INVOICE' : 'INVOICE') : 'QUOTATION';
	}

	/**
	 * Seller and title to print: the snapshot on an issued document, the
	 * current settings on a draft. Returns array(seller array, title).
	 */
	public static function print_identity(array $doc, $is_invoice, array $live_settings)
	{
		if ( ! empty($doc['issued_at']) && ! empty($doc['seller_snapshot']))
		{
			$seller = self::seller_from_settings((array) json_decode($doc['seller_snapshot'], TRUE));
			return array($seller, $doc['doc_title'] ?: self::doc_title($is_invoice, $seller['company_gstin']));
		}
		$seller = self::seller_from_settings($live_settings);
		return array($seller, self::doc_title($is_invoice, $seller['company_gstin']));
	}

	/** Server-side "file too large": POST body dropped by PHP because it exceeded post_max_size (CI-017). */
	public static function post_too_large($method, $content_length, $post_max_size, $post_count, $files_count)
	{
		$limit = self::ini_bytes($post_max_size);
		return strtoupper((string) $method) === 'POST' && $limit > 0 && (int) $content_length > $limit
			&& (int) $post_count === 0 && (int) $files_count === 0;
	}

	/** Same-path GET target with too_large=1 (never another host). */
	public static function too_large_target($request_uri)
	{
		$uri = (string) $request_uri;
		$path = ($uri !== '' && $uri[0] === '/' && substr($uri, 0, 2) !== '//') ? (string) parse_url('http://x'.$uri, PHP_URL_PATH) : '';
		if ($path === '' OR $path[0] !== '/' OR strpos($path, '//') !== FALSE OR strpos($path, '\\') !== FALSE)
		{
			$path = '/';
		}
		return $path.'?too_large=1';
	}

	/** Invoices are editable only while they are drafts. */
	public static function invoice_editable($status)
	{
		return $status === 'draft';
	}

	/** Quotations are editable only while draft and not converted. */
	public static function quotation_editable($status, $converted_invoice_id)
	{
		return $status === 'draft' && empty($converted_invoice_id);
	}

	/**
	 * Allowed quotation status change. Converted quotations are frozen; once a
	 * quotation has left draft it cannot go back to draft (that would reopen
	 * editing of a document the client has already seen).
	 */
	public static function quotation_status_allowed($from, $to, $converted_invoice_id, array $statuses)
	{
		if ( ! in_array($to, $statuses, TRUE) OR ! empty($converted_invoice_id) OR $from === $to)
		{
			return FALSE;
		}
		if ($to === 'accepted' && $from !== 'sent')
		{
			return FALSE; // only a sent quotation can be accepted (not draft, expired or rejected)
		}
		return ! ($to === 'draft' && $from !== 'draft');
	}

	/**
	 * Why a site cannot move to another client, or '' when it can.
	 * $c = array('issued_quotations' => n, 'issued_invoices' => n, 'payments' => n)
	 */
	public static function site_move_block_reason(array $c)
	{
		$parts = array();
		if ( ! empty($c['issued_invoices'])) $parts[] = $c['issued_invoices'].' issued or cancelled invoice(s)';
		if ( ! empty($c['issued_quotations'])) $parts[] = $c['issued_quotations'].' sent/accepted/closed quotation(s)';
		if ( ! empty($c['payments'])) $parts[] = $c['payments'].' payment(s)';
		if ( ! $parts) return '';
		return 'This site cannot be moved to another client because it has '.implode(', ', $parts)
			.'. Issued documents keep the buyer they were issued to. Create a new site under the other client instead.';
	}

	/**
	 * Why a document's (or expense's) site cannot change, or '' when it can.
	 * $c = array('issued_invoices' => n, 'payments' => n) for the record or site concerned.
	 */
	public static function site_change_block_reason($what, array $c)
	{
		$parts = array();
		if ( ! empty($c['issued_invoices'])) $parts[] = 'issued invoices';
		if ( ! empty($c['payments'])) $parts[] = 'payments';
		if ( ! $parts) return '';
		return 'The site of this '.$what.' cannot be changed because its current site already has '.implode(' and ', $parts)
			.', which would change that site\'s reported profit. Delete it and add it again on the right site (admin).';
	}

	/** Payment date must be a valid date, not before the invoice date and not in the future. */
	public static function payment_date_error($date, $invoice_date, $today)
	{
		if ( ! is_string($date) OR ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) OR ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)))
		{
			return 'The Payment date must be a valid date.';
		}
		if ($date < $invoice_date)
		{
			return 'The Payment date cannot be before the invoice date ('.$invoice_date.').';
		}
		if ($date > $today)
		{
			return 'The Payment date cannot be in the future.';
		}
		return '';
	}

	/** A document's date must stay in the year printed in its number (e.g. INV-2026-0007). */
	public static function number_year_error($number, $date)
	{
		if ( ! preg_match('/-(\d{4})-\d+$/', (string) $number, $m))
		{
			return '';
		}
		return substr((string) $date, 0, 4) === $m[1] ? ''
			: 'The date must stay in '.$m[1].' because the number '.$number.' belongs to that year. Create a new document for another year.';
	}

	/** Post-login redirect target: a local app path like "invoices/7", else "dashboard". */
	public static function safe_next($next)
	{
		$next = (string) $next;
		if ($next === '' OR ! preg_match('#^[a-z0-9][a-z0-9_\-]*(/[a-z0-9_\-]+)*$#i', $next))
		{
			return 'dashboard';
		}
		return $next;
	}

	/** "2M", "512K", "1G" or bytes → bytes. */
	public static function ini_bytes($v)
	{
		$v = trim((string) $v);
		if ($v === '') return 0;
		$n = (float) $v;
		switch (strtolower(substr($v, -1)))
		{
			case 'g': $n *= 1024;
			// no break
			case 'm': $n *= 1024;
			// no break
			case 'k': $n *= 1024;
		}
		return (int) $n;
	}

	/** Real receipt limit in bytes: the smallest of the app limit and PHP's upload/post limits. */
	public static function upload_limit($app_bytes, $upload_max_filesize, $post_max_size)
	{
		$limits = array((int) $app_bytes);
		foreach (array($upload_max_filesize, $post_max_size) as $ini)
		{
			$b = self::ini_bytes($ini);
			if ($b > 0) $limits[] = $b;
		}
		return min($limits);
	}

	public static function human_bytes($b)
	{
		return $b >= 1048576 ? rtrim(rtrim(number_format($b / 1048576, 1, '.', ''), '0'), '.').' MB' : round($b / 1024).' KB';
	}
}
