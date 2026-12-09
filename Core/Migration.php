<?php
declare(strict_types=1);

final class Migration
{
    public static function run(PDO $db): void
    {
        $statements = [
            'CREATE TABLE IF NOT EXISTS categorias (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL UNIQUE, descripcion VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS marcas (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS versiones (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS tallas (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(30) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS disenos (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, categoria_id INT UNSIGNED NOT NULL, nombre VARCHAR(180) NOT NULL, edicion VARCHAR(100) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_disenos_categoria_nombre_edicion (categoria_id,nombre,edicion), FOREIGN KEY (categoria_id) REFERENCES categorias(id))',
            'CREATE TABLE IF NOT EXISTS diseno_imagenes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, diseno_id INT UNSIGNED NOT NULL, lado ENUM("Frente","Dorso") NOT NULL, ruta VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_diseno_imagen_lado (diseno_id,lado), FOREIGN KEY (diseno_id) REFERENCES disenos(id) ON DELETE CASCADE)',
            'CREATE TABLE IF NOT EXISTS productos (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, categoria_id INT UNSIGNED NOT NULL, marca_id INT UNSIGNED NOT NULL, version_id INT UNSIGNED NOT NULL, diseno_id INT UNSIGNED NULL, nombre VARCHAR(180) NOT NULL, publico VARCHAR(30) NOT NULL, descripcion TEXT NOT NULL, precio DECIMAL(10,2) NOT NULL, stock INT UNSIGNED NOT NULL DEFAULT 0, estado ENUM("Activo","Inactivo") NOT NULL DEFAULT "Activo", created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (categoria_id) REFERENCES categorias(id), FOREIGN KEY (marca_id) REFERENCES marcas(id), FOREIGN KEY (version_id) REFERENCES versiones(id), CONSTRAINT fk_productos_disenos FOREIGN KEY (diseno_id) REFERENCES disenos(id) ON DELETE SET NULL)',
            'CREATE TABLE IF NOT EXISTS producto_tallas (producto_id INT UNSIGNED NOT NULL, talla_id INT UNSIGNED NOT NULL, stock INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (producto_id, talla_id), FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE, FOREIGN KEY (talla_id) REFERENCES tallas(id))',
            'CREATE TABLE IF NOT EXISTS pedidos (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, folio VARCHAR(30) NOT NULL UNIQUE, nombre_cliente VARCHAR(150) NOT NULL, telefono VARCHAR(30) NOT NULL, direccion VARCHAR(255) NOT NULL, ciudad VARCHAR(100) NOT NULL, observaciones TEXT NOT NULL, total DECIMAL(10,2) NOT NULL, anticipo_requerido DECIMAL(10,2) NOT NULL, anticipo_recibido DECIMAL(10,2) NOT NULL DEFAULT 0, saldo_pendiente DECIMAL(10,2) NOT NULL, metodo_pago VARCHAR(30) NULL, estado VARCHAR(40) NOT NULL DEFAULT "Nuevo", created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS pedido_abonos (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, pedido_id INT UNSIGNED NOT NULL, monto DECIMAL(10,2) NOT NULL, metodo_pago VARCHAR(30) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_pedido_abonos_pedido_fecha (pedido_id,created_at), FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE)',
            'CREATE TABLE IF NOT EXISTS pedido_detalles (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, pedido_id INT UNSIGNED NOT NULL, producto_id INT UNSIGNED NULL, talla_id INT UNSIGNED NULL, producto_nombre VARCHAR(180) NOT NULL, talla_nombre VARCHAR(30) NOT NULL, nombre_dorsal VARCHAR(50) NULL, numero_dorsal VARCHAR(3) NULL, parches TINYINT(1) NOT NULL DEFAULT 0, detalle_parches VARCHAR(180) NULL, precio DECIMAL(10,2) NOT NULL, cantidad INT UNSIGNED NOT NULL, FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE, CONSTRAINT fk_pedido_detalles_productos FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL)',
            'CREATE TABLE IF NOT EXISTS usuarios_admin (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL, email VARCHAR(180) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, rol VARCHAR(40) NOT NULL DEFAULT "Administrador", estado ENUM("Activo","Inactivo") NOT NULL DEFAULT "Activo", es_principal TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS catalogo_semillas (clave VARCHAR(100) NOT NULL PRIMARY KEY, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
        ];

        foreach ($statements as $statement) {
            $db->exec($statement);
        }

        self::normalizeVersions($db);
        self::ensureProductDesignRelation($db);
        self::ensureColumn($db, 'pedidos', 'metodo_pago', 'VARCHAR(30) NULL');
        self::ensureColumn($db, 'producto_tallas', 'stock', 'INT UNSIGNED NOT NULL DEFAULT 0');
        self::ensureColumn($db, 'pedido_detalles', 'nombre_dorsal', 'VARCHAR(50) NULL');
        self::ensureColumn($db, 'pedido_detalles', 'numero_dorsal', 'VARCHAR(3) NULL');
        self::ensureColumn($db, 'pedido_detalles', 'parches', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::ensureColumn($db, 'pedido_detalles', 'detalle_parches', 'VARCHAR(180) NULL');
        self::ensureColumn($db, 'usuarios_admin', 'es_principal', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::ensureForeignKey($db, 'pedido_detalles', 'fk_pedido_detalles_tallas', 'FOREIGN KEY (talla_id) REFERENCES tallas(id) ON DELETE SET NULL');
        self::ensureOrderProductRelation($db);
        self::migrateLegacyPayments($db);
        $db->exec(
            'UPDATE pedidos
             SET saldo_pendiente=GREATEST(total-anticipo_recibido,0)
             WHERE saldo_pendiente<>GREATEST(total-anticipo_recibido,0)'
        );
    }

    private static function normalizeVersions(PDO $db): void
    {
        $allowedVersions = ['Fan', 'Player', 'Infantil', 'Retro'];
        $existingVersions = $db->query('SELECT nombre FROM versiones')->fetchAll(PDO::FETCH_COLUMN);
        if (count($existingVersions) === count($allowedVersions)
            && array_diff($existingVersions, $allowedVersions) === []
            && array_diff($allowedVersions, $existingVersions) === []) {
            return;
        }

        $db->beginTransaction();
        try {
            $insertVersion = $db->prepare('INSERT IGNORE INTO versiones (nombre) VALUES (?)');
            foreach ($allowedVersions as $version) {
                $insertVersion->execute([$version]);
            }

            $fanId = (int) $db->query('SELECT id FROM versiones WHERE nombre="Fan"')->fetchColumn();
            $placeholders = implode(',', array_fill(0, count($allowedVersions), '?'));
            $updateProducts = $db->prepare(
                'UPDATE productos p
                 INNER JOIN versiones v ON v.id=p.version_id
                 SET p.version_id=?
                 WHERE v.nombre NOT IN (' . $placeholders . ')'
            );
            $updateProducts->execute(array_merge([$fanId], $allowedVersions));

            $deleteVersions = $db->prepare(
                'DELETE FROM versiones WHERE nombre NOT IN (' . $placeholders . ')'
            );
            $deleteVersions->execute($allowedVersions);
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    private static function migrateLegacyPayments(PDO $db): void
    {
        $db->exec(
            'INSERT INTO pedido_abonos (pedido_id,monto,metodo_pago,created_at)
             SELECT p.id,p.anticipo_recibido,
                    CASE WHEN p.metodo_pago IN ("Transferencia","Efectivo","Otro")
                         THEN p.metodo_pago ELSE "Otro" END,
                    p.created_at
             FROM pedidos p
             WHERE p.anticipo_recibido>0
               AND NOT EXISTS (
                   SELECT 1 FROM pedido_abonos a WHERE a.pedido_id=p.id
               )'
        );
    }

    private static function ensureProductDesignRelation(PDO $db): void
    {
        $column = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = "productos" AND column_name = "diseno_id"'
        );
        $column->execute();
        if ((int) $column->fetchColumn() === 0) {
            $db->exec('ALTER TABLE productos ADD COLUMN diseno_id INT UNSIGNED NULL AFTER version_id');
        }

        $constraint = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE constraint_schema = DATABASE() AND table_name = "productos"
             AND constraint_name = "fk_productos_disenos"'
        );
        $constraint->execute();
        if ((int) $constraint->fetchColumn() === 0) {
            $db->exec(
                'ALTER TABLE productos ADD CONSTRAINT fk_productos_disenos
                 FOREIGN KEY (diseno_id) REFERENCES disenos(id) ON DELETE SET NULL'
            );
        }
    }

    private static function ensureColumn(PDO $db, string $table, string $column, string $definition): void
    {
        $allowedTables = ['producto_tallas', 'pedido_detalles', 'pedidos', 'usuarios_admin'];
        if (!in_array($table, $allowedTables, true)) {
            throw new InvalidArgumentException('Tabla de migración no permitida.');
        }

        $statement = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
        );
        $statement->execute([$table, $column]);
        if ((int) $statement->fetchColumn() === 0) {
            $db->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
        }
    }

    private static function ensureForeignKey(PDO $db, string $table, string $constraint, string $definition): void
    {
        $statement = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE constraint_schema = DATABASE() AND table_name = ? AND constraint_name = ?'
        );
        $statement->execute([$table, $constraint]);
        if ((int) $statement->fetchColumn() === 0) {
            $db->exec('ALTER TABLE ' . $table . ' ADD CONSTRAINT ' . $constraint . ' ' . $definition);
        }
    }

    private static function ensureOrderProductRelation(PDO $db): void
    {
        $constraints = $db->query(
            'SELECT k.constraint_name AS constraint_name,r.delete_rule AS delete_rule
             FROM information_schema.key_column_usage k
             LEFT JOIN information_schema.referential_constraints r
               ON r.constraint_schema=k.constraint_schema
              AND r.constraint_name=k.constraint_name
              AND r.table_name=k.table_name
             WHERE k.constraint_schema=DATABASE()
               AND k.table_name="pedido_detalles"
               AND k.column_name="producto_id"
               AND k.referenced_table_name="productos"'
        )->fetchAll();

        $validConstraintFound = false;
        foreach ($constraints as $constraint) {
            if ($constraint['constraint_name'] === 'fk_pedido_detalles_productos'
                && strtoupper((string) $constraint['delete_rule']) === 'SET NULL') {
                $validConstraintFound = true;
                continue;
            }

            $constraintName = str_replace('`', '``', $constraint['constraint_name']);
            $db->exec('ALTER TABLE pedido_detalles DROP FOREIGN KEY `' . $constraintName . '`');
        }

        $column = $db->prepare(
            'SELECT is_nullable FROM information_schema.columns
             WHERE table_schema=DATABASE() AND table_name="pedido_detalles" AND column_name="producto_id"'
        );
        $column->execute();
        if ($column->fetchColumn() === 'NO') {
            $db->exec('ALTER TABLE pedido_detalles MODIFY COLUMN producto_id INT UNSIGNED NULL');
        }

        if (!$validConstraintFound) {
            $db->exec(
                'ALTER TABLE pedido_detalles
                 ADD CONSTRAINT fk_pedido_detalles_productos
                 FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL'
            );
        }
    }
}
