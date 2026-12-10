<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
$pdo=Database::getConnection();
$slug=trim($_GET['slug']??'');
if($slug){$stmt=$pdo->prepare('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.status="published"');$stmt->execute([$slug]);$product=$stmt->fetch(); $product?json_response(['product'=>$product]):json_response(['error'=>'Produit introuvable'],404);} 
$stmt=$pdo->query('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status="published" ORDER BY p.id DESC');json_response(['products'=>$stmt->fetchAll()]);
