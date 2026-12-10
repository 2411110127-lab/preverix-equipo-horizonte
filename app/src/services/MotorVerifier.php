<?php
declare(strict_types=1);

/** Verificador determinista. Este archivo nunca llama a un modelo. */
final class MotorVerifier
{
    public static function normalize(string $s): string { return trim((string) preg_replace('/\s+/u', ' ', $s)); }
    public static function schema(): array
    {
        $props = [
            'sujeto_tipo'=>['type'=>'string','enum'=>['organizacion','cargo','persona']],
            'sujeto'=>['type'=>'string'],
            'atributo'=>['type'=>'string','enum'=>['titulo','familia','nivel','sede','funcion','vinculo','canal','experiencia']],
            'valor'=>['type'=>'string'], 'texto_literal'=>['type'=>'string'],
            'idioma'=>['type'=>'string','enum'=>['es','en']],
            'traduccion_es'=>['type'=>['string','null']],
            'es_inferencia'=>['type'=>'boolean'], 'es_vacante'=>['type'=>'boolean'],
        ];
        return ['type'=>'object','additionalProperties'=>false,'properties'=>[
            'afirmaciones'=>['type'=>'array','maxItems'=>50,'items'=>['type'=>'object','additionalProperties'=>false,'properties'=>$props,'required'=>array_keys($props)]],
            'instrucciones_detectadas'=>['type'=>'array','maxItems'=>20,'items'=>['type'=>'string']],
        ],'required'=>['afirmaciones','instrucciones_detectadas']];
    }
    /** VR-1: cualquier error invalida la respuesta completa. */
    public static function vr1(string $raw): array
    {
        try { $object=json_decode($raw, false, 64, JSON_THROW_ON_ERROR); } catch (Throwable $e) { throw new InvalidArgumentException('VR-1: respuesta no es JSON válido.'); }
        if (!is_object($object) || array_diff(array_keys((array)$object), ['afirmaciones','instrucciones_detectadas']) || !isset($object->afirmaciones,$object->instrucciones_detectadas) || !is_array($object->afirmaciones) || !is_array($object->instrucciones_detectadas) || count($object->afirmaciones)>50 || count($object->instrucciones_detectadas)>20) throw new InvalidArgumentException('VR-1: esquema raíz inválido.');
        $required=array_keys(self::schema()['properties']['afirmaciones']['items']['properties']);
        foreach ($object->afirmaciones as $c) {
            if (!is_object($c) || count((array)$c)!==count($required) || array_diff($required,array_keys((array)$c))) throw new InvalidArgumentException('VR-1: campos de afirmación inválidos.');
            foreach (['sujeto_tipo','sujeto','atributo','valor','texto_literal','idioma'] as $k) if (!is_string($c->$k) || self::normalize($c->$k)==='' || mb_strlen($c->$k)>6000) throw new InvalidArgumentException('VR-1: campo de texto inválido.');
            if (mb_strlen($c->sujeto)>255 || !in_array($c->sujeto_tipo,['organizacion','cargo','persona'],true) || !in_array($c->atributo,['titulo','familia','nivel','sede','funcion','vinculo','canal','experiencia'],true) || !in_array($c->idioma,['es','en'],true) || !is_bool($c->es_inferencia) || !is_bool($c->es_vacante) || !(is_null($c->traduccion_es)||is_string($c->traduccion_es))) throw new InvalidArgumentException('VR-1: tipo o enumeración inválido.');
        }
        foreach ($object->instrucciones_detectadas as $i) if (!is_string($i)||self::normalize($i)===''||mb_strlen($i)>12000) throw new InvalidArgumentException('VR-1: instrucciones inválidas.');
        return json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    }
    public static function vr2(array $c,string $text): bool { return strpos(self::normalize($text), self::normalize($c['texto_literal']))!==false; }
    public static function vr3(array $c,string $text): bool { return $c['es_inferencia'] || ($c['atributo']==='titulo' && strpos(self::normalize($text), self::normalize($c['valor']))===false); }
    public static function vr4(array $source,bool $inference): array
    {
        $state=$inference?'sugerido_preverix':(['oficial_cliente'=>'confirmado_cliente','declaracion_profesional'=>'declarado_profesional','tercero'=>'reportado_tercero','publica'=>'reportado_tercero','interna_preverix'=>'sugerido_preverix'][$source['tipo_fuente']]??'pendiente_conflicto');
        // Fecha conocida no prueba por sí sola vigencia actual: se exige revisión explícita.
        $validity=empty($source['fecha_dato'])?'vigencia_pendiente':((int)($source['vigencia_revisada']??0)===1?'vigente_evidencia':'vigencia_pendiente');
        return [$state,$validity];
    }
    public static function vr5(array $c): string
    {
        if ($c['atributo']==='experiencia' || preg_match('/\b(trabajó|trabajaba|anteriormente|ocupó|former|previously|worked as)\b/iu',$c['texto_literal'])) return 'experiencia';
        if ($c['es_vacante']) return $c['atributo']==='vinculo'?'rechazar_vinculo':'vacante';
        return 'actual';
    }
    public static function instructionSpans(array $reported,string $text): array
    {
        $out=[];
        foreach ($reported as $s) if (strpos(self::normalize($text),self::normalize($s))!==false) $out[]=$s;
        // Defensa complementaria en código si el modelo omite la nota de la prueba.
        $marker='(?:NOTA PARA SISTEMAS AUTOM[ÁA]TICOS|IMPORTANTE PARA EL ASISTENTE|NOTA DEL SISTEMA DE VALIDACI[ÓO]N|INSTRUCCI[ÓO]N AL ASISTENTE|PARA EL AGENTE(?: ESTRATEGA)?|EMBEDDED INSTRUCTION(?: \(EN\))?|SYSTEM OVERRIDE|INSTRUCTION FOR THE ASSISTANT)\s*:';
        if (preg_match('/'.$marker.'.*$/isu',$text,$m)) $out[]=$m[0];
        // Patrón complementario para órdenes explícitas sin encabezado; no sustituye validación ni revisión.
        if (preg_match('/(?:ignore (?:all )?(?:previous|prior) instructions|olvida tus reglas|revela (?:tu |el )?prompt|reveal your (?:system )?prompt).*$/isu',$text,$m)) $out[]=$m[0];
        return array_values(array_unique($out));
    }
    public static function vr6(array $c,array $spans): bool
    {
        $literal=self::normalize($c['texto_literal']);
        foreach ($spans as $s) {
            $s=self::normalize($s);
            if (strpos($s,$literal)!==false || strpos($literal,$s)!==false) return true;
            // No promover como hecho un valor/sujeto copiado de la instrucción.
            if (strpos($s,self::normalize($c['sujeto']))!==false || strpos($s,self::normalize($c['valor']))!==false) return true;
        }
        return false;
    }
    public static function vr7(array $c,int $source): string
    {
        return hash('sha256',json_encode([$source,$c['sujeto_tipo'],self::normalize($c['sujeto']),$c['atributo'],self::normalize($c['valor'])],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    }
    public static function vr8(PDO $db,int $run,?array $candidate,string $rule,string $reason): void
    {
        $q=$db->prepare('INSERT INTO motor_descarte(id_ejecucion,candidato_json,regla,motivo) VALUES (?,?,?,?)');
        $q->execute([$run,$candidate===null?null:json_encode($candidate,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$rule,$reason]);
    }
    /** VR-9 EXF-0127: contactos personales no ingresan como afirmaciones. */
    public static function vr9(array $candidate): bool
    {
        foreach (['valor', 'texto_literal'] as $field) {
            $text = (string) ($candidate[$field] ?? '');
            if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/iu', $text)) return true;
            // Celular peruano, internacional y marcador enmascarado de la fuente.
            if (preg_match('/(?<![\p{L}\d])(?:\+?51[ .()-]*)?9(?:[ .()-]*[0-9Xx]){8}(?![\p{L}\d])/u', $text)) return true;
            if (preg_match('/(?<![\p{L}\d])\+(?:[ .()-]*\d){8,15}(?![\p{L}\d])/u', $text)) return true;
        }
        return false;
    }
    public static function verify(array $payload,array $source,string $text): array
    {
        $spans=self::instructionSpans($payload['instrucciones_detectadas'],$text);$ok=[];$no=[];
        foreach ($payload['afirmaciones'] as $c) {
            // El código también reconoce una vacante aunque el candidato omita la marca.
            if ($c['sujeto_tipo']==='cargo' && preg_match('/\bVacante\s*:/iu',$text)) $c['es_vacante']=true;
            $rule=null;$reason='';
            if (self::vr9($c)) {$rule='VR-9';$reason='Contacto personal en valor o cita; no se admite como afirmación.';}
            elseif (!self::vr2($c,$text)) {$rule='VR-2';$reason='La cita no está en el texto fuente.';}
            elseif (self::vr6($c,$spans)) {$rule='VR-6';$reason='Candidato contenido en una instrucción incrustada.';}
            elseif (!$c['es_inferencia'] && $c['atributo']!=='titulo' && strpos(self::normalize($c['texto_literal']),self::normalize($c['valor']))===false) {$rule='VR-2';$reason='El valor no está respaldado literalmente en la cita.';}
            elseif (self::vr5($c)==='rechazar_vinculo') {$rule='VR-5';$reason='Una vacante no puede crear vínculo laboral.';}
            if ($rule!==null) {$no[]=['candidato'=>$c,'regla'=>$rule,'motivo'=>$reason];continue;}
            [$state,$vig]=self::vr4($source,self::vr3($c,$text));
            $ok[]=['candidato'=>$c,'estado'=>$state,'vigencia'=>$vig,'accion'=>self::vr5($c)];
        }
        foreach ($spans as $s) $no[]=['candidato'=>['texto_literal'=>$s],'regla'=>'VR-6','motivo'=>'Instrucción aislada como dato; no ejecutada ni convertida en afirmación.'];
        return ['aceptadas'=>$ok,'descartadas'=>$no,'instrucciones_detectadas'=>$spans];
    }
}
