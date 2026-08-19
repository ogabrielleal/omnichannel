# Testes e homologação

## Testes automatizados do pacote

Execute:

```bash
bash tests/run.sh
```

A suíte valida:

- sintaxe de todos os PHP com PHP 8.4;
- sintaxe de JavaScript com Node;
- JSON dos manifests;
- presença de arquivos críticos;
- schema SQL e tabelas obrigatórias;
- ausência de `DROP TABLE` no instalador;
- helpers puros (UUID, decimal e Env);
- proteção `.htaccess` esperada.

## Limitação do ambiente de build

O ambiente usado para montar esta release possui PHP 8.4, mas não dispõe do driver `pdo_mysql` nem de um servidor MySQL. Por isso, a conexão real, criação física das tabelas e fluxos transacionais com banco precisam ser homologados na Hostoo ou em um MySQL 8/MariaDB compatível antes de produção.

## Roteiro mínimo na Hostoo

1. instalar em banco vazio;
2. login Master;
3. criar produto e categoria;
4. registrar entrada/ajuste de estoque;
5. abrir PDV;
6. realizar venda online e verificar `vendas`, `venda_itens`, `venda_pagamentos` e baixa de estoque;
7. desligar internet do navegador, fechar uma venda e confirmar que entra na fila local;
8. religar internet e confirmar sincronização única;
9. criar pedido no Delivery;
10. confirmar reserva de estoque;
11. aprovar para separação e confirmar baixa definitiva;
12. criar usuário Entregador, aceitar pedido e concluir por PIN;
13. fechar caixa e conferir quebra no administrativo;
14. revisar `audit_logs`;
15. executar cron de reservas.

## Critérios de bloqueio de produção

Não colocar emissão fiscal, TEF ou PIX em produção até que as integrações reais tenham testes positivos e negativos, logs, idempotência e processo de contingência homologados.
