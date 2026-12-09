<?php
// Invocado por MCP con la misma cuenta SELECT en variables de entorno.
require __DIR__.'/../app/src/bootstrap.php';require __DIR__.'/../app/src/services/AuditorService.php';
try{echo json_encode(AuditorService::run(app_database()),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}catch(Throwable $e){fwrite(STDERR,'Auditor MCP no disponible.');exit(1);}
