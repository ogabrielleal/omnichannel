# Secrets Management

## Regra

Nenhum segredo real entra em PHP, JS, SQL versionado, documentação ou ZIP de distribuição. A exceção é valor público/configuração não secreta, como a chave PIX comercial definida pelo proprietário.

## `.env`

O `setup.php` cria `.env`, tenta aplicar modo `0600` e cria `storage/installed.lock`. O Apache bloqueia dotfiles. O ZIP contém somente `.env.example`.

Variáveis mínimas validadas no bootstrap:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=<64 hex ou segredo >=32 chars>
APP_URL=https://erp.exemplo.com
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
FORCE_HTTPS=true
CSP_MODE=enforce
```

`EnvSchema` falha fechado em produção para URL não HTTPS, chave curta, debug ativo ou configuração inválida.

## Banco

Quando a hospedagem permitir, use duas credenciais:

- instalador/migration: DDL apenas durante release;
- runtime: `SELECT, INSERT, UPDATE, DELETE` e nada de `DROP/ALTER/CREATE USER`.

Modelo em `database/mysql-security-baseline.sql`.

## Rotação

1. Criar nova credencial no provedor.
2. Atualizar `.env` fora do repositório.
3. Validar conexão/health.
4. Revogar a credencial anterior.
5. Registrar a rotação em operação, sem registrar o valor do segredo.
