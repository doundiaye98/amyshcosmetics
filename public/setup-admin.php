<?php
require_once __DIR__ . '/../app/Core/bootstrap.php';

$lockFile = __DIR__ . '/../config/admin.setup.lock';
$localConfigFile = __DIR__ . '/../config/database.local.php';
$isHostinger = isset($_SERVER['HTTP_HOST']) && stripos($_SERVER['HTTP_HOST'], 'amyshcosmetics.com') !== false;
$defaultDbHost = $isHostinger ? 'localhost' : '127.0.0.1';
$defaultDbName = $isHostinger ? 'amysh' : 'amysh_cosmetics';
$defaultDbUser = $isHostinger ? 'cosmetics' : 'root';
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
    $dbHost = trim($_POST['db_host'] ?? $defaultDbHost);
    $dbPort = trim($_POST['db_port'] ?? '3306');
    $dbDatabase = trim($_POST['db_database'] ?? $defaultDbName);
    $dbUsername = trim($_POST['db_username'] ?? $defaultDbUser);
    $dbPassword = (string)($_POST['db_password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse e-mail invalide.';
    } elseif (strlen($password) < 12) {
        $error = 'Choisis un mot de passe d’administrateur d’au moins 12 caractères.';
    } elseif ($name === '') {
        $error = 'Le nom administrateur est requis.';
    } elseif ($dbHost === '' || $dbDatabase === '' || $dbUsername === '') {
        $error = 'Renseigne l’hôte, le nom de la base et le nom d’utilisateur MySQL.';
    } else {
        try {
            $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbDatabase};charset=utf8mb4";
            $pdo = new PDO($dsn, $dbUsername, $dbPassword, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            $pdo->exec("CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role ENUM('user','admin') NOT NULL DEFAULT 'user',
                phone VARCHAR(30) NULL,
                address VARCHAR(255) NULL,
                city VARCHAR(100) NULL,
                postal_code VARCHAR(20) NULL,
                status ENUM('active','disabled') NOT NULL DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_users_role (role), INDEX idx_users_status (status)
            ) ENGINE=InnoDB");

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

            $localConfig = "<?php\nreturn " . var_export([
                'host' => $dbHost,
                'port' => $dbPort,
                'database' => $dbDatabase,
                'username' => $dbUsername,
                'password' => $dbPassword,
            ], true) . ";\n";

            if (!@file_put_contents($localConfigFile, $localConfig, LOCK_EX)) {
                throw new RuntimeException('Impossible d’enregistrer la configuration locale.');
            }
            @chmod($localConfigFile, 0600);

            if (!@file_put_contents($lockFile, 'Initial admin setup completed on ' . gmdate('c') . "\n", LOCK_EX)) {
                throw new RuntimeException('Impossible de créer le verrou de configuration.');
            }

            $message = 'Compte administrateur créé ou mis à jour avec succès.';
        } catch (PDOException $e) {
            error_log('Admin setup database failed: ' . $e->getMessage());
            http_response_code(503);
            $code = $e->getCode();
            if ($code === '1045') {
                $error = 'Utilisateur ou mot de passe MySQL refusé. Utilise les identifiants exacts de phpMyAdmin/Hostinger.';
            } elseif ($code === '1049') {
                $error = 'La base MySQL est introuvable. Vérifie son nom exact dans Hostinger.';
            } elseif ($code === '2002') {
                $error = 'Le serveur MySQL est inaccessible. Sur Hostinger, utilise localhost comme hôte.';
            } else {
                $error = 'Erreur MySQL (' . e((string)$code) . '). Vérifie les paramètres et importe database/schema.sql.';
            }
        } catch (Throwable $e) {
            error_log('Admin setup failed: ' . $e->getMessage());
            http_response_code(503);
            $error = 'Impossible de finaliser la configuration initiale.';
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
    <?php elseif (!is_file($lockFile)): ?>
      <form class="contact-form" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <h2>Base de données</h2>
        <label>Hôte</label><input name="db_host" value="<?= e($defaultDbHost) ?>" required>
        <label>Port</label><input name="db_port" value="3306" required>
        <label>Nom de la base</label><input name="db_database" value="<?= e($defaultDbName) ?>" required>
        <label>Nom d’utilisateur MySQL</label><input name="db_username" value="<?= e($defaultDbUser) ?>" required>
        <label>Mot de passe MySQL</label><input type="password" name="db_password" autocomplete="current-password">
        <h2>Compte administrateur</h2>
        <label>Nom</label><input name="name" value="Administrateur AMYSH" required>
        <label>E-mail administrateur</label><input type="email" name="email" required>
        <label>Mot de passe administrateur</label><input type="password" name="password" minlength="12" autocomplete="new-password" required>
        <p class="form-error"><?= e($error) ?></p>
        <button class="btn btn-dark">Configurer la base et créer l’administrateur</button>
      </form>
    <?php else: ?>
      <p class="form-error"><?= e($error) ?></p>
    <?php endif; ?>
  </main>
</body>
</html>
