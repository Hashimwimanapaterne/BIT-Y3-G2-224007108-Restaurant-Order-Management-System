<?php

ini_set('display_errors', '0');
error_reporting(E_ALL);

$secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'secure' => $secureCookie,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/Support/helpers.php';
require_once __DIR__ . '/app/Models/UserModel.php';
require_once __DIR__ . '/app/Models/MenuItemModel.php';
require_once __DIR__ . '/app/Models/TableModel.php';
require_once __DIR__ . '/app/Models/OrderModel.php';
require_once __DIR__ . '/app/Controllers/AppController.php';

$routes = [
    'login' => 'login',
    'logout' => 'logout',
    'dashboard' => 'dashboard',
    'profile' => 'profile',
    'profile-save' => 'saveProfile',
    'users' => 'users',
    'user-form' => 'userForm',
    'user-save' => 'saveUser',
    'user-delete' => 'deleteUser',
    'menu-items' => 'menuItems',
    'menu-form' => 'menuForm',
    'menu-save' => 'saveMenuItem',
    'menu-delete' => 'deleteMenuItem',
    'api-menu' => 'apiMenu',
    'tables' => 'tables',
    'table-form' => 'tableForm',
    'table-save' => 'saveTable',
    'table-delete' => 'deleteTable',
    'orders' => 'orders',
    'order-form' => 'orderForm',
    'order-save' => 'saveOrder',
    'order-delete' => 'deleteOrder',
    'preparation-save' => 'savePreparationStatus',
];

$route = $_GET['route'] ?? 'dashboard';
if (!is_string($route) || !isset($routes[$route])) {
    http_response_code(404);
    echo 'Page not found.';
    exit;
}

if ($route === 'login' && !in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$postOnlyRoutes = [
    'logout', 'profile-save', 'user-save', 'user-delete', 'menu-save', 'menu-delete',
    'table-save', 'table-delete', 'order-save', 'order-delete', 'preparation-save',
];
if (in_array($route, $postOnlyRoutes, true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}
if ($route === 'api-menu' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Method not allowed.');
}

if ($route === 'login' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!empty($_SESSION['user'])) {
        redirect('dashboard');
    }
    render('login', ['pageTitle' => 'Sign in']);
    exit;
}

if ($route !== 'login' && empty($_SESSION['user'])) {
    redirect('login');
}

try {
    $controller = new AppController();
    if (!empty($_SESSION['user']) && !$controller->refreshCurrentUser()) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Your account is no longer available. Sign in again.');
        redirect('login');
    }
    $method = $routes[$route];
    $controller->$method();
} catch (PDOException $exception) {
    error_log('Database request failed: ' . $exception->getMessage());
    http_response_code(500);
    if ($route === 'api-menu') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => 'The menu search could not be completed.']);
    } else {
        echo 'The request could not be completed. Check the application database configuration.';
    }
}
