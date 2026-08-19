# Camada SaaS — base 0.2.0, endurecida na 0.3.0

## Visão geral

A camada introduzida na 0.2.0 transforma o ERP em uma plataforma multiempresa comercial. Cada cliente continua usando as tabelas operacionais filtradas por `empresa_id`, enquanto a plataforma mantém planos, assinaturas, cobranças, uso e auditoria em tabelas SaaS separadas.

## Fluxo comercial

1. `index.php` apresenta o produto e os planos.
2. `assinar.php?plan=...` cria uma nova empresa, filial Matriz, perfis RBAC, usuário Master e assinatura TRIAL.
3. O período de teste termina em `data_de_cadastro + 2 months`.
4. `account/billing.php` permanece acessível mesmo quando a assinatura operacional está vencida.
5. A cobrança gera PIX Copia e Cola com valor e TXID próprios.
6. O cliente pode informar que pagou; a fatura passa de `OPEN` para `REPORTED`.
7. O administrador SaaS confere o crédito e confirma a fatura; a assinatura passa a `ACTIVE` e recebe novo período mensal.
8. O cron `cron/saas_maintenance.php` transforma testes/períodos vencidos em `PAST_DUE` e depois em `SUSPENDED` após o prazo de tolerância.

## Estados da assinatura

- `TRIAL`: período gratuito em andamento.
- `ACTIVE`: mensalidade confirmada e período vigente.
- `PAST_DUE`: vencida, mas ainda dentro do prazo de tolerância quando configurado.
- `SUSPENDED`: acesso operacional bloqueado.
- `CANCELLED`: reservado para encerramento definitivo da assinatura.

## Isolamento de tenants

- Usuários operacionais recebem `empresa_id` na sessão após autenticação.
- Consultas do ERP continuam escopadas por `empresa_id`.
- O portal público de delivery não usa mais a primeira empresa do banco como fallback.
- Cada empresa recebe um `slug` e seu delivery usa `delivery/?loja=<slug>`.
- APIs públicas de catálogo/pedido exigem o slug e validam o estado da assinatura.

## Limites de uso

Os planos possuem limites para usuários, filiais, produtos e vendas/pedidos mensais. Na linha 0.3.0, os limites de usuários, produtos e transações mensais já são bloqueantes; filiais ficam preparadas para aplicação quando o CRUD de filiais for ampliado.

## Painel SaaS

Acesse `saas/login.php`. O painel possui:

- indicadores de clientes, trials e recebimentos;
- clientes e assinaturas;
- troca de plano;
- suspensão e reativação;
- faturas PIX;
- confirmação manual de pagamento;
- edição de preços e limites;
- configuração da chave PIX;
- auditoria das ações do administrador da plataforma.


## CNPJ numérico e alfanumérico
O onboarding aceita tanto o formato histórico exclusivamente numérico quanto o formato alfanumérico de 14 posições. O valor é armazenado normalizado, sem pontuação, preservando letras nas 12 primeiras posições e exigindo os dois dígitos finais numéricos.
