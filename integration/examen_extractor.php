<?php
require __DIR__.'/../app/src/bootstrap.php';
require __DIR__.'/../app/src/services/MotorApi.php';
require __DIR__.'/../app/src/services/MotorStore.php';
$c=json_decode(file_get_contents(__DIR__.'/../.tools/day6/config.json'),true);$cfg=app_config()['database'];$cfg['name']=$c['database'];$cfg['user']=$c['app_user'];$cfg['password']=$c['app_password'];$db=Database::connect($cfg);
$dir=__DIR__.'/../docs/examen-final';$text=trim(file_get_contents($dir.'/fuente.txt'));$id=MotorStore::register($db,1,'DEMO-F-EXF-0127','tercero','',$text);
if(is_file($dir.'/salida_extractor.json'))throw new RuntimeException('Se conserva la salida original; no se sobrescribe.');
$response=MotorApi::extract($text,file_get_contents(__DIR__.'/../prompts/extractor_v2.md'));file_put_contents($dir.'/salida_extractor.json',json_encode($response['payload'],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
$response['prompt_version']='extractor_v2';$out=(new MotorStore($db,MotorStore::source($db,$id)))->ingest($response['payload'],$response);file_put_contents($dir.'/ingesta_original.json',json_encode($out,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
file_put_contents($dir.'/contexto.json',json_encode(['codigo'=>'EXF-0127','fuente'=>$id,'base'=>$c['database'],'fecha'=>date('c'),'proveedor'=>$response['proveedor'],'modelo'=>$response['modelo'],'prompt'=>'prompts/extractor_v2.md','sha256_salida'=>hash_file('sha256',$dir.'/salida_extractor.json')],JSON_PRETTY_PRINT));echo 'EXF-0127 fuente '.$id.'; propuestas '.count($response['payload']['afirmaciones']).'; altas '.count($out['aceptadas']).'; descartes '.count($out['descartadas']).PHP_EOL;
