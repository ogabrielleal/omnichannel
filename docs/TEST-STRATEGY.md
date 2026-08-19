# Estratégia de testes

## Pirâmide

### Unitários
Helpers, PIX/CRC, normalizações, Env e regras puras. Executados em todo gate.

### Estáticos de segurança
Schema multi-tenant, CSP/headers, proteção de arquivos, seeds de feature flags, uso de `empresa_id` nos writes críticos e ausência de segredos conhecidos.

### Integração MySQL
`tests/integration/mysql_tenant.php` é opt-in porque destrói dados no banco de teste informado. Deve usar banco vazio/dedicado. Valida schema e tenta associação cruzada de tenant, que precisa falhar no SGBD.

### E2E HTTP
`tests/e2e/http-smoke.sh` é opt-in via `TEST_BASE_URL`. Valida landing/redirect, headers e bloqueio de caminhos internos. Para fluxos autenticados, acrescentar usuário de homologação separado.

## Execução local

```bash
bash tests/run.sh
bash scripts/security-gate.sh
```

Integração:

```bash
TEST_DB_DSN='mysql:host=...;dbname=erp_test;charset=utf8mb4' \
TEST_DB_USER='...' TEST_DB_PASS='...' php tests/integration/mysql_tenant.php
```

E2E:

```bash
TEST_BASE_URL='https://staging.exemplo.com' bash tests/e2e/http-smoke.sh
```

## Gate mínimo

Nenhum release é empacotado quando lint, unit, static security ou tenant static falham. Integração/E2E tornam-se obrigatórios no CI de staging quando as credenciais de teste existirem.
