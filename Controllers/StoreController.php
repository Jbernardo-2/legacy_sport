<?php
declare(strict_types=1);

final class StoreController
{
    public function catalog(): void
    {
        $productModel = new Producto();
        $products = array_values(array_filter($productModel->all(), static fn (array $product): bool => $product['estado'] === 'Activo'));
        $categories = (new Categoria())->all();
        $requestedCategory = trim((string) ($_GET['categoria'] ?? ''));
        $selectedCategory = $requestedCategory !== '' ? $requestedCategory : null;
        if ($selectedCategory !== null && !in_array($selectedCategory, array_column($categories, 'nombre'), true)) {
            http_response_code(404);
        }

        $featuredDesigns = [];
        $designs = [];
        if ($selectedCategory === null) {
            foreach ($categories as $category) {
                $categoryDesigns = $productModel->designsForCategory($category['nombre']);
                $featuredDesigns[$category['nombre']] = $categoryDesigns[0] ?? null;
                if ($category['nombre'] === 'Fútbol') {
                    $designs = $categoryDesigns;
                }
            }
        } else {
            $designs = $productModel->designsForCategory($selectedCategory);
        }

        render_view('store/catalog', [
            'titulo' => $selectedCategory ?? 'Catálogo',
            'productos' => $products,
            'categorias' => $categories,
            'disenos' => $designs ?? [],
            'disenosDestacados' => $featuredDesigns,
            'categoriaSeleccionada' => $selectedCategory,
        ]);
    }
    public function products(): never
    {
        $products = array_values(array_filter((new Producto())->all(), static fn (array $product): bool => $product['estado'] === 'Activo'));
        $search = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
        $category = trim((string) ($_GET['categoria'] ?? ''));
        if ($search !== '' || $category !== '') $products = array_values(array_filter($products, static fn (array $p): bool => ($search === '' || str_contains(mb_strtolower($p['nombre'] . ' ' . $p['categoria'] . ' ' . $p['marca'] . ' ' . $p['version']), $search)) && ($category === '' || $p['categoria'] === $category)));
        json_response(['ok' => true, 'productos' => $products]);
    }
    public function order(): never
    {
        if (!valid_csrf($_POST['csrf'] ?? null)) json_response(['ok' => false, 'mensaje' => 'Sesión inválida.'], 419);
        $items = json_decode((string) ($_POST['items'] ?? '[]'), true);
        $name = trim((string) ($_POST['nombre'] ?? ''));
        $phone = trim((string) ($_POST['telefono'] ?? ''));
        $address = trim((string) ($_POST['direccion'] ?? ''));
        if ($name === '' || $phone === '' || $address === '' || !is_array($items) || $items === []) {
            json_response(['ok' => false, 'mensaje' => 'Completa los datos y agrega al menos un producto.'], 422);
        }

        $productModel = new Producto();
        $validItems = [];
        $requestedStock = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                json_response(['ok' => false, 'mensaje' => 'Hay un producto inválido en el carrito.'], 422);
            }

            $product = $productModel->find((int) ($item['id'] ?? 0));
            $quantity = filter_var($item['cantidad'] ?? null, FILTER_VALIDATE_INT);
            if (!$product || $product['estado'] !== 'Activo' || $quantity === false || $quantity < 1) {
                json_response(['ok' => false, 'mensaje' => 'Revisa los productos y cantidades del carrito.'], 422);
            }

            $sizeId = isset($item['talla_id']) ? filter_var($item['talla_id'], FILTER_VALIDATE_INT) : null;
            $sizes = $productModel->sizesForProduct((int) $product['id']);
            $sizeRequired = $sizes !== [] || $product['diseno_id'] !== null;
            if ($sizeRequired && ($sizeId === null || $sizeId === false)) {
                json_response(['ok' => false, 'mensaje' => 'Selecciona una talla para cada camiseta.'], 422);
            }
            if (!$sizeRequired && $sizeId !== null) {
                json_response(['ok' => false, 'mensaje' => 'La talla seleccionada no corresponde al producto.'], 422);
            }

            $size = null;
            if ($sizeId !== null && $sizeId !== false) {
                $size = $productModel->sizeForProduct((int) $product['id'], (int) $sizeId);
                if (!$size) {
                    json_response(['ok' => false, 'mensaje' => 'La talla seleccionada no está disponible para esta camiseta.'], 422);
                }
            }

            $stock = $size !== null ? (int) $size['stock'] : (int) $product['stock'];
            $stockKey = (int) $product['id'] . ':' . ($size['id'] ?? 'none');
            $requestedStock[$stockKey] = ($requestedStock[$stockKey] ?? 0) + $quantity;
            if ($requestedStock[$stockKey] > $stock) {
                json_response(['ok' => false, 'mensaje' => 'La cantidad solicitada supera el inventario disponible para ' . $product['nombre'] . ($size ? ' talla ' . $size['nombre'] : '') . '.'], 422);
            }

            $nameOnShirt = trim((string) ($item['nombre_dorsal'] ?? ''));
            $numberOnShirt = trim((string) ($item['numero_dorsal'] ?? ''));
            if (($nameOnShirt === '') !== ($numberOnShirt === '')
                || mb_strlen($nameOnShirt) > 50
                || ($nameOnShirt !== '' && preg_match('/[\x00-\x1F\x7F]/u', $nameOnShirt))
                || ($numberOnShirt !== '' && !preg_match('/^\d{1,3}$/D', $numberOnShirt))) {
                json_response(['ok' => false, 'mensaje' => 'El nombre y número del dorsal deben completarse juntos. Usa hasta 50 caracteres para el nombre y de 1 a 3 dígitos para el número.'], 422);
            }
            if ($product['categoria'] === 'Fórmula 1' && ($nameOnShirt !== '' || $numberOnShirt !== '')) {
                json_response(['ok' => false, 'mensaje' => 'Las camisetas de Fórmula 1 no admiten personalización de dorsal.'], 422);
            }

            $patches = filter_var($item['parches'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($patches === null) {
                json_response(['ok' => false, 'mensaje' => 'La selección de parches no es válida.'], 422);
            }
            if ($product['categoria'] !== 'Fútbol' && $patches) {
                json_response(['ok' => false, 'mensaje' => 'Los parches solo están disponibles para las camisetas de Fútbol.'], 422);
            }
            $rawPatchDetails = $item['detalle_parches'] ?? '';
            if (!is_string($rawPatchDetails)) {
                json_response(['ok' => false, 'mensaje' => 'La especificación de parches no es válida.'], 422);
            }
            $patchDetails = trim($rawPatchDetails);
            if (($patches && $patchDetails === '')
                || mb_strlen($patchDetails) > 180
                || ($patchDetails !== '' && preg_match('/[\x00-\x1F\x7F]/u', $patchDetails))) {
                json_response(['ok' => false, 'mensaje' => 'Si eliges con parches, especifica cuáles deseas (máximo 180 caracteres).'], 422);
            }

            $validItems[] = [
                'id' => (int) $product['id'],
                'nombre' => $product['nombre'],
                'version' => $product['version'],
                'precio' => (float) $product['precio'],
                'cantidad' => $quantity,
                'talla_id' => $size !== null ? (int) $size['id'] : null,
                'talla' => $size['nombre'] ?? 'No aplica',
                'nombre_dorsal' => $nameOnShirt !== '' ? $nameOnShirt : null,
                'numero_dorsal' => $numberOnShirt !== '' ? $numberOnShirt : null,
                'parches' => $patches,
                'detalle_parches' => $patches && $patchDetails !== '' ? $patchDetails : null,
            ];
        }

        $customer = [
            'nombre' => $name,
            'telefono' => $phone,
            'direccion' => $address,
            'ciudad' => trim((string) ($_POST['ciudad'] ?? '')),
            'observaciones' => trim((string) ($_POST['observaciones'] ?? '')),
        ];
        try {
            $order = (new Pedido())->create($customer, $validItems);
        } catch (RuntimeException $exception) {
            json_response(['ok' => false, 'mensaje' => $exception->getMessage()], 409);
        }

        $reference = '#' . $order['numero'];
        $lines = [
            '¡Hola! Quiero confirmar mi pedido con Legacy Sports.',
            '',
            '*Pedido ' . $reference . '*',
            '',
            '*Datos del cliente*',
            '',
            'Nombre: ' . $name,
            '',
            'Teléfono: ' . $phone,
            '',
            'Dirección: ' . $address,
            '',
            'Ciudad: ' . ($customer['ciudad'] ?: 'No indicada'),
            '',
            '*Detalle del pedido*',
            '',
        ];
        foreach ($order['items'] as $item) {
            $description = '• ' . $item['cantidad'] . ' × ' . $item['nombre'] . ' · Talla ' . $item['talla'];
            $lines[] = $description;
            $lines[] = '';
            if ($item['nombre_dorsal'] !== null) {
                $lines[] = '   Dorsal: ' . $item['nombre_dorsal'] . ' #' . $item['numero_dorsal'];
                $lines[] = '';
            }
            if ($item['parches']) {
                $lines[] = '   Parches: ' . $item['detalle_parches'];
                $lines[] = '';
            }
            $lines[] = '   Subtotal: ' . money($item['precio'] * $item['cantidad']);
            $lines[] = '';
        }
        $lines[] = '*Resumen*';
        $lines[] = '';
        $lines[] = 'Anticipo para encargar: ' . money($order['anticipo']);
        $lines[] = '';
        $lines[] = 'Pago al recibir: ' . money($order['saldo']);
        $lines[] = '';
        $lines[] = 'Total: ' . money($order['total']);
        json_response(['ok' => true, 'pedido' => $reference, 'whatsapp' => 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . rawurlencode(implode("\n", $lines))]);
    }
}
