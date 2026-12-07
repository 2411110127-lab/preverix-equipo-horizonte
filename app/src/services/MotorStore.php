<?php
declare(strict_types=1);
require_once __DIR__.'/MotorVerifier.php';
final class MotorStore
{
    private PDO $db;
    private array $source;
    private int $org;
    public function __construct(PDO $db,array $source) { $this->db=$db;$this->source=$source;$q=$db->prepare('SELECT id_organizacion FROM expediente WHERE id_expediente=?');$q->execute([$source['id_expediente']]);$this->org=(int)$q->fetchColumn(); }
    public static function source(PDO $db,int $id): array
    {
        $q=$db->prepare('SELECT f.*,m.texto,m.texto_hash,m.vigencia_revisada FROM fuente f JOIN motor_fuente m ON m.id_fuente=f.id_fuente WHERE f.id_fuente=?');$q->execute([$id]);$s=$q->fetch();if (!$s) throw new InvalidArgumentException('Registra primero la fuente y su texto.');return $s;
    }
    public static function register(PDO $db,int $exp,string $code,string $type,string $date,string $text): int
    {
        if (!preg_match('/^DEMO-[A-Z0-9-]{1,24}$/D',$code) || !in_array($type,['oficial_cliente','declaracion_profesional','tercero'],true) || mb_strlen($text)<10 || mb_strlen($text)>12000) throw new InvalidArgumentException('Revisa código DEMO, tipo y texto de 10 a 12000 caracteres.');
        if ($date!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date) || date('Y-m-d',strtotime($date))!==$date)) throw new InvalidArgumentException('Fecha del dato inválida.');
        $q=$db->prepare('SELECT f.id_fuente,f.tipo_fuente,f.fecha_dato,m.texto_hash FROM fuente f LEFT JOIN motor_fuente m ON m.id_fuente=f.id_fuente WHERE f.codigo_demo=?');$q->execute([$code]);$old=$q->fetch();
        if ($old) { if ($old['texto_hash']!==hash('sha256',$text)||$old['tipo_fuente']!==$type||$old['fecha_dato']!==($date===''?null:$date)) throw new InvalidArgumentException('Ese código existe con otro texto o contexto. Registra una nueva fuente.');return (int)$old['id_fuente']; }
        $db->beginTransaction();try {
            $q=$db->prepare('INSERT INTO fuente(url_o_documento,autor,seccion,fecha_consulta,fecha_dato,tipo_fuente,es_simulada,codigo_demo,id_expediente) VALUES (?,?,?,CURRENT_DATE,?,?,1,?,?)');$q->execute(['Documento simulado '.$code,'Fixture del Documento 4','Texto de prueba íntegro',$date===''?null:$date,$type,$code,$exp]);$id=(int)$db->lastInsertId();
            $q=$db->prepare('INSERT INTO motor_fuente(id_fuente,texto,texto_hash,vigencia_revisada) VALUES (?,?,?,0)');$q->execute([$id,$text,hash('sha256',$text)]);$db->commit();return $id;
        } catch(Throwable $e) {$db->rollBack();throw $e;}
    }
    private function entity(string $type,string $name,callable $create): int
    {
        $name=MotorVerifier::normalize($name);$hash=hash('sha256',$name);$q=$this->db->prepare('SELECT id_entidad FROM motor_entidad WHERE id_fuente=? AND tipo=? AND nombre_hash=?');$q->execute([$this->source['id_fuente'],$type,$hash]);$id=$q->fetchColumn();if ($id!==false)return (int)$id;
        $id=$create();$q=$this->db->prepare('INSERT INTO motor_entidad VALUES (?,?,?,?)');$q->execute([$this->source['id_fuente'],$type,$hash,$id]);return $id;
    }
    private function cargo(string $name,string $language='es',?string $translation=null): int
    {
        if (mb_strlen($name)>255) throw new InvalidArgumentException('Título demasiado largo.');
        return $this->entity('cargo',$name,function()use($name,$language,$translation){
            $family=preg_match('/contrat|contract/iu',$name)?'contratos':(preg_match('/almacen|inventar|warehouse|material/iu',$name)?'materiales_almacenes':'compras_bienes');
            $level=preg_match('/gerent|manager/iu',$name)?'gerencia':(preg_match('/superintend|jef|head/iu',$name)?'jefatura_superintendencia':'profesional');
            // Familia/nivel son clasificación operativa para filtros, no autoridad de compra.
            $code=$this->source['codigo_demo'].'-C-'.substr(bin2hex(random_bytes(4)),0,8);
            $q=$this->db->prepare('INSERT INTO cargo(id_organizacion,titulo_original,idioma_titulo,titulo_es,familia_funcional,nivel_jerarquico,es_simulada,codigo_demo) VALUES (?,?,?,?,?,?,1,?)');$q->execute([$this->org,$name,$language,$translation,$family,$level,$code]);return (int)$this->db->lastInsertId();
        });
    }
    private function persona(string $name): int
    {
        if (strpos($name,'DEMO ')!==0) throw new InvalidArgumentException('El Día 4 solo materializa personas del fixture con nombre DEMO.');
        return $this->entity('persona',$name,function()use($name){
            $used=$this->db->query('SELECT identificador FROM persona WHERE es_simulada=1')->fetchAll(PDO::FETCH_COLUMN);$n=1;while(in_array('DEMO-'.str_pad((string)$n,3,'0',STR_PAD_LEFT),$used,true)&&$n<=999)$n++;if($n>999)throw new RuntimeException('Sin identificadores DEMO disponibles.');
            $q=$this->db->prepare('INSERT INTO persona(nombre_completo,es_simulada,identificador) VALUES (?,1,?)');$q->execute([$name,'DEMO-'.str_pad((string)$n,3,'0',STR_PAD_LEFT)]);return (int)$this->db->lastInsertId();
        });
    }
    private function link(int $person,int $cargo): void
    {
        $q=$this->db->prepare('SELECT id_vinculo FROM vinculo WHERE id_persona=? AND id_cargo=? AND id_organizacion=?');$q->execute([$person,$cargo,$this->org]);if ($q->fetchColumn()!==false)return;
        $q=$this->db->prepare('INSERT INTO vinculo(id_persona,id_organizacion,id_cargo,es_simulada,codigo_demo,estado_vinculo) VALUES (?,?,?,1,?,?)');$q->execute([$person,$this->org,$cargo,$this->source['codigo_demo'].'-V-'.bin2hex(random_bytes(4)),'desconocido']);
    }
    private function subject(array $item): array
    {
        $c=$item['candidato'];
        if ($c['sujeto_tipo']==='organizacion') return ['organizacion',$this->org,$c['sujeto']];
        if ($c['sujeto_tipo']==='persona') {
            $pid=$this->persona($c['sujeto']);
            if (in_array($c['atributo'],['titulo','vinculo'],true) && $item['accion']!=='experiencia' && !$c['es_vacante'] && $item['estado']!=='sugerido_preverix') {
                // Un vínculo se materializa solo si la cita menciona persona y cargo.
                if (strpos(MotorVerifier::normalize($c['texto_literal']),MotorVerifier::normalize($c['sujeto']))===false || strpos(MotorVerifier::normalize($c['texto_literal']),MotorVerifier::normalize($c['valor']))===false) throw new InvalidArgumentException('VR-5: la cita no acredita persona y cargo juntos.');
                $cid=$this->cargo($c['valor'],$c['idioma'],$c['traduccion_es']);$this->link($pid,$cid);
            }
            return ['persona',$pid,$c['sujeto']];
        }
        // Experiencia nunca crea ni cambia cargo actual.
        if ($c['atributo']==='experiencia') throw new InvalidArgumentException('VR-5: experiencia requiere sujeto persona u organización, no crea cargo.');
        $title=$c['atributo']==='titulo'?$c['valor']:$c['sujeto'];$id=$this->cargo($title,$c['idioma'],$c['atributo']==='titulo'?$c['traduccion_es']:null);
        return ['cargo',$id,$title];
    }
    public function ingest(array $payload,array $meta): array
    {
        $db=$this->db;$lock='preverix_motor_'.($db->query('SELECT DATABASE()')->fetchColumn());
        $q=$db->prepare('SELECT GET_LOCK(?,10)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)throw new RuntimeException('Otra ingesta está activa; vuelve a intentar.');
        try {
            $verified=MotorVerifier::verify($payload,$this->source,$this->source['texto']);
            $db->beginTransaction();
            $q=$db->prepare('INSERT INTO motor_ejecucion(id_fuente,proveedor,modelo,prompt_version,intentos,propuestas,estado) VALUES (?,?,?,?,?,?,?)');$q->execute([$this->source['id_fuente'],$meta['proveedor'],$meta['modelo'],$meta['prompt_version']??'extractor_v1',$meta['intentos'],count($payload['afirmaciones']),'verificando']);$run=(int)$db->lastInsertId();
            $accepted=[];$duplicates=[];$discarded=$verified['descartadas'];
            foreach($verified['aceptadas'] as $item) {
                $c=$item['candidato'];$key=MotorVerifier::vr7($c,(int)$this->source['id_fuente']);$q=$db->prepare('SELECT id_afirmacion FROM motor_idempotencia WHERE clave=?');$q->execute([$key]);$old=$q->fetchColumn();
                if($old===false && $c['sujeto_tipo']==='organizacion') {
                    // La organización se resuelve al expediente, no a la etiqueta variable del modelo.
                    $q=$db->prepare("SELECT id_afirmacion FROM afirmacion WHERE id_fuente=? AND tipo_sujeto='organizacion' AND id_sujeto=? AND atributo=? AND valor=? AND es_historico=0 LIMIT 1");
                    $q->execute([$this->source['id_fuente'],$this->org,$c['atributo'],$c['valor']]);$old=$q->fetchColumn();
                }
                if($old!==false){$duplicates[]=['id_afirmacion'=>(int)$old,'regla'=>'VR-7','candidato'=>$c];continue;}
                $db->exec('SAVEPOINT candidato');
                try {
                    [$type,$id,$label]=$this->subject($item);
                    $q=$db->prepare('SELECT id_estado_evidencia FROM cat_estado_evidencia WHERE codigo=?');$q->execute([$item['estado']]);$evidence=(int)$q->fetchColumn();$q=$db->prepare('SELECT id_estado_vigencia FROM cat_estado_vigencia WHERE codigo=?');$q->execute([$item['vigencia']]);$validity=(int)$q->fetchColumn();
                    $q=$db->prepare('INSERT INTO afirmacion(id_afirmacion_raiz,id_fuente,id_expediente,sujeto,tipo_sujeto,id_sujeto,atributo,valor,cita_literal,id_estado_evidencia,id_estado_vigencia,version,es_historico) VALUES (?,?,?,?,?,?,?,?,?,?,?,1,0)');
                    $q->execute([random_bytes(16),$this->source['id_fuente'],$this->source['id_expediente'],$label,$type,$id,$c['atributo'],$c['valor'],$c['texto_literal'],$evidence,$validity]);$aid=(int)$db->lastInsertId();
                    $q=$db->prepare('INSERT INTO motor_idempotencia VALUES (?,?,?)');$q->execute([$key,$this->source['id_fuente'],$aid]);$accepted[]=array_merge($item,['id_afirmacion'=>$aid,'tipo_sujeto'=>$type,'id_sujeto'=>$id,'simulado'=>true,'codigo_fuente'=>$this->source['codigo_demo']]);
                    $db->exec('RELEASE SAVEPOINT candidato');
                } catch(InvalidArgumentException $e) {$db->exec('ROLLBACK TO SAVEPOINT candidato');$discarded[]=['candidato'=>$c,'regla'=>'VR-5','motivo'=>$e->getMessage()];}
            }
            foreach($discarded as $d)MotorVerifier::vr8($db,$run,$d['candidato'],$d['regla'],$d['motivo']);
            foreach($duplicates as $d)MotorVerifier::vr8($db,$run,$d['candidato'],'VR-7','Duplicada: no insertada de nuevo.');
            $q=$db->prepare('UPDATE motor_ejecucion SET aceptadas=?,duplicadas=?,descartadas=?,estado=? WHERE id_ejecucion=?');$q->execute([count($accepted),count($duplicates),count($discarded),'completada',$run]);$db->commit();
            return ['id_ejecucion'=>$run,'propuestas'=>count($payload['afirmaciones']),'aceptadas'=>$accepted,'duplicadas'=>$duplicates,'descartadas'=>$discarded,'instrucciones_detectadas'=>$verified['instrucciones_detectadas'],'proveedor'=>$meta['proveedor'],'modelo'=>$meta['modelo']];
        } catch(Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
        finally {$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
    }
    public static function failure(PDO $db,int $source,string $rule,string $reason): void
    {
        $q=$db->prepare("INSERT INTO motor_ejecucion(id_fuente,proveedor,modelo,prompt_version,intentos,estado) VALUES (?,'configurado','no completado','extractor_v1',2,'rechazada')");$q->execute([$source]);MotorVerifier::vr8($db,(int)$db->lastInsertId(),null,$rule,$reason);
    }
}
