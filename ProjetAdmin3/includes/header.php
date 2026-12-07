<?php
// COMPOSANT NAVBAR : liens communs à toutes les pages.
// Les classes active-nav doivent rester cohérentes avec les routes lors d’une migration.

$siteUser = function_exists('currentUser') ? currentUser() : null;
$navCategory = $_GET['category'] ?? '';
$navSort = $_GET['sort'] ?? '';
$currentPage = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
?><header class="modern-header">
  <a class="brand-modern" href="index.php">FORME<small>SPORT / EVERY DAY</small></a>
  <button class="tool-btn menu-btn" id="menu-toggle" aria-label="Menu">☰</button>
  <nav class="modern-nav" id="modern-nav">
    <a href="index.php" class="<?= $navCategory=== '' && $navSort=== '' && $currentPage==='index.php'?'active-nav':'' ?>">SHOP ALL</a>
    <a href="index.php?category=Strength" class="<?= $navCategory==='Strength'?'active-nav':'' ?>">STRENGTH</a>
    <a href="index.php?category=Movement" class="<?= $navCategory==='Movement'?'active-nav':'' ?>">MOVEMENT</a>
    <a href="index.php?category=Accessories" class="<?= $navCategory==='Accessories'?'active-nav':'' ?>">ACCESSORIES</a>
    <a href="index.php?sort=new" class="<?= $navSort==='new'?'active-nav':'' ?>">NEW ARRIVALS</a>
    <a href="index.php?sort=price" class="<?= $navSort==='price'?'active-nav':'' ?>">SALE</a>
    <a href="orders.php" class="<?= $currentPage==='orders.php'?'active-nav':'' ?>">ORDERS</a>
    <a href="login.php" class="<?= $currentPage==='login.php'?'active-nav':'' ?>">MY ACCOUNT</a>
    <?php if($siteUser && (int)($siteUser['is_admin']??0)===1): ?><a href="admin.php" class="<?= $currentPage==='admin.php'?'active-nav':'' ?>">ADMIN</a><?php endif; ?>
  </nav>
  <div class="header-tools">
    <a class="tool-btn" href="login.php" aria-label="Compte"><?= $siteUser ? '●' : '♙' ?></a>
    <a class="tool-btn" href="bag.php" aria-label="Panier">♧</a>
    <span class="bag-dot" id="php-bag-count">0</span>
  </div>
</header>
