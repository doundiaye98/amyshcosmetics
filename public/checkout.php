<?php
require_once __DIR__.'/../app/Core/bootstrap.php';
try {
  $pdo=Database::getConnection();
} catch(PDOException $exception) {
  error_log('Checkout database connection failed: '.$exception->getMessage());
  http_response_code(503);
  ?>
  <!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Boutique momentanément indisponible — AMYSH</title><link rel="stylesheet" href="../css/styles.css"><link rel="stylesheet" href="../css/premium.css"></head><body class="subpage"><main class="contact-page"><div class="contact-copy"><p class="eyebrow">BOUTIQUE</p><h1>Connexion à la base indisponible.</h1><p>La boutique ne peut pas charger les produits pour le moment. Les identifiants MySQL configurés ne sont pas acceptés.</p></div><div><p>Vérifie le nom de la base et les identifiants MySQL utilisés dans phpMyAdmin. Ce ne sont pas les identifiants de ton compte AMYSH.</p><p>Pour enregistrer les bons paramètres, utilise la configuration initiale :</p><p><a class="btn btn-dark" href="setup-admin.php">Configurer la connexion MySQL</a></p><p>Après configuration, vérifie que <strong>database/schema.sql</strong> a bien été importé dans cette base.</p></div></main></body></html>
  <?php
  exit;
}
$uid=is_logged()?(int)$_SESSION['user_id']:null;
$user=['name'=>'','email'=>'','phone'=>'','address'=>''];
if($uid!==null){
  $stmt=$pdo->prepare('SELECT name,email,phone,address,city,postal_code FROM users WHERE id=?');
  $stmt->execute([$uid]);
  $user=$stmt->fetch()?:$user;
}
$error='';
$success='';
$currency='EUR';
$directBuySlug=(string)($_GET['buy']??'');
if($directBuySlug!==''&&!preg_match('/^[a-z0-9-]{1,170}$/',$directBuySlug)) $directBuySlug='';
$initialCheckoutItems=$directBuySlug!==''?json_encode([['slug'=>$directBuySlug,'quantity'=>1]],JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP):'[]';

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verify();
    $name=trim((string)($_POST['name']??$user['name']));
    $email=strtolower(trim((string)($_POST['email']??$user['email'])));
    $phone=trim((string)($_POST['phone']??''));
    $address=trim((string)($_POST['address']??''));
    $note=trim((string)($_POST['note']??''));
    $currency=(string)($_POST['currency']??'EUR');
    $posted=json_decode((string)($_POST['items']??'[]'),true);
    $items=$directBuySlug!==''?[['slug'=>$directBuySlug,'quantity'=>1]]:(is_array($posted)?$posted:[]);

    if(!in_array($currency,['EUR','FCFA'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($name)<2||!$items||strlen($address)<5){
        $error='Complète tes informations et vérifie ton panier.';
    }else{
        try{
            $pdo->beginTransaction();
            $total=0.0;
            $orderItems=[];
            $priceColumn=$currency==='FCFA'?'price_fcfa':'price';
            $productStmt=$pdo->prepare('SELECT id,name,price,price_fcfa,status,stock FROM products WHERE name=? FOR UPDATE');
            $productBySlugStmt=$pdo->prepare('SELECT id,name,price,price_fcfa,status,stock FROM products WHERE slug=? FOR UPDATE');
            foreach($items as $item){
                $nameItem=trim((string)($item['name']??''));
                $quantity=max(1,(int)($item['quantity']??1));
              $itemSlug=(string)($item['slug']??'');
                $bySlug=$itemSlug!==''&&preg_match('/^[a-z0-9-]{1,170}$/',$itemSlug);
                if($bySlug) $productBySlugStmt->execute([$itemSlug]);
                elseif($nameItem!=='') $productStmt->execute([$nameItem]);
                else continue;
                $product=$bySlug?$productBySlugStmt->fetch():$productStmt->fetch();
                if(!$product) throw new RuntimeException('Produit introuvable.');
                if($product['status']!=='published') throw new RuntimeException('Produit indisponible.');
                if((int)$product['stock']<$quantity) throw new RuntimeException('Stock insuffisant.');
                $price=$product[$priceColumn];
                if($price===null) throw new RuntimeException('Prix non disponible dans la devise choisie.');
                $price=(float)$price;
                $total+=$price*$quantity;
                $orderItems[]=[$product['id'],$product['name'],$price,$quantity];
            }
            if(!$orderItems) throw new RuntimeException('Panier vide.');
            $reference='AMY-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $pdo->prepare('INSERT INTO orders(user_id,reference,customer_name,customer_email,customer_phone,shipping_address,total,currency,note) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$uid,$reference,$name,$email,$phone,$address,$total,$currency,$note]);
            $orderId=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO order_status_history(order_id,status,comment) VALUES(?,"pending","Commande enregistrée")')->execute([$orderId]);
            $insertItem=$pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,unit_price,quantity) VALUES(?,?,?,?,?)');
            $updateStock=$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?');
            foreach($orderItems as $orderItem){
                $insertItem->execute([$orderId,$orderItem[0],$orderItem[1],$orderItem[2],$orderItem[3]]);
                $updateStock->execute([$orderItem[3],$orderItem[0]]);
            }
            if($uid!==null) $pdo->prepare('INSERT INTO notifications(user_id,order_id,title,message) VALUES(?,?,?,?)')->execute([$uid,$orderId,'Commande enregistrée','Ta commande '.$reference.' est enregistrée.']);
            audit($uid,'order.create','order',$orderId,['reference'=>$reference,'currency'=>$currency]);
            $pdo->commit();
            $success=$reference;
        }catch(Throwable $exception){
            if($pdo->inTransaction()) $pdo->rollBack();
            $error=$exception instanceof RuntimeException?$exception->getMessage():'Impossible de valider la commande.';
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Valider ma commande — AMYSH</title><link rel="stylesheet" href="../css/styles.css"><link rel="stylesheet" href="../css/premium.css"><style>.checkout{max-width:1000px;margin:auto;padding:70px 20px}.checkout-grid{display:grid;grid-template-columns:1fr 1fr;gap:30px}.checkout-form,.cart-summary{border:1px solid #ddd;background:#fff;padding:24px}.checkout-form input:not([type=radio]),.checkout-form textarea{width:100%;padding:12px;margin:6px 0 14px}.currency-choice{display:flex;gap:18px;flex-wrap:wrap;margin:8px 0 18px}.currency-choice label{display:flex;gap:8px;align-items:center}.currency-choice input{width:auto;margin:0}.summary-list{padding:0;list-style:none}.summary-list li{display:flex;justify-content:space-between;gap:16px;border-bottom:1px solid #eee;padding:10px 0}.summary-total{font-weight:700;text-align:right}.summary-hint{color:#665b5d;font-size:.92rem}@media(max-width:760px){.checkout-grid{grid-template-columns:1fr}.checkout{padding:40px 16px}}</style></head>
<body class="subpage" data-direct-buy="<?=e($directBuySlug)?>"><main class="checkout"><p class="eyebrow">VALIDATION</p><h1>Finaliser ma commande</h1>
<?php if($success): ?>
  <div class="cart-summary"><h2>Commande validée</h2><p>Référence : <strong><?=e($success)?></strong></p><p>La maison te contactera pour confirmer la commande.</p><?php if(is_logged()): ?><a class="btn btn-dark" href="account/index.php">Voir mes commandes</a><?php else: ?><a class="btn btn-dark" href="../index.php">Retour à la boutique</a><?php endif; ?></div>
<?php else: ?>
  <div class="checkout-grid">
    <form class="checkout-form" method="post">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="items" id="checkout-items" value="<?=e($initialCheckoutItems)?>">
      <fieldset><legend>Devise de la commande</legend><div class="currency-choice"><label><input type="radio" name="currency" value="EUR" <?=$currency==='EUR'?'checked':''?>> Euro (€)</label><label><input type="radio" name="currency" value="FCFA" <?=$currency==='FCFA'?'checked':''?>> FCFA</label></div></fieldset>
      <label>Nom</label><input name="name" value="<?=e($user['name'])?>" required>
      <label>E-mail</label><input name="email" type="email" value="<?=e($user['email'])?>" required>
      <label>Téléphone</label><input name="phone" value="<?=e($user['phone']??'')?>">
      <label>Adresse complète</label><textarea name="address" rows="3" required><?=e($user['address']??'')?></textarea>
      <label>Commentaire</label><textarea name="note" rows="3"></textarea>
      <p class="summary-hint" id="checkout-availability">Les prix en euros et en FCFA sont saisis séparément par la maison.</p>
      <p class="form-error"><?=e($error)?></p><button class="btn btn-dark" id="submit-order" type="submit" disabled>Valider ma commande</button>
    </form>
    <aside class="cart-summary"><h2>Mon panier</h2><ul class="summary-list" id="summary-list"></ul><p id="summary-empty">Ton panier est vide.</p><p class="summary-total" id="summary-total"></p></aside>
  </div>
<?php endif; ?>
</main>
<script>
(() => {
  let names=[];
  try { names=JSON.parse(localStorage.getItem('amysh-panier')||'[]'); if(!Array.isArray(names)) names=[]; }
  catch { names=[]; }
  const directSlug=document.body.dataset.directBuy||'';
  const grouped=directSlug?[{slug:directSlug,name:directSlug,quantity:1}]:names.reduce((result,name)=>{ if(typeof name==='string'&&name.trim()){ const existing=result.find(item=>item.name===name); existing?existing.quantity++:result.push({name,quantity:1}); } return result; },[]);
  const list=document.querySelector('#summary-list');
  const itemsInput=document.querySelector('#checkout-items');
  const currencyInputs=[...document.querySelectorAll('input[name="currency"]')];
  const submitButton=document.querySelector('#submit-order');
  const availability=document.querySelector('#checkout-availability');
  if(itemsInput) itemsInput.value=JSON.stringify(grouped);
  if(!list) return;
  let products=[];
  const formatPrice=(value,currency)=>currency==='FCFA'?`${Number(value).toLocaleString('fr-FR',{maximumFractionDigits:0})} FCFA`:`${Number(value).toLocaleString('fr-FR',{minimumFractionDigits:2,maximumFractionDigits:2})} €`;
  const render=()=>{
    const currency=currencyInputs.find(input=>input.checked)?.value||'EUR';
    list.replaceChildren();
    let total=0;
    let allPriced=true;
    let unavailableMessage='';
    grouped.forEach(item=>{
      const product=products.find(entry=>entry.name.toLowerCase()===item.name.toLowerCase());
      const price=product?.[currency==='FCFA'?'price_fcfa':'price'];
      const li=document.createElement('li');
      const name=document.createElement('span'); name.textContent=`${item.quantity} × ${item.name}`;
      const amount=document.createElement('strong');
      if(!product){amount.textContent='Produit indisponible';allPriced=false;unavailableMessage='Impossible de charger ce produit. Actualise la page ou contacte la maison.';}
      else if(Number(product.stock)<item.quantity){amount.textContent='Rupture de stock';allPriced=false;unavailableMessage='La quantité demandée dépasse le stock disponible.';}
      else if(price===null||price===undefined){amount.textContent='Prix à communiquer';allPriced=false;unavailableMessage=`Le prix en ${currency} de « ${product.name} » n’est pas encore renseigné. La maison doit l’ajouter dans l’administration avant l’achat.`;}
      else {amount.textContent=formatPrice(price,currency);total+=Number(price)*item.quantity;}
      li.append(name,amount);list.append(li);
    });
    const totalElement=document.querySelector('#summary-total');
    if(totalElement) totalElement.textContent=allPriced&&grouped.length?`Total : ${formatPrice(total,currency)}`:'';
    if(submitButton) submitButton.disabled=!allPriced||grouped.length===0;
    if(availability) availability.textContent=unavailableMessage||'Les prix en euros et en FCFA sont saisis séparément par la maison.';
    const empty=document.querySelector('#summary-empty');
    if(empty) empty.hidden=grouped.length>0;
  };
  currencyInputs.forEach(input=>input.addEventListener('change',render));
  fetch('api/products.php').then(response=>response.json()).then(data=>{products=data.products||[];if(directSlug){const product=products.find(entry=>entry.slug===directSlug);if(product) grouped[0].name=product.name;if(itemsInput) itemsInput.value=JSON.stringify(grouped);}render();}).catch(render);
  render();
})();
</script></body></html>