<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/services/ExpedienteService.php';
require_once dirname(__DIR__) . '/src/services/DirectoryService.php';

$pageError = '';
$organization = null;
$results = ['cargos' => [], 'personas' => []];
$filters = [
    'tipo' => 'ambos',
    'familia' => '',
    'nivel' => '',
    'evidencia' => '',
    'vigencia' => '',
];
$options = [
    'family_options' => [],
    'level_options' => [],
    'evidence_options' => [],
    'validity_options' => [],
];

try {
    $filters = DirectoryService::parseFilters($_GET);
    $pdo = app_database();
    $organization = ExpedienteService::findSingleOrganization($pdo);
    $expediente = ExpedienteService::findSingleForOrganization(
        $pdo,
        (int) $organization['id_organizacion']
    );

    if ($expediente === null) {
        http_response_code(409);
        $pageError = 'Primero crea el expediente en la Ficha (P1) para consultar el directorio.';
    } else {
        $filters['_expediente_id'] = (int) $expediente['id_expediente'];
        $results = DirectoryService::load(
            $pdo,
            (int) $organization['id_organizacion'],
            (int) $expediente['id_expediente'],
            $filters
        );
        $options = $results;
        unset($filters['_expediente_id']);
    }
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $pageError = 'Uno o más filtros no son válidos. Elige una opción disponible.';
} catch (PDOException $exception) {
    error_log('PREVERIX directory load failed; SQLSTATE=' . (string) $exception->getCode());
    http_response_code(503);
    $pageError = 'No se pudo cargar el directorio. Revisa la conexión local e inténtalo nuevamente.';
} catch (RuntimeException $exception) {
    error_log('PREVERIX directory setup failed; code=' . (string) $exception->getCode());
    http_response_code(503);
    $pageError = 'El directorio no está disponible con la configuración actual.';
}

$cargoCount = count($results['cargos']);
$personCount = count($results['personas']);
$resultCount = $cargoCount + $personCount;

require dirname(__DIR__) . '/templates/directorio.php';
