<?php
declare(strict_types=1);

function e($value): string
{
    if (!is_scalar($value) && $value !== null) {
        $value = '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route, string $action = 'index', array $parameters = []): string
{
    $query = array_merge(['route' => $route, 'action' => $action], $parameters);
    return 'index.php?' . http_build_query($query);
}

function redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require dirname(__DIR__) . '/Views/' . $view . '.php';
    $content = ob_get_clean();
    require dirname(__DIR__) . '/Views/layout.php';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($message) ? $message : null;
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
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_POST['csrf_token'] ?? '';

    if (!is_string($sessionToken) || !is_string($requestToken)
        || $sessionToken === '' || !hash_equals($sessionToken, $requestToken)) {
        abort_page(403, 'The form expired or could not be verified. Reload the page and try again.');
    }
}

function require_login(): void
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        flash('error', 'Please sign in to continue.');
        redirect(url('login'));
    }
}

function require_admin(): void
{
    if (($_SESSION['user']['role'] ?? '') !== 'admin') {
        abort_page(403, 'Only an administrator can manage user accounts.');
    }
}

function abort_page(int $status, string $message): void
{
    http_response_code($status);
    render('error', ['message' => $message, 'pageTitle' => 'Request error']);
    exit;
}

function require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        header('Allow: ' . $method);
        abort_page(405, 'This action requires a ' . $method . ' request.');
    }
}

function positive_int($value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $validated = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $validated === false ? null : $validated;
}
