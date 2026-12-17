<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $requestedPath = is_string($requestedPath) ? rawurldecode($requestedPath) : '/';
    $requestedFile = realpath(__DIR__ . $requestedPath);
    $publicRoot = realpath(__DIR__);
    if ($requestedFile !== false
        && $publicRoot !== false
        && str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($requestedFile)
        && strtolower(pathinfo($requestedFile, PATHINFO_EXTENSION)) !== 'php') {
        return false;
    }
}

date_default_timezone_set('UTC');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');

$root = dirname(__DIR__);
require $root . '/app/Storage/JsonStorage.php';
require $root . '/app/helpers.php';
require $root . '/app/Services/CatalogService.php';
require $root . '/app/Services/CartService.php';
require $root . '/app/Services/OrderService.php';
require $root . '/app/Controllers/StorefrontController.php';
require $root . '/app/Controllers/CheckoutController.php';
require $root . '/app/Controllers/AdminController.php';

$storage = new JsonStorage($root . '/data', $root . '/storage');
$catalog = new CatalogService($storage);
$cart = new CartService($storage, $catalog);
$orders = new OrderService($storage);
$controllers = [
    'store' => new StorefrontController($storage, $catalog, $cart, $orders),
    'checkout' => new CheckoutController($storage, $cart, $orders),
    'admin' => new AdminController($storage, $orders),
];

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
if ($path === '/index.php') {
    $path = '/';
}
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    $isAdminPath = $path === '/admin' || str_starts_with($path, '/admin/');
    if ($isAdminPath) {
        header('Cache-Control: no-store, private');
        if (!admin_auth_configured()) {
            http_response_code(503);
            $settings = $storage->read('settings.json');
            render_view('error', [
                'title' => 'Espace administrateur indisponible',
                'message' => 'Configurez RIHA_ADMIN_USERNAME et RIHA_ADMIN_PASSWORD_HASH dans l’environnement PHP pour activer l’accès administrateur.',
                'storeName' => $settings['storeName'] ?? 'Riha Like',
                'cartCount' => array_sum($_SESSION['cart'] ?? []),
                'categories' => [],
                'flashMessage' => null,
            ]);
            exit;
        }
        if ($path !== '/admin/login' && !admin_session_authenticated()) {
            redirect('/admin/login');
        }
    }

    foreach (require $root . '/routes/web.php' as [$routeMethod, $pattern, $controller, $action]) {
        if ($method !== $routeMethod || preg_match($pattern, $path, $matches) !== 1) {
            continue;
        }
        $parameters = array_values(array_filter(
            $matches,
            static fn(string|int $key): bool => is_string($key),
            ARRAY_FILTER_USE_KEY
        ));
        $controllers[$controller]->{$action}(...$parameters);
        exit;
    }

    http_response_code(404);
    $settings = $storage->read('settings.json');
    render_view('not-found', [
        'title' => 'Page introuvable',
        'storeName' => $settings['storeName'] ?? 'Parfum',
        'cartCount' => array_sum($_SESSION['cart'] ?? []),
        'categories' => $storage->read('categories.json'),
        'flashMessage' => take_flash(),
    ]);
} catch (DomainException $exception) {
    flash($exception->getMessage(), 'error');
    redirect('/products');
} catch (Throwable $exception) {
    $logDirectory = $root . '/storage/logs';
    if (!is_dir($logDirectory)) {
        mkdir($logDirectory, 0750, true);
    }
    error_log(gmdate(DATE_ATOM) . ' ' . $exception . PHP_EOL, 3, $logDirectory . '/app.log');
    http_response_code(http_response_code() === 419 ? 419 : 500);
    $settings = $storage->read('settings.json', ['storeName' => 'Parfum']);
    render_view('error', [
        'title' => 'Une erreur est survenue',
        'message' => http_response_code() === 419
            ? 'Le formulaire a expiré. Rechargez la page puis réessayez.'
            : 'La demande n’a pas pu être traitée. Réessayez plus tard.',
        'storeName' => $settings['storeName'] ?? 'Parfum',
        'cartCount' => array_sum($_SESSION['cart'] ?? []),
        'categories' => [],
        'flashMessage' => null,
    ]);
}
