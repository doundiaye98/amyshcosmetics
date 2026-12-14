<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
require_admin();
$pdo=Database::getConnection();
$error='';
$parsePrice=static function(string $field,bool $whole=false): ?string {
    $raw=trim((string)($_POST[$field]??''));
    if($raw==='') return null;
    $normalized=str_replace(',','.',$raw);
    $max=$whole?99999999999999:99999999.99;
    if(!is_numeric($normalized)||(float)$normalized<0||(float)$normalized>$max) throw new InvalidArgumentException('Prix invalide. Saisis un montant positif ou laisse le champ vide.');
    if($whole&&(float)$normalized!==floor((float)$normalized)) throw new InvalidArgumentException('Le prix FCFA doit être un nombre entier.');
    return $whole?number_format((float)$normalized,0,'.',''):number_format((float)$normalized,2,'.','');
};

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verify();
    try{
        $id=(int)($_POST['id']??0);
        if(isset($_POST['update_price'])){
            if($id<1) throw new InvalidArgumentException('Produit introuvable.');
            $price=$parsePrice('price');
            $priceFcfa=$parsePrice('price_fcfa',true);
            $pdo->prepare('UPDATE products SET price=?,price_fcfa=? WHERE id=?')->execute([$price,$priceFcfa,$id]);
            audit((int)$_SESSION['user_id'],'product.price.update','product',$id,['price_eur'=>$price,'price_fcfa'=>$priceFcfa]);
            header('Location: products.php?price_saved=1');
            exit;
        }
        if(isset($_POST['delete'])){
            if($id<1) throw new InvalidArgumentException('Produit introuvable.');
            $pdo->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
            audit((int)$_SESSION['user_id'],'product.delete','product',$id);
            header('Location: products.php?deleted=1');
            exit;
        }

        $name=trim((string)($_POST['name']??''));
        $slug=strtolower(trim((string)preg_replace('/[^a-z0-9]+/i','-',$_POST['slug']??$name),' -'));
        $category=(int)($_POST['category_id']??0)?:null;
        $description=trim((string)($_POST['description']??''));
        $price=$parsePrice('price');
        $priceFcfa=$parsePrice('price_fcfa',true);
        $stock=max(0,(int)($_POST['stock']??0));
        $status=in_array($_POST['status']??'',['draft','published','archived'],true)?$_POST['status']:'draft';
        if($name==='') throw new InvalidArgumentException('Le nom du produit est requis.');
        $image=null;
        if(isset($_FILES['image'])&&$_FILES['image']['error']!==UPLOAD_ERR_NO_FILE){
            if($_FILES['image']['error']!==UPLOAD_ERR_OK) throw new InvalidArgumentException('Erreur pendant le téléversement.');
            $tmp=$_FILES['image']['tmp_name'];
            $size=(int)$_FILES['image']['size'];
            $info=@getimagesize($tmp);
            $allowed=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
            if(!$info||$size>5*1024*1024||!isset($allowed[$info[2]])) throw new InvalidArgumentException('Image invalide : JPG, PNG ou WEBP, maximum 5 Mo.');
            $dir=__DIR__.'/../uploads/products';
            if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir)) throw new RuntimeException('Impossible de créer le dossier d’images.');
            $filename='product-'.time().'-'.bin2hex(random_bytes(5)).'.'.$allowed[$info[2]];
            if(!move_uploaded_file($tmp,$dir.'/'.$filename)) throw new RuntimeException('Impossible d’enregistrer l’image.');
            $image=app_url('public/uploads/products/'.$filename);
        }

        if($id){
            $sql='UPDATE products SET category_id=?,name=?,slug=?,description=?,price=?,price_fcfa=?,stock=?,status=?'.($image?',image=?':'').' WHERE id=?';
            $values=[$category,$name,$slug,$description,$price,$priceFcfa,$stock,$status];
            if($image) $values[]=$image;
            $values[]=$id;
            $pdo->prepare($sql)->execute($values);
            audit((int)$_SESSION['user_id'],'product.update','product',$id);
        }else{
            $pdo->prepare('INSERT INTO products(category_id,name,slug,description,price,price_fcfa,stock,status,image) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$category,$name,$slug,$description,$price,$priceFcfa,$stock,$status,$image]);
            audit((int)$_SESSION['user_id'],'product.create','product',(int)$pdo->lastInsertId());
        }
        header('Location: products.php?saved=1');
        exit;
    }catch(Throwable $exception){
        $error=$exception instanceof InvalidArgumentException?$exception->getMessage():'Enregistrement impossible. Vérifie les informations et réessaie.';
    }
}

$categories=$pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$products=$pdo->query('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC')->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Produits — AMYSH</title><link rel="stylesheet" href="../../css/styles.css"><link rel="stylesheet" href="../../css/premium.css"><link rel="stylesheet" href="admin.css"></head>
<body class="admin-body"><div class="admin-shell">
  <aside class="admin-sidebar"><div class="admin-brand"><strong>AMYSH</strong><span>COSMETICS</span><small>ESPACE ADMINISTRATION</small></div><nav class="admin-nav"><a href="index.php">Vue d’ensemble</a><a class="active" href="products.php">Produits</a><a href="users.php">Utilisateurs</a><a href="orders.php">Commandes</a><a href="messages.php">Messages</a><a href="waitlist.php">Liste d’attente</a><a href="logs.php">Journal d’activité</a><a class="logout" href="../account/logout.php">Se déconnecter</a></nav></aside>
  <main class="admin-main">
    <header class="admin-topbar"><div><p class="eyebrow-admin">Catalogue</p><h1>Produits</h1></div><a class="back-link" href="index.php">← Tableau de bord</a></header>
    <?php if(isset($_GET['saved'])||isset($_GET['price_saved'])): ?><div class="notice">Prix du produit mis à jour. Il sera affiché sur la boutique.</div><?php endif; ?>
    <?php if(isset($_GET['deleted'])): ?><div class="notice">Produit supprimé.</div><?php endif; ?>
    <?php if($error!==''): ?><div class="notice" style="background:#fff0f0;border-color:#e6b9c0;color:#7d1f2c"><?=e($error)?></div><?php endif; ?>
    <div class="admin-grid">
      <section class="panel"><h2>Nouveau produit</h2><form class="product-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
        <label>Nom du produit</label><input name="name" required>
        <label>Slug</label><input name="slug" placeholder="Généré automatiquement si vide">
        <label>Catégorie</label><select name="category_id"><option value="0">Aucune</option><?php foreach($categories as $category): ?><option value="<?=$category['id']?>"><?=e($category['name'])?></option><?php endforeach; ?></select>
        <label>Description</label><textarea name="description"></textarea>
        <div class="form-row"><div><label>Prix en euros (€)</label><input name="price" type="number" step="0.01" min="0"></div><div><label>Prix en FCFA</label><input name="price_fcfa" type="number" step="1" min="0"></div></div>
        <label>Stock</label><input name="stock" type="number" min="0" value="0">
        <label>Statut</label><select name="status"><option value="published">Publié</option><option value="draft">Brouillon</option><option value="archived">Archivé</option></select>
        <label>Image du produit</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <button class="btn-admin" style="margin-top:14px;width:100%">Ajouter le produit</button>
      </form></section>
      <section class="panel"><div class="product-toolbar"><h2>Catalogue (<?=count($products)?>)</h2></div>
        <div class="table-wrap"><table class="product-table"><thead><tr><th>Image</th><th>Produit</th><th>Prix</th><th>Stock</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
        <?php foreach($products as $product): ?>
          <tr>
            <td><img class="product-thumb" src="<?=e($product['image']?:'../../assets/ui/gloss-open.jpg')?>" alt="<?=e($product['name'])?>"></td>
            <td><div class="product-name"><?=e($product['name'])?></div><small><?=e($product['category_name']??'Sans catégorie')?></small></td>
            <td><strong><?=is_null($product['price'])?'—':number_format((float)$product['price'],2,',',' ').' €'?></strong><br><strong><?=is_null($product['price_fcfa'])?'—':number_format((float)$product['price_fcfa'],0,',',' ').' FCFA'?></strong></td>
            <td><?=e($product['stock'])?></td><td><span class="status-badge status-<?=e($product['status'])?>"><?=e($product['status'])?></span></td>
            <td><button class="btn-admin secondary" type="button" onclick="document.querySelector('#edit-product-<?=$product['id']?>').showModal()">Modifier</button></td>
          </tr>
          <dialog id="edit-product-<?=$product['id']?>" style="width:min(560px,calc(100% - 30px));border:0;border-radius:14px;padding:0">
            <form class="product-form" method="post" enctype="multipart/form-data" style="padding:22px">
              <input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=$product['id']?>">
              <h2>Modifier <?=e($product['name'])?></h2>
              <label>Nom</label><input name="name" value="<?=e($product['name'])?>" required>
              <label>Slug</label><input name="slug" value="<?=e($product['slug'])?>">
              <label>Catégorie</label><select name="category_id"><option value="0">Aucune</option><?php foreach($categories as $category): ?><option value="<?=$category['id']?>" <?=$product['category_id']==$category['id']?'selected':''?>><?=e($category['name'])?></option><?php endforeach; ?></select>
              <label>Description</label><textarea name="description"><?=e($product['description'])?></textarea>
              <div class="form-row"><div><label>Prix en euros (€)</label><input name="price" type="number" step="0.01" min="0" value="<?=e($product['price'])?>"></div><div><label>Prix en FCFA</label><input name="price_fcfa" type="number" step="1" min="0" value="<?=e($product['price_fcfa'])?>"></div></div>
              <label>Stock</label><input name="stock" type="number" min="0" value="<?=e($product['stock'])?>">
              <label>Statut</label><select name="status"><option value="published" <?=$product['status']==='published'?'selected':''?>>Publié</option><option value="draft" <?=$product['status']==='draft'?'selected':''?>>Brouillon</option><option value="archived" <?=$product['status']==='archived'?'selected':''?>>Archivé</option></select>
              <label>Changer l’image</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp">
              <div class="actions" style="margin-top:14px"><button class="btn-admin">Enregistrer</button><button class="btn-admin secondary" type="submit" name="update_price" value="1">Enregistrer les prix</button><button class="btn-admin secondary" type="button" onclick="this.closest('dialog').close()">Annuler</button><button class="btn-admin danger" name="delete" value="1" onclick="return confirm('Supprimer définitivement ce produit ?')">Supprimer</button></div>
            </form>
          </dialog>
        <?php endforeach; ?>
        </tbody></table></div>
      </section>
    </div>
  </main>
</div></body></html>