<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/src/bootstrap.php';
require_once dirname(__DIR__) . '/app/src/services/ExpedienteService.php';
require_once dirname(__DIR__) . '/app/src/services/AfirmacionService.php';
require_once dirname(__DIR__) . '/app/src/validators/AfirmacionValidator.php';

$mode = $argv[1] ?? '';
$pdo = app_database();
$organization = ExpedienteService::findSingleOrganization($pdo);
$expediente = ExpedienteService::findSingleForOrganization(
    $pdo,
    (int) $organization['id_organizacion']
);
if ($expediente === null) {
    fwrite(STDERR, "No acceptance expediente.\n");
    exit(2);
}

$organizationId = (int) $organization['id_organizacion'];
$expedienteId = (int) $expediente['id_expediente'];
$input = [
    'id_fuente' => '4',
    'valor' => 'P4-PRUEBA-CONCURRENCIA',
    'cita_literal' => 'Cita simulada de concurrencia P4.',
    'estado_evidencia' => 'reportado_tercero',
    'estado_vigencia' => 'vigencia_pendiente',
];

if ($mode === 'root-failure') {
    $before = (int) $pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn();
    $service = new AfirmacionService(
        static function (int $length): string {
            throw new RuntimeException('Fallo inyectado de generador.');
        }
    );

    try {
        $service->insert(
            $pdo,
            $organizationId,
            $expedienteId,
            array_merge($input, [
                'sujeto' => 'cargo:1',
                'atributo' => 'P4-PRUEBA-RAIZ-FALLO',
            ])
        );
        fwrite(STDERR, "Expected root generator failure.\n");
        exit(1);
    } catch (AfirmacionRootException $exception) {
        $after = (int) $pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn();
        if ($before !== $after) {
            fwrite(STDERR, "Assertion count changed after root failure.\n");
            exit(1);
        }
        echo "ROOT_FAILURE_ABORTED_WITHOUT_INSERT\n";
        exit(0);
    }
}

if ($mode === 'race') {
    $assertionId = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
    $expectedVersion = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
    $barrier = $argv[4] ?? '';
    if ($assertionId === false || $expectedVersion === false || $barrier === '') {
        fwrite(STDERR, "Invalid race arguments.\n");
        exit(2);
    }

    $deadline = microtime(true) + 20;
    while (!is_file($barrier) && microtime(true) < $deadline) {
        usleep(10000);
    }
    if (!is_file($barrier)) {
        fwrite(STDERR, "Race barrier timed out.\n");
        exit(2);
    }

    try {
        $newId = (new AfirmacionService())->correct(
            $pdo,
            $organizationId,
            $expedienteId,
            (int) $assertionId,
            (int) $expectedVersion,
            $input
        );
        echo 'SAVED:' . $newId . PHP_EOL;
    } catch (AfirmacionConflictException $exception) {
        echo "CONFLICT\n";
    } catch (Throwable $exception) {
        fwrite(STDERR, get_class($exception) . PHP_EOL);
        exit(1);
    }
    exit(0);
}

fwrite(STDERR, "Unknown acceptance mode.\n");
exit(2);
