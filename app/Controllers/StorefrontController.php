<?php
declare(strict_types=1);

final class StorefrontController
{
    public function __construct(
        private readonly JsonStorage $storage,
        private readonly CatalogService $catalog,
        private readonly CartService $cartService,
        private readonly OrderService $orders
    ) {
    }

    public function home(): void
    {
        $products = $this->catalog->products();
        $this->render('home', [
            'title' => 'Accueil',
            'featured' => array_values(array_filter($products, static fn(array $item): bool => ($item['featured'] ?? false) === true)),
            'categories' => $this->catalog->categories(),
        ]);
    }

    public function catalog(): void
    {
        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'category' => (string) ($_GET['category'] ?? ''),
            'brand' => (string) ($_GET['brand'] ?? ''),
            'gender' => (string) ($_GET['gender'] ?? ''),
            'concentration' => (string) ($_GET['concentration'] ?? ''),
            'size' => (string) ($_GET['size'] ?? ''),
            'minPrice' => (string) ($_GET['minPrice'] ?? ''),
            'maxPrice' => (string) ($_GET['maxPrice'] ?? ''),
            'available' => (string) ($_GET['available'] ?? ''),
            'sort' => (string) ($_GET['sort'] ?? 'popular'),
        ];
        $this->render('catalog', [
            'title' => 'Tous les parfums',
            'products' => $this->catalog->products($filters),
            'filters' => $filters,
            'categories' => $this->catalog->categories(),
            'brands' => $this->catalog->brands(),
        ]);
    }

    public function product(string $slug): void
    {
        $product = $this->catalog->product($slug);
        if ($product === null) {
            http_response_code(404);
            $this->render('not-found', ['title' => 'Produit introuvable']);
            return;
        }

        $variants = array_values(array_filter(
            $product['variants'],
            static fn(array $variant): bool => ($variant['active'] ?? true) === true
        ));
        $selectedId = (string) ($_GET['variant'] ?? '');
        $selected = null;
        foreach ($variants as $variant) {
            if ($variant['id'] === $selectedId) {
                $selected = $variant;
                break;
            }
        }
        $selected ??= $variants[0] ?? null;

        $related = array_values(array_filter(
            $this->catalog->products(),
            static fn(array $item): bool => $item['id'] !== $product['id']
                && count(array_intersect($item['categoryIds'] ?? [], $product['categoryIds'] ?? [])) > 0
        ));
        $this->render('product', [
            'title' => $product['name'],
            'product' => $product,
            'variants' => $variants,
            'selected' => $selected,
            'related' => array_slice($related, 0, 4),
        ]);
    }

    public function category(string $categoryId): void
    {
        $category = null;
        foreach ($this->catalog->categories() as $item) {
            if ($item['id'] === $categoryId) {
                $category = $item;
                break;
            }
        }
        if ($category === null) {
            http_response_code(404);
            $this->render('not-found', ['title' => 'Catégorie introuvable']);
            return;
        }
        $this->render('catalog', [
            'title' => $category['name'],
            'products' => $this->catalog->products(['category' => $categoryId]),
            'filters' => ['category' => $categoryId, 'sort' => 'popular'],
            'categories' => $this->catalog->categories(),
            'brands' => $this->catalog->brands(),
        ]);
    }

    public function categories(): void
    {
        $this->render('categories', [
            'title' => 'Catégories',
            'categories' => $this->catalog->categories(),
        ]);
    }

    public function brands(): void
    {
        $this->render('brands', [
            'title' => 'Marques',
            'brands' => $this->catalog->brands(),
        ]);
    }

    public function brand(string $brandId): void
    {
        $brand = null;
        foreach ($this->catalog->brands() as $item) {
            if ($item['id'] === $brandId) {
                $brand = $item;
                break;
            }
        }
        if ($brand === null) {
            http_response_code(404);
            $this->render('not-found', ['title' => 'Marque introuvable']);
            return;
        }
        $this->render('catalog', [
            'title' => $brand['name'],
            'products' => $this->catalog->products(['brand' => $brand['name']]),
            'filters' => ['brand' => $brand['name'], 'sort' => 'popular'],
            'categories' => $this->catalog->categories(),
            'brands' => $this->catalog->brands(),
        ]);
    }

    public function cart(): void
    {
        $this->render('cart', [
            'title' => 'Panier',
            'summary' => $this->cartService->details($_SESSION['cart'] ?? []),
        ]);
    }

    public function wishlist(): void
    {
        $products = [];
        foreach ($_SESSION['wishlist'] ?? [] as $slug) {
            $product = $this->catalog->product((string) $slug);
            if ($product !== null) {
                $products[] = $product;
            }
        }
        $this->render('wishlist', ['title' => 'Ma liste', 'products' => $products]);
    }

    public function toggleWishlist(): never
    {
        verify_csrf();
        $slug = (string) ($_POST['slug'] ?? '');
        $product = $this->catalog->product($slug);
        if ($product !== null) {
            $_SESSION['wishlist'] ??= [];
            if (in_array($slug, $_SESSION['wishlist'], true)) {
                $_SESSION['wishlist'] = array_values(array_diff($_SESSION['wishlist'], [$slug]));
            } else {
                $_SESSION['wishlist'][] = $slug;
            }
        }
        redirect($this->safeReturn((string) ($_POST['return_to'] ?? '/wishlist')));
    }

    public function addToCart(): never
    {
        verify_csrf();
        $_SESSION['cart'] ??= [];
        try {
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($quantity === false) {
                throw new DomainException('Choose a valid quantity.');
            }
            $this->cartService->add(
                $_SESSION['cart'],
                (string) ($_POST['variant_id'] ?? ''),
                $quantity
            );
            flash('Ajouté au panier.');
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'error');
        }
        redirect($this->safeReturn((string) ($_POST['return_to'] ?? '/products')));
    }

    public function updateCart(): never
    {
        verify_csrf();
        $variantId = (string) ($_POST['variant_id'] ?? '');
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $match = $this->catalog->variant($variantId);
        if ($match === null || $quantity === false || $quantity < 1 || $quantity > 99
            || $quantity > (int) $match['variant']['stock']) {
            flash('Quantité invalide ou stock insuffisant.', 'error');
        } else {
            $_SESSION['cart'][$variantId] = $quantity;
            flash('Panier mis à jour.');
        }
        redirect('/cart');
    }

    public function removeFromCart(): never
    {
        verify_csrf();
        unset($_SESSION['cart'][(string) ($_POST['variant_id'] ?? '')]);
        redirect('/cart');
    }

    public function applyCoupon(): never
    {
        verify_csrf();
        $code = strtoupper(trim((string) ($_POST['coupon'] ?? '')));
        $_SESSION['coupon'] = $code;
        $summary = $this->cartService->details($_SESSION['cart'] ?? []);
        if ($summary['coupon'] === null) {
            unset($_SESSION['coupon']);
            flash('Code promotionnel invalide ou panier inférieur au minimum.', 'error');
        } else {
            flash('Code promotionnel appliqué.');
        }
        redirect('/cart');
    }

    public function page(string $page): void
    {
        $pages = [
            'about' => ['À propos', 'Nous proposons une sélection de parfums et une expérience d’achat simple, avec livraison au Maroc et paiement à la réception.'],
            'contact' => ['Contact', 'Contactez la boutique avec l’un des moyens configurés ci-dessous. Aucun formulaire de message n’est envoyé par cette démonstration.'],
            'information' => ['Informations et confidentialité', 'Informations sur les données utilisées par cette boutique de démonstration.'],
        ];
        [$title, $copy] = $pages[$page] ?? $pages['information'];
        $data = ['title' => $title, 'copy' => $copy];
        if ($page === 'contact') {
            $data['contactOptions'] = $this->storage->read('settings.json');
        } elseif ($page === 'information') {
            $data['privacyNotice'] = true;
        }
        $this->render('content', $data);
    }

    private function render(string $page, array $data = []): void
    {
        $settings = $this->storage->read('settings.json');
        $cartCount = array_sum($_SESSION['cart'] ?? []);
        render_view($page, $data + [
            'storeName' => $settings['storeName'] ?? 'Riha Like',
            'cartCount' => $cartCount,
            'categories' => $data['categories'] ?? $this->catalog->categories(),
            'flashMessage' => take_flash(),
        ]);
    }

    private function safeReturn(string $path): string
    {
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')
            || preg_match('/[\r\n]/', $path) === 1) {
            return '/products';
        }
        return $path;
    }
}
