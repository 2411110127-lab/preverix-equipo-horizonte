<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/services/ExpedienteService.php';
require_once dirname(__DIR__) . '/src/services/RecordDetailService.php';

$pageError = '';
$detail = null;
$organization = null;
$recordType = null;
$recordId = null;
$successMessage = null;

if (isset($_SESSION['flash_success']) && is_string($_SESSION['flash_success'])) {
    $successMessage = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    $pageError = 'Esta pantalla solo permite consultas.';
} else {
    $rawType = $_GET['tipo'] ?? null;
    $rawId = $_GET['id'] ?? null;
    if (
        !is_string($rawType)
        || !in_array($rawType, ['organizacion', 'sede', 'cargo', 'persona', 'vinculo'], true)
        || !is_string($rawId)
        || preg_match('/^[1-9][0-9]*$/D', $rawId) !== 1
    ) {
        http_response_code(400);
        $pageError = 'El tipo o identificador del registro no es válido.';
    } else {
        $validatedId = filter_var(
            $rawId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($validatedId === false) {
            http_response_code(400);
            $pageError = 'El tipo o identificador del registro no es válido.';
        } else {
            $recordType = $rawType;
            $recordId = (int) $validatedId;

            try {
                $pdo = app_database();
                $organization = ExpedienteService::findSingleOrganization($pdo);
                $expediente = ExpedienteService::findSingleForOrganization(
                    $pdo,
                    (int) $organization['id_organizacion']
                );

                if ($expediente !== null) {
                    $detail = RecordDetailService::find(
                        $pdo,
                        (int) $organization['id_organizacion'],
                        (int) $expediente['id_expediente'],
                        $recordType,
                        $recordId
                    );
                }

                if ($detail === null) {
                    http_response_code(404);
                    $pageError = 'No se encontró el registro solicitado en este expediente.';
                }
            } catch (PDOException $exception) {
                error_log('PREVERIX detail load failed; SQLSTATE=' . (string) $exception->getCode());
                http_response_code(503);
                $pageError = 'No se pudo cargar el detalle. Revisa la conexión local e inténtalo nuevamente.';
            } catch (RuntimeException $exception) {
                error_log('PREVERIX detail setup failed; code=' . (string) $exception->getCode());
                http_response_code(503);
                $pageError = 'El detalle no está disponible con la configuración actual.';
            }
        }
    }
}

$organizationName = '';
if ($organization !== null) {
    $organizationName = $organization['nombre_comercial'] === null
        ? (string) $organization['razon_social']
        : (string) $organization['nombre_comercial'];
}

require dirname(__DIR__) . '/templates/detalle.php';
