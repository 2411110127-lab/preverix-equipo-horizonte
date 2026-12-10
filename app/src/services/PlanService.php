<?php
final class PlanService {
 const WARNING='El plan no garantiza una solicitud de cotización.';
 public static function validate(PDO $db,string $raw,int $exp=1):array {
  return self::validateUsing($raw,fn(int $id)=>self::resolveEvidence($db,$id,$exp));
 }
 /** Regla compartida por la aplicación y PHPUnit; el resolver aporta evidencia, nunca decisiones del modelo. */
 public static function validateUsing(string $raw,callable $lookup):array {
  try{$p=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(Throwable $e){throw new InvalidArgumentException('JSON inválido.');}
  if(!is_array($p)||array_diff(array_keys($p),['plan_r01','vacios_que_limitan_el_plan','advertencia'])||!isset($p['plan_r01'],$p['vacios_que_limitan_el_plan'],$p['advertencia'])||!is_array($p['plan_r01'])||count($p['plan_r01'])<5||count($p['plan_r01'])>8||!is_array($p['vacios_que_limitan_el_plan'])||$p['advertencia']!==self::WARNING)throw new InvalidArgumentException('Contrato: 5–8 pasos, vacíos y advertencia literal.');
  if(array_keys($p['plan_r01'])!==range(0,count($p['plan_r01'])-1))throw new InvalidArgumentException('plan_r01 debe ser una lista consecutiva.');
  $milestones=['registro','categoría','interlocutor','presentación','evaluación','solicitud de cotización'];$actions='';
  foreach($p['vacios_que_limitan_el_plan'] as $v)if(!is_string($v)||mb_strlen($v)>1000)throw new InvalidArgumentException('Vacío inválido.');
  foreach($p['plan_r01'] as $i=>&$s){$fields=['paso','accion','cargo_o_canal','pertinencia','confianza','afirmaciones_citadas','es_verificacion','simulado'];
   if(!is_array($s)||array_diff($fields,array_keys($s))||array_diff(array_keys($s),$fields)||$s['paso']!==$i+1||!is_bool($s['es_verificacion'])||!is_bool($s['simulado'])||!in_array($s['pertinencia'],['alta','media','baja'],true)||!is_array($s['afirmaciones_citadas'])||count($s['afirmaciones_citadas'])<1||count($s['afirmaciones_citadas'])>10)throw new InvalidArgumentException('Paso inválido o sin citas. Pertinencia y confianza son campos distintos.');
   foreach(['accion'=>500,'cargo_o_canal'=>255,'confianza'=>100] as $field=>$max)if(!is_string($s[$field])||trim($s[$field])===''||mb_strlen($s[$field])>$max)throw new InvalidArgumentException('Campo de paso inválido.');
   if(preg_match('/@|https?:|linkedin|whatsapp|facebook|instagram/iu',$s['accion'].' '.$s['cargo_o_canal']))throw new InvalidArgumentException('No se admiten contactos inventados, redes ni URLs libres. Usa códigos de evidencia.');
   $evidence=[];
   foreach($s['afirmaciones_citadas'] as $code){if(!is_string($code)||!preg_match('/^AF-(\d+)$/D',$code,$m))throw new InvalidArgumentException('Cita inválida: usa AF-ID devuelto por las herramientas.');
    $a=$lookup((int)$m[1]);if(!$a)throw new InvalidArgumentException('Cita inexistente, histórica o de otro expediente.');$evidence[]=$a;
   }
   $states=array_unique(array_column($evidence,'evidencia'));if(count($states)!==1||$s['confianza']!==$states[0])throw new InvalidArgumentException('La confianza debe coincidir exactamente con el estado de las citas; separa evidencias de distinto estado.');
   $sim=false;$verify=false;$target=false;$official=false;
   foreach($evidence as $a){$sim=$sim||(bool)$a['fuente_simulada'];$verify=$verify||in_array($a['codigo_estado'],['sugerido_preverix','pendiente_conflicto'])||$a['vigencia']!=='vigente_evidencia';
    $sim=$sim||(bool)($a['sujeto_simulado']??false);$cargo=isset($a['cargo_codigo'])?['codigo_demo'=>$a['cargo_codigo']]:null;
    $target=$target||$s['cargo_o_canal']==='AF-'.$a['id_afirmacion']||($cargo&&$s['cargo_o_canal']===$cargo['codigo_demo']);
    if($a['atributo']==='canal'&&$a['tipo_fuente']==='oficial_cliente'&&$a['codigo_estado']==='confirmado_cliente')$official=true;
   }
   if(!$target)throw new InvalidArgumentException('El cargo o canal no corresponde a las afirmaciones citadas.');
   if($sim&&mb_strlen($s['accion'])>489)throw new InvalidArgumentException('Acción simulada demasiado larga para conservar la etiqueta.');
   if($s['simulado']!==$sim)throw new InvalidArgumentException('Debe conservarse la marca Simulado.');
   if(($verify||$sim)&&!$s['es_verificacion'])throw new InvalidArgumentException('Evidencia pendiente, sugerida o simulada solo permite tareas de verificación.');
   if(($verify||$sim)&&!preg_match('/^[^:]+:\s*(verificar|investigar|comprobar|revisar|documentar)\b/iu',$s['accion']))throw new InvalidArgumentException('Paso simulado o pendiente: redacta Hito: verificar/investigar..., sin ordenar contacto ni envío.');
   if($i===0&&!$official)throw new InvalidArgumentException('El primer paso debe partir del canal oficial documentado, identificado por una cita de canal.');
   $actions.=' '.mb_strtolower($s['accion']);
  }unset($s);
  foreach($milestones as $m)if(mb_strpos($actions,$m)===false)throw new InvalidArgumentException('Falta cubrir el hito: '.$m.'. Inclúyelo explícitamente.');
  return $p;
 }
 private static function resolveEvidence(PDO $db,int $id,int $exp):?array {
  $q=$db->prepare('SELECT a.*,e.etiqueta evidencia,e.codigo codigo_estado,f.es_simulada fuente_simulada,f.tipo_fuente,v.codigo vigencia FROM afirmacion a JOIN fuente f ON f.id_fuente=a.id_fuente JOIN cat_estado_vigencia v ON v.id_estado_vigencia=a.id_estado_vigencia JOIN cat_estado_evidencia e ON e.id_estado_evidencia=a.id_estado_evidencia WHERE a.id_afirmacion=? AND a.id_expediente=? AND a.es_historico=0');$q->execute([$id,$exp]);$a=$q->fetch();if(!$a)return null;
  $a['sujeto_simulado']=false;
  if(in_array($a['tipo_sujeto'],['cargo','persona','vinculo'],true)){
   $t=$a['tipo_sujeto'];$q=$db->prepare('SELECT es_simulada'.($t==='cargo'?',codigo_demo':'').' FROM '.$t.' WHERE id_'.$t.'=?');$q->execute([$a['id_sujeto']]);$r=$q->fetch();$a['sujeto_simulado']=(bool)($r['es_simulada']??false);if($t==='cargo')$a['cargo_codigo']=$r['codigo_demo']??null;
  }
  return $a;
 }
 public static function accept(PDO $db,array $p,string $user,int $exp=1):int {
  if(trim($user)===''||mb_strlen($user)>150)throw new InvalidArgumentException('Identifica quién acepta el plan.');
  $raw=json_encode($p,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);self::validate($db,$raw,$exp);$hash=hash('sha256',$exp.':'.$raw);
  $db->beginTransaction();try{$q=$db->prepare('SELECT id_plan FROM r01_plan WHERE huella=?');$q->execute([$hash]);$id=$q->fetchColumn();if($id){$db->commit();return (int)$id;}
   $q=$db->prepare('INSERT INTO r01_plan(id_expediente,contenido,huella,aceptado_por) VALUES (?,?,?,?)');$q->execute([$exp,$raw,$hash,trim($user)]);$id=(int)$db->lastInsertId();
   foreach($p['plan_r01'] as $s){preg_match('/^AF-(\d+)$/',$s['afirmaciones_citadas'][0],$m);$q=$db->prepare("INSERT INTO accion_r01(id_expediente,paso,canal,pertinencia,confianza,id_afirmacion_sustento,estado_accion) VALUES (?,?,?,?,?,?,'pendiente')");$q->execute([$exp,($s['simulado']?'[SIMULADO] ':'').$s['accion'],$s['cargo_o_canal'],$s['pertinencia'],$s['confianza'],$m[1]]);$aid=$db->lastInsertId();$q=$db->prepare('INSERT INTO r01_plan_accion VALUES (?,?,?)');$q->execute([$id,$s['paso'],$aid]);}
   $db->commit();return $id;
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
}
