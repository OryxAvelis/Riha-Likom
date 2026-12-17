<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int $cents): string
{
    return number_format($cents / 100, 2, ',', ' ') . ' MAD';
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function render_view(string $page, array $data = []): void
{
    $pagePath = dirname(__DIR__) . '/app/Views/pages/' . $page . '.php';
    if (!is_file($pagePath)) {
        throw new RuntimeException('Page view not found.');
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $pagePath;
    $content = (string) ob_get_clean();
    require dirname(__DIR__) . '/app/Views/layouts/main.php';
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        throw new RuntimeException('The form expired. Reload the page and try again.');
    }
}

function admin_auth_configured(): bool
{
    $username = getenv('RIHA_ADMIN_USERNAME');
    $passwordHash = getenv('RIHA_ADMIN_PASSWORD_HASH');
    return is_string($username)
        && trim($username) !== ''
        && is_string($passwordHash)
        && $passwordHash !== ''
        && password_get_info($passwordHash)['algoName'] !== 'unknown';
}

function admin_credential_fingerprint(): string
{
    return hash(
        'sha256',
        (string) getenv('RIHA_ADMIN_USERNAME') . "\0" . (string) getenv('RIHA_ADMIN_PASSWORD_HASH')
    );
}

function admin_session_authenticated(): bool
{
    if (($_SESSION['admin_authenticated'] ?? false) !== true) {
        return false;
    }

    $now = time();
    $authenticatedAt = (int) ($_SESSION['admin_authenticated_at'] ?? 0);
    $lastActivity = (int) ($_SESSION['admin_last_activity'] ?? 0);
    $credentialFingerprint = $_SESSION['admin_credential_fingerprint'] ?? '';
    if (!admin_auth_configured() || !is_string($credentialFingerprint)
        || !hash_equals(admin_credential_fingerprint(), $credentialFingerprint)
        || $authenticatedAt < 1 || $lastActivity < 1
        || $now - $authenticatedAt >= 28800
        || $now - $lastActivity >= 900) {
        unset(
            $_SESSION['admin_authenticated'],
            $_SESSION['admin_authenticated_at'],
            $_SESSION['admin_last_activity'],
            $_SESSION['admin_credential_fingerprint'],
            $_SESSION['csrf_token']
        );
        session_regenerate_id(true);
        return false;
    }

    $_SESSION['admin_last_activity'] = $now;
    return true;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $value = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($value) ? $value : null;
}
