<?php
require_once __DIR__ . '/app/Core/bootstrap.php';

ob_start();
include __DIR__ . '/index.html';
$page = ob_get_clean();

$page = str_replace('contact.html', 'contact.php', $page);
$page = str_replace('index.html', 'index.php', $page);
$accountUrl = is_logged() ? 'public/account/index.php' : 'public/account/login.php';
$page = preg_replace('#href="public/account/(?:login|index)\.php"#', 'href="' . $accountUrl . '"', $page);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

echo $page;
