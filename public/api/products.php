<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
try {
$pdo=Database::getConnection();
$hasImagesTable=(bool)$pdo->query("SHOW TABLES LIKE 'product\\_images'")->fetchColumn();
$makeSlug=static function(string $value): string {
  $ascii=function_exists('iconv')?(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value)?:$value):$value;
  return strtolower(trim((string)preg_replace('/[^a-z0-9]+/i','-',$ascii),'-'));
};
$slug=trim($_GET['slug']??'');
if($slug){$stmt=$pdo->prepare('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status="published" AND (p.slug=? OR p.slug IS NULL OR p.slug=\'\')');$stmt->execute([$slug]);$product=null;foreach($stmt->fetchAll() as $candidate){if($candidate['slug']===$slug||(empty($candidate['slug'])&&$makeSlug((string)$candidate['name'])===$slug)){$product=$candidate;break;}} if($product){if(empty($product['slug']))$product['slug']=$makeSlug((string)$product['name']);$product['images']=[];if($hasImagesTable){$images=$pdo->prepare('SELECT image FROM product_images WHERE product_id=? ORDER BY sort_order,id');$images->execute([$product['id']]);$product['images']=array_column($images->fetchAll(),'image');} json_response(['product'=>$product]);} json_response(['error'=>'Produit introuvable'],404);} 
$stmt=$pdo->query('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status="published" ORDER BY p.id DESC');
$products=$stmt->fetchAll();
$imagesByProduct=[];
if($products&&$hasImagesTable){
  $ids=array_map(static function($product){return (int)$product['id'];},$products);
  foreach(array_chunk($ids,500) as $chunk){
    $placeholders=implode(',',array_fill(0,count($chunk),'?'));
    $images=$pdo->prepare("SELECT product_id,image FROM product_images WHERE product_id IN ($placeholders) ORDER BY product_id,sort_order,id");
    $images->execute($chunk);
    foreach($images->fetchAll() as $image) $imagesByProduct[(int)$image['product_id']][]=$image['image'];
  }
}
foreach($products as &$product){
  if(empty($product['slug'])) $product['slug']=$makeSlug((string)$product['name']);
  $product['images']=$imagesByProduct[(int)$product['id']]??[];
}
unset($product);
json_response(['products'=>$products]);
} catch (Throwable $exception) {
  error_log('Products API unavailable: '.$exception->getMessage());
  json_response(['error'=>'Catalogue momentanément indisponible'],503);
}
