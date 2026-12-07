<?php if ($subjectAssertions !== []): ?>
    <div class="directory-assertions">
        <h4>Afirmaciones actuales</h4>
        <?php foreach ($subjectAssertions as $claim): ?>
            <div class="assertion-item">
                <p class="assertion-value"><strong><?= h($claim['atributo']) ?>:</strong> <?= h($claim['valor']) ?></p>
                <div class="assertion-labels">
                    <span class="version-badge">Versión <?= h((string) $claim['version']) ?> · actual</span>
                    <?php if ($claim['evidencia_codigo'] === 'sugerido_preverix'): ?>
                        <span class="evidence-badge suggestion-badge"><span class="suggestion-mark" aria-hidden="true">!</span>Sugerido por PREVERIX</span>
                    <?php else: ?>
                        <span class="evidence-badge"><?= h($claim['evidencia_etiqueta']) ?></span>
                    <?php endif; ?>
                    <span class="validity-badge">Vigencia: <?= h($claim['vigencia_etiqueta']) ?></span>
                    <?php if ((int) $claim['fuente_simulada'] === 1 || $subjectIsDemo): ?>
                        <span class="demo-badge">Simulado</span>
                    <?php endif; ?>
                </div>
                <?php if ($claim['fuente_codigo_demo'] !== null): ?>
                    <p class="demo-code">Fuente fixture: <code><?= h($claim['fuente_codigo_demo']) ?></code></p>
                <?php endif; ?>
                <?php if ($claim['evidencia_codigo'] === 'confirmado_cliente' && (int) $claim['fuente_simulada'] === 1): ?>
                    <p class="claim-warning">Estado de fixture únicamente; no confirma un hecho real.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="directory-assertions">
        <h4>Afirmaciones actuales</h4>
        <p class="muted">No hay afirmaciones actuales para los filtros seleccionados.</p>
    </div>
<?php endif; ?>
