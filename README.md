# ERP Omnichannel SaaS para Varejo e Distribuição

**Versão:** 0.3.0 — DevSecOps Hardening  
**Stack:** PHP 8.4 + MySQL remoto + HTML/CSS/JavaScript nativo + PWA  
**Destino:** Hostoo / Apache, com instalação direta na raiz do domínio ou subdiretório.

A versão 0.3.0 mantém o SaaS comercial 0.2.0 e acrescenta o baseline obrigatório de Arquitetura + DevSecOps: isolamento tenant em profundidade, RBAC tenant-aware, feature flags, validação de segredos/ambiente, observabilidade, security gate, WAF/TLS documentados e estratégia de testes automatizados.

## Fluxo principal

1. `index.php` é a página pública de apresentação e venda.
2. O visitante escolhe um plano e acessa `assinar.php`.
3. O cadastro cria empresa, filial Matriz, perfis RBAC, usuário Master e assinatura `TRIAL` por 2 meses.
4. O cliente usa o ERP normalmente enquanto a assinatura permite acesso.
5. `account/billing.php` mostra plano, uso, período gratuito e cobranças.
6. A mensalidade é gerada em PIX com QR Code, Copia e Cola, valor e TXID.
7. O cliente informa o pagamento; a cobrança passa para `REPORTED`.
8. O administrador SaaS confere e confirma em `/saas/`; a assinatura passa a `ACTIVE`.
9. O cron SaaS atualiza vencimentos, tolerância, suspensão e snapshots de uso.

## Camada SaaS

- página comercial responsiva e orientada a conversão;
- três planos iniciais configuráveis: Essencial, Gestão e Pro;
- dois meses de teste gratuito sem cobrança antecipada;
- self-service de criação de empresa;
- painel de assinatura do cliente;
- PIX estático com valor e TXID por fatura;
- confirmação manual segura de pagamento;
- estados `TRIAL`, `ACTIVE`, `PAST_DUE`, `SUSPENDED` e `CANCELLED`;
- limites de usuários, filiais, produtos e transações mensais;
- bloqueio operacional por assinatura, mantendo a área de cobrança acessível;
- painel SaaS separado do ERP dos clientes;
- clientes, planos, faturas, suspensão/reativação, configurações e auditoria;
- métricas de trials, clientes, recebimentos e MRR estimada;
- snapshots diários de uso.

## PIX

O `setup.php` vem pré-preenchido com a chave informada para o projeto: `75982097699`.

O instalador solicita também:

- tipo da chave;
- nome do recebedor;
- cidade do recebedor.

A camada de cobrança gera o payload PIX e o QR Code, mas **não marca a mensalidade como paga automaticamente**, porque uma chave PIX simples não entrega webhook bancário à aplicação. O cliente informa o pagamento e o administrador SaaS confirma após conferência. A arquitetura já separa o serviço de cobrança para futura integração com PSP/gateway.

## Multi-tenant

O SaaS não usa uma empresa padrão global para operações públicas.

- ERP autenticado: tenant resolvido pela sessão do usuário.
- Delivery: cada empresa possui `slug` próprio.
- URL do delivery: `delivery/?loja=<slug>`.
- Catálogo público e criação de pedido exigem tenant explícito.
- Assinatura é validada antes de novas operações do delivery.
- Produtos, usuários e vendas continuam filtrados por `empresa_id`.

## Core operacional mantido

### Administrativo

- dashboard executivo;
- produtos, categorias, lotes e validades;
- estoque transacional, perdas e inventário;
- entrada/análise de XML;
- contas a pagar/receber, fluxo de caixa e DRE inicial;
- caixas, fechamento cego e sangrias;
- RBAC, usuários e auditoria;
- matriz tributária e monitor fiscal;
- Kanban de delivery;
- CRM e fidelidade;
- configurações de integrações e agente local.

### PDV offline-first

- IndexedDB;
- fila local de vendas;
- sincronização em lote;
- `uuid_local` idempotente;
- baixa transacional de estoque;
- atalhos de teclado;
- leitura inicial de EAN de balança;
- sangria e fechamento.

### Delivery e entregador

- catálogo por tenant;
- reserva temporária de estoque;
- acompanhamento por SSE;
- PIN de entrega;
- PWA do entregador;
- fila, aceite, rota e fechamento diário.

## Recursos ainda dependentes de integração externa

- autorização real NFC-e/NF-e;
- certificado A1 / CSC e homologação SEFAZ;
- SPED oficial;
- TEF/PinPad;
- ESC/POS e balanças RS-232;
- confirmação automática de PIX por webhook;
- conciliação bancária/adquirentes;
- roteirização cartográfica otimizada;
- Redis em produção.

Esses itens não são simulados como concluídos.

## Baseline DevSecOps 0.3.0

- `empresa_id` é o tenant canônico e relações críticas usam FK composta tenant-aware;
- RBAC consulta vínculos de role/permissão no mesmo tenant;
- feature flags por plano e override por cliente em `/saas/?page=features`;
- `EnvSchema` valida configuração de produção e HTTPS;
- CSP com nonce, HSTS, cookies seguros e host allowlist derivada de `APP_URL`;
- logs estruturados com `X-Request-ID` e fila opcional para webhook;
- rate limit no backend e baseline Cloudflare;
- `scripts/security-gate.sh` bloqueia release em regressões de segurança;
- testes MySQL tenant e E2E disponíveis para staging.

## Instalação

1. Extraia o ZIP diretamente em `public_html/` ou em um subdiretório.
2. Não crie pasta `public/` adicional.
3. Ative PHP 8.4 com `PDO`, `pdo_mysql`, `mbstring` e `fileinfo`.
4. Crie um banco MySQL vazio.
5. Acesse `/setup.php`.
6. Informe URL, banco, administrador SaaS, PIX e preços iniciais.
7. O setup cria as 49 tabelas, planos, feature flags, observabilidade e administrador da plataforma.
8. Após concluir, `.env` e `storage/installed.lock` são gravados.
9. Acesse `/saas/login.php` para administrar o SaaS.
10. Acesse `/` para ver a página comercial.

## Crons

Reservas do delivery, recomendado a cada 5 minutos:

```bash
php /caminho/cron/cleanup_reservations.php
```

Manutenção SaaS, recomendado uma vez por hora:

```bash
php /caminho/cron/saas_maintenance.php
```

Envio de observabilidade, quando `ERROR_REPORTING=webhook`, recomendado a cada 1–5 minutos:

```bash
php /caminho/cron/process_observability.php
```

## Estrutura

```text
/
├── index.php                 # landing page
├── assinar.php               # onboarding de cliente
├── setup.php                 # instalação SaaS
├── login.php                 # login do cliente ERP
├── account/billing.php       # assinatura, uso e PIX
├── saas/                     # administração da plataforma
├── admin/                    # ERP do cliente
├── pdv/
├── delivery/
├── entregador/
├── api/
├── app/
├── assets/
├── cron/
├── storage/
├── tests/
└── docs/
```

Comece por `docs/DEVSECOPS-12-PILARES.md`. Consulte também `docs/PRD.md`, `docs/UML-FLUXOS.md`, `docs/RBAC-MATRIX.md`, `docs/MULTITENANCY-RLS.md`, `docs/SECRETS-MANAGEMENT.md`, `docs/FEATURE-FLAGS.md`, `docs/OBSERVABILITY.md`, `docs/TEST-STRATEGY.md`, `docs/SECURITY-GATE.md`, `docs/EDGE-WAF.md` e `docs/TLS-HEADERS.md`.
