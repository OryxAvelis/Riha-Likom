<?php
declare(strict_types=1);

final class OrderService
{
    private const TRANSITIONS = [
        'pending_confirmation' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    public function __construct(private readonly JsonStorage $storage)
    {
    }

    public function create(array $customer, array $cart, string $couponCode = ''): array
    {
        return $this->storage->withLock(function () use ($customer, $cart, $couponCode): array {
            $products = $this->storage->read('products.json');
            $orders = $this->storage->read('orders.json');
            $settings = $this->storage->read('settings.json');
            $coupons = $this->storage->read('coupons.json');
            $items = [];
            $subtotalCents = 0;
            $productSavingsCents = 0;

            foreach ($cart as $variantId => $quantity) {
                $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 1 || $quantity > 99) {
                    throw new DomainException('The cart contains an invalid quantity.');
                }
                $found = null;
                foreach ($products as $productIndex => $product) {
                    foreach ($product['variants'] as $variantIndex => $variant) {
                        if ($variant['id'] === $variantId) {
                            $found = [$productIndex, $variantIndex, $product, $variant];
                            break 2;
                        }
                    }
                }
                if ($found === null) {
                    throw new DomainException('A product in your cart is no longer available.');
                }

                [$productIndex, $variantIndex, $product, $variant] = $found;
                if (($product['active'] ?? false) !== true || ($variant['active'] ?? false) !== true
                    || (int) $variant['stock'] < $quantity) {
                    throw new DomainException('A product in your cart no longer has enough stock.');
                }
                $lineTotal = (int) $variant['priceCents'] * $quantity;
                $subtotalCents += $lineTotal;
                $productSavingsCents += max(0, (int) $variant['regularPriceCents'] - (int) $variant['priceCents']) * $quantity;
                $items[] = [
                    'productId' => $product['id'],
                    'variantId' => $variant['id'],
                    'productName' => $product['name'],
                    'brand' => $product['brand'],
                    'sku' => $variant['sku'],
                    'concentration' => $variant['concentration'],
                    'sizeMl' => (int) $variant['sizeMl'],
                    'quantity' => $quantity,
                    'unitPriceCents' => (int) $variant['priceCents'],
                    'regularPriceCents' => (int) $variant['regularPriceCents'],
                    'lineTotalCents' => $lineTotal,
                ];
                $products[$productIndex]['variants'][$variantIndex]['stock'] -= $quantity;
            }

            if ($items === []) {
                throw new DomainException('Your cart is empty.');
            }

            $coupon = $this->findCoupon($coupons, $couponCode, $subtotalCents);
            $couponDiscountCents = $coupon['discountCents'] ?? 0;
            $deliveryFeeCents = $settings['freeDeliveryThresholdCents'] !== null
                && $subtotalCents >= (int) $settings['freeDeliveryThresholdCents']
                ? 0
                : (int) $settings['deliveryFeeCents'];
            $reference = 'PF-' . strtoupper(bin2hex(random_bytes(8)));
            $order = [
                'id' => $reference,
                'reference' => $reference,
                'customer' => $customer,
                'items' => $items,
                'subtotalCents' => $subtotalCents,
                'productSavingsCents' => $productSavingsCents,
                'couponCode' => $coupon['code'] ?? null,
                'couponDiscountCents' => $couponDiscountCents,
                'deliveryFeeCents' => $deliveryFeeCents,
                'grandTotalCents' => max(0, $subtotalCents - $couponDiscountCents + $deliveryFeeCents),
                'paymentMethod' => 'Cash on Delivery',
                'paymentStatus' => 'pending_collection',
                'status' => 'pending_confirmation',
                'restocked' => false,
                'createdAt' => gmdate(DATE_ATOM),
                'updatedAt' => gmdate(DATE_ATOM),
            ];

            $movements = $this->storage->read('inventory-movements.json');
            foreach ($items as $item) {
                $movements[] = [
                    'id' => bin2hex(random_bytes(8)),
                    'variantId' => $item['variantId'],
                    'sku' => $item['sku'],
                    'quantityChange' => -$item['quantity'],
                    'reason' => 'Order placed',
                    'reference' => $reference,
                    'createdAt' => gmdate(DATE_ATOM),
                ];
            }
            array_unshift($orders, $order);
            $this->storage->writeMany([
                'products.json' => $products,
                'orders.json' => $orders,
                'inventory-movements.json' => $movements,
            ]);
            return $order;
        });
    }

    public function find(string $reference): ?array
    {
        foreach ($this->storage->read('orders.json') as $order) {
            if (strcasecmp((string) $order['reference'], $reference) === 0) {
                return $order;
            }
        }
        return null;
    }

    public function track(string $reference, string $phone): ?array
    {
        $normalizePhone = static fn(string $value): string => preg_replace('/[\s().-]/', '', $value) ?? '';
        foreach ($this->storage->read('orders.json') as $order) {
            if (strcasecmp((string) $order['reference'], trim($reference)) === 0
                && $normalizePhone((string) ($order['customer']['phone'] ?? '')) === $normalizePhone($phone)) {
                return $order;
            }
        }
        return null;
    }

    public function updateStatus(string $reference, string $nextStatus): array
    {
        return $this->storage->withLock(function () use ($reference, $nextStatus): array {
            $orders = $this->storage->read('orders.json');
            $products = $this->storage->read('products.json');
            $movements = $this->storage->read('inventory-movements.json');
            foreach ($orders as $orderIndex => $order) {
                if (strcasecmp((string) $order['reference'], $reference) !== 0) {
                    continue;
                }
                if (!in_array($nextStatus, self::TRANSITIONS[$order['status']] ?? [], true)) {
                    throw new DomainException('That order status transition is not allowed.');
                }
                if (in_array($nextStatus, ['cancelled', 'returned'], true) && empty($order['restocked'])) {
                    foreach ($order['items'] as $item) {
                        $foundVariant = null;
                        foreach ($products as $productIndex => $product) {
                            foreach ($product['variants'] as $variantIndex => $variant) {
                                if ($variant['id'] !== $item['variantId']) {
                                    continue;
                                }
                                $foundVariant = [$productIndex, $variantIndex, $variant];
                                break 2;
                            }
                        }
                        if ($foundVariant === null) {
                            throw new DomainException('A product variant for this order is missing; stock was not restored.');
                        }
                        [$productIndex, $variantIndex, $variant] = $foundVariant;
                        $products[$productIndex]['variants'][$variantIndex]['stock'] += (int) $item['quantity'];
                        $movements[] = [
                            'id' => bin2hex(random_bytes(8)),
                            'variantId' => $variant['id'],
                            'sku' => $variant['sku'],
                            'quantityChange' => (int) $item['quantity'],
                            'reason' => $nextStatus === 'cancelled' ? 'Order cancelled' : 'Return accepted',
                            'reference' => $order['reference'],
                            'createdAt' => gmdate(DATE_ATOM),
                        ];
                    }
                    $order['restocked'] = true;
                }
                if ($nextStatus === 'cancelled' && $order['paymentStatus'] === 'pending_collection') {
                    $order['paymentStatus'] = 'cancelled';
                } elseif ($nextStatus === 'returned') {
                    $order['paymentStatus'] = $order['paymentStatus'] === 'collected' ? 'refunded' : 'cancelled';
                }
                $order['status'] = $nextStatus;
                $order['updatedAt'] = gmdate(DATE_ATOM);
                $orders[$orderIndex] = $order;
                $updated = $order;
                $this->storage->writeMany([
                    'products.json' => $products,
                    'orders.json' => $orders,
                    'inventory-movements.json' => $movements,
                ]);
                return $updated;
            }
            throw new DomainException('Order not found.');
        });
    }

    public function collectPayment(string $reference): array
    {
        return $this->storage->withLock(function () use ($reference): array {
            $orders = $this->storage->read('orders.json');
            foreach ($orders as $orderIndex => $order) {
                if (strcasecmp((string) $order['reference'], $reference) !== 0) {
                    continue;
                }
                if ($order['status'] !== 'delivered' || $order['paymentStatus'] !== 'pending_collection') {
                    throw new DomainException('Cash can be recorded only after delivery.');
                }
                $order['paymentStatus'] = 'collected';
                $order['updatedAt'] = gmdate(DATE_ATOM);
                $orders[$orderIndex] = $order;
                $updated = $order;
                $this->storage->write('orders.json', $orders);
                return $updated;
            }
            throw new DomainException('Order not found.');
        });
    }

    private function findCoupon(array $coupons, string $code, int $subtotalCents): ?array
    {
        if ($code === '') {
            return null;
        }
        foreach ($coupons as $coupon) {
            if (strcasecmp((string) $coupon['code'], $code) !== 0
                || $subtotalCents < (int) $coupon['minimumCents']) {
                continue;
            }
            $discount = $coupon['type'] === 'percentage'
                ? (int) floor($subtotalCents * (int) $coupon['value'] / 100)
                : (int) $coupon['valueCents'];
            return $coupon + ['discountCents' => min($subtotalCents, $discount)];
        }
        return null;
    }
}
