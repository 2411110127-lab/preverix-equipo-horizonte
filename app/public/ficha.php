<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/validators/ExpedienteValidator.php';
require_once dirname(__DIR__) . '/src/services/ExpedienteService.php';

$errors = [];
$pageError = '';
$successMessage = null;
$organization = null;
$expediente = null;
$pdo = null;
$formValues = [];

if (isset($_SESSION['flash_success']) && is_string($_SESSION['flash_success'])) {
    $successMessage = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    $pageError = 'Este método no está disponible para la ficha.';
} else {
    try {
        $pdo = app_database();
        $organization = ExpedienteService::findSingleOrganization($pdo);
        $expediente = ExpedienteService::findSingleForOrganization(
            $pdo,
            (int) $organization['id_organizacion']
        );
    } catch (PDOException $exception) {
        error_log('PREVERIX ficha load failed; SQLSTATE=' . (string) $exception->getCode());
        http_response_code(503);
        $pageError = 'No se pudo cargar la ficha. Revisa la conexión local e inténtalo nuevamente.';
    } catch (RuntimeException $exception) {
        error_log('PREVERIX ficha setup failed; code=' . (string) $exception->getCode());
        http_response_code(503);
        $pageError = 'La ficha no está disponible con la configuración actual.';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pageError === '') {
        if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $pageError = 'La solicitud no pasó la verificación de seguridad. Recarga la ficha e inténtalo nuevamente.';
        } elseif ($organization === null || $pdo === null) {
            http_response_code(503);
            $pageError = 'La ficha no está disponible con la configuración actual.';
        } else {
            $action = $_POST['action'] ?? null;

            if (!is_string($action) || !in_array($action, ['create', 'edit'], true)) {
                http_response_code(400);
                $pageError = 'La solicitud de guardado no es válida.';
            } elseif ($action === 'create' && $expediente !== null) {
                http_response_code(409);
                $pageError = 'Ya existe un expediente para esta organización. No se creó otro.';
            } elseif ($action === 'edit' && $expediente === null) {
                http_response_code(409);
                $pageError = 'El expediente cambió mientras editabas. Recarga la ficha antes de guardar.';
            } else {
                $validation = ExpedienteValidator::validate($_POST);
                $formValues = $validation['values'];
                $errors = $validation['errors'];

                if ($errors !== []) {
                    http_response_code(422);
                } else {
                    try {
                        if ($action === 'create') {
                            ExpedienteService::create(
                                $pdo,
                                (int) $organization['id_organizacion'],
                                $formValues
                            );
                            $_SESSION['flash_success'] = 'Expediente creado y guardado correctamente.';
                        } else {
                            ExpedienteService::update(
                                $pdo,
                                (int) $organization['id_organizacion'],
                                (int) $expediente['id_expediente'],
                                $formValues
                            );
                            $_SESSION['flash_success'] = 'Cambios guardados correctamente.';
                        }

                        header('Location: ficha.php', true, 303);
                        exit;
                    } catch (DuplicateExpedienteException $exception) {
                        http_response_code(409);
                        $pageError = 'Ya existe un expediente para esta organización. No se creó otro.';
                    } catch (PDOException $exception) {
                        error_log('PREVERIX ficha save failed; SQLSTATE=' . (string) $exception->getCode());
                        http_response_code(500);
                        $pageError = 'No se pudo guardar la ficha. No se muestran detalles internos.';
                    } catch (RuntimeException $exception) {
                        error_log('PREVERIX ficha save rejected; code=' . (string) $exception->getCode());
                        http_response_code(409);
                        $pageError = 'No se pudo completar el guardado. Recarga la ficha e inténtalo nuevamente.';
                    }
                }
            }
        }
    }
}

if ($formValues === []) {
    $formValues = $expediente ?? [
        'cliente' => $organization['razon_social'] ?? '',
        'pais' => 'Perú',
        'oferta' => 'Rejillas, plataformas y tuberías FRP/PRFV',
        'objetivo' => 'Identificar para R00 un cargo o canal pertinente con respaldo oficial; como meta posterior de R01, recibir y conservar soporte de la primera RFQ oficial. No afirmar interés de compra ni contacto existente.',
        'sector' => 'Minería',
        'notas' => null,
    ];
}

$formAction = $expediente === null ? 'create' : 'edit';
$organizationName = '';
$commercialNameMissing = false;

if ($organization !== null) {
    $commercialNameMissing = $organization['nombre_comercial'] === null
        || trim((string) $organization['nombre_comercial']) === '';
    $organizationName = $commercialNameMissing
        ? (string) $organization['razon_social']
        : (string) $organization['nombre_comercial'];
}

$fixedValues = $expediente ?? [
    'ruta_activa' => 'R00',
    'hito_activo' => 'R00_pendiente',
    'profundidad' => 'estandar_9_celdas',
    'modo' => 'desde_cero',
    'formato_reporte' => 'pdf',
];

require dirname(__DIR__) . '/templates/ficha.php';
