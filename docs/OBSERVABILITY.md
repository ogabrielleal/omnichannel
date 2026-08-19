# Observabilidade e Error Reporting

## Correlação

Cada request recebe `X-Request-ID`. O mesmo ID aparece no erro exibido ao usuário e no registro estruturado.

## Backend

`ErrorReporter` registra JSONL em `storage/logs/` com data, tipo, request ID, tenant, usuário, rota, método e stack reduzida. Mensagens passam por redaction básica. O corpo da requisição não é gravado.

Modos:

- `ERROR_REPORTING=local`: somente JSONL.
- `database`: JSONL + `observability_events` como histórico estruturado.
- `webhook`: JSONL + fila `observability_events` em `QUEUED`.

Worker:

```bash
php cron/process_observability.php
```

Configuração opcional:

```dotenv
ERROR_REPORTING=webhook
ERROR_WEBHOOK_URL=https://monitor.exemplo.com/events
ERROR_WEBHOOK_TOKEN=<segredo>
```

## Frontend

`assets/js/error-boundary.js` captura `window.error` e `unhandledrejection` e envia apenas mensagem técnica, origem e linha/coluna para `/api/client-error.php`, protegido por rate limit.

## Captura de tela

Captura automática silenciosa não é padrão deste projeto. Pode expor CPF/CNPJ, endereço, valor financeiro, PIN ou outros dados e mecanismos nativos de screen capture exigem consentimento do usuário. Se uma ferramenta externa for adotada, habilitar somente em ambiente/tenant consentido, com redaction e política de retenção.

## Alertas recomendados

- crescimento de HTTP 500;
- falhas de login/rate-limit acima do baseline;
- fila de observabilidade acumulando eventos FAILED;
- assinaturas/cron sem atualização;
- erro de sincronização PDV;
- reservas de estoque expiradas em excesso.
