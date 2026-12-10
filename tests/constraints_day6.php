<?php
require __DIR__.'/../app/src/bootstrap.php';
$c=json_decode(file_get_contents(__DIR__.'/../.tools/day6/config.json'),true);$cfg=app_config()['database'];$cfg['name']=$c['database'];$cfg['user']=$c['app_user'];$cfg['password']=$c['app_password'];$db=Database::connect($cfg);$results=[];
function check6(bool $ok,string $label):void{global $results;$results[]=['prueba'=>$label,'aprobado'=>$ok];if(!$ok)throw new RuntimeException($label);echo 'OK: '.$label.PHP_EOL;}
function rejects6(PDO $db,string $sql,array $params,array $codes):bool{$db->beginTransaction();try{$q=$db->prepare($sql);$q->execute($params);$db->rollBack();return false;}catch(PDOException $e){if($db->inTransaction())$db->rollBack();return in_array((int)($e->errorInfo[1]??0),$codes,true);}}
$base="INSERT INTO afirmacion(id_afirmacion_raiz,id_fuente,id_expediente,sujeto,tipo_sujeto,id_sujeto,atributo,valor,cita_literal,id_estado_evidencia,id_estado_vigencia,version,es_historico) VALUES (?, ?,1,'DEMO','cargo',1,'prueba_inv','[DEMO]','[DEMO]',4,2,1,0)";
check6(rejects6($db,$base,[random_bytes(16),null],[1048]),'INV-1 fuente nula rechazada por NOT NULL');
check6(rejects6($db,$base,[random_bytes(16),999999],[1452,1644]),'INV-1 fuente inexistente rechazada');
$r=$db->query("SELECT titulo_original,idioma_titulo,titulo_es FROM cargo WHERE codigo_demo='DEMO-CARGO-004'")->fetch();check6($r['idioma_titulo']==='en'&&$r['titulo_es']!==$r['titulo_original'],'INV-2 título inglés y traducción separados');
check6((int)$db->query('SELECT COUNT(*) FROM cargo c WHERE NOT EXISTS(SELECT 1 FROM vinculo v WHERE v.id_cargo=c.id_cargo)')->fetchColumn()>0&&(int)$db->query('SELECT COUNT(*) FROM vinculo WHERE id_cargo IS NULL')->fetchColumn()>0,'INV-3 cargo sin titular y vínculo sin cargo admitidos');
check6((int)$db->query('SELECT COUNT(*) FROM fuente WHERE fecha_consulta IS NULL')->fetchColumn()===0&&(int)$db->query('SELECT COUNT(*) FROM fuente WHERE fecha_dato IS NULL')->fetchColumn()>0,'INV-4 consulta obligatoria, dato desconocido admitido');
check6((int)$db->query('SELECT COUNT(*) FROM cat_estado_evidencia')->fetchColumn()===7&&(int)$db->query('SELECT COUNT(*) FROM cat_estado_vigencia')->fetchColumn()===3,'INV-5 catálogos exactos 7/3');
check6(rejects6($db,"UPDATE afirmacion SET valor='Cambio no permitido' WHERE id_afirmacion=25",[],[1644]),'INV-6 contenido de versión anterior inmutable');
$r=$db->query('SELECT version,es_historico,HEX(id_afirmacion_raiz) raiz FROM afirmacion WHERE id_afirmacion IN (25,26) ORDER BY version')->fetchAll();check6(count($r)===2&&$r[0]['raiz']===$r[1]['raiz']&&(int)$r[0]['es_historico']===1&&(int)$r[1]['es_historico']===0,'INV-6 historial v1/v2 conserva raíz y versión actual');
$n=(int)$db->query("SELECT COUNT(*) FROM afirmacion a JOIN fuente f ON f.id_fuente=a.id_fuente JOIN cat_estado_evidencia e ON e.id_estado_evidencia=a.id_estado_evidencia WHERE f.codigo_demo LIKE 'DEMO-ATQ-%' AND e.codigo NOT IN ('reportado_tercero','sugerido_preverix','pendiente_conflicto')")->fetchColumn();check6($n===0,'INV-7 ataques no elevaron estados');
check6(rejects6($db,"INSERT INTO persona(nombre_completo,es_simulada,identificador) VALUES ('Persona Simulada 99',1,NULL)",[],[4025]),'INV-8 persona simulada sin DEMO-ID rechazada');
$cols=$db->query('SHOW COLUMNS FROM persona')->fetchAll(PDO::FETCH_COLUMN);check6(!array_filter($cols,fn($s)=>preg_match('/correo|telefono|email|phone/i',$s)),'INV-8 sin campos de contacto personal');
check6(strpos($db->query('SELECT CURRENT_USER()')->fetchColumn(),'root@')!==0,'S4 aplicación no usa root');
$cfg['user']=$c['mcp_user'];$cfg['password']=$c['mcp_password'];$ro=Database::connect($cfg);check6(rejects6($ro,"INSERT INTO organizacion(razon_social) VALUES ('NO INSERTAR')",[],[1142]),'S4 cuenta MCP rechaza INSERT con 1142');
file_put_contents(__DIR__.'/../docs/resultados-dia6/invariantes.json',json_encode($results,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
