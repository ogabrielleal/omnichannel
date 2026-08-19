# Arquitetura modular e Feature Flags

## Componentes

- `saas_features`: catálogo de módulos.
- `saas_plan_features`: padrão do plano.
- `saas_company_features`: override por cliente.
- `FeatureFlags::enabled/require`: decisão no backend.
- `/saas/?page=features`: administração auditável.

Precedência: override do cliente > configuração do plano > default da feature.

## Exemplo

```php
FeatureFlags::require('delivery', $empresaId);
```

A UI também consulta o flag para não mostrar telas indisponíveis, mas isso é conveniência. O backend permanece obrigatório.

## Flags iniciais

`pdv`, `inventory`, `finance`, `delivery`, `fiscal`, `crm`, `integrations`.

## Regra de segurança

Feature flag decide disponibilidade comercial/técnica. RBAC decide quem pode executar a ação. Uma operação só deve ocorrer quando todos os gates aplicáveis forem satisfeitos.
