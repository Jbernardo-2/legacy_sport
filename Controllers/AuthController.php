<?php
declare(strict_types=1);

final class AuthController
{
    public function login(): void
    {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!valid_csrf($_POST['csrf'] ?? null)) {
                $error = 'La sesión expiró. Intenta de nuevo.';
            } else {
                $user = (new Usuario())->authenticate(
                    (string) ($_POST['email'] ?? ''),
                    (string) ($_POST['password'] ?? '')
                );
                if ($user !== null) {
                    session_regenerate_id(true);
                    $_SESSION['admin'] = [
                        'id' => (int) $user['id'],
                        'email' => $user['email'],
                        'nombre' => $user['nombre'],
                        'rol' => $user['rol'],
                        'es_principal' => (int) $user['es_principal'] === 1,
                    ];
                    header('Location: index.php?route=admin');
                    exit;
                }
                $error = 'Correo o contraseña incorrectos.';
            }
        }
        render_view('auth/login', ['titulo' => 'Acceso administrativo', 'error' => $error], 'layouts/auth');
    }
    public function logout(): never { $_SESSION = []; session_destroy(); header('Location: index.php?route=login'); exit; }
}
