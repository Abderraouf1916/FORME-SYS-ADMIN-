<?php
// Client HTTP vers l'API FORME (Node). Les jetons restent dans la session PHP.

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', '1800');
    session_start();
}

function formeApiUrl(): string {
    $url = getenv('FORME_API_URL') ?: 'http://127.0.0.1:3000';
    return rtrim($url, '/');
}

function mapApiUser(array $user): array {
    $role = $user['role'] ?? 'customer';
    return [
        'id' => $user['id'],
        'name' => $user['name'] ?? '',
        'email' => $user['email'] ?? '',
        'role' => $role,
        'is_admin' => $role === 'admin' ? 1 : 0,
        'created_at' => $user['created_at'] ?? null,
    ];
}

function mapCatalogProduct(array $item): array {
    $category = $item['category']['name'] ?? ($item['category'] ?? '');
    return [
        'id' => $item['id'],
        'name' => $item['name'] ?? '',
        'slug' => $item['slug'] ?? '',
        'detail' => $item['detail'] ?? '',
        'description' => $item['description'] ?? '',
        'image_url' => $item['imageUrl'] ?? ($item['image_url'] ?? ''),
        'price' => $item['price'] ?? 0,
        'quantity' => $item['stockQuantity'] ?? ($item['quantity'] ?? 0),
        'category' => $category,
        'category_name' => $category,
        'category_id' => $item['category']['id'] ?? null,
    ];
}

function rememberApiSession(array $data, array $cookies): void {
    if (!empty($data['accessToken'])) {
        $_SESSION['access_token'] = $data['accessToken'];
    }
    if (!empty($data['user']) && is_array($data['user'])) {
        $_SESSION['user'] = mapApiUser($data['user']);
        $_SESSION['user_id'] = $_SESSION['user']['id'];
    }
    if (!empty($cookies['refresh_token'])) {
        $_SESSION['refresh_token'] = $cookies['refresh_token'];
    }
    if (!empty($cookies['cart_sid'])) {
        $_SESSION['cart_sid'] = $cookies['cart_sid'];
    }
}

function apiRequest(string $method, string $path, ?array $body = null, bool $retry = true): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('L’extension PHP cURL est requise pour joindre l’API FORME.');
    }

    $url = formeApiUrl() . $path;
    $headers = ['Accept: application/json'];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    if (!empty($_SESSION['access_token'])) {
        $headers[] = 'Authorization: Bearer ' . $_SESSION['access_token'];
    }

    $cookieParts = [];
    if (!empty($_SESSION['refresh_token'])) {
        $cookieParts[] = 'refresh_token=' . $_SESSION['refresh_token'];
    }
    if (!empty($_SESSION['cart_sid'])) {
        $cookieParts[] = 'cart_sid=' . $_SESSION['cart_sid'];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($cookieParts) {
        curl_setopt($ch, CURLOPT_COOKIE, implode('; ', $cookieParts));
    }
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $raw = curl_exec($ch);
    if ($raw === false) {
        $message = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('API FORME injoignable sur ' . formeApiUrl() . '. ' . $message);
    }

    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $headerBlock = substr($raw, 0, $headerSize);
    $rawBody = substr($raw, $headerSize);
    $cookies = [];
    foreach (preg_split("/\r\n|\n|\r/", $headerBlock) as $line) {
        if (stripos($line, 'Set-Cookie:') !== 0) {
            continue;
        }
        $pair = explode(';', trim(substr($line, 11)), 2)[0];
        $parts = explode('=', $pair, 2);
        if (count($parts) === 2) {
            $cookies[trim($parts[0])] = $parts[1];
        }
    }

    $data = $rawBody === '' ? [] : json_decode($rawBody, true);
    if (!is_array($data)) {
        $data = [];
    }
    rememberApiSession($data, $cookies);

    $canRefresh = $retry
        && $status === 401
        && !empty($_SESSION['refresh_token'])
        && !str_contains($path, '/api/auth/');
    if ($canRefresh) {
        $refresh = apiRequest('POST', '/api/auth/refresh', null, false);
        if ($refresh['status'] < 400 && !empty($_SESSION['access_token'])) {
            return apiRequest($method, $path, $body, false);
        }
    }

    return ['status' => $status, 'data' => $data];
}

function api(string $method, string $path, ?array $body = null): array {
    $result = apiRequest($method, $path, $body);
    if ($result['status'] >= 400) {
        $message = $result['data']['error'] ?? 'Erreur API';
        $detail = $result['data']['details'][0]['message'] ?? null;
        if (is_string($detail) && $detail !== '') {
            $message .= ' (' . $detail . ')';
        }
        throw new RuntimeException($message);
    }
    return $result['data'];
}

function catalogProducts(array $query = []): array {
    $page = 1;
    $items = [];
    do {
        $query['page'] = $page;
        $query['pageSize'] = 48;
        $data = api('GET', '/api/products?' . http_build_query($query));
        foreach ($data['items'] ?? [] as $item) {
            $items[] = mapCatalogProduct($item);
        }
        $totalPages = (int)($data['totalPages'] ?? 1);
        $page++;
    } while ($page <= $totalPages);
    return $items;
}

function catalogProductById(string $id): ?array {
    $result = apiRequest('GET', '/api/products/id/' . rawurlencode($id));
    if ($result['status'] === 404) {
        return null;
    }
    if ($result['status'] >= 400) {
        throw new RuntimeException($result['data']['error'] ?? 'Produit introuvable');
    }
    return mapCatalogProduct($result['data']['product'] ?? []);
}

function replaceCart(array $quantities): array {
    $current = api('GET', '/api/cart');
    $existing = [];
    foreach ($current['items'] ?? [] as $item) {
        $existing[(string)$item['productId']] = $item;
    }

    $desired = [];
    foreach ($quantities as $productId => $quantity) {
        $quantity = (int)$quantity;
        if ($quantity > 0) {
            $desired[(string)$productId] = $quantity;
        }
    }

    foreach ($desired as $productId => $quantity) {
        if (!isset($existing[$productId])) {
            api('POST', '/api/cart/items', ['productId' => $productId, 'quantity' => $quantity]);
        } elseif ((int)$existing[$productId]['quantity'] !== $quantity) {
            api('PATCH', '/api/cart/items/' . $existing[$productId]['id'], ['quantity' => $quantity]);
        }
        unset($existing[$productId]);
    }

    foreach ($existing as $item) {
        api('DELETE', '/api/cart/items/' . $item['id']);
    }

    return api('GET', '/api/cart');
}

function freeShippingThreshold(): float {
    return (float)(getenv('FREE_SHIPPING_THRESHOLD') ?: 75);
}

function shippingFlat(): float {
    return (float)(getenv('SHIPPING_FLAT') ?: 9.99);
}

function cartQuantities(array $cart): array {
    $map = [];
    foreach ($cart['items'] ?? [] as $item) {
        $map[(string)$item['productId']] = (int)$item['quantity'];
    }
    return $map;
}
