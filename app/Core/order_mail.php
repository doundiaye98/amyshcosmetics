<?php
/** Notifications envoyées uniquement après la validation de la transaction. */
function order_mail_money(float $amount, string $currency): string {
    return number_format($amount, $currency === 'FCFA' ? 0 : 2, ',', ' ') . ($currency === 'FCFA' ? ' FCFA' : ' €');
}

function order_mail_content(array $order, array $items, bool $admin): array {
    $escape = static function ($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
    $money = static function (float $amount) use ($order): string { return order_mail_money($amount, $order['currency']); };
    $reference = $order['reference'];
    $heading = $admin ? 'Nouvelle commande ' . $reference : 'Nous avons bien reçu votre commande ' . $reference;
    $intro = $admin ? $order['name'] . ' a passé une commande.' : 'Bonjour ' . $order['name'] . ', merci pour votre commande.';
    $html = '<!doctype html><html lang="fr"><body style="margin:0;background:#f8f4f1;font-family:Arial,sans-serif;color:#211315"><div style="max-width:640px;margin:30px auto;padding:24px;background:#fff;border:1px solid #e7dde0"><p style="color:#4c050c;font-size:22px;font-weight:bold">AMYSH COSMETICS</p><h1 style="font-size:22px">' . $escape($heading) . '</h1><p>' . $escape($intro) . '</p>';
    $text = "AMYSH COSMETICS\n" . $heading . "\n\n" . $intro . "\n";
    $baseUrl = rtrim((string)getenv('APP_URL'), '/');
    $parts = parse_url($baseUrl);
    if ($admin && filter_var($baseUrl, FILTER_VALIDATE_URL) && is_array($parts) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['query']) && !isset($parts['fragment'])) {
        $adminUrl = $baseUrl . '/public/admin/orders.php';
        $html .= '<p style="margin:24px 0"><a href="' . $escape($adminUrl) . '" style="background:#4c050c;color:#fff;padding:12px 20px;text-decoration:none;border-radius:4px">Afficher les commandes</a></p>';
        $text .= "\nAfficher les commandes : " . $adminUrl . "\n";
    }
    $html .= '<h2 style="font-size:18px;border-top:1px solid #ddd;padding-top:20px">Résumé de la commande</h2><table style="width:100%;border-collapse:collapse">';
    $text .= "\nRésumé de la commande\n";
    foreach ($items as $item) {
        $line = $item[1] . ' — ' . $money((float)$item[2]) . ' × ' . (int)$item[3];
        $lineTotal = $money((float)$item[2] * (int)$item[3]);
        $html .= '<tr><td style="padding:10px 0;border-bottom:1px solid #eee">' . $escape($line) . '</td><td style="text-align:right;border-bottom:1px solid #eee">' . $escape($lineTotal) . '</td></tr>';
        $text .= $line . ' = ' . $lineTotal . "\n";
    }
    $total = $money((float)$order['total']);
    $html .= '</table><p style="text-align:right;font-size:18px"><strong>Total produits : ' . $escape($total) . '</strong></p>';
    $text .= "\nTotal produits : " . $total . "\n";
    $payment = $order['payment_method'] === 'wave' ? 'Wave manuel — paiement à vérifier' : ($order['payment_method'] === 'contact' ? 'À convenir avec la maison' : 'Non précisé');
    $details = [
        'Paiement' => $payment,
        'Livraison' => 'Frais et modalités à confirmer avec la maison',
        'Adresse de livraison' => $order['address'] !== '' ? $order['address'] : 'Non renseignée',
    ];
    if ($admin) {
        $details = ['Client' => $order['name'], 'E-mail' => $order['email'], 'Téléphone' => $order['phone'] !== '' ? $order['phone'] : 'Non renseigné'] + $details;
    }
    foreach ($details as $label => $value) {
        $html .= '<p><strong>' . $escape($label) . '</strong><br>' . nl2br($escape($value)) . '</p>';
        $text .= "\n" . $label . ' : ' . $value . "\n";
    }
    $notice = 'Cette commande est enregistrée, mais le paiement et la commande restent à confirmer par la maison.';
    $html .= '<p style="color:#665b5d">' . $escape($notice) . '</p></div></body></html>';
    $text .= "\n" . $notice;
    return ['subject' => '[AMYSH COSMETICS] ' . ($admin ? 'Nouvelle commande ' : 'Confirmation de réception de votre commande ') . $reference, 'html' => $html, 'text' => $text];
}

function send_order_emails(PDO $pdo, array $order, array $items): void {
    try {
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (!is_file($autoload)) throw new RuntimeException('Dépendances Composer absentes');
        require_once $autoload;
        $host = trim((string)getenv('SMTP_HOST'));
        $from = trim((string)getenv('MAIL_FROM_ADDRESS'));
        $username = (string)getenv('SMTP_USERNAME');
        $password = (string)getenv('SMTP_PASSWORD');
        $port = (int)(getenv('SMTP_PORT') ?: 587);
        $encryption = strtolower((string)(getenv('SMTP_ENCRYPTION') ?: 'tls'));
        if ($host === '' || !filter_var($from, FILTER_VALIDATE_EMAIL) || $username === '' || $password === '' || $port < 1 || $port > 65535 || !in_array($encryption, ['tls', 'ssl'], true)) {
            throw new RuntimeException('Configuration SMTP incomplète ou invalide');
        }
        $configuredAdmin = trim((string)getenv('ORDER_ADMIN_EMAIL'));
        if ($configuredAdmin !== '') {
            $admins = filter_var($configuredAdmin, FILTER_VALIDATE_EMAIL) ? [$configuredAdmin] : [];
            if (!$admins) error_log('Notification commande : adresse ORDER_ADMIN_EMAIL invalide');
        } else {
            try {
                $admins = $pdo->query("SELECT email FROM users WHERE role='admin' AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable $exception) {
                $admins = [];
                error_log('Notification commande : recherche des administrateurs impossible');
            }
        }
        if (!$admins) error_log('Notification commande : aucun destinataire administrateur valide');
        $recipients = [['email' => $order['email'], 'admin' => false]];
        foreach (array_unique($admins) as $adminEmail) {
            if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) $recipients[] = ['email' => $adminEmail, 'admin' => true];
        }
        foreach ($recipients as $recipient) {
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = $host;
                $mail->Port = $port;
                $mail->SMTPAuth = true;
                $mail->Username = $username;
                $mail->Password = $password;
                $mail->SMTPSecure = $encryption;
                $mail->Timeout = 10;
                $mail->CharSet = 'UTF-8';
                $mail->setFrom($from, 'AMYSH COSMETICS');
                $mail->addAddress($recipient['email']);
                $content = order_mail_content($order, $items, $recipient['admin']);
                $mail->isHTML(true);
                $mail->Subject = $content['subject'];
                $mail->Body = $content['html'];
                $mail->AltBody = $content['text'];
                $mail->send();
            } catch (Throwable $exception) {
                error_log('Échec envoi notification commande (' . ($recipient['admin'] ? 'administrateur' : 'client') . ') : ' . $exception->getMessage());
            }
        }
    } catch (Throwable $exception) {
        error_log('Notifications commande indisponibles : ' . $exception->getMessage());
    }
}