# Instalação SaaS em PHP 8.4 / Hostoo

1. Extraia todo o ZIP diretamente no diretório desejado (`public_html` ou um subdiretório).
2. Crie um banco MySQL vazio e um usuário com permissão para criar tabelas, índices e chaves estrangeiras.
3. Confirme as extensões PHP 8.4: PDO, PDO MySQL, mbstring e fileinfo.
4. Acesse `/setup.php` pelo navegador.
5. Informe URL da aplicação, host/porta/banco/usuário/senha do MySQL.
6. Informe nome, e-mail e senha do administrador SaaS.
7. Revise a chave PIX predefinida `75982097699`, tipo, nome do recebedor e cidade.
8. Revise as mensalidades iniciais.
9. Finalize a instalação. O sistema grava `.env` e `storage/installed.lock`.
10. Entre em `/saas/login.php` para administrar a plataforma.

## Cron recomendado

Execute `php /caminho/cron/saas_maintenance.php` uma vez por hora. Ele atualiza assinaturas vencidas, prazo de tolerância, suspensões e snapshots diários de uso.

Mantenha também o cron de reservas do delivery conforme `docs/HOSTOO.md`.
