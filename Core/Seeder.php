<?php
declare(strict_types=1);

final class Seeder
{
    public static function run(PDO $db): void
    {
        self::seedCatalog($db);
        self::seedAdmin($db);
        self::seedProducts($db);
        self::seedFootballDesigns($db);
        self::seedCollectionDesigns($db);
        self::seedCollectionProducts($db);
        self::seedProductSizes($db);
    }

    private static function seedCatalog(PDO $db): void
    {
        $seeds = [
            ['categorias', [['Fútbol', 'Clubes y selecciones'], ['NBA', 'Jerseys de baloncesto'], ['Fórmula 1', 'Ropa de escuderías'], ['MLB', 'Camisetas de béisbol']]],
            ['marcas', [['Nike'], ['Adidas'], ['Puma'], ['New Era']]],
            ['versiones', [['Infantil'], ['Player'], ['Fan'], ['Retro']]],
            ['tallas', [['XS'], ['S'], ['M'], ['L'], ['XL'], ['XXL'], ['3XL'], ['4XL']]],
        ];

        foreach ($seeds as [$table, $rows]) {
            if ($table === 'tallas') {
                $insert = $db->prepare('INSERT IGNORE INTO tallas (nombre) VALUES (?)');
                foreach ($rows as $row) {
                    $insert->execute($row);
                }
                continue;
            }
            if ((int) $db->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn() > 0) {
                continue;
            }
            $sql = $table === 'categorias'
                ? 'INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)'
                : 'INSERT INTO ' . $table . ' (nombre) VALUES (?)';
            $insert = $db->prepare($sql);
            foreach ($rows as $row) {
                $insert->execute($row);
            }
        }
    }

    private static function seedAdmin(PDO $db): void
    {
        if (ADMIN_EMAIL === '' || ADMIN_PASSWORD === '') {
            throw new RuntimeException('Configura ADMIN_EMAIL y ADMIN_PASSWORD antes de inicializar el administrador.');
        }

        $admin = $db->prepare('SELECT id FROM usuarios_admin WHERE email = ?');
        $admin->execute([ADMIN_EMAIL]);
        $existingAdmin = $admin->fetch();
        if ($existingAdmin) {
            $markPrincipal = $db->prepare('UPDATE usuarios_admin SET es_principal=1 WHERE id=?');
            $markPrincipal->execute([(int) $existingAdmin['id']]);
            return;
        }
        $insert = $db->prepare(
            'INSERT INTO usuarios_admin (nombre,email,password_hash,rol,es_principal)
             VALUES (?,?,?,"Administrador",1)'
        );
        $insert->execute(['Administrador', ADMIN_EMAIL, password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT)]);
    }

    private static function seedProducts(PDO $db): void
    {
        if ((int) $db->query('SELECT COUNT(*) FROM productos')->fetchColumn() > 0) {
            return;
        }

        $category = $db->prepare('SELECT id FROM categorias WHERE nombre=?');
        $brand = $db->prepare('SELECT id FROM marcas WHERE nombre=?');
        $version = $db->prepare('SELECT id FROM versiones WHERE nombre=?');
        $product = $db->prepare('INSERT INTO productos (categoria_id,marca_id,version_id,nombre,publico,descripcion,precio,stock) VALUES (?,?,?,?,?,?,?,?)');
        $products = [];
        foreach (require __DIR__ . '/../config/football_shirts.php' as $shirt) {
            foreach ($shirt['productos'] as $footballProduct) {
                $products[] = [
                    'Fútbol',
                    $footballProduct['marca'],
                    $footballProduct['version'],
                    $footballProduct['nombre'],
                    'General',
                    $footballProduct['descripcion'],
                    $footballProduct['precio'],
                    $footballProduct['stock'],
                ];
            }
        }

        foreach ($products as $item) {
            $category->execute([$item[0]]);
            $categoryId = $category->fetchColumn();
            $brand->execute([$item[1]]);
            $brandId = $brand->fetchColumn();
            $version->execute([$item[2]]);
            $versionId = $version->fetchColumn();
            if (!$versionId) {
                $versionId = self::lookupId($db, 'versiones', $item[2]);
            }
            $product->execute([$categoryId, $brandId, $versionId, $item[3], $item[4], $item[5], $item[6], $item[7]]);
        }
    }

    private static function seedFootballDesigns(PDO $db): void
    {
        $shirts = require __DIR__ . '/../config/football_shirts.php';
        $conditions = [];
        $parameters = [];
        $expectedImageCount = 0;
        foreach ($shirts as $shirt) {
            $conditions[] = '(c.nombre=? AND d.nombre=? AND d.edicion=?)';
            array_push($parameters, 'Fútbol', $shirt['nombre'], $shirt['edicion']);
            $expectedImageCount += ($shirt['lado'] ?? null) === 'reverso'
                ? 1
                : (isset($shirt['reverso']) ? 2 : 1);
        }
        $check = $db->prepare(
            'SELECT COUNT(DISTINCT d.id) AS design_count,COUNT(i.id) AS image_count
             FROM disenos d
             INNER JOIN categorias c ON c.id=d.categoria_id
             LEFT JOIN diseno_imagenes i ON i.diseno_id=d.id
             WHERE ' . implode(' OR ', $conditions)
        );
        $check->execute($parameters);
        $existingCounts = $check->fetch();
        if ((int) $existingCounts['design_count'] === count($shirts)
            && (int) $existingCounts['image_count'] === $expectedImageCount) {
            return;
        }

        $db->beginTransaction();
        try {
            $findCategory = $db->prepare('SELECT id FROM categorias WHERE nombre=?');
            $insertDesign = $db->prepare('INSERT INTO disenos (categoria_id,nombre,edicion) VALUES (?,?,?)');
            $findDesign = $db->prepare(
                'SELECT id FROM disenos WHERE categoria_id=? AND nombre=? AND edicion=?'
            );
            $insertImage = $db->prepare(
                'INSERT IGNORE INTO diseno_imagenes (diseno_id,lado,ruta) VALUES (?,?,?)'
            );
            $findProduct = $db->prepare('SELECT id FROM productos WHERE nombre=?');
            $findLinkedProduct = $db->prepare(
                'SELECT id FROM productos WHERE diseno_id=? AND version_id=? ORDER BY id LIMIT 1'
            );
            $linkProduct = $db->prepare('UPDATE productos SET diseno_id=? WHERE id=?');

            foreach ($shirts as $shirt) {
                $findCategory->execute(['Fútbol']);
                $categoryId = (int) $findCategory->fetchColumn();
                if ($categoryId === 0) {
                    throw new RuntimeException('No existe la categoría Fútbol para asociar sus diseños.');
                }

                $images = [];
                if (($shirt['lado'] ?? null) === 'reverso') {
                    $images['Dorso'] = $shirt['frente'];
                } else {
                    $images['Frente'] = $shirt['frente'];
                    if (isset($shirt['reverso'])) {
                        $images['Dorso'] = $shirt['reverso'];
                    }
                }

                $frontPath = isset($images['Frente'])
                    ? 'assets/img/camisetas/' . $images['Frente']
                    : null;
                $findDesign->execute([$categoryId, $shirt['nombre'], $shirt['edicion']]);
                $existingDesignId = $findDesign->fetchColumn();
                if ($existingDesignId !== false) {
                    $designId = (int) $existingDesignId;
                } else {
                    $insertDesign->execute([$categoryId, $shirt['nombre'], $shirt['edicion']]);
                    $designId = (int) $db->lastInsertId();
                }

                foreach ($images as $side => $filename) {
                    $path = 'assets/img/camisetas/' . $filename;
                    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                        . str_replace('/', DIRECTORY_SEPARATOR, $path);
                    if (!is_file($absolutePath)) {
                        throw new RuntimeException('No se encontró la imagen configurada: ' . $path);
                    }
                    $insertImage->execute([$designId, $side, $path]);
                }

                foreach ($shirt['productos'] as $footballProduct) {
                    $brandId = self::lookupId($db, 'marcas', $footballProduct['marca']);
                    $versionId = self::lookupId($db, 'versiones', $footballProduct['version']);
                    $findProduct->execute([$footballProduct['nombre']]);
                    $productId = $findProduct->fetchColumn();

                    if ($productId === false) {
                        $findLinkedProduct->execute([$designId, $versionId]);
                        $productId = $findLinkedProduct->fetchColumn();
                    }

                    if ($productId !== false) {
                        $linkProduct->execute([$designId, (int) $productId]);
                    }
                }
            }

            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    private static function seedCollectionDesigns(PDO $db): void
    {
        $collectionDesigns = require __DIR__ . '/../config/collection_designs.php';
        $conditions = [];
        $parameters = [];
        $expectedImageCount = 0;
        foreach ($collectionDesigns as $design) {
            $conditions[] = '(c.nombre=? AND d.nombre=? AND d.edicion=?)';
            array_push($parameters, $design['categoria'], $design['nombre'], $design['edicion']);
            $expectedImageCount += $design['dorso'] === null ? 1 : 2;
        }
        $check = $db->prepare(
            'SELECT COUNT(DISTINCT d.id) AS design_count,COUNT(i.id) AS image_count
             FROM disenos d
             INNER JOIN categorias c ON c.id=d.categoria_id
             LEFT JOIN diseno_imagenes i ON i.diseno_id=d.id
             WHERE ' . implode(' OR ', $conditions)
        );
        $check->execute($parameters);
        $existingCounts = $check->fetch();
        if ((int) $existingCounts['design_count'] === count($collectionDesigns)
            && (int) $existingCounts['image_count'] === $expectedImageCount) {
            return;
        }

        $findCategory = $db->prepare('SELECT id FROM categorias WHERE nombre=?');
        $findDesign = $db->prepare(
            'SELECT id FROM disenos WHERE categoria_id=? AND nombre=? AND edicion=?'
        );
        $insertDesign = $db->prepare('INSERT INTO disenos (categoria_id,nombre,edicion) VALUES (?,?,?)');
        $updateDesign = $db->prepare('UPDATE disenos SET nombre=?,edicion=? WHERE id=?');
        $insertImage = $db->prepare(
            'INSERT IGNORE INTO diseno_imagenes (diseno_id,lado,ruta) VALUES (?,?,?)'
        );

        foreach ($collectionDesigns as $design) {
            $findCategory->execute([$design['categoria']]);
            $categoryId = (int) $findCategory->fetchColumn();
            if ($categoryId === 0) {
                throw new RuntimeException('No existe la categoría ' . $design['categoria'] . ' para asociar sus diseños.');
            }

            $findDesign->execute([$categoryId, $design['nombre'], $design['edicion']]);
            $existingDesignId = $findDesign->fetchColumn();
            if ($existingDesignId === false) {
                $insertDesign->execute([$categoryId, $design['nombre'], $design['edicion']]);
                $designId = (int) $db->lastInsertId();
            } else {
                $designId = (int) $existingDesignId;
                $updateDesign->execute([$design['nombre'], $design['edicion'], $designId]);
            }

            foreach (['Frente' => $design['frente'], 'Dorso' => $design['dorso']] as $side => $path) {
                if ($path === null) {
                    continue;
                }

                $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $path);
                if (!is_file($absolutePath)) {
                    throw new RuntimeException('No se encontró la imagen configurada: ' . $path);
                }
                $insertImage->execute([$designId, $side, $path]);
            }
        }
    }

    private static function seedCollectionProducts(PDO $db): void
    {
        $seedKey = 'colecciones_comprables_v1';
        $checkSeed = $db->prepare('SELECT COUNT(*) FROM catalogo_semillas WHERE clave=?');
        $checkSeed->execute([$seedKey]);
        if ((int) $checkSeed->fetchColumn() > 0) {
            return;
        }

        $prices = [
            'NBA' => 1000,
            'MLB' => 1000,
            'Fórmula 1' => 1200,
        ];
        $sizeNames = ['S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'];
        $sizeQuery = $db->prepare(
            'SELECT id,nombre FROM tallas WHERE nombre IN (' . implode(',', array_fill(0, count($sizeNames), '?')) . ')'
        );
        $sizeQuery->execute($sizeNames);
        $sizes = [];
        foreach ($sizeQuery->fetchAll() as $size) {
            $sizes[$size['nombre']] = (int) $size['id'];
        }
        if (count($sizes) !== count($sizeNames)) {
            throw new RuntimeException('Faltan tallas necesarias para habilitar la compra de las colecciones.');
        }

        $db->beginTransaction();
        try {
            $versionId = self::lookupId($db, 'versiones', 'Fan');
            $brandId = self::lookupId($db, 'marcas', 'Sin definir');
            $findDesign = $db->prepare(
                'SELECT d.id,c.id AS categoria_id
                 FROM disenos d
                 INNER JOIN categorias c ON c.id=d.categoria_id
                 WHERE c.nombre=? AND d.nombre=? AND d.edicion=?'
            );
            $findProduct = $db->prepare('SELECT COUNT(*) FROM productos WHERE diseno_id=?');
            $insertProduct = $db->prepare(
                'INSERT INTO productos
                    (categoria_id,marca_id,version_id,diseno_id,nombre,publico,descripcion,precio,stock,estado)
                 VALUES (?,?,?, ?,?,"General",?,?,?,"Activo")'
            );
            $insertSize = $db->prepare(
                'INSERT INTO producto_tallas (producto_id,talla_id,stock) VALUES (?,?,1)'
            );
            $markSeeded = $db->prepare('INSERT INTO catalogo_semillas (clave) VALUES (?)');

            foreach (require __DIR__ . '/../config/collection_designs.php' as $design) {
                if (!isset($prices[$design['categoria']])) {
                    continue;
                }

                $findDesign->execute([$design['categoria'], $design['nombre'], $design['edicion']]);
                $designRow = $findDesign->fetch();
                if (!$designRow) {
                    throw new RuntimeException(
                        'No se encontró el diseño ' . $design['nombre'] . ' de ' . $design['categoria'] . '.'
                    );
                }

                $designId = (int) $designRow['id'];
                $findProduct->execute([$designId]);
                if ((int) $findProduct->fetchColumn() > 0) {
                    continue;
                }

                $productName = $design['nombre'] . ' · ' . $design['edicion'];
                $description = 'Diseño de referencia de la colección ' . $design['categoria'] . '.';
                $insertProduct->execute([
                    (int) $designRow['categoria_id'],
                    $brandId,
                    $versionId,
                    $designId,
                    $productName,
                    $description,
                    $prices[$design['categoria']],
                    count($sizes),
                ]);
                $productId = (int) $db->lastInsertId();
                foreach ($sizes as $sizeId) {
                    $insertSize->execute([$productId, $sizeId]);
                }
            }

            $markSeeded->execute([$seedKey]);
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    private static function lookupId(PDO $db, string $table, string $name): int
    {
        if (!in_array($table, ['marcas', 'versiones', 'tallas'], true)) {
            throw new InvalidArgumentException('Tabla de catálogo no permitida.');
        }
        if ($table === 'versiones' && !in_array($name, ['Fan', 'Player', 'Infantil', 'Retro'], true)) {
            throw new InvalidArgumentException('Versión no permitida en los datos iniciales.');
        }

        $find = $db->prepare('SELECT id FROM ' . $table . ' WHERE nombre=?');
        $find->execute([$name]);
        $id = $find->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $insert = $db->prepare('INSERT INTO ' . $table . ' (nombre) VALUES (?)');
        $insert->execute([$name]);
        return (int) $db->lastInsertId();
    }

    private static function seedProductSizes(PDO $db): void
    {
        $sizesByVersion = [
            'Player' => ['S', 'M', 'L', 'XL', 'XXL'],
            'Fan' => ['S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'],
            'Retro' => ['S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'],
        ];
        $products = $db->query(
            'SELECT p.id,v.nombre AS version
             FROM productos p
             INNER JOIN versiones v ON v.id=p.version_id
             WHERE p.estado="Activo" AND p.diseno_id IS NOT NULL'
        )->fetchAll();
        $findSizes = $db->prepare('SELECT COUNT(*) FROM producto_tallas WHERE producto_id=?');
        $insertSize = $db->prepare('INSERT INTO producto_tallas (producto_id,talla_id,stock) VALUES (?,?,?)');
        $updateStock = $db->prepare(
            'UPDATE productos
             SET stock=(SELECT COALESCE(SUM(stock),0) FROM producto_tallas WHERE producto_id=?)
             WHERE id=?'
        );

        $db->beginTransaction();
        try {
            foreach ($products as $product) {
                if (!isset($sizesByVersion[$product['version']])) {
                    continue;
                }

                $findSizes->execute([$product['id']]);
                if ((int) $findSizes->fetchColumn() > 0) {
                    continue;
                }

                foreach ($sizesByVersion[$product['version']] as $sizeName) {
                    $sizeId = self::lookupId($db, 'tallas', $sizeName);
                    $insertSize->execute([$product['id'], $sizeId, random_int(1, 3)]);
                }

                $updateStock->execute([$product['id'], $product['id']]);
            }

            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }
}
