<?php
require __DIR__.'/../app/src/bootstrap.php';
$root=app_config()['database'];$admin=Database::connect($root);$name='preverix_test_dia4_d6';$cfg=$root;$cfg['name']=$name;$db=Database::connect($cfg);$db->exec(file_get_contents(__DIR__.'/../database/migrations/005_agentes.sql'));
$private=__DIR__.'/../.tools/day6';if(!is_dir($private))mkdir($private,0700,true);
$path=$private.'/config.json';if(is_file($path)){echo 'Configuración Día 6 existente; se conserva.'.PHP_EOL;exit;}
$settings=['database'=>$name,'operator_user'=>'operador','operator_password'=>bin2hex(random_bytes(14))];
foreach(['app'=>['SELECT','INSERT','UPDATE'],'mcp'=>['SELECT']] as $role=>$grants){$u='preverix_'.$role.'_d6';$q=$admin->prepare('SELECT COUNT(*) FROM mysql.user WHERE User=?');$q->execute([$u]);if($q->fetchColumn())throw new RuntimeException('Cuenta ya existe; se conserva sin cambiar clave.');$pass=bin2hex(random_bytes(24));$admin->exec('CREATE USER '.$admin->quote($u)."@'127.0.0.1' IDENTIFIED BY ".$admin->quote($pass));$admin->exec('GRANT '.implode(',',$grants).' ON `'.$name.'`.* TO '.$admin->quote($u)."@'127.0.0.1'");$settings[$role.'_user']=$u;$settings[$role.'_password']=$pass;}
file_put_contents($path,json_encode($settings,JSON_PRETTY_PRINT));echo 'Base Día 6 y usuarios propios configurados: app SELECT/INSERT/UPDATE; MCP SELECT. Secretos solo en .tools.'.PHP_EOL;
