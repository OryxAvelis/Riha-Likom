<?php
declare(strict_types=1);

final class CheckoutController
{
    public function __construct(
        private readonly JsonStorage $storage,
        private readonly CartService $cartService,
        private readonly OrderService $orders
    ) {
    }

    public function show(): void
    {
        $summary = $this->cartService->details($_SESSION['cart'] ?? []);
        if ($summary['items'] === []) {
            redirect('/cart');
        }
        if (!$summary['canCheckout']) {
            flash('Ajustez ou retirez les articles indisponibles avant de finaliser la commande.', 'error');
            redirect('/cart');
        }
        $_SESSION['checkout_nonce'] = bin2hex(random_bytes(24));
        $this->render('checkout', ['title' => 'Finaliser la commande', 'summary' => $summary]);
    }

    public function submit(): never
    {
        verify_csrf();
        $nonce = (string) ($_POST['checkout_nonce'] ?? '');
        if ($nonce === '' || !hash_equals((string) ($_SESSION['checkout_nonce'] ?? ''), $nonce)) {
            flash('Cette commande a déjà été envoyée ou le formulaire a expiré.', 'error');
            redirect('/checkout');
        }
        unset($_SESSION['checkout_nonce']);

        $customer = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'phone' => preg_replace('/[\s().-]/', '', (string) ($_POST['phone'] ?? '')) ?? '',
            'email' => trim((string) ($_POST['email'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
            'region' => trim((string) ($_POST['region'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'instructions' => trim((string) ($_POST['instructions'] ?? '')),
        ];
        $errors = [];
        if (text_length($customer['name']) < 3) {
            $errors[] = 'Saisissez votre nom complet.';
        }
        if (!preg_match('/^(?:\+212|0)[567]\d{8}$/', $customer['phone'])) {
            $errors[] = 'Saisissez un numéro de téléphone marocain valide.';
        }
        if ($customer['email'] !== '' && !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Saisissez une adresse e-mail valide.';
        }
        if ($customer['city'] === '' || $customer['region'] === '' || text_length($customer['address']) < 8) {
            $errors[] = 'Complétez la ville, la région et l’adresse.';
        }
        if ($errors !== []) {
            $_SESSION['checkout_errors'] = $errors;
            $_SESSION['checkout_values'] = $customer;
            flash(implode(' ', $errors), 'error');
            redirect('/checkout');
        }

        try {
            $order = $this->orders->create($customer, $_SESSION['cart'] ?? [], (string) ($_SESSION['coupon'] ?? ''));
            $_SESSION['cart'] = [];
            unset($_SESSION['coupon'], $_SESSION['checkout_values'], $_SESSION['checkout_errors']);
            redirect('/order/confirmation/' . rawurlencode($order['reference']));
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'error');
            redirect('/cart');
        }
    }

    public function confirmation(string $reference): void
    {
        $order = $this->orders->find($reference);
        if ($order === null) {
            http_response_code(404);
            render_view('not-found', ['title' => 'Commande introuvable', 'storeName' => 'Riha Like', 'cartCount' => 0, 'categories' => [], 'flashMessage' => take_flash()]);
            return;
        }
        $this->render('confirmation', ['title' => 'Commande confirmée', 'order' => $order]);
    }

    public function trackForm(): void
    {
        $this->render('tracking', [
            'title' => 'Suivre ma commande',
            'order' => $_SESSION['tracking_order'] ?? null,
            'values' => $_SESSION['tracking_values'] ?? ['reference' => '', 'phone' => ''],
        ]);
        unset($_SESSION['tracking_order']);
    }

    public function track(): never
    {
        verify_csrf();
        $reference = trim((string) ($_POST['reference'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $_SESSION['tracking_values'] = ['reference' => $reference, 'phone' => $phone];
        $order = $this->orders->track($reference, $phone);
        if ($order === null) {
            flash('Commande introuvable. Vérifiez la référence et le téléphone.', 'error');
        } else {
            $_SESSION['tracking_order'] = $order;
        }
        redirect('/track');
    }

    private function render(string $page, array $data = []): void
    {
        $settings = $this->storage->read('settings.json');
        render_view($page, $data + [
            'storeName' => $settings['storeName'] ?? 'Riha Like',
            'cartCount' => array_sum($_SESSION['cart'] ?? []),
            'categories' => $this->storage->read('categories.json'),
            'flashMessage' => take_flash(),
        ]);
    }
}
