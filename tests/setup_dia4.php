<?php
declare(strict_types=1);
// Crea una base nueva; no borra ni modifica ninguna base Día 3.
require_once __DIR__.'/../app/src/bootstrap.php';
function importSql(PDO $db,string $path): void {
    $delimiter=';';$buffer='';
    foreach(file($path) as $line){
        if(preg_match('/^DELIMITER\s+(\S+)/',$line,$m)){$delimiter=$m[1];continue;}
        $buffer.=$line;$trim=rtrim($buffer);
        if(substr($trim,-strlen($delimiter))===$delimiter){$sql=substr($trim,0,-strlen($delimiter));if(trim($sql)!=='')$db->exec($sql);$buffer='';}
    }
    if(trim($buffer)!=='')throw new RuntimeException('SQL sin terminar: '.$path);
}
$config=app_config()['database'];$db=Database::connect($config);
$target=$argv[1]??'preverix_motor_dia4_v2';
if(!preg_match('/^preverix_(motor|test)_dia4[A-Za-z0-9_]*$/D',$target))throw new RuntimeException('Nombre de base no permitido.');
$q=$db->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');$q->execute([$target]);
if($q->fetchColumn()!==false)throw new RuntimeException('La base ya existe; no se modifica ni reimporta.');
$db->exec('CREATE DATABASE `'.$target.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$config['name']=$target;$db=Database::connect($config);
foreach(['schema.sql','seed.sql','migrations/004_motor.sql'] as $f) importSql($db,__DIR__.'/../database/'.$f);
echo 'Base nueva: '.$target.'; esquema, seed y migración importados.'.PHP_EOL;
// Solo para la base canónica: cuenta local nueva de SELECT. No se toca una cuenta existente.
if(strpos($target,'preverix_motor_dia4')===0){
    $user='preverix_mcp_d4';$q=$db->prepare('SELECT COUNT(*) FROM mysql.user WHERE User=?');$q->execute([$user]);
    if((int)$q->fetchColumn()!==0)throw new RuntimeException('Usuario MCP ya existe; no se altera ni cambia su clave.');
    $password=bin2hex(random_bytes(24));
    $db->exec('CREATE USER '.$db->quote($user)."@'127.0.0.1' IDENTIFIED BY ".$db->quote($password));
    $db->exec("GRANT SELECT ON `".$target."`.* TO 'preverix_mcp_d4'@'127.0.0.1'");
    $path=__DIR__.'/../.env';$text=is_file($path)?file_get_contents($path):"AI_PROVIDER=gemini\nGEMINI_API_KEY=\nGEMINI_MODEL=gemini-2.5-flash\n";
    foreach(['MCP_DB_HOST'=>'127.0.0.1','MCP_DB_PORT'=>'3306','MCP_DB_NAME'=>$target,'MCP_DB_USER'=>$user,'MCP_DB_PASSWORD'=>$password] as $k=>$v){$text=preg_replace('/^'.preg_quote($k,'/').'=.*\R?/m','',$text);$text.=$k.'='.$v.PHP_EOL;}
    file_put_contents($path,$text,LOCK_EX);
    echo 'Usuario MCP local creado con SELECT únicamente; clave guardada en .env ignorado, no mostrada.'.PHP_EOL;
}
