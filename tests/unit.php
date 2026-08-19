<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/Core/Env.php';
require_once dirname(__DIR__).'/app/Support/helpers.php';
use App\Core\Env;

$failures=[];
function check(bool $condition,string $message):void{global $failures;if(!$condition)$failures[]=$message;else echo "[OK] $message\n";}
$tmp=tempnam(sys_get_temp_dir(),'erp-env-');file_put_contents($tmp,"A=\"teste\"\nFLAG=true\nZERO=0\n");Env::load($tmp);unlink($tmp);
check(Env::get('A')==='teste','Env carrega string entre aspas');
check(Env::bool('FLAG')===true,'Env converte booleano');
check(decimal_input('1.234,56')===1234.56,'decimal_input converte padrão pt-BR');
$uuid=uuid_v4();check((bool)preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/',$uuid),'UUID v4 válido');
if($failures){foreach($failures as $f)fwrite(STDERR,"[FAIL] $f\n");exit(1);}echo "Unit tests passed.\n";
