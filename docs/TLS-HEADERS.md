# TLS, HSTS, CSP e headers HTTP

## Transporte

Produção exige `APP_URL=https://...` e `FORCE_HTTPS=true`. `SecurityHeaders::enforceTransport()` usa `APP_URL` como autoridade, inclusive em instalação por subdiretório.

HSTS só é emitido quando a aplicação detecta HTTPS:

```dotenv
HSTS_ENABLED=true
HSTS_MAX_AGE=31536000
HSTS_INCLUDE_SUBDOMAINS=false
```

Só habilite `includeSubDomains` depois de confirmar que todos os subdomínios relevantes suportam HTTPS permanentemente.

## CSP

Padrão `CSP_MODE=enforce`, com nonce por request em scripts inline. Política bloqueia objetos, restringe `base-uri`, `frame-ancestors`, forms e conexões. `report-uri /api/csp-report.php` coleta violações com rate limit.

O bridge local do PDV usa loopback HTTP `127.0.0.1:9100`; por isso a CSP não usa `upgrade-insecure-requests`, que poderia quebrar essa integração local. A página principal continua obrigatoriamente HTTPS.

## Headers

- `Strict-Transport-Security` em HTTPS;
- `Content-Security-Policy`;
- `X-Content-Type-Options: nosniff`;
- `X-Frame-Options: SAMEORIGIN` + `frame-ancestors` no CSP;
- `Referrer-Policy: strict-origin-when-cross-origin`;
- `Permissions-Policy`;
- `Cross-Origin-Opener-Policy` e `Cross-Origin-Resource-Policy`.

Sessões usam cookies `HttpOnly`, `Secure` quando HTTPS e SameSite configurável/validado.
