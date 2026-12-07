<?php
// PAGE COMMANDES : commandes du compte connecté, lues sur l'API FORME.

require_once __DIR__.'/includes/auth.php';
requireLogin('login.php');

$orders = [];
$ordersError = '';
try {
    $payload = api('GET', '/api/account/orders');
    $orders = $payload['orders'] ?? [];
} catch (Throwable $exception) {
    $ordersError = $exception->getMessage();
}
?><!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mes commandes — FORME</title><link rel="stylesheet" href="styles.css"><link rel="stylesheet" href="modern.css"><link rel="stylesheet" href="navbar.css"></head><body class="site-body"><div class="modern-shell"><?php include __DIR__.'/includes/header.php'; ?><main class="orders-modern"><h1 class="bag-title">My orders.</h1><?php if($ordersError): ?><p class="account-error"><?= htmlspecialchars($ordersError) ?></p><?php elseif(!$orders): ?><div class="empty-modern"><h2>No orders yet.</h2><a class="button-modern" href="index.php">Start shopping</a></div><?php else: ?><div class="orders-table"><?php foreach($orders as $order): ?><article class="order-line"><div><b><?= htmlspecialchars($order['orderNumber'] ?? '') ?></b><br><span class="stock-label"><?= htmlspecialchars($order['status'] ?? '') ?></span></div><div><?php foreach(($order['items'] ?? []) as $item): ?><?= htmlspecialchars($item['name'] ?? '') ?> × <?= (int)($item['quantity'] ?? 0) ?><br><?php endforeach; ?></div><strong>$<?= number_format((float)($order['total'] ?? 0),2) ?></strong></article><?php endforeach; ?></div><a class="button-modern" href="export_orders.php">Exporter en CSV</a><?php endif; ?></main></div><?php include __DIR__.'/includes/footer.php'; ?><script src="php-app.js"></script></body></html>
