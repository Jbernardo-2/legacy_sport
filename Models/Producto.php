<?php
declare(strict_types=1);

final class Producto
{
    private PDO $db;
    public function __construct() { $this->db = Database::connection(); }

    public function all(bool $activeOnly = false): array
    {
        $where = $activeOnly ? ' WHERE p.estado = "Activo"' : '';
        $sql = 'SELECT p.*, c.nombre AS categoria, m.nombre AS marca, v.nombre AS version,
                GROUP_CONCAT(t.nombre ORDER BY t.id SEPARATOR ", ") AS tallas,
                GROUP_CONCAT(CONCAT(t.id, ":", t.nombre, ":", pt.stock) ORDER BY t.id SEPARATOR "|") AS tallas_stock,
                (SELECT i.ruta FROM diseno_imagenes i WHERE i.diseno_id=p.diseno_id AND i.lado="Frente" LIMIT 1) AS imagen_frente,
                (SELECT i.ruta FROM diseno_imagenes i WHERE i.diseno_id=p.diseno_id AND i.lado="Dorso" LIMIT 1) AS imagen_reverso
                FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id
                INNER JOIN marcas m ON m.id = p.marca_id
                INNER JOIN versiones v ON v.id = p.version_id
                LEFT JOIN producto_tallas pt ON pt.producto_id = p.id
                LEFT JOIN tallas t ON t.id = pt.talla_id' . $where . ' GROUP BY p.id ORDER BY p.id DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.*, c.nombre AS categoria, m.nombre AS marca, v.nombre AS version,
                    (SELECT i.ruta FROM diseno_imagenes i WHERE i.diseno_id=p.diseno_id AND i.lado="Frente" LIMIT 1) AS imagen_frente,
                    (SELECT i.ruta FROM diseno_imagenes i WHERE i.diseno_id=p.diseno_id AND i.lado="Dorso" LIMIT 1) AS imagen_reverso
             FROM productos p
             INNER JOIN categorias c ON c.id=p.categoria_id
             INNER JOIN marcas m ON m.id=p.marca_id
             INNER JOIN versiones v ON v.id=p.version_id
             WHERE p.id=?'
        );
        $statement->execute([$id]);
        $product = $statement->fetch();
        return $product ?: null;
    }

    public function sizesForProduct(int $productId): array
    {
        $statement = $this->db->prepare(
            'SELECT t.id,t.nombre,pt.stock
             FROM producto_tallas pt
             INNER JOIN tallas t ON t.id=pt.talla_id
             WHERE pt.producto_id=?
             ORDER BY t.id'
        );
        $statement->execute([$productId]);
        return $statement->fetchAll();
    }

    public function sizeForProduct(int $productId, int $sizeId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT t.id,t.nombre,pt.stock
             FROM producto_tallas pt
             INNER JOIN tallas t ON t.id=pt.talla_id
             WHERE pt.producto_id=? AND t.id=?'
        );
        $statement->execute([$productId, $sizeId]);
        $size = $statement->fetch();
        return $size ?: null;
    }

    public function designsForCategory(string $category): array
    {
        $statement = $this->db->prepare(
            'SELECT d.id,d.nombre,d.edicion,i.lado,i.ruta
             FROM disenos d
             INNER JOIN categorias c ON c.id=d.categoria_id
             LEFT JOIN diseno_imagenes i ON i.diseno_id=d.id
             WHERE c.nombre=?
             ORDER BY d.id, i.lado'
        );
        $statement->execute([$category]);
        $designs = [];

        foreach ($statement->fetchAll() as $row) {
            $id = (int) $row['id'];
            if (!isset($designs[$id])) {
                $designs[$id] = [
                    'id' => $id,
                    'nombre' => $row['nombre'],
                    'edicion' => $row['edicion'],
                    'imagen_frente' => null,
                    'imagen_reverso' => null,
                ];
            }

            if ($row['lado'] === 'Frente') {
                $designs[$id]['imagen_frente'] = $row['ruta'];
            } elseif ($row['lado'] === 'Dorso') {
                $designs[$id]['imagen_reverso'] = $row['ruta'];
            }
        }

        foreach ($designs as &$design) {
            $design['imagen_principal'] = $design['imagen_frente'] ?? $design['imagen_reverso'];
            $design['lado_principal'] = $design['imagen_frente'] !== null ? 'FRENTE' : 'DORSO';
        }
        unset($design);

        return array_values($designs);
    }

    public function save(array $input, array $files = []): array
    {
        $name = trim((string) ($input['nombre'] ?? ''));
        $price = filter_var($input['precio'] ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($input['stock'] ?? null, FILTER_VALIDATE_INT);
        if ($name === '' || mb_strlen($name) > 180 || $price === false || $price <= 0
            || $stock === false || $stock < 0) {
            throw new InvalidArgumentException('Ingresa un nombre, precio y stock válidos.');
        }
        $versionInput = $input['version'] ?? 'Fan';
        if (!is_scalar($versionInput)) {
            throw new InvalidArgumentException('Selecciona una versión válida.');
        }
        $versionName = trim((string) $versionInput);
        if (!in_array($versionName, ['Fan', 'Player', 'Infantil', 'Retro'], true)) {
            throw new InvalidArgumentException('Las versiones permitidas son Fan, Player, Infantil y Retro.');
        }

        $idInput = $input['id'] ?? '';
        if (!is_scalar($idInput)) {
            throw new InvalidArgumentException('El producto seleccionado no es válido.');
        }
        $id = $idInput === '' ? 0 : filter_var($idInput, FILTER_VALIDATE_INT);
        if ($id === false || $id < 0) {
            throw new InvalidArgumentException('El producto seleccionado no es válido.');
        }
        $designInput = $input['diseno_id'] ?? '';
        if (!is_scalar($designInput)) {
            throw new InvalidArgumentException('Selecciona un diseño válido.');
        }
        $designId = $designInput === '' ? 0 : filter_var($designInput, FILTER_VALIDATE_INT);
        if ($designId === false || $designId < 0) {
            throw new InvalidArgumentException('Selecciona un diseño válido.');
        }

        $frontUpload = $this->validateImageUpload($files['imagen_frente'] ?? null);
        $backUpload = $this->validateImageUpload($files['imagen_reverso'] ?? null);
        if ($id === 0 && $designId === 0 && $frontUpload === null) {
            throw new InvalidArgumentException('Selecciona un diseño existente o carga una imagen frontal.');
        }
        if ($designId === 0 && $backUpload !== null && $frontUpload === null) {
            throw new InvalidArgumentException('Carga primero una imagen frontal para crear un diseño.');
        }

        $category = $this->idByName('categorias', (string) ($input['categoria'] ?? 'Fútbol'), ['descripcion' => 'Categoría deportiva']);
        $brand = $this->idByName('marcas', (string) ($input['marca'] ?? 'Nike'));
        $version = $this->idByName('versiones', $versionName);
        $values = [
            $name, $category, $brand, $version,
            trim((string) ($input['publico'] ?? 'General')), trim((string) ($input['descripcion'] ?? '')),
            round((float) $price, 2), $stock,
            ($input['estado'] ?? 'Activo') === 'Inactivo' ? 'Inactivo' : 'Activo',
        ];
        $newImagePaths = [];
        $this->db->beginTransaction();
        try {
            if ($designId > 0) {
                $designCategory = $this->db->prepare('SELECT categoria_id FROM disenos WHERE id=?');
                $designCategory->execute([$designId]);
                if ((int) $designCategory->fetchColumn() !== $category) {
                    throw new InvalidArgumentException('El diseño seleccionado pertenece a otra categoría.');
                }
            } elseif ($frontUpload !== null) {
                $designName = $this->db->prepare(
                    'SELECT id FROM disenos WHERE categoria_id=? AND nombre=? AND edicion=? LIMIT 1'
                );
                $edition = $versionName;
                $designName->execute([$category, $name, $edition]);
                $existingDesignId = $designName->fetchColumn();
                if ($existingDesignId === false) {
                    $createDesign = $this->db->prepare(
                        'INSERT INTO disenos (categoria_id,nombre,edicion) VALUES (?,?,?)'
                    );
                    $createDesign->execute([$category, $name, $edition]);
                    $designId = (int) $this->db->lastInsertId();
                } else {
                    $designId = (int) $existingDesignId;
                }
            }

            $frontPath = $frontUpload !== null ? $this->storeImageUpload($frontUpload, $newImagePaths) : null;
            $backPath = $backUpload !== null ? $this->storeImageUpload($backUpload, $newImagePaths) : null;
            if ($designId > 0) {
                $saveImage = $this->db->prepare(
                    'INSERT INTO diseno_imagenes (diseno_id,lado,ruta) VALUES (?,?,?)
                     ON DUPLICATE KEY UPDATE ruta=VALUES(ruta)'
                );
                if ($frontPath !== null) {
                    $saveImage->execute([$designId, 'Frente', $frontPath]);
                }
                if ($backPath !== null) {
                    $saveImage->execute([$designId, 'Dorso', $backPath]);
                }
            }

            if ($id > 0) {
                $values = [
                    $values[0], $category, $brand, $version, $designId > 0 ? $designId : null,
                    $values[4], $values[5], $values[6], $values[7], $values[8], $id,
                ];
                $statement = $this->db->prepare(
                    'UPDATE productos
                     SET nombre=?, categoria_id=?, marca_id=?, version_id=?, diseno_id=?, publico=?, descripcion=?, precio=?, stock=?, estado=?
                     WHERE id=?'
                );
            } else {
                $values = [
                    $values[0], $category, $brand, $version, $designId > 0 ? $designId : null,
                    $values[4], $values[5], $values[6], $values[7], $values[8],
                ];
                $statement = $this->db->prepare(
                    'INSERT INTO productos (nombre,categoria_id,marca_id,version_id,diseno_id,publico,descripcion,precio,stock,estado)
                     VALUES (?,?,?,?,?,?,?,?,?,?)'
                );
            }
            $statement->execute($values);
            $id = $id > 0 ? $id : (int) $this->db->lastInsertId();
            $this->syncSizes($id, (array) ($input['tallas'] ?? []), (array) ($input['stock_por_talla'] ?? []));
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            foreach ($newImagePaths as $path) {
                $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $path);
                if (is_file($absolutePath)) {
                    unlink($absolutePath);
                }
            }
            throw $exception;
        }

        return $this->find($id) ?? [];
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM productos WHERE id=?');
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }

    public function catalogData(): array
    {
        return [
            'categorias' => $this->db->query('SELECT id,nombre FROM categorias ORDER BY nombre')->fetchAll(),
            'marcas' => $this->db->query('SELECT nombre FROM marcas ORDER BY nombre')->fetchAll(),
            'versiones' => $this->db->query('SELECT nombre FROM versiones ORDER BY nombre')->fetchAll(),
            'tallas' => $this->db->query('SELECT id,nombre FROM tallas WHERE nombre <> "XS" ORDER BY id')->fetchAll(),
            'disenos' => $this->db->query(
                'SELECT d.id,d.nombre,d.edicion,c.id AS categoria_id,c.nombre AS categoria,
                        (SELECT i.ruta FROM diseno_imagenes i WHERE i.diseno_id=d.id AND i.lado="Frente" LIMIT 1) AS imagen_frente,
                        (SELECT i.ruta FROM diseno_imagenes i WHERE i.diseno_id=d.id AND i.lado="Dorso" LIMIT 1) AS imagen_reverso
                 FROM disenos d
                 INNER JOIN categorias c ON c.id=d.categoria_id
                 ORDER BY c.nombre,d.nombre,d.edicion'
            )->fetchAll(),
        ];
    }

    private function validateImageUpload(mixed $file): ?array
    {
        if ($file === null) {
            return null;
        }
        if (!is_array($file) || !isset($file['error'])) {
            throw new InvalidArgumentException('El archivo de imagen no tiene un formato válido.');
        }
        if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK
            || !isset($file['tmp_name']) || !is_string($file['tmp_name'])
            || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('No se pudo recibir la imagen. Intenta cargarla nuevamente.');
        }

        $size = filesize($file['tmp_name']);
        $image = getimagesize($file['tmp_name']);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if ($size === false || $size > 5 * 1024 * 1024 || $image === false
            || !isset($extensions[$mime]) || ($image['mime'] ?? null) !== $mime) {
            throw new InvalidArgumentException('Usa una imagen JPG, PNG o WebP de máximo 5 MB.');
        }

        return ['tmp_name' => $file['tmp_name'], 'extension' => $extensions[$mime]];
    }

    private function storeImageUpload(array $upload, array &$newPaths): string
    {
        $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR
            . 'img' . DIRECTORY_SEPARATOR . 'productos';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo preparar la carpeta para guardar las imágenes.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
        $absolutePath = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($upload['tmp_name'], $absolutePath)) {
            throw new RuntimeException('No se pudo guardar la imagen cargada.');
        }

        $path = 'assets/img/productos/' . $filename;
        $newPaths[] = $path;
        return $path;
    }
    public function obtenerResumen(): array
    {
        return [
            'productos' => (int) $this->db->query('SELECT COUNT(*) FROM productos')->fetchColumn(),
            'disponibles' => (int) $this->db->query('SELECT COUNT(*) FROM productos WHERE stock > 0')->fetchColumn(),
            'agotados' => (int) $this->db->query('SELECT COUNT(*) FROM productos WHERE stock = 0')->fetchColumn(),
            'disciplinas' => (int) $this->db->query('SELECT COUNT(DISTINCT categoria_id) FROM productos')->fetchColumn(),
        ];
    }

    private function idByName(string $table, string $name, array $extra = []): int
    {
        $name = $name !== '' ? $name : 'Sin definir';
        $query = $this->db->prepare('SELECT id FROM ' . $table . ' WHERE nombre=?');
        $query->execute([$name]);
        $id = $query->fetchColumn();
        if ($id) return (int) $id;
        if ($table === 'categorias') {
            $insert = $this->db->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)');
            $insert->execute([$name, $extra['descripcion'] ?? '']);
        } else {
            $insert = $this->db->prepare('INSERT INTO ' . $table . ' (nombre) VALUES (?)');
            $insert->execute([$name]);
        }
        return (int) $this->db->lastInsertId();
    }

    private function syncSizes(int $productId, array $sizes, array $stockBySize): void
    {
        $productQuery = $this->db->prepare(
            'SELECT p.diseno_id,v.nombre AS version
             FROM productos p
             INNER JOIN versiones v ON v.id=p.version_id
             WHERE p.id=?'
        );
        $productQuery->execute([$productId]);
        $product = $productQuery->fetch();
        if (!$product) {
            throw new InvalidArgumentException('No se encontró el producto que se intenta actualizar.');
        }

        if ($product['diseno_id'] !== null) {
            $allowedSizes = $product['version'] === 'Player'
                ? ['S', 'M', 'L', 'XL', 'XXL']
                : ['S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'];
            if ($allowedSizes === [] || $sizes === [] || array_diff($sizes, $allowedSizes) !== []) {
                throw new InvalidArgumentException('Las tallas no corresponden a la versión seleccionada.');
            }
        }

        $existingStatement = $this->db->prepare(
            'SELECT talla_id,stock FROM producto_tallas WHERE producto_id=?'
        );
        $existingStatement->execute([$productId]);
        $existingSizes = [];
        foreach ($existingStatement->fetchAll() as $row) {
            $existingSizes[(int) $row['talla_id']] = (int) $row['stock'];
        }

        $this->db->prepare('DELETE FROM producto_tallas WHERE producto_id=?')->execute([$productId]);
        $insertSize = $this->db->prepare('SELECT id FROM tallas WHERE nombre=?');
        $link = $this->db->prepare('INSERT INTO producto_tallas (producto_id,talla_id,stock) VALUES (?,?,?)');
        $savedSizeIds = [];
        foreach ($sizes as $size) {
            $insertSize->execute([(string) $size]);
            $sizeId = (int) $insertSize->fetchColumn();
            if ($sizeId === 0 || isset($savedSizeIds[$sizeId])) {
                continue;
            }
            $savedSizeIds[$sizeId] = true;
            if (array_key_exists($sizeId, $stockBySize)) {
                $stock = filter_var($stockBySize[$sizeId], FILTER_VALIDATE_INT);
                if ($stock === false || $stock < 0) {
                    throw new InvalidArgumentException('El stock de cada talla debe ser un número entero igual o mayor que cero.');
                }
            } else {
                $stock = $existingSizes[$sizeId] ?? 0;
            }
            $link->execute([$productId, $sizeId, $stock]);
        }

        if ($product['diseno_id'] !== null || $sizes !== []) {
            $this->db->prepare(
                'UPDATE productos
                 SET stock=(SELECT COALESCE(SUM(stock),0) FROM producto_tallas WHERE producto_id=?)
                 WHERE id=?'
            )->execute([$productId, $productId]);
        }
    }
}
