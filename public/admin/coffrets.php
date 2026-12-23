<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
require_admin();
$pdo=Database::getConnection();
$pdo->exec("CREATE TABLE IF NOT EXISTS coffret_settings (id TINYINT UNSIGNED PRIMARY KEY, eyebrow VARCHAR(150) NOT NULL DEFAULT 'NOS ESSENTIELS RÉUNIS', title VARCHAR(150) NOT NULL DEFAULT 'LES COFFRETS AMYSH', updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS coffrets (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category VARCHAR(150) NOT NULL, title VARCHAR(150) NOT NULL, description TEXT NULL, image VARCHAR(255) NULL, button_text VARCHAR(100) NOT NULL DEFAULT 'Voir le coffret', link VARCHAR(255) NOT NULL DEFAULT '#produits', sort_order INT UNSIGNED NOT NULL DEFAULT 0, status ENUM('draft','published') NOT NULL DEFAULT 'published', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
$pdo->exec("INSERT IGNORE INTO coffret_settings(id,eyebrow,title) VALUES(1,'NOS ESSENTIELS RÉUNIS','LES COFFRETS AMYSH')");
$columns=$pdo->query('SHOW COLUMNS FROM coffrets')->fetchAll(PDO::FETCH_COLUMN);
$hasPrices=in_array('price_eur',$columns,true)&&in_array('price_fcfa',$columns,true);
$parseCoffretPrice=static function(string $field,bool $whole=false): ?string {
    $value=str_replace(',','.',trim((string)($_POST[$field]??'')));
    if($value==='') return null;
    $pattern=$whole?'/^\d{1,14}$/':'/^\d{1,8}(?:\.\d{1,2})?$/';
    if(!preg_match($pattern,$value)) throw new InvalidArgumentException($whole?'Le prix FCFA doit être un nombre entier positif.':'Le prix en euros doit être positif, avec deux décimales au maximum.');
    return $value;
};
$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verify();
    try{
        if(isset($_POST['save_heading'])){
            $eyebrow=trim((string)($_POST['eyebrow']??''));
            $title=trim((string)($_POST['heading_title']??''));
            $pdo->prepare('UPDATE coffret_settings SET eyebrow=?,title=? WHERE id=1')->execute([$eyebrow,$title]);
            audit((int)$_SESSION['user_id'],'coffrets.heading.update','coffrets',1);
            header('Location: coffrets.php?saved=1'); exit;
        }

        $id=(int)($_POST['id']??0);
        if(isset($_POST['delete'])){
            if($id<1) throw new InvalidArgumentException('Coffret introuvable.');
            $pdo->prepare('DELETE FROM coffrets WHERE id=?')->execute([$id]);
            audit((int)$_SESSION['user_id'],'coffret.delete','coffret',$id);
            header('Location: coffrets.php?deleted=1'); exit;
        }

        $category=trim((string)($_POST['category']??''));
        $title=trim((string)($_POST['title']??''));
        $description=trim((string)($_POST['description']??''));
        $priceEur=$parseCoffretPrice('price_eur');
        $priceFcfa=$parseCoffretPrice('price_fcfa',true);
        if(!$hasPrices&&($priceEur!==null||$priceFcfa!==null)) throw new InvalidArgumentException('La migration des prix des coffrets doit être importée avant de saisir un prix.');
        $buttonText=trim((string)($_POST['button_text']??'Voir le coffret'));
        $link=trim((string)($_POST['link']??'#produits'));
        $sort=max(0,(int)($_POST['sort_order']??0));
        $status=in_array($_POST['status']??'published',['draft','published'],true)?$_POST['status']:'published';
        if($category==='') throw new InvalidArgumentException('Le titre court est requis.');
        if($title==='') throw new InvalidArgumentException('Le titre du coffret est requis.');

        $image=null;
        if(isset($_FILES['image'])&&$_FILES['image']['error']!==UPLOAD_ERR_NO_FILE){
            if($_FILES['image']['error']!==UPLOAD_ERR_OK) throw new InvalidArgumentException('Erreur pendant le téléversement.');
            $tmp=$_FILES['image']['tmp_name']; $size=(int)$_FILES['image']['size']; $info=@getimagesize($tmp);
            $allowed=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
            if(!$info||$size>5*1024*1024||!isset($allowed[$info[2]])) throw new InvalidArgumentException('Image invalide : JPG, PNG ou WEBP, maximum 5 Mo.');
            $dir=__DIR__.'/../uploads/coffrets';
            if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir)) throw new RuntimeException('Impossible de créer le dossier d’images.');
            $filename='coffret-'.time().'-'.bin2hex(random_bytes(5)).'.'.$allowed[$info[2]];
            if(!move_uploaded_file($tmp,$dir.'/'.$filename)) throw new RuntimeException('Impossible d’enregistrer l’image.');
            $image=app_url('public/uploads/coffrets/'.$filename);
        }

        if($id){
            $sql='UPDATE coffrets SET category=?,title=?,description=?'.($hasPrices?',price_eur=?,price_fcfa=?':'').',button_text=?,link=?,sort_order=?,status=?'.($image?',image=?':'').' WHERE id=?';
            $values=[$category,$title,$description]; if($hasPrices){$values[]=$priceEur;$values[]=$priceFcfa;} $values=array_merge($values,[$buttonText,$link,$sort,$status]); if($image)$values[]=$image; $values[]=$id;
            $pdo->prepare($sql)->execute($values);
            audit((int)$_SESSION['user_id'],'coffret.update','coffret',$id);
        }else{
            if($hasPrices){
                $pdo->prepare('INSERT INTO coffrets(category,title,description,price_eur,price_fcfa,image,button_text,link,sort_order,status) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([$category,$title,$description,$priceEur,$priceFcfa,$image,$buttonText,$link,$sort,$status]);
            }else{
                $pdo->prepare('INSERT INTO coffrets(category,title,description,image,button_text,link,sort_order,status) VALUES(?,?,?,?,?,?,?,?)')->execute([$category,$title,$description,$image,$buttonText,$link,$sort,$status]);
            }
            $newId=(int)$pdo->lastInsertId(); audit((int)$_SESSION['user_id'],'coffret.create','coffret',$newId);
        }
        header('Location: coffrets.php?saved=1'); exit;
    }catch(Throwable $exception){
        $error=$exception instanceof InvalidArgumentException?$exception->getMessage():'Enregistrement impossible. Vérifie les informations et réessaie.';
    }
}

$setting=$pdo->query('SELECT * FROM coffret_settings WHERE id=1')->fetch();
$coffrets=$pdo->query('SELECT * FROM coffrets ORDER BY sort_order ASC,id DESC')->fetchAll();
?><!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Coffrets — AMYSH</title><link rel="stylesheet" href="admin.css"></head>
<body class="admin-body"><div class="admin-shell">
<aside class="admin-sidebar"><div class="admin-brand"><strong>AMYSH</strong><span>COSMETICS</span><small>ESPACE ADMINISTRATION</small></div><nav class="admin-nav"><a href="index.php">Vue d’ensemble</a><a href="products.php">Produits</a><a class="active" href="coffrets.php">Coffrets</a><a href="users.php">Utilisateurs</a><a href="orders.php">Commandes</a><a href="messages.php">Messages</a><a href="waitlist.php">Liste d’attente</a><a href="logs.php">Journal d’activité</a><a class="logout" href="../account/logout.php">Se déconnecter</a></nav></aside>
<main class="admin-main"><header class="admin-topbar"><div><p class="eyebrow-admin">Accueil</p><h1>Coffrets</h1></div><a class="back-link" href="../../index.php">Voir le site →</a></header>
<?php if(isset($_GET['saved'])):?><div class="notice">Modification enregistrée.</div><?php endif;?><?php if(isset($_GET['deleted'])):?><div class="notice">Coffret supprimé.</div><?php endif;?><?php if($error):?><div class="notice" style="background:#fff0f0;border-color:#e6b9c0;color:#7d1f2c"><?=e($error)?></div><?php endif;?>
<?php if(!$hasPrices):?><div class="notice">Les prix ne sont pas encore activés. Sauvegardez la base puis importez la migration des prix des coffrets dans phpMyAdmin.</div><?php endif;?>
<p>Les prix sont affichés sur l’accueil. Pour encaisser, créez aussi le coffret comme produit avec les mêmes prix et stock, puis renseignez son lien de commande.</p>
<section class="panel"><h2>Titre de la section</h2><form class="product-form" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="save_heading" value="1"><label>Sous-titre</label><input name="eyebrow" value="<?=e($setting['eyebrow'])?>"><label>Titre principal</label><input name="heading_title" value="<?=e($setting['title'])?>"><button class="btn-admin" style="margin-top:14px">Enregistrer le titre</button></form></section>
<div class="admin-grid" style="margin-top:20px"><section class="panel"><h2>Nouveau coffret</h2><form class="product-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Sous-titre court</label><input name="category" required placeholder="THE EYE EDIT"><label>Titre principal</label><input name="title" required placeholder="LOTS DE 5 PATCHS"><label>Description</label><textarea name="description"></textarea><label>Prix en euros (€)</label><input name="price_eur" type="number" min="0" max="99999999.99" step="0.01" placeholder="0.00"><label>Prix en FCFA</label><input name="price_fcfa" type="number" min="0" max="99999999999999" step="1" placeholder="0"><label>Texte du bouton</label><input name="button_text" value="Voir le coffret"><label>Lien</label><input name="link" value="#produits"><div class="form-row"><div><label>Ordre</label><input name="sort_order" type="number" min="0" value="0"></div><div><label>Statut</label><select name="status"><option value="published">Publié</option><option value="draft">Brouillon</option></select></div></div><label>Image</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><button class="btn-admin" style="margin-top:14px;width:100%">Ajouter le coffret</button></form></section>
<section class="panel"><h2>Coffrets (<?=count($coffrets)?>)</h2><div class="table-wrap"><table class="product-table"><thead><tr><th>Image</th><th>Coffret</th><th>Ordre</th><th>Statut</th><th>Actions</th></tr></thead><tbody><?php foreach($coffrets as$c):?><tr><td><img class="product-thumb" src="<?=e($c['image']?:'../../assets/ui/gloss-open.jpg')?>" alt="<?=e($c['title'])?>"></td><td><div class="product-name"><?=e($c['title'])?></div><small><?=e($c['category'])?></small></td><td><?=e($c['sort_order'])?></td><td><span class="status-badge status-<?=e($c['status'])?>"><?=e($c['status'])?></span></td><td><button class="btn-admin secondary" type="button" onclick="document.querySelector('#edit-coffret-<?=$c['id']?>').showModal()">Modifier</button></td></tr><dialog id="edit-coffret-<?=$c['id']?>" style="width:min(560px,calc(100% - 30px));border:0;border-radius:14px;padding:0"><form class="product-form" method="post" enctype="multipart/form-data" style="padding:22px"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=$c['id']?>"><h2>Modifier <?=e($c['title'])?></h2><label>Sous-titre court</label><input name="category" value="<?=e($c['category'])?>" required><label>Titre principal</label><input name="title" value="<?=e($c['title'])?>" required><label>Description</label><textarea name="description"><?=e($c['description'])?></textarea><label>Prix en euros (€)</label><input name="price_eur" type="number" min="0" max="99999999.99" step="0.01" value="<?=e($c['price_eur']??'')?>" placeholder="0.00"><label>Prix en FCFA</label><input name="price_fcfa" type="number" min="0" max="99999999999999" step="1" value="<?=e($c['price_fcfa']??'')?>" placeholder="0"><label>Texte du bouton</label><input name="button_text" value="<?=e($c['button_text'])?>"><label>Lien</label><input name="link" value="<?=e($c['link'])?>"><div class="form-row"><div><label>Ordre</label><input name="sort_order" type="number" min="0" value="<?=e($c['sort_order'])?>"></div><div><label>Statut</label><select name="status"><option value="published" <?=$c['status']==='published'?'selected':''?>>Publié</option><option value="draft" <?=$c['status']==='draft'?'selected':''?>>Brouillon</option></select></div></div><label>Changer l’image</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><div class="actions" style="margin-top:14px"><button class="btn-admin">Enregistrer</button><button class="btn-admin secondary" type="button" onclick="this.closest('dialog').close()">Annuler</button><button class="btn-admin danger" name="delete" value="1" onclick="return confirm('Supprimer définitivement ce coffret ?')">Supprimer</button></div></form></dialog><?php endforeach;?></tbody></table></div></section></div>
</main></div></body></html>
