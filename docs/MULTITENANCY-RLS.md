# Multi-tenancy e defesa equivalente a RLS no MySQL

## Decisão arquitetural

`empresa_id` é o tenant_id canônico. Não criar uma coluna concorrente chamada `tenant_id` sem uma migração arquitetural formal.

## Camadas de defesa

1. Sessão autenticada resolve `empresa_id` via `TenantContext`.
2. Endpoints públicos resolvem slug -> `empresa_id`; não existe fallback para “primeira empresa”.
3. Queries tenant-owned usam `WHERE empresa_id=:empresa`.
4. Tabelas-filhas críticas carregam `empresa_id` mesmo quando o pai já o possui.
5. FKs compostas `(foreign_id, empresa_id) -> (id, empresa_id)` bloqueiam associação cruzada no próprio MySQL.
6. Usuário MySQL runtime recebe apenas CRUD; DDL fica fora da credencial de execução quando o provedor permitir.
7. Teste estático `tests/tenant_static.php` e teste MySQL opcional validam regressões.

## Sobre “RLS”

InnoDB possui bloqueio por linha para concorrência (`FOR UPDATE` etc.), mas isso não é autorização por linha. Nesta stack MySQL, a versão 0.3.0 não declara uma política nativa tipo PostgreSQL `CREATE POLICY`; em vez disso usa as camadas acima.

Se um requisito futuro exigir política RLS declarativa no SGBD, a alternativa arquitetural recomendada é avaliar PostgreSQL e migrar a fronteira de tenant para políticas por sessão/claim, sem remover RBAC na aplicação.

## Padrão de query

```php
$tenant = TenantContext::requireId();
$stmt = $pdo->prepare(
    'SELECT id,nome FROM produtos WHERE empresa_id=:empresa AND id=:id'
);
$stmt->execute([':empresa'=>$tenant, ':id'=>$productId]);
```

## Padrão de FK tenant-aware

```sql
UNIQUE KEY uk_produto_id_empresa (id, empresa_id),
CONSTRAINT fk_item_produto_tenant
  FOREIGN KEY (produto_id, empresa_id)
  REFERENCES produtos(id, empresa_id)
```

## Tabelas globais

`permissions`, `saas_plans`, `saas_features`, `saas_settings` e `saas_admins` pertencem à plataforma, não a um tenant. Tabelas de assinatura/fatura possuem `empresa_id` porque ligam plataforma e tenant.
