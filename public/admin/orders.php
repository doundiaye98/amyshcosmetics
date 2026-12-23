<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
require_admin();
$pdo=Database::getConnection();
$labels=['pending'=>'En attente','confirmed'=>'Confirmée','preparing'=>'En préparation','shipped'=>'Expédiée','delivered'=>'Livrée','cancelled'=>'Annulée'];
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verify();
    $id=(int)($_POST['id']??0);
    $status=(string)($_POST['status']??'');
    if(isset($labels[$status])){
        try{
            $pdo->beginTransaction();
            $order=$pdo->prepare('SELECT id,user_id,reference FROM orders WHERE id=?');
            $order->execute([$id]);
            $order=$order->fetch();
            if(!$order) throw new RuntimeException('Commande introuvable');
            $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$status,$id]);
            $comment=$labels[$status];
            $pdo->prepare('INSERT INTO order_status_history(order_id,status,comment) VALUES(?,?,?)')->execute([$id,$status,$comment]);
            if($order['user_id']) $pdo->prepare('INSERT INTO notifications(user_id,order_id,title,message) VALUES(?,?,?,?)')->execute([(int)$order['user_id'],$id,'Mise à jour de commande','Ta commande '.$order['reference'].' est maintenant : '.$comment.'.']);
            audit((int)$_SESSION['user_id'],'order.status','order',$id,['status'=>$status]);
            $pdo->commit();
            redirect('orders.php');
        }catch(Throwable $exception){
            if($pdo->inTransaction()) $pdo->rollBack();
            error_log('Mise à jour de commande impossible : '.$exception->getMessage());
            $error='Impossible de modifier le statut de la commande.';
        }
    }else{
        $error='Statut de commande invalide.';
    }
}
$rows=$pdo->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
$itemsByOrder=[];
foreach($pdo->query('SELECT order_id,product_name,unit_price,quantity FROM order_items ORDER BY id')->fetchAll() as $item){
    $itemsByOrder[(int)$item['order_id']][]=$item;
}
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Commandes — AMYSH</title><link rel="stylesheet" href="../../css/styles.css"><link rel="stylesheet" href="admin.css"><style>
.orders-page{max-width:1300px;margin:auto;padding:40px 20px}.orders-table-wrap{overflow-x:auto;background:#fff}.orders-table{width:100%;border-collapse:collapse;min-width:1050px}.orders-table th,.orders-table td{padding:14px 12px;border-bottom:1px solid #e7dde0;text-align:left;vertical-align:top}.order-products{margin:0;padding-left:18px;min-width:210px}.order-products li{margin-bottom:8px}.order-products small,.order-details{color:#665b5d}.order-details{margin-top:8px}.orders-table select,.orders-table button{margin:3px 0}.orders-error{color:#a01320}
</style></head><body><main class="orders-page"><p><a href="index.php">← Tableau de bord</a></p><h1>Commandes</h1>
<?php if($error!==''): ?><p class="orders-error" role="alert"><?=e($error)?></p><?php endif; ?>
<?php if(!$rows): ?><p>Aucune commande pour le moment.</p><?php else: ?>
<div class="orders-table-wrap"><table class="orders-table"><thead><tr><th>Référence</th><th>Client et livraison</th><th>Produits commandés</th><th>Total produits</th><th>Paiement</th><th>Statut</th><th>Date</th></tr></thead><tbody>
<?php foreach($rows as $r): $currency=$r['currency']??'EUR'; $decimals=$currency==='FCFA'?0:2; ?>
<tr><td><strong><?=e($r['reference'])?></strong></td><td><?=e($r['customer_name'])?><br><?=e($r['customer_email'])?><?php if(!empty($r['customer_phone'])): ?><br><?=e($r['customer_phone'])?><?php endif; ?><?php if(!empty($r['shipping_address'])): ?><div class="order-details"><?=nl2br(e($r['shipping_address']))?></div><?php endif; ?></td>
<td><?php if(empty($itemsByOrder[(int)$r['id']])): ?>Aucun article enregistré<?php else: ?><ul class="order-products"><?php foreach($itemsByOrder[(int)$r['id']] as $item): ?><li><strong><?=e($item['product_name'])?></strong><br><small><?=number_format((float)$item['unit_price'],$decimals,',',' ')?> <?=e($currency)?> × <?=(int)$item['quantity']?> = <?=number_format((float)$item['unit_price']*(int)$item['quantity'],$decimals,',',' ')?> <?=e($currency)?></small></li><?php endforeach; ?></ul><?php endif; ?></td>
<td><?=number_format((float)$r['total'],$decimals,',',' ')?> <?=e($currency)?></td><td><?php if(str_starts_with((string)($r['note']??''),'[Paiement : Wave manuel — à vérifier]')): ?>Wave manuel — à vérifier<?php elseif(str_starts_with((string)($r['note']??''),'[Paiement : à convenir avec la maison]')): ?>À convenir<?php else: ?>Non précisé<?php endif; ?></td>
<td><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><label for="status-<?=(int)$r['id']?>">Statut</label><select id="status-<?=(int)$r['id']?>" name="status"><?php foreach($labels as $value=>$label): ?><option value="<?=e($value)?>" <?=$r['status']===$value?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select><button type="submit">Changer</button></form></td><td><?=e($r['created_at'])?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></main></body></html>