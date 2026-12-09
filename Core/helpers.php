<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function render_view(string $view, array $data = [], string $layout = 'layouts/public'): void
{
    $viewFile = __DIR__ . '/../Views/' . $view . '.php';
    $layoutFile = __DIR__ . '/../Views/' . $layout . '.php';
    if (!is_file($viewFile) || !is_file($layoutFile)) {
        throw new RuntimeException('Vista no encontrada: ' . $view);
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $viewFile;
    $content = (string) ob_get_clean();
    require $layoutFile;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function valid_csrf(?string $token): bool
{
    return is_string($token) && hash_equals((string) ($_SESSION['csrf'] ?? ''), $token);
}

function require_admin(): void
{
    $sessionUser = $_SESSION['admin'] ?? null;
    if (!is_array($sessionUser)) {
        header('Location: index.php?route=login');
        exit;
    }

    $userModel = new Usuario();
    $sessionId = filter_var($sessionUser['id'] ?? null, FILTER_VALIDATE_INT);
    $user = $sessionId !== false && $sessionId > 0
        ? $userModel->findById((int) $sessionId)
        : $userModel->findByEmail((string) ($sessionUser['email'] ?? ''));
    if (!$user || $user['estado'] !== 'Activo') {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?route=login');
        exit;
    }

    $_SESSION['admin'] = [
        'id' => (int) $user['id'],
        'email' => $user['email'],
        'nombre' => $user['nombre'],
        'rol' => $user['rol'],
        'es_principal' => (int) $user['es_principal'] === 1,
    ];
}

function require_admin_role(bool $json = false): void
{
    require_admin();
    if (($_SESSION['admin']['rol'] ?? '') === 'Administrador') {
        return;
    }

    if ($json) {
        json_response(['ok' => false, 'mensaje' => 'No tienes permiso para gestionar usuarios.'], 403);
    }
    http_response_code(403);
    exit('No tienes permiso para gestionar usuarios.');
}

function money(float|int|string $value): string
{
    return 'L ' . number_format((float) $value, 2);
}
