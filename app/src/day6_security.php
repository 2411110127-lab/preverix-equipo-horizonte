<?php
/** Endurecimiento del despliegue DEMO. No añade funciones de negocio. */
if(getenv('PREVERIX_DAY6')==='1'){
 ini_set('display_errors','0');ini_set('display_startup_errors','0');
 set_exception_handler(static function(Throwable $e):void{http_response_code(503);header('Content-Type: text/plain; charset=utf-8');echo 'Servicio temporalmente no disponible. Revisa la configuración local.';error_log('PREVERIX Día 6: error controlado '.get_class($e));});
 if(getenv('PREVERIX_DB_USER')==='root'||!getenv('PREVERIX_DB_USER')){http_response_code(503);exit('El despliegue requiere un usuario propio de aplicación.');}
 if(($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https')$_SERVER['HTTPS']='on';
 if(PHP_SAPI!=='cli'){
  $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
  if(in_array($path,['/ensayo_a2.php','/estratega.php'],true)){http_response_code(404);exit('Recurso no publicado en la demostración.');}
  // Lectura pública; toda escritura del navegador requiere credenciales del operador.
  // Los endpoints API conservan su token bearer y su propia validación.
  if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'&&strpos($path,'/api/')!==0){
   $u=$_SERVER['PHP_AUTH_USER']??'';$p=$_SERVER['PHP_AUTH_PW']??'';
   if(!hash_equals((string)getenv('PREVERIX_OPERATOR_USER'),$u)||!hash_equals((string)getenv('PREVERIX_OPERATOR_PASSWORD'),$p)){
    header('WWW-Authenticate: Basic realm="PREVERIX operador DEMO", charset="UTF-8"');http_response_code(401);exit('La escritura requiere acceso de operador.');
   }
  }
 }
}
