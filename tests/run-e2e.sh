#!/usr/bin/env bash
# Resets the *_test database, seeds it without demo data, serves on :8081 and runs tests/e2e.py.
# Requires: PHP 8.1+, MySQL/MariaDB with a DB named <DB_NAME>_test reachable with the .env credentials,
# Python 3 + playwright (pip install playwright && playwright install chromium).
set -euo pipefail
cd "$(dirname "$0")/.."
export DB_NAME="${TEST_DB_NAME:-site_billing_test}"
export APP_URL="http://127.0.0.1:8081/"
export CI_ENV=testing
php tests/unit.php
php tests/migration.php   # uses (and resets) the same *_test database first
php public/index.php cli reset_test_db
PW=$(php public/index.php cli seed nodemo | sed -n 's/^ADMIN_PASSWORD=//p')
php -d upload_max_filesize=6M -d post_max_size=8M -d display_errors=0 -d log_errors=1 -S 127.0.0.1:8081 -t public server.php > /tmp/sb-e2e-server.log 2>&1 &
SRV=$!
trap 'kill $SRV 2>/dev/null || true' EXIT
sleep 1
E2E_PASSWORD="$PW" python3 tests/e2e.py
# CI-022 layout checks on demo data (same server, demo-seeded test database)
php public/index.php cli reset_test_db
PW=$(php public/index.php cli seed demo | sed -n 's/^ADMIN_PASSWORD=//p')
E2E_PASSWORD="$PW" python3 tests/layout_demo.py
