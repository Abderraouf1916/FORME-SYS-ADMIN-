<?php
// PAGE ADMINISTRATION : toutes les écritures passent par /api/admin.

require_once __DIR__.'/includes/auth.php';
requireLogin('login.php');
$user=currentUser();
if(!$user || (int)($user['is_admin']??0)!==1){http_response_code(403);exit('Accès administrateur requis');}

$error=''; $success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!verifyCsrf($_POST['csrf']??null)){$error='Session invalide.';}
  else{
    $action=$_POST['action']??'';
    try{
      if($action==='category_save'){
        $id=(int)($_POST['id']??0);
        $name=trim($_POST['name']??'');
        if($name==='')throw new RuntimeException('Nom requis');
        if($id>0) api('PATCH','/api/admin/categories/'.$id,['name'=>$name]);
        else api('POST','/api/admin/categories',['name'=>$name]);
        $success='Catégorie enregistrée.';
      }elseif($action==='category_delete'){
        api('DELETE','/api/admin/categories/'.(int)$_POST['id']);
        $success='Catégorie supprimée.';
      }elseif($action==='product_save'){
        $id=trim($_POST['id']??'');
        $name=trim($_POST['name']??'');
        $image=trim($_POST['image_url']??'');
        $price=(float)($_POST['price']??-1);
        if($id===''||$name===''||$image===''||$price<0)throw new RuntimeException('Informations produit invalides');
        api('POST','/api/admin/products',[
          'id'=>$id,
          'categoryId'=>(int)$_POST['category_id'],
          'name'=>$name,
          'detail'=>trim($_POST['detail']??''),
          'description'=>trim($_POST['description']??''),
          'imageUrl'=>$image,
          'price'=>$price,
          'reviewCount'=>(int)($_POST['review_count']??0),
        ]);
        $success='Produit enregistré.';
      }elseif($action==='product_delete'){
        api('DELETE','/api/admin/products/'.rawurlencode(trim($_POST['id']??'')));
        $success='Produit supprimé.';
      }elseif($action==='stock_save'){
        $id=trim($_POST['id']??'');
        $quantity=max(0,(int)($_POST['quantity']??0));
        api('PUT','/api/admin/stock/'.rawurlencode($id),['quantity'=>$quantity]);
        $success='Stock synchronisé.';
      }elseif($action==='order_status'){
        api('PATCH','/api/admin/orders/'.rawurlencode(trim($_POST['id']??'')),['status'=>trim($_POST['status']??'')]);
        $success='Statut commande mis à jour.';
      }elseif($action==='order_delete'){
        api('DELETE','/api/admin/orders/'.rawurlencode(trim($_POST['id']??'')));
        $success='Commande supprimée.';
      }elseif($action==='cart_delete'){
        api('DELETE','/api/admin/cart-items',[
          'userId'=>(int)$_POST['user_id'],
          'productId'=>trim($_POST['product_id']??''),
        ]);
        $success='Article panier supprimé.';
      }elseif($action==='user_toggle_admin'){
        api('POST','/api/admin/users/'.(int)$_POST['id'].'/toggle-admin');
        $success='Rôle utilisateur synchronisé.';
      }else{
        throw new RuntimeException('Action non disponible sur l’API FORME.');
      }
    }catch(Throwable $exception){$error=$exception->getMessage();}
  }
}

$overview=['users'=>[],'categories'=>[],'products'=>[],'orders'=>[],'carts'=>[]];
try{
  $loaded=api('GET','/api/admin/overview');
  if(is_array($loaded)) $overview=array_merge($overview,$loaded);
}catch(Throwable $exception){
  $error=$error!==''?$error:$exception->getMessage();
}
$categories=$overview['categories']??[];
$products=$overview['products']??[];
$users=$overview['users']??[];
$orders=$overview['orders']??[];
$carts=$overview['carts']??[];
$statuses=['confirmed','validated','processing','shipped','cancelled'];
?><!doctype html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administration — FORME</title><link rel="stylesheet" href="styles.css"><link rel="stylesheet" href="modern.css"><link rel="stylesheet" href="navbar.css"></head>
<body class="site-body"><div class="modern-shell"><?php include __DIR__.'/includes/header.php'; ?><main class="orders-modern"><h1 class="bag-title">Administration.</h1>
<?php if($success):?><p class="account-error" style="background:#dfe9df;color:#2f5d3a"><?=htmlspecialchars($success)?></p><?php endif;if($error):?><p class="account-error"><?=htmlspecialchars($error)?></p><?php endif;?>
<section class="log-section"><h2>Utilisateurs</h2><div class="orders-table"><?php foreach($users as $u):?><article class="order-line"><div><b><?=htmlspecialchars($u['name'])?></b><p><?=htmlspecialchars($u['email'])?></p></div><div><?=htmlspecialchars((string)($u['created_at']??''))?></div><form method="post"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="user_toggle_admin"><input type="hidden" name="id" value="<?=htmlspecialchars((string)$u['id'])?>"><button class="button-modern" type="submit"><?=((int)($u['is_admin']??0)?'Retirer admin':'Promouvoir admin')?></button></form></article><?php endforeach;?></div></section>
<section class="log-section"><h2>Catégories</h2><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="category_save"><label>Nouvelle catégorie<input name="name" required></label><button class="button-modern" type="submit">Ajouter</button></form><div class="orders-table"><?php foreach($categories as $c):?><article class="order-line"><b><?=htmlspecialchars($c['name'])?></b><form method="post"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="category_save"><input type="hidden" name="id" value="<?=htmlspecialchars((string)$c['id'])?>"><input name="name" value="<?=htmlspecialchars($c['name'])?>"><button type="submit">Modifier</button></form><form method="post"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="category_delete"><input type="hidden" name="id" value="<?=htmlspecialchars((string)$c['id'])?>"><button type="submit">Supprimer</button></form></article><?php endforeach;?></div></section>
<section class="log-section"><h2>Produits et stock</h2><form method="post" class="account-form"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="product_save"><label>ID<input name="id" required></label><label>Catégorie<select name="category_id"><?php foreach($categories as $c):?><option value="<?=htmlspecialchars((string)$c['id'])?>"><?=htmlspecialchars($c['name'])?></option><?php endforeach;?></select></label><label>Nom<input name="name" required></label><label>Détail<input name="detail"></label><label>Description<textarea name="description"></textarea></label><label>Image<input name="image_url" value="assets/"></label><label>Prix<input name="price" type="number" step="0.01" required></label><label>Critiques<input name="review_count" type="number" value="0"></label><button class="button-modern" type="submit">Ajouter produit</button></form><div class="orders-table"><?php foreach($products as $p):?><article class="order-line"><div><b><?=htmlspecialchars($p['name'])?></b><p><?=htmlspecialchars($p['category_name']??'')?> · $<?=number_format((float)$p['price'],2)?></p></div><div><form method="post"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="stock_save"><input type="hidden" name="id" value="<?=htmlspecialchars($p['id'])?>"><label>Stock<input name="quantity" type="number" min="0" value="<?=(int)$p['quantity']?>"></label><button type="submit">Synchroniser</button></form></div><form method="post"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="product_delete"><input type="hidden" name="id" value="<?=htmlspecialchars($p['id'])?>"><button type="submit">Supprimer produit</button></form></article><?php endforeach;?></div></section>
<section class="log-section"><h2>Commandes</h2><div class="orders-table"><?php foreach($orders as $o):?><article class="order-line"><div><b><?=htmlspecialchars($o['id'])?></b><p><?=htmlspecialchars($o['user_name']??'')?></p></div><div>$<?=number_format((float)$o['total'],2)?></div><form method="post"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="order_status"><input type="hidden" name="id" value="<?=htmlspecialchars($o['id'])?>"><select name="status"><?php foreach($statuses as $status):?><option value="<?=$status?>" <?=($o['status']===$status?'selected':'')?>><?=$status?></option><?php endforeach;?></select><button type="submit">Modifier</button></form><form method="post"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="order_delete"><input type="hidden" name="id" value="<?=htmlspecialchars($o['id'])?>"><button type="submit">Supprimer</button></form></article><?php endforeach;?></div></section>
<section class="log-section"><h2>Paniers persistants</h2><div class="orders-table"><?php foreach($carts as $c):?><article class="order-line"><div><b><?=htmlspecialchars($c['user_name']??'')?></b><p><?=htmlspecialchars($c['product_name']??'')?> × <?=(int)($c['quantity']??0)?></p></div><form method="post"><input type="hidden" name="csrf" value="<?=csrfToken()?>"><input type="hidden" name="action" value="cart_delete"><input type="hidden" name="user_id" value="<?=htmlspecialchars((string)$c['user_id'])?>"><input type="hidden" name="product_id" value="<?=htmlspecialchars($c['product_id'])?>"><button type="submit">Supprimer</button></form></article><?php endforeach;?></div></section>
</main></div><?php include __DIR__.'/includes/footer.php';?><script src="php-app.js"></script></body></html>
