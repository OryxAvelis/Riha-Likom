<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Storage/JsonStorage.php';
require dirname(__DIR__) . '/app/Services/CatalogService.php';
require dirname(__DIR__) . '/app/Services/CartService.php';
require dirname(__DIR__) . '/app/Services/OrderService.php';

$temporaryRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'perfume-smoke-' . bin2hex(random_bytes(6));
$dataDirectory = $temporaryRoot . DIRECTORY_SEPARATOR . 'data';
$storageDirectory = $temporaryRoot . DIRECTORY_SEPARATOR . 'storage';
if (!mkdir($dataDirectory, 0700, true) && !is_dir($dataDirectory)) {
    throw new RuntimeException('Unable to create the temporary test directory.');
}

$storage = new JsonStorage($dataDirectory, $storageDirectory);
$storage->writeMany([
    'products.json' => [[
        'id' => 'smoke-product',
        'slug' => 'smoke-product',
        'name' => 'Smoke Product',
        'brand' => 'Demo',
        'active' => true,
        'variants' => [[
            'id' => 'smoke-variant',
            'sku' => 'SMOKE-1',
            'concentration' => 'Eau de Parfum',
            'sizeMl' => 50,
            'priceCents' => 1000,
            'regularPriceCents' => 1200,
            'stock' => 3,
            'active' => true,
        ]],
    ]],
    'orders.json' => [],
    'inventory-movements.json' => [],
    'settings.json' => [
        'deliveryFeeCents' => 3000,
        'freeDeliveryThresholdCents' => null,
    ],
    'coupons.json' => [],
]);

try {
    $catalog = new CatalogService($storage);
    $cartService = new CartService($storage, $catalog);
    $orders = new OrderService($storage);
    $cart = [];
    $cartService->add($cart, 'smoke-variant', 2);
    $order = $orders->create([
        'name' => 'Smoke Customer',
        'phone' => '0612345678',
        'city' => 'Rabat',
    ], $cart);

    $products = $storage->read('products.json');
    if ($products[0]['variants'][0]['stock'] !== 1) {
        throw new RuntimeException('Checkout did not deduct stock.');
    }

    $orders->updateStatus($order['reference'], 'cancelled');
    $products = $storage->read('products.json');
    $savedOrder = $orders->find($order['reference']);
    $movements = $storage->read('inventory-movements.json');
    if ($products[0]['variants'][0]['stock'] !== 3 || $savedOrder['restocked'] !== true || count($movements) !== 2) {
        throw new RuntimeException('Cancellation did not restore stock exactly once.');
    }

    try {
        $orders->updateStatus($order['reference'], 'cancelled');
        throw new RuntimeException('A repeated cancellation should be rejected.');
    } catch (DomainException) {
    }

    echo "Smoke checks passed.\n";
} finally {
    foreach (['products.json', 'orders.json', 'inventory-movements.json', 'settings.json', 'coupons.json'] as $name) {
        $file = $dataDirectory . DIRECTORY_SEPARATOR . $name;
        if (is_file($file)) {
            unlink($file);
        }
    }
    $lockFile = $storageDirectory . DIRECTORY_SEPARATOR . '.json-store.lock';
    if (is_file($lockFile)) {
        unlink($lockFile);
    }
    if (is_dir($storageDirectory)) {
        rmdir($storageDirectory);
    }
    rmdir($dataDirectory);
    rmdir($temporaryRoot);
}
