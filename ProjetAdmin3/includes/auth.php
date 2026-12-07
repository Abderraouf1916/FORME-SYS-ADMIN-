<?php
// Session PHP locale. L'identité et le panier sont portés par l'API FORME.

require_once __DIR__ . '/api.php';

function currentUser(): ?array {
    $user = $_SESSION['user'] ?? null;
    return is_array($user) ? $user : null;
}

function requireLogin(string $redirect = 'login.php'): void {
    if (!currentUser()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool {
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function clearLocalSession(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
