<?php
/**
 * Диагностика: проверка БД, сессий, переменных окружения.
 * Откройте http://localhost:8080/check.php — удалите файл после проверки.
 */
header('Content-Type: text/html; charset=utf-8');

$checks = array();

// 1. Переменные окружения (Docker)
$checks['DB_HOST'] = getenv('DB_HOST') ?: '(не задано, будет localhost)';
$checks['DB_USER'] = getenv('DB_USER') ?: '(не задано)';
$checks['DB_NAME'] = getenv('DB_NAME') ?: '(не задано)';

// 2. Подключение к БД
require_once __DIR__ . '/config.php';
$mysqli = db_connect();
$checks['DB_connect'] = $mysqli ? 'OK' : 'ОШИБКА: ' . (function_exists('mysqli_connect_error') ? mysqli_connect_error() : 'нет подключения');

// 3. Пароль админа в config
$hashExists = false;
if ($mysqli) {
    $res = $mysqli->query("SELECT `value` FROM br_tabel_config WHERE `key` = 'admin_password_hash' LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    $hashExists = !empty($row['value']);
    $checks['admin_password_in_db'] = $hashExists ? 'Есть' : 'НЕТ (запустите reset_password.php)';
}

// 4. Сессии
session_start();
$_SESSION['_test'] = 'ok';
session_write_close();
session_start();
$sessionOk = (isset($_SESSION['_test']) && $_SESSION['_test'] === 'ok');
$checks['Session'] = $sessionOk ? 'OK' : 'ОШИБКА: сессии не сохраняются';

?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Диагностика</title>
</head>

<body style="font-family:sans-serif; padding:20px;">
    <h1>Диагностика</h1>
    <ul>
        <?php foreach ($checks as $k => $v): ?>
            <li><b><?php echo htmlspecialchars($k); ?>:</b> <?php echo htmlspecialchars($v); ?></li>
        <?php endforeach; ?>
    </ul>
    <p><a href="/reset_password.php">Сбросить пароль админа</a> | <a href="/login.php">Вход</a></p>
</body>

</html>