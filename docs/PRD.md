# PRD — ERP Omnichannel SaaS

## Problema

Pequenos e médios varejistas precisam operar estoque, PDV, financeiro e delivery em uma única plataforma SaaS, com baixo custo, tolerância a internet instável e administração central da assinatura.

## Usuários

- Proprietário da plataforma SaaS: comercial, cobrança, planos, métricas e governança.
- Administrador Master do tenant: configura empresa, usuários e módulos.
- Gerente/Fiscal/Estoquista/Operador/Contador/Entregador: funções operacionais por RBAC.
- Consumidor final: usa o Delivery público sem acesso ao ERP.

## Escopo desta release 0.3.0

Mantém o núcleo 0.2.0 e adiciona hardening DevSecOps: tenant-aware FKs, feature flags por plano/cliente, validação de ambiente, CSP/headers, request correlation, error reporting, observability queue, gate automatizado, documentação PRD/UML/RBAC, baseline de banco e baseline de borda.

## Regras críticas

1. `empresa_id` é a fronteira de segurança do tenant.
2. Um usuário autenticado só pode possuir papéis da própria empresa.
3. O SaaS Admin é uma autenticação separada e não reutiliza a sessão do ERP.
4. Bloqueio de assinatura não pode impedir acesso do cliente à área de cobrança.
5. Feature flag não substitui RBAC; ambos devem autorizar quando aplicáveis.
6. PDV offline deve ser idempotente por `uuid_local`.
7. Estoque deve ser alterado em transação e com bloqueio pessimista quando necessário.
8. Delivery público exige tenant explícito por slug.
9. Segredos nunca são empacotados no ZIP nem persistidos em logs.
10. Integrações fiscais/TEF/PSP só podem ser marcadas como operacionais após homologação real.

## Critérios de aceite de segurança

- Não é possível criar FK crítica cruzando tenant em banco novo.
- Role de outro tenant é rejeitada no cadastro de usuário.
- Delivery sem slug retorna erro; status exige slug + UUID.
- Endpoint de criação de pedido exige CSRF e rate limit.
- Produção com `APP_DEBUG=true`, `APP_URL` sem HTTPS ou `APP_KEY` fraca falha no bootstrap.
- `.env`, `storage`, `docs`, `tests`, `database`, `scripts` e `cron` não são servidos pelo Apache.
- CSP usa nonce para scripts inline e gera relatório local.
- Gate falha em erro de sintaxe, segredo conhecido, regressão tenant ou teste falho.

## Não-escopo / dependências externas

Autorização SEFAZ real, TEF, certificado A1, webhook de PSP, drivers de hardware e roteirização de mapas dependem de credenciais/hardware/contratos externos e permanecem adaptadores a homologar.
