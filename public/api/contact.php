<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
if ($_SERVER['REQUEST_METHOD']!== 'POST') json_response(['error'=>'Méthode invalide'],405);
$name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$message=trim($_POST['message']??'');$subject=trim($_POST['subject']??'');
if(strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($message)<5) json_response(['error'=>'Informations invalides'],422);
try {$stmt=Database::getConnection()->prepare('INSERT INTO contacts(name,email,subject,message) VALUES(?,?,?,?)');$stmt->execute([$name,$email,$subject,$message]); json_response(['success'=>true,'id'=>(int)Database::getConnection()->lastInsertId()]);}
catch(Throwable $e){json_response(['error'=>'Erreur d’enregistrement'],500);}
