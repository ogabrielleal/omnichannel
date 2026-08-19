# Agente Local — esqueleto seguro

O navegador do PDV **não** acessa diretamente portas seriais, impressoras ou PinPad. Este processo local escuta apenas em `127.0.0.1:9100` e exige `ERP_AGENT_TOKEN` para comandos sensíveis.

Nesta release, `/health` funciona e os comandos de impressão, balança, gaveta e TEF retornam `501 driver_not_configured`. Isso é intencional: nenhum hardware é simulado como se estivesse integrado.

Exemplo:

```bash
ERP_AGENT_TOKEN='troque-por-token-longo' node agent.js
```

A próxima etapa deve implementar drivers por fabricante e um fluxo de pareamento entre o PDV e o agente.
