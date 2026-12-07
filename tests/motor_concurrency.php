<?php
declare(strict_types=1);
require_once __DIR__.'/../app/src/bootstrap.php';
require_once __DIR__.'/../app/src/services/MotorStore.php';
$db=app_database();$name=(string)$db->query('SELECT DATABASE()')->fetchColumn();
if(strpos($name,'preverix_test_dia4')!==0)throw new RuntimeException('Solo base aislada.');
if(($argv[1]??'')==='worker'){
    $s=MotorStore::source($db,(int)$argv[2]);$p=MotorVerifier::vr1(file_get_contents(__DIR__.'/fixtures/respuesta_A.json'));
    $o=(new MotorStore($db,$s))->ingest($p,['proveedor'=>'fixture_sintetico','modelo'=>'sin API','intentos'=>0]);
    echo json_encode(['altas'=>count($o['aceptadas']),'duplicadas'=>count($o['duplicadas'])]);exit;
}
$id=MotorStore::register($db,1,'DEMO-F-A-CONC','oficial_cliente','2026-08-12',file_get_contents(__DIR__.'/fixtures/texto_A.txt'));
$children=[];
for($i=0;$i<2;$i++){
    $process=proc_open([PHP_BINARY,__FILE__,'worker',(string)$id],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    if(!is_resource($process))throw new RuntimeException('No se pudo iniciar el worker.');
    fclose($pipes[0]);$children[]=[$process,$pipes];
}
$counts=[];
foreach($children as [$process,$pipes]){
    $raw=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($process);
    if($exit!==0)throw new RuntimeException('Worker falló: '.$err);$counts[]=json_decode($raw,true,32,JSON_THROW_ON_ERROR)['altas'];
}
sort($counts);if($counts!==[0,5])throw new RuntimeException('Concurrencia inválida: '.json_encode($counts));
$q=$db->prepare('SELECT COUNT(*) FROM motor_idempotencia WHERE id_fuente=?');$q->execute([$id]);if((int)$q->fetchColumn()!==5)throw new RuntimeException('Se duplicaron filas.');
echo 'OK: dos workers concurrentes, altas [0,5], cinco claves únicas; sin duplicados.'.PHP_EOL;
