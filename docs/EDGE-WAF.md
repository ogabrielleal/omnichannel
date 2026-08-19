# Escudo de borda — WAF, bots e rate limiting

A aplicação possui rate limit interno, mas a borda deve absorver abuso antes de PHP/MySQL.

Baseline Cloudflare recomendado em `deploy/cloudflare/README.md`:

- Managed WAF rules + OWASP ruleset;
- Bot Fight/controle de bots conforme plano;
- `/login.php`: rate limit agressivo;
- `/saas/login.php`: ainda mais restritivo;
- `/api/delivery/create.php`: limite por IP;
- `/api/client-error.php` e `/api/csp-report.php`: limite para evitar log flooding;
- `/setup.php`: bloquear na borda após instalação;
- regra de origem: se possível, aceitar tráfego web somente dos IPs da Cloudflare antes de habilitar `TRUST_CLOUDFLARE=true`.

Nunca confiar em `CF-Connecting-IP` quando o origin também é acessível diretamente, porque o header pode ser forjado fora do proxy confiável.
