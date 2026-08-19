# Relatório de validação da build 0.3.0 DevSecOps

Data da build: 2026-08-18 (America/Bahia)

## Resultado geral

O gate obrigatório `bash scripts/security-gate.sh` foi executado após o endurecimento final da release e terminou com `SECURITY GATE PASSED` e `ALL TESTS PASSED` para os testes disponíveis neste ambiente.

Foram validados nesta build:

- lint/sintaxe dos arquivos PHP do projeto com PHP 8.4;
- sintaxe dos JavaScript do ERP, PWAs e agente local;
- parse dos manifests PWA;
- helpers, PIX e regras SaaS já cobertas pela suíte anterior;
- schema contendo 49 tabelas e nenhuma instrução destrutiva `DROP TABLE` no instalador;
- relações-filhas críticas com `empresa_id` obrigatório;
- FKs compostas tenant-aware nas relações operacionais críticas;
- RBAC filtrando vínculos de usuários, papéis e permissões pelo tenant;
- gravações de itens/pagamentos/eventos do PDV e Delivery carregando o tenant;
- status público de Delivery vinculado a UUID do pedido + slug da empresa;
- CSRF e rate limiting no endpoint público de criação de pedidos;
- feature flags verificadas também nas ações de backend;
- headers de segurança, CSP com nonce, HSTS e proteção Apache dos diretórios internos;
- validação de ambiente de produção, `APP_KEY` e HTTPS obrigatório;
- observabilidade estruturada sem serializar o corpo POST;
- varredura estática por padrões de segredos de alto risco;
- inexistência de scripts inline sem nonce detectados pela suíte.

## Smoke HTTP do instalador

O `setup.php` é submetido a smoke test local apenas para validar bootstrap/renderização e o bloqueio de instalação insegura. Em produção o instalador exige `APP_URL` HTTPS e bloqueia POST de instalação recebido sem transporte HTTPS.

Após a instalação, a recomendação operacional é bloquear/remover o acesso público ao `setup.php` também na borda.

## Ambiente de build

- PHP: 8.4.23;
- Node.js: 22.x;
- `pdo_mysql`: indisponível neste ambiente;
- `mbstring`: indisponível neste ambiente;
- servidor MySQL descartável: não disponível;
- URL HTTPS de staging: não fornecida.

Por isso, dois testes foram **deliberadamente pulados e não são apresentados como homologados**:

1. `tests/integration/mysql_tenant.php` — exige `TEST_DB_DSN` apontando para um banco vazio e `ALLOW_DESTRUCTIVE_TEST_DB=YES`;
2. `tests/e2e/http-smoke.sh` — exige `TEST_BASE_URL` de staging acessível por HTTPS.

O primeiro cria o schema em banco descartável e tenta provocar uma referência cruzada entre tenants, que deve ser rejeitada pelo banco. O segundo verifica a aplicação publicada e os headers reais na borda/origem.

## Checklist obrigatório de staging/Hostoo

Antes da produção comercial:

1. habilitar PHP 8.4 com `pdo_mysql`, `mbstring`, `openssl`, `json`, `curl` e extensões usadas pelos módulos ativos;
2. usar banco MySQL/MariaDB de homologação vazio e executar o teste de integração tenant;
3. instalar via HTTPS e confirmar que `.env` não é servível por HTTP;
4. executar `scripts/security-gate.sh` com `TEST_DB_DSN` e `TEST_BASE_URL` configurados;
5. validar login/RBAC com pelo menos dois tenants e usuários de papéis diferentes;
6. tentar manualmente IDs de outro tenant nas rotas de produto, venda, pedido, financeiro e usuário;
7. testar venda PDV offline/reenvio idempotente e concorrência de estoque;
8. testar criação, acompanhamento, cancelamento e conclusão de Delivery em duas lojas distintas;
9. testar feature flags por plano e override individual;
10. configurar cron de manutenção/observabilidade e confirmar retenção/entrega de eventos;
11. ativar Cloudflare/edge conforme `deploy/cloudflare/README.md`, mantendo a origem protegida;
12. confirmar TLS estrito, HSTS, CSP e demais headers a partir da URL pública.

## Integrações não simuladas

Continuam dependentes de credenciais, homologação oficial, hardware ou provedor externo e não são declaradas como prontas apenas por existir interface/adapter:

- SEFAZ NF-e/NFC-e e certificado A1;
- SPED oficial;
- TEF/PinPad;
- ESC/POS e RS-232;
- confirmação automática de PIX por PSP/webhook;
- conciliação de adquirentes/OFX em produção;
- mapas/roteirização externos;
- Redis externo;
- qualquer serviço externo de monitoramento configurado por webhook.

A regra de release é: integração externa só muda para “homologada” após testes positivos e negativos no ambiente/provedor correspondente.
