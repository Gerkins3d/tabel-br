<?php
/**
 * Конфигурация подключения к БД
 * PHP 5.3+
 */

$dbHost = getenv('DB_HOST');
$dbName = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPass = getenv('DB_PASS');

// Автоматический поиск базы данных Битрикса (чтобы вам не приходилось вписывать данные вручную)
if (empty($dbName) && empty($dbUser)) {
    // Ищем настройки Битрикса на один или два уровня папок выше
    $bitrixDbConn1 = dirname(__DIR__) . '/bitrix/php_interface/dbconn.php';
    $bitrixDbConn2 = dirname(dirname(__DIR__)) . '/bitrix/php_interface/dbconn.php';

    // D7 settings support
    $bitrixSettings1 = dirname(__DIR__) . '/bitrix/.settings.php';
    $bitrixSettings2 = dirname(dirname(__DIR__)) . '/bitrix/.settings.php';
    if (file_exists($bitrixSettings1)) {
        $settings = include $bitrixSettings1;
    } elseif (file_exists($bitrixSettings2)) {
        $settings = include $bitrixSettings2;
    }

    if (isset($settings['connections']['value']['default'])) {
        $db = $settings['connections']['value']['default'];
        $dbHost = isset($db['host']) ? $db['host'] : 'localhost';
        $dbName = isset($db['database']) ? $db['database'] : '';
        $dbUser = isset($db['login']) ? $db['login'] : '';
        $dbPass = isset($db['password']) ? $db['password'] : '';
    } elseif (isset($DBName) && isset($DBLogin)) {
        $dbHost = isset($DBHost) ? $DBHost : 'localhost';
        $dbName = $DBName;
        $dbUser = $DBLogin;
        $dbPass = isset($DBPassword) ? $DBPassword : '';
    }
}

define('DB_HOST', ($dbHost !== false && $dbHost !== '') ? $dbHost : 'localhost');
define('DB_NAME', ($dbName !== false && $dbName !== '') ? $dbName : 'br_tabel');
define('DB_USER', ($dbUser !== false && $dbUser !== '') ? $dbUser : 'root');
define('DB_PASS', ($dbPass !== false) ? $dbPass : '');
define('DB_CHARSET', 'utf8');

// Логин и пароль администратора (по умолчанию admin / admin123)
// Пароль хранится в хэше, см. install.php для первичной установки
define('ADMIN_LOGIN', 'admin');

// Подключение к БД через mysqli
function db_connect()
{
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($mysqli->connect_error) {
        return null;
    }
    $mysqli->set_charset(DB_CHARSET);
    return $mysqli;
}
