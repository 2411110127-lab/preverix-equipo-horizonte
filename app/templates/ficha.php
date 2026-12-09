<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ficha del expediente · PREVERIX</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="PREVERIX, inicio">
        <span class="brand-mark">P</span>
        <span>PREVERIX <small>Equipo Horizonte</small></span>
    </a>
    <nav aria-label="Navegación principal">
        <a class="nav-item is-active" href="ficha.php" aria-current="page">P1 · Ficha</a>
        <a class="nav-item" href="directorio.php">P2 · Directorio</a>
        <a class="nav-item" href="directorio.php">P3 · Detalle <small>Desde P2</small></a>
        <a class="nav-item" href="afirmacion.php">P4 · Afirmaciones</a>
        <a class="nav-item" href="extraer.php">D4 · Motor IA</a>
    <a class="nav-item" href="mapa.php">Auditor y mapa</a><a class="nav-item" href="plan.php">Plan R01</a></nav>
</header>

<main class="page-shell">
    <section class="page-heading">
        <div>
            <p class="eyebrow">DÍA 3 · PANTALLA P1</p>
            <h1>Ficha del expediente</h1>
            <p class="lede">Datos de trabajo del caso y su objetivo de investigación.</p>
        </div>
        <span class="status-pill">Ruta <?= h($fixedValues['ruta_activa']) ?> activa</span>
    </section>

    <?php if ($successMessage !== null): ?>
        <div class="notice notice-success" role="status"><?= h($successMessage) ?></div>
    <?php endif; ?>

    <?php if ($pageError !== ''): ?>
        <div class="notice notice-error" role="alert"><?= h($pageError) ?></div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <section class="notice notice-error" role="alert" aria-labelledby="validation-title">
            <h2 id="validation-title">Revisa estos campos</h2>
            <ul>
                <?php foreach ($errors as $message): ?>
                    <li><?= h($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($organization !== null): ?>
        <section class="organization-card" aria-label="Organización del expediente">
            <div>
                <p class="eyebrow">ORGANIZACIÓN</p>
                <h2><?= h($organizationName) ?></h2>
                <?php if ($commercialNameMissing): ?>
                    <p class="muted">Nombre comercial no documentado.</p>
                <?php endif; ?>
            </div>
            <div class="org-legal">
                <span>Razón social</span>
                <strong><?= h($organization['razon_social']) ?></strong>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($organization !== null): ?>
        <div class="content-grid">
            <section class="panel form-panel">
                <div class="panel-heading">
                    <div>
                        <p class="eyebrow"><?= $formAction === 'create' ? 'ALTA INICIAL' : 'EDICIÓN' ?></p>
                        <h2><?= $formAction === 'create' ? 'Crear expediente' : 'Editar expediente' ?></h2>
                    </div>
                    <span class="record-state"><?= $formAction === 'create' ? 'Sin expediente' : 'Guardado' ?></span>
                </div>

                <form method="post" action="ficha.php" accept-charset="UTF-8">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="<?= h($formAction) ?>">

                    <div class="field-grid">
                        <label class="field">
                            <span>Cliente <b aria-hidden="true">*</b></span>
                            <input name="cliente" type="text" maxlength="255" required
                                   value="<?= h($formValues['cliente'] ?? '') ?>">
                        </label>
                        <label class="field">
                            <span>País <b aria-hidden="true">*</b></span>
                            <input name="pais" type="text" maxlength="100" required
                                   value="<?= h($formValues['pais'] ?? '') ?>">
                        </label>
                        <label class="field field-wide">
                            <span>Oferta <b aria-hidden="true">*</b></span>
                            <input name="oferta" type="text" maxlength="500" required
                                   value="<?= h($formValues['oferta'] ?? '') ?>">
                        </label>
                        <label class="field field-wide">
                            <span>Objetivo <b aria-hidden="true">*</b></span>
                            <textarea name="objetivo" rows="4" required><?= h($formValues['objetivo'] ?? '') ?></textarea>
                        </label>
                        <label class="field">
                            <span>Sector</span>
                            <input name="sector" type="text" maxlength="150"
                                   value="<?= h($formValues['sector'] ?? '') ?>">
                        </label>
                        <label class="field field-wide">
                            <span>Notas <small>Opcional</small></span>
                            <textarea name="notas" rows="3"><?= h($formValues['notas'] ?? '') ?></textarea>
                        </label>
                    </div>

                    <div class="fixed-section">
                        <div>
                            <p class="eyebrow">DECISIONES DEL D0</p>
                            <h3>Parámetros conservados</h3>
                        </div>
                        <dl class="fixed-values">
                            <div><dt>Profundidad</dt><dd><?= h($fixedValues['profundidad']) ?></dd></div>
                            <div><dt>Modo</dt><dd><?= h($fixedValues['modo']) ?></dd></div>
                            <div><dt>Reporte</dt><dd><?= h(strtoupper((string) $fixedValues['formato_reporte'])) ?></dd></div>
                        </dl>
                    </div>

                    <div class="form-footer">
                        <p><b>*</b> Campo obligatorio. Los cambios se guardan en la base local.</p>
                        <button class="button-primary" type="submit">
                            <?= $formAction === 'create' ? 'Crear expediente' : 'Guardar cambios' ?>
                        </button>
                    </div>
                </form>
            </section>

            <aside class="panel summary-panel">
                <p class="eyebrow">SEGUIMIENTO</p>
                <h2>Ruta y registro</h2>
                <dl class="summary-list">
                    <div><dt>Ruta activa</dt><dd><?= h($fixedValues['ruta_activa']) ?></dd></div>
                    <div><dt>Hito actual</dt><dd><?= h($fixedValues['hito_activo']) ?></dd></div>
                    <div><dt>Última modificación</dt><dd><?= h($fixedValues['ultima_modificacion'] ?? 'Se mostrará al guardar') ?></dd></div>
                </dl>
                <div class="info-callout">
                    <strong>Un único expediente</strong>
                    <p>Esta ficha crea el registro inicial solo cuando no existe. Después, permite editarlo; no crea duplicados.</p>
                </div>
                <p class="small-note">La interfaz no permite marcar hitos como cumplidos sin el respaldo y la confirmación previstos por el diseño.</p>
            </aside>
        </div>
    <?php endif; ?>
</main>

<footer class="footer">
    <span>PREVERIX · Equipo Horizonte</span>
    <span>Demostración local · PHP 8.0.30 · MariaDB 10.4.32</span>
</footer>
</body>
</html>
