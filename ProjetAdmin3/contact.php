<?php
// PAGE CONTACT : coordonnées d’exemple centralisables dans une configuration ou CMS.
// Pour changer de serveur/support, remplacer ces valeurs par les paramètres applicatifs.

require_once __DIR__.'/includes/auth.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Contact us — FORME</title>
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="modern.css">
  <link rel="stylesheet" href="navbar.css">
</head>
<body class="site-body">
  <div class="modern-shell">
    <?php include __DIR__.'/includes/header.php'; ?>
    <main class="orders-modern">
      <h1 class="bag-title">Contact us.</h1>
      <section class="checkout-modern">
        <aside class="checkout-summary" style="grid-column:1/-1;max-width:720px">
          <h2>Support details</h2>
          <div class="summary-row"><span>Email</span><b>support@forme.example</b></div>
          <div class="summary-row"><span>Téléphone</span><b>+1 (555) 123-4567</b></div>
          <div class="summary-row"><span>Adresse</span><b>1255 Sport Avenue, New York, NY 10001</b></div>
          <div class="summary-row"><span>Horaires</span><b>Mon–Fri, 9:00–18:00</b></div>
          <div class="summary-row"><span>Réponse</span><b>Within 24–48h</b></div>
        </aside>
      </section>
    </main>
  </div>
  <?php include __DIR__.'/includes/footer.php'; ?>
  <script src="php-app.js"></script>
</body>
</html>
