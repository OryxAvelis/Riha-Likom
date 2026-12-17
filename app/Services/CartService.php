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
            if ($quantity === false || $quantity < 1) {
                $items[] = [
                    'variantId' => (string) $variantId,
                    'quantity' => 0,
                    'product' => null,
                    'variant' => null,
                    'lineTotalCents' => 0,
                    'available' => false,
                    'canAdjust' => false,
                    'unavailableReason' => 'La quantité enregistrée dans le panier est invalide.',
                ];
                continue;
            }

            if ($match === null) {
                $items[] = [
                    'variantId' => (string) $variantId,
                    'quantity' => $quantity,
                    'product' => null,
                    'variant' => null,
                    'lineTotalCents' => 0,
                    'available' => false,
                    'canAdjust' => false,
                    'unavailableReason' => 'Cet article n’est plus dans le catalogue.',
                ];
                continue;
            }

            $product = $match['product'];
            $variant = $match['variant'];
            $available = true;
            $unavailableReason = null;
            if (($product['active'] ?? false) !== true) {
                $available = false;
                $unavailableReason = 'Ce produit a été retiré du catalogue.';
            } elseif (($variant['active'] ?? false) !== true) {
                $available = false;
                $unavailableReason = 'Cette option a été retirée du catalogue.';
            } elseif ((int) $variant['stock'] < 1) {
                $available = false;
                $unavailableReason = 'Cette option est en rupture de stock.';
            } elseif ((int) $variant['stock'] < $quantity) {
                $available = false;
                $unavailableReason = 'La quantité demandée dépasse le stock disponible (' . (int) $variant['stock'] . ' restant(s)).';
            }

            $lineTotal = $available ? (int) $variant['priceCents'] * $quantity : 0;
            if ($available) {
                $subtotalCents += $lineTotal;
                $productSavingsCents += max(0, (int) $variant['regularPriceCents'] - (int) $variant['priceCents']) * $quantity;
            }
            $items[] = [
                'variantId' => (string) $variantId,
                'product' => $product,
                'variant' => $variant,
                'quantity' => $quantity,
                'lineTotalCents' => $lineTotal,
                'available' => $available,
                'canAdjust' => ($product['active'] ?? false) === true
                    && ($variant['active'] ?? false) === true
                    && (int) $variant['stock'] > 0,
                'unavailableReason' => $unavailableReason,
            ];
        }

        $canCheckout = $items !== [];
        foreach ($items as $item) {
            if (!$item['available']) {
                $canCheckout = false;
                break;
            }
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
            'canCheckout' => $canCheckout,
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
