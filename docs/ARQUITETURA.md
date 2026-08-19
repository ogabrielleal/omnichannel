# Arquitetura — Release 0.1.0

## Decisão principal

A especificação original cita Laravel/Symfony Core, Blade, Alpine e Tailwind. Para manter o padrão de hospedagem já estabelecido e reduzir dependências em ambiente compartilhado, esta primeira release usa **PHP 8.4 nativo e JavaScript/CSS sem build obrigatório**. A separação de responsabilidades foi preservada para permitir migração futura para um framework sem reescrever as regras centrais.

## Camadas

- `app/Core`: ambiente, PDO, autenticação, CSRF, respostas e auditoria.
- `app/Services`: regras transacionais de estoque, PDV, delivery e XML.
- `admin`: painel de backoffice.
- `pdv`: checkout offline-first.
- `delivery`: PWA pública do cliente.
- `entregador`: PWA autenticada.
- `api`: endpoints REST mínimos.
- `local-agent-node`: bridge local separado para hardware.

## Banco remoto e latência

O PDV evita uma ida ao MySQL por bip. O catálogo é mantido em IndexedDB e a venda é sincronizada por lote após ser fechada localmente. O servidor usa transação curta para persistir venda, itens, pagamentos e estoque.

## Concorrência de estoque

Toda baixa usa `SELECT ... FOR UPDATE` no produto. Reservas ativas do delivery também são bloqueadas/leídas dentro da transação. Uma baixa que deixaria o saldo físico abaixo do total reservado é rejeitada.

### Delivery

1. cliente cria pedido;
2. produtos são bloqueados durante a validação;
3. saldo disponível = estoque físico - reservas ativas;
4. pedido recebe reservas por 30 min;
5. aprovação para `EM_PREPARACAO` marca reservas como `COMMITTED` e baixa estoque;
6. cancelamento libera reservas;
7. cron libera reservas expiradas.

## Idempotência do PDV

`vendas.uuid_local` é `UNIQUE`. Reenvios do mesmo pacote por falha de rede não geram uma segunda venda.

## Multiempresa

O esquema é multiempresa/multifilial. Nesta release, o portal público usa a primeira empresa ativa da instalação. Para SaaS multi-tenant por hostname, a próxima fase deverá mapear `Host -> empresa_id` explicitamente.

## Fiscal e hardware

A autorização fiscal e o hardware não são tratados como detalhes de UI. Eles ficam atrás de adaptadores/filas e só podem marcar sucesso quando houver protocolo/retorno real do provedor.
