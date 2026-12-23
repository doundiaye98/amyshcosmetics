<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
require_once __DIR__.'/../../app/Core/order_mail.php';
require_once __DIR__.'/../../app/Core/order_receipt.php';
if($_SERVER['REQUEST_METHOD']!=='POST') json_response(['error'=>'Méthode invalide'],405);
$data=json_decode(file_get_contents('php://input'),true);
$items=is_array($data['items']??null)?$data['items']:[];
$name=trim((string)($data['name']??($_SESSION['name']??'')));
$email=strtolower(trim((string)($data['email']??'')));
$phone=trim((string)($data['phone']??''));
$address=trim((string)($data['address']??''));
$currency=$data['currency']??'EUR';
if(!in_array($currency,['EUR','FCFA'],true)||!$items||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($name)<2) json_response(['error'=>'Informations de commande invalides'],422);

$pdo=Database::getConnection();
try{
    $pdo->beginTransaction();
    $total=0.0;
    $itemsDb=[];
    $priceColumn=$currency==='FCFA'?'price_fcfa':'price';
    $stmt=$pdo->prepare('SELECT id,name,price,price_fcfa,stock,status FROM products WHERE id=? FOR UPDATE');
    foreach($items as $item){
        $productId=(int)($item['id']??0);
        $quantity=max(1,(int)($item['quantity']??1));
        if($productId<1) throw new RuntimeException('Produit invalide');
        $stmt->execute([$productId]);
        $product=$stmt->fetch();
        if(!$product||$product['status']!=='published'||(int)$product['stock']<$quantity) throw new RuntimeException('Produit indisponible');
        $price=$product[$priceColumn];
        if($price===null) throw new RuntimeException('Prix indisponible dans cette devise');
        $price=(float)$price;
        $total+=$price*$quantity;
        $itemsDb[]=[$productId,$product['name'],$price,$quantity];
    }
    $reference='AMY-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
    $uid=is_logged()?(int)$_SESSION['user_id']:null;
    $pdo->prepare('INSERT INTO orders(user_id,reference,customer_name,customer_email,customer_phone,shipping_address,total,currency) VALUES(?,?,?,?,?,?,?,?)')->execute([$uid,$reference,$name,$email,$phone,$address,$total,$currency]);
    $orderId=(int)$pdo->lastInsertId();
    $insertItem=$pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,unit_price,quantity) VALUES(?,?,?,?,?)');
    $updateStock=$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
    foreach($itemsDb as $item){
        $insertItem->execute([$orderId,$item[0],$item[1],$item[2],$item[3]]);
        $updateStock->execute([$item[3],$item[0],$item[3]]);
        if($updateStock->rowCount()!==1) throw new RuntimeException('Stock insuffisant');
    }
    audit($uid,'order.create','order',$orderId,['reference'=>$reference,'currency'=>$currency]);
    $pdo->commit();
    if($uid===null) grant_guest_order_receipt($orderId);
    send_order_emails($pdo,['reference'=>$reference,'name'=>$name,'email'=>$email,'phone'=>$phone,'address'=>$address,'total'=>$total,'currency'=>$currency,'payment_method'=>'unknown'],$itemsDb);
    json_response(['success'=>true,'reference'=>$reference,'total'=>$total,'currency'=>$currency,'receipt_url'=>app_url('public/account/receipt.php?order='.$orderId)]);
}catch(Throwable $exception){
    if($pdo->inTransaction()) $pdo->rollBack();
    json_response(['error'=>'Commande refusée'],422);
}