<?php
require_once __DIR__.'/../app/src/services/MotorEnv.php';
$env=MotorEnv::load();
$key=$env['GEMINI_API_KEY']??'';
if($key===''){echo "Clave ausente\n";exit(1);}
$c=curl_init('https://generativelanguage.googleapis.com/v1beta/models');
curl_setopt_array($c,[CURLOPT_HTTPHEADER=>['x-goog-api-key: '.$key],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30]);
$raw=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);$err=curl_errno($c);curl_close($c);
echo 'HTTP '.$status.'; curl '.$err.PHP_EOL;
$data=json_decode((string)$raw,true);
if($status===200){foreach($data['models']??[] as $m)if(in_array('generateContent',$m['supportedGenerationMethods']??[],true))echo $m['name'].PHP_EOL;}
else echo json_encode(['status'=>$data['error']['status']??null,'message'=>str_replace($key,'[REDACTADO]',$data['error']['message']??'Sin detalle')],JSON_UNESCAPED_UNICODE).PHP_EOL;
