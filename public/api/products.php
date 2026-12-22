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
$slug=trim($_GET['slug']??'');
if($slug){$stmt=$pdo->prepare('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.status="published"');$stmt->execute([$slug]);$product=$stmt->fetch(); if($product){$images=$pdo->prepare('SELECT image FROM product_images WHERE product_id=? ORDER BY sort_order,id');$images->execute([$product['id']]);$product['images']=array_column($images->fetchAll(),'image'); json_response(['product'=>$product]);} json_response(['error'=>'Produit introuvable'],404);} 
$stmt=$pdo->query('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status="published" ORDER BY p.id DESC');
$products=$stmt->fetchAll();
foreach($products as &$product){
    $images=$pdo->prepare('SELECT image FROM product_images WHERE product_id=? ORDER BY sort_order,id');
    $images->execute([$product['id']]);
    $product['images']=array_column($images->fetchAll(),'image');
}
unset($product);
json_response(['products'=>$products]);
