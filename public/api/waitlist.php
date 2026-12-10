<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
header('Allow: POST');
if ($_SERVER['REQUEST_METHOD']!== 'POST') json_response(['error'=>'Méthode invalide'],405);
$email=strtolower(trim($_POST['email']??''));
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) json_response(['error'=>'E-mail invalide'],422);
try {$stmt=Database::getConnection()->prepare('INSERT INTO waitlist(email,source) VALUES(?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');$stmt->execute([$email,'site']); json_response(['success'=>true]);}
catch(Throwable $e){json_response(['error'=>'Erreur d’enregistrement'],500);}
