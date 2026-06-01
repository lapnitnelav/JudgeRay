<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

function session_init(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function current_user(): ?array {
    session_init();
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function has_role(string $role): bool {
    $user = current_user();
    if (!$user) return false;
    return in_array($role, $user['roles'], true);
}

function has_any_role(array $roles): bool {
    foreach ($roles as $role) {
        if (has_role($role)) return true;
    }
    return false;
}

function require_login(): void {
    if (!is_logged_in()) {
        redirect(BASE_URL . '/login.php');
    }
}

function require_role(string|array $roles): void {
    require_login();
    $roles = (array)$roles;
    if (!has_any_role($roles)) {
        http_response_code(403);
        die('403 Forbidden');
    }
}

function login_user(array $user): void {
    session_init();
    session_regenerate_id(true);
    $roles = db()->prepare('SELECT role FROM user_roles WHERE user_id = ?');
    $roles->execute([$user['id']]);
    $user['roles'] = $roles->fetchAll(PDO::FETCH_COLUMN);
    $_SESSION['user'] = $user;
}

function logout_user(): void {
    session_init();
    session_destroy();
}
