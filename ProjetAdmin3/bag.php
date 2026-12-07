<?php
// PAGE PANIER : le catalogue vient de l'API FORME. Les quantités restent dans localStorage
// et sont synchronisées par cart_api.php.

require_once __DIR__.'/includes/auth.php';
requireLogin('login.php');

$bagError = '';
try {
    $bagProducts = catalogProducts();
} catch (Throwable $exception) {
    $bagProducts = [];
    $bagError = $exception->getMessage();
}
$freeAt = freeShippingThreshold();
$flat = shippingFlat();
?><!doctype html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Votre panier — FORME</title><link rel="stylesheet" href="styles.css"><link rel="stylesheet" href="modern.css"><link rel="stylesheet" href="navbar.css"></head><body class="site-body"><div class="modern-shell"><?php include __DIR__.'/includes/header.php'; ?><main><section class="bag-modern"><div><h1 class="bag-title">Your bag.</h1><?php if ($bagError): ?><p class="account-error"><?= htmlspecialchars($bagError) ?></p><?php endif; ?><div id="php-bag-items"></div></div><aside class="bag-summary"><h2>Order summary</h2><div class="summary-row"><span>Subtotal</span><b id="bag-subtotal">$0.00</b></div><div class="summary-row"><span>Shipping</span><b id="bag-shipping">$0.00</b></div><hr><div class="summary-row"><span>Total</span><b id="bag-total">$0.00</b></div><a class="button-modern" id="checkout-link" href="checkout.php">Checkout →</a></aside></section></main></div><?php include __DIR__.'/includes/footer.php'; ?><script src="php-app.js"></script><script>
const bagProducts=<?= json_encode($bagProducts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const freeShippingAt=<?= json_encode($freeAt) ?>;
const shippingFlatFee=<?= json_encode($flat) ?>;
const bagMoney=n=>'$'+Number(n).toFixed(2);
const readBag=()=>{try{return JSON.parse(localStorage.getItem('forme-cart')||'{}')}catch{return {}}};
const readBagOptions=()=>{try{return JSON.parse(localStorage.getItem('forme-options')||'{}')}catch{return {}}};
const persistBag=c=>{const o=readBagOptions();if(window.syncCart)window.syncCart(c,o);renderBag();};
window.renderBag=renderBag;
function changeQty(id,n){const c=readBag(),p=bagProducts.find(x=>x.id===id),next=(Number(c[id])||0)+n;if(!p||next<0)return;if(next>Number(p.quantity)){alert('Stock insuffisant');return}if(next===0)delete c[id];else c[id]=next;persistBag(c)}
function removeQty(id){const c=readBag(),o=readBagOptions();delete c[id];delete o[id];localStorage.setItem('forme-options',JSON.stringify(o));persistBag(c)}
function changeBagOption(id,option){const o=readBagOptions();o[id]=option;localStorage.setItem('forme-options',JSON.stringify(o));persistBag(readBag())}
function renderBag(){const c=readBag();const items=Object.entries(c).filter(([,q])=>Number(q)>0).map(([id,q])=>({p:bagProducts.find(x=>x.id===id),q:Number(q)})).filter(x=>x.p);const subtotal=items.reduce((n,x)=>n+Number(x.p.price)*x.q,0),shipping=subtotal>=freeShippingAt||subtotal===0?0:shippingFlatFee;document.getElementById('bag-subtotal').textContent=bagMoney(subtotal);document.getElementById('bag-shipping').textContent=bagMoney(shipping);document.getElementById('bag-total').textContent=bagMoney(subtotal+shipping);const checkout=document.getElementById('checkout-link');checkout.style.pointerEvents=items.length?'auto':'none';checkout.style.opacity=items.length?'1':'.5';checkout.setAttribute('aria-disabled',items.length?'false':'true');const target=document.getElementById('php-bag-items');target.innerHTML=items.length?items.map(({p,q})=>`<article class="bag-row"><img src="${p.image_url}" alt="${p.name}"><div class="bag-info"><span class="eyebrow-modern">${p.category_name}</span><h3>${p.name}</h3><p>${p.detail||''}</p><label>Option <select onchange="changeBagOption('${p.id}',this.value)"><option value="Standard" ${(readBagOptions()[p.id]||'Standard')==='Standard'?'selected':''}>Standard</option><option value="Essential" ${(readBagOptions()[p.id]||'Standard')==='Essential'?'selected':''}>Essential</option></select></label><div class="bag-controls"><button type="button" onclick="changeQty('${p.id}',-1)">−</button><span>${q}</span><button type="button" onclick="changeQty('${p.id}',1)">+</button><button type="button" onclick="removeQty('${p.id}')" style="width:auto;border:0">Remove</button></div></div><strong>${bagMoney(Number(p.price)*q)}</strong></article>`).join(''):`<div class="empty-modern"><h2>Your bag is empty.</h2><a class="button-modern" href="index.php">Explore the collection</a></div>`}
window.addEventListener('storage',event=>{if(event.key==='forme-cart')renderBag()});
renderBag();
if(window.loadServerCart)window.loadServerCart();
</script></body></html>
