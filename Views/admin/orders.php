<?php
$pedidos = $pedidos ?? [];
$estados = $estados ?? Pedido::ESTADOS;
$productosCatalogo = $productosCatalogo ?? [];
$metodosPago = Pedido::METODOS_PAGO;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h1>Pedidos</h1>
        <p class="text-secondary mb-0">
            Registra pedidos de la tienda o ventas solicitadas directamente. Usa «Abonar» para registrar cada pago.
        </p>
    </div>
    <button class="btn btn-dark ms-auto text-nowrap" id="new-order" type="button">
        <i class="bi bi-plus-lg me-1"></i>Registrar pedido
    </button>
</div>
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Pedido</th><th>Cliente</th><th>Productos</th><th>Total</th>
                        <th>Total abonado</th><th>Abonos y método</th><th>Saldo pendiente</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pedidos as $order): ?>
                    <?php
                    $folio = $order['folio'] ?? $order['id'] ?? '';
                    $total = (float) ($order['total'] ?? 0);
                    $abonado = (float) ($order['anticipo_recibido'] ?? 0);
                    $saldo = max(0, (float) ($order['saldo_pendiente'] ?? ($total - $abonado)));
                    $estado = $order['estado'] ?? 'Nuevo';
                    ?>
                    <tr>
                        <td>
                            <strong>Pedido #<?= e($order['id']) ?></strong><br>
                            <small class="text-secondary">Ref. interna: <?= e($folio) ?></small><br>
                            <small><?= e($order['telefono'] ?? $order['cliente']['telefono'] ?? '') ?></small>
                        </td>
                        <td>
                            <?= e($order['nombre_cliente'] ?? $order['cliente']['nombre'] ?? '') ?><br>
                            <small class="text-secondary"><?= e($order['direccion'] ?? $order['cliente']['direccion'] ?? '') ?></small>
                        </td>
                        <td>
                            <?php foreach (($order['items'] ?? []) as $item): ?>
                                <div>
                                    <?= e($item['producto_nombre'] ?? $item['nombre'] ?? '') ?> x<?= e($item['cantidad'] ?? 0) ?>
                                    <small>(Talla <?= e($item['talla_nombre'] ?? $item['talla'] ?? 'No indicada') ?>)</small>
                                    <?php if (!empty($item['nombre_dorsal'])): ?>
                                        <br><small class="text-secondary">Dorsal: <?= e($item['nombre_dorsal']) ?> #<?= e($item['numero_dorsal']) ?></small>
                                    <?php endif; ?>
                                    <br><small class="text-secondary"><?= !empty($item['parches']) ? 'Con parches: ' . e($item['detalle_parches'] ?? '') : 'Sin parches' ?></small>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td>
                            <?= money($total) ?><br>
                            <small class="text-secondary">Anticipo sugerido: <?= money($order['anticipo_requerido'] ?? 0) ?></small>
                        </td>
                        <td><?= money($abonado) ?></td>
                        <td>
                            <?php if (!empty($order['abonos'])): ?>
                                <?php foreach ($order['abonos'] as $payment): ?>
                                    <div>
                                        <strong><?= money($payment['monto']) ?></strong>
                                        <small><?= e($payment['metodo_pago']) ?></small>
                                        <br><small class="text-secondary"><?= e($payment['created_at'] ?? '') ?></small>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-secondary">Sin abonos</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= money($saldo) ?></strong></td>
                        <td><span class="badge text-bg-light border"><?= e($estado) ?></span></td>
                        <td><?= e($order['created_at'] ?? $order['creado_en'] ?? '') ?></td>
                        <td class="text-nowrap">
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-success register-order-payment"
                                        type="button"
                                        data-order="<?= e(json_encode($order, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>"
                                        aria-label="Registrar abono para <?= e($folio) ?>"
                                        <?= $saldo <= 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-cash-coin"></i> Abonar
                                </button>
                                <?php if ($saldo <= 0 && !in_array($estado, ['Entregado', 'Cancelado'], true)): ?>
                                    <button class="btn btn-sm btn-outline-primary mark-order-delivered"
                                            type="button"
                                            data-id="<?= e($folio) ?>"
                                            aria-label="Marcar como entregado el pedido <?= e($folio) ?>">
                                        <i class="bi bi-check2-circle"></i> Entregado
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-dark edit-order"
                                        type="button"
                                        data-order="<?= e(json_encode($order, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>"
                                        aria-label="Editar pedido <?= e($folio) ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger delete-order"
                                        type="button" data-id="<?= e($folio) ?>"
                                        aria-label="Eliminar pedido <?= e($folio) ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$pedidos): ?>
                    <tr><td colspan="10" class="text-center py-5 text-secondary">No hay pedidos registrados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="modal fade" id="order-payment-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form id="order-payment-form">
                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title h5 mb-1">Registrar abono</h2>
                                <small class="text-secondary" id="order-payment-folio"></small>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id">
                            <p class="mb-3">Cliente: <strong id="order-payment-customer"></strong></p>
                            <div class="row g-2 mb-4 text-center">
                                <div class="col-4">
                                    <div class="bg-light rounded p-2">
                                        <small class="d-block text-secondary">Total</small>
                                        <strong id="order-payment-total"></strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-light rounded p-2">
                                        <small class="d-block text-secondary">Abonado</small>
                                        <strong id="order-payment-paid"></strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-light rounded p-2">
                                        <small class="d-block text-secondary">Pendiente</small>
                                        <strong id="order-payment-balance"></strong>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="order-payment-amount">Monto recibido (L) *</label>
                                <input class="form-control" id="order-payment-amount" name="monto"
                                       type="number" min="0.01" step="0.01" required>
                                <div class="form-text">No puede ser mayor que el saldo pendiente.</div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="order-payment-method">Método de pago *</label>
                                <select class="form-select" id="order-payment-method" name="metodo_pago" required>
                                    <option value="">Selecciona el método</option>
                                    <?php foreach ($metodosPago as $method): ?>
                                        <option value="<?= e($method) ?>"><?= e($method) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <h3 class="h6">Abonos anteriores</h3>
                            <div id="order-payment-history" class="vstack gap-2"></div>
                            <div id="order-payment-message" class="mt-3" aria-live="polite"></div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                            <button class="btn btn-success" id="save-order-payment" type="submit">Guardar abono</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="order-edit-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <form id="order-edit-form" class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title h5"><span id="order-edit-title">Editar pedido</span> <span id="order-edit-folio"></span></h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id">
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label" for="order-customer-name">Nombre *</label>
                                    <input class="form-control" id="order-customer-name" name="nombre" maxlength="150" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="order-customer-phone">Teléfono *</label>
                                    <input class="form-control" id="order-customer-phone" name="telefono" maxlength="30" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="order-customer-city">Ciudad</label>
                                    <input class="form-control" id="order-customer-city" name="ciudad" maxlength="100">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="order-customer-address">Dirección *</label>
                                    <input class="form-control" id="order-customer-address" name="direccion" maxlength="255" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="order-customer-notes">Observaciones</label>
                                    <textarea class="form-control" id="order-customer-notes" name="observaciones" rows="2" maxlength="5000"></textarea>
                                </div>
                                <div class="col-md-6 order-status-field">
                                    <label class="form-label" for="order-status">Estado del pedido</label>
                                    <select class="form-select" id="order-status" name="estado">
                                        <?php foreach ($estados as $status): ?>
                                            <option value="<?= e($status) ?>"><?= e($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h3 class="h6 mb-0">Camisetas del pedido</h3>
                                <button class="btn btn-sm btn-outline-dark" id="add-order-line" type="button">
                                    <i class="bi bi-plus-lg me-1"></i>Agregar camiseta
                                </button>
                            </div>
                            <div id="order-locked-lines" class="alert alert-warning d-none py-2"></div>
                            <div id="order-edit-lines" class="vstack gap-3"></div>
                            <div class="d-flex justify-content-end mt-3">
                                <strong>Total estimado: <span id="order-edit-total">L 0.00</span></strong>
                            </div>

                            <p class="form-text mb-0 mt-3" id="order-edit-help">Los precios de líneas existentes se conservan; los productos nuevos usan el precio vigente. Los abonos se registran desde el botón «Abonar» del pedido.</p>
                            <div id="order-edit-message" class="mt-3" aria-live="polite"></div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                            <button class="btn btn-dark" id="save-order-edit" type="submit">Guardar cambios</button>
                        </div>
                </form>
            </div>
        </div>
        <script type="application/json" id="order-product-catalog"><?= json_encode($productosCatalogo, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    </div>
</div>
