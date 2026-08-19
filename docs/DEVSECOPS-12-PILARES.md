# DevSecOps — 12 pilares obrigatórios

Versão de referência: 0.3.0. Stack: PHP 8.4, MySQL 8.x remoto, JavaScript/PWA, Apache/Hostoo e Cloudflare opcional.

Este documento é o índice executivo. Os controles abaixo fazem parte do padrão de entrega do ZIP e devem ser revisados antes de cada release.

## Priorização por risco

P0 — antes de novas features: tenant isolation, RBAC, secrets, sessões/CSRF e backups.
P1 — antes de produção comercial: TLS/headers, rate limiting/WAF, security gate e observabilidade.
P2 — evolução contínua: PRD/UML, cobertura de integração/E2E, feature flags e automação de deploy.

## 1. PRD

Todo recurso novo deve começar por `docs/templates/PRD-FEATURE.md`. Critérios de aceite devem ser testáveis e incluir autorização, tenant, erro e rollback.

## 2. UML e fluxos

`docs/UML-FLUXOS.md` contém diagramas Mermaid para autenticação, PDV offline, Delivery e cobrança SaaS. Mudanças de fluxo exigem atualização do diagrama no mesmo PR.

## 3. RBAC

`docs/RBAC-MATRIX.md`. Permissão é validada no backend por `Auth::requirePermission()` / `Auth::can()`. Esconder menu não é controle de acesso.

## 4. Multi-tenancy

`empresa_id` é o tenant_id canônico. `TenantContext` resolve o tenant autenticado; endpoints públicos resolvem por slug e voltam para um `empresa_id`. Relações críticas possuem FK composta com `empresa_id`.

## 5. RLS / defesa no banco

MySQL é mantido nesta versão. Como não há política nativa equivalente a PostgreSQL `CREATE POLICY`, a defesa usa: FKs tenant-aware, menor privilégio no usuário runtime, tenant obrigatório na aplicação e testes estáticos/integrados. Ver `docs/MULTITENANCY-RLS.md`.

## 6. Segredos

`.env` fora do ZIP de release, bloqueado no Apache e gravado com permissão restrita pelo setup. `EnvSchema` valida produção. Ver `docs/SECRETS-MANAGEMENT.md`.

## 7. Modularidade e flags

`FeatureFlags` + `saas_features`, `saas_plan_features` e `saas_company_features`. Administração em `/saas/?page=features`. O backend bloqueia recurso não contratado.

## 8. Observabilidade

`X-Request-ID`, logs JSONL, fila `observability_events`, endpoint de erro frontend e worker opcional HTTPS. Sem captura automática de tela por padrão. Ver `docs/OBSERVABILITY.md`.

## 9. Testes

`tests/run.sh`, testes de segurança/tenant, integração MySQL opcional e smoke E2E opcional. Ver `docs/TEST-STRATEGY.md`.

## 10. Gate de segurança

`scripts/security-gate.sh` é obrigatório antes de empacotar/deploy. Workflow GitHub Actions em `.github/workflows/ci.yml` é opcional para repositórios GitHub.

## 11. Borda

Rate limiting existe na aplicação e deve ser duplicado na borda. Regras recomendadas de Cloudflare em `deploy/cloudflare/README.md`.

## 12. TLS e headers

HTTPS obrigatório em produção, HSTS quando HTTPS confirmado, CSP com nonce, X-Content-Type-Options, frame protection, Referrer-Policy e Permissions-Policy. Ver `docs/TLS-HEADERS.md`.

## Definition of Done de segurança

Uma feature só está pronta quando: PRD/fluxo foram atualizados; permissionamento foi definido; toda query tenant-owned tem tenant; dados sensíveis não entram em logs; testes relevantes passam; `scripts/security-gate.sh` passa; não há segredo no artefato; e mudança de borda/infra foi documentada.
