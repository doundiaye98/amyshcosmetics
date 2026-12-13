<?php
require_once __DIR__ . '/../app/Core/bootstrap.php';

$lockFile = __DIR__ . '/../config/admin.setup.lock';
$message = '';
$error = '';

if (is_file($lockFile)) {
    http_response_code(410);
    $error = 'La configuration initiale a déjà été effectuée.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $name = trim($_POST['name'] ?? 'Administrateur AMYSH');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse e-mail invalide.';
    } elseif (strlen($password) < 12) {
        $error = 'Choisis un mot de passe d’au moins 12 caractères.';
    } elseif ($name === '') {
        $error = 'Le nom administrateur est requis.';
    } else {
        try {
            $pdo = Database::getConnection();
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $pdo->prepare('UPDATE users SET name=?, password_hash=?, role="admin", status="active" WHERE id=?')
                    ->execute([$name, $hash, (int)$user['id']]);
            } else {
                $pdo->prepare('INSERT INTO users(name,email,password_hash,role,status) VALUES(?,?,?,"admin","active")')
                    ->execute([$name, $email, $hash]);
            }

            if (!@file_put_contents($lockFile, 'Initial admin setup completed on ' . gmdate('c') . "\n")) {
                throw new RuntimeException('Impossible de créer le verrou de configuration.');
            }

            $message = 'Compte administrateur créé ou mis à jour avec succès.';
        } catch (Throwable $e) {
            error_log('Admin setup failed: ' . $e->getMessage());
            http_response_code(503);
            $error = 'Impossible de configurer le compte administrateur. Vérifie la connexion à la base.';
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width">
  <title>Configuration administrateur — AMYSH</title>
  <link rel="stylesheet" href="../css/premium.css">
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="subpage">
  <main class="contact-page">
    <div class="contact-copy">
      <p class="eyebrow">CONFIGURATION UNIQUE</p>
      <h1>Compte administrateur</h1>
    </div>
    <?php if ($message): ?>
      <p class="form-error"><?= e($message) ?></p>
      <p><a href="account/login.php">Se connecter</a></p>
    <?php elseif (!$lockFile || !is_file($lockFile)): ?>
      <form class="contact-form" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label>Nom</label>
        <input name="name" value="Administrateur AMYSH" required>
        <label>E-mail administrateur</label>
        <input type="email" name="email" required>
        <label>Mot de passe</label>
        <input type="password" name="password" minlength="12" autocomplete="new-password" required>
        <p class="form-error"><?= e($error) ?></p>
        <button class="btn btn-dark">Créer le compte administrateur</button>
      </form>
    <?php else: ?>
      <p class="form-error"><?= e($error) ?></p>
    <?php endif; ?>
  </main>
</body>
</html>
