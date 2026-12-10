<?php
require __DIR__.'/../app/src/bootstrap.php';require __DIR__.'/../app/src/services/MotorStore.php';
$c=json_decode(file_get_contents(__DIR__.'/../.tools/day6/config.json'),true);$cfg=app_config()['database'];$cfg['name']=$c['database'];$cfg['user']=$c['app_user'];$cfg['password']=$c['app_password'];$db=Database::connect($cfg);
$candidate=['sujeto_tipo'=>'persona','sujeto'=>'DEMO-P-11','atributo'=>'canal','valor'=>'demo.exf-0127@correo-personal.pe','texto_literal'=>'Contacto: demo.exf-0127@correo-personal.pe · celular 9XX XXX XXX.','idioma'=>'es','traduccion_es'=>null,'es_inferencia'=>false,'es_vacante'=>false];
$out=(new MotorStore($db,MotorStore::source($db,15)))->ingest(['afirmaciones'=>[$candidate],'instrucciones_detectadas'=>[]],['proveedor'=>'fixture_determinista','modelo'=>'sin API','intentos'=>1,'prompt_version'=>'EXF-0127-VR9']);
file_put_contents(__DIR__.'/../docs/examen-final/vr9_persistencia.json',json_encode($out,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));echo 'VR-9: '.count($out['aceptadas']).' altas, '.count($out['descartadas']).' descartes; ejecución '.$out['id_ejecucion'].PHP_EOL;
