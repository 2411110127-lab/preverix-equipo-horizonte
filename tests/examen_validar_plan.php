<?php
require __DIR__.'/../app/src/bootstrap.php';require __DIR__.'/../app/src/services/PlanService.php';
$c=json_decode(file_get_contents(__DIR__.'/../.tools/day6/config.json'),true);$cfg=app_config()['database'];$cfg['name']=$c['database'];$cfg['user']=$c['app_user'];$cfg['password']=$c['app_password'];$db=Database::connect($cfg);$dir=__DIR__.'/../docs/examen-final';$r=[];
foreach(['plan_r01.json','plan_r01_validado.json'] as $file){try{$p=PlanService::validate($db,file_get_contents($dir.'/'.$file));$r[$file]=['valido'=>true,'pasos'=>count($p['plan_r01'])];}catch(InvalidArgumentException $e){$r[$file]=['valido'=>false,'motivo'=>$e->getMessage()];}}
file_put_contents($dir.'/validacion_plan.json',json_encode($r,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));echo json_encode($r,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
