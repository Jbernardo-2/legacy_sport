<?php
$titulo = $titulo ?? APP_NAME;
$content = $content ?? '';
$categoriaSeleccionada = $categoriaSeleccionada ?? null;
$categoriesHref = $categoriaSeleccionada !== null ? 'index.php#categorias' : '#categorias';
$logoPath = __DIR__ . '/../../assets/img/logo-transparent.png';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <title><?= e($titulo) ?> | <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/store.css?v=11">
</head>
<body>
    <header class="store-header">
        <nav class="store-nav" aria-label="Navegación principal">
            <div class="store-nav-inner">
                <button class="header-icon menu-trigger" type="button" aria-label="Abrir menú"
                        data-bs-toggle="offcanvas" data-bs-target="#shop-menu">
                    <i class="bi bi-list"></i>
                </button>
                <a class="brand-lockup" href="index.php" aria-label="Legacy Sports, inicio">
                    <?php if (is_file($logoPath)): ?>
                        <img class="brand-logo" src="assets/img/logo-transparent.png" alt="Legacy Sports">
                    <?php else: ?>
                        <span class="brand-ball"><i class="bi bi-dribbble"></i></span>
                        <span class="brand-wordmark"><strong>LEGACY</strong><small>SPORTS</small></span>
                    <?php endif; ?>
                </a>
                <div class="desktop-nav">
                    <a href="<?= e($categoriesHref) ?>">Categorías</a>
                </div>
                <div class="header-actions">
                    <button class="header-icon search-trigger" type="button" aria-label="Buscar productos"
                            aria-expanded="false">
                        <i class="bi bi-search"></i>
                    </button>
                    <button class="header-icon cart-trigger" type="button" aria-label="Abrir carrito"
                            data-bs-toggle="offcanvas" data-bs-target="#cart">
                        <i class="bi bi-bag"></i>
                        <span class="cart-count" id="cart-count">0</span>
                    </button>
                </div>
            </div>
            <div class="header-search" id="header-search">
                <label class="visually-hidden" for="product-search">Buscar productos</label>
                <i class="bi bi-search"></i>
                <input id="product-search" type="search" placeholder="¿Qué estás buscando?">
                <button type="button" class="search-close" aria-label="Cerrar búsqueda">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </nav>
    </header>

    <?= $content ?>

    <footer class="store-footer">
        <div class="container">
            <a class="footer-brand" href="index.php">
                <?php if (is_file($logoPath)): ?>
                    <img src="assets/img/logo-transparent.png" alt="Legacy Sports">
                <?php endif; ?>
            </a>
            <p class="footer-slogan"><?= e(APP_SLOGAN) ?></p>
            <a class="footer-whatsapp" href="https://wa.me/<?= e(WHATSAPP_NUMBER) ?>" target="_blank" rel="noopener">
                <i class="bi bi-whatsapp"></i> Escríbenos por WhatsApp
            </a>
            <a class="footer-admin" href="index.php?route=login">
                <i class="bi bi-box-arrow-in-right"></i> Acceso administrativo
            </a>
            <small>© <?= date('Y') ?> Legacy Sports · Hecho para vivir el deporte.</small>
        </div>
    </footer>

    <div class="offcanvas offcanvas-start shop-menu" tabindex="-1" id="shop-menu" aria-labelledby="shop-menu-title">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title" id="shop-menu-title">MENÚ</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar menú"></button>
        </div>
        <div class="offcanvas-body">
            <p class="menu-eyebrow">TIENDA</p>
            <a class="menu-link" href="index.php#categorias" data-bs-dismiss="offcanvas">
                Todas las categorías <i class="bi bi-chevron-right"></i>
            </a>
            <?php foreach (($categorias ?? []) as $cat): ?>
                <a class="menu-link" href="index.php?categoria=<?= e(rawurlencode($cat['nombre'])) ?>"
                   data-bs-dismiss="offcanvas">
                    <?= e($cat['nombre']) ?> <i class="bi bi-chevron-right"></i>
                </a>
            <?php endforeach; ?>
            <div class="menu-help">
                <p class="menu-eyebrow">AYUDA</p>
                <a class="menu-whatsapp" href="https://wa.me/<?= e(WHATSAPP_NUMBER) ?>" target="_blank" rel="noopener">
                    <i class="bi bi-whatsapp"></i> Escríbenos por WhatsApp
                </a>
                <a class="menu-admin" href="index.php?route=login">
                    <i class="bi bi-box-arrow-in-right"></i> Acceso administrativo
                </a>
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="cart">
        <div class="offcanvas-header">
            <h2 class="h5 mb-0">Tu carrito</h2>
            <button class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar carrito"></button>
        </div>
        <div class="offcanvas-body">
            <div id="cart-items"></div>
            <div class="border-top pt-3 mt-3">
                <div class="d-flex justify-content-between fw-bold mb-3">
                    <span>Total estimado</span>
                    <span id="cart-total">L 0.00</span>
                </div>
                <button id="checkout-button" class="btn btn-success w-100" disabled
                        data-bs-toggle="modal" data-bs-target="#checkout">
                    <i class="bi bi-whatsapp me-1"></i>Solicitar por WhatsApp
                </button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="checkout" tabindex="-1">
        <div class="modal-dialog">
            <form id="checkout-form" class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5">Datos para tu pedido</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary">
                        No necesitas crear una cuenta. Después de guardar el pedido se abrirá WhatsApp
                        para confirmar disponibilidad y pago.
                    </p>
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="text" name="nombre" class="form-control mb-3"
                           placeholder="Nombre completo *" required>
                    <input type="tel" name="telefono" class="form-control mb-3"
                           placeholder="Teléfono *" required>
                    <input type="text" name="direccion" class="form-control mb-3"
                           placeholder="Dirección de entrega *" required>
                    <input type="text" name="ciudad" class="form-control mb-3" placeholder="Ciudad">
                    <textarea name="observaciones" class="form-control" rows="3"
                              placeholder="Observaciones"></textarea>
                    <div id="checkout-message" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success w-100">Guardar pedido y abrir WhatsApp</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3 cart-toast-container">
        <div id="cart-toast" class="toast cart-toast" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex align-items-center gap-3 p-3">
                <span class="cart-toast-icon"><i class="bi bi-check-lg"></i></span>
                <div class="flex-grow-1">
                    <strong id="cart-toast-title">Agregado al carrito</strong>
                    <span id="cart-toast-product"></span>
                </div>
                <button class="btn btn-sm btn-outline-light" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#cart">
                    Ver carrito
                </button>
            </div>
        </div>
    </div>

    <script>window.APP = { csrf: '<?= e(csrf_token()) ?>' };</script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/store.js?v=6"></script>
</body>
</html>
