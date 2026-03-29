<?php
/**
 * Первичная установка БД и пароля администратора.
 * После установки удалите или защитите этот файл.
 */

$step = isset($_GET['step']) ? (int) $_GET['step'] : 0;
$error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    require_once __DIR__ . '/config.php';

    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, '');
    if ($mysqli->connect_error) {
        $error = 'Ошибка подключения к MySQL: ' . $mysqli->connect_error;
    } else {
        $mysqli->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8 COLLATE utf8_general_ci");
        $mysqli->select_db(DB_NAME);

        // Схема уже применена в Docker при init. Для ручной установки — выполняем schema.
        $res = $mysqli->query("SHOW TABLES LIKE 'br_tabel_config'");
        $configExists = $res && $res->num_rows > 0;
        if (!$configExists) {
            $sql = file_get_contents(__DIR__ . '/db_schema.sql');
            if ($sql) {
                $mysqli->multi_query($sql);
                while ($mysqli->more_results()) {
                    $mysqli->next_result();
                }
            }
        }

        $password = isset($_POST['admin_password']) ? trim($_POST['admin_password']) : '';
        if (strlen($password) >= 4) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("INSERT INTO br_tabel_config (`key`, `value`) VALUES ('admin_password_hash', ?) ON DUPLICATE KEY UPDATE `value` = ?");
            $stmt->bind_param('ss', $hash, $hash);
            $stmt->execute();
            $stmt->close();
        }

        $mysqli->close();
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Установка</title>
    <link rel="stylesheet" href="assets/css/tailwind.css">
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow rounded-lg p-8 max-w-md w-full">
        <h1 class="text-xl font-bold mb-6">Установка системы</h1>

        <?php if ($error): ?>
            <div class="mb-4 p-3 bg-red-100 text-red-700 text-sm rounded"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($done): ?>
            <p class="text-green-700 mb-4">Установка завершена. Пароль администратора установлен.</p>
            <a href="login.php" class="inline-block px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Перейти к
                входу</a>
            <p class="mt-4 text-sm text-gray-500">Рекомендуется удалить файл install.php после установки.</p>
        <?php else: ?>
            <form method="POST" action="?step=1">
                <input type="hidden" name="install" value="1">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Пароль администратора (логин: admin)</label>
                    <input type="password" name="admin_password" class="w-full border rounded px-3 py-2" required
                        minlength="4" value="admin123">
                </div>
                <button type="submit" class="w-full py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Выполнить
                    установку</button>
            </form>
            <p class="mt-4 text-xs text-gray-500">Перед установкой проверьте настройки в config.php (хост, логин, пароль
                БД).</p>
        <?php endif; ?>
    </div>
</body>

</html>