<?php
require_once __DIR__ . '/config.php';

session_set_cookie_params([
    'lifetime' => 60 * 60 * 24 * 30,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

function is_admin(): bool {
    return !empty($_SESSION['admin']);
}

function try_login(string $password): bool {
    if (hash_equals(ADMIN_PASSWORD, $password)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        return true;
    }
    usleep(700000); // slow down password guessing
    return false;
}

function logout(): void {
    $_SESSION = [];
    session_destroy();
}
