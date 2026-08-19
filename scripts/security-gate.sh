#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; cd "$ROOT"
echo '=== ERP Omnichannel Security Gate ==='
bash tests/run.sh
echo '== Inline CSP nonce check =='
if grep -RIn --include='*.php' '<script>' . --exclude-dir=docs --exclude=setup.php | grep -v 'nonce='; then echo '[FAIL] inline script without nonce'; exit 1; else echo '[OK] no un-nonced inline scripts'; fi

echo '== High-risk secret patterns =='
PATTERN='-----BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY-----|AKIA[0-9A-Z]{16}|gh[pousr]_[A-Za-z0-9]{30,}|sk_live_[A-Za-z0-9]{16,}'
if grep -RInE --exclude=security-gate.sh --exclude-dir=.git --exclude='*.zip' --exclude='*.sha256' -- "$PATTERN" .; then echo '[FAIL] probable secret detected'; exit 1; else echo '[OK] no known high-risk secret pattern'; fi

echo '== Dependency audit when lockfiles exist =='
if [[ -f composer.lock ]]; then command -v composer >/dev/null || { echo '[FAIL] composer.lock exists but composer unavailable'; exit 1; }; composer audit --no-interaction; else echo '[SKIP] no composer.lock'; fi
if [[ -f package-lock.json ]]; then command -v npm >/dev/null || { echo '[FAIL] package-lock exists but npm unavailable'; exit 1; }; npm audit --audit-level=high; else echo '[SKIP] no root package-lock.json'; fi

if [[ -n "${TEST_DB_DSN:-}" ]]; then ALLOW_DESTRUCTIVE_TEST_DB="${ALLOW_DESTRUCTIVE_TEST_DB:-}" php tests/integration/mysql_tenant.php; else echo '[SKIP] MySQL integration: TEST_DB_DSN not set'; fi
if [[ -n "${TEST_BASE_URL:-}" ]]; then bash tests/e2e/http-smoke.sh; else echo '[SKIP] E2E HTTP: TEST_BASE_URL not set'; fi

echo 'SECURITY GATE PASSED'
