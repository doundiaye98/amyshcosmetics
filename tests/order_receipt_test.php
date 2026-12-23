<?php
require_once __DIR__.'/../app/Core/order_receipt.php';

function verify(bool $condition, string $message): void {
    if(!$condition) throw new RuntimeException($message);
}

$_SESSION=[];
verify(!guest_can_view_order_receipt(42),'Une commande ne doit pas être accessible sans autorisation.');
grant_guest_order_receipt(42);
verify(guest_can_view_order_receipt(42),'La session invitée doit pouvoir accéder à sa commande.');
verify(!guest_can_view_order_receipt(43),'Une autre commande ne doit pas être accessible.');
$_SESSION['guest_order_receipts'][42]=time()-1;
verify(!guest_can_view_order_receipt(42),'Une autorisation expirée doit être refusée.');
for($i=1;$i<=21;$i++) grant_guest_order_receipt($i);
verify(count($_SESSION['guest_order_receipts'])===20,'Le nombre de reçus invités doit rester limité.');
verify(!guest_can_view_order_receipt(1)&&guest_can_view_order_receipt(21),'Les autorisations anciennes sont supprimées.');

$order=['reference'=>'AMY-TEST','created_at'=>'2026-12-23 10:00:00','status'=>'pending','customer_name'=>'Élodie (Test)','customer_email'=>'client@example.test','customer_phone'=>'0123456789','shipping_address'=>"1 rue des Roses\nParis",'total'=>37.8,'currency'=>'EUR','note'=>'[Paiement : Wave manuel — à vérifier]'];
$items=[['product_name'=>'Crème éclat','unit_price'=>12.6,'quantity'=>3]];
$pdf=receipt_pdf($order,$items);
verify(str_starts_with($pdf,'%PDF-1.4'),'En-tête PDF invalide.');
verify(strpos($pdf,'/Count 1')!==false,'La petite commande doit tenir sur une page.');
verify(strpos($pdf,"Cr\xE8me \xE9clat")!==false,'Les accents doivent être conservés en WinAnsi.');
verify(strpos($pdf,'\(Test\)')!==false,'Les parenthèses doivent être échappées.');
verify(strpos($pdf,'3 x 12,60 EUR = 37,80 EUR')!==false,'Le détail du montant est incorrect.');
verify(strpos($pdf,'Document non valable comme facture')!==false,'Le document ne doit pas prétendre être une facture.');
verify(strpos($pdf,'paiement')!==false,'Le paiement doit être précisé.');
$order['currency']='FCFA';
$order['total']=37500;
$items[0]['unit_price']=12500;
$items=array_fill(0,70,$items[0]);
$pdf=receipt_pdf($order,$items);
verify(preg_match('~/Count ([0-9]+)~',$pdf,$match)===1&&(int)$match[1]>1,'Une longue commande doit occuper plusieurs pages.');
verify(substr_count($pdf,'12 500 FCFA = 37 500 FCFA')===70,'Tous les articles FCFA doivent être présents.');
verify(preg_match('/startxref\n([0-9]+)\n%%EOF/', $pdf,$match)===1&&substr($pdf,(int)$match[1],4)==='xref','La table des références du PDF est invalide.');
preg_match_all('/(\d{10}) 00000 n \n/', $pdf,$offsets);
foreach($offsets[1] as $index=>$offset){
    verify(str_starts_with(substr($pdf,(int)$offset),($index+1).' 0 obj'),"Référence PDF invalide pour l'objet ".($index+1));
}
echo "Tests du récapitulatif PDF réussis.\n";