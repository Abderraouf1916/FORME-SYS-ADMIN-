<?php
// API PANIER : le navigateur parle à cette page, qui relaie le panier vers l'API FORME.
// Les options Standard/Essential restent dans la session PHP : l'API ne les stocke pas.

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/includes/auth.php';

if (!currentUser()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Connexion requise']);
    exit;
}

function rememberCartOptions(array $options): void {
    $clean = [];
    foreach ($options as $productId => $option) {
        if (in_array($option, ['Standard', 'Essential'], true)) {
            $clean[(string)$productId] = $option;
        }
    }
    $_SESSION['cart_options'] = $clean;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $cart = api('GET', '/api/cart');
        echo json_encode([
            'success' => true,
            'cart' => cartQuantities($cart),
            'options' => $_SESSION['cart_options'] ?? [],
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Méthode invalide']);
        exit;
    }

    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Données invalides']);
        exit;
    }

    $clear = ($body['action'] ?? '') === 'clear';
    $quantities = $clear ? [] : ($body['cart'] ?? null);
    if (!$clear && !is_array($quantities)) {
        throw new InvalidArgumentException('Panier invalide');
    }

    replaceCart($quantities);
    rememberCartOptions(is_array($body['options'] ?? null) ? $body['options'] : []);
    echo json_encode(['success' => true]);
} catch (Throwable $exception) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $exception->getMessage()]);
}
