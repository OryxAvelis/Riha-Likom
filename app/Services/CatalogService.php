<?php
declare(strict_types=1);

final class CatalogService
{
    public function __construct(private readonly JsonStorage $storage)
    {
    }

    public function products(array $filters = []): array
    {
        $products = array_values(array_filter(
            $this->storage->read('products.json'),
            static fn(array $product): bool => ($product['active'] ?? true) === true
        ));

        $query = $this->normalize((string) ($filters['q'] ?? ''));
        if ($query !== '') {
            $products = array_values(array_filter($products, function (array $product) use ($query): bool {
                $fields = array_merge(
                    [$product['name'] ?? '', $product['brand'] ?? '', $product['description'] ?? ''],
                    $product['keywords'] ?? [],
                    array_column($product['variants'] ?? [], 'sku')
                );
                foreach ($fields as $field) {
                    if (str_contains($this->normalize((string) $field), $query)) {
                        return true;
                    }
                }
                return false;
            }));
        }

        foreach (['brand', 'gender'] as $field) {
            $value = (string) ($filters[$field] ?? '');
            if ($value !== '') {
                $products = array_values(array_filter(
                    $products,
                    static fn(array $product): bool => ($product[$field] ?? '') === $value
                ));
            }
        }

        $category = (string) ($filters['category'] ?? '');
        if ($category !== '') {
            $products = array_values(array_filter(
                $products,
                static fn(array $product): bool => in_array($category, $product['categoryIds'] ?? [], true)
            ));
        }

        $concentration = (string) ($filters['concentration'] ?? '');
        $size = (int) ($filters['size'] ?? 0);
        $minimumPrice = is_numeric($filters['minPrice'] ?? null)
            ? (int) round((float) $filters['minPrice'] * 100)
            : null;
        $maximumPrice = is_numeric($filters['maxPrice'] ?? null)
            ? (int) round((float) $filters['maxPrice'] * 100)
            : null;
        $availableOnly = ($filters['available'] ?? '') === '1';
        foreach ($products as &$product) {
            $product['variants'] = array_values(array_filter(
                $product['variants'] ?? [],
                static function (array $variant) use ($concentration, $size, $minimumPrice, $maximumPrice, $availableOnly): bool {
                    $price = (int) $variant['priceCents'];
                    return ($variant['active'] ?? true) === true
                        && ($concentration === '' || $variant['concentration'] === $concentration)
                        && ($size === 0 || (int) $variant['sizeMl'] === $size)
                        && ($minimumPrice === null || $price >= $minimumPrice)
                        && ($maximumPrice === null || $price <= $maximumPrice)
                        && (!$availableOnly || (int) $variant['stock'] > 0);
                }
            ));
        }
        unset($product);
        $products = array_values(array_filter($products, static fn(array $product): bool => $product['variants'] !== []));

        $sort = (string) ($filters['sort'] ?? 'popular');
        usort($products, static function (array $left, array $right) use ($sort): int {
            $leftPrice = min(array_column($left['variants'], 'priceCents'));
            $rightPrice = min(array_column($right['variants'], 'priceCents'));
            return match ($sort) {
                'price-asc' => $leftPrice <=> $rightPrice,
                'price-desc' => $rightPrice <=> $leftPrice,
                'name' => strcasecmp($left['name'], $right['name']),
                'newest' => ((int) ($right['newArrival'] ?? false)) <=> ((int) ($left['newArrival'] ?? false)),
                default => (int) ($right['popularity'] ?? 0) <=> (int) ($left['popularity'] ?? 0),
            };
        });

        return $products;
    }

    public function product(string $slug): ?array
    {
        foreach ($this->storage->read('products.json') as $product) {
            if (($product['slug'] ?? '') === $slug && ($product['active'] ?? true) === true) {
                return $product;
            }
        }
        return null;
    }

    public function variant(string $variantId): ?array
    {
        foreach ($this->storage->read('products.json') as $product) {
            foreach ($product['variants'] ?? [] as $variant) {
                if (($variant['id'] ?? '') === $variantId) {
                    return ['product' => $product, 'variant' => $variant];
                }
            }
        }
        return null;
    }

    public function categories(): array
    {
        return array_values(array_filter(
            $this->storage->read('categories.json'),
            static fn(array $item): bool => ($item['active'] ?? true) === true
        ));
    }

    public function brands(): array
    {
        return array_values(array_filter(
            $this->storage->read('brands.json'),
            static fn(array $item): bool => ($item['active'] ?? true) === true
        ));
    }

    private function normalize(string $value): string
    {
        $value = trim(function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value));
        if (function_exists('iconv')) {
            $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($normalized !== false) {
                return $normalized;
            }
        }
        return $value;
    }
}
