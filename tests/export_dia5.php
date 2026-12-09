<?php
putenv('PREVERIX_DB_NAME=preverix_motor_dia4_v2');require __DIR__.'/../app/src/bootstrap.php';
$c=app_config()['database'];if($c['name']!=='preverix_motor_dia4_v2')throw new RuntimeException('Base no permitida');
$target=__DIR__.'/../database/dia5_estado_demo.sql';$env=getenv();$env['MYSQL_PWD']=$c['password'];
$cmd=['C:/xampp/mysql/bin/mysqldump.exe','--host='.$c['host'],'--port='.(string)$c['port'],'--user='.$c['user'],'--single-transaction','--skip-lock-tables','--skip-add-drop-table','--hex-blob','--triggers','--skip-comments','--default-character-set=utf8mb4',$c['name']];
$p=proc_open($cmd,[0=>['pipe','r'],1=>['file',$target,'w'],2=>['pipe','w']],$pipes,null,$env);fclose($pipes[0]);$error=stream_get_contents($pipes[2]);fclose($pipes[2]);$exit=proc_close($p);if($exit!==0)throw new RuntimeException('No se exportó la base.');echo 'Snapshot SQL exportado, solo tablas del proyecto; sin cuentas ni claves.'.PHP_EOL;
