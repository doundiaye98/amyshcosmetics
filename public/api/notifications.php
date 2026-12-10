<?php
require_once __DIR__.'/../../app/Core/bootstrap.php';
if(!is_logged())json_response(['error'=>'Connexion requise'],401);
$pdo=Database::getConnection();$uid=(int)$_SESSION['user_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){$pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);json_response(['success'=>true]);}
$stmt=$pdo->prepare('SELECT id,title,message,is_read,order_id,created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 20');$stmt->execute([$uid]);json_response(['notifications'=>$stmt->fetchAll(),'unread'=>(int)$pdo->query('SELECT COUNT(*) FROM notifications WHERE user_id='.$uid.' AND is_read=0')->fetchColumn()]);
