<?php
/**
 * Framework-free unit tests for the money logic.
 *   php tests/unit.php
 */
define('BASEPATH', __DIR__);
function &get_instance() { static $o; if ( ! $o) { $o = new stdClass(); $o->Setting_model = new class { public function get($k, $d = '') { return $d; } }; } return $o; }
require __DIR__.'/../application/helpers/app_helper.php';
require __DIR__.'/../application/libraries/Gst_calc.php';
require __DIR__.'/../application/libraries/Billing_rules.php';
require __DIR__.'/../application/helpers/MY_form_helper.php';
// Minimal stand-ins for CI's form_open/form_close (the real ones need a CI instance);
// they use the app's _attributes_to_string override exactly as CI does.
function form_open($action, $attributes = array()) { return '<form action="'.$action.'"'._attributes_to_string($attributes).' method="post">'; }
function form_close() { return '</form>'; }

$pass = 0; $fail = 0;
function check($name, $got, $want)
{
	global $pass, $fail;
	if ($got === $want) { $pass++; echo "  ok   $name\n"; }
	else { $fail++; echo "  FAIL $name\n       got:  ".var_export($got, TRUE)."\n       want: ".var_export($want, TRUE)."\n"; }
}

echo "Indian number format\n";
check('0', inr_number(0), '0.00');
check('999', inr_number(999), '999.00');
check('1000', inr_number(1000), '1,000.00');
check('100000 (1 lakh)', inr_number(100000), '1,00,000.00');
check('12345678.9', inr_number(12345678.9), '1,23,45,678.90');
check('negative', inr_number(-1234567), '-12,34,567.00');
check('rounding .005', inr_number(1.005), '1.01');
check('symbol', inr(250000), '₹2,50,000.00');
check('neg symbol', inr(-50, 'Rs.'), '-Rs.50.00');

echo "Amount in words\n";
check('47200', amount_in_words(47200), 'Forty Seven Thousand Two Hundred Rupees Only');
check('1,23,45,678.50', amount_in_words(12345678.5), 'One Crore Twenty Three Lakh Forty Five Thousand Six Hundred Seventy Eight Rupees and Fifty Paise Only');
check('0', amount_in_words(0), 'Zero Rupees Only');

echo "GSTIN\n";
check('valid', is_valid_gstin('23AAAAA0000A1Z5'), TRUE);
check('lowercase invalid', is_valid_gstin('23aaaaa0000a1z5'), FALSE);
check('short', is_valid_gstin('23AAAAA0000A1Z'), FALSE);

echo "GST calculation\n";
$g = new Gst_calc();
$items = array(
	array('description' => 'A', 'qty' => 2, 'rate' => 1000, 'gst_rate' => 18),
	array('description' => 'B', 'qty' => 1, 'rate' => 500, 'gst_rate' => 5),
);
$r = $g->compute($items, 250, FALSE);
$t = $r['totals'];
check('subtotal', $t['subtotal'], 2500.0);
check('discount', $t['discount'], 250.0);
check('taxable', $t['taxable_amount'], 2250.0);
check('line1 taxable (pro-rata)', $r['lines'][0]['taxable_amount'], 1800.0);
check('line2 taxable (remainder)', $r['lines'][1]['taxable_amount'], 450.0);
check('tax total', $t['tax_total'], 346.5);
check('intra CGST', $t['cgst'], 173.25);
check('intra SGST', $t['sgst'], 173.25);
check('intra IGST', $t['igst'], 0.0);
check('total', $t['total'], 2596.5);

$r2 = $g->compute($items, 250, TRUE)['totals'];
check('inter IGST', $r2['igst'], 346.5);
check('inter CGST', $r2['cgst'], 0.0);
check('inter total', $r2['total'], 2596.5);

$odd = $g->compute(array(array('description' => 'x', 'qty' => 1, 'rate' => 100.01, 'gst_rate' => 18)), 0, FALSE)['totals'];
check('odd paise split sums', round($odd['cgst'] + $odd['sgst'], 2), $odd['tax_total']);
check('odd paise tax', $odd['tax_total'], 18.0);

$cap = $g->compute(array(array('description' => 'x', 'qty' => 1, 'rate' => 100, 'gst_rate' => 18)), 500, FALSE)['totals'];
check('discount capped at subtotal (model guard)', $cap['discount'], 100.0);

$three = $g->compute(array(
	array('description' => 'a', 'qty' => 1, 'rate' => 333.33, 'gst_rate' => 18),
	array('description' => 'b', 'qty' => 1, 'rate' => 333.33, 'gst_rate' => 12),
	array('description' => 'c', 'qty' => 1, 'rate' => 333.34, 'gst_rate' => 0),
), 100, FALSE);
check('discount shares sum exactly', round(array_sum(array_column($three['lines'], 'taxable_amount')), 2), 900.0);
$bk = $g->tax_breakup($three['lines'], FALSE);
check('breakup rows', count($bk), 3);
check('breakup tax sums to total', round(array_sum(array_column($bk, 'tax')), 2), $three['totals']['tax_total']);

$qty = $g->compute(array(array('description' => 'x', 'qty' => 120, 'rate' => 450, 'gst_rate' => 18), array('description' => 'y', 'qty' => 1, 'rate' => 25000, 'gst_rate' => 18)), 0, FALSE)['totals'];
check('demo INV-0002 total', $qty['total'], 93220.0);

echo "CI-008 discount larger than subtotal\n";
$one = array(array('description' => 'x', 'qty' => 1, 'rate' => 100, 'gst_rate' => 18));
check('discount 500 on 100 rejected', $g->discount_error($one, 500) !== '', TRUE);
check('discount equal to subtotal allowed', $g->discount_error($one, 100), '');
check('discount 0 allowed', $g->discount_error($one, 0), '');
check('discount 100.01 rejected', $g->discount_error($one, '100.01') !== '', TRUE);

echo "CI-009 discount spread never negative\n";
$free = $g->compute(array(
	array('description' => 'A', 'qty' => 1, 'rate' => 1, 'gst_rate' => 18),
	array('description' => 'B', 'qty' => 1, 'rate' => 1, 'gst_rate' => 18),
	array('description' => 'C', 'qty' => 1, 'rate' => 1, 'gst_rate' => 18),
	array('description' => 'Free item', 'qty' => 1, 'rate' => 0, 'gst_rate' => 18),
), 1, FALSE);
check('no negative taxable line', min(array_column($free['lines'], 'taxable_amount')) >= 0, TRUE);
check('free line taxable is 0', $free['lines'][3]['taxable_amount'], 0.0);
check('taxable sums to 2.00', round(array_sum(array_column($free['lines'], 'taxable_amount')), 2), 2.0);
check('header taxable 2.00', $free['totals']['taxable_amount'], 2.0);
$big = $g->compute(array(
	array('description' => 'small', 'qty' => 1, 'rate' => 0.01, 'gst_rate' => 0),
	array('description' => 'big', 'qty' => 1, 'rate' => 999.99, 'gst_rate' => 18),
), 0.03, FALSE);
check('remainder goes to largest line', $big['lines'][0]['taxable_amount'] >= 0 && round(array_sum(array_column($big['lines'], 'taxable_amount')), 2) === 999.97, TRUE);

echo "CI-010 odd paisa goes to SGST (README)\n";
$p = $g->compute(array(array('description' => 'x', 'qty' => 1, 'rate' => 0.10, 'gst_rate' => 5)), 0, FALSE)['totals'];
check('0.10 @5%: tax 0.01', $p['tax_total'], 0.01);
check('0.10 @5%: CGST 0.00', $p['cgst'], 0.0);
check('0.10 @5%: SGST 0.01', $p['sgst'], 0.01);
check('split 206.33 -> 103.16 / 103.17', Gst_calc::split(206.33), array(103.16, 103.17));
check('split even', Gst_calc::split(18.0), array(9.0, 9.0));
$mix = $g->compute(array(
	array('description' => 'a', 'qty' => 1, 'rate' => 0.10, 'gst_rate' => 5),
	array('description' => 'b', 'qty' => 1, 'rate' => 0.10, 'gst_rate' => 12),
), 0, FALSE);
$bk = $g->tax_breakup($mix['lines'], FALSE);
check('header CGST = sum of per-rate CGST', $mix['totals']['cgst'], round(array_sum(array_column($bk, 'cgst')), 2));
check('header SGST = sum of per-rate SGST', $mix['totals']['sgst'], round(array_sum(array_column($bk, 'sgst')), 2));
check('per-rate SGST >= CGST', count(array_filter($bk, function ($b) { return $b['sgst'] < $b['cgst']; })), 0);
$readme = file_get_contents(__DIR__.'/../README.md');
check('README documents odd paisa to SGST', strpos($readme, 'odd paisa') !== FALSE && strpos($readme, 'goes to SGST') !== FALSE, TRUE);

echo "CI-001 site move blocked once documents are issued\n";
check('fresh site may move', Billing_rules::site_move_block_reason(array('issued_quotations' => 0, 'issued_invoices' => 0, 'payments' => 0)), '');
check('issued invoice blocks move', strpos(Billing_rules::site_move_block_reason(array('issued_invoices' => 1)), 'cannot be moved') !== FALSE, TRUE);
check('sent quotation blocks move', Billing_rules::site_move_block_reason(array('issued_quotations' => 2)) !== '', TRUE);
check('payment blocks move', Billing_rules::site_move_block_reason(array('payments' => 1)) !== '', TRUE);

echo "CI-002 site change blocked once invoices/payments exist\n";
check('invoice with payments keeps its site', Billing_rules::site_change_block_reason('invoice', array('payments' => 1)) !== '', TRUE);
check('expense on billed site keeps its site', Billing_rules::site_change_block_reason('expense', array('issued_invoices' => 3, 'payments' => 0)) !== '', TRUE);
check('nothing issued: change allowed', Billing_rules::site_change_block_reason('expense', array('issued_invoices' => 0, 'payments' => 0)), '');

echo "CI-003 issued documents locked\n";
foreach (array('unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled') as $st)
{
	check("invoice $st not editable", Billing_rules::invoice_editable($st), FALSE);
}
check('draft invoice editable', Billing_rules::invoice_editable('draft'), TRUE);
foreach (array('sent', 'accepted', 'rejected', 'expired') as $st)
{
	check("quotation $st not editable", Billing_rules::quotation_editable($st, NULL), FALSE);
}
check('draft quotation editable', Billing_rules::quotation_editable('draft', NULL), TRUE);
check('converted draft quotation not editable', Billing_rules::quotation_editable('draft', 9), FALSE);
$qs = array('draft', 'sent', 'accepted', 'rejected', 'expired');
check('sent -> accepted allowed', Billing_rules::quotation_status_allowed('sent', 'accepted', NULL, $qs), TRUE);
check('sent -> draft refused', Billing_rules::quotation_status_allowed('sent', 'draft', NULL, $qs), FALSE);
check('converted -> anything refused', Billing_rules::quotation_status_allowed('accepted', 'rejected', 5, $qs), FALSE);
check('rejected -> accepted refused', Billing_rules::quotation_status_allowed('rejected', 'accepted', NULL, $qs), FALSE);
check('expired -> accepted refused', Billing_rules::quotation_status_allowed('expired', 'accepted', NULL, $qs), FALSE);
check('draft -> accepted refused (send first)', Billing_rules::quotation_status_allowed('draft', 'accepted', NULL, $qs), FALSE);
check('sent -> rejected allowed', Billing_rules::quotation_status_allowed('sent', 'rejected', NULL, $qs), TRUE);
check('rejected -> sent allowed (re-send)', Billing_rules::quotation_status_allowed('rejected', 'sent', NULL, $qs), TRUE);
check('unknown status refused', Billing_rules::quotation_status_allowed('draft', 'paid', NULL, $qs), FALSE);
check('date must stay in number year', Billing_rules::number_year_error('INV-2026-0017', '2025-03-01') !== '', TRUE);
check('same year ok', Billing_rules::number_year_error('INV-2026-0017', '2026-12-31'), '');

echo "CI-004 attributes escaped\n";
$payload = 'QAXSS<img src=x onerror=alert(1)>"\'><svg onload=alert(2)>';
$html = delete_button('categories/delete/9', 'Delete category '.$payload.'?');
check('no raw <svg in delete form', stripos($html, '<svg') === FALSE, TRUE);
check('no raw <img in delete form', stripos($html, '<img') === FALSE, TRUE);
check('quote escaped in data-confirm', strpos($html, 'data-confirm="Delete category QAXSS&lt;img src=x onerror=alert(1)&gt;&quot;&#039;&gt;&lt;svg onload=alert(2)&gt;?"') !== FALSE, TRUE);
check('attribute name sanitised', _attributes_to_string(array('a" onclick="x' => 'v')), ' aonclickx="v"');

echo "CI-005 post-login redirect\n";
foreach (array('//2130706433/qa', '//x', '/\\evil', '\\\\evil', 'https://evil.example', '/dashboard', 'a//b', '', 'clients?x=1') as $n)
{
	check('next '.var_export($n, TRUE).' -> dashboard', Billing_rules::safe_next($n), 'dashboard');
}
check('next invoices/7 kept', Billing_rules::safe_next('invoices/7'), 'invoices/7');
check('next print-view kept', Billing_rules::safe_next('invoices/print-view/7'), 'invoices/print-view/7');

echo "CI-011 upload limit\n";
check('2M php limit wins', Billing_rules::upload_limit(5242880, '2M', '8M'), 2097152);
check('app 5 MB wins', Billing_rules::upload_limit(5242880, '6M', '8M'), 5242880);
check('post_max_size counted', Billing_rules::upload_limit(5242880, '64M', '3M'), 3145728);
check('human 5 MB', Billing_rules::human_bytes(5242880), '5 MB');
check('.user.ini allows 5 MB', Billing_rules::upload_limit(5242880, parse_ini_file(__DIR__.'/../public/.user.ini')['upload_max_filesize'], parse_ini_file(__DIR__.'/../public/.user.ini')['post_max_size']), 5242880);

echo "CI-015 payment date\n";
check('before invoice date refused', Billing_rules::payment_date_error('2026-09-01', '2026-10-01', '2026-11-12') !== '', TRUE);
check('future refused', Billing_rules::payment_date_error('2027-06-01', '2026-10-01', '2026-11-12') !== '', TRUE);
check('invalid refused', Billing_rules::payment_date_error('2026-02-30', '2026-01-01', '2026-11-12') !== '', TRUE);
check('same day ok', Billing_rules::payment_date_error('2026-10-01', '2026-10-01', '2026-11-12'), '');
check('today ok', Billing_rules::payment_date_error('2026-11-12', '2026-10-01', '2026-11-12'), '');

echo "CI-016 seller snapshot\n";
check('registered supplier: TAX INVOICE', Billing_rules::doc_title(TRUE, '23AAAAA9999A1Z5'), 'TAX INVOICE');
check('no GSTIN: INVOICE', Billing_rules::doc_title(TRUE, ''), 'INVOICE');
check('blank GSTIN: INVOICE', Billing_rules::doc_title(TRUE, '   '), 'INVOICE');
check('quotation title', Billing_rules::doc_title(FALSE, '23AAAAA9999A1Z5'), 'QUOTATION');
$live = array('company_name' => 'New Co', 'company_gstin' => '23AAAAA9999A1Z5', 'bank_ifsc' => 'NEW0000001', 'company_logo' => 'logo_new.png', 'smtp_password' => 'x');
$snap = json_encode(Billing_rules::seller_from_settings(array('company_name' => 'Old Co', 'company_gstin' => '', 'bank_ifsc' => 'OLD0000001', 'company_logo' => 'logo_old.png')));
check('snapshot keeps only seller keys', array_keys(Billing_rules::seller_from_settings($live)), Billing_rules::SELLER_KEYS);
list($s, $t) = Billing_rules::print_identity(array('issued_at' => '2026-10-01 10:00:00', 'seller_snapshot' => $snap, 'doc_title' => 'INVOICE'), TRUE, $live);
check('issued doc prints snapshot name', $s['company_name'], 'Old Co');
check('issued doc prints snapshot title', $t, 'INVOICE');
check('issued doc prints snapshot bank', $s['bank_ifsc'], 'OLD0000001');
check('issued doc prints snapshot GSTIN (none)', $s['company_gstin'], '');
check('issued doc keeps its logo', $s['company_logo'], 'logo_old.png');
list($s, $t) = Billing_rules::print_identity(array('issued_at' => NULL, 'seller_snapshot' => NULL, 'doc_title' => NULL), TRUE, $live);
check('draft prints live name', $s['company_name'], 'New Co');
check('draft prints live title', $t, 'TAX INVOICE');
list($s, $t) = Billing_rules::print_identity(array('issued_at' => '2026-10-01', 'seller_snapshot' => $snap, 'doc_title' => ''), TRUE, $live);
check('missing title falls back to snapshot GSTIN', $t, 'INVOICE');

echo "CI-017 POST over post_max_size\n";
check('over limit, empty body: too large', Billing_rules::post_too_large('POST', 9500000, '8M', 0, 0), TRUE);
check('under limit: normal', Billing_rules::post_too_large('POST', 5000000, '8M', 0, 0), FALSE);
check('fields present: normal (CSRF applies)', Billing_rules::post_too_large('POST', 9500000, '8M', 3, 0), FALSE);
check('files present: normal', Billing_rules::post_too_large('POST', 9500000, '8M', 0, 1), FALSE);
check('GET never', Billing_rules::post_too_large('GET', 9500000, '8M', 0, 0), FALSE);
check('no content length: normal (token-less POST still 403)', Billing_rules::post_too_large('POST', 0, '8M', 0, 0), FALSE);
check('post_max_size 0 (unlimited): normal', Billing_rules::post_too_large('POST', 9500000, '0', 0, 0), FALSE);
check('target is same path', Billing_rules::too_large_target('/expenses/create?site_id=3'), '/expenses/create?too_large=1');
check('target edit path', Billing_rules::too_large_target('/expenses/edit/7'), '/expenses/edit/7?too_large=1');
check('no open redirect (//host)', Billing_rules::too_large_target('//evil.example/x'), '/?too_large=1');
check('no open redirect (absolute URL)', Billing_rules::too_large_target('http://evil.example/x'), '/?too_large=1');
check('no backslash trick', Billing_rules::too_large_target('/\\evil.example'), '/?too_large=1');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
