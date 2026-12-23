<?php
/** Autorise temporairement la session ayant passé une commande invitée. */
function grant_guest_order_receipt(int $orderId): void {
    $now=time();
    $receipts=is_array($_SESSION['guest_order_receipts']??null)?$_SESSION['guest_order_receipts']:[];
    $receipts=array_filter($receipts,static function($expiry) use ($now){return is_int($expiry)&&$expiry>$now;});
    $receipts[$orderId]=$now+86400;
    $_SESSION['guest_order_receipts']=array_slice($receipts,-20,null,true);
}

function guest_can_view_order_receipt(int $orderId): bool {
    $expiry=$_SESSION['guest_order_receipts'][$orderId]??0;
    return is_int($expiry)&&$expiry>time();
}

function receipt_money($value, string $currency): string {
    return number_format((float)$value,$currency==='FCFA'?0:2,',',' ').' '.$currency;
}

/** Produit un PDF texte multipage ; les polices standard utilisent WinAnsi. */
function receipt_pdf(array $order, array $items): string {
    $currency=($order['currency']??'EUR')==='FCFA'?'FCFA':'EUR';
    $statuses=['pending'=>'En attente','confirmed'=>'Confirmée','preparing'=>'En préparation','shipped'=>'Expédiée','delivered'=>'Livrée','cancelled'=>'Annulée'];
    $status=$statuses[$order['status']??'']??'Non précisé';
    $note=(string)($order['note']??'');
    $payment=str_starts_with($note,'[Paiement : Wave manuel — à vérifier]')?'Wave manuel - paiement à vérifier':(str_starts_with($note,'[Paiement : à convenir avec la maison]')?'À convenir avec la maison':'Non précisé');
    $lines=['AMYSH COSMETICS','RÉCAPITULATIF DE COMMANDE','Document non valable comme facture ou preuve de paiement.','',
        'Référence : '.($order['reference']??''),'Date de commande : '.($order['created_at']??''),'Statut de la commande : '.$status,'',
        'CLIENT','Nom : '.($order['customer_name']??''),'E-mail : '.($order['customer_email']??'')];
    if(!empty($order['customer_phone'])) $lines[]='Téléphone : '.$order['customer_phone'];
    if(!empty($order['shipping_address'])) $lines[]='Adresse de livraison : '.$order['shipping_address'];
    $lines[]='';
    $lines[]='ARTICLES COMMANDÉS';
    foreach($items as $item){
        $quantity=(int)$item['quantity'];
        $lines[]=$item['product_name'];
        $lines[]='  '.$quantity.' x '.receipt_money($item['unit_price'],$currency).' = '.receipt_money((float)$item['unit_price']*$quantity,$currency);
    }
    if(!$items) $lines[]='Aucun article enregistré.';
    $lines[]='';
    $lines[]='TOTAL PRODUITS : '.receipt_money($order['total']??0,$currency);
    $lines[]='Paiement : '.$payment;
    $lines[]='Frais et modalités de livraison à confirmer avec la maison.';
    $lines[]='Ce document ne confirme pas le paiement.';
    $lines[]='';
    $lines[]='Merci pour votre confiance.';

    $wrapped=[];
    foreach($lines as $line){
        $line=str_replace(["\r\n","\r"],"\n",(string)$line);
        $encoded=function_exists('iconv')?iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$line):false;
        if($encoded===false) $encoded=preg_replace('/[^\x20-\x7E\n]/','?',$line);
        $encoded=preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/',' ',$encoded);
        foreach(explode("\n",$encoded) as $paragraph){
            foreach(explode("\n",wordwrap($paragraph,70,"\n",true)) as $part) $wrapped[]=$part;
        }
    }
    $pages=array_chunk($wrapped,47);
    $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];
    $pageRefs=[];
    foreach($pages as $index=>$pageLines){
        $pageId=4+$index*2;
        $streamId=$pageId+1;
        $pageRefs[]=$pageId.' 0 R';
        $stream="BT /F1 10 Tf 45 795 Td 15 TL\n";
        foreach($pageLines as $line){
            $escaped=str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$line);
            $stream.='('.$escaped.") Tj T*\n";
        }
        $stream.='ET';
        $objects[$pageId]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$streamId.' 0 R >>';
        $objects[$streamId]='<< /Length '.strlen($stream).">>\nstream\n".$stream."\nendstream";
    }
    $objects[2]='<< /Type /Pages /Kids ['.implode(' ',$pageRefs).'] /Count '.count($pageRefs).' >>';
    ksort($objects);
    $pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets=[0];
    foreach($objects as $id=>$object){$offsets[$id]=strlen($pdf);$pdf.=$id." 0 obj\n".$object."\nendobj\n";}
    $xref=strlen($pdf);
    $size=count($objects)+1;
    $pdf.="xref\n0 ".$size."\n0000000000 65535 f \n";
    for($i=1;$i<$size;$i++) $pdf.=sprintf("%010d 00000 n \n",$offsets[$i]);
    return $pdf."trailer\n<< /Size ".$size." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
}