<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_once __DIR__ . '/Support/JsonResponse.php';
require_once __DIR__ . '/Support/ApiRequest.php';
require_once __DIR__ . '/Support/ApiAuth.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Models/Product.php';
require_once __DIR__ . '/Models/Inventory.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/ProductController.php';
require_once __DIR__ . '/Router.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$router = new \NerfOps\Api\Router();
$router->get('', function (): void {
    \NerfOps\Api\Support\JsonResponse::send([
        'status' => 'ok',
        'name' => APP_NAME,
        'version' => '1.0',
    ]);
});
$router->get('health', function (): void {
    \NerfOps\Api\Support\JsonResponse::send(['status' => 'ok']);
});

$authController = new \NerfOps\Api\Controllers\AuthController();
$router->post('auth/login', [$authController, 'login']);
$router->get('auth/me', [$authController, 'me']);
$router->post('auth/logout', [$authController, 'logout']);

$productController = new \NerfOps\Api\Controllers\ProductController();
$router->get('products', [$productController, 'index']);
$router->get('products/{id}', [$productController, 'show']);
$router->post('products', [$productController, 'store']);
$router->put('products/{id}', [$productController, 'update']);
$router->patch('products/{id}', [$productController, 'update']);
$router->delete('products/{id}', [$productController, 'destroy']);
$router->post('products/{id}/inventory', [$productController, 'adjustInventory']);
$router->patch('products/{id}/inventory', [$productController, 'adjustInventory']);

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$prefix = rtrim(BASE_URL, '/') . '/api';
$path = $_SERVER['PATH_INFO'] ?? '';
if ($path === '' || $path === '/') {
    $path = is_string($requestUri) && strpos($requestUri, $prefix) === 0
        ? substr($requestUri, strlen($prefix))
        : '';
}
$router->dispatch(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), trim($path, '/'));
