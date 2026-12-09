<?php
$productos = $productos ?? [];
$categorias = $categorias ?? [];
$disenos = $disenos ?? [];
$disenosDestacados = $disenosDestacados ?? [];
$categoriaSeleccionada = $categoriaSeleccionada ?? null;
$iconForCategory = static function (string $category): string {
    $category = mb_strtolower($category);
    if (str_contains($category, 'nba') || str_contains($category, 'baloncesto')) return 'bi-dribbble';
    if (str_contains($category, 'fórmula') || str_contains($category, 'formula')) return 'bi-car-front-fill';
    if (str_contains($category, 'mlb') || str_contains($category, 'béisbol') || str_contains($category, 'beisbol')) return 'bi-circle-half';
    return 'bi-trophy';
};
$productosPorNombre = [];
foreach ($productos as $producto) {
    if ($producto['categoria'] === 'Fútbol') {
        $productosPorNombre[$producto['nombre']] = $producto;
    }
}
$categoriaValida = $categoriaSeleccionada === null
    || in_array($categoriaSeleccionada, array_column($categorias, 'nombre'), true);
?>
<main>
    <?php if ($categoriaSeleccionada === null): ?>
        <section class="campaign-hero" aria-label="Explorar categorías" aria-roledescription="carrusel">
            <div class="campaign-slides" aria-live="polite">
                <?php foreach ($categorias as $index => $categoria): ?>
                    <?php
                    $esFutbol = $categoria['nombre'] === 'Fútbol';
                    $esFormula1 = $categoria['nombre'] === 'Fórmula 1';
                    $disenoDestacado = $disenosDestacados[$categoria['nombre']] ?? null;
                    $tema = match ($categoria['nombre']) {
                        'NBA' => 'basketball',
                        'Fórmula 1' => 'racing',
                        'MLB' => 'baseball',
                        default => 'football',
                    };
                    ?>
                    <article class="campaign-slide campaign-slide--<?= e($tema) ?><?= $index === 0 ? ' is-active' : '' ?>"
                             data-slide="<?= (int) $index ?>"
                             aria-label="<?= (int) ($index + 1) ?> de <?= count($categorias) ?>"
                             aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>"<?= $index === 0 ? '' : ' inert' ?>>
                        <div class="campaign-copy">
                            <span class="campaign-eyebrow"><i class="bi <?= e($iconForCategory($categoria['nombre'])) ?>"></i> LEGACY SPORTS · <?= e(mb_strtoupper($categoria['nombre'])) ?></span>
                            <h1><?= $esFutbol ? 'ELIGE TU<br><span>CAMISETA.</span>' : 'VIVE TU<br><span>' . e(mb_strtoupper($categoria['nombre'])) . '.</span>' ?></h1>
                            <p>Explora la colección de <?= e($categoria['nombre']) ?> y encuentra tu próximo diseño favorito.</p>
                            <a class="campaign-cta" href="index.php?categoria=<?= e(rawurlencode($categoria['nombre'])) ?>">
                                Explorar categoría <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                        <div class="campaign-art" aria-hidden="true">
                            <?php if ($esFutbol && isset($disenos[0])): ?>
                                <div class="campaign-pair">
                                    <figure>
                                        <img src="<?= e($disenos[0]['imagen_principal']) ?>" alt="">
                                        <figcaption><?= e($disenos[0]['lado_principal']) ?></figcaption>
                                    </figure>
                                    <?php if ($disenos[0]['imagen_frente'] !== null && $disenos[0]['imagen_reverso'] !== null): ?>
                                        <figure>
                                            <img src="<?= e($disenos[0]['imagen_reverso']) ?>" alt="">
                                            <figcaption>DORSO</figcaption>
                                        </figure>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ($disenoDestacado !== null
                                && !$esFormula1
                                && $disenoDestacado['imagen_frente'] !== null
                                && $disenoDestacado['imagen_reverso'] !== null): ?>
                                <div class="campaign-pair">
                                    <figure>
                                        <img src="<?= e($disenoDestacado['imagen_frente']) ?>" alt="">
                                        <figcaption>FRENTE</figcaption>
                                    </figure>
                                    <figure>
                                        <img src="<?= e($disenoDestacado['imagen_reverso']) ?>" alt="">
                                        <figcaption>DORSO</figcaption>
                                    </figure>
                                </div>
                            <?php elseif ($disenoDestacado !== null && $disenoDestacado['imagen_principal'] !== null): ?>
                                <div class="campaign-pair campaign-pair--single<?= $esFormula1 ? ' campaign-pair--composite' : '' ?>">
                                    <figure>
                                        <img src="<?= e($disenoDestacado['imagen_principal']) ?>" alt="">
                                        <figcaption><?= $esFormula1 ? 'VISTAS FRONTAL Y DORSAL' : e($disenoDestacado['lado_principal']) ?></figcaption>
                                    </figure>
                                </div>
                            <?php else: ?>
                                <div class="campaign-category-art">
                                    <span class="campaign-category-icon">
                                        <i class="bi <?= e($iconForCategory($categoria['nombre'])) ?>"></i>
                                    </span>
                                    <strong><?= e($categoria['nombre']) ?></strong>
                                    <small>Descubre la categoría</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="campaign-pagination" role="group" aria-label="Seleccionar categoría destacada">
                <?php foreach ($categorias as $index => $categoria): ?>
                    <button type="button" class="campaign-indicator<?= $index === 0 ? ' is-active' : '' ?>"
                            aria-label="Ir a <?= e($categoria['nombre']) ?>"
                            <?= $index === 0 ? 'aria-current="true"' : '' ?>
                            data-slide-to="<?= (int) $index ?>"></button>
                <?php endforeach; ?>
            </div>
            <button class="campaign-pause" type="button" aria-label="Pausar carrusel"
                    aria-pressed="false" data-carousel-toggle>
                <i class="bi bi-pause-fill"></i>
            </button>
        </section>

        <section class="category-section page-section" id="categorias">
            <div class="section-heading">
                <div>
                    <span class="section-eyebrow">COMPRA POR CATEGORÍA</span>
                    <h2>ENCUENTRA TU PASIÓN</h2>
                </div>
            </div>
            <div class="category-track">
                <?php foreach ($categorias as $categoria): ?>
                    <a class="category-card"
                       href="index.php?categoria=<?= e(rawurlencode($categoria['nombre'])) ?>"
                       data-name="<?= e(mb_strtolower($categoria['nombre'])) ?>">
                        <span class="category-icon"><i class="bi <?= e($iconForCategory($categoria['nombre'])) ?>"></i></span>
                        <span class="category-card-copy">
                            <strong><?= e($categoria['nombre']) ?></strong>
                            <small>Explorar colección <i class="bi bi-arrow-up-right"></i></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div id="empty-products" class="empty-products d-none">
                <i class="bi bi-search"></i>
                <p>No encontramos categorías con ese nombre.</p>
                <button type="button" class="clear-filters">Ver todas las categorías</button>
            </div>
        </section>
    <?php elseif (!$categoriaValida): ?>
        <section class="category-coming-soon page-section">
            <span class="category-coming-icon"><i class="bi bi-search"></i></span>
            <span class="section-eyebrow">CATEGORÍA NO ENCONTRADA</span>
            <h1>No encontramos esa colección</h1>
            <a class="campaign-cta" href="index.php#categorias">Volver a categorías</a>
        </section>
    <?php else: ?>
        <section class="category-page-header page-section">
            <a class="category-back-link" href="index.php#categorias">
                <i class="bi bi-arrow-left"></i> Todas las categorías
            </a>
            <span class="section-eyebrow">LEGACY SPORTS · COLECCIÓN</span>
            <h1><i class="bi <?= e($iconForCategory($categoriaSeleccionada)) ?>"></i> <?= e($categoriaSeleccionada) ?></h1>
            <p>Explora los diseños y selecciona la versión disponible que prefieres.</p>
        </section>

            <section class="shirt-gallery page-section" id="shirt-gallery">
                <div class="section-heading">
                    <div>
                        <span class="section-eyebrow">COLECCIÓN <?= e(mb_strtoupper($categoriaSeleccionada)) ?></span>
                        <h2>ELIGE TU CAMISETA</h2>
                    </div>
                    <span class="gallery-count"><?= count($disenos) ?> diseños</span>
                </div>
                <div class="shirt-gallery-grid">
                    <?php foreach ($disenos as $camiseta): ?>
                        <?php
                        $productosRelacionados = [];
                        $searchParts = [$camiseta['nombre'], $camiseta['edicion']];
                        foreach ($productos as $productoCamisa) {
                            if ((int) ($productoCamisa['diseno_id'] ?? 0) === (int) $camiseta['id']) {
                                $searchParts[] = $productoCamisa['nombre'] . ' ' . $productoCamisa['version'];
                                $productosRelacionados[] = $productoCamisa;
                            }
                        }
                        $versionOrder = ['Player' => 0, 'Fan' => 1];
                        usort($productosRelacionados, static function (array $left, array $right) use ($versionOrder): int {
                            return ($versionOrder[$left['version']] ?? 2) <=> ($versionOrder[$right['version']] ?? 2)
                                ?: strcmp($left['version'], $right['version']);
                        });
                        ?>
                        <?php if ($camiseta['imagen_principal'] === null) continue; ?>
                        <article class="shirt-card"
                                 data-name="<?= e(mb_strtolower(implode(' ', $searchParts))) ?>"
                                 data-category="<?= e($categoriaSeleccionada) ?>">
                            <?php if ($productosRelacionados !== []): ?>
                            <button class="shirt-select" type="button"
                                    aria-label="Ver opciones para <?= e($camiseta['nombre']) ?>"
                                    data-shirt-name="<?= e($camiseta['nombre']) ?>"
                                    data-shirt-edition="<?= e($camiseta['edicion']) ?>"
                                    data-primary-url="<?= e($camiseta['imagen_principal']) ?>"
                                    data-primary-side="<?= e($camiseta['lado_principal']) ?>"
                                    <?php if ($camiseta['imagen_frente'] !== null): ?>
                                        data-front-url="<?= e($camiseta['imagen_frente']) ?>"
                                    <?php endif; ?>
                                    <?php if ($camiseta['imagen_reverso'] !== null): ?>
                                        data-back-url="<?= e($camiseta['imagen_reverso']) ?>"
                                    <?php endif; ?>
                                    data-products="<?= e(json_encode($productosRelacionados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
                            <?php else: ?>
                            <div class="shirt-select shirt-select--unavailable" aria-label="<?= e($camiseta['nombre']) ?>: producto en preparación">
                            <?php endif; ?>
                                <span class="shirt-photo">
                                    <img class="shirt-image"
                                         src="<?= e($camiseta['imagen_principal']) ?>"
                                         alt="<?= e($camiseta['nombre']) ?>"
                                         loading="lazy" decoding="async">
                                    <span class="shirt-select-label">
                                        <?= $productosRelacionados !== [] ? 'Ver opciones' : 'Próximamente' ?>
                                        <?php if ($productosRelacionados !== []): ?><i class="bi bi-arrow-up-right"></i><?php endif; ?>
                                    </span>
                                </span>
                                <span class="shirt-card-copy">
                                    <strong><?= e($camiseta['nombre']) ?></strong>
                                    <span><?= e($camiseta['edicion']) ?></span>
                                </span>
                            <?php if ($productosRelacionados !== []): ?>
                            </button>
                            <?php else: ?>
                            </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div id="empty-products" class="empty-products d-none">
                    <i class="bi bi-search"></i>
                    <p>No encontramos camisetas con esa búsqueda.</p>
                    <button type="button" class="clear-filters">Ver todas las camisetas</button>
                </div>
            </section>

            <div class="modal fade" id="shirt-detail-modal" data-category="<?= e($categoriaSeleccionada) ?>" tabindex="-1"
                 aria-labelledby="shirt-detail-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content shirt-detail-modal">
                        <div class="modal-header">
                            <div>
                                <span class="section-eyebrow">TU SELECCIÓN</span>
                                <h2 class="modal-title" id="shirt-detail-title"></h2>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <div class="shirt-detail-layout">
                                <div class="shirt-detail-photo">
                                    <img id="shirt-detail-image" src="" alt="">
                                    <span id="shirt-detail-side-label">FRENTE</span>
                                    <div class="shirt-detail-composite-labels" aria-hidden="true">
                                        <span>DORSO</span>
                                        <span>FRENTE</span>
                                    </div>
                                    <button id="shirt-detail-side-toggle" class="shirt-detail-side-toggle d-none"
                                            type="button" aria-label="Mostrar el dorso">
                                        <i class="bi bi-arrow-left-right"></i> Ver dorso
                                    </button>
                                </div>
                                <div class="shirt-detail-options">
                                    <p class="shirt-detail-edition" id="shirt-detail-edition"></p>
                                    <label for="shirt-detail-version">Selecciona la versión</label>
                                    <select id="shirt-detail-version" class="form-select"></select>
                                    <label for="shirt-detail-size">Selecciona la talla</label>
                                    <select id="shirt-detail-size" class="form-select"></select>
                                    <p class="shirt-player-size-note d-none" id="shirt-player-size-note">
                                        En versión Player se recomienda pedir una talla más de la que usas normalmente.
                                    </p>
                                    <div class="shirt-detail-price">
                                        <span>Precio</span>
                                        <strong id="shirt-detail-price" aria-live="polite"></strong>
                                    </div>
                                    <p class="shirt-detail-stock" id="shirt-detail-stock"></p>
                                    <div class="shirt-personalization">
                                        <div class="form-check" id="shirt-personalize-option">
                                            <input class="form-check-input" type="checkbox" id="shirt-personalize-toggle">
                                            <label class="form-check-label" for="shirt-personalize-toggle">Personalizar dorsal</label>
                                        </div>
                                        <div class="shirt-personalization-fields d-none" id="shirt-personalization-fields">
                                            <label for="shirt-dorsal-name">Nombre del dorsal</label>
                                            <input class="form-control" id="shirt-dorsal-name" type="text"
                                                   maxlength="50" autocomplete="off" disabled>
                                            <label for="shirt-dorsal-number">Número del dorsal</label>
                                            <input class="form-control" id="shirt-dorsal-number" type="text"
                                                   inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3"
                                                   autocomplete="off" disabled>
                                        </div>
                                        <div id="shirt-patch-options">
                                            <label for="shirt-patches">Parches</label>
                                            <select class="form-select" id="shirt-patches">
                                                <option value="0">Sin parches</option>
                                                <option value="1">Con parches</option>
                                            </select>
                                            <div class="shirt-patch-fields d-none" id="shirt-patch-fields">
                                                <label for="shirt-patch-details">¿Qué parches quieres? *</label>
                                                <input class="form-control" id="shirt-patch-details" type="text"
                                                       maxlength="180" autocomplete="off"
                                                       placeholder="Ej: Champions League y Bundesliga" disabled>
                                            </div>
                                        </div>
                                    </div>
                                    <button id="shirt-detail-add" class="add-to-cart shirt-detail-add"
                                            type="button" disabled>
                                        <i class="bi bi-bag-plus"></i> Agregar al carrito
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
    <?php endif; ?>
</main>
