<?php
declare(strict_types=1);

final class CartService
{
    public function __construct(
        private readonly JsonStorage $storage,
        private readonly CatalogService $catalog
    ) {
    }

    public function details(array $cart): array
    {
        $products = $this->storage->read('products.json');
        $items = [];
        $subtotalCents = 0;
        $productSavingsCents = 0;

        foreach ($cart as $variantId => $quantity) {
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            $match = $this->findVariant($products, (string) $variantId);
            if ($quantity === false || $quantity < 1 || $match === null) {
                continue;
            }
            $variant = $match['variant'];
            $lineTotal = (int) $variant['priceCents'] * $quantity;
            $lineSavings = max(0, (int) $variant['regularPriceCents'] - (int) $variant['priceCents']) * $quantity;
            $subtotalCents += $lineTotal;
            $productSavingsCents += $lineSavings;
            $items[] = [
                'product' => $match['product'],
                'variant' => $variant,
                'quantity' => $quantity,
                'lineTotalCents' => $lineTotal,
            ];
        }

        $coupon = $this->coupon((string) ($_SESSION['coupon'] ?? ''), $subtotalCents);
        $discountCents = $coupon['discountCents'] ?? 0;
        $settings = $this->storage->read('settings.json');
        $deliveryFeeCents = $subtotalCents === 0
            || ($settings['freeDeliveryThresholdCents'] !== null
                && $subtotalCents >= (int) $settings['freeDeliveryThresholdCents'])
            ? 0
            : (int) $settings['deliveryFeeCents'];

        return [
            'items' => $items,
            'subtotalCents' => $subtotalCents,
            'productSavingsCents' => $productSavingsCents,
            'coupon' => $coupon,
            'couponDiscountCents' => $discountCents,
            'deliveryFeeCents' => $deliveryFeeCents,
            'grandTotalCents' => max(0, $subtotalCents - $discountCents + $deliveryFeeCents),
            'quantity' => array_sum(array_column($items, 'quantity')),
        ];
    }

    public function add(array &$cart, string $variantId, int $quantity): void
    {
        $match = $this->catalog->variant($variantId);
        if ($match === null || ($match['product']['active'] ?? false) !== true
            || ($match['variant']['active'] ?? false) !== true) {
            throw new DomainException('That product option is no longer available.');
        }
        $next = (int) ($cart[$variantId] ?? 0) + $quantity;
        if ($quantity < 1 || $quantity > 99 || $next > 99 || $next > (int) $match['variant']['stock']) {
            throw new DomainException('The requested quantity is not available.');
        }
        $cart[$variantId] = $next;
    }

    private function coupon(string $code, int $subtotalCents): ?array
    {
        if ($code === '') {
            return null;
        }
        foreach ($this->storage->read('coupons.json') as $coupon) {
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

    private function findVariant(array $products, string $variantId): ?array
    {
        foreach ($products as $product) {
            foreach ($product['variants'] ?? [] as $variant) {
                if (($variant['id'] ?? '') === $variantId) {
                    return ['product' => $product, 'variant' => $variant];
                }
            }
        }
        return null;
    }
}
