<?php
$localConfig = __DIR__ . '/database.local.php';
if (is_file($localConfig)) {
    return require $localConfig;
}

function env_first(array $names, $default = false) {
    foreach ($names as $name) {
        $value = getenv($name);
        if ($value !== false && $value !== '') return $value;
    }
    return $default;
}

$isHostinger = isset($_SERVER['HTTP_HOST']) && stripos($_SERVER['HTTP_HOST'], 'amyshcosmetics.com') !== false;

if ($isHostinger) {
    return [
        'host' => env_first(['DB_HOST', 'MYSQLHOST', 'MYSQL_HOST', 'DB_HOSTNAME'], 'localhost'),
        'port' => env_first(['DB_PORT', 'MYSQLPORT', 'MYSQL_PORT'], '3306'),
        'database' => env_first(['DB_DATABASE', 'DB_NAME', 'MYSQL_DATABASE', 'MYSQLDATABASE'], 'amysh'),
        'username' => env_first(['DB_USERNAME', 'DB_USER', 'MYSQL_USER', 'MYSQLUSER'], 'cosmetics'),
        'password' => env_first(['DB_PASSWORD', 'MYSQL_PASSWORD', 'MYSQLPASSWORD'], ''),
    ];
}

return [
    'host' => env_first(['DB_HOST', 'MYSQLHOST', 'MYSQL_HOST', 'DB_HOSTNAME'], '127.0.0.1'),
    'port' => env_first(['DB_PORT', 'MYSQLPORT', 'MYSQL_PORT'], '3306'),
    'database' => env_first(['DB_DATABASE', 'DB_NAME', 'MYSQL_DATABASE', 'MYSQLDATABASE'], 'amysh_cosmetics'),
    'username' => env_first(['DB_USERNAME', 'DB_USER', 'MYSQL_USER', 'MYSQLUSER'], 'root'),
    'password' => env_first(['DB_PASSWORD', 'MYSQL_PASSWORD', 'MYSQLPASSWORD'], ''),
];
