<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/services/ExpedienteService.php';
require_once dirname(__DIR__) . '/src/services/AfirmacionService.php';
require_once dirname(__DIR__) . '/src/validators/AfirmacionValidator.php';

$pageError = '';
$errors = [];
$organization = null;
$expediente = null;
$options = [
    'subjects' => [],
    'sources' => [],
    'evidence_states' => [],
    'validity_states' => [],
];
$mode = 'registrar';
$assertionId = null;
$current = null;
$formValues = [];

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    $pageError = 'Este método no está disponible para las afirmaciones.';
} else {
    $rawMode = $_GET['modo'] ?? 'registrar';
    if (!is_string($rawMode) || !in_array($rawMode, ['registrar', 'corregir'], true)) {
        http_response_code(400);
        $pageError = 'El modo de operación no es válido.';
    } else {
        $mode = $rawMode;
        try {
            $pdo = app_database();
            $organization = ExpedienteService::findSingleOrganization($pdo);
            $expediente = ExpedienteService::findSingleForOrganization(
                $pdo,
                (int) $organization['id_organizacion']
            );

            if ($expediente === null) {
                http_response_code(409);
                $pageError = 'Primero crea el expediente en la Ficha (P1) para registrar afirmaciones.';
            } else {
                $expedienteId = (int) $expediente['id_expediente'];
                $organizationId = (int) $organization['id_organizacion'];
                $options = AfirmacionValidator::loadOptions(
                    $pdo,
                    $organizationId,
                    $expedienteId
                );

                if ($mode === 'corregir') {
                    $rawAssertionId = $_GET['id_afirmacion'] ?? null;
                    if (
                        !is_string($rawAssertionId)
                        || preg_match('/^[1-9][0-9]*$/D', $rawAssertionId) !== 1
                    ) {
                        http_response_code(400);
                        $pageError = 'El identificador de afirmación no es válido.';
                    } else {
                        $validatedId = filter_var(
                            $rawAssertionId,
                            FILTER_VALIDATE_INT,
                            ['options' => ['min_range' => 1]]
                        );
                        if ($validatedId === false) {
                            http_response_code(400);
                            $pageError = 'El identificador de afirmación no es válido.';
                        } else {
                            $assertionId = (int) $validatedId;
                            $service = new AfirmacionService();
                            $current = $service->findForCorrection(
                                $pdo,
                                $expedienteId,
                                $assertionId
                            );
                            if ($current === null) {
                                http_response_code(404);
                                $pageError = 'No se encontró una versión actual que pueda corregirse.';
                            } else {
                                $assertionId = (int) $current['id_afirmacion'];
                            }
                        }
                    }
                }

                if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pageError === '') {
                    $formValues = $_POST;
                }

                if (
                    $_SERVER['REQUEST_METHOD'] === 'POST'
                    && $pageError === ''
                ) {
                    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
                        http_response_code(403);
                        $pageError = 'La solicitud no pasó la verificación de seguridad. Recarga el formulario e inténtalo nuevamente.';
                    } else {
                        $submittedMode = $_POST['modo'] ?? null;
                        if (!is_string($submittedMode) || $submittedMode !== $mode) {
                            http_response_code(400);
                            $pageError = 'La solicitud de guardado no es válida.';
                        } elseif ($mode === 'corregir') {
                            $rawExpectedVersion = $_POST['version_esperada'] ?? null;
                            $expectedVersion = is_string($rawExpectedVersion)
                                && preg_match('/^[1-9][0-9]*$/D', $rawExpectedVersion) === 1
                                ? filter_var(
                                    $rawExpectedVersion,
                                    FILTER_VALIDATE_INT,
                                    ['options' => ['min_range' => 1]]
                                )
                                : false;
                            if ($expectedVersion === false || $current === null || $assertionId === null) {
                                http_response_code(422);
                                $errors['version_esperada'][] = 'La versión esperada no es válida. Recarga el detalle.';
                            } elseif ((int) $current['version'] !== (int) $expectedVersion) {
                                http_response_code(409);
                                $pageError = 'La afirmación cambió desde que abriste el formulario. Recarga la versión actual.';
                            } else {
                                try {
                                    $newAssertionId = (new AfirmacionService())->correct(
                                        $pdo,
                                        $organizationId,
                                        $expedienteId,
                                        $assertionId,
                                        (int) $expectedVersion,
                                        $_POST
                                    );
                                    $_SESSION['flash_success'] = 'Corrección guardada como una nueva versión; se conservó el contenido anterior.';
                                    $subjectType = (string) $current['tipo_sujeto'];
                                    $subjectId = (int) $current['id_sujeto'];
                                    header(
                                        'Location: detalle.php?tipo=' . rawurlencode($subjectType)
                                            . '&id=' . $subjectId . '#afirmacion-' . $newAssertionId,
                                        true,
                                        303
                                    );
                                    exit;
                                } catch (AfirmacionConflictException $exception) {
                                    http_response_code(409);
                                    $pageError = $exception->getMessage();
                                } catch (AfirmacionValidationException $exception) {
                                    http_response_code(422);
                                    $errors = $exception->getErrors();
                                } catch (PDOException $exception) {
                                    error_log('PREVERIX assertion correction failed; SQLSTATE=' . (string) $exception->getCode());
                                    http_response_code(500);
                                    $pageError = 'No se pudo guardar la corrección. La versión anterior se conserva.';
                                } catch (RuntimeException $exception) {
                                    error_log('PREVERIX assertion correction rejected; code=' . (string) $exception->getCode());
                                    http_response_code(409);
                                    $pageError = 'No se pudo completar la corrección. Recarga el detalle e inténtalo nuevamente.';
                                }
                            }
                        } else {
                            try {
                                $created = (new AfirmacionService())->insert(
                                    $pdo,
                                    $organizationId,
                                    $expedienteId,
                                    $_POST
                                );
                                $_SESSION['flash_success'] = 'Afirmación registrada correctamente.';
                                header(
                                    'Location: detalle.php?tipo=' . rawurlencode($created['tipo_sujeto'])
                                        . '&id=' . (int) $created['id_sujeto']
                                        . '#afirmacion-' . (int) $created['id_afirmacion'],
                                    true,
                                    303
                                );
                                exit;
                            } catch (AfirmacionValidationException $exception) {
                                http_response_code(422);
                                $errors = $exception->getErrors();
                            } catch (AfirmacionRootException $exception) {
                                error_log('PREVERIX assertion root generation failed.');
                                http_response_code(500);
                                $pageError = 'No se pudo generar la raíz segura. No se guardó ninguna afirmación.';
                            } catch (PDOException $exception) {
                                error_log('PREVERIX assertion insert failed; SQLSTATE=' . (string) $exception->getCode());
                                http_response_code(500);
                                $pageError = 'No se pudo guardar la afirmación. Revisa los datos e inténtalo nuevamente.';
                            } catch (RuntimeException $exception) {
                                error_log('PREVERIX assertion insert rejected; code=' . (string) $exception->getCode());
                                http_response_code(409);
                                $pageError = 'No se pudo guardar la afirmación porque los datos relacionados cambiaron.';
                            }
                        }
                    }
                }
            }
        } catch (PDOException $exception) {
            error_log('PREVERIX assertion page load failed; SQLSTATE=' . (string) $exception->getCode());
            http_response_code(503);
            $pageError = 'No se pudo cargar el formulario. Revisa la conexión local e inténtalo nuevamente.';
        } catch (RuntimeException $exception) {
            error_log('PREVERIX assertion page setup failed; code=' . (string) $exception->getCode());
            http_response_code(503);
            $pageError = 'El formulario no está disponible con la configuración actual.';
        }
    }
}

if ($mode === 'corregir' && $current !== null && $formValues === []) {
    $formValues = [
        'id_fuente' => (string) $current['id_fuente'],
        'valor' => (string) $current['valor'],
        'cita_literal' => (string) $current['cita_literal'],
        'estado_evidencia' => (string) $current['evidencia_codigo'],
        'estado_vigencia' => (string) $current['vigencia_codigo'],
        'usuario_atestacion' => '',
        'atestacion_usuario' => '',
    ];
}

$organizationName = '';
if ($organization !== null) {
    $organizationName = $organization['nombre_comercial'] === null
        ? (string) $organization['razon_social']
        : (string) $organization['nombre_comercial'];
}

$formAction = $mode === 'corregir' && $assertionId !== null
    ? 'afirmacion.php?modo=corregir&id_afirmacion=' . $assertionId
    : 'afirmacion.php';

require dirname(__DIR__) . '/templates/afirmacion.php';
