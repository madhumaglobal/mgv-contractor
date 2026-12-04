<?php
/**
 * Migration 003 back-fill test (CI-016). Runs on the *_test database only:
 * reset, seed demo data (issued documents, company GSTIN empty), step back to
 * version 2, run 003, and check that issued documents got the seller
 * snapshot with "INVOICE" and no GSTIN while drafts stay live.
 * Usage: DB_NAME=site_billing_test php tests/migration.php
 */
$root = dirname(__DIR__);
foreach (@file($root.'/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array() as $line)
{
	if ($line[0] !== '#' && strpos($line, '=') !== FALSE)
	{
		list($k, $v) = array_map('trim', explode('=', $line, 2));
		if (getenv($k) === FALSE) putenv("$k=".trim($v, '"\''));
	}
}
$db = getenv('DB_NAME') ?: '';
if ( ! preg_match('/_test$/', $db)) { fwrite(STDERR, "DB_NAME must end in _test\n"); exit(1); }
$pass = 0; $fail = 0;
function ok($name, $cond, $detail = '') { global $pass, $fail; if ($cond) { $pass++; echo "  ok   $name\n"; } else { $fail++; echo "  FAIL $name  [".json_encode($detail)."]\n"; } }
function cli($args) { global $root; exec('php '.escapeshellarg($root.'/public/index.php').' cli '.$args.' 2>&1', $out, $rc); if ($rc) { fwrite(STDERR, implode("\n", $out)."\n"); exit(1); } }

echo "Migration 003 back-fill\n";
cli('reset_test_db'); cli('seed demo'); cli('migrate_test_db 2');
$m = new mysqli(getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_USER') ?: '', getenv('DB_PASS') ?: '', $db, (int) (getenv('DB_PORT') ?: 3306));
$m->set_charset('utf8mb4');
$one = function ($sql) use ($m) { $r = $m->query($sql); $row = $r->fetch_row(); return $row ? $row[0] : NULL; };
ok('at version 2 there is no seller_snapshot column', (int) $one("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'invoices' AND column_name = 'seller_snapshot'") === 0);
$m->query("UPDATE settings SET value = '' WHERE name = 'company_gstin'");
$m->query("UPDATE settings SET value = 'Backfill Seller TEST' WHERE name = 'company_name'");
$m->query("UPDATE settings SET value = 'BKFL0000001' WHERE name = 'bank_ifsc'");
$issued_inv = (int) $one("SELECT COUNT(*) FROM invoices WHERE issued_at IS NOT NULL");
$issued_q = (int) $one("SELECT COUNT(*) FROM quotations WHERE issued_at IS NOT NULL");
ok('demo data has issued invoices and quotations', $issued_inv > 0 && $issued_q > 0, array($issued_inv, $issued_q));
cli('migrate');
ok('migrated to version 3', (int) $one('SELECT MAX(version) FROM migrations') === 3);
ok('every issued invoice back-filled as "INVOICE"', (int) $one("SELECT COUNT(*) FROM invoices WHERE issued_at IS NOT NULL AND doc_title = 'INVOICE'") === $issued_inv);
ok('back-filled invoices have no seller GSTIN', (int) $one("SELECT COUNT(*) FROM invoices WHERE issued_at IS NOT NULL AND (seller_gstin IS NULL OR seller_gstin <> '')") === 0);
ok('back-fill copied the current company name and bank details', (int) $one("SELECT COUNT(*) FROM invoices WHERE issued_at IS NOT NULL AND JSON_VALUE(seller_snapshot, '$.company_name') = 'Backfill Seller TEST' AND JSON_VALUE(seller_snapshot, '$.bank_ifsc') = 'BKFL0000001'") === $issued_inv);
ok('issued quotations back-filled as "QUOTATION"', (int) $one("SELECT COUNT(*) FROM quotations WHERE issued_at IS NOT NULL AND doc_title = 'QUOTATION' AND seller_snapshot IS NOT NULL") === $issued_q);
ok('site snapshot back-filled', (int) $one("SELECT COUNT(*) FROM invoices WHERE issued_at IS NOT NULL AND JSON_VALUE(site_snapshot, '$.name') IS NOT NULL") === $issued_inv);
ok('drafts are not snapshotted (they print live settings)', (int) $one("SELECT COUNT(*) FROM invoices WHERE issued_at IS NULL AND (seller_snapshot IS NOT NULL OR doc_title IS NOT NULL)") === 0
	&& (int) $one("SELECT COUNT(*) FROM quotations WHERE issued_at IS NULL AND seller_snapshot IS NOT NULL") === 0);
cli('migrate_test_db 2');
ok('003 rolls back cleanly', (int) $one("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'quotations' AND column_name IN ('seller_snapshot', 'seller_gstin', 'doc_title', 'site_snapshot')") === 0);
cli('migrate');
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
