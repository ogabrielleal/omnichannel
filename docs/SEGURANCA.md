> Documento legado. Para o baseline atual 0.3.0, comece por `DEVSECOPS-12-PILARES.md`.

# Segurança

## Implementado

- PDO com prepared statements e `ATTR_EMULATE_PREPARES=false`;
- senhas com algoritmo padrão seguro do PHP;
- regeneração da sessão no login;
- `HttpOnly`, `SameSite=Lax`, `Secure` quando HTTPS;
- CSRF em formulários e APIs autenticadas;
- RBAC;
- limite de tentativas de login por IP em janela de 15 minutos;
- headers `nosniff`, `SAMEORIGIN`, Referrer Policy e Permissions Policy;
- diretórios internos bloqueados via Apache;
- `.env` e SQL não acessíveis pela web;
- upload XML limitado por MIME, tamanho e `LIBXML_NONET`;
- estoque e delivery transacionais;
- trilha de auditoria;
- agente local restrito a `127.0.0.1`, token e origem permitida.

## Pendências antes de produção em escala

1. ampliar o rate limiting persistente já aplicado ao checkout público para SSE, busca e outros endpoints de alto volume;
2. definir Content-Security-Policy sem inline scripts, usando nonce/hash;
3. implementar rotação de segredo e cofre para integrações;
4. MFA para Master/Gerente;
5. política de senha e recuperação de conta;
6. antivírus/validação para futuros comprovantes e imagens;
7. criptografia de segredos de certificado fiscal;
8. política LGPD: retenção, anonimização, exportação e exclusão;
9. testes de autorização por papel em CI;
10. WAF/regras de borda e backup testado.

## Regra fiscal

Nunca armazenar senha de certificado A1 ou credenciais bancárias em `system_settings` em texto simples. A tela de integrações desta V1 não aceita segredos.
