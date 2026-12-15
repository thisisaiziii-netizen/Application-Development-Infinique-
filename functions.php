<?php
require_once __DIR__ . '/../config/database.php';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $path): never {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function require_login(): void {
    if (!current_user()) {
        set_flash('Please log in to continue.', 'warning');
        redirect('login_register.php');
    }
}
function require_admin(): void {
    if (!current_user() || (current_user()['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Access denied. Please sign in with an administrator account.');
    }
}
function set_flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
function get_flash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
function cart_count(): int {
    return array_sum($_SESSION['bag'] ?? []);
}
function product_price(array $product): float {
    return isset($product['sale_price']) && $product['sale_price'] !== null && (float)$product['sale_price'] > 0 && (float)$product['sale_price'] < (float)$product['price']
        ? (float)$product['sale_price'] : (float)$product['price'];
}
function money($amount): string {
    return 'Rs ' . number_format((float)$amount, 2);
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
            http_response_code(419);
            exit('Your form session expired. Please go back and try again.');
        }
    }
}
function image_url(?string $image): string {
    $image = trim((string)$image);
    if ($image === '') return BASE_URL . '/assets/images/placeholder.svg';
    if (preg_match('~^https?://~i', $image)) return $image;
    $clean = ltrim(str_replace('\\', '/', $image), '/');
    if (strpos($clean, 'products/') === 0) {
        return BASE_URL . '/assets/images/products/' . rawurlencode(basename($clean));
    }
    if (is_file(__DIR__ . '/../assets/images/products/' . basename($clean))) {
        return BASE_URL . '/assets/images/products/' . rawurlencode(basename($clean));
    }
    return BASE_URL . '/assets/images/' . rawurlencode(basename($clean));
}

require_once __DIR__.'/pricing.php';
require_once __DIR__.'/commerce.php';
