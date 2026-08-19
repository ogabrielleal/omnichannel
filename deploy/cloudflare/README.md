# Cloudflare — baseline de borda

Aplicar na zona do domínio do ERP após validar em staging. A sintaxe exata de ações/limites pode variar pelo plano Cloudflare; configure pelo dashboard/API disponível à conta.

## SSL/TLS

- Modo SSL/TLS: **Full (strict)**.
- Certificado válido também entre Cloudflare e origin.
- Always Use HTTPS: ligado.
- HSTS pode ser gerenciado pela aplicação; evite duplicar configurações divergentes.

## Managed WAF

Ative Cloudflare Managed Rules e OWASP Core Ruleset com logging inicial. Só crie exceção por rota depois de reproduzir falso positivo.

## Rate limiting sugerido

| Rota | Janela | Limite inicial | Ação |
|---|---:|---:|---|
| `/saas/login.php` | 1 min | 5/IP | challenge/block temporário |
| `/login.php` | 1 min | 10/IP | challenge/block temporário |
| `/api/delivery/create.php` | 5 min | 20/IP | 429/challenge |
| `/api/delivery/status.php` | 5 min | 120/IP | 429 |
| `/api/sse/order.php` | 5 min | 40/IP | 429 |
| `/api/client-error.php` | 5 min | 30/IP | 429 |
| `/api/csp-report.php` | 5 min | 60/IP | 429 |

Ajuste com tráfego real; não use o mesmo limite para checkout, SSE e assets.

## Bots

Habilite proteção de bots compatível com o plano. Não desafie indiscriminadamente APIs autenticadas/PWA; prefira regras por rota e comportamento.

## Setup

Depois que `storage/installed.lock` existir, crie regra de borda bloqueando `/setup.php`. A aplicação também retorna 403, mas a borda evita que a requisição alcance PHP.

## IP real

Somente configure `TRUST_CLOUDFLARE=true` quando o origin estiver protegido contra acesso direto ou quando houver uma camada confiável garantindo que headers CF não possam ser forjados.
