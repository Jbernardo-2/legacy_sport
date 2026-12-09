<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
$route = $_GET['route'] ?? 'catalog';
$store = new StoreController(); $auth = new AuthController(); $panel = new PanelController();
switch ($route) {
    case 'catalog': $store->catalog(); break;
    case 'api/products': $store->products(); break;
    case 'api/orders': $store->order(); break;
    case 'login': $auth->login(); break;
    case 'logout': $auth->logout(); break;
    case 'admin': $panel->dashboard(); break;
    case 'admin/products': $panel->products(); break;
    case 'admin/users': $panel->users(); break;
    case 'admin/orders': $panel->orders(); break;
    case 'api/admin/products/save': $panel->saveProduct(); break;
    case 'api/admin/products/delete': $panel->deleteProduct(); break;
    case 'api/admin/users/save': $panel->saveUser(); break;
    case 'api/admin/users/delete': $panel->deleteUser(); break;
    case 'api/admin/orders/update': $panel->updateOrder(); break;
    case 'api/admin/orders/create': $panel->createOrder(); break;
    case 'api/admin/orders/add-payment': $panel->addOrderPayment(); break;
    case 'api/admin/orders/mark-delivered': $panel->markOrderDelivered(); break;
    case 'api/admin/orders/delete': $panel->deleteOrder(); break;
    default: http_response_code(404); exit('Página no encontrada');
}
