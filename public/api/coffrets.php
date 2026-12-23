<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
$pdo=Database::getConnection();
$pdo->exec("CREATE TABLE IF NOT EXISTS coffret_settings (id TINYINT UNSIGNED PRIMARY KEY, eyebrow VARCHAR(150) NOT NULL DEFAULT 'NOS ESSENTIELS RÉUNIS', title VARCHAR(150) NOT NULL DEFAULT 'LES COFFRETS AMYSH', updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS coffrets (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category VARCHAR(150) NOT NULL, title VARCHAR(150) NOT NULL, description TEXT NULL, image VARCHAR(255) NULL, button_text VARCHAR(100) NOT NULL DEFAULT 'Voir le coffret', link VARCHAR(255) NOT NULL DEFAULT '#produits', sort_order INT UNSIGNED NOT NULL DEFAULT 0, status ENUM('draft','published') NOT NULL DEFAULT 'published', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
$pdo->exec("INSERT IGNORE INTO coffret_settings(id,eyebrow,title) VALUES(1,'NOS ESSENTIELS RÉUNIS','LES COFFRETS AMYSH')");
$setting=$pdo->query('SELECT eyebrow,title FROM coffret_settings WHERE id=1')->fetch()?:['eyebrow'=>'NOS ESSENTIELS RÉUNIS','title'=>'LES COFFRETS AMYSH'];
$columns=$pdo->query('SHOW COLUMNS FROM coffrets')->fetchAll(PDO::FETCH_COLUMN);
$priceFields=in_array('price_eur',$columns,true)&&in_array('price_fcfa',$columns,true)?'price_eur,price_fcfa':'NULL AS price_eur,NULL AS price_fcfa';
$coffrets=$pdo->query("SELECT id,category,title,description,image,button_text,link,$priceFields FROM coffrets WHERE status='published' ORDER BY sort_order ASC,id DESC")->fetchAll();
json_response(['setting'=>$setting,'coffrets'=>$coffrets]);
