<?php
// PAGE CATALOGUE : produits et stocks fournis par l'API FORME.

require_once __DIR__ . '/includes/auth.php';
requireLogin('login.php');

$category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? '';
$query = [];
$categorySlugs = ['Strength' => 'strength', 'Movement' => 'recovery', 'Accessories' => 'accessories'];
if (isset($categorySlugs[$category])) {
    $query['category'] = $categorySlugs[$category];
} elseif ($category !== '') {
    $query['category'] = $category;
}
if ($sort === 'price') {
    $query['sort'] = 'price_asc';
} elseif ($sort === 'new') {
    $query['sort'] = 'newest';
}
$catalogError = '';
try {
    $products = catalogProducts($query);
} catch (Throwable $exception) {
    $products = [];
    $catalogError = $exception->getMessage();
}

$selectedCategory = $category ?: 'All';
$pageThemes = [
    'All' => ['kicker'=>'NEW SEASON / 2026','title'=>'Move with<br>intent.','text'=>'Equipment made for the way you train today—and every strong start still to come.','image'=>'assets/gym.jpg','tag'=>'THE DAILY STUDIO / 01','heading'=>'Built for every move.','theme'=>'theme-all'],
    'Strength' => ['kicker'=>'STRENGTH / POWER','title'=>'Build your<br>strength.','text'=>'Heavy-duty foundations for controlled lifts, strong sets and measurable progress.','image'=>'assets/dumbbells.jpg','tag'=>'STRENGTH ESSENTIAL / 02','heading'=>'Strength that goes further.','theme'=>'theme-strength'],
    'Movement' => ['kicker'=>'MOVEMENT / RECOVERY','title'=>'Find your<br>balance.','text'=>'Flexible, supportive equipment for mobility, yoga, recovery and everyday movement.','image'=>'assets/yoga.jpg','tag'=>'MOVE & RECOVER / 03','heading'=>'Make movement feel better.','theme'=>'theme-movement'],
    'Accessories' => ['kicker'=>'ACCESSORIES / DETAIL','title'=>'Complete the<br>routine.','text'=>'Training essentials that sharpen warm-ups, recovery and every session in between.','image'=>'assets/boxing.jpg','tag'=>'TRAINING DETAILS / 04','heading'=>'Small gear. Big impact.','theme'=>'theme-accessories'],
    'new' => ['kicker'=>'NEW ARRIVALS / 2026','title'=>'Fresh gear.<br>Fresh start.','text'=>'Discover the newest additions to the FORME training collection.','image'=>'assets/fitness.jpg','tag'=>'NEW DROP / 05','heading'=>'Just arrived.','theme'=>'theme-new'],
    'price' => ['kicker'=>'SALE / SMART VALUE','title'=>'Train strong.<br>Spend smart.','text'=>'Essential equipment selected for everyday training and better value.','image'=>'assets/bands.jpg','tag'=>'SMART TRAINING / 06','heading'=>'Top picks by price.','theme'=>'theme-sale']
];
$key = $sort === 'new' ? 'new' : ($sort === 'price' ? 'price' : $selectedCategory);
$theme = $pageThemes[$key] ?? $pageThemes['All'];
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>FORME — Sport / Every Day</title>
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="modern.css">
  <link rel="stylesheet" href="navbar.css">
</head>
<body class="site-body"><div class="modern-shell">
<?php include __DIR__.'/includes/header.php'; ?>
<main>
  <section class="hero-modern <?= e($theme['theme']) ?>">
    <div class="hero-copy">
      <span class="hero-kicker"><?= e($theme['kicker']) ?></span>
      <h1><?= $theme['title'] ?></h1>
      <p><?= e($theme['text']) ?></p>
      <div class="hero-actions">
        <a class="button-modern" href="#catalogue">Shop equipment</a>
        <a class="button-modern light" href="index.php?category=Strength">Build strength</a>
      </div>
    </div>
    <div class="hero-image">
      <img src="<?= e($theme['image']) ?>" alt="<?= e($theme['kicker']) ?>">
      <span class="hero-tag"><?= e($theme['tag']) ?></span>
    </div>
  </section>

  <section id="catalogue">
    <?php if ($catalogError): ?><p class="account-error"><?= e($catalogError) ?></p><?php endif; ?>
    <div class="catalog-head">
      <h2><?= e($theme['heading']) ?></h2>
      <div class="category-tabs">
        <a class="button-modern <?= $selectedCategory==='All' && $sort=== ''?'':'light' ?>" href="index.php">All</a>
        <a class="button-modern <?= $selectedCategory==='Strength'?'':'light' ?>" href="index.php?category=Strength">Strength</a>
        <a class="button-modern <?= $selectedCategory==='Movement'?'':'light' ?>" href="index.php?category=Movement">Movement</a>
        <a class="button-modern <?= $selectedCategory==='Accessories'?'':'light' ?>" href="index.php?category=Accessories">Accessories</a>
      </div>
    </div>
    <div class="modern-products">
    <?php foreach ($products as $product): ?>
      <article class="modern-card">
        <a href="product.php?id=<?= e($product['id']) ?>">
          <div class="modern-card-image"><img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>"></div>
          <div class="modern-card-copy">
            <span class="eyebrow-modern"><?= e($product['category']) ?></span>
            <h3><?= e($product['name']) ?></h3>
            <div class="modern-card-line"><p><?= e($product['detail']) ?></p><span class="card-price">$<?= number_format((float)$product['price'],2) ?></span></div>
            <span class="stock-label">● <?= (int)$product['quantity'] ?> remaining</span>
          </div>
        </a>
        <button class="quick-add" data-add="<?= e($product['id']) ?>" aria-label="Ajouter au panier">+</button>
      </article>
    <?php endforeach; ?>
    </div>
  </section>
</main>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
<script src="php-app.js"></script>
</body>
</html>
