<?php
// PAGE ACTIVITÉ : aperçu du compte renvoyé par l'API FORME.
// L'API ne conserve pas les anciens journaux de session MariaDB.

require_once __DIR__.'/includes/auth.php';
requireLogin('login.php');

$overview = null;
$pageError = '';
try {
    $overview = api('GET', '/api/account/overview');
} catch (Throwable $exception) {
    $pageError = $exception->getMessage();
}

$profile = $overview['profile'] ?? [];
$address = $overview['defaultAddress'] ?? null;
$recent = $overview['recentOrder'] ?? null;
$saved = $overview['savedItems'] ?? [];

function logEscape($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
?><!doctype html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Compte — FORME</title><link rel="stylesheet" href="styles.css"><link rel="stylesheet" href="modern.css"><link rel="stylesheet" href="navbar.css"></head>
<body class="site-body"><div class="modern-shell"><?php include __DIR__.'/includes/header.php'; ?>
<main class="orders-modern">
  <h1 class="bag-title">Account activity.</h1>
  <?php if($pageError): ?><p class="account-error"><?= logEscape($pageError) ?></p><?php endif; ?>

  <section class="log-section"><h2>Profile</h2><div class="orders-table">
    <article class="order-line"><div><b><?= logEscape($profile['name'] ?? '') ?></b><p><?= logEscape($profile['email'] ?? '') ?></p></div><div class="muted"><?= logEscape($profile['created_at'] ?? '') ?></div></article>
  </div></section>

  <section class="log-section"><h2>Default address</h2><div class="orders-table">
    <?php if(!$address): ?><p class="muted">No saved address.</p><?php else: ?>
    <article class="order-line"><div><b><?= logEscape($address['recipient_name'] ?? '') ?></b><p><?= logEscape($address['street'] ?? '') ?></p></div><div><?= logEscape(trim(($address['zip_code'] ?? '').' '.($address['city'] ?? ''))) ?></div><div><?= logEscape($address['country'] ?? '') ?></div></article>
    <?php endif; ?>
  </div></section>

  <section class="log-section"><h2>Latest order</h2><div class="orders-table">
    <?php if(!$recent): ?><p class="muted">No orders yet.</p><?php else: ?>
    <article class="order-line"><div><b><?= logEscape($recent['id'] ?? '') ?></b></div><div><span class="stock-label"><?= logEscape($recent['status'] ?? '') ?></span></div><div>$<?= number_format((float)($recent['total'] ?? 0), 2) ?></div></article>
    <?php endif; ?>
  </div></section>

  <section class="log-section"><h2>Saved items</h2><div class="orders-table">
    <?php if(!$saved): ?><p class="muted">Nothing saved.</p><?php endif; ?>
    <?php foreach($saved as $item): ?><article class="order-line"><div><b><?= logEscape($item['name'] ?? '') ?></b><p><?= logEscape($item['detail'] ?? '') ?></p></div><div>$<?= number_format((float)($item['price'] ?? 0), 2) ?></div></article><?php endforeach; ?>
  </div></section>
</main></div><?php include __DIR__.'/includes/footer.php'; ?><script src="php-app.js"></script></body></html>
