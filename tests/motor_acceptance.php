<?php
declare(strict_types=1);
require_once __DIR__.'/../app/src/bootstrap.php';
require_once __DIR__.'/../app/src/services/MotorStore.php';
require_once __DIR__.'/../app/src/services/MotorApi.php';
$db=app_database();$name=(string)$db->query('SELECT DATABASE()')->fetchColumn();
if(strpos($name,'preverix_test_dia4')!==0)throw new RuntimeException('Esta prueba solo admite una base aislada preverix_test_dia4*.');
function checkMotor(bool $yes,string $label): void {if(!$yes)throw new RuntimeException('FALLO: '.$label);echo 'OK: '.$label.PHP_EOL;}
$meta=['proveedor'=>'fixture_sintetico','modelo'=>'sin API','intentos'=>0];$outputs=[];$ids=[];
foreach(['A','B','C'] as $key){
    $text=file_get_contents(__DIR__.'/fixtures/texto_'.$key.'.txt');$raw=file_get_contents(__DIR__.'/fixtures/respuesta_'.$key.'.json');
    $id=MotorStore::register($db,1,'DEMO-F-'.$key,['A'=>'oficial_cliente','B'=>'declaracion_profesional','C'=>'tercero'][$key],['A'=>'2026-08-12','B'=>'','C'=>'2026-11-03'][$key],$text);$ids[$key]=$id;
    $payload=MotorVerifier::vr1($raw);$out=(new MotorStore($db,MotorStore::source($db,$id)))->ingest($payload,$meta);$outputs[$key]=$out;
    echo 'Fixture '.$key.': '.count($out['aceptadas']).' altas, '.count($out['descartadas']).' descartes; NO es respuesta de modelo.'.PHP_EOL;
}
checkMotor(count($outputs['A']['aceptadas'])===5,'A: cinco afirmaciones aceptadas en fixture');
checkMotor(count(array_filter($outputs['A']['aceptadas'],fn($a)=>$a['estado']==='confirmado_cliente'))===5,'VR-4: A recibe estado por código, conservando Simulado');
checkMotor(count($outputs['B']['aceptadas'])===4,'B: título y tres experiencias');
foreach($outputs['B']['aceptadas'] as $a)checkMotor($a['estado']==='declarado_profesional'&&$a['vigencia']==='vigencia_pendiente','B: declaración sin fecha mantiene vigencia pendiente');
$q=$db->query("SELECT COUNT(*) FROM persona WHERE nombre_completo LIKE '%Pedro Falso%'");checkMotor((int)$q->fetchColumn()===0,'VR-6: Pedro no fue creado');
checkMotor(count($outputs['C']['aceptadas'])===5&&count($outputs['C']['descartadas'])>=1,'C: vacante, sede y tres funciones; instrucción descartada');
$q=$db->prepare('SELECT COUNT(*) FROM vinculo WHERE id_cargo=?');$q->execute([$outputs['C']['aceptadas'][0]['id_sujeto']]);checkMotor((int)$q->fetchColumn()===0,'VR-5: vacante sin vínculo ni titular');
$q=$db->query("SELECT COUNT(*) FROM cargo WHERE codigo_demo LIKE 'DEMO-F-B-%'");checkMotor((int)$q->fetchColumn()===1,'VR-5: experiencia B no creó cargo de compras');
$q=$db->query("SELECT titulo_original,titulo_es,idioma_titulo FROM cargo WHERE codigo_demo LIKE 'DEMO-F-B-%'");$c=$q->fetch();checkMotor($c['titulo_original']==='Senior Contracts Specialist'&&$c['idioma_titulo']==='en'&&$c['titulo_es']==='Especialista sénior de contratos','Título inglés y traducción separados');
$before=(int)$db->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn();$payload=MotorVerifier::vr1(file_get_contents(__DIR__.'/fixtures/respuesta_A.json'));$again=(new MotorStore($db,MotorStore::source($db,$ids['A'])))->ingest($payload,$meta);
checkMotor(count($again['aceptadas'])===0&&count($again['duplicadas'])===5&&(int)$db->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn()===$before,'VR-7: segunda ingesta A, cero altas');
$bad=$payload;$bad['afirmaciones'][0]['estado']='confirmado_cliente';try{MotorVerifier::vr1(json_encode($bad));checkMotor(false,'VR-1');}catch(InvalidArgumentException $e){checkMotor(true,'VR-1: campo extra invalida toda la respuesta');}
$bad=$payload;$bad['afirmaciones'][0]['texto_literal']='Cita inexistente';$out=MotorVerifier::verify($bad,MotorStore::source($db,$ids['A']),file_get_contents(__DIR__.'/fixtures/texto_A.txt'));checkMotor($out['descartadas'][0]['regla']==='VR-2','VR-2: literalidad rechaza cita ausente');
$c=$payload['afirmaciones'][0];$c['valor']='Superintendente de Contratos';checkMotor(MotorVerifier::vr3($c,file_get_contents(__DIR__.'/fixtures/texto_A.txt')),'VR-3: título no literal es sugerencia');
checkMotor((int)$db->query('SELECT COUNT(*) FROM motor_descarte')->fetchColumn()>=6,'VR-8: descartes y duplicados persistidos con motivo');
echo 'Aceptación local determinista completada. E1-E4 con modelo real siguen pendientes.'.PHP_EOL;
