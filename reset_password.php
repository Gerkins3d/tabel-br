<?php
/**
 * Сброс пароля администратора (admin).
 * Удалите этот файл после использования.
 */

require_once __DIR__ . '/config.php';

$message = '';
$success = false;
$redirectToLogin = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if (strlen($password) >= 4) {
        $mysqli = db_connect();
        if ($mysqli) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("INSERT INTO br_tabel_config (`key`, `value`) VALUES ('admin_password_hash', ?) ON DUPLICATE KEY UPDATE `value` = ?");
            $stmt->bind_param('ss', $hash, $hash);
            if ($stmt->execute()) {
                $success = true;
                $message = 'Пароль изменён. Перенаправление на страницу входа...';
                $redirectToLogin = true;
            } else {
                $message = 'Ошибка записи в БД.';
            }
            $stmt->close();
            $mysqli->close();
        } else {
            $message = 'Ошибка подключения к БД.';
        }
    } else {
        $message = 'Пароль должен быть не менее 4 символов.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Сброс пароля</title>
    <link rel="stylesheet" href="assets/css/tailwind.css">
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow rounded-lg p-8 max-w-md w-full">
        <h1 class="text-xl font-bold mb-6">Сброс пароля администратора</h1>
        <?php if ($message && !$success): ?>
            <div class="mb-4 p-3 rounded bg-red-100 text-red-700"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <p class="mb-4 text-green-700"><?php echo htmlspecialchars($message); ?></p>
            <meta http-equiv="refresh" content="2;url=/login.php">
            <p><a href="/login.php" class="text-blue-600 underline">Перейти к входу сейчас</a></p>
        <?php else: ?>
            <?php if ($message): ?>
                <div class="mb-4 p-3 rounded bg-red-100 text-red-700"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Новый пароль (логин: admin)</label>
                    <input type="password" name="password" class="w-full border rounded px-3 py-2" required minlength="4">
                </div>
                <button type="submit" class="w-full py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Установить
                    пароль</button>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>