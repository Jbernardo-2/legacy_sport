<?php
declare(strict_types=1);

final class PanelController
{
    public function dashboard(): void
    {
        require_admin();
        $products = (new Producto())->all();
        render_view('admin/dashboard', ['titulo' => 'Panel administrativo', 'productos' => $products, 'pedidos' => (new Pedido())->all()], 'layouts/admin');
    }

    public function products(): void
    {
        require_admin();
        $model = new Producto();
        render_view('admin/products', ['titulo' => 'Productos e inventario', 'productos' => $model->all(), 'catalogData' => $model->catalogData()], 'layouts/admin');
    }

    public function users(): void
    {
        require_admin_role();
        render_view('admin/users', [
            'titulo' => 'Usuarios',
            'usuarios' => (new Usuario())->all(),
            'currentUserId' => (int) $_SESSION['admin']['id'],
            'canManageUsers' => (bool) $_SESSION['admin']['es_principal'],
        ], 'layouts/admin');
    }

    public function orders(): void
    {
        require_admin();
        render_view('admin/orders', [
            'titulo' => 'Pedidos',
            'pedidos' => (new Pedido())->all(),
            'estados' => Pedido::ESTADOS,
            'productosCatalogo' => (new Producto())->all(),
        ], 'layouts/admin');
    }

    public function saveProduct(): never
    {
        require_admin();
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }
        foreach (['id', 'nombre', 'precio', 'categoria', 'marca', 'version', 'publico', 'descripcion', 'stock', 'estado', 'diseno_id'] as $field) {
            if (isset($_POST[$field]) && !is_scalar($_POST[$field])) {
                json_response(['ok' => false, 'mensaje' => 'Los datos del producto no son válidos.'], 422);
            }
        }
        $name = trim((string) ($_POST['nombre'] ?? ''));
        $price = filter_var($_POST['precio'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($name === '' || $price === false || $price <= 0) {
            json_response(['ok' => false, 'mensaje' => 'Nombre y precio son obligatorios.'], 422);
        }
        if (!is_array($_POST['tallas'] ?? []) || !is_array($_POST['stock_por_talla'] ?? [])) {
            json_response(['ok' => false, 'mensaje' => 'La selección de tallas y existencias no es válida.'], 422);
        }

        try {
            json_response(['ok' => true, 'producto' => (new Producto())->save($_POST, $_FILES)]);
        } catch (InvalidArgumentException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 422);
        } catch (RuntimeException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 500);
        }
    }

    public function deleteProduct(): never
    {
        require_admin();
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }

        $idInput = $_POST['id'] ?? null;
        if (!is_scalar($idInput)) {
            json_response(['ok' => false, 'mensaje' => 'El producto seleccionado no es válido.'], 422);
        }
        $id = filter_var($idInput, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            json_response(['ok' => false, 'mensaje' => 'El producto seleccionado no es válido.'], 422);
        }

        $deleted = (new Producto())->delete($id);
        json_response([
            'ok' => $deleted,
            'mensaje' => $deleted
                ? 'Producto eliminado; los detalles de pedidos anteriores se conservaron.'
                : 'No se encontró el producto seleccionado.',
        ], $deleted ? 200 : 404);
    }

    public function saveUser(): never
    {
        require_admin_role(true);
        if (empty($_SESSION['admin']['es_principal'])) {
            json_response(['ok' => false, 'mensaje' => 'Solo el administrador principal puede crear o editar usuarios.'], 403);
        }
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }

        $idInput = $_POST['id'] ?? '';
        $nameInput = $_POST['nombre'] ?? '';
        $emailInput = $_POST['email'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $statusInput = $_POST['estado'] ?? '';
        if (!is_scalar($idInput) || !is_scalar($nameInput) || !is_scalar($emailInput)
            || !is_scalar($passwordInput) || !is_scalar($statusInput)) {
            json_response(['ok' => false, 'mensaje' => 'Los datos del usuario no son válidos.'], 422);
        }

        $id = null;
        if ((string) $idInput !== '') {
            $id = filter_var($idInput, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                json_response(['ok' => false, 'mensaje' => 'El usuario seleccionado no es válido.'], 422);
            }
        }

        try {
            $userId = (new Usuario())->save(
                $id === null ? null : (int) $id,
                (string) $nameInput,
                (string) $emailInput,
                (string) $passwordInput,
                (string) $statusInput,
                (int) $_SESSION['admin']['id']
            );
        } catch (InvalidArgumentException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 422);
        }

        if ($userId === null) {
            json_response(['ok' => false, 'mensaje' => 'No se encontró el usuario seleccionado.'], 404);
        }

        json_response([
            'ok' => true,
            'mensaje' => $id === null ? 'Usuario creado correctamente.' : 'Usuario actualizado correctamente.',
            'usuario_id' => $userId,
        ]);
    }

    public function deleteUser(): never
    {
        require_admin_role(true);
        if (empty($_SESSION['admin']['es_principal'])) {
            json_response(['ok' => false, 'mensaje' => 'Solo el administrador principal puede eliminar usuarios.'], 403);
        }
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }

        $idInput = $_POST['id'] ?? null;
        if (!is_scalar($idInput)) {
            json_response(['ok' => false, 'mensaje' => 'El usuario seleccionado no es válido.'], 422);
        }
        $id = filter_var($idInput, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            json_response(['ok' => false, 'mensaje' => 'El usuario seleccionado no es válido.'], 422);
        }

        try {
            $deleted = (new Usuario())->delete((int) $id, (int) $_SESSION['admin']['id']);
        } catch (InvalidArgumentException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 422);
        }
        if (!$deleted) {
            json_response(['ok' => false, 'mensaje' => 'No se encontró el usuario seleccionado.'], 404);
        }

        json_response(['ok' => true, 'mensaje' => 'Usuario eliminado correctamente.']);
    }

    public function createOrder(): never
    {
        require_admin();
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }

        $customer = [];
        foreach (['nombre', 'telefono', 'direccion', 'ciudad', 'observaciones'] as $field) {
            $value = $_POST[$field] ?? '';
            if (!is_scalar($value)) {
                json_response(['ok' => false, 'mensaje' => 'Los datos del cliente no son válidos.'], 422);
            }
            $customer[$field] = trim((string) $value);
        }
        if ($customer['nombre'] === '' || $customer['telefono'] === '' || $customer['direccion'] === '') {
            json_response(['ok' => false, 'mensaje' => 'Completa el nombre, teléfono y dirección del cliente.'], 422);
        }
        if (mb_strlen($customer['nombre']) > 150
            || mb_strlen($customer['telefono']) > 30
            || mb_strlen($customer['direccion']) > 255
            || mb_strlen($customer['ciudad']) > 100
            || mb_strlen($customer['observaciones']) > 5000) {
            json_response(['ok' => false, 'mensaje' => 'Uno de los datos del cliente supera la longitud permitida.'], 422);
        }

        $itemsInput = $_POST['items'] ?? null;
        if (!is_string($itemsInput)) {
            json_response(['ok' => false, 'mensaje' => 'Agrega al menos un producto válido al pedido.'], 422);
        }
        $items = json_decode($itemsInput, true);
        if (!is_array($items) || json_last_error() !== JSON_ERROR_NONE || !array_is_list($items)
            || $items === [] || count($items) > 100) {
            json_response(['ok' => false, 'mensaje' => 'Agrega entre 1 y 100 productos válidos al pedido.'], 422);
        }

        $productModel = new Producto();
        $validItems = [];
        $requestedStock = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                json_response(['ok' => false, 'mensaje' => 'Hay un producto inválido en el pedido.'], 422);
            }
            foreach (['producto_id', 'talla_id', 'cantidad', 'nombre_dorsal', 'numero_dorsal', 'parches', 'detalle_parches'] as $field) {
                if (isset($item[$field]) && !is_scalar($item[$field])) {
                    json_response(['ok' => false, 'mensaje' => 'Los datos de uno de los productos no son válidos.'], 422);
                }
            }

            $productId = filter_var($item['producto_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['cantidad'] ?? null, FILTER_VALIDATE_INT);
            $product = $productId !== false && $productId > 0 ? $productModel->find($productId) : null;
            if (!$product || $product['estado'] !== 'Activo' || $quantity === false || $quantity < 1) {
                json_response(['ok' => false, 'mensaje' => 'Revisa los productos activos y cantidades del pedido.'], 422);
            }

            $rawSizeId = $item['talla_id'] ?? '';
            $sizeId = $rawSizeId === '' || $rawSizeId === null
                ? null
                : filter_var($rawSizeId, FILTER_VALIDATE_INT);
            $sizes = $productModel->sizesForProduct((int) $product['id']);
            $sizeRequired = $sizes !== [] || $product['diseno_id'] !== null;
            if (($sizeRequired && ($sizeId === null || $sizeId === false || $sizeId < 1))
                || (!$sizeRequired && $sizeId !== null && ($sizeId === false || $sizeId < 1))) {
                json_response(['ok' => false, 'mensaje' => 'Selecciona una talla válida para cada producto que lo requiera.'], 422);
            }

            $size = $sizeId !== null && $sizeId !== false
                ? $productModel->sizeForProduct((int) $product['id'], (int) $sizeId)
                : null;
            if ($sizeId !== null && !$size) {
                json_response(['ok' => false, 'mensaje' => 'La talla seleccionada no está disponible para este producto.'], 422);
            }

            $stock = $size !== null ? (int) $size['stock'] : (int) $product['stock'];
            $stockKey = (int) $product['id'] . ':' . ($size['id'] ?? 'none');
            $requestedStock[$stockKey] = ($requestedStock[$stockKey] ?? 0) + $quantity;
            if ($requestedStock[$stockKey] > $stock) {
                json_response(['ok' => false, 'mensaje' => 'La cantidad solicitada supera el inventario disponible de ' . $product['nombre'] . '.'], 422);
            }

            $shirtName = trim((string) ($item['nombre_dorsal'] ?? ''));
            $shirtNumber = trim((string) ($item['numero_dorsal'] ?? ''));
            if (($shirtName === '') !== ($shirtNumber === '')
                || mb_strlen($shirtName) > 50
                || ($shirtName !== '' && preg_match('/[\x00-\x1F\x7F]/u', $shirtName))
                || ($shirtNumber !== '' && !preg_match('/^\d{1,3}$/D', $shirtNumber))) {
                json_response(['ok' => false, 'mensaje' => 'Completa juntos el nombre y número del dorsal; usa hasta 50 caracteres y de 1 a 3 dígitos.'], 422);
            }
            if ($product['categoria'] === 'Fórmula 1' && ($shirtName !== '' || $shirtNumber !== '')) {
                json_response(['ok' => false, 'mensaje' => 'Las camisetas de Fórmula 1 no admiten personalización de dorsal.'], 422);
            }

            $patches = filter_var($item['parches'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($patches === null) {
                json_response(['ok' => false, 'mensaje' => 'La opción de parches no es válida.'], 422);
            }
            if ($product['categoria'] !== 'Fútbol' && $patches) {
                json_response(['ok' => false, 'mensaje' => 'Los parches solo están disponibles para las camisetas de Fútbol.'], 422);
            }
            $patchDetailsInput = $item['detalle_parches'] ?? '';
            if (!is_string($patchDetailsInput)) {
                json_response(['ok' => false, 'mensaje' => 'La especificación de parches no es válida.'], 422);
            }
            $patchDetails = trim($patchDetailsInput);
            if (($patches && $patchDetails === '')
                || mb_strlen($patchDetails) > 180
                || ($patchDetails !== '' && preg_match('/[\x00-\x1F\x7F]/u', $patchDetails))) {
                json_response(['ok' => false, 'mensaje' => 'Especifica cuáles parches se solicitan (máximo 180 caracteres).'], 422);
            }

            $validItems[] = [
                'id' => (int) $product['id'],
                'cantidad' => $quantity,
                'talla_id' => $size !== null ? (int) $size['id'] : null,
                'nombre_dorsal' => $shirtName !== '' ? $shirtName : null,
                'numero_dorsal' => $shirtNumber !== '' ? $shirtNumber : null,
                'parches' => $patches,
                'detalle_parches' => $patches && $patchDetails !== '' ? $patchDetails : null,
            ];
        }

        try {
            $order = (new Pedido())->create($customer, $validItems);
        } catch (RuntimeException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 409);
        }

        json_response([
            'ok' => true,
            'mensaje' => 'Pedido ' . $order['id'] . ' registrado correctamente. Puedes registrar pagos desde «Abonar».',
            'pedido' => $order,
        ]);
    }

    public function updateOrder(): never
    {
        require_admin();
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }

        $folioInput = $_POST['id'] ?? '';
        $itemsInput = $_POST['items'] ?? '';
        $statusInput = $_POST['estado'] ?? '';
        if (!is_scalar($folioInput) || !is_string($itemsInput) || !is_scalar($statusInput)) {
            json_response(['ok' => false, 'mensaje' => 'Los datos del pedido no son válidos.'], 422);
        }

        $customer = [];
        foreach (['nombre', 'telefono', 'direccion', 'ciudad', 'observaciones'] as $field) {
            $value = $_POST[$field] ?? '';
            if (!is_scalar($value)) {
                json_response(['ok' => false, 'mensaje' => 'Los datos del cliente no son válidos.'], 422);
            }
            $customer[$field] = trim((string) $value);
        }
        if (mb_strlen($customer['nombre']) > 150
            || mb_strlen($customer['telefono']) > 30
            || mb_strlen($customer['direccion']) > 255
            || mb_strlen($customer['ciudad']) > 100
            || mb_strlen($customer['observaciones']) > 5000) {
            json_response(['ok' => false, 'mensaje' => 'Uno de los datos del cliente supera la longitud permitida.'], 422);
        }

        $items = json_decode($itemsInput, true);
        if (!is_array($items) || json_last_error() !== JSON_ERROR_NONE || !array_is_list($items) || count($items) > 100) {
            json_response(['ok' => false, 'mensaje' => 'Las líneas del pedido no tienen un formato válido.'], 422);
        }
        try {
            $result = (new Pedido())->updateOrder(
                trim((string) $folioInput),
                $customer,
                $items,
                trim((string) $statusInput)
            );
        } catch (InvalidArgumentException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 422);
        } catch (DomainException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 409);
        }

        if ($result === null) {
            json_response(['ok' => false, 'mensaje' => 'No se encontró el pedido.'], 404);
        }

        $message = 'Pedido actualizado. Se recalcularon el total abonado y el saldo pendiente.';
        if ($result['unidades_sin_talla'] > 0) {
            $message .= ' ' . $result['unidades_sin_talla'] . ' unidad(es) histórica(s) sin talla identificable no se pudieron asignar al inventario.';
        }
        json_response(['ok' => true, 'pedido' => $result, 'mensaje' => $message]);
    }

    public function addOrderPayment(): never
    {
        require_admin();
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }

        $folioInput = $_POST['id'] ?? '';
        $amountInput = $_POST['monto'] ?? null;
        $methodInput = $_POST['metodo_pago'] ?? null;
        if (!is_scalar($folioInput) || trim((string) $folioInput) === ''
            || !is_scalar($amountInput) || !is_scalar($methodInput)) {
            json_response(['ok' => false, 'mensaje' => 'Completa el monto y el método de pago.'], 422);
        }

        $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);
        if ($amount === false) {
            json_response(['ok' => false, 'mensaje' => 'Ingresa un monto válido para el abono.'], 422);
        }

        try {
            $result = (new Pedido())->addPayment(
                trim((string) $folioInput),
                (float) $amount,
                trim((string) $methodInput)
            );
        } catch (InvalidArgumentException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 422);
        } catch (DomainException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 409);
        }

        if ($result === null) {
            json_response(['ok' => false, 'mensaje' => 'No se encontró el pedido.'], 404);
        }

        json_response([
            'ok' => true,
            'mensaje' => 'Abono registrado correctamente.',
            'pedido' => $result,
        ]);
    }

    public function markOrderDelivered(): never
    {
        require_admin();
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }

        $folioInput = $_POST['id'] ?? '';
        if (!is_scalar($folioInput) || trim((string) $folioInput) === '') {
            json_response(['ok' => false, 'mensaje' => 'El pedido seleccionado no es válido.'], 422);
        }

        try {
            $result = (new Pedido())->markDelivered(trim((string) $folioInput));
        } catch (DomainException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 409);
        }

        if ($result === null) {
            json_response(['ok' => false, 'mensaje' => 'No se encontró el pedido.'], 404);
        }

        json_response([
            'ok' => true,
            'mensaje' => 'Pedido marcado como entregado.',
            'pedido' => $result,
        ]);
    }

    public function deleteOrder(): never
    {
        require_admin();
        if (!valid_csrf($_POST['csrf'] ?? null)) {
            json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        }

        $folioInput = $_POST['id'] ?? '';
        if (!is_scalar($folioInput) || trim((string) $folioInput) === '') {
            json_response(['ok' => false, 'mensaje' => 'El pedido seleccionado no es válido.'], 422);
        }

        try {
            $result = (new Pedido())->deleteOrder(trim((string) $folioInput));
        } catch (DomainException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 409);
        }
        if ($result === null) {
            json_response(['ok' => false, 'mensaje' => 'No se encontró el pedido.'], 404);
        }

        $message = 'Pedido y abonos asociados eliminados. Se restauraron ' . $result['unidades_restauradas'] . ' unidad(es) al inventario.';
        if ($result['unidades_sin_talla'] > 0) {
            $message .= ' ' . $result['unidades_sin_talla'] . ' unidad(es) sin talla registrada no se agregaron a una talla arbitraria.';
        }
        if ($result['unidades_producto_eliminado'] > 0) {
            $message .= ' ' . $result['unidades_producto_eliminado'] . ' unidad(es) pertenecían a productos ya eliminados y no se pudieron restaurar.';
        }
        json_response(['ok' => true, 'mensaje' => $message, 'inventario' => $result]);
    }
}
