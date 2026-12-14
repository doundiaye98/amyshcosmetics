<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 csrf_verify();
 $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
 if (strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) $error='Nom, e-mail ou mot de passe invalide (8 caractères minimum).';
 else {
  $pdo=Database::getConnection();
  $check=$pdo->prepare('SELECT id FROM users WHERE email=?'); $check->execute([$email]);
  if ($check->fetch()) $error='Cette adresse est déjà utilisée.';
  else {
   $stmt=$pdo->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,"user")');
   $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
   $id=(int)$pdo->lastInsertId(); audit($id,'register','user',$id);
   session_regenerate_id(true); $_SESSION['user_id']=$id; $_SESSION['name']=$name; $_SESSION['role']='user';
    if (!empty($_SESSION['checkout_after_login'])) {
     $buy=(string)($_SESSION['checkout_buy']??'');
     unset($_SESSION['checkout_after_login'],$_SESSION['checkout_buy']);
     redirect(app_url('public/checkout.php'.($buy!==''?'?buy='.rawurlencode($buy):'')));
    }
   redirect('index.php');
  }
 }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport"="width=device-width"><title>Créer un compte — AMYSH</title><link rel="stylesheet" href="../../css/premium.css"><link rel="stylesheet" href="../../css/styles.css"></head><body class="subpage"><main class="contact-page"><div class="contact-copy"><p class="eyebrow">MON COMPTE</p><h1>Créer mon compte</h1></div><form class="contact-form" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Prénom / nom</label><input name="name" required><label>E-mail</label><input type="email" name="email" required><label>Mot de passe</label><input type="password" name="password" minlength="8" required><p class="form-error"><?=e($error)?></p><button class="btn btn-dark">Créer mon compte</button></form></main></body></html>
