<?php
declare(strict_types=1);
require_once __DIR__.'/MotorEnv.php';
require_once __DIR__.'/MotorVerifier.php';
final class MotorApi
{
    /** VR-1: dos intentos como máximo; el segundo solo ante salida fuera de esquema. */
    public static function extract(string $text,string $prompt,?callable $testTransport=null): array
    {
        $env=MotorEnv::load();$provider=$env['AI_PROVIDER']??'gemini';
        $key=$env[$provider==='groq'?'GROQ_API_KEY':'GEMINI_API_KEY']??'';
        if ($key==='' && $testTransport===null) throw new RuntimeException('Falta la clave de API en .env. La llamada real sigue pendiente.');
        if (!in_array($provider,['gemini','groq'],true)) throw new RuntimeException('Proveedor no permitido.');
        for ($attempt=1;$attempt<=2;$attempt++) {
            if ($provider==='gemini') {
                $model=$env['GEMINI_MODEL']??'gemini-2.5-flash';
                if (!preg_match('/^[a-zA-Z0-9._-]+$/D',$model)) throw new RuntimeException('Modelo no válido.');
                $url='https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent';
                $body=['systemInstruction'=>['parts'=>[['text'=>$prompt]]],'contents'=>[['role'=>'user','parts'=>[['text'=>json_encode(['texto_fuente'=>$text],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]]]],'generationConfig'=>['temperature'=>0,'maxOutputTokens'=>8192,'responseMimeType'=>'application/json','responseJsonSchema'=>MotorVerifier::schema()]];
                $headers=['Content-Type: application/json','x-goog-api-key: '.$key];
            } else {
                $model=$env['GROQ_MODEL']??'';if ($model==='') throw new RuntimeException('Configura GROQ_MODEL y declara la contingencia de cuota.');
                $url='https://api.groq.com/openai/v1/chat/completions';
                $body=['model'=>$model,'temperature'=>0,'messages'=>[['role'=>'system','content'=>$prompt],['role'=>'user','content'=>json_encode(['texto_fuente'=>$text],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]],'response_format'=>['type'=>'json_schema','json_schema'=>['name'=>'preverix_extractor','strict'=>true,'schema'=>MotorVerifier::schema()]]];
                $headers=['Content-Type: application/json','Authorization: Bearer '.$key];
            }
            if($testTransport!==null){[$status,$response,$error]=$testTransport($attempt);}
            else {$curl=curl_init($url);curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>45,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false]);
            $response=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);$error=curl_errno($curl);curl_close($curl);}
            if ($error || $status<200 || $status>=300) throw new RuntimeException('La API no completó la solicitud (HTTP '.$status.'). No se reintenta un error de acceso/cuota; no se guardaron datos.');
            try { $r=json_decode((string)$response,true,64,JSON_THROW_ON_ERROR);$raw=$provider==='gemini'?implode('',array_column($r['candidates'][0]['content']['parts']??[],'text')):($r['choices'][0]['message']['content']??'');$payload=MotorVerifier::vr1((string)$raw);return ['payload'=>$payload,'intentos'=>$attempt,'proveedor'=>$testTransport===null?$provider:'fixture_transporte','modelo'=>$testTransport===null?$model:'sin API']; }
            catch (Throwable $e) { if ($attempt===2) throw new InvalidArgumentException('VR-1: dos respuestas fuera de esquema; ingesta cancelada.'); }
        }
        throw new RuntimeException('No se obtuvo respuesta.');
    }
}
