<?php
declare(strict_types=1);
$dsn=getenv('TEST_DB_DSN')?:'';$user=getenv('TEST_DB_USER')?:'';$pass=getenv('TEST_DB_PASS')?:'';
if($dsn===''){echo "[SKIP] TEST_DB_DSN não definido.\n";exit(0);}if(getenv('ALLOW_DESTRUCTIVE_TEST_DB')!=='YES'){fwrite(STDERR,"Refusing destructive DB test. Set ALLOW_DESTRUCTIVE_TEST_DB=YES on an EMPTY disposable DB.\n");exit(2);}
$pdo=new PDO($dsn,$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$existing=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()")->fetchColumn();if($existing>0){fwrite(STDERR,"Test DB must be empty. Found $existing tables.\n");exit(2);}
$schema=(string)file_get_contents(dirname(__DIR__,2).'/app/Installer/schema.sql');$statements=array_filter(array_map('trim',preg_split('/;\\s*(?:\\r?\\n|$)/',$schema)?:[]));foreach($statements as $sql)$pdo->exec($sql);echo "[OK] schema installed\n";
$pdo->exec("INSERT INTO empresas (razao_social,nome_fantasia,cnpj) VALUES ('A','A','00000000000001'),('B','B','00000000000002')");$ids=$pdo->query('SELECT id FROM empresas ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);[$a,$b]=array_map('intval',$ids);
$st=$pdo->prepare("INSERT INTO categorias (empresa_id,nome,slug) VALUES (:e,'Cat','cat')");$st->execute([':e'=>$a]);$cat=(int)$pdo->lastInsertId();
$blocked=false;try{$st=$pdo->prepare("INSERT INTO produtos (empresa_id,categoria_id,codigo_interno,nome) VALUES (:b,:cat,'X','Cross')");$st->execute([':b'=>$b,':cat'=>$cat]);}catch(PDOException $e){$blocked=true;}
if(!$blocked){fwrite(STDERR,"[FAIL] cross-tenant FK was accepted\n");exit(1);}echo "[OK] cross-tenant category/product blocked by DB\n";
echo "MySQL tenant integration passed. Disposable DB may now be deleted.\n";
