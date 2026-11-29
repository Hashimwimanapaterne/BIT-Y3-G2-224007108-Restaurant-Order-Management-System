<?php

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route, array $params = []): string
{
    $params['route'] = $route;
    return 'index.php?' . http_build_query($params);
}

function redirect(string $route, array $params = []): void
{
    header('Location: ' . url($route, $params));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submitted) || !is_string($known) || $known === '' || !hash_equals($known, $submitted)) {
        http_response_code(403);
        exit('The request could not be verified. Reload the page and try again.');
    }
}

function render(string $view, array $data = []): void
{
    $viewFile = __DIR__ . '/../Views/' . $view . '.php';

    if (!is_file($viewFile)) {
        throw new RuntimeException('View not found.');
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $viewFile;
    $content = ob_get_clean();
    $pageTitle = $pageTitle ?? 'Restaurant Order Management';
    require __DIR__ . '/../Views/layout.php';
}

function require_manager(): void
{
    if (($_SESSION['user']['role'] ?? '') !== 'manager') {
        http_response_code(403);
        exit('Manager access is required.');
    }
}

function require_order_management(): void
{
    if (!in_array($_SESSION['user']['role'] ?? '', ['manager', 'waiter'], true)) {
        http_response_code(403);
        exit('Order management access is required.');
    }
}

function require_kitchen(): void
{
    if (($_SESSION['user']['role'] ?? '') !== 'kitchen') {
        http_response_code(403);
        exit('Kitchen access is required.');
    }
}

function current_user_id(): int
{
    return (int)($_SESSION['user']['user_id'] ?? 0);
}
