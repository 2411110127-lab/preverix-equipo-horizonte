<?php
declare(strict_types=1);

$record = $detail['registro'] ?? [];
$recordType = (string) ($detail['tipo'] ?? '');
$isCargo = $recordType === 'cargo';
$isPerson = $recordType === 'persona';
$isOrganization = $recordType === 'organizacion';
$isSite = $recordType === 'sede';
$isLink = $recordType === 'vinculo';
$typeLabels = [
    'organizacion' => 'Organización',
    'sede' => 'Sede',
    'cargo' => 'Cargo',
    'persona' => 'Persona',
    'vinculo' => 'Vínculo',
];
$recordHeadings = [
    'organizacion' => 'Información de la organización',
    'sede' => 'Información de la sede',
    'cargo' => 'Información del cargo',
    'persona' => 'Información de la persona',
    'vinculo' => 'Información del vínculo',
];
$recordTitle = '';
if ($detail !== null) {
    if ($isCargo) {
        $recordTitle = (string) $record['titulo_original'];
    } elseif ($isPerson) {
        $recordTitle = (string) $record['nombre_completo'];
    } elseif ($isOrganization) {
        $recordTitle = (string) $record['razon_social'];
    } elseif ($isSite) {
        $recordTitle = (string) $record['nombre_sede'];
    } elseif ($isLink) {
        $recordTitle = 'Vínculo: ' . (string) $record['nombre_completo'];
    }
}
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

function render_assertion_version(array $version): void
{
    $url = RecordDetailService::safeHttpUrl(
        (string) $version['url_o_documento'],
        (int) $version['fuente_simulada'] === 1
    );
    ?>
    <dl class="evidence-fields">
        <div><dt>Atributo</dt><dd><?= h($version['atributo']) ?></dd></div>
        <div><dt>Valor</dt><dd><?= h($version['valor']) ?></dd></div>
        <div><dt>Estado de evidencia</dt><dd><?= h($version['evidencia_etiqueta']) ?></dd></div>
        <div><dt>Vigencia del dato</dt><dd><?= h($version['vigencia_etiqueta']) ?></dd></div>
        <div><dt>Número de versión</dt><dd><?= h((string) $version['version']) ?></dd></div>
        <div><dt>Tipo de fuente</dt><dd><?= h($version['tipo_fuente']) ?></dd></div>
        <div><dt>Fecha del dato</dt><dd><?= $version['fecha_dato'] === null ? 'Desconocida' : h($version['fecha_dato']) ?></dd></div>
        <div><dt>Fecha de consulta</dt><dd><?= h($version['fecha_consulta']) ?></dd></div>
        <div class="evidence-source">
            <dt>Fuente</dt>
            <dd>
                <?php if ($url !== null): ?>
                    <a href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer"><?= h($version['url_o_documento']) ?></a>
                <?php else: ?>
                    <span><?= h($version['url_o_documento']) ?></span>
                    <?php if ((int) $version['fuente_simulada'] === 1): ?>
                        <span class="demo-badge">Referencia simulada · sin enlace</span>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ((int) $version['fuente_simulada'] === 1): ?>
                    <span class="demo-badge">Simulado</span>
                <?php endif; ?>
                <?php if ($version['fuente_codigo_demo'] !== null): ?>
                    <span class="demo-code">Código fuente: <code><?= h($version['fuente_codigo_demo']) ?></code></span>
                <?php endif; ?>
            </dd>
        </div>
        <?php if ($version['fuente_autor'] !== null && $version['fuente_autor'] !== ''): ?>
            <div><dt>Autor</dt><dd><?= h($version['fuente_autor']) ?></dd></div>
        <?php endif; ?>
        <?php if ($version['fuente_seccion'] !== null && $version['fuente_seccion'] !== ''): ?>
            <div><dt>Sección</dt><dd><?= h($version['fuente_seccion']) ?></dd></div>
        <?php endif; ?>
        <div class="evidence-quote"><dt>Cita literal</dt><dd><?= h($version['cita_literal']) ?></dd></div>
    </dl>

    <section class="user-attestation" aria-label="Atestación del usuario">
        <h4>Atestación del usuario</h4>
        <?php if ($version['atestacion_usuario'] !== null && trim($version['atestacion_usuario']) !== ''): ?>
            <p><?= h($version['atestacion_usuario']) ?></p>
            <?php if ($version['usuario_atestacion'] !== null && $version['usuario_atestacion'] !== ''): ?>
                <p class="attestation-meta">Usuario: <?= h($version['usuario_atestacion']) ?></p>
            <?php endif; ?>
            <?php if ($version['fecha_atestacion'] !== null): ?>
                <p class="attestation-meta">Fecha de atestación: <?= h($version['fecha_atestacion']) ?></p>
            <?php endif; ?>
        <?php else: ?>
            <p class="muted">Sin atestación del usuario registrada. La cita de la fuente se conserva por separado.</p>
        <?php endif; ?>
    </section>
    <?php
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detalle con evidencia · PREVERIX</title>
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
        <a class="nav-item is-active" href="detalle.php?tipo=<?= h((string) $recordType) ?>&amp;id=<?= h((string) $recordId) ?>" aria-current="page">P3 · Detalle</a>
        <a class="nav-item" href="afirmacion.php">P4 · Afirmaciones</a>
        <a class="nav-item" href="extraer.php">D4 · Motor IA</a>
    <a class="nav-item" href="mapa.php">Auditor y mapa</a><a class="nav-item" href="plan.php">Plan R01</a></nav>
</header>

<main class="page-shell">
    <p class="back-link"><a href="directorio.php">← Volver al Directorio</a></p>

    <?php if ($pageError !== ''): ?>
        <section class="notice notice-error" role="alert">
            <h1>No se pudo abrir el detalle</h1>
            <p><?= h($pageError) ?></p>
            <a class="button-secondary" href="directorio.php">Volver al directorio</a>
        </section>
    <?php else: ?>
        <?php if ($successMessage !== null): ?>
            <div class="notice notice-success" role="status"><?= h($successMessage) ?></div>
        <?php endif; ?>
        <section class="page-heading">
            <div>
                <p class="eyebrow">DÍA 3 · PANTALLA P3</p>
                <h1><?= h($recordTitle) ?></h1>
                <p class="lede"><?= h($organizationName) ?></p>
            </div>
            <span class="status-pill"><?= h($typeLabels[$recordType] ?? 'Registro') ?></span>
        </section>

        <section class="panel detail-record-panel" aria-labelledby="record-heading">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">REGISTRO</p>
                    <h2 id="record-heading"><?= h($recordHeadings[$recordType] ?? 'Información del registro') ?></h2>
                </div>
                <?php if ((int) $record['es_simulada'] === 1): ?>
                    <span class="demo-badge">Simulado</span>
                <?php endif; ?>
            </div>

            <?php if ($isCargo): ?>
                <dl class="detail-facts">
                    <div><dt>Título original</dt><dd><?= h($record['titulo_original']) ?></dd></div>
                    <div><dt>Idioma</dt><dd><?= h($record['idioma_titulo']) ?></dd></div>
                    <div><dt>Traducción al español</dt><dd><?= $record['titulo_es'] === null || $record['titulo_es'] === '' ? 'No documentada' : h($record['titulo_es']) ?></dd></div>
                    <div><dt>Familia funcional</dt><dd><?= h($familyLabels[$record['familia_funcional']] ?? $record['familia_funcional']) ?></dd></div>
                    <div><dt>Nivel</dt><dd><?= h($levelLabels[$record['nivel_jerarquico']] ?? $record['nivel_jerarquico']) ?></dd></div>
                </dl>
                <?php if ((int) $record['es_simulada'] === 1): ?>
                    <p class="demo-code">Código: <code><?= h($record['codigo_demo']) ?></code></p>
                <?php endif; ?>
                <div class="detail-relations">
                    <h3>Titular<?= count($record['titulares']) === 1 ? '' : 'es' ?></h3>
                    <?php if ($record['titulares'] === []): ?>
                        <p class="unassigned-label">Titular no documentado</p>
                    <?php else: ?>
                        <ul class="association-list">
                            <?php foreach ($record['titulares'] as $holder): ?>
                                <li>
                                    <a href="<?= h('detalle.php?tipo=persona&id=' . (int) $holder['id_persona']) ?>"><?= h($holder['nombre_completo']) ?></a>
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
            <?php elseif ($isPerson): ?>
                <?php if ($record['identificador'] !== null): ?>
                    <p class="demo-code">Identificador: <code><?= h($record['identificador']) ?></code></p>
                <?php endif; ?>
                <div class="detail-relations">
                    <h3>Vínculos</h3>
                    <?php if ($record['vinculos'] === []): ?>
                        <p class="unassigned-label">Cargo no documentado</p>
                    <?php else: ?>
                        <ul class="association-list">
                            <?php foreach ($record['vinculos'] as $link): ?>
                                <li>
                                    <?php if ($link['id_cargo'] === null): ?>
                                        <span class="unassigned-label">Cargo no documentado</span>
                                    <?php else: ?>
                                        <a href="<?= h('detalle.php?tipo=cargo&id=' . (int) $link['id_cargo']) ?>"><?= h($link['cargo_titulo']) ?></a>
                                    <?php endif; ?>
                                    <?php if ((int) $link['vinculo_simulado'] === 1 || (int) $link['cargo_simulado'] === 1): ?>
                                        <span class="demo-badge">Simulado</span>
                                    <?php endif; ?>
                                    <?php if ($link['vinculo_codigo_demo'] !== null): ?>
                                        <code><?= h($link['vinculo_codigo_demo']) ?></code>
                                    <?php endif; ?>
                                    <?php if ($link['cargo_codigo_demo'] !== null): ?>
                                        <code><?= h($link['cargo_codigo_demo']) ?></code>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php elseif ($isOrganization): ?>
                <dl class="detail-facts">
                    <div><dt>Razón social</dt><dd><?= h($record['razon_social']) ?></dd></div>
                    <div><dt>Nombre comercial</dt><dd><?= $record['nombre_comercial'] === null ? 'Nombre comercial no documentado' : h($record['nombre_comercial']) ?></dd></div>
                    <div><dt>Dominio oficial documentado</dt><dd><?= $record['dominio_oficial'] === null ? 'No documentado' : h($record['dominio_oficial']) ?></dd></div>
                </dl>
            <?php elseif ($isSite): ?>
                <dl class="detail-facts">
                    <div><dt>Nombre de sede</dt><dd><?= h($record['nombre_sede']) ?></dd></div>
                    <div><dt>Tipo de sede</dt><dd><?= $record['tipo_sede'] === null ? 'No documentado' : h($record['tipo_sede']) ?></dd></div>
                    <div><dt>Fuente de registro</dt><dd>ID <?= h((string) $record['id_fuente_registro']) ?></dd></div>
                </dl>
            <?php elseif ($isLink): ?>
                <dl class="detail-facts">
                    <div><dt>Persona</dt><dd><?= h($record['nombre_completo']) ?></dd></div>
                    <div><dt>Cargo</dt><dd><?= $record['id_cargo'] === null ? 'Cargo no documentado' : h($record['cargo_titulo']) ?></dd></div>
                    <div><dt>Fecha de inicio</dt><dd><?= $record['fecha_inicio'] === null ? 'Desconocida' : h($record['fecha_inicio']) ?></dd></div>
                    <div><dt>Fecha de fin</dt><dd><?= $record['fecha_fin'] === null ? 'Desconocida' : h($record['fecha_fin']) ?></dd></div>
                    <div><dt>Estado del vínculo</dt><dd><?= h($record['estado_vinculo']) ?></dd></div>
                </dl>
                <?php if ($record['identificador'] !== null): ?>
                    <p class="demo-code">Identificador de persona: <code><?= h($record['identificador']) ?></code></p>
                <?php endif; ?>
                <?php if ((int) $record['es_simulada'] === 1): ?>
                    <p class="demo-code">Código de vínculo: <code><?= h($record['codigo_demo']) ?></code></p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="detail-evidence-section" aria-labelledby="evidence-heading">
            <div class="section-title-row">
                <div>
                    <p class="eyebrow">RESPALDO POR ATRIBUTO</p>
                    <h2 id="evidence-heading">Afirmaciones y versiones <span class="count-chip"><?= h((string) count($detail['afirmaciones'])) ?></span></h2>
                </div>
            </div>
            <p class="notice directory-integrity-note">
                La cita literal y la atestación del usuario son datos distintos. «Versión reemplazada» describe el historial técnico; «Histórico» describe la vigencia factual del dato.
            </p>

            <?php if ($detail['afirmaciones'] === []): ?>
                <div class="notice empty-directory" role="status">
                    <h3>Sin afirmaciones registradas</h3>
                    <p>Este registro todavía no tiene afirmaciones asociadas.</p>
                </div>
            <?php else: ?>
                <div class="claim-groups">
                    <?php foreach ($detail['afirmaciones'] as $claimGroup): ?>
                        <article class="panel claim-group">
                            <header class="claim-group-heading">
                                <div>
                                    <p class="eyebrow"><?= h($claimGroup['contexto']) ?> · RAÍZ <?= h($claimGroup['raiz']) ?></p>
                                    <?php if ($claimGroup['actual'] !== null): ?>
                                        <h3><?= h($claimGroup['actual']['atributo']) ?></h3>
                                    <?php else: ?>
                                        <h3>Sin versión actual</h3>
                                    <?php endif; ?>
                                </div>
                                <span class="status-pill"><?= h((string) count($claimGroup['versiones'])) ?> versiones</span>
                            </header>

                            <?php if ($claimGroup['actual'] !== null): ?>
                                <section class="current-version" id="afirmacion-<?= h((string) $claimGroup['actual']['id_afirmacion']) ?>">
                                    <h4><span class="version-badge">Versión actual · <?= h((string) $claimGroup['actual']['version']) ?></span></h4>
                                    <?php if (
                                        $claimGroup['actual']['evidencia_codigo'] === 'sugerido_preverix'
                                    ): ?>
                                        <p><span class="evidence-badge suggestion-badge"><span class="suggestion-mark" aria-hidden="true">!</span>Sugerido por PREVERIX</span></p>
                                    <?php endif; ?>
                                    <?php if (
                                        (int) $record['es_simulada'] === 1
                                        || (int) $claimGroup['actual']['fuente_simulada'] === 1
                                    ): ?>
                                        <p><span class="demo-badge">Simulado</span>
                                            <?php if ($claimGroup['actual']['fuente_codigo_demo'] !== null): ?>
                                                <span class="demo-code">Fuente: <code><?= h($claimGroup['actual']['fuente_codigo_demo']) ?></code></span>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php render_assertion_version($claimGroup['actual']); ?>
                                    <p class="detail-action">
                                        <a class="button-secondary" href="<?= h('afirmacion.php?modo=corregir&id_afirmacion=' . (int) $claimGroup['actual']['id_afirmacion']) ?>">Corregir</a>
                                    </p>
                                </section>
                            <?php endif; ?>

                            <details class="version-history">
                                <summary>Desplegar historial completo de esta afirmación</summary>
                                <div class="history-versions">
                                    <?php foreach ($claimGroup['versiones'] as $version): ?>
                                        <article class="history-version">
                                            <h4>
                                                <?php if ($version['es_historico'] === 0): ?>
                                                    <span class="version-badge">Versión actual · <?= h((string) $version['version']) ?></span>
                                                <?php else: ?>
                                                    <span class="replaced-version-badge">Versión reemplazada · <?= h((string) $version['version']) ?></span>
                                                <?php endif; ?>
                                                <span class="validity-badge">Vigencia: <?= h($version['vigencia_etiqueta']) ?></span>
                                            </h4>
                                            <?php if (
                                                $version['evidencia_codigo'] === 'sugerido_preverix'
                                            ): ?>
                                                <p><span class="evidence-badge suggestion-badge"><span class="suggestion-mark" aria-hidden="true">!</span>Sugerido por PREVERIX</span></p>
                                            <?php endif; ?>
                                            <?php if (
                                                (int) $record['es_simulada'] === 1
                                                || (int) $version['fuente_simulada'] === 1
                                            ): ?>
                                                <p><span class="demo-badge">Simulado</span>
                                                    <?php if ($version['fuente_codigo_demo'] !== null): ?>
                                                        <span class="demo-code">Fuente: <code><?= h($version['fuente_codigo_demo']) ?></code></span>
                                                    <?php endif; ?>
                                                </p>
                                            <?php endif; ?>
                                            <?php render_assertion_version($version); ?>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<footer class="footer">
    <span>PREVERIX · Equipo Horizonte</span>
    <span>Demostración local · PHP 8.0.30 · MariaDB 10.4.32</span>
</footer>
</body>
</html>
