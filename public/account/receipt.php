<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
require_once __DIR__.'/../../app/Core/order_receipt.php';

$orderId=(int)($_GET['order']??0);
$pdo=Database::getConnection();
if(is_admin()){
    $stmt=$pdo->prepare('SELECT * FROM orders WHERE id=?');
    $stmt->execute([$orderId]);
}elseif(is_logged()){
    if(guest_can_view_order_receipt($orderId)){
        $stmt=$pdo->prepare('SELECT * FROM orders WHERE id=? AND (user_id=? OR user_id IS NULL)');
    }else{
        $stmt=$pdo->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');
    }
    $stmt->execute([$orderId,(int)$_SESSION['user_id']]);
}elseif(guest_can_view_order_receipt($orderId)){
    $stmt=$pdo->prepare('SELECT * FROM orders WHERE id=? AND user_id IS NULL');
    $stmt->execute([$orderId]);
}else{
    http_response_code(404);
    exit('Récapitulatif introuvable.');
}
$order=$stmt->fetch();
if(!$order){http_response_code(404);exit('Récapitulatif introuvable.');}
$stmt=$pdo->prepare('SELECT product_name,unit_price,quantity FROM order_items WHERE order_id=? ORDER BY id');
$stmt->execute([$orderId]);
$pdf=receipt_pdf($order,$stmt->fetchAll());
$reference=preg_replace('/[^a-zA-Z0-9_-]/','',(string)$order['reference']);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="commande-'.$reference.'.pdf"');
header('Content-Length: '.strlen($pdf));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
echo $pdf;