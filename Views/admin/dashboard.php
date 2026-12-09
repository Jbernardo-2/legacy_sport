<?php
$productos = $productos ?? [];
$pedidos = $pedidos ?? [];
$inventoryByCategory = [];
foreach ($productos as $producto) {
    $category = trim((string) ($producto['categoria'] ?? '')) ?: 'Sin categoría';
    if (!isset($inventoryByCategory[$category])) {
        $inventoryByCategory[$category] = ['categoria' => $category, 'productos' => 0, 'unidades' => 0];
    }
    $inventoryByCategory[$category]['productos']++;
    $inventoryByCategory[$category]['unidades'] += max(0, (int) ($producto['stock'] ?? 0));
}
$inventoryByCategory = array_values($inventoryByCategory);
usort($inventoryByCategory, static function (array $left, array $right): int {
    return ($right['unidades'] <=> $left['unidades'])
        ?: ($right['productos'] <=> $left['productos'])
        ?: strcasecmp($left['categoria'], $right['categoria']);
});
$totalStockUnits = array_sum(array_column($inventoryByCategory, 'unidades'));
$maxCategoryStock = max(1, max(array_column($inventoryByCategory, 'unidades') ?: [0]));
$cards = [
    ['Productos', count($productos), 'bi-box-seam', 'primary'],
    ['Disponibles', count(array_filter($productos, static fn (array $p): bool => (int) $p['stock'] > 0)), 'bi-check-circle', 'success'],
    ['Pedidos', count($pedidos), 'bi-receipt', 'warning'],
    ['Pendientes', count(array_filter($pedidos, static fn (array $p): bool => !in_array($p['estado'] ?? 'Nuevo', ['Liquidado', 'Cancelado'], true))), 'bi-hourglass-split', 'info'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1>Dashboard</h1><p class="text-secondary mb-0">Resumen de Legacy Sports</p></div>
  <span class="badge text-bg-success py-2 px-3">Sesión segura</span>
</div>
<div class="row g-3 mb-4">
  <?php foreach ($cards as [$label, $value, $icon, $color]): ?>
    <div class="col-sm-6 col-xl-3"><div class="stat-card border-start border-4 border-<?= e($color) ?>">
      <i class="bi <?= e($icon) ?> text-<?= e($color) ?>"></i><div><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div>
    </div></div>
  <?php endforeach; ?>
</div>
<section class="card dashboard-inventory-card mb-4" aria-labelledby="inventory-chart-title">
  <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <span class="dashboard-eyebrow">INVENTARIO</span>
      <h2 class="h5 mb-1" id="inventory-chart-title">Existencias por categoría</h2>
      <p class="text-secondary small mb-0">Unidades disponibles en cada colección, según el inventario actual.</p>
    </div>
    <div class="dashboard-inventory-total">
      <span>Unidades en stock</span>
      <strong><?= e(number_format($totalStockUnits)) ?></strong>
    </div>
  </div>
  <div class="card-body">
    <?php if ($inventoryByCategory): ?>
      <div class="inventory-chart-list">
        <?php foreach ($inventoryByCategory as $category): ?>
          <?php
          $units = $category['unidades'];
          $percentage = $units > 0 ? max(4, round($units / $maxCategoryStock * 100, 1)) : 0;
          ?>
          <div class="inventory-chart-row">
            <div class="inventory-chart-label">
              <strong><?= e($category['categoria']) ?></strong>
              <span><?= e(number_format($units)) ?> unidades <span aria-hidden="true">·</span> <?= e(number_format($category['productos'])) ?> productos</span>
            </div>
            <div class="inventory-chart-track" role="progressbar"
                 aria-label="Unidades en stock de <?= e($category['categoria']) ?>"
                 aria-valuemin="0" aria-valuemax="<?= e($maxCategoryStock) ?>" aria-valuenow="<?= e($units) ?>">
              <span class="inventory-chart-fill" style="width: <?= e(number_format($percentage, 1, '.', '')) ?>%"></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-secondary mb-0 py-3">Aún no hay productos para mostrar en el gráfico.</p>
    <?php endif; ?>
  </div>
</section>
<div class="card"><div class="card-header bg-white"><h2 class="h5 mb-0">Últimos pedidos</h2></div>
  <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Pedido</th><th>Cliente</th><th>Total</th><th>Abonado</th><th>Saldo pendiente</th><th>Estado</th></tr></thead>
  <tbody>
  <?php foreach (array_slice($pedidos, 0, 5) as $pedido): ?>
    <tr><td><?= e($pedido['folio'] ?? $pedido['id'] ?? '') ?></td><td><?= e($pedido['nombre_cliente'] ?? $pedido['cliente']['nombre'] ?? '') ?></td><td><?= money($pedido['total'] ?? 0) ?></td><td><?= money($pedido['anticipo_recibido'] ?? 0) ?></td><td><?= money($pedido['saldo_pendiente'] ?? $pedido['total'] ?? 0) ?></td><td><span class="badge text-bg-light"><?= e($pedido['estado'] ?? 'Nuevo') ?></span></td></tr>
  <?php endforeach; ?>
  <?php if (!$pedidos): ?><tr><td colspan="6" class="text-center text-secondary py-4">Aún no hay pedidos.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
