<?php
/** Auditor determinista. No realiza llamadas de red ni escribe en la base. */
final class AuditorService {
 const CIERRE='Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';
 const ESTADOS=['no_aplica'=>'No aplica','sin_evidencia'=>'Sin evidencia','solo_sugerida'=>'Solo sugerida','evidencia_parcial'=>'Evidencia parcial','con_evidencia_cliente'=>'Con evidencia del cliente'];
 public static function run(PDO $db,int $exp=1,bool $ensayo=false):array {
  $q=$db->prepare('SELECT * FROM celda_matriz WHERE id_expediente=? ORDER BY id_celda');$q->execute([$exp]);$cells=$q->fetchAll();
  if(count($cells)!==9)throw new RuntimeException('Se requieren las nueve celdas de la matriz.');
  $q=$db->prepare("SELECT DISTINCT c.id_cargo,c.codigo_demo,c.titulo_original,c.familia_funcional,c.nivel_jerarquico,c.es_simulada FROM cargo c JOIN expediente e ON e.id_organizacion=c.id_organizacion WHERE e.id_expediente=?");$q->execute([$exp]);$cargos=$q->fetchAll();
  $q=$db->prepare("SELECT a.*,ee.codigo estado,ev.codigo vigencia,f.es_simulada fuente_simulada FROM afirmacion a JOIN fuente f ON f.id_fuente=a.id_fuente JOIN cat_estado_evidencia ee ON ee.id_estado_evidencia=a.id_estado_evidencia JOIN cat_estado_vigencia ev ON ev.id_estado_vigencia=a.id_estado_vigencia WHERE a.id_expediente=? AND a.es_historico=0");$q->execute([$exp]);$claims=$q->fetchAll();
  $q=$db->query("SELECT id_vinculo,id_cargo,id_persona,es_simulada FROM vinculo WHERE id_cargo IS NOT NULL AND estado_vinculo<>'inactivo'");$links=$q->fetchAll();
  $detail=[];$gaps=[];$count=0;
  foreach($cells as $cell){$cs=array_values(array_filter($cargos,fn($c)=>$c['familia_funcional']===$cell['familia_funcional']&&$c['nivel_jerarquico']===$cell['nivel_jerarquico']));$ids=array_column($cs,'id_cargo');$eligible=[];$all=[];
   foreach($claims as $a){$matches=$a['tipo_sujeto']==='cargo'&&in_array($a['id_sujeto'],$ids);$sim=(bool)$a['fuente_simulada'];
    foreach($cs as $c)if($a['tipo_sujeto']==='cargo'&&$a['id_sujeto']==$c['id_cargo'])$sim=$sim||(bool)$c['es_simulada'];
    foreach($links as $l)if(in_array($l['id_cargo'],$ids)&&(($a['tipo_sujeto']==='persona'&&$a['id_sujeto']==$l['id_persona'])||($a['tipo_sujeto']==='vinculo'&&$a['id_sujeto']==$l['id_vinculo']))){$matches=true;$sim=$sim||(bool)$l['es_simulada'];}
    if(!$matches)continue;$all[]=$a;
    if(($ensayo||!$sim)&&$a['vigencia']==='vigente_evidencia')$eligible[]=$a;
   }
   $state=self::state((bool)$cell['aplicable'],$eligible);$why=['no_aplica'=>'Celda marcada como no aplicable.','sin_evidencia'=>'Sin afirmaciones vigentes admisibles; DEMO no acredita cobertura real.','solo_sugerida'=>'Solo sugerencias o datos pendientes.','evidencia_parcial'=>'Respaldo parcial sin confirmación vigente del cliente o corroboración independiente.','con_evidencia_cliente'=>'Existe respaldo vigente confirmado o corroborado.'][$state];
   $f=['compras_bienes'=>['compras','procurement'],'contratos'=>['contratos','contracts'],'materiales_almacenes'=>['materiales almacenes','materials warehouse']][$cell['familia_funcional']];$n=['gerencia'=>['gerente','manager'],'jefatura_superintendencia'=>['jefatura superintendencia','head superintendent'],'profesional'=>['especialista','specialist']][$cell['nivel_jerarquico']];
   $task=['motivo'=>$why,'consulta_es'=>'"Minera Las Bambas" "'.$f[0].'" "'.$n[0].'"','consulta_en'=>'"Las Bambas" "'.$f[1].'" "'.$n[1].'"','origen'=>'codigo','accion'=>'Investigar fuentes públicas oficiales y verificar el atributo antes de confirmar.'];
   $special=['compras_bienes/jefatura_superintendencia'=>['"Minera Las Bambas" "compras" "jefe"','"Las Bambas" "procurement" "head"'],'compras_bienes/profesional'=>['"Minera Las Bambas" "comprador"','"Las Bambas" "buyer"'],'materiales_almacenes/jefatura_superintendencia'=>['"Minera Las Bambas" "almacenes" "superintendente"','"Las Bambas" "warehouse" "superintendent"']];$sk=$cell['familia_funcional'].'/'.$cell['nivel_jerarquico'];if(isset($special[$sk])){[$task['consulta_es'],$task['consulta_en']]=$special[$sk];}
   $row=['id_celda' =>(int)$cell['id_celda'],'familia'=>$cell['familia_funcional'],'nivel'=>$cell['nivel_jerarquico'],'estado'=>$state,'etiqueta'=>self::ESTADOS[$state],'motivo'=>$why,'cargos'=>count($cs),'afirmaciones'=>count($all),'afirmaciones_admisibles'=>count($eligible),'lista_cargos'=>$cs,'tarea_correctiva'=>in_array($state,['no_aplica','con_evidencia_cliente'])?null:$task];$detail[]=$row;
   if($state==='con_evidencia_cliente')$count++;if($row['tarea_correctiva'])$gaps[]=$row;
  }
  return self::summarize($detail,$exp,$ensayo);
 }
 /** Cierre determinista testeable con nueve celdas fijas, sin base ni API. */
 public static function summarize(array $detail,int $exp=1,bool $ensayo=false):array {
  if(count($detail)!==9)throw new InvalidArgumentException('La matriz requiere nueve celdas.');
  $gaps=array_values(array_filter($detail,fn($c)=>!in_array($c['estado'],['no_aplica','con_evidencia_cliente'],true)));
  $count=count(array_filter($detail,fn($c)=>$c['estado']==='con_evidencia_cliente'));
  return ['id_expediente'=>$exp,'modo'=>$ensayo?'ENSAYO SIMULADO: no acredita cobertura real':'evidencia_real','resumen'=>['celdas_con_evidencia'=>$count,'celdas_vacias'=>count(array_filter($detail,fn($c)=>$c['estado']==='sin_evidencia')),'total_vacios'=>count($gaps),'cobertura_total'=>false,'recomendaciones_disponibles'=>true],'detalle'=>$detail,'vacios'=>$gaps,'limite_declarado'=>['nota'=>$gaps?'La ausencia de evidencia no implica inexistencia; la investigación no es exhaustiva.':self::CIERRE]];
 }
 public static function state(bool $applicable,array $a):string {
  if(!$applicable)return 'no_aplica';if(!$a)return 'sin_evidencia';$states=array_column($a,'estado');
  if(array_intersect($states,['confirmado_cliente','corroborado_independiente']))return 'con_evidencia_cliente';
  if(count(array_diff($states,['sugerido_preverix','pendiente_conflicto']))===0)return 'solo_sugerida';
  // Validación personal no sustituye corroboración pública ni autoridad acreditada.
  return 'evidencia_parcial';
 }
}
