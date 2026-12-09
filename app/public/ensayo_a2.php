<?php
require __DIR__.'/../src/bootstrap.php';require __DIR__.'/../src/day5_view.php';require __DIR__.'/../src/services/AuditorService.php';
$error='';$after=null;$before=null;$changed=null;
try{$cfg=app_config()['database'];$cfg['name']='preverix_test_dia4_d5_a2';$db=Database::connect($cfg);$before=AuditorService::run($db,1,true);
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_is_valid($_POST['csrf_token']??null))throw new InvalidArgumentException('Sesión inválida. Recarga.');
  $all=($_POST['modo']??'')==='todas';$db->beginTransaction();
  foreach($before['detalle'] as $cell){if(!$all&&$cell['estado']!=='sin_evidencia')continue;
   $q=$db->prepare('SELECT id_cargo FROM cargo WHERE familia_funcional=? AND nivel_jerarquico=? ORDER BY id_cargo LIMIT 1');$q->execute([$cell['familia'],$cell['nivel']]);$id=$q->fetchColumn();
   $q=$db->prepare("INSERT INTO afirmacion(id_afirmacion_raiz,id_fuente,id_expediente,sujeto,tipo_sujeto,id_sujeto,atributo,valor,cita_literal,id_estado_evidencia,id_estado_vigencia,version,es_historico,atestacion_usuario,usuario_atestacion,fecha_atestacion,id_celda) VALUES (?,4,1,'ENSAYO A2','cargo',?,'ensayo_a2','[DEMO] confirmación de prueba','[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',1,1,1,0,'Ensayo temporal, no confirmación real','Prueba automatizada',NOW(),?)");$q->execute([random_bytes(16),$id,$cell['id_celda']]);$changed=$cell['id_celda'];if(!$all)break;
  }
  $after=AuditorService::run($db,1,true);$db->rollBack();
 }
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$error='Ensayo no disponible. Prepara la base aislada según README.';http_response_code(503);}
d5_header('Ensayo aislado A2');?><p class="notice"><strong>SIMULACIÓN, no acredita hechos ni cobertura real.</strong> Se inserta una afirmación DEMO en una transacción de una base de prueba, se vuelve a auditar y se revierte. No modifica la base del expediente.</p><?php if($error):?><p><?=h($error)?></p><?php else:?><form method="post" class="no-print"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><button class="button-primary" name="modo" value="una">Insertar confirmación DEMO en una celda vacía</button> <button class="button-secondary" name="modo" value="todas">Simular evidencia en las nueve celdas</button></form><h2>Antes</h2><?php d5_map($before);if($after):?><h2>Después de insertar (cambio temporal)</h2><?php d5_map($after);?><p class="notice"><?=h($after['limite_declarado']['nota'])?></p><p>Transacción revertida; no se conservó la afirmación de prueba.</p><?php endif;endif;d5_footer();
