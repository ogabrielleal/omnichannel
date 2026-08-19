-- MODELO. Execute como DBA e ajuste nomes/hosts antes de produção.
-- Não use a senha de exemplo. Prefira segredo gerado pelo provedor.

CREATE ROLE IF NOT EXISTS 'erp_runtime';
-- Substitua `erp_database` pelo banco real.
GRANT SELECT, INSERT, UPDATE, DELETE ON `erp_database`.* TO 'erp_runtime';

-- Substitua usuário/host e senha por valores reais.
CREATE USER IF NOT EXISTS 'erp_app'@'%' IDENTIFIED BY 'CHANGE_ME_RANDOM_SECRET';
GRANT 'erp_runtime' TO 'erp_app'@'%';
SET DEFAULT ROLE 'erp_runtime' TO 'erp_app'@'%';

-- Conferência:
SHOW GRANTS FOR 'erp_app'@'%';

-- O runtime NÃO precisa de DROP, ALTER, CREATE USER ou GRANT OPTION.
-- Use uma credencial de migração separada quando a hospedagem oferecer essa possibilidade.
