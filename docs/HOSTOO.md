# Implantação Hostoo

## Diretório

Compatível com:

```text
/public_html/
```

ou

```text
/public_html/erp/
```

Não mover os entrypoints para uma pasta `public/` adicional.

## Requisitos

- PHP 8.4;
- PDO;
- `pdo_mysql`;
- `mbstring`;
- `fileinfo`;
- MySQL/InnoDB/utf8mb4;
- Apache com `.htaccess` habilitado para a proteção completa.

`SimpleXML` é necessário para o importador de NF-e. Se não existir, o restante do ERP funciona e o importador informa a dependência ausente.

## Permissões

`storage/` deve ser gravável pelo PHP durante a instalação. O `.env` é criado na raiz e `storage/installed.lock` bloqueia reinstalação.

## Redis

A V1 não exige Redis. Quando disponível, a evolução prevista é usá-lo para filas de contingência fiscal, cache e eventos. Não configure `REDIS_ENABLED=true` até existir um adaptador instalado.

## Atualizações futuras

Preservar sempre:

- `.env`;
- `storage/installed.lock`;
- futuros uploads/arquivos fiscais em storage dedicado.

Migrações devem ser executadas antes de substituir código que dependa de novas colunas.
