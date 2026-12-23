<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
try {
$pdo=Database::getConnection();
$setting=['eyebrow'=>'NOS ESSENTIELS RÉUNIS','title'=>'LES COFFRETS AMYSH'];
if($pdo->query("SHOW TABLES LIKE 'coffret\\_settings'")->fetchColumn()) $setting=$pdo->query('SELECT eyebrow,title FROM coffret_settings WHERE id=1')->fetch()?:$setting;
if(!$pdo->query("SHOW TABLES LIKE 'coffrets'")->fetchColumn()) json_response(['setting'=>$setting,'coffrets'=>[]]);
$columns=$pdo->query('SHOW COLUMNS FROM coffrets')->fetchAll(PDO::FETCH_COLUMN);
$priceFields=in_array('price_eur',$columns,true)&&in_array('price_fcfa',$columns,true)?'price_eur,price_fcfa':'NULL AS price_eur,NULL AS price_fcfa';
$coffrets=$pdo->query("SELECT id,category,title,description,image,button_text,link,$priceFields FROM coffrets WHERE status='published' ORDER BY sort_order ASC,id DESC")->fetchAll();
json_response(['setting'=>$setting,'coffrets'=>$coffrets]);
} catch (Throwable $exception) {
	error_log('Coffrets API unavailable: '.$exception->getMessage());
	json_response(['error'=>'Coffrets momentanément indisponibles'],503);
}
