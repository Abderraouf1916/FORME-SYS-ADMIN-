<?php
// EXPORT CSV : commandes du compte connecté, fournies par l'API FORME.

require_once __DIR__.'/includes/auth.php';
requireLogin('login.php');

$payload = api('GET', '/api/account/orders');
$orders = $payload['orders'] ?? [];

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="commandes-forme.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Commande', 'Date', 'Statut', 'Produit', 'Quantité', 'Total']);

foreach ($orders as $order) {
    $items = $order['items'] ?? [];
    if (!$items) {
        fputcsv($out, [
            $order['orderNumber'] ?? '',
            $order['createdAt'] ?? '',
            $order['status'] ?? '',
            '',
            '',
            $order['total'] ?? '',
        ]);
        continue;
    }
    foreach ($items as $item) {
        fputcsv($out, [
            $order['orderNumber'] ?? '',
            $order['createdAt'] ?? '',
            $order['status'] ?? '',
            $item['name'] ?? '',
            $item['quantity'] ?? '',
            $item['total'] ?? '',
        ]);
    }
}

fclose($out);
exit;
