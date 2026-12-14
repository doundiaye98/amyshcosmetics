<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 csrf_verify();
 $email=trim($_POST['email']??''); $password=$_POST['password']??'';
 try {
  $stmt=Database::getConnection()->prepare('SELECT * FROM users WHERE email=? AND status="active"');
  $stmt->execute([$email]); $user=$stmt->fetch();
  if ($user && password_verify($password,$user['password_hash'])) {
   session_regenerate_id(true); $_SESSION['user_id']=$user['id']; $_SESSION['name']=$user['name']; $_SESSION['role']=$user['role'];
   audit((int)$user['id'],'login','user',(int)$user['id']);
    if (!empty($_SESSION['checkout_after_login'])) {
     $buy=(string)($_SESSION['checkout_buy']??'');
     unset($_SESSION['checkout_after_login'],$_SESSION['checkout_buy']);
     redirect(app_url('public/checkout.php'.($buy!==''?'?buy='.rawurlencode($buy):'')));
    }
   redirect(app_url($user['role']==='admin'?'public/admin/index.php':'public/account/index.php'));
  }
  $error='E-mail ou mot de passe incorrect.';
 } catch (Throwable $e) {
  error_log('Login database unavailable: '.$e->getMessage());
  http_response_code(503);
  $error='Le service de connexion est momentanément indisponible. Réessaie dans quelques instants.';
 }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Connexion — AMYSH</title><link rel="stylesheet" href="../../css/premium.css"><link rel="stylesheet" href="../../css/styles.css"></head><body class="subpage"><main class="contact-page"><div class="contact-copy"><p class="eyebrow">MON COMPTE</p><h1>Connexion</h1><p>Accède à ton espace AMYSH COSMETICS.</p></div><form class="contact-form" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>E-mail</label><input type="email" name="email" required><label>Mot de passe</label><input type="password" name="password" required><p class="form-error"><?=e($error)?></p><button class="btn btn-dark">Se connecter</button><p><a href="register.php">Créer un compte</a></p></form></main></body></html>
