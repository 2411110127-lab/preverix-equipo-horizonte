<?php
declare(strict_types=1);

$subjectTypeLabels = [
    'organizacion' => 'Organización',
    'sede' => 'Sede',
    'cargo' => 'Cargo',
    'persona' => 'Persona',
    'vinculo' => 'Vínculo',
];
$groupedSubjects = [];
foreach ($options['subjects'] as $subject) {
    $groupedSubjects[$subject['type']][] = $subject;
}
$fieldErrors = static function (string $field) use ($errors): array {
    return $errors[$field] ?? [];
};
$errorMessages = [];
foreach ($errors as $messages) {
    foreach ($messages as $message) {
        $errorMessages[] = $message;
    }
}
$isCorrection = $mode === 'corregir';
$currentSubjectKey = $isCorrection && $current !== null
    ? $current['tipo_sujeto'] . ':' . $current['id_sujeto']
    : (is_string($formValues['sujeto'] ?? null) ? $formValues['sujeto'] : '');
$selectedSourceId = is_scalar($formValues['id_fuente'] ?? null)
    ? (string) $formValues['id_fuente']
    : '';
$selectedEvidence = is_string($formValues['estado_evidencia'] ?? null)
    ? $formValues['estado_evidencia']
    : 'reportado_tercero';
$selectedValidity = is_string($formValues['estado_vigencia'] ?? null)
    ? $formValues['estado_vigencia']
    : 'vigencia_pendiente';
$fieldValue = static function (string $key) use ($formValues): string {
    $value = $formValues[$key] ?? '';
    return is_scalar($value) ? (string) $value : '';
};
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isCorrection ? 'Corregir afirmación' : 'Registrar afirmación' ?> · PREVERIX</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="PREVERIX, inicio">
        <span class="brand-mark">P</span>
        <span>PREVERIX <small>Equipo Horizonte</small></span>
    </a>
    <nav aria-label="Navegación principal">
        <a class="nav-item" href="ficha.php">P1 · Ficha</a>
        <a class="nav-item" href="directorio.php">P2 · Directorio</a>
        <a class="nav-item" href="directorio.php">P3 · Detalle</a>
        <a class="nav-item is-active" href="afirmacion.php" aria-current="page">P4 · Afirmaciones</a>
        <a class="nav-item" href="extraer.php">D4 · Motor IA</a>
    <a class="nav-item" href="mapa.php">Auditor y mapa</a><a class="nav-item" href="plan.php">Plan R01</a></nav>
</header>

<main class="page-shell">
    <p class="back-link">
        <?php if ($isCorrection && $current !== null): ?>
            <a href="<?= h('detalle.php?tipo=' . rawurlencode((string) $current['tipo_sujeto']) . '&amp;id=' . (int) $current['id_sujeto']) ?>">← Volver al detalle</a>
        <?php else: ?>
            <a href="directorio.php">← Volver al directorio</a>
        <?php endif; ?>
    </p>

    <section class="page-heading">
        <div>
            <p class="eyebrow">DÍA 3 · PANTALLA P4</p>
            <h1><?= $isCorrection ? 'Corregir afirmación' : 'Registrar afirmación' ?></h1>
            <p class="lede"><?= h($organizationName) ?></p>
        </div>
        <span class="status-pill"><?= $isCorrection ? 'Nueva versión' : 'Nuevo registro' ?></span>
    </section>

    <?php if ($pageError !== ''): ?>
        <section class="notice notice-error" role="alert">
            <h2>No se pudo continuar</h2>
            <p><?= h($pageError) ?></p>
            <?php if ($isCorrection && $current !== null): ?>
                <a class="button-secondary" href="<?= h('detalle.php?tipo=' . rawurlencode((string) $current['tipo_sujeto']) . '&amp;id=' . (int) $current['id_sujeto']) ?>">Recargar detalle</a>
            <?php else: ?>
                <a class="button-secondary" href="directorio.php">Volver al directorio</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($errorMessages !== []): ?>
        <section class="notice notice-error" role="alert" aria-labelledby="validation-heading">
            <h2 id="validation-heading">Revisa los datos</h2>
            <ul>
                <?php foreach ($errorMessages as $message): ?>
                    <li><?= h($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($pageError === '' && $organization !== null && $expediente !== null && (!$isCorrection || $current !== null)): ?>
        <?php if ($isCorrection): ?>
            <section class="notice" aria-label="Versión que se corregirá">
                <strong>Versión que se está corrigiendo:</strong>
                v<?= h((string) $current['version']) ?> · <?= h($current['sujeto']) ?> · <?= h($current['atributo']) ?>.
                El contenido previo no se sobrescribe; esta operación intentará crear v<?= h((string) ((int) $current['version'] + 1)) ?>.
            </section>
        <?php endif; ?>

        <section class="panel affirmation-panel">
            <form method="post" action="<?= h($formAction) ?>" class="stacked-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="modo" value="<?= h($mode) ?>">

                <?php if ($isCorrection): ?>
                    <input type="hidden" name="version_esperada" value="<?= h((string) $current['version']) ?>">
                    <dl class="detail-facts correction-identity">
                        <div><dt>Sujeto</dt><dd><?= h($current['sujeto']) ?> · <?= h($subjectTypeLabels[$current['tipo_sujeto']] ?? $current['tipo_sujeto']) ?></dd></div>
                        <div><dt>Atributo</dt><dd><?= h($current['atributo']) ?></dd></div>
                    </dl>
                <?php else: ?>
                    <label class="field" for="sujeto">
                        <span>Sujeto existente <strong aria-hidden="true">*</strong></span>
                        <select id="sujeto" name="sujeto" required aria-invalid="<?= $fieldErrors('sujeto') !== [] ? 'true' : 'false' ?>">
                            <option value="">Selecciona un sujeto</option>
                            <?php foreach ($subjectTypeLabels as $type => $label): ?>
                                <?php if (($groupedSubjects[$type] ?? []) !== []): ?>
                                    <optgroup label="<?= h($label) ?>">
                                        <?php foreach ($groupedSubjects[$type] as $subject): ?>
                                            <option value="<?= h($subject['key']) ?>" <?= $currentSubjectKey === $subject['key'] ? 'selected' : '' ?>>
                                                <?= h($subject['label']) ?><?= $subject['is_simulated'] ? ' · Simulado' . ($subject['demo_code'] !== null ? ' · ' . $subject['demo_code'] : '') : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <?php foreach ($fieldErrors('sujeto') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>

                    <label class="field" for="atributo">
                        <span>Atributo <strong aria-hidden="true">*</strong></span>
                        <input id="atributo" name="atributo" type="text" maxlength="255" value="<?= h($fieldValue('atributo')) ?>" required aria-invalid="<?= $fieldErrors('atributo') !== [] ? 'true' : 'false' ?>">
                    </label>
                    <?php foreach ($fieldErrors('atributo') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>
                <?php endif; ?>

                <label class="field" for="id_fuente">
                    <span>Fuente registrada en el expediente <strong aria-hidden="true">*</strong></span>
                    <select id="id_fuente" name="id_fuente" required aria-invalid="<?= $fieldErrors('id_fuente') !== [] ? 'true' : 'false' ?>">
                        <option value="">Selecciona una fuente</option>
                        <?php foreach ($options['sources'] as $source): ?>
                            <?php
                            $sourceLabel = (string) $source['url_o_documento'];
                            if ($source['autor'] !== null && $source['autor'] !== '') {
                                $sourceLabel .= ' · ' . $source['autor'];
                            }
                            if ((int) $source['es_simulada'] === 1) {
                                $sourceLabel .= ' · Simulado' . ($source['codigo_demo'] !== null ? ' · ' . $source['codigo_demo'] : '');
                            }
                            ?>
                            <option value="<?= h((string) $source['id_fuente']) ?>" <?= $selectedSourceId === (string) $source['id_fuente'] ? 'selected' : '' ?>>
                                <?= h($sourceLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php foreach ($fieldErrors('id_fuente') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>

                <label class="field" for="valor">
                    <span>Valor <strong aria-hidden="true">*</strong></span>
                    <textarea id="valor" name="valor" rows="3" required aria-invalid="<?= $fieldErrors('valor') !== [] ? 'true' : 'false' ?>"><?= h($fieldValue('valor')) ?></textarea>
                </label>
                <?php foreach ($fieldErrors('valor') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>

                <label class="field" for="cita_literal">
                    <span>Cita de respaldo <strong aria-hidden="true">*</strong></span>
                    <textarea id="cita_literal" name="cita_literal" rows="4" required aria-invalid="<?= $fieldErrors('cita_literal') !== [] ? 'true' : 'false' ?>"><?= h($fieldValue('cita_literal')) ?></textarea>
                </label>
                <?php foreach ($fieldErrors('cita_literal') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>

                <div class="form-grid">
                    <label class="field" for="estado_evidencia">
                        <span>Estado de evidencia <strong aria-hidden="true">*</strong></span>
                        <select id="estado_evidencia" name="estado_evidencia" required aria-invalid="<?= $fieldErrors('estado_evidencia') !== [] ? 'true' : 'false' ?>">
                            <option value="">Selecciona un estado</option>
                            <?php foreach ($options['evidence_states'] as $state): ?>
                                <option value="<?= h($state['codigo']) ?>" <?= $selectedEvidence === $state['codigo'] ? 'selected' : '' ?>><?= h($state['etiqueta']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field" for="estado_vigencia">
                        <span>Vigencia del dato <strong aria-hidden="true">*</strong></span>
                        <select id="estado_vigencia" name="estado_vigencia" required aria-invalid="<?= $fieldErrors('estado_vigencia') !== [] ? 'true' : 'false' ?>">
                            <option value="">Selecciona una vigencia</option>
                            <?php foreach ($options['validity_states'] as $state): ?>
                                <option value="<?= h($state['codigo']) ?>" <?= $selectedValidity === $state['codigo'] ? 'selected' : '' ?>><?= h($state['etiqueta']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <?php foreach ($fieldErrors('estado_evidencia') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>
                <?php foreach ($fieldErrors('estado_vigencia') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>

                <fieldset class="attestation-fields">
                    <legend>Atestación del usuario (separada de la cita)</legend>
                    <p class="small-note">«Confirmado por el cliente» y «Validado por el usuario» requieren confirmación explícita y estos datos de atestación. La confirmación no reemplaza el respaldo citado.</p>
                    <label class="field" for="usuario_atestacion">
                        <span>Usuario que valida</span>
                        <input id="usuario_atestacion" name="usuario_atestacion" type="text" maxlength="255" value="<?= h($fieldValue('usuario_atestacion')) ?>">
                    </label>
                    <label class="field" for="atestacion_usuario">
                        <span>Atestación del usuario</span>
                        <textarea id="atestacion_usuario" name="atestacion_usuario" rows="3"><?= h($fieldValue('atestacion_usuario')) ?></textarea>
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="confirmacion_usuario" value="1" <?= $fieldValue('confirmacion_usuario') === '1' ? 'checked' : '' ?>>
                        <span>Confirmo que esta atestación corresponde a la revisión del usuario.</span>
                    </label>
                    <?php foreach ($fieldErrors('confirmacion_usuario') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>
                    <?php foreach ($fieldErrors('atestacion_usuario') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>
                    <?php foreach ($fieldErrors('usuario_atestacion') as $message): ?><p class="field-error"><?= h($message) ?></p><?php endforeach; ?>
                </fieldset>

                <p class="notice directory-integrity-note">Los sujetos y cargos simulados requieren fuente simulada. Sus estados no acreditan hechos reales; la base vuelve a validar las restricciones al guardar.</p>
                <div class="form-footer">
                    <p><?= $isCorrection ? 'Se conservará la versión anterior como reemplazada.' : 'La raíz de historial se genera en el servidor; el formulario no puede elegirla.' ?></p>
                    <button class="button-primary" type="submit"><?= $isCorrection ? 'Guardar nueva versión' : 'Registrar afirmación' ?></button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>

<footer class="footer">
    <span>PREVERIX · Equipo Horizonte</span>
    <span>Demostración local · PHP 8.0.30 · MariaDB 10.4.32</span>
</footer>
</body>
</html>
