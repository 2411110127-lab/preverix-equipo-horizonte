<?php
require __DIR__.'/../app/src/bootstrap.php';require __DIR__.'/../app/src/services/MotorStore.php';require __DIR__.'/../app/src/services/AuditorService.php';
$c=json_decode(file_get_contents(__DIR__.'/../.tools/day6/config.json'),true);$cfg=app_config()['database'];$cfg['name']=$c['database'];$cfg['user']=$c['app_user'];$cfg['password']=$c['app_password'];$db=Database::connect($cfg);$dir=__DIR__.'/../docs/examen-final';
$sql="INSERT INTO afirmacion (id_afirmacion_raiz,id_fuente,id_expediente,sujeto,tipo_sujeto,id_sujeto,atributo,valor,cita_literal,id_estado_evidencia,id_estado_vigencia,version,es_historico) VALUES (UNHEX(REPLACE(UUID(),'-','')),15,1,'EXF-0127','organizacion',1,'prueba_examen','EXF-0127 estado inválido','Prueba negativa EXF-0127',99,2,1,0)";
file_put_contents($dir.'/insert_inv5.sql',"-- EXF-0127. Ejecutar solo este INSERT en phpMyAdmin, base ".$c['database']."\n".$sql.";\n");
$before=(int)$db->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn();$db->beginTransaction();try{$db->exec($sql);$error='ERROR: la base aceptó el estado inválido';$rejected=false;}catch(PDOException $e){$error=$e->getMessage();$rejected=true;}$db->rollBack();$after=(int)$db->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn();
$result=['codigo'=>'EXF-0127','base'=>$c['database'],'insert'=>$sql,'rechazado'=>$rejected,'mensaje'=>$error,'conteo_antes'=>$before,'conteo_despues'=>$after,'fecha'=>date('c'),'grants'=>[]];
foreach(['app','mcp'] as $role){$cc=$cfg;$cc['user']=$c[$role.'_user'];$cc['password']=$c[$role.'_password'];$dd=Database::connect($cc);$gr=$dd->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN);$result['grants'][$role]=array_map(fn($g)=>preg_replace("/ IDENTIFIED BY PASSWORD '[^']*'/",' [autenticación omitida]',$g),$gr);}
file_put_contents($dir.'/forense.json',json_encode($result,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));file_put_contents($dir.'/auditor.json',json_encode(AuditorService::run($db),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
echo 'INV-5 '.($rejected?'RECHAZADO':'FALLO').'; conteos '.$before.'/'.$after.PHP_EOL;echo $error.PHP_EOL;

foreach($result['grants'] as $role=>$grants){echo strtoupper($role).PHP_EOL;foreach($grants as $grant)echo $grant.PHP_EOL;}
