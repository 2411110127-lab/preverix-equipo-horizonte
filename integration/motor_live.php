<?php
declare(strict_types=1);
putenv('PREVERIX_DB_NAME='.($argv[1]??'preverix_motor_dia4_v2'));
require_once __DIR__.'/../app/src/bootstrap.php';
require_once __DIR__.'/../app/src/services/MotorStore.php';
require_once __DIR__.'/../app/src/services/MotorApi.php';
$db=app_database();
if(!preg_match('/^preverix_(motor|test)_dia4[A-Za-z0-9_]*$/D',(string)$db->query('SELECT DATABASE()')->fetchColumn()))throw new RuntimeException('Base inesperada');
$prompt=file_get_contents(__DIR__.'/../prompts/extractor_v2.md');
foreach(isset($argv[2])?explode(',',$argv[2]):['A','B','C','A'] as $n=>$key){
 $id=MotorStore::register($db,1,'DEMO-F-'.$key,['A'=>'oficial_cliente','B'=>'declaracion_profesional','C'=>'tercero'][$key],['A'=>'2026-08-12','B'=>'','C'=>'2026-11-03'][$key],trim(file_get_contents(__DIR__.'/../tests/fixtures/texto_'.$key.'.txt')));
 try{$r=MotorApi::extract(MotorStore::source($db,$id)['texto'],$prompt);$r['prompt_version']='extractor_v2';$out=(new MotorStore($db,MotorStore::source($db,$id)))->ingest($r['payload'],$r);}
 catch(Throwable $e){echo 'ERROR '.$key.': '.$e->getMessage().PHP_EOL;exit(1);}
 echo json_encode(['caso'=>$key,'repeticion'=>$n===3,'resultado'=>$out],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
}
