<?php
// Exécuter uniquement en SSH : php config/seed-admin.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/Core/Database.php';

$email = strtolower(trim(getenv('ADMIN_EMAIL') ?: 'admin@amyshcosmetics.com'));
$password = getenv('ADMIN_PASSWORD') ?: 'Admin123!';
$name = trim(getenv('ADMIN_NAME') ?: 'Administrateur AMYSH');

$pdo = Database::getConnection();
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    $pdo->prepare('UPDATE users SET name=?, password_hash=?, role="admin", status="active" WHERE id=?')
        ->execute([$name, $hash, (int)$user['id']]);
    echo "Compte administrateur mis à jour: {$email}\n";
} else {
    $pdo->prepare('INSERT INTO users(name,email,password_hash,role,status) VALUES(?,?,?,"admin","active")')
        ->execute([$name, $email, $hash]);
    echo "Compte administrateur créé: {$email}\n";
}
