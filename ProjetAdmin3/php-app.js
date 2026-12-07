// FRONTEND COMMUN : synchronisation du panier avec le backend.
// cart_api.php est la seule URL actuelle appelée pour les données serveur du panier.
// Pour remplacer l’hébergement ou l’API, modifier les URLs fetch sans changer les fonctions.

const cartMap=value=>value&&typeof value==='object'&&!Array.isArray(value)?value:{};
const readCartMap=key=>{const stored=localStorage.getItem(key);let value;try{value=JSON.parse(stored||'{}')}catch{}value=cartMap(value);const normalized=JSON.stringify(value);if(stored!==normalized)localStorage.setItem(key,normalized);return value};
const cart=()=>readCartMap('forme-cart');
const cartOptions=()=>readCartMap('forme-options');
async function syncCart(nextCart,nextOptions=cartOptions()){
  nextCart=cartMap(nextCart);
  nextOptions=cartMap(nextOptions);
  localStorage.setItem('forme-cart',JSON.stringify(nextCart));
  localStorage.setItem('forme-options',JSON.stringify(nextOptions));
  updateCartCount();
  try{
    const response=await fetch('cart_api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({cart:nextCart,options:nextOptions})});
    const data=await response.json();
    if(!response.ok)throw new Error(data.error||'Synchronisation impossible');
  }catch(error){console.error(error.message)}
}
const save=c=>syncCart(c);
function updateCartCount(){const count=Object.values(cart()).reduce((n,q)=>n+Number(q||0),0);document.querySelectorAll('#php-bag-count,.bag-dot').forEach(e=>e.textContent=count)}
window.syncCart=syncCart;
window.cartOptions=cartOptions;
window.formeCart=cart;
window.formeCartMap=cartMap;
window.updateCartCount=updateCartCount;
updateCartCount();
async function loadServerCart(){
  try{
    const response=await fetch('cart_api.php');
    if(response.status===401)return;
    const data=await response.json();
    if(data.success){localStorage.setItem('forme-cart',JSON.stringify(cartMap(data.cart)));localStorage.setItem('forme-options',JSON.stringify(cartMap(data.options)));updateCartCount();if(typeof window.renderBag==='function')window.renderBag()}
  }catch(error){console.error(error.message)}
}
window.loadServerCart=loadServerCart;
loadServerCart();
document.querySelectorAll('[data-add]').forEach(button=>button.addEventListener('click',()=>{const c=cart(),o=cartOptions();c[button.dataset.add]=(Number(c[button.dataset.add])||0)+1;o[button.dataset.add]=o[button.dataset.add]||'Standard';save(c);localStorage.setItem('forme-options',JSON.stringify(o));button.textContent='✓';setTimeout(()=>button.textContent='+',700)}));
window.addEventListener('storage',event=>{if(event.key==='forme-cart'||event.key==='forme-options')updateCartCount()});
const menu=document.getElementById('menu-toggle'),nav=document.getElementById('modern-nav');if(menu&&nav)menu.onclick=()=>nav.classList.toggle('menu-open');
