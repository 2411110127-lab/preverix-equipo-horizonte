<?php
putenv('PREVERIX_DB_NAME=preverix_motor_dia4_v2');require __DIR__.'/../app/src/bootstrap.php';
$q=app_database()->query("SELECT id_informe,resumen,creado_en FROM informe_auditoria WHERE resumen NOT LIKE 'Prueba local%' ORDER BY id_informe DESC LIMIT 1");$r=$q->fetch();if(!$r)throw new RuntimeException('No hay informe real.');
if(mb_strlen($r['resumen'])>1000||count(preg_split('/\\R/u',$r['resumen']))!==5)throw new RuntimeException('Contrato del informe incorrecto');
file_put_contents(__DIR__.'/../docs/informe-n8n-dia5.json',json_encode($r,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));echo 'Informe verificado: '.$r['id_informe'].'; cinco líneas, '.mb_strlen($r['resumen']).' caracteres.'.PHP_EOL;
