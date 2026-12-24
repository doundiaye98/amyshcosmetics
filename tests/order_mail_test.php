<?php
require_once __DIR__.'/../app/Core/order_mail.php';
require_once __DIR__.'/../vendor/autoload.php';

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

$order=['reference'=>'AMY-TEST','name'=>'Élodie <Test>','email'=>'client@example.test','phone'=>'0123456789','address'=>"1 rue des Roses\nParis",'total'=>37.8,'currency'=>'EUR','payment_method'=>'wave'];
$items=[[1,'Rouge <brillant>',12.6,3]];
putenv('APP_URL=https://example.test/boutique');
$customer=order_mail_content($order,$items,false);
$admin=order_mail_content($order,$items,true);
check(strpos($customer['html'],'Rouge &lt;brillant&gt;')!==false,'Nom du produit échappé');
check(strpos($customer['html'],'Élodie &lt;Test&gt;')!==false,'Nom du client échappé');
check(strpos($customer['text'],'12,60 € × 3 = 37,80 €')!==false,'Prix et quantité EUR');
check(strpos($customer['text'],'paiement à vérifier')!==false,'Paiement Wave non confirmé');
check(strpos($customer['text'],'Frais et modalités à confirmer')!==false,'Livraison à confirmer');
check(strpos($admin['text'],'client@example.test')!==false,'Coordonnées client pour administrateur');
check(strpos($admin['text'],'0123456789')!==false,'Téléphone pour administrateur');
check(strpos($admin['html'],'https://example.test/boutique/public/admin/orders.php')!==false,'Lien vers les commandes administrateur');
check(strpos($customer['html'],'public/admin/orders.php')===false,'Pas de lien administrateur dans le message client');
check(strpos($customer['text'],'client@example.test')===false,'Coordonnées administrateur non ajoutées au message client');
$order['currency']='FCFA';
$order['total']=37500;
$order['payment_method']='contact';
$items[0][2]=12500;
$fcfa=order_mail_content($order,$items,false);
check(strpos($fcfa['text'],'12 500 FCFA × 3 = 37 500 FCFA')!==false,'Prix et quantité FCFA');
check(strpos($fcfa['text'],'À convenir avec la maison')!==false,'Paiement à convenir');
$mail = new \PHPMailer\PHPMailer\PHPMailer(true);
$mail->isSMTP();
$mail->CharSet = 'UTF-8';
$mail->setFrom('shop@example.test', 'AMYSH COSMETICS');
$mail->addAddress($order['email']);
$mail->isHTML(true);
$mail->Subject = $customer['subject'];
$mail->Body = $customer['html'];
$mail->AltBody = $customer['text'];
check($mail->preSend(), 'Préparation du message SMTP impossible');
check(strpos($mail->getSentMIMEMessage(), 'multipart/alternative') !== false, 'Le message doit contenir les versions HTML et texte');
echo "Tests des e-mails de commande réussis.\n";