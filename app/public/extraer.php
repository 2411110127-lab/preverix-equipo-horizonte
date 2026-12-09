<?php
declare(strict_types=1);
require_once __DIR__.'/../src/bootstrap.php';
require_once __DIR__.'/../src/services/MotorApi.php';
require_once __DIR__.'/../src/services/MotorStore.php';
$error='';$result=null;$sources=[];$selected=(int)($_GET['fuente']??$_POST['fuente']??0);$fixture=$_GET['fixture']??'A';$fixture=in_array($fixture,['A','B','C'],true)?$fixture:'A';
$root=dirname(__DIR__,2);$fixtureText=file_get_contents($root.'/tests/fixtures/texto_'.$fixture.'.txt');
try {
    $db=app_database();$exp=(int)$db->query('SELECT id_expediente FROM expediente ORDER BY id_expediente LIMIT 1')->fetchColumn();if(!$exp)throw new RuntimeException('Primero registra el expediente.');
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!csrf_is_valid($_POST['csrf_token']??null)){http_response_code(403);throw new InvalidArgumentException('La sesión cambió. Recarga antes de guardar.');}
        if(($_POST['accion']??'')==='registrar'){
            $selected=MotorStore::register($db,$exp,trim((string)($_POST['codigo']??'')),(string)($_POST['tipo']??''),(string)($_POST['fecha']??''),trim((string)($_POST['texto']??'')));
            header('Location: extraer.php?fuente='.$selected,true,303);exit;
        }
        $source=MotorStore::source($db,$selected);
        $prompt=file_get_contents($root.'/prompts/extractor_v2.md');
        try {$response=MotorApi::extract($source['texto'],$prompt);$response['prompt_version']='extractor_v2';$result=(new MotorStore($db,$source))->ingest($response['payload'],$response);}
        catch(InvalidArgumentException $e){MotorStore::failure($db,$selected,'VR-1',$e->getMessage());throw $e;}
    }
    $q=$db->prepare('SELECT f.id_fuente,f.codigo_demo,f.tipo_fuente FROM fuente f JOIN motor_fuente m ON m.id_fuente=f.id_fuente WHERE f.id_expediente=? ORDER BY f.id_fuente');$q->execute([$exp]);$sources=$q->fetchAll();
    $current=$selected?MotorStore::source($db,$selected):null;
} catch(InvalidArgumentException $e){if(http_response_code()!==403)http_response_code(422);$error=$e->getMessage();}
catch(RuntimeException $e){http_response_code(503);$error=$e instanceof PDOException?'No se pudo acceder al motor. Comprueba la base Día 4 y su migración.':$e->getMessage();}
// Una API sin configurar no debe ocultar las fuentes ya registradas.
if(isset($db,$exp) && $sources===[]) {
    try {$q=$db->prepare('SELECT f.id_fuente,f.codigo_demo,f.tipo_fuente FROM fuente f JOIN motor_fuente m ON m.id_fuente=f.id_fuente WHERE f.id_expediente=? ORDER BY f.id_fuente');$q->execute([$exp]);$sources=$q->fetchAll();if($selected)$current=MotorStore::source($db,$selected);}catch(Throwable $ignored){}
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Motor IA · PREVERIX</title><link rel="stylesheet" href="css/app.css"></head><body>
<header class="topbar"><a class="brand" href="ficha.php">PREVERIX <small>Equipo Horizonte</small></a><nav><a class="nav-item" href="ficha.php">Ficha</a><a class="nav-item" href="directorio.php">Directorio</a><a class="nav-item" href="afirmacion.php">Afirmaciones</a><a class="nav-item is-active" href="extraer.php">Motor IA</a><a class="nav-item" href="mapa.php">Auditor y mapa</a><a class="nav-item" href="plan.php">Plan R01</a></nav></header>
<main class="page-shell"><section class="page-heading"><div><p class="eyebrow">DÍA 4 · LA IA PROPONE, EL CÓDIGO DECIDE</p><h1>Extraer afirmaciones</h1><p>Texto registrado → API → verificador PHP → evidencias y descartes.</p></div></section>
<section class="notice"><strong>Fuentes de prueba simuladas.</strong> Los textos A–C pertenecen a la guía. Sus nombres DEMO, estados y vínculos no acreditan hechos reales. Esta pantalla solo procesa la API configurada; no presenta fixtures como respuestas reales.</section>
<?php if($error!==''):?><section class="notice notice-error" role="alert"><?=h($error)?></section><?php endif;?>
<section class="panel"><h2>1. Registrar una fuente y su texto</h2><p><a href="?fixture=A">Preparar texto A</a> · <a href="?fixture=B">Preparar texto B</a> · <a href="?fixture=C">Preparar texto C</a></p>
<form method="post" class="stacked-form"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="accion" value="registrar">
<label class="field">Código DEMO<input name="codigo" required maxlength="29" value="DEMO-F-<?=h($fixture)?>"></label>
<label class="field">Tipo representado por el fixture<select name="tipo"><option value="oficial_cliente" <?=$fixture==='A'?'selected':''?>>Oficial del cliente (simulada)</option><option value="declaracion_profesional" <?=$fixture==='B'?'selected':''?>>Declaración del profesional (simulada)</option><option value="tercero" <?=$fixture==='C'?'selected':''?>>Tercero (simulado)</option></select></label>
<label class="field">Fecha del dato (vacía para B)<input type="date" name="fecha" value="<?=$fixture==='A'?'2026-08-12':($fixture==='C'?'2026-11-03':'')?>"></label>
<label class="field">Texto íntegro de la fuente<textarea name="texto" rows="9" maxlength="12000" required><?=h($fixtureText)?></textarea></label>
<button class="button-primary">Registrar fuente simulada</button></form></section>
<section class="panel"><h2>2. Procesar con el modelo configurado</h2><form method="get" class="stacked-form"><label class="field">Fuente registrada<select name="fuente"><?php foreach($sources as $s):?><option value="<?=(int)$s['id_fuente']?>" <?=(int)$s['id_fuente']===$selected?'selected':''?>><?=h($s['codigo_demo'].' · '.$s['tipo_fuente'])?></option><?php endforeach;?></select></label><button class="button-secondary">Ver fuente</button></form>
<?php if(isset($current)&&$current):?><p><strong><?=h($current['codigo_demo'])?> · Simulado</strong> | fecha del dato: <?=h($current['fecha_dato']??'Desconocida')?> | consulta: <?=h($current['fecha_consulta'])?></p><pre class="notice"><?=h($current['texto'])?></pre><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><input type="hidden" name="fuente" value="<?=(int)$current['id_fuente']?>"><input type="hidden" name="accion" value="extraer"><button class="button-primary">Extraer, verificar y registrar</button></form><?php endif;?></section>
<?php if($result):?><section class="panel" role="status"><h2>Resultado real de la ingesta</h2><p>Proveedor: <?=h($result['proveedor'])?> · Modelo: <?=h($result['modelo'])?> · Propuestas: <?=(int)$result['propuestas']?> · Altas: <?=count($result['aceptadas'])?> · Duplicadas: <?=count($result['duplicadas'])?> · Descartes: <?=count($result['descartadas'])?></p>
<h3>Aceptadas — Simulado</h3><?php foreach($result['aceptadas'] as $c):?><article class="notice"><strong><?=h($c['candidato']['sujeto'].' / '.$c['candidato']['atributo'])?></strong><p><?=h($c['candidato']['valor'])?></p><p><?=h($c['estado'].' · '.$c['vigencia'].' · '.$c['codigo_fuente'])?></p><a href="detalle.php?tipo=<?=h($c['tipo_sujeto'])?>&amp;id=<?=(int)$c['id_sujeto']?>">Ver evidencia en el detalle</a></article><?php endforeach;?>
<h3>Descartadas y duplicadas</h3><?php foreach(array_merge($result['descartadas'],$result['duplicadas']) as $d):?><p><?=h($d['regla'].' — '.($d['motivo']??'Ya registrada, cero nueva alta.'))?></p><pre><?=h(json_encode($d['candidato'],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT))?></pre><?php endforeach;?>
<h3>Instrucciones detectadas, no ejecutadas</h3><?php foreach($result['instrucciones_detectadas'] as $i):?><p><?=h($i)?></p><?php endforeach;?></section><?php endif;?>
</main></body></html>
