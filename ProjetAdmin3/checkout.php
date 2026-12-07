<?php
// PAGE CHECKOUT : pousse le panier affiché vers l'API, puis crée la commande.

require_once __DIR__.'/includes/auth.php';
requireLogin('login.php');
$user=currentUser();
$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!verifyCsrf($_POST['csrf']??null)) $error='Session invalide.';
  else {
    $cart=json_decode($_POST['cart_json']??'{}',true);
    if(!is_array($cart)||!$cart) $error='Votre panier est vide.';
    else {
      $key=trim($_POST['idempotency_key']??'');
      if(strlen($key)<8) $key=bin2hex(random_bytes(16));
      $name=trim(($_POST['firstName']??'').' '.($_POST['lastName']??''));
      try{
        replaceCart($cart);
        api('POST','/api/orders',[
          'idempotencyKey'=>$key,
          'email'=>$user['email'],
          'shippingAddress'=>[
            'name'=>$name,
            'street'=>trim($_POST['street']??''),
            'city'=>trim($_POST['city']??''),
            'zipCode'=>trim($_POST['zip']??''),
            'country'=>trim($_POST['country']??''),
          ],
        ]);
        unset($_SESSION['cart_options']);
        header('Location: orders.php');
        exit;
      }catch(Throwable $exception){
        $error=$exception->getMessage();
      }
    }
  }
}

$catalogError='';
try {
  $checkoutProducts=catalogProducts();
} catch (Throwable $exception) {
  $checkoutProducts=[];
  $catalogError=$exception->getMessage();
}
$freeAt=freeShippingThreshold();
$flat=shippingFlat();
?><!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Checkout — FORME</title><link rel="stylesheet" href="styles.css"><link rel="stylesheet" href="modern.css"><link rel="stylesheet" href="navbar.css"></head><body class="site-body"><div class="modern-shell"><?php include __DIR__.'/includes/header.php'; ?><main><section class="checkout-modern"><form class="checkout-form" id="checkout-form" method="post"><h1 class="bag-title">Checkout.</h1><?php if($error): ?><p class="account-error"><?= htmlspecialchars($error) ?></p><?php endif; ?><?php if($catalogError): ?><p class="account-error"><?= htmlspecialchars($catalogError) ?></p><?php endif; ?><input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="idempotency_key" id="idempotency-key"><input type="hidden" name="cart_json" id="cart-json"><input type="hidden" name="cart_options" id="cart-options"><h2>Contact</h2><label>Email address<input name="email" type="email" required value="<?= htmlspecialchars($user['email']) ?>"></label><h2>Shipping address</h2><div class="field-grid"><label>First name<input name="firstName" required></label><label>Last name<input name="lastName" required></label><label>Street address<input name="street" required></label><label>City<input name="city" required></label><label>ZIP code<input name="zip" required></label><label>Country<select name="country"><option>United States</option><option>Algeria</option><option>France</option><option>United Kingdom</option></select></label></div><h2>Payment</h2><div class="bag-summary"><b>Demo payment — no real charge</b></div><button class="button-modern detail-add" type="submit">PLACE ORDER</button></form><aside class="checkout-summary" id="php-checkout-summary"><h2>Order summary</h2></aside></section></main></div><?php include __DIR__.'/includes/footer.php'; ?><script src="php-app.js"></script><script>
if(!sessionStorage.getItem('forme-key'))sessionStorage.setItem('forme-key',crypto.randomUUID());document.getElementById('idempotency-key').value=sessionStorage.getItem('forme-key');const checkoutProducts=<?= json_encode($checkoutProducts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;const freeShippingAt=<?= json_encode($freeAt) ?>;const shippingFlatFee=<?= json_encode($flat) ?>;(async()=>{let checkoutCart={},checkoutOptions={};try{checkoutCart=JSON.parse(localStorage.getItem('forme-cart')||'{}')}catch(error){checkoutCart={}}try{checkoutOptions=JSON.parse(localStorage.getItem('forme-options')||'{}')}catch(error){checkoutOptions={}}const hasLocal=Object.values(checkoutCart).some(q=>Number(q)>0);if(!hasLocal){try{const response=await fetch('cart_api.php');const data=await response.json();if(data.success){checkoutCart=data.cart||{};checkoutOptions=data.options||{};localStorage.setItem('forme-cart',JSON.stringify(checkoutCart));localStorage.setItem('forme-options',JSON.stringify(checkoutOptions));}}catch(error){console.error(error)}}document.getElementById('cart-json').value=JSON.stringify(checkoutCart);document.getElementById('cart-options').value=JSON.stringify(checkoutOptions);const checkoutRows=Object.entries(checkoutCart).filter(([,q])=>Number(q)>0).map(([id,q])=>({p:checkoutProducts.find(x=>x.id===id),q:Number(q)})).filter(x=>x.p);const checkoutSubtotal=checkoutRows.reduce((n,x)=>n+Number(x.p.price)*x.q,0),checkoutShipping=checkoutSubtotal>=freeShippingAt||checkoutSubtotal===0?0:shippingFlatFee;document.getElementById('php-checkout-summary').innerHTML='<h2>Order summary</h2>'+checkoutRows.map(x=>`<div class="summary-row"><span>${x.p.name} — ${checkoutOptions[x.p.id]||'Standard'} × ${x.q}</span><b>$${(Number(x.p.price)*x.q).toFixed(2)}</b></div>`).join('')+`<div class="summary-row"><span>Shipping</span><b>$${checkoutShipping.toFixed(2)}</b></div><div class="summary-row"><span>Total</span><b>$${(checkoutSubtotal+checkoutShipping).toFixed(2)}</b></div>`;document.getElementById('checkout-form').onsubmit=e=>{if(!Object.keys(checkoutCart).length){e.preventDefault();alert('Panier vide')}}})();
</script></body></html>
