<?php
ob_start();
require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    $url = is_admin() ? '/admin/index.php' : '/index.php';
    ob_end_clean();
    header('Location: ' . $url);
    echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"></head><body><p>Перенаправление... <a href="' . htmlspecialchars($url) . '">Перейти</a></p></body></html>';
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = isset($_POST['login']) ? trim($_POST['login']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    $result = try_login($login, $password);

    if ($result['success']) {
        $url = is_admin() ? '/admin/index.php' : '/index.php';
        session_write_close();
        ob_end_clean();
        header('Location: ' . $url);
        header('Cache-Control: no-store');
        echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"><script>window.location.replace("' . addslashes($url) . '");</script></head><body><p>Успешный вход. <a href="' . htmlspecialchars($url) . '">Перейти в систему</a></p></body></html>';
        exit;
    }

    $error = isset($result['message']) ? $result['message'] : 'Ошибка входа.';
}
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Вход в систему</title>
    <link rel="stylesheet" href="assets/css/tailwind.css">
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow rounded-lg p-8 max-w-sm w-full">
        <h1 class="text-xl font-bold mb-6 text-gray-800 text-center">Уточнение фамилий</h1>
        <p class="text-sm text-gray-500 mb-4 text-center">Войдите в систему</p>

        <?php if ($error): ?>
            <div class="mb-4 p-3 bg-red-100 text-red-700 text-sm rounded"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="/login.php">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Логин</label>
                <input type="text" name="login"
                    value="<?php echo htmlspecialchars(isset($_POST['login']) ? $_POST['login'] : ''); ?>"
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-1 focus:ring-blue-500"
                    required autofocus>
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">Пароль</label>
                <input type="password" name="password"
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-1 focus:ring-blue-500"
                    required>
            </div>
            <button type="submit"
                class="w-full py-2 bg-blue-600 text-white rounded hover:bg-blue-700 focus:outline-none">
                Войти
            </button>
        </form>
    </div>
</body>

</html>