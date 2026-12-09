<?php
declare(strict_types=1);

final class Pedido
{
    private PDO $db;
    public const ESTADOS = ['Nuevo', 'Contactado', 'Pendiente de anticipo (50%)', 'Anticipo recibido', 'En preparación', 'Enviado', 'Entregado - saldo pendiente', 'Liquidado', 'Entregado', 'Cancelado'];
    public const METODOS_PAGO = ['Transferencia', 'Efectivo', 'Otro'];
    public function __construct() { $this->db = Database::connection(); }
    public function all(): array
    {
        $orders = $this->db->query('SELECT * FROM pedidos ORDER BY id DESC')->fetchAll();
        $items = $this->db->query('SELECT * FROM pedido_detalles ORDER BY id')->fetchAll();
        $payments = $this->db->query('SELECT * FROM pedido_abonos ORDER BY created_at,id')->fetchAll();
        foreach ($orders as &$order) {
            $order['items'] = array_values(array_filter($items, static fn (array $item): bool => (int) $item['pedido_id'] === (int) $order['id']));
            $order['abonos'] = array_values(array_filter($payments, static fn (array $payment): bool => (int) $payment['pedido_id'] === (int) $order['id']));
            $order['cliente'] = ['nombre' => $order['nombre_cliente'], 'telefono' => $order['telefono'], 'direccion' => $order['direccion'], 'ciudad' => $order['ciudad'], 'observaciones' => $order['observaciones']];
        }
        return $orders;
    }
    public function create(array $customer, array $items): array
    {
        $this->db->beginTransaction();
        try {
            $resolvedItems = [];
            $total = 0.0;
            $productQuery = $this->db->prepare(
                'SELECT p.nombre,p.precio,p.stock,p.estado,p.diseno_id,v.nombre AS version
                 FROM productos p
                 INNER JOIN versiones v ON v.id=p.version_id
                 WHERE p.id=? FOR UPDATE'
            );
            $sizeQuery = $this->db->prepare(
                'SELECT t.id,t.nombre,pt.stock
                 FROM producto_tallas pt
                 INNER JOIN tallas t ON t.id=pt.talla_id
                 WHERE pt.producto_id=? AND t.id=? FOR UPDATE'
            );
            $hasSizesQuery = $this->db->prepare('SELECT COUNT(*) FROM producto_tallas WHERE producto_id=?');
            foreach ($items as $item) {
                $quantity = (int) ($item['cantidad'] ?? 0);
                $productQuery->execute([(int) ($item['id'] ?? 0)]);
                $product = $productQuery->fetch();
                if (!$product || $product['estado'] !== 'Activo' || $quantity < 1) {
                    throw new RuntimeException('Uno de los productos ya no está disponible. Actualiza el carrito e inténtalo de nuevo.');
                }

                $size = null;
                if (!empty($item['talla_id'])) {
                    $sizeQuery->execute([(int) $item['id'], (int) $item['talla_id']]);
                    $size = $sizeQuery->fetch() ?: null;
                    if (!$size || (int) $size['stock'] < $quantity) {
                        throw new RuntimeException('El inventario de la talla seleccionada cambió. Actualiza el carrito e inténtalo de nuevo.');
                    }
                } else {
                    $hasSizesQuery->execute([(int) $item['id']]);
                    if ((int) $hasSizesQuery->fetchColumn() > 0 || $product['diseno_id'] !== null) {
                        throw new RuntimeException('Selecciona una talla para cada camiseta antes de confirmar.');
                    }
                    if ((int) $product['stock'] < $quantity) {
                        throw new RuntimeException('El inventario cambió mientras se registraba el pedido.');
                    }
                }

                $resolvedItem = $item;
                $resolvedItem['nombre'] = mb_stripos($product['nombre'], $product['version']) === false
                    ? $product['nombre'] . ' · ' . $product['version']
                    : $product['nombre'];
                $resolvedItem['version'] = $product['version'];
                $resolvedItem['precio'] = (float) $product['precio'];
                $resolvedItem['talla_id'] = $size ? (int) $size['id'] : null;
                $resolvedItem['talla'] = $size['nombre'] ?? 'No aplica';
                $total += $resolvedItem['precio'] * $quantity;
                $resolvedItems[] = $resolvedItem;
            }

            $half = round($total / 2, 2);
            $folio = 'LS-' . date('YmdHis') . '-' . random_int(100, 999);
            $insert = $this->db->prepare('INSERT INTO pedidos (folio,nombre_cliente,telefono,direccion,ciudad,observaciones,total,anticipo_requerido,saldo_pendiente,estado) VALUES (?,?,?,?,?,?,?,?,?,"Nuevo")');
            $insert->execute([$folio, $customer['nombre'], $customer['telefono'], $customer['direccion'], $customer['ciudad'], $customer['observaciones'], $total, $half, $total]);
            $orderId = (int) $this->db->lastInsertId();
            $detail = $this->db->prepare(
                'INSERT INTO pedido_detalles
                 (pedido_id,producto_id,talla_id,producto_nombre,talla_nombre,nombre_dorsal,numero_dorsal,parches,detalle_parches,precio,cantidad)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $sizeStock = $this->db->prepare(
                'UPDATE producto_tallas SET stock=stock-?
                 WHERE producto_id=? AND talla_id=? AND stock>=?'
            );
            $productStock = $this->db->prepare(
                'UPDATE productos SET stock=stock-? WHERE id=? AND stock>=?'
            );
            $syncProductStock = $this->db->prepare(
                'UPDATE productos
                 SET stock=(SELECT COALESCE(SUM(stock),0) FROM producto_tallas WHERE producto_id=?)
                 WHERE id=?'
            );
            foreach ($resolvedItems as $item) {
                if ($item['talla_id'] !== null) {
                    $sizeStock->execute([$item['cantidad'], $item['id'], $item['talla_id'], $item['cantidad']]);
                    if ($sizeStock->rowCount() !== 1) {
                        throw new RuntimeException('El inventario de la talla seleccionada cambió mientras se registraba el pedido.');
                    }
                    $syncProductStock->execute([$item['id'], $item['id']]);
                } else {
                    $productStock->execute([$item['cantidad'], $item['id'], $item['cantidad']]);
                    if ($productStock->rowCount() !== 1) {
                        throw new RuntimeException('El inventario cambió mientras se registraba el pedido.');
                    }
                }

                $detail->execute([
                    $orderId,
                    $item['id'],
                    $item['talla_id'],
                    $item['nombre'],
                    $item['talla'],
                    $item['nombre_dorsal'] ?? null,
                    $item['numero_dorsal'] ?? null,
                    !empty($item['parches']) ? 1 : 0,
                    $item['detalle_parches'] ?? null,
                    $item['precio'],
                    $item['cantidad'],
                ]);
            }
            $this->db->commit();
            return ['id' => $folio, 'numero' => $orderId, 'total' => $total, 'anticipo' => $half, 'saldo' => $half, 'cliente' => $customer, 'items' => $resolvedItems, 'estado' => 'Nuevo'];
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function addPayment(string $folio, float $amount, string $method): ?array
    {
        if (!is_finite($amount) || $amount <= 0 || $amount > 99999999.99
            || !in_array($method, self::METODOS_PAGO, true)) {
            throw new InvalidArgumentException('Ingresa un monto válido y selecciona un método de pago.');
        }

        $amountCents = (int) round($amount * 100);
        if ($amountCents < 1) {
            throw new InvalidArgumentException('El abono debe ser de al menos L 0.01.');
        }

        $this->db->beginTransaction();
        try {
            $findOrder = $this->db->prepare(
                'SELECT id,total,anticipo_recibido FROM pedidos WHERE folio=? FOR UPDATE'
            );
            $findOrder->execute([$folio]);
            $order = $findOrder->fetch();
            if (!$order) {
                $this->db->rollBack();
                return null;
            }

            $totalCents = (int) round((float) $order['total'] * 100);
            $paidCents = (int) round((float) $order['anticipo_recibido'] * 100);
            $balanceCents = $totalCents - $paidCents;
            if ($balanceCents <= 0) {
                throw new DomainException('Este pedido ya está pagado por completo.');
            }
            if ($amountCents > $balanceCents) {
                throw new DomainException('El abono no puede superar el saldo pendiente.');
            }

            $insertPayment = $this->db->prepare(
                'INSERT INTO pedido_abonos (pedido_id,monto,metodo_pago) VALUES (?,?,?)'
            );
            $insertPayment->execute([(int) $order['id'], $amountCents / 100, $method]);

            $paidCents += $amountCents;
            $balanceCents -= $amountCents;
            $updateOrder = $this->db->prepare(
                'UPDATE pedidos
                 SET anticipo_recibido=?,saldo_pendiente=?,metodo_pago=?
                 WHERE id=?'
            );
            $updateOrder->execute([
                $paidCents / 100,
                $balanceCents / 100,
                $method,
                (int) $order['id'],
            ]);

            $this->db->commit();
            return [
                'folio' => $folio,
                'total' => $totalCents / 100,
                'abonado' => $paidCents / 100,
                'saldo' => $balanceCents / 100,
                'metodo_pago' => $method,
            ];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function markDelivered(string $folio): ?array
    {
        $this->db->beginTransaction();
        try {
            $findOrder = $this->db->prepare(
                'SELECT id,total,anticipo_recibido,estado FROM pedidos WHERE folio=? FOR UPDATE'
            );
            $findOrder->execute([$folio]);
            $order = $findOrder->fetch();
            if (!$order) {
                $this->db->rollBack();
                return null;
            }

            if ($order['estado'] === 'Cancelado') {
                throw new DomainException('No se puede marcar como entregado un pedido cancelado.');
            }

            $totalCents = (int) round((float) $order['total'] * 100);
            $paidCents = (int) round((float) $order['anticipo_recibido'] * 100);
            if ($totalCents > $paidCents) {
                throw new DomainException('No se puede marcar como entregado mientras exista un saldo pendiente.');
            }

            $updateOrder = $this->db->prepare('UPDATE pedidos SET estado=? WHERE id=?');
            $updateOrder->execute(['Entregado', (int) $order['id']]);
            $this->db->commit();

            return ['folio' => $folio, 'estado' => 'Entregado', 'saldo' => 0.0];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function updateOrder(string $folio, array $customer, array $items, string $status): ?array
    {
        foreach (['nombre', 'telefono', 'direccion'] as $requiredField) {
            if (trim((string) ($customer[$requiredField] ?? '')) === '') {
                throw new InvalidArgumentException('Nombre, teléfono y dirección son obligatorios.');
            }
        }
        if (!in_array($status, self::ESTADOS, true)) {
            throw new InvalidArgumentException('Selecciona un estado válido para el pedido.');
        }

        $this->db->beginTransaction();
        try {
            $findOrder = $this->db->prepare('SELECT * FROM pedidos WHERE folio=? FOR UPDATE');
            $findOrder->execute([$folio]);
            $order = $findOrder->fetch();
            if (!$order) {
                $this->db->rollBack();
                return null;
            }

            $findDetails = $this->db->prepare('SELECT * FROM pedido_detalles WHERE pedido_id=? FOR UPDATE');
            $findDetails->execute([$order['id']]);
            $existingDetails = [];
            foreach ($findDetails->fetchAll() as $detail) {
                $existingDetails[(int) $detail['id']] = $detail;
            }

            $ambiguousStock = [];
            foreach ($existingDetails as $detailId => $detail) {
                if ($detail['producto_id'] === null) {
                    continue;
                }
                if ($this->restoreInventoryForLine($detail) === 'ambiguous') {
                    $ambiguousStock[$detailId] = true;
                }
            }

            $productQuery = $this->db->prepare(
                'SELECT p.id,p.nombre,p.precio,p.stock,p.estado,p.diseno_id,v.nombre AS version
                 FROM productos p
                 INNER JOIN versiones v ON v.id=p.version_id
                 WHERE p.id=? FOR UPDATE'
            );
            $sizeCountQuery = $this->db->prepare('SELECT COUNT(*) FROM producto_tallas WHERE producto_id=?');
            $sizeQuery = $this->db->prepare(
                'SELECT t.id,t.nombre,pt.stock
                 FROM producto_tallas pt
                 INNER JOIN tallas t ON t.id=pt.talla_id
                 WHERE pt.producto_id=? AND t.id=? FOR UPDATE'
            );
            $insertDetail = $this->db->prepare(
                'INSERT INTO pedido_detalles
                 (pedido_id,producto_id,talla_id,producto_nombre,talla_nombre,nombre_dorsal,numero_dorsal,parches,detalle_parches,precio,cantidad)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $updateDetail = $this->db->prepare(
                'UPDATE pedido_detalles
                 SET producto_id=?,talla_id=?,producto_nombre=?,talla_nombre=?,nombre_dorsal=?,numero_dorsal=?,parches=?,detalle_parches=?,precio=?,cantidad=?
                 WHERE id=? AND pedido_id=?'
            );
            $deleteDetail = $this->db->prepare('DELETE FROM pedido_detalles WHERE id=? AND pedido_id=?');
            $seenDetails = [];
            $warningUnits = 0;
            $total = 0.0;
            $lineCount = 0;
            foreach ($items as $item) {
                if (!is_array($item)) {
                    throw new InvalidArgumentException('Hay una camiseta inválida en el pedido.');
                }
                foreach (['detalle_id', 'producto_id', 'talla_id', 'cantidad', 'nombre_dorsal', 'numero_dorsal', 'parches', 'detalle_parches'] as $field) {
                    if (array_key_exists($field, $item) && $item[$field] !== null && !is_scalar($item[$field])) {
                        throw new InvalidArgumentException('Hay una camiseta inválida en el pedido.');
                    }
                }

                $detailId = null;
                $rawDetailId = $item['detalle_id'] ?? '';
                if ($rawDetailId !== '' && $rawDetailId !== null) {
                    $detailId = filter_var($rawDetailId, FILTER_VALIDATE_INT);
                    if ($detailId === false || $detailId < 1
                        || !isset($existingDetails[$detailId])
                        || $existingDetails[$detailId]['producto_id'] === null
                        || isset($seenDetails[$detailId])) {
                        throw new InvalidArgumentException('Una de las líneas del pedido no es válida.');
                    }
                    $seenDetails[$detailId] = true;
                }

                $productId = filter_var($item['producto_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity = filter_var($item['cantidad'] ?? null, FILTER_VALIDATE_INT);
                $rawSizeId = $item['talla_id'] ?? '';
                $sizeId = $rawSizeId === '' || $rawSizeId === null
                    ? null
                    : filter_var($rawSizeId, FILTER_VALIDATE_INT);
                if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1
                    || ($sizeId !== null && ($sizeId === false || $sizeId < 1))) {
                    throw new InvalidArgumentException('Revisa la camiseta, talla y cantidad de cada línea.');
                }

                $shirtName = trim((string) ($item['nombre_dorsal'] ?? ''));
                $shirtNumber = trim((string) ($item['numero_dorsal'] ?? ''));
                if (($shirtName === '') !== ($shirtNumber === '')
                    || mb_strlen($shirtName) > 50
                    || ($shirtName !== '' && preg_match('/[\x00-\x1F\x7F]/u', $shirtName))
                    || ($shirtNumber !== '' && !preg_match('/^\d{1,3}$/D', $shirtNumber))) {
                    throw new InvalidArgumentException('Completa juntos el nombre y número del dorsal.');
                }
                $patches = filter_var($item['parches'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($patches === null) {
                    throw new InvalidArgumentException('La opción de parches no es válida.');
                }
                $patchDetails = trim((string) ($item['detalle_parches'] ?? ''));
                if (($patches && $patchDetails === '')
                    || mb_strlen($patchDetails) > 180
                    || ($patchDetails !== '' && preg_match('/[\x00-\x1F\x7F]/u', $patchDetails))) {
                    throw new InvalidArgumentException('Si eliges con parches, especifica cuáles deseas (máximo 180 caracteres).');
                }
                $patchDetails = $patches && $patchDetails !== '' ? $patchDetails : null;

                $oldDetail = $detailId !== null ? $existingDetails[$detailId] : null;
                if ($oldDetail !== null && isset($ambiguousStock[$detailId])
                    && (int) $oldDetail['producto_id'] === (int) $productId
                    && $sizeId === null
                    && (int) $oldDetail['cantidad'] === $quantity) {
                    $updateDetail->execute([
                        $oldDetail['producto_id'],
                        $oldDetail['talla_id'],
                        $oldDetail['producto_nombre'],
                        $oldDetail['talla_nombre'],
                        $shirtName !== '' ? $shirtName : null,
                        $shirtNumber !== '' ? $shirtNumber : null,
                        $patches ? 1 : 0,
                        $patchDetails,
                        $oldDetail['precio'],
                        $quantity,
                        $detailId,
                        $order['id'],
                    ]);
                    $total += (float) $oldDetail['precio'] * $quantity;
                    $lineCount++;
                    continue;
                }

                if ($oldDetail !== null && isset($ambiguousStock[$detailId])) {
                    $warningUnits += (int) $oldDetail['cantidad'];
                }

                $productQuery->execute([$productId]);
                $product = $productQuery->fetch();
                $sameExistingProduct = $oldDetail !== null
                    && (int) $oldDetail['producto_id'] === (int) $productId;
                if (!$product || ($product['estado'] !== 'Activo' && !$sameExistingProduct)) {
                    throw new InvalidArgumentException('Selecciona un producto activo del catálogo.');
                }

                $sizeCountQuery->execute([$productId]);
                $requiresSize = (int) $sizeCountQuery->fetchColumn() > 0 || $product['diseno_id'] !== null;
                if ($requiresSize && $sizeId === null) {
                    throw new InvalidArgumentException('Selecciona una talla para cada camiseta.');
                }
                if (!$requiresSize && $sizeId !== null) {
                    throw new InvalidArgumentException('La talla no corresponde al producto seleccionado.');
                }

                $size = null;
                if ($sizeId !== null) {
                    $sizeQuery->execute([$productId, $sizeId]);
                    $size = $sizeQuery->fetch() ?: null;
                    if (!$size) {
                        throw new InvalidArgumentException('La talla seleccionada no está disponible para ese producto.');
                    }
                }

                $this->reserveInventory($productId, $sizeId, $quantity);
                $price = $sameExistingProduct ? (float) $oldDetail['precio'] : (float) $product['precio'];
                $productName = $sameExistingProduct
                    ? $oldDetail['producto_nombre']
                    : (mb_stripos($product['nombre'], $product['version']) === false
                        ? $product['nombre'] . ' · ' . $product['version']
                        : $product['nombre']);
                $sizeName = $size['nombre'] ?? 'No indicada';

                if ($oldDetail === null) {
                    $insertDetail->execute([
                        $order['id'],
                        $productId,
                        $sizeId,
                        $productName,
                        $sizeName,
                        $shirtName !== '' ? $shirtName : null,
                        $shirtNumber !== '' ? $shirtNumber : null,
                        $patches ? 1 : 0,
                        $patchDetails,
                        $price,
                        $quantity,
                    ]);
                } else {
                    $updateDetail->execute([
                        $productId,
                        $sizeId,
                        $productName,
                        $sizeName,
                        $shirtName !== '' ? $shirtName : null,
                        $shirtNumber !== '' ? $shirtNumber : null,
                        $patches ? 1 : 0,
                        $patchDetails,
                        $price,
                        $quantity,
                        $detailId,
                        $order['id'],
                    ]);
                }

                $total += $price * $quantity;
                $lineCount++;
            }

            foreach ($existingDetails as $detailId => $detail) {
                if ($detail['producto_id'] === null) {
                    $total += (float) $detail['precio'] * (int) $detail['cantidad'];
                    $lineCount++;
                    continue;
                }
                if (isset($seenDetails[$detailId])) {
                    continue;
                }

                if (isset($ambiguousStock[$detailId])) {
                    $warningUnits += (int) $detail['cantidad'];
                }
                $deleteDetail->execute([$detailId, $order['id']]);
            }

            if ($lineCount === 0) {
                throw new InvalidArgumentException('El pedido debe conservar al menos una camiseta.');
            }
            $total = round($total, 2);

            $findPaidAmount = $this->db->prepare(
                'SELECT COALESCE(SUM(monto),0) FROM pedido_abonos WHERE pedido_id=?'
            );
            $findPaidAmount->execute([$order['id']]);
            $paidCents = (int) round((float) $findPaidAmount->fetchColumn() * 100);

            $paid = $paidCents / 100;
            if ($total < $paid) {
                throw new InvalidArgumentException('El total del pedido no puede ser menor que la suma de sus abonos.');
            }

            $half = round($total / 2, 2);
            $balance = round($total - $paid, 2);
            if ($status === 'Entregado' && $order['estado'] === 'Cancelado') {
                throw new DomainException('No se puede marcar como entregado un pedido cancelado.');
            }
            if ($status === 'Entregado' && $balance > 0) {
                throw new DomainException('No se puede marcar como entregado mientras exista un saldo pendiente.');
            }
            $latestMethodQuery = $this->db->prepare(
                'SELECT metodo_pago FROM pedido_abonos WHERE pedido_id=? ORDER BY created_at DESC,id DESC LIMIT 1'
            );
            $latestMethodQuery->execute([$order['id']]);
            $latestMethod = $latestMethodQuery->fetchColumn();
            $updateOrder = $this->db->prepare(
                'UPDATE pedidos
                 SET nombre_cliente=?,telefono=?,direccion=?,ciudad=?,observaciones=?,total=?,anticipo_requerido=?,
                     anticipo_recibido=?,saldo_pendiente=?,metodo_pago=?,estado=?
                 WHERE id=?'
            );
            $updateOrder->execute([
                trim((string) $customer['nombre']),
                trim((string) $customer['telefono']),
                trim((string) $customer['direccion']),
                trim((string) ($customer['ciudad'] ?? '')),
                trim((string) ($customer['observaciones'] ?? '')),
                $total,
                $half,
                $paid,
                $balance,
                $latestMethod !== false ? $latestMethod : null,
                $status,
                $order['id'],
            ]);

            $this->db->commit();
            return ['total' => $total, 'abonado' => $paid, 'saldo' => $balance, 'unidades_sin_talla' => $warningUnits];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function deleteOrder(string $folio): ?array
    {
        $this->db->beginTransaction();
        try {
            $findOrder = $this->db->prepare('SELECT id FROM pedidos WHERE folio=? FOR UPDATE');
            $findOrder->execute([$folio]);
            $orderId = $findOrder->fetchColumn();
            if ($orderId === false) {
                $this->db->rollBack();
                return null;
            }

            $findDetails = $this->db->prepare('SELECT * FROM pedido_detalles WHERE pedido_id=? FOR UPDATE');
            $findDetails->execute([$orderId]);
            $restoredUnits = 0;
            $unassignedUnits = 0;
            $deletedProductUnits = 0;
            foreach ($findDetails->fetchAll() as $detail) {
                $result = $this->restoreInventoryForLine($detail);
                if ($result === 'restored') {
                    $restoredUnits += (int) $detail['cantidad'];
                } elseif ($result === 'ambiguous') {
                    $unassignedUnits += (int) $detail['cantidad'];
                } else {
                    $deletedProductUnits += (int) $detail['cantidad'];
                }
            }

            $delete = $this->db->prepare('DELETE FROM pedidos WHERE id=?');
            $delete->execute([$orderId]);
            if ($delete->rowCount() !== 1) {
                throw new DomainException('No se pudo eliminar el pedido.');
            }

            $this->db->commit();
            return [
                'unidades_restauradas' => $restoredUnits,
                'unidades_sin_talla' => $unassignedUnits,
                'unidades_producto_eliminado' => $deletedProductUnits,
            ];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function restoreInventoryForLine(array $item): string
    {
        if ($item['producto_id'] === null) {
            return 'deleted';
        }

        $quantity = (int) $item['cantidad'];
        if ($item['talla_id'] !== null) {
            $restoreSize = $this->db->prepare(
                'UPDATE producto_tallas SET stock=stock+? WHERE producto_id=? AND talla_id=?'
            );
            $restoreSize->execute([$quantity, $item['producto_id'], $item['talla_id']]);
            if ($restoreSize->rowCount() !== 1) {
                throw new DomainException('No se encontró la talla registrada para restaurar el inventario.');
            }
            $this->syncProductStock((int) $item['producto_id']);
            return 'restored';
        }

        $sizeCount = $this->db->prepare('SELECT COUNT(*) FROM producto_tallas WHERE producto_id=?');
        $sizeCount->execute([$item['producto_id']]);
        if ((int) $sizeCount->fetchColumn() > 0) {
            return 'ambiguous';
        }

        $restoreProduct = $this->db->prepare('UPDATE productos SET stock=stock+? WHERE id=?');
        $restoreProduct->execute([$quantity, $item['producto_id']]);
        if ($restoreProduct->rowCount() !== 1) {
            throw new DomainException('No se encontró el producto para restaurar el inventario.');
        }
        return 'restored';
    }

    private function reserveInventory(int $productId, ?int $sizeId, int $quantity): void
    {
        if ($sizeId !== null) {
            $reserveSize = $this->db->prepare(
                'UPDATE producto_tallas SET stock=stock-?
                 WHERE producto_id=? AND talla_id=? AND stock>=?'
            );
            $reserveSize->execute([$quantity, $productId, $sizeId, $quantity]);
            if ($reserveSize->rowCount() !== 1) {
                throw new DomainException('No hay suficiente inventario para la talla solicitada.');
            }
            $this->syncProductStock($productId);
            return;
        }

        $reserveProduct = $this->db->prepare(
            'UPDATE productos SET stock=stock-? WHERE id=? AND stock>=?'
        );
        $reserveProduct->execute([$quantity, $productId, $quantity]);
        if ($reserveProduct->rowCount() !== 1) {
            throw new DomainException('No hay suficiente inventario para el producto solicitado.');
        }
    }

    private function syncProductStock(int $productId): void
    {
        $syncStock = $this->db->prepare(
            'UPDATE productos
             SET stock=(SELECT COALESCE(SUM(stock),0) FROM producto_tallas WHERE producto_id=?)
             WHERE id=?'
        );
        $syncStock->execute([$productId, $productId]);
    }

}
