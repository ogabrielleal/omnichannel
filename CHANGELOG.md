# Changelog

## 0.3.0 — 2026-08-18

- baseline DevSecOps obrigatório baseado em 12 pilares;
- PRD, UML/fluxos, RBAC formal e documentação de threat boundaries;
- `empresa_id` formalizado como tenant canônico;
- `empresa_id` adicionado às relações-filhas críticas e FKs compostas tenant-aware;
- RBAC endurecido com tenant em `user_roles` e `role_permissions`;
- correção de placeholders no Delivery que poderia causar `HY093`;
- status/SSE de pedido público vinculados a UUID + slug da loja;
- CSRF e rate limiting adicionados à criação pública de Delivery;
- feature flags por plano e override por cliente com painel SaaS auditável;
- `EnvSchema`, `APP_KEY`, host validation e HTTPS obrigatório em produção;
- CSP com nonce e endpoint de relatórios, HSTS e headers de segurança;
- ErrorReporter com `X-Request-ID`, redaction, JSONL e fila estruturada;
- worker opcional de observabilidade para webhook HTTPS;
- retenção de rate limits, tentativas de login e eventos enviados;
- baseline MySQL de menor privilégio e baseline Cloudflare/WAF;
- testes estáticos de segurança e tenant;
- teste de integração MySQL destrutivo somente em banco descartável;
- smoke E2E opt-in para staging;
- `scripts/security-gate.sh` e workflow CI;
- schema passa a declarar 49 tabelas.

## 0.2.0 — 2026-08-18

- nova landing page comercial responsiva antes do ERP;
- onboarding self-service de empresas;
- 2 meses grátis por assinatura;
- planos Essencial, Gestão e Pro com preços/limites configuráveis;
- chave PIX padrão `75982097699` no instalador;
- gerador PIX Copia e Cola com valor, TXID e CRC16;
- QR Code de pagamento e confirmação manual;
- painel do cliente para assinatura e consumo;
- painel separado de administração SaaS;
- gestão de clientes, planos, faturas, suspensão e reativação;
- métricas de SaaS e auditoria;
- controle de limite de usuários, produtos e transações mensais;
- gate de assinatura no ERP, PDV e operações autenticadas;
- manutenção SaaS por cron;
- snapshots de uso;
- tenant explícito por slug no Delivery;
- remoção do fallback público para a primeira empresa do banco;
- setup.php refeito para plataforma SaaS;
- schema ampliado de 37 para 45 tabelas;
- testes específicos de SaaS e payload PIX.

## 0.1.0 — 2026-08-18

- estrutura inicial PHP 8.4/Hostoo;
- setup seguro e schema multiempresa;
- autenticação/RBAC/auditoria;
- painel administrativo e Command Palette;
- produtos e estoque transacional;
- análise de XML NF-e;
- financeiro inicial;
- gestão de caixa;
- PDV offline-first com IndexedDB e batch sync idempotente;
- reserva de estoque para delivery;
- portal Delivery + SSE;
- PWA Entregador + PIN;
- agente local Node em modo bridge/driver não configurado;
- documentação e testes estáticos.
