<?php
declare(strict_types=1);

final class AdminController
{
    public function __construct(
        private readonly JsonStorage $storage,
        private readonly OrderService $orders
    ) {
    }

    public function loginForm(): void
    {
        if (admin_session_authenticated()) {
            redirect('/admin');
        }
        $this->render('admin-login', ['title' => 'Connexion propriétaire']);
    }

    public function login(): never
    {
        verify_csrf();
        $now = time();
        if ((int) ($_SESSION['admin_login_lock_until'] ?? 0) > $now) {
            flash('Trop de tentatives. Réessayez dans une minute.', 'error');
            redirect('/admin/login');
        }

        $expectedUsername = getenv('RIHA_ADMIN_USERNAME');
        $passwordHash = getenv('RIHA_ADMIN_PASSWORD_HASH');
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        if (is_string($expectedUsername) && is_string($passwordHash)
            && is_string($username) && is_string($password)
            && hash_equals($expectedUsername, $username)
            && password_verify($password, $passwordHash)) {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token'], $_SESSION['admin_login_attempts'], $_SESSION['admin_login_lock_until']);
            $_SESSION['admin_authenticated'] = true;
            $_SESSION['admin_authenticated_at'] = $now;
            $_SESSION['admin_last_activity'] = $now;
            $_SESSION['admin_credential_fingerprint'] = admin_credential_fingerprint();
            flash('Connexion administrateur réussie.');
            redirect('/admin');
        }

        $attempts = (int) ($_SESSION['admin_login_attempts'] ?? 0) + 1;
        if ($attempts >= 5) {
            $_SESSION['admin_login_lock_until'] = $now + 60;
            unset($_SESSION['admin_login_attempts']);
        } else {
            $_SESSION['admin_login_attempts'] = $attempts;
        }
        flash('Identifiant ou mot de passe incorrect.', 'error');
        redirect('/admin/login');
    }

    public function logout(): never
    {
        verify_csrf();
        unset(
            $_SESSION['admin_authenticated'],
            $_SESSION['admin_authenticated_at'],
            $_SESSION['admin_last_activity'],
            $_SESSION['admin_credential_fingerprint'],
            $_SESSION['csrf_token']
        );
        session_regenerate_id(true);
        flash('Session administrateur fermée.');
        redirect('/admin/login');
    }

    public function dashboard(): void
    {
        $orders = $this->storage->read('orders.json');
        $products = $this->storage->read('products.json');
        $this->render('admin-dashboard', [
            'title' => 'Espace propriétaire',
            'orders' => $orders,
            'activeProducts' => count(array_filter($products, static fn(array $item): bool => ($item['active'] ?? true) === true)),
            'pendingOrders' => count(array_filter($orders, static fn(array $item): bool => in_array($item['status'], ['pending_confirmation', 'confirmed', 'processing'], true))),
        ]);
    }

    public function products(): void
    {
        $this->render('admin-products', [
            'title' => 'Gérer les produits',
            'products' => $this->storage->read('products.json'),
        ]);
    }

    public function productForm(string $id = 'new'): void
    {
        $product = null;
        if ($id !== 'new') {
            foreach ($this->storage->read('products.json') as $item) {
                if ($item['id'] === $id) {
                    $product = $item;
                    break;
                }
            }
            if ($product === null) {
                http_response_code(404);
                $this->render('not-found', ['title' => 'Produit introuvable']);
                return;
            }
        }
        $this->render('admin-product-edit', [
            'title' => $product === null ? 'Ajouter un produit' : 'Modifier un produit',
            'product' => $product,
            'categoriesList' => $this->storage->read('categories.json'),
            'brandsList' => $this->storage->read('brands.json'),
            'scripts' => ['/assets/js/admin-product.js'],
        ]);
    }

    public function saveProduct(): never
    {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $brand = trim((string) ($_POST['brand'] ?? ''));
        $gender = (string) ($_POST['gender'] ?? 'unisexe');
        $description = trim((string) ($_POST['description'] ?? ''));
        $variantsInput = $_POST['variants'] ?? [];
        if (text_length($name) < 2 || $brand === '' || !in_array($gender, ['homme', 'femme', 'unisexe'], true)
            || !is_array($variantsInput) || $variantsInput === []) {
            flash('Complétez le nom, la marque, le genre et au moins une variante.', 'error');
            redirect('/admin/products');
        }

        try {
            $this->storage->withLock(function () use ($name, $brand, $gender, $description, $variantsInput): void {
                $products = $this->storage->read('products.json');
                $id = trim((string) ($_POST['id'] ?? ''));
                $position = null;
                foreach ($products as $index => $product) {
                    if ($product['id'] === $id && $id !== '') {
                        $position = $index;
                        break;
                    }
                }
                $isNew = $position === null;
                $product = $isNew ? [
                    'id' => '',
                    'slug' => '',
                    'categoryIds' => [],
                    'keywords' => [],
                    'imageTone' => 'black',
                    'featured' => false,
                    'newArrival' => false,
                    'popularity' => 50,
                    'active' => true,
                    'variants' => [],
                ] : $products[$position];
                $slug = $this->slug($name);
                foreach ($products as $existing) {
                    if ($existing['id'] !== ($product['id'] ?? '') && $existing['slug'] === $slug) {
                        throw new DomainException('Un autre produit utilise déjà ce nom.');
                    }
                }
                if ($isNew) {
                    $product['id'] = $slug;
                }

                $brandExists = false;
                foreach ($this->storage->read('brands.json') as $knownBrand) {
                    if (($knownBrand['active'] ?? true) && $knownBrand['name'] === $brand) {
                        $brandExists = true;
                        break;
                    }
                }
                if (!$brandExists) {
                    throw new DomainException('Choisissez une marque active.');
                }

                $knownCategories = array_column($this->storage->read('categories.json'), 'id');
                $categoryIds = array_values(array_intersect(
                    is_array($_POST['category_ids'] ?? null) ? $_POST['category_ids'] : [],
                    $knownCategories
                ));
                $variants = [];
                $seenSkus = [];
                $currentVariantIds = array_column($product['variants'], 'id');
                foreach (array_slice($variantsInput, 0, 20, true) as $key => $input) {
                    if (!is_array($input)) {
                        continue;
                    }
                    $sku = strtoupper(trim((string) ($input['sku'] ?? '')));
                    $concentration = trim((string) ($input['concentration'] ?? ''));
                    $size = filter_var($input['size_ml'] ?? null, FILTER_VALIDATE_INT);
                    $price = $this->toCents((string) ($input['price'] ?? ''));
                    $regularPrice = $this->toCents((string) ($input['regular_price'] ?? ''));
                    if ($sku === '' || !in_array($concentration, ['Eau de Parfum', 'Eau de Toilette'], true)
                        || $size === false || $size < 1 || $size > 2000 || $price === null || $regularPrice === null
                        || $regularPrice < $price || in_array($sku, $seenSkus, true)) {
                        throw new DomainException('Vérifiez le SKU, le format et les prix des variantes.');
                    }
                    $seenSkus[] = $sku;
                    foreach ($products as $existingProduct) {
                        foreach ($existingProduct['variants'] as $existingVariant) {
                            if ($existingVariant['sku'] === $sku
                                && !($existingProduct['id'] === $product['id'] && $existingVariant['id'] === ($input['id'] ?? ''))) {
                                throw new DomainException('Ce SKU est déjà utilisé.');
                            }
                        }
                    }
                    $variantId = trim((string) ($input['id'] ?? ''));
                    if ($variantId !== '' && !in_array($variantId, $currentVariantIds, true)) {
                        throw new DomainException('Identifiant de variante invalide.');
                    }
                    if ($variantId === '') {
                        $variantId = $product['id'] . '-' . $this->slug($sku) . '-' . bin2hex(random_bytes(3));
                    }
                    $oldVariant = null;
                    foreach ($product['variants'] as $previous) {
                        if ($previous['id'] === $variantId) {
                            $oldVariant = $previous;
                            break;
                        }
                    }
                    $variants[] = [
                        'id' => $variantId,
                        'sku' => $sku,
                        'concentration' => $concentration,
                        'sizeMl' => $size,
                        'priceCents' => $price,
                        'regularPriceCents' => $regularPrice,
                        'stock' => (int) ($oldVariant['stock'] ?? 0),
                        'active' => isset($input['active']),
                    ];
                }
                if ($variants === []) {
                    throw new DomainException('Ajoutez au moins une variante valide.');
                }
                foreach ($product['variants'] as $previous) {
                    $stillPresent = false;
                    foreach ($variants as $variant) {
                        if ($variant['id'] === $previous['id']) {
                            $stillPresent = true;
                            break;
                        }
                    }
                    if (!$stillPresent) {
                        $previous['active'] = false;
                        $variants[] = $previous;
                    }
                }

                $product['slug'] = $slug;
                $product['name'] = $name;
                $product['brand'] = $brand;
                $product['gender'] = $gender;
                $product['description'] = $description;
                $product['categoryIds'] = $categoryIds;
                $product['active'] = isset($_POST['active']);
                $product['featured'] = isset($_POST['featured']);
                $product['newArrival'] = isset($_POST['new_arrival']);
                $product['variants'] = $variants;
                if ($isNew) {
                    $products[] = $product;
                } else {
                    $products[$position] = $product;
                }
                $this->storage->write('products.json', $products);
            });
            flash('Produit enregistré.');
            redirect('/admin/products');
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'error');
            redirect('/admin/products');
        }
    }

    public function archiveProduct(): never
    {
        verify_csrf();
        $id = (string) ($_POST['id'] ?? '');
        try {
            $this->storage->withLock(function () use ($id): void {
                $products = $this->storage->read('products.json');
                foreach ($products as &$product) {
                    if ($product['id'] === $id) {
                        $product['active'] = false;
                        $this->storage->write('products.json', $products);
                        return;
                    }
                }
                unset($product);
                throw new DomainException('Produit introuvable.');
            });
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'error');
            redirect('/admin/products');
        }
        flash('Produit archivé.');
        redirect('/admin/products');
    }

    public function orders(): void
    {
        $this->render('admin-orders', [
            'title' => 'Commandes',
            'orders' => $this->storage->read('orders.json'),
        ]);
    }

    public function inventory(): void
    {
        $this->render('admin-inventory', [
            'title' => 'Inventaire',
            'products' => $this->storage->read('products.json'),
            'movements' => array_slice(array_reverse($this->storage->read('inventory-movements.json')), 0, 30),
        ]);
    }

    public function settings(): void
    {
        $this->render('admin-settings', [
            'title' => 'Paramètres',
            'settings' => $this->storage->read('settings.json'),
        ]);
    }

    public function customers(): void
    {
        $customers = [];
        foreach ($this->storage->read('orders.json') as $order) {
            $phone = (string) ($order['customer']['phone'] ?? '');
            if ($phone === '') {
                continue;
            }
            $customers[$phone] ??= ['customer' => $order['customer'], 'orders' => [], 'totalCents' => 0];
            $customers[$phone]['orders'][] = $order;
            $customers[$phone]['totalCents'] += (int) $order['grandTotalCents'];
        }
        $this->render('admin-customers', ['title' => 'Clients', 'customers' => array_values($customers)]);
    }

    public function taxonomy(): void
    {
        $this->render('admin-taxonomy', [
            'title' => 'Catégories et marques',
            'categoriesList' => $this->storage->read('categories.json'),
            'brandsList' => $this->storage->read('brands.json'),
        ]);
    }

    public function saveTaxonomy(): never
    {
        verify_csrf();
        $kind = (string) ($_POST['kind'] ?? '');
        $name = trim((string) ($_POST['name'] ?? ''));
        $id = trim((string) ($_POST['id'] ?? ''));
        if (!in_array($kind, ['category', 'brand'], true) || text_length($name) < 2) {
            flash('Saisissez un nom valide.', 'error');
            redirect('/admin/taxonomy');
        }
        $file = $kind === 'category' ? 'categories.json' : 'brands.json';
        try {
            $this->storage->withLock(function () use ($file, $kind, $name, $id): void {
                $entries = $this->storage->read($file);
                $found = false;
                foreach ($entries as &$entry) {
                    if ($entry['id'] === $id && $id !== '') {
                        $entry['name'] = $name;
                        if ($kind === 'category') {
                            $gender = (string) ($_POST['gender'] ?? '');
                            $entry['gender'] = in_array($gender, ['homme', 'femme', 'unisexe'], true) ? $gender : null;
                        }
                        $found = true;
                        break;
                    }
                }
                unset($entry);
                if (!$found) {
                    $newId = $this->slug($name);
                    foreach ($entries as $entry) {
                        if ($entry['id'] === $newId) {
                            throw new DomainException('Cet identifiant existe déjà.');
                        }
                    }
                    $gender = (string) ($_POST['gender'] ?? '');
                    $entries[] = $kind === 'category'
                        ? ['id' => $newId, 'name' => $name, 'gender' => in_array($gender, ['homme', 'femme', 'unisexe'], true) ? $gender : null, 'active' => true]
                        : ['id' => $newId, 'name' => $name, 'active' => true];
                }
                $this->storage->write($file, $entries);
            });
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'error');
            redirect('/admin/taxonomy');
        }
        flash('Catégorie ou marque enregistrée.');
        redirect('/admin/taxonomy');
    }

    public function archiveTaxonomy(): never
    {
        verify_csrf();
        $kind = (string) ($_POST['kind'] ?? '');
        $id = (string) ($_POST['id'] ?? '');
        if (!in_array($kind, ['category', 'brand'], true)) {
            redirect('/admin/taxonomy');
        }
        $file = $kind === 'category' ? 'categories.json' : 'brands.json';
        try {
            $this->storage->withLock(function () use ($file, $id): void {
                $entries = $this->storage->read($file);
                foreach ($entries as &$entry) {
                    if ($entry['id'] === $id) {
                        $entry['active'] = false;
                        $this->storage->write($file, $entries);
                        return;
                    }
                }
                unset($entry);
                throw new DomainException('Élément introuvable.');
            });
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'error');
            redirect('/admin/taxonomy');
        }
        flash('Élément archivé.');
        redirect('/admin/taxonomy');
    }

    public function updateStatus(): never
    {
        verify_csrf();
        try {
            $reference = (string) ($_POST['reference'] ?? '');
            if (isset($_POST['collect_cash'])) {
                $this->orders->collectPayment($reference);
                flash('Encaissement COD enregistré.');
            } else {
                $this->orders->updateStatus($reference, (string) ($_POST['status'] ?? ''));
                flash('Statut de commande mis à jour.');
            }
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'error');
        }
        redirect('/admin/orders');
    }

    public function adjustStock(): never
    {
        verify_csrf();
        $variantId = (string) ($_POST['variant_id'] ?? '');
        $change = filter_var($_POST['change'] ?? null, FILTER_VALIDATE_INT);
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($change === false || $change === 0 || $reason === '') {
            flash('Indiquez un ajustement entier et un motif.', 'error');
            redirect('/admin/inventory');
        }

        try {
            $this->storage->withLock(function () use ($variantId, $change, $reason): void {
                $products = $this->storage->read('products.json');
                $movements = $this->storage->read('inventory-movements.json');
                foreach ($products as $productIndex => $product) {
                    foreach ($product['variants'] as $variantIndex => $variant) {
                        if ($variant['id'] !== $variantId) {
                            continue;
                        }
                        if ((int) $variant['stock'] + $change < 0) {
                            throw new DomainException('Le stock ne peut pas devenir négatif.');
                        }
                        $products[$productIndex]['variants'][$variantIndex]['stock'] += $change;
                        $movements[] = [
                            'id' => bin2hex(random_bytes(8)),
                            'variantId' => $variantId,
                            'sku' => $variant['sku'],
                            'quantityChange' => $change,
                            'reason' => $reason,
                            'reference' => null,
                            'createdAt' => gmdate(DATE_ATOM),
                        ];
                        $this->storage->writeMany([
                            'products.json' => $products,
                            'inventory-movements.json' => $movements,
                        ]);
                        return;
                    }
                }
                throw new DomainException('Variante introuvable.');
            });
            flash('Stock ajusté.');
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'error');
        }
        redirect('/admin/inventory');
    }

    public function saveSettings(): never
    {
        verify_csrf();
        $supportEmail = trim((string) ($_POST['support_email'] ?? ''));
        $supportPhone = trim((string) ($_POST['support_phone'] ?? ''));
        $whatsappNumber = preg_replace('/\D+/', '', (string) ($_POST['whatsapp_number'] ?? '')) ?? '';
        $fee = filter_var($_POST['delivery_fee'] ?? null, FILTER_VALIDATE_INT);
        $thresholdRaw = trim((string) ($_POST['free_threshold'] ?? ''));
        $threshold = $thresholdRaw === '' ? null : filter_var($thresholdRaw, FILTER_VALIDATE_INT);
        if (($supportEmail !== '' && filter_var($supportEmail, FILTER_VALIDATE_EMAIL) === false)
            || ($supportPhone !== '' && preg_match('/^\+?[\d\s().-]{8,24}$/', $supportPhone) !== 1)
            || ($whatsappNumber !== '' && (strlen($whatsappNumber) < 8 || strlen($whatsappNumber) > 15))) {
            flash('Vérifiez l’adresse e-mail et les numéros de contact.', 'error');
            redirect('/admin/settings');
        }
        if ($fee === false || $fee < 0 || ($thresholdRaw !== '' && ($threshold === false || $threshold < 0))) {
            flash('Les frais et seuils doivent être des montants entiers en centimes positifs.', 'error');
            redirect('/admin/settings');
        }
        $settings = $this->storage->read('settings.json');
        $settings['storeName'] = trim((string) ($_POST['store_name'] ?? 'Riha Like')) ?: 'Riha Like';
        $settings['supportEmail'] = $supportEmail;
        $settings['supportPhone'] = $supportPhone;
        $settings['whatsappNumber'] = $whatsappNumber;
        $settings['deliveryFeeCents'] = $fee;
        $settings['freeDeliveryThresholdCents'] = $threshold;
        $settings['lowStockThreshold'] = max(0, (int) ($_POST['low_stock_threshold'] ?? 5));
        $this->storage->write('settings.json', $settings);
        flash('Paramètres enregistrés.');
        redirect('/admin/settings');
    }

    private function render(string $page, array $data = []): void
    {
        $settings = $this->storage->read('settings.json');
        render_view($page, $data + [
            'storeName' => $settings['storeName'] ?? 'Riha Like',
            'cartCount' => array_sum($_SESSION['cart'] ?? []),
            'categories' => $this->storage->read('categories.json'),
            'flashMessage' => take_flash(),
            'adminPage' => $page !== 'admin-login',
        ]);
    }

    private function slug(string $value): string
    {
        if (function_exists('iconv')) {
            $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($transliterated !== false) {
                $value = $transliterated;
            }
        }
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-'));
        return $slug !== '' ? $slug : 'product-' . bin2hex(random_bytes(4));
    }

    private function toCents(string $value): ?int
    {
        $value = trim($value);
        if (!preg_match('/^\d+(?:[.,]\d{1,2})?$/', $value)) {
            return null;
        }
        return (int) round((float) str_replace(',', '.', $value) * 100);
    }
}
