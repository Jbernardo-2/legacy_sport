<?php
$titulo = $titulo ?? 'Panel administrativo';
$content = $content ?? '';
$logoPath = __DIR__ . '/../../assets/img/logo-transparent.png';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> | Legacy Sports</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/admin.css?v=3">
</head>
<body>
    <nav class="navbar navbar-dark admin-nav">
        <div class="container-fluid">
            <a class="navbar-brand brand-lockup" href="index.php?route=admin">
                <?php if (is_file($logoPath)): ?>
                    <img class="brand-logo" src="assets/img/logo-transparent.png" alt="Legacy Sports">
                <?php else: ?>
                    <span class="brand-ball"><i class="bi bi-dribbble"></i></span>
                    <span><strong>LEGACY</strong><small>SPORTS</small></span>
                <?php endif; ?>
            </a>
            <div class="d-flex align-items-center gap-3 text-white">
                <span><i class="bi bi-person-circle me-1"></i><?= e($_SESSION['admin']['nombre'] ?? 'Administrador') ?></span>
                <a class="btn btn-outline-light btn-sm" href="index.php?route=logout">Salir</a>
            </div>
        </div>
    </nav>

    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a href="index.php?route=admin" class="side-link">
                <i class="bi bi-speedometer2"></i>Dashboard
            </a>
            <a href="index.php?route=admin/products" class="side-link">
                <i class="bi bi-box-seam"></i>Productos e inventario
            </a>
            <a href="index.php?route=admin/orders" class="side-link">
                <i class="bi bi-receipt"></i>Pedidos
            </a>
            <?php if (($_SESSION['admin']['rol'] ?? '') === 'Administrador'): ?>
                    <a href="index.php?route=admin/users" class="side-link">
                        <i class="bi bi-people"></i>Usuarios
                    </a>
            <?php endif; ?>
            <a href="index.php" class="side-link">
                <i class="bi bi-shop"></i>Ver tienda
            </a>
        </aside>
        <main class="admin-content"><?= $content ?></main>
    </div>

    <script>window.APP = { csrf: '<?= e(csrf_token()) ?>', userId: <?= (int) ($_SESSION['admin']['id'] ?? 0) ?>, isPrimaryAdmin: <?= !empty($_SESSION['admin']['es_principal']) ? 'true' : 'false' ?> };</script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/admin.js?v=14"></script>
</body>
</html>
