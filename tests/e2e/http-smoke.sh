#!/usr/bin/env bash
set -euo pipefail
: "${TEST_BASE_URL:?Set TEST_BASE_URL=https://staging.example.com}"
BASE="${TEST_BASE_URL%/}"
echo "== Public page =="
curl -fsS -o /dev/null "$BASE/"
echo "[OK] landing reachable"
echo "== Security headers =="
H="$(mktemp)"; trap 'rm -f "$H"' EXIT
curl -fsSI "$BASE/" > "$H"
grep -qi '^strict-transport-security:' "$H" && echo '[OK] HSTS' || { echo '[FAIL] HSTS'; exit 1; }
grep -qi '^content-security-policy:' "$H" && echo '[OK] CSP' || { echo '[FAIL] CSP'; exit 1; }
grep -qi '^x-content-type-options: nosniff' "$H" && echo '[OK] nosniff' || { echo '[FAIL] nosniff'; exit 1; }
echo "== Internal path blocked =="
code="$(curl -sS -o /dev/null -w '%{http_code}' "$BASE/app/bootstrap.php")"; [[ "$code" == "403" || "$code" == "404" ]] || { echo "[FAIL] /app exposed ($code)"; exit 1; }; echo "[OK] /app blocked ($code)"
