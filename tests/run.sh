#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
echo "== PHP lint =="
while IFS= read -r -d '' f; do php -l "$f" >/dev/null; echo "[OK] $f"; done < <(find . -name '*.php' -print0)
echo "== JavaScript syntax =="
while IFS= read -r -d '' f; do node --check "$f"; echo "[OK] $f"; done < <(find assets local-agent-node pdv delivery entregador -name '*.js' -print0)
echo "== JSON manifests =="
node -e "JSON.parse(require('fs').readFileSync('pdv/manifest.webmanifest','utf8'));JSON.parse(require('fs').readFileSync('delivery/manifest.webmanifest','utf8'));JSON.parse(require('fs').readFileSync('entregador/manifest.webmanifest','utf8'));console.log('[OK] manifests')"
echo "== Unit =="
php tests/unit.php
echo "== SaaS =="
php tests/saas.php

echo "== Schema =="
php tests/schema.php
echo "== Security static =="
php tests/security.php
echo "== Tenant static =="
php tests/tenant_static.php
echo "== Critical files =="
for f in setup.php index.php assinar.php login.php account/billing.php saas/login.php saas/index.php admin/index.php pdv/index.php delivery/index.php entregador/index.php api/pdv/sync.php app/Installer/schema.sql .htaccess; do test -f "$f"; echo "[OK] $f"; done
grep -q 'RewriteRule ^(?:app|storage|tests|cron|docs|database|deploy|scripts' .htaccess && echo "[OK] internal paths protected"
echo "ALL TESTS PASSED"
