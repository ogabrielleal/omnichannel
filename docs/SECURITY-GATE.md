# Gate de segurança e deploy

Entrada principal:

```bash
bash scripts/security-gate.sh
```

O gate executa:

1. suíte funcional/estática;
2. teste de isolamento tenant;
3. teste de configuração de segurança;
4. busca por padrões de segredo de alto risco;
5. verificação de scripts inline sem nonce;
6. auditoria de dependências se `composer.lock`/`package-lock.json` existirem;
7. integração MySQL se `TEST_DB_DSN` estiver configurado;
8. smoke E2E se `TEST_BASE_URL` estiver configurado.

O workflow `.github/workflows/ci.yml` chama o mesmo gate. Assim, a regra vive no repositório e não apenas no provedor de CI.

## Política de falha

Erro de sintaxe, teste falho, segredo detectado, regressão de tenant ou dependência vulnerável com auditoria retornando falha => deploy bloqueado.

Findings aceitos temporariamente exigem registro de risco com responsável e data limite; não devem ser “silenciados” alterando o teste sem justificativa.
