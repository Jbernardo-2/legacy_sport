<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
session_start();

require_once __DIR__ . '/../Core/helpers.php';
require_once __DIR__ . '/../Core/Database.php';
require_once __DIR__ . '/../Core/Migration.php';
require_once __DIR__ . '/../Core/Seeder.php';
Migration::run(Database::connection());
Seeder::run(Database::connection());
require_once __DIR__ . '/../Models/Producto.php';
require_once __DIR__ . '/../Models/Categoria.php';
require_once __DIR__ . '/../Models/Pedido.php';
require_once __DIR__ . '/../Models/Usuario.php';
require_once __DIR__ . '/../Controllers/StoreController.php';
require_once __DIR__ . '/../Controllers/AuthController.php';
require_once __DIR__ . '/../Controllers/PanelController.php';
