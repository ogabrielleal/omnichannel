<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit('CLI only');}
require_once dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database;use App\Core\Env;
$url=trim((string)Env::get('ERROR_WEBHOOK_URL',''));if($url===''){echo "Observability webhook not configured.\n";exit(0);}
if(!str_starts_with(strtolower($url),'https://')){fwrite(STDERR,"ERROR_WEBHOOK_URL must use HTTPS.\n");exit(1);}
$token=(string)Env::get('ERROR_WEBHOOK_TOKEN','');$pdo=Database::connection();
$rows=$pdo->query("SELECT * FROM observability_events WHERE status IN ('QUEUED','FAILED') AND attempts<5 AND available_at<=NOW() ORDER BY id LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
function deliver(string $url,string $payload,string $token):bool{
    $headers=['Content-Type: application/json','User-Agent: ERP-Omnichannel-Observability/0.3'];if($token!=='')$headers[]='Authorization: Bearer '.$token;
    if(function_exists('curl_init')){$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8,CURLOPT_CONNECTTIMEOUT=>3]);curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return $code>=200&&$code<300;}
    $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>implode("\r\n",$headers),'content'=>$payload,'timeout'=>8,'ignore_errors'=>true]]);@file_get_contents($url,false,$ctx);$status=$http_response_header[0]??'';return preg_match('/\\s2\\d\\d\\s/',$status)===1;
}
foreach($rows as $row){$ok=deliver($url,(string)$row['payload_json'],$token);$attempt=(int)$row['attempts']+1;if($ok){$st=$pdo->prepare("UPDATE observability_events SET status='SENT',attempts=:a,sent_at=NOW() WHERE id=:id");$st->execute([':a'=>$attempt,':id'=>$row['id']]);}else{$delay=min(60,2**min(5,$attempt));$next=(new DateTimeImmutable())->modify('+'.$delay.' minutes')->format('Y-m-d H:i:s');$st=$pdo->prepare("UPDATE observability_events SET status='FAILED',attempts=:a,available_at=:n WHERE id=:id");$st->execute([':a'=>$attempt,':n'=>$next,':id'=>$row['id']]);}}
echo 'Observability processed: '.count($rows)."\n";
