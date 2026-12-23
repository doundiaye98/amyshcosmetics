<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
$pdo=Database::getConnection();
$pdo->exec("CREATE TABLE IF NOT EXISTS product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image VARCHAR(255) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_product_images_product (product_id)
) ENGINE=InnoDB");
$makeSlug=static function(string $value): string {
  $ascii=function_exists('iconv')?(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value)?:$value):$value;
  return strtolower(trim((string)preg_replace('/[^a-z0-9]+/i','-',$ascii),'-'));
};
$slug=trim($_GET['slug']??'');
if($slug){$stmt=$pdo->prepare('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status="published" AND (p.slug=? OR p.slug IS NULL OR p.slug=\'\')');$stmt->execute([$slug]);$product=null;foreach($stmt->fetchAll() as $candidate){if($candidate['slug']===$slug||$makeSlug((string)$candidate['name'])===$slug){$product=$candidate;break;}} if($product){if(empty($product['slug']))$product['slug']=$makeSlug((string)$product['name']);$images=$pdo->prepare('SELECT image FROM product_images WHERE product_id=? ORDER BY sort_order,id');$images->execute([$product['id']]);$product['images']=array_column($images->fetchAll(),'image'); json_response(['product'=>$product]);} json_response(['error'=>'Produit introuvable'],404);} 
$stmt=$pdo->query('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status="published" ORDER BY p.id DESC');
$products=$stmt->fetchAll();
foreach($products as &$product){
  if(empty($product['slug'])) $product['slug']=$makeSlug((string)$product['name']);
    $images=$pdo->prepare('SELECT image FROM product_images WHERE product_id=? ORDER BY sort_order,id');
    $images->execute([$product['id']]);
    $product['images']=array_column($images->fetchAll(),'image');
}
unset($product);
json_response(['products'=>$products]);
