<?php
require_once __DIR__.'/bootstrap.php';require_once __DIR__.'/services/MotorEnv.php';
header('Content-Type: application/json; charset=utf-8');
function api_error(int $status,string $msg):void{http_response_code($status);echo json_encode(['error'=>$msg],JSON_UNESCAPED_UNICODE);exit;}
function api_auth():void{$e=MotorEnv::load();$key=$e['N8N_APP_TOKEN']??'';$header=$_SERVER['HTTP_AUTHORIZATION']??'';if($key===''||!hash_equals('Bearer '.$key,$header))api_error(401,'Autorización requerida.');}
function api_input():array{if(strpos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)api_error(415,'Usa application/json.');$raw=file_get_contents('php://input',false,null,0,65537);if(strlen($raw)>65536)api_error(413,'Solicitud demasiado grande.');try{$data=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($data))throw new Exception();return $data;}catch(Throwable $e){api_error(400,'JSON inválido.');}}
