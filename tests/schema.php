<?php
declare(strict_types=1);
$schema=(string)file_get_contents(dirname(__DIR__).'/app/Installer/schema.sql');
$required=['empresas','filiais','users','roles','permissions','produtos','produto_lotes','estoque_movimentacoes','estoque_reservas','caixa_sessoes','vendas','venda_itens','venda_pagamentos','pedidos_delivery','pedido_itens','contas_financeiras','regras_tributarias','audit_logs','rate_limits'];
foreach($required as $table){if(!preg_match('/CREATE TABLE IF NOT EXISTS\s+'.preg_quote($table,'/').'\s*\(/i',$schema)){fwrite(STDERR,"Missing table: $table\n");exit(1);}echo "[OK] table $table\n";}
if(preg_match('/\bDROP\s+TABLE\b/i',$schema)){fwrite(STDERR,"DROP TABLE found in installer schema\n");exit(1);}echo "[OK] no DROP TABLE\n";
$count=preg_match_all('/CREATE TABLE IF NOT EXISTS/i',$schema);if($count<20){fwrite(STDERR,"Too few tables: $count\n");exit(1);}echo "[OK] $count tables declared\n";
