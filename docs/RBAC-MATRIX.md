# Matriz RBAC formal

A UI pode ocultar menus, mas a autorização de verdade ocorre no backend. O tenant é aplicado junto ao vínculo `user_roles` e `role_permissions`.

| Papel | Dashboard | Produtos | Estoque | Financeiro | Operar PDV | Auditar Caixa | Usuários | Fiscal | Delivery Gestão | Entregador | CRM | Configurações |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| MASTER | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| GERENTE | ✓ | ✓ | ✓ | ✓ | — | ✓ | — | leitura | ✓ | — | ✓ | — |
| OPERADOR_CAIXA | ✓ | leitura | — | — | ✓ | — | — | — | — | — | — | — |
| FISCAL_LOJA | ✓ | leitura | — | — | — | ✓ | — | — | ✓ | — | — | — |
| ESTOQUISTA | ✓ | ✓ | ✓ | — | — | — | — | — | — | — | — | — |
| ENTREGADOR | — | — | — | — | — | — | — | — | — | ✓ | — | — |
| CONTADOR | ✓ | — | — | ✓ | — | — | — | ✓ | — | — | — | — |

`MASTER` recebe `*`. Os demais recebem códigos explícitos. O proprietário do SaaS usa `saas_admins` e `SaasAuth`, fora desta matriz e fora das sessões do tenant.

## Regras de implementação

```php
Auth::requireLogin();
Auth::requirePermission('finance.manage');
$empresaId = TenantContext::requireId();
```

Nunca confiar em `role_id`, `empresa_id` ou permissão enviados pelo browser. Ao atribuir uma role, consultar `roles WHERE id=:role AND empresa_id=:empresa` antes de gravar.

## Mudança de permissão

Toda mudança de matriz deve alterar: PRD, seed do setup/provisionamento, menu, backend, teste e audit log quando sensível.
