<?php
declare(strict_types=1);

$familyLabels = [
    'compras_bienes' => 'Compras de bienes',
    'contratos' => 'Contratos',
    'materiales_almacenes' => 'Materiales y almacenes',
];
$levelLabels = [
    'gerencia' => 'Gerencia',
    'jefatura_superintendencia' => 'Jefatura / superintendencia',
    'profesional' => 'Profesional',
];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Directorio · PREVERIX</title>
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
        <a class="nav-item is-active" href="directorio.php" aria-current="page">P2 · Directorio</a>
        <a class="nav-item" href="directorio.php">P3 · Detalle</a>
        <a class="nav-item" href="afirmacion.php">P4 · Afirmaciones</a>
        <a class="nav-item" href="extraer.php">D4 · Motor IA</a>
    <a class="nav-item" href="mapa.php">Auditor y mapa</a><a class="nav-item" href="plan.php">Plan R01</a></nav>
</header>

<main class="page-shell">
    <section class="page-heading">
        <div>
            <p class="eyebrow">DÍA 3 · PANTALLA P2</p>
            <h1>Directorio</h1>
            <p class="lede"><?= h($organization['nombre_comercial'] ?? $organization['razon_social'] ?? 'PREVERIX') ?></p>
        </div>
        <?php if ($pageError === ''): ?>
            <span class="status-pill"><?= h((string) $resultCount) ?> registros</span>
        <?php endif; ?>
    </section>

    <?php if ($pageError !== ''): ?>
        <div class="notice notice-error" role="alert"><?= h($pageError) ?></div>
    <?php else: ?>
        <section class="notice directory-integrity-note" aria-label="Nota sobre evidencia y simulaciones">
            <strong>Lectura de evidencia:</strong>
            <span>solo se muestran versiones actuales. La vigencia «Histórico» describe la actualidad del dato; no significa que la versión haya sido reemplazada.</span>
            <span>Los registros «Simulado» son fixtures. Sus estados, incluso «Confirmado por el cliente», no acreditan hechos reales.</span>
        </section>

        <section class="panel directory-filter-panel">
            <form method="get" action="directorio.php" class="directory-filters">
                <label class="field">
                    <span>Mostrar</span>
                    <select name="tipo">
                        <?php foreach (['ambos' => 'Cargos y personas', 'cargos' => 'Solo cargos', 'personas' => 'Solo personas'] as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= $filters['tipo'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Familia funcional</span>
                    <select name="familia">
                        <?php foreach ($options['family_options'] as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= $filters['familia'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Nivel</span>
                    <select name="nivel">
                        <?php foreach ($options['level_options'] as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= $filters['nivel'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Estado de evidencia</span>
                    <select name="evidencia">
                        <?php foreach ($options['evidence_options'] as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= $filters['evidencia'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Vigencia</span>
                    <select name="vigencia">
                        <?php foreach ($options['validity_options'] as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= $filters['vigencia'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="directory-filter-actions">
                    <button class="button-primary" type="submit">Aplicar filtros</button>
                    <a class="button-secondary" href="directorio.php">Limpiar</a>
                </div>
            </form>
            <p class="small-note filter-help">
                Las personas se filtran por la familia/nivel de un cargo vinculado. Sin filtro de familia o nivel, las personas con vínculo pero sin cargo siguen visibles y se muestran como «Cargo no documentado».
                Los filtros de estado y vigencia deben coincidir en la misma afirmación del registro.
            </p>
        </section>

        <?php if ($resultCount === 0): ?>
            <section class="notice empty-directory" role="status">
                <h2>No hay registros para estos filtros</h2>
                <p>Prueba otra combinación o limpia los filtros. Un resultado vacío no indica que el cargo o la persona no existan.</p>
            </section>
        <?php else: ?>
            <?php if ($results['cargos'] !== []): ?>
                <section class="directory-section" aria-labelledby="cargo-heading">
                    <div class="section-title-row">
                        <div>
                            <p class="eyebrow">FUNCIONES</p>
                            <h2 id="cargo-heading">Cargos <span class="count-chip"><?= h((string) $cargoCount) ?></span></h2>
                        </div>
                    </div>
                    <div class="directory-grid">
                        <?php foreach ($results['cargos'] as $cargo): ?>
                            <article class="directory-card">
                                <div class="directory-card-heading">
                                    <div>
                                        <p class="eyebrow"><?= h($familyLabels[$cargo['familia_funcional']] ?? $cargo['familia_funcional']) ?> · <?= h($levelLabels[$cargo['nivel_jerarquico']] ?? $cargo['nivel_jerarquico']) ?></p>
                                        <h3><?= h($cargo['titulo_original']) ?></h3>
                                    </div>
                                    <?php if ((int) $cargo['es_simulada'] === 1): ?>
                                        <span class="demo-badge">Simulado</span>
                                    <?php endif; ?>
                                </div>
                                <dl class="job-title-details">
                                    <div><dt>Título original</dt><dd><?= h($cargo['titulo_original']) ?></dd></div>
                                    <div><dt>Idioma</dt><dd><?= h($cargo['idioma_titulo']) ?></dd></div>
                                    <div><dt>Traducción al español</dt><dd><?= $cargo['titulo_es'] === null || $cargo['titulo_es'] === '' ? 'No documentada' : h($cargo['titulo_es']) ?></dd></div>
                                </dl>
                                <?php if ((int) $cargo['es_simulada'] === 1): ?>
                                    <p class="demo-code">Código: <code><?= h($cargo['codigo_demo']) ?></code></p>
                                <?php endif; ?>
                                <p class="detail-action"><a class="button-secondary" href="<?= h('detalle.php?tipo=cargo&id=' . (int) $cargo['id_cargo']) ?>">Ver detalle</a></p>
                                <div class="directory-association">
                                    <h4>Titular<?= count($cargo['titulares']) === 1 ? '' : 'es' ?></h4>
                                    <?php if ($cargo['titulares'] === []): ?>
                                        <p class="unassigned-label">Titular no documentado</p>
                                    <?php else: ?>
                                        <ul class="association-list">
                                            <?php foreach ($cargo['titulares'] as $holder): ?>
                                                <li>
                                                    <?= h($holder['nombre_completo']) ?>
                                                    <?php if ((int) $holder['persona_simulada'] === 1 || (int) $holder['vinculo_simulado'] === 1): ?>
                                                        <span class="demo-badge">Simulado</span>
                                                    <?php endif; ?>
                                                    <?php if ($holder['vinculo_codigo_demo'] !== null): ?>
                                                        <code><?= h($holder['vinculo_codigo_demo']) ?></code>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                                <?php
                                $subjectAssertions = $cargo['afirmaciones'];
                                $subjectIsDemo = (int) $cargo['es_simulada'] === 1;
                                ?>
                                <?php require __DIR__ . '/partials/afirmaciones.php'; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($results['personas'] !== []): ?>
                <section class="directory-section" aria-labelledby="person-heading">
                    <div class="section-title-row">
                        <div>
                            <p class="eyebrow">PERSONAS</p>
                            <h2 id="person-heading">Personas <span class="count-chip"><?= h((string) $personCount) ?></span></h2>
                        </div>
                    </div>
                    <div class="directory-grid people-grid">
                        <?php foreach ($results['personas'] as $person): ?>
                            <article class="directory-card person-card">
                                <div class="directory-card-heading">
                                    <div>
                                        <p class="eyebrow">REGISTRO DE PERSONA</p>
                                        <h3><?= h($person['nombre_completo']) ?></h3>
                                    </div>
                                    <?php if ((int) $person['es_simulada'] === 1): ?>
                                        <span class="demo-badge">Simulado</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($person['identificador'] !== null): ?>
                                    <p class="demo-code">Identificador: <code><?= h($person['identificador']) ?></code></p>
                                <?php endif; ?>
                                <p class="detail-action"><a class="button-secondary" href="<?= h('detalle.php?tipo=persona&id=' . (int) $person['id_persona']) ?>">Ver detalle</a></p>
                                <div class="directory-association">
                                    <h4>Cargo vinculado</h4>
                                    <?php if ($person['vinculos'] === []): ?>
                                        <p class="unassigned-label">Cargo no documentado</p>
                                    <?php else: ?>
                                        <ul class="association-list">
                                            <?php foreach ($person['vinculos'] as $link): ?>
                                                <li>
                                                    <?php if ($link['id_cargo'] === null): ?>
                                                        <span class="unassigned-label">Cargo no documentado</span>
                                                    <?php else: ?>
                                                        <?= h($link['cargo_titulo']) ?>
                                                    <?php endif; ?>
                                                    <?php if ((int) $link['vinculo_simulado'] === 1): ?>
                                                        <span class="demo-badge">Simulado</span>
                                                    <?php endif; ?>
                                                    <?php if ($link['vinculo_codigo_demo'] !== null): ?>
                                                        <code><?= h($link['vinculo_codigo_demo']) ?></code>
                                                    <?php endif; ?>
                                                    <?php require __DIR__ . '/partials/vinculo-afirmaciones.php'; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                                <?php
                                $subjectAssertions = $person['afirmaciones'];
                                $subjectIsDemo = (int) $person['es_simulada'] === 1;
                                ?>
                                <?php require __DIR__ . '/partials/afirmaciones.php'; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($pageError === '' && $filters['tipo']==='ambos' && $filters['familia']==='' && $filters['nivel']==='' && !empty($results['organizacion_afirmaciones'])): ?>
    <section class="panel"><h2>Datos del expediente con evidencia</h2><p>Contexto de la organización; no se incluye en el conteo de cargos y personas. Los canales de fuentes DEMO siguen siendo simulados.</p>
    <?php $subjectAssertions=$results['organizacion_afirmaciones']; $subjectIsDemo=false; require __DIR__.'/partials/afirmaciones.php'; ?>
    </section>
    <?php endif; ?>
</main>

<footer class="footer">
    <span>PREVERIX · Equipo Horizonte</span>
    <span>Demostración local · PHP 8.0.30 · MariaDB 10.4.32</span>
</footer>
</body>
</html>
