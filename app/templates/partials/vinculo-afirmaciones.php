<?php foreach ($link['afirmaciones'] ?? [] as $linkClaim): ?>
    <div class="link-claim">
        <p><strong><?= h($linkClaim['atributo']) ?>:</strong> <?= h($linkClaim['valor']) ?></p>
        <div class="assertion-labels">
            <span class="version-badge">Versión <?= h((string) $linkClaim['version']) ?> · actual</span>
            <?php if ($linkClaim['evidencia_codigo'] === 'sugerido_preverix'): ?>
                <span class="evidence-badge suggestion-badge"><span class="suggestion-mark" aria-hidden="true">!</span>Sugerido por PREVERIX</span>
            <?php else: ?>
                <span class="evidence-badge"><?= h($linkClaim['evidencia_etiqueta']) ?></span>
            <?php endif; ?>
            <span class="validity-badge">Vigencia: <?= h($linkClaim['vigencia_etiqueta']) ?></span>
            <?php if ((int) $linkClaim['fuente_simulada'] === 1 || (int) $link['vinculo_simulado'] === 1): ?>
                <span class="demo-badge">Simulado</span>
            <?php endif; ?>
        </div>
        <?php if ($linkClaim['fuente_codigo_demo'] !== null): ?>
            <p class="demo-code">Fuente fixture: <code><?= h($linkClaim['fuente_codigo_demo']) ?></code></p>
        <?php endif; ?>
        <?php if ($linkClaim['evidencia_codigo'] === 'confirmado_cliente' && (int) $linkClaim['fuente_simulada'] === 1): ?>
            <p class="claim-warning">Estado de fixture únicamente; no confirma un hecho real.</p>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
