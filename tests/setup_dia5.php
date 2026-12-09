<?php
require __DIR__.'/../app/src/bootstrap.php';require __DIR__.'/../app/src/services/MotorEnv.php';
$env=MotorEnv::load();$cfg=app_config()['database'];$cfg['name']=$env['MCP_DB_NAME'];$db=Database::connect($cfg);
$db->exec(file_get_contents(__DIR__.'/../database/migrations/005_agentes.sql'));
$path=__DIR__.'/../.env';if(empty($env['N8N_APP_TOKEN']))file_put_contents($path,"\nN8N_APP_TOKEN=".bin2hex(random_bytes(32))."\n",FILE_APPEND);
echo 'Migración 005 aplicada; token local configurado sin mostrarlo.'.PHP_EOL;
