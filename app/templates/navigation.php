<?php
$navigationPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navigationItems = [
    ['ficha.php', 'P1 · Ficha'],
    ['directorio.php', 'P2 · Directorio'],
    ['detalle.php', 'P3 · Detalle'],
    ['afirmacion.php', 'P4 · Afirmaciones'],
    ['extraer.php', 'D4 · Motor IA'],
    ['mapa.php', 'Auditor y mapa'],
    ['plan.php', 'Plan R01'],
    ['reporte.php', 'Reporte'],
    ['informes.php', 'Informes'],
];
?>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="PREVERIX, inicio">
        <span class="brand-mark">P</span>
        <span>PREVERIX <small>Equipo Horizonte</small></span>
    </a>
    <nav aria-label="Navegación principal">
    <?php foreach ($navigationItems as [$navigationTarget, $navigationLabel]):
        $navigationActive = $navigationPage === $navigationTarget;
        $navigationHref = $navigationTarget === 'detalle.php'
            ? ($navigationActive ? 'detalle.php?' . http_build_query(['tipo' => $_GET['tipo'] ?? '', 'id' => $_GET['id'] ?? '']) : 'directorio.php')
            : $navigationTarget;
    ?>
        <a class="nav-item<?= $navigationActive ? ' is-active' : '' ?>" href="<?= h($navigationHref) ?>"<?= $navigationActive ? ' aria-current="page"' : '' ?>><?= h($navigationLabel) ?><?php if ($navigationTarget === 'detalle.php' && !$navigationActive): ?> <small>Desde P2</small><?php endif; ?></a>
    <?php endforeach; ?>
    </nav>
</header>
