<?php
require_once __DIR__.'/includes/auth.php';

try {
    if (!empty($_SESSION['refresh_token'])) {
        apiRequest('POST', '/api/auth/logout', null, false);
    }
} catch (Throwable $exception) {
    // The local session is cleared even when the API cannot be reached.
}

clearLocalSession();
header('Location: login.php');
exit;
