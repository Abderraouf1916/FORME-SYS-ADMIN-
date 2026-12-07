<?php
// PAGE LIVRAISON/RETOURS : contenu support indépendant de la base.
// Modifier ici les règles commerciales ou remplacer ce contenu par une source CMS externe.

require_once __DIR__.'/includes/auth.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Shipping &amp; Returns — FORME</title>
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="modern.css">
  <link rel="stylesheet" href="navbar.css">
</head>
<body class="site-body">
  <div class="modern-shell">
    <?php include __DIR__.'/includes/header.php'; ?>
    <main class="orders-modern">
      <h1 class="bag-title">Shipping &amp; returns.</h1>
      <section class="log-section">
        <h2>Shipping</h2>
        <p>Standard delivery takes 3–5 business days. Shipping is free for orders of $75 or more; otherwise, a $9.99 shipping fee applies.</p>
        <p>Once your order is validated, you will receive a confirmation on your account page. Tracking information is sent when the parcel leaves our warehouse.</p>
      </section>
      <section class="log-section">
        <h2>Returns</h2>
        <p>Unused items in their original packaging may be returned within 30 days of delivery.</p>
        <p>To begin a return, include your order number and the reason for return when you <a href="contact.php">contact us</a>. Refunds are processed after the returned item is inspected.</p>
      </section>
      <section class="log-section">
        <h2>Delivery exceptions</h2>
        <p>Delays may occur during public holidays, severe weather or carrier disruptions. Damaged or incorrect items should be reported within 7 days of delivery.</p>
      </section>
    </main>
  </div>
  <?php include __DIR__.'/includes/footer.php'; ?>
  <script src="php-app.js"></script>
</body>
</html>
