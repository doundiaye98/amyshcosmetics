<?php
require_once __DIR__.'/../app/Core/bootstrap.php';
require_once __DIR__.'/../app/Core/order_mail.php';
require_once __DIR__.'/../app/Core/order_receipt.php';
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
$paymentMethod='contact';
$orderTotal=0;
$waveQrImageName=basename((string)(getenv('WAVE_QR_IMAGE')?:'wave.jpg'));
if(!preg_match('/^[a-zA-Z0-9._-]+\.(?:jpg|jpeg|png|webp)$/i',$waveQrImageName)) $waveQrImageName='wave.jpg';
$waveQrImagePath=__DIR__.'/../'.$waveQrImageName;
$wavePaymentMode=getenv('WAVE_PAYMENT_MODE')?:'manual_qr';
$wavePaymentEnabled=$wavePaymentMode==='manual_qr'&&is_file($waveQrImagePath);
$wavePhone=preg_replace('/[^+0-9]/','',(string)(getenv('WAVE_MERCHANT_PHONE')?:'+221756511051'));
if(!preg_match('/^\+[1-9][0-9]{6,14}$/',$wavePhone)) $wavePhone='+221756511051';
$waveQrImageUrl='../'.$waveQrImageName;
$waveQrOriginalPhoto=$waveQrImageName==='wave.jpg';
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
    $paymentMethod=(string)($_POST['payment_method']??'contact');
    $posted=json_decode((string)($_POST['items']??'[]'),true);
    $items=$directBuySlug!==''?[['slug'=>$directBuySlug,'quantity'=>1]]:(is_array($posted)?$posted:[]);

    if(!in_array($paymentMethod,['contact','wave'],true)){
      $error='Choisis un mode de paiement valide.';
    }elseif($paymentMethod==='wave'&&!$wavePaymentEnabled){
      $error='Le paiement Wave est momentanément indisponible. Contacte la maison pour convenir du paiement.';
    }elseif($paymentMethod==='wave'&&$currency!=='FCFA'){
      $error='Le paiement Wave est disponible pour les commandes en FCFA.';
    }elseif(!in_array($currency,['EUR','FCFA'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($name)<2||!$items||strlen($address)<5){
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
                if(!$product&&$bySlug){
                  $legacyProducts=$pdo->query("SELECT id,name,price,price_fcfa,status,stock FROM products WHERE (slug='' OR slug IS NULL) AND status='published' FOR UPDATE")->fetchAll();
                  $matches=[];
                  foreach($legacyProducts as $candidate){
                    $ascii=function_exists('iconv')?(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$candidate['name'])?:$candidate['name']):$candidate['name'];
                    $candidateSlug=strtolower(trim((string)preg_replace('/[^a-z0-9]+/i','-',$ascii),'-'));
                    if($candidateSlug===$itemSlug) $matches[]=$candidate;
                  }
                  if(count($matches)===1) $product=$matches[0];
                }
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
            $note=($paymentMethod==='wave'?'[Paiement : Wave manuel — à vérifier]':'[Paiement : à convenir avec la maison]').($note!==''?"\n".$note:'');
            $pdo->prepare('INSERT INTO orders(user_id,reference,customer_name,customer_email,customer_phone,shipping_address,total,currency,note) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$uid,$reference,$name,$email,$phone,$address,$total,$currency,$note]);
            $orderId=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO order_status_history(order_id,status,comment) VALUES(?,"pending","Commande enregistrée")')->execute([$orderId]);
            $insertItem=$pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,unit_price,quantity) VALUES(?,?,?,?,?)');
            $updateStock=$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
            foreach($orderItems as $orderItem){
                $insertItem->execute([$orderId,$orderItem[0],$orderItem[1],$orderItem[2],$orderItem[3]]);
              $updateStock->execute([$orderItem[3],$orderItem[0],$orderItem[3]]);
              if($updateStock->rowCount()!==1) throw new RuntimeException('Stock insuffisant pour la quantité demandée.');
            }
            if($uid!==null) $pdo->prepare('INSERT INTO notifications(user_id,order_id,title,message) VALUES(?,?,?,?)')->execute([$uid,$orderId,'Commande enregistrée','Ta commande '.$reference.' est enregistrée.']);
            audit($uid,'order.create','order',$orderId,['reference'=>$reference,'currency'=>$currency]);
            $pdo->commit();
            $success=$reference;
            $orderTotal=$total;
            if($uid===null) grant_guest_order_receipt($orderId);
            send_order_emails($pdo,['reference'=>$reference,'name'=>$name,'email'=>$email,'phone'=>$phone,'address'=>$address,'total'=>$total,'currency'=>$currency,'payment_method'=>$paymentMethod],$orderItems);
        }catch(Throwable $exception){
            if($pdo->inTransaction()) $pdo->rollBack();
            $error=$exception instanceof RuntimeException?$exception->getMessage():'Impossible de valider la commande.';
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Valider ma commande — AMYSH</title><link rel="stylesheet" href="../css/styles.css"><link rel="stylesheet" href="../css/premium.css"><link rel="stylesheet" href="../css/chatbot.css?v=20261223"><style>.checkout{max-width:1000px;margin:auto;padding:70px 20px}.checkout-grid{display:grid;grid-template-columns:1fr 1fr;gap:30px}.checkout-form,.cart-summary{border:1px solid #ddd;background:#fff;padding:24px}.checkout-form input:not([type=radio]),.checkout-form textarea{width:100%;padding:12px;margin:6px 0 14px}.currency-choice{display:flex;gap:18px;flex-wrap:wrap;margin:8px 0 18px}.currency-choice label{display:flex;gap:8px;align-items:center}.currency-choice input{width:auto;margin:0}.summary-list{padding:0;list-style:none}.summary-list li{display:flex;justify-content:space-between;gap:16px;border-bottom:1px solid #eee;padding:10px 0}.summary-total{font-weight:700;text-align:right}.summary-hint{color:#665b5d;font-size:.92rem}@media(max-width:760px){.checkout-grid{grid-template-columns:1fr}.checkout{padding:40px 16px}}</style></head>
<style>
.wave-qr-frame{width:min(100%,320px);margin:18px auto;overflow:hidden;border-radius:8px;background:#fff}
.wave-qr-frame img{display:block;width:100%;height:auto;object-fit:contain}
.wave-qr-photo{position:relative;aspect-ratio:1}
.wave-qr-photo img{position:absolute;top:-100%;left:-35.85%;width:181.13%;max-width:none;height:auto}
</style>
<body class="subpage" data-direct-buy="<?=e($directBuySlug)?>" data-order-success="<?=$success!==''?'1':'0'?>"><main class="checkout"><p class="eyebrow">VALIDATION</p><h1>Finaliser ma commande</h1>
<?php if($success): ?>
  <div class="cart-summary"><h2>Commande enregistrée</h2><p>Référence : <strong><?=e($success)?></strong></p>
    <?php if($paymentMethod==='wave'): ?>
      <h3>Paiement Wave manuel</h3>
      <p>Montant à payer : <strong><?=number_format($orderTotal,0,',',' ')?> FCFA</strong></p>
      <p>Ce montant concerne les produits. Les frais et modalités de livraison sont à confirmer auprès de la maison.</p>
      <p>Scanne ce code avec l’application Wave pour effectuer ton paiement. Sur mobile, tu peux aussi ouvrir l’image sur un autre appareil. Vérifie le bénéficiaire avant de payer.</p>
      <div class="wave-qr-frame<?= $waveQrOriginalPhoto?' wave-qr-photo':'' ?>">
        <img src="<?=e($waveQrImageUrl)?>" alt="Code Wave à scanner pour payer">
      </div>
      <p>Une fois le paiement effectué, contactez la maison avec votre référence de commande. Votre paiement sera vérifié avant confirmation.</p>
    <?php else: ?><p>La maison te contactera pour convenir du paiement et confirmer la commande.</p><?php endif; ?>
    <p><a class="btn btn-dark" href="account/receipt.php?order=<?=(int)$orderId?>">Télécharger le récapitulatif PDF</a></p>
    <p>Ce document récapitule la commande ; il ne constitue pas une facture ni une preuve de paiement.</p>
    <?php if(!is_logged()): ?><p>Pour une commande invitée, le téléchargement reste disponible dans ce navigateur pendant la session, au maximum 24 heures.</p><?php endif; ?>
    <?php if(is_logged()): ?><a class="btn btn-dark" href="account/index.php">Voir mes commandes</a><?php else: ?><a class="btn btn-dark" href="../index.php">Retour à la boutique</a><?php endif; ?></div>
<?php else: ?>
  <div class="checkout-grid">
    <form class="checkout-form" method="post">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="items" id="checkout-items" value="<?=e($initialCheckoutItems)?>">
      <fieldset><legend>Devise de la commande</legend><div class="currency-choice"><label><input type="radio" name="currency" value="EUR" <?=$currency==='EUR'?'checked':''?>> Euro (€)</label><label><input type="radio" name="currency" value="FCFA" <?=$currency==='FCFA'?'checked':''?>> FCFA</label></div></fieldset>
      <fieldset><legend>Mode de paiement</legend><div class="currency-choice"><label><input type="radio" name="payment_method" value="contact" <?=$paymentMethod==='contact'?'checked':''?>> À convenir avec la maison</label><?php if($wavePaymentEnabled): ?><label><input type="radio" name="payment_method" value="wave" <?=$paymentMethod==='wave'?'checked':''?>> Wave manuel (FCFA)</label><?php endif; ?></div><p class="summary-hint"><?php if($wavePaymentEnabled): ?>Pour Wave, le code à scanner s’affichera après l’enregistrement de la commande. Le paiement sera vérifié manuellement.<?php else: ?>Wave est temporairement indisponible. Contactez la maison pour convenir du paiement.<?php endif; ?> Le paiement par carte bancaire n’est pas encore disponible.</p></fieldset>
      <label>Nom</label><input name="name" value="<?=e($user['name'])?>" required>
      <label>E-mail</label><input name="email" type="email" value="<?=e($user['email'])?>" required>
      <label>Téléphone</label><input name="phone" value="<?=e($user['phone']??'')?>">
      <label>Adresse complète</label><textarea name="address" rows="3" required><?=e($user['address']??'')?></textarea>
      <label>Commentaire</label><textarea name="note" rows="3"></textarea>
      <p class="summary-hint">Les prix affichés concernent les produits. Les frais et délais de livraison ainsi que les conditions de retour sont à confirmer auprès de la maison avant la commande. <a href="../contact.php">Contacter la maison</a></p>
      <p class="summary-hint" id="checkout-availability">Les prix en euros et en FCFA sont saisis séparément par la maison.</p>
      <p class="form-error"><?=e($error)?></p><button class="btn btn-dark" id="submit-order" type="submit" disabled style="opacity:.5;cursor:not-allowed">Valider ma commande</button>
    </form>
    <aside class="cart-summary"><h2>Mon panier</h2><ul class="summary-list" id="summary-list"></ul><p id="summary-empty">Ton panier est vide.</p><p class="summary-total" id="summary-total"></p></aside>
  </div>
<?php endif; ?>
</main>
<script>
(() => {
  let names=[];
  if(document.body.dataset.orderSuccess==='1'){
    if(!document.body.dataset.directBuy){try{localStorage.removeItem('amysh-panier');}catch{}}
    try{sessionStorage.removeItem('amysh-panier-commande');}catch{}
    return;
  }
  try { names=JSON.parse(sessionStorage.getItem('amysh-panier-commande')||localStorage.getItem('amysh-panier')||'[]'); if(!Array.isArray(names)) names=[]; }
  catch { names=[]; }
  const directSlug=document.body.dataset.directBuy||'';
  const grouped=directSlug?[{slug:directSlug,name:directSlug,quantity:1}]:names.reduce((result,name)=>{ if(typeof name==='string'&&name.trim()){ const existing=result.find(item=>item.name===name); existing?existing.quantity++:result.push({name,quantity:1}); } return result; },[]);
  const list=document.querySelector('#summary-list');
  const itemsInput=document.querySelector('#checkout-items');
  const currencyInputs=[...document.querySelectorAll('input[name="currency"]')];
  const paymentInputs=[...document.querySelectorAll('input[name="payment_method"]')];
  const submitButton=document.querySelector('#submit-order');
  const availability=document.querySelector('#checkout-availability');
  if(itemsInput) itemsInput.value=JSON.stringify(grouped);
  if(!list) return;
  let products=[];
  let catalogLoaded=false;
  let catalogFailed=false;
  const formatPrice=(value,currency)=>currency==='FCFA'?`${Number(value).toLocaleString('fr-FR',{maximumFractionDigits:0})} FCFA`:`${Number(value).toLocaleString('fr-FR',{minimumFractionDigits:2,maximumFractionDigits:2})} €`;
  const removeUnavailableItem=(item)=>{
    const index=grouped.indexOf(item);
    if(index<0)return;
    grouped.splice(index,1);
    if(!directSlug){
      names=names.filter(name=>typeof name!=='string'||name.toLowerCase()!==item.name.toLowerCase());
      try{sessionStorage.setItem('amysh-panier-commande',JSON.stringify(names));}catch{}
      try{if(localStorage.getItem('amysh-confidentialite')==='accepte')localStorage.setItem('amysh-panier',JSON.stringify(names));}catch{}
    }
    if(itemsInput)itemsInput.value=JSON.stringify(grouped);
    render();
  };
  const render=()=>{
    const currency=currencyInputs.find(input=>input.checked)?.value||'EUR';
    const paymentMethod=paymentInputs.find(input=>input.checked)?.value||'contact';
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
      if(!product){amount.textContent=catalogFailed?'Catalogue inaccessible':'Non publié au catalogue';allPriced=false;unavailableMessage=catalogFailed?'Impossible de charger le catalogue des produits. Actualise la page ou contacte la maison.':`« ${item.name} » n’est pas disponible à la vente. Retire-le du panier ou contacte la maison.`;const remove=document.createElement('button');remove.type='button';remove.className='remove-cart-item';remove.textContent='Retirer';remove.setAttribute('aria-label',`Retirer ${item.name} du panier`);Object.assign(remove.style,{marginLeft:'8px',padding:'4px 8px',border:'1px solid #4c050c',background:'#fff',color:'#4c050c',cursor:'pointer'});remove.addEventListener('click',()=>directSlug?window.location.assign('../index.php#produits'):removeUnavailableItem(item));li.append(remove);}
      else if(Number(product.stock)<item.quantity){amount.textContent='Rupture de stock';allPriced=false;unavailableMessage='La quantité demandée dépasse le stock disponible.';}
      else if(price===null||price===undefined){amount.textContent='Prix à communiquer';allPriced=false;unavailableMessage=`Le prix en ${currency} de « ${product.name} » n’est pas encore renseigné. La maison doit l’ajouter dans l’administration avant l’achat.`;}
      else {amount.textContent=formatPrice(price,currency);total+=Number(price)*item.quantity;}
      li.append(name,amount);list.append(li);
    });
    if(paymentMethod==='wave'&&currency!=='FCFA'){allPriced=false;unavailableMessage='Choisis la devise FCFA pour payer avec Wave.';}
    const totalElement=document.querySelector('#summary-total');
    if(totalElement) totalElement.textContent=allPriced&&grouped.length?`Total produits (hors livraison) : ${formatPrice(total,currency)}`:'';
    if(submitButton){submitButton.disabled=!catalogLoaded||!allPriced||grouped.length===0;submitButton.style.opacity=submitButton.disabled?'.5':'';submitButton.style.cursor=submitButton.disabled?'not-allowed':'';}
    if(availability) availability.textContent=unavailableMessage||'Les prix en euros et en FCFA sont saisis séparément par la maison.';
    const empty=document.querySelector('#summary-empty');
    if(empty) empty.hidden=grouped.length>0;
  };
  currencyInputs.forEach(input=>input.addEventListener('change',render));
  paymentInputs.forEach(input=>input.addEventListener('change',render));
  fetch('api/products.php',{cache:'no-store',headers:{Accept:'application/json'}}).then(response=>{if(!response.ok)throw new Error('Catalogue indisponible');return response.json();}).then(data=>{if(!Array.isArray(data.products))throw new Error('Réponse catalogue invalide');products=data.products;catalogLoaded=true;if(directSlug){const product=products.find(entry=>entry.slug===directSlug);if(product)grouped[0].name=product.name;if(itemsInput)itemsInput.value=JSON.stringify(grouped);}render();}).catch(()=>{catalogFailed=true;catalogLoaded=true;render();});
  render();
})();
</script><section class="amysh-chat" data-products-endpoint="api/products.php" data-contact-url="../contact.php" data-checkout-url="checkout.php" aria-label="Assistant AMYSH"><button class="amysh-chat-launcher" type="button" aria-expanded="false" aria-controls="amysh-chat-panel"><span aria-hidden="true">✦</span><span class="amysh-chat-launcher-label">Besoin d’aide ?</span></button><div class="amysh-chat-panel" id="amysh-chat-panel" hidden><header class="amysh-chat-header"><div><p>AMYSH COSMETICS</p><h2>La maison vous répond</h2><span>Assistant boutique · réponses immédiates</span></div><button type="button" class="amysh-chat-close" aria-label="Fermer l’assistant">×</button></header><div class="amysh-chat-messages" role="log" aria-live="polite" aria-relevant="additions text" aria-label="Conversation avec l’assistant"></div><div class="amysh-chat-quick" aria-label="Questions fréquentes"><button type="button" data-chat-question="Quels produits proposez-vous ?">Les produits</button><button type="button" data-chat-question="Comment payer avec Wave ?">Paiement Wave</button><button type="button" data-chat-question="Comment se passe la livraison ?">Livraison</button><button type="button" data-chat-question="Je veux contacter la maison.">Contacter la maison</button></div><form class="amysh-chat-form"><label class="sr" for="amysh-chat-input">Votre question</label><input id="amysh-chat-input" name="message" maxlength="500" autocomplete="off" placeholder="Écrivez votre question…" required><button type="submit" aria-label="Envoyer la question">Envoyer</button></form><p class="amysh-chat-privacy">Les messages ne sont pas enregistrés. Assistant automatique, pas un conseil médical.</p></div></section><script src="../js/chatbot.js?v=20261223-1" defer></script></body></html>