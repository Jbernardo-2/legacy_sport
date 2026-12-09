<?php
$productos = $productos ?? [];
$catalogData = $catalogData ?? ['categorias' => [], 'marcas' => [], 'versiones' => [], 'tallas' => [], 'disenos' => []];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1>Productos e inventario</h1>
        <p class="text-secondary mb-0">Administra marcas, versiones, tallas y existencias.</p>
    </div>
    <button class="btn btn-dark" id="new-product"><i class="bi bi-plus-lg me-1"></i>Nuevo producto</button>
</div>
<div class="card">
    <div class="card-body">
        <div class="row g-2 mb-3">
            <div class="col-md-6"><input id="admin-product-search" class="form-control" placeholder="Filtrar por nombre, marca o categoría"></div>
            <div class="col-md-3">
                <select id="admin-stock-filter" class="form-select">
                    <option value="">Todo el inventario</option>
                    <option value="available">Disponible</option>
                    <option value="low">Stock bajo</option>
                    <option value="empty">Agotado</option>
                </select>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle" id="admin-products-table">
                <thead><tr><th>Producto</th><th>Marca / versión</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($productos as $product): ?>
                    <?php
                    $sizeStocks = [];
                    foreach (explode('|', (string) ($product['tallas_stock'] ?? '')) as $sizeStock) {
                        $parts = explode(':', $sizeStock, 3);
                        if (count($parts) === 3) {
                            $sizeStocks[] = $parts[1] . ': ' . $parts[2];
                        }
                    }
                    ?>
                    <tr data-search="<?= e(mb_strtolower($product['nombre'] . ' ' . $product['marca'] . ' ' . $product['categoria'])) ?>"
                        data-stock="<?= e($product['stock']) ?>">
                        <td>
                            <?php if (!empty($product['imagen_frente'])): ?>
                                <img src="<?= e($product['imagen_frente']) ?>" alt="" width="44" height="44" class="rounded object-fit-cover me-2">
                            <?php endif; ?>
                            <strong><?= e($product['nombre']) ?></strong><br>
                            <small class="text-secondary"><?= e($product['publico']) ?> · <?= e($product['tallas'] ?? 'Sin tallas') ?></small>
                        </td>
                        <td><?= e($product['marca']) ?><br><small><?= e($product['version']) ?></small></td>
                        <td><?= e($product['categoria']) ?></td>
                        <td><?= money($product['precio']) ?></td>
                        <td>
                            <span class="badge <?= (int) $product['stock'] === 0 ? 'text-bg-danger' : ((int) $product['stock'] < 5 ? 'text-bg-warning' : 'text-bg-success') ?>">
                                <?= e($product['stock']) ?>
                            </span>
                            <?php if ($sizeStocks !== []): ?>
                                <br><small class="text-secondary"><?= e(implode(' · ', $sizeStocks)) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($product['estado']) ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-secondary edit-product" data-product="<?= e(json_encode($product)) ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger delete-product" data-id="<?= e($product['id']) ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="product-modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="product-form" enctype="multipart/form-data">
                <div class="modal-header">
                    <h2 class="modal-title h5">Producto</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nombre *</label>
                            <input name="nombre" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Precio *</label>
                            <input name="precio" type="number" step="0.01" min="0.01" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Categoría</label>
                            <select name="categoria" class="form-select">
                                <?php foreach ($catalogData['categorias'] as $item): ?><option value="<?= e($item['nombre']) ?>" data-category-id="<?= (int) $item['id'] ?>"><?= e($item['nombre']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Marca</label>
                            <select name="marca" class="form-select">
                                <?php foreach ($catalogData['marcas'] as $item): ?><option><?= e($item['nombre']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Versión</label>
                            <select name="version" class="form-select">
                                <?php foreach ($catalogData['versiones'] as $item): ?><option><?= e($item['nombre']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Público</label>
                            <select name="publico" class="form-select">
                                <option>Hombre</option><option>Mujer</option><option>Niños</option><option>General</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="product-stock-total">Stock total</label>
                            <input id="product-stock-total" name="stock" type="number" min="0" class="form-control" required>
                            <small id="product-stock-help" class="form-text">Para productos sin tallas se controla una sola existencia total.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Estado</label>
                            <select name="estado" class="form-select"><option>Activo</option><option>Inactivo</option></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Diseño del catálogo</label>
                            <select name="diseno_id" id="product-design" class="form-select">
                                <option value="">Crear diseño con las imágenes nuevas</option>
                                <?php foreach ($catalogData['disenos'] as $design): ?>
                                    <option value="<?= (int) $design['id'] ?>" data-category-id="<?= (int) $design['categoria_id'] ?>"
                                            data-front="<?= e($design['imagen_frente'] ?? '') ?>"
                                            data-back="<?= e($design['imagen_reverso'] ?? '') ?>">
                                        <?= e($design['categoria'] . ' · ' . $design['nombre'] . ' · ' . $design['edicion']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text">También puedes asociar este producto a un diseño ya cargado en su categoría.</small>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label" for="product-image-front">Imagen frontal</label>
                                    <input id="product-image-front" name="imagen_frente" type="file" accept="image/jpeg,image/png,image/webp" class="form-control">
                                </div>
                                <div class="col-6">
                                    <label class="form-label" for="product-image-back">Imagen dorsal</label>
                                    <input id="product-image-back" name="imagen_reverso" type="file" accept="image/jpeg,image/png,image/webp" class="form-control">
                                </div>
                                <div class="col-12"><small class="form-text">JPG, PNG o WebP; máximo 5 MB por imagen. Si eliges un diseño existente, las fotos cargadas reemplazan solo esa vista.</small></div>
                            </div>
                        </div>
                        <div class="col-12" id="product-image-preview" aria-live="polite"></div>
                        <div class="col-12">
                            <label class="form-label">Tallas disponibles y stock por talla</label>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($catalogData['tallas'] as $size): ?>
                                    <div class="size-stock-option" data-size-name="<?= e($size['nombre']) ?>">
                                        <label class="form-check-label">
                                            <input class="form-check-input size-stock-toggle" type="checkbox"
                                                   name="tallas[]" value="<?= e($size['nombre']) ?>"
                                                   data-size-id="<?= (int) $size['id'] ?>">
                                            <?= e($size['nombre']) ?>
                                        </label>
                                        <input class="form-control form-control-sm size-stock-input" type="number" min="0" value="0"
                                               name="stock_por_talla[<?= (int) $size['id'] ?>]"
                                               aria-label="Existencias talla <?= e($size['nombre']) ?>" disabled>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="form-text">Al seleccionar tallas, el stock total se calcula automáticamente con la suma de sus existencias.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Descripción</label>
                            <textarea name="descripcion" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div id="product-message" class="mt-3"></div>
                </div>
                <div class="modal-footer"><button class="btn btn-dark">Guardar producto</button></div>
            </form>
        </div>
    </div>
</div>
