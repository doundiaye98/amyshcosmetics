<?php
function load_app_env(string $path): void {
    if (!is_readable($path)) return;
    $lines=file($path,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
    if ($lines===false) return;
    foreach($lines as $line){
        $line=trim($line);
        if($line===''||$line[0]==='#') continue;
        if(!preg_match('/^([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/',$line,$match)) continue;
        $name=$match[1];
        if(getenv($name)!==false) continue;
        $value=trim($match[2]);
        $lastCharacter=substr($value,-1);
        if(strlen($value)>=2&&(($value[0]==='"'&&$lastCharacter==='"')||($value[0]==="'"&&$lastCharacter==="'"))){
            $value=substr($value,1,-1);
        }
        putenv($name.'='.$value);
        $_ENV[$name]=$value;
    }
}
load_app_env(dirname(__DIR__,2).'/.env');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/Database.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path) { header('Location: ' . $path); exit; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_verify(): void {
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) { http_response_code(419); exit('Jeton de sécurité invalide'); }
}
function is_logged(): bool { return !empty($_SESSION['user_id']); }
function is_admin(): bool { return is_logged() && ($_SESSION['role'] ?? '') === 'admin'; }
function require_login(): void {
    if (!is_logged()) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if (str_ends_with($script, '/public/checkout.php')) {
            $_SESSION['checkout_after_login'] = true;
            $buy = (string)($_GET['buy'] ?? '');
            $_SESSION['checkout_buy'] = preg_match('/^[a-z0-9-]{1,170}$/', $buy) ? $buy : '';
        }
        redirect(app_url('public/account/login.php'));
    }
}
function require_admin(): void { if (!is_admin()) redirect(app_url('public/account/login.php')); }
function json_response(array $data, int $status=200) {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}
function audit(?int $userId, string $action, ?string $entity=null, ?int $entityId=null, array $details=[]): void {
    try {
        $pdo=Database::getConnection();
        $pdo->prepare('INSERT INTO audit_logs(user_id,action,entity,entity_id,details,ip) VALUES(?,?,?,?,?,?)')
            ->execute([$userId,$action,$entity,$entityId,empty($details)?null:json_encode($details,JSON_UNESCAPED_UNICODE),$_SERVER['REMOTE_ADDR']??null]);
    } catch (Throwable $e) {
        error_log('Audit unavailable: '.$e->getMessage());
    }
}
function base_url(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $marker = '/public/';
    $position = strpos($script, $marker);
    if ($position !== false) return rtrim(substr($script, 0, $position), '/');
    $directory = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $directory === '/' ? '' : $directory;
}
function app_url(string $path): string { return base_url() . '/' . ltrim($path, '/'); }
