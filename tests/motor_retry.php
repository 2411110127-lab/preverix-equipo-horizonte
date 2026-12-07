<?php
putenv('AI_PROVIDER=gemini');
require __DIR__.'/../app/src/services/MotorApi.php';
$count=0;$raw=file_get_contents(__DIR__.'/fixtures/respuesta_A.json');
$wrap=fn($s)=>json_encode(['candidates'=>[['content'=>['parts'=>[['text'=>$s]]]]]]);
$r=MotorApi::extract('fixture','fixture',function($attempt)use(&$count,$raw,$wrap){$count++;return [200,$wrap($attempt===1?'{}':$raw),0];});
if($count!==2||$r['intentos']!==2||$r['proveedor']!=='fixture_transporte')throw new RuntimeException('Reintento inválido');
echo "OK: VR-1 salida inválida y segunda válida: dos intentos, proveedor fixture.\n";
$count=0;try{MotorApi::extract('fixture','fixture',function()use(&$count,$wrap){$count++;return [200,$wrap('{}'),0];});throw new RuntimeException('Aceptó dos inválidas');}catch(InvalidArgumentException $e){if($count!==2)throw new RuntimeException('Bucle');echo "OK: dos inválidas cancelan, no tercer intento.\n";}
$count=0;try{MotorApi::extract('fixture','fixture',function()use(&$count){$count++;return [429,'{}',0];});throw new LogicException('Aceptó error');}catch(RuntimeException $e){if($count!==1)throw new LogicException('Reintentó cuota');echo "OK: cuota 429 no se reintenta.\n";}
