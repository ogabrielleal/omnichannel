# Upgrade 0.2.x -> 0.3.0

Instalações novas devem usar `setup.php`, que já cria o schema endurecido.

Para banco existente, faça backup consistente antes de alterar FKs. Como hospedagens MySQL variam e o 0.2.x pode ter recebido hotfixes locais, a migração de tenant deve ser aplicada em staging primeiro.

Procedimento recomendado:

1. Colocar aplicação em manutenção.
2. Backup do banco e `.env`.
3. Adicionar `empresa_id` às tabelas-filhas ausentes como nullable.
4. Backfill a partir do pai (`vendas`, `pedidos_delivery`, `produtos`, `users`, etc.).
5. Detectar e corrigir qualquer relação cruzada antes de tornar NOT NULL.
6. Criar índices únicos `(id,empresa_id)` nos pais.
7. Trocar/adicionar FKs compostas tenant-aware.
8. Criar tabelas de feature flags e observabilidade.
9. Subir código 0.3.0 e executar `scripts/security-gate.sh`.
10. Homologar dois tenants distintos antes de reabrir tráfego.

Não incluímos um `ALTER TABLE` cego e universal porque isso poderia destruir uma instalação 0.2.x customizada. O schema novo em `app/Installer/schema.sql` é a fonte de verdade para comparação/migração.
