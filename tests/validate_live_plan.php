<?php
putenv('PREVERIX_DB_NAME=preverix_motor_dia4_v2');require __DIR__.'/../app/src/bootstrap.php';require __DIR__.'/../app/src/services/PlanService.php';
$p=PlanService::validate(app_database(),file_get_contents(__DIR__.'/../docs/plan-r01-propuesta.json'));echo 'Plan real validado: '.count($p['plan_r01']).' pasos; seis hitos, citas existentes, confianza y simulación comprobadas. Esta comprobación solo valida; no guarda ni acepta acciones.'.PHP_EOL;
