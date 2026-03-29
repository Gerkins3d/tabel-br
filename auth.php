<?php
/**
 * Система авторизации на сессиях
 * Роли: Администратор, Исполнитель (привязан к разделу)
 * PHP 5.3+
 */

@ini_set('session.save_path', sys_get_temp_dir());
if (session_id() === '') {
    session_start();
}

function get_db()
{
    require_once __DIR__ . '/config.php';
    return db_connect();
}

function is_logged_in()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function is_admin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function is_executor()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'executor';
}

/** ID раздела для исполнителя (если executor) */
function get_executor_section_id()
{
    return isset($_SESSION['section_id']) ? (int) $_SESSION['section_id'] : 0;
}

function require_login()
{
    if (!is_logged_in()) {
        header('Location: /login.php');
        exit;
    }
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        header('HTTP/1.1 403 Forbidden');
        echo 'Доступ запрещён.';
        exit;
    }
}

/** Попытка входа. Возвращает массив [success => bool, message => string] */
function try_login($login, $password)
{
    $login = trim($login);
    $password = trim((string) $password);

    if ($login === '' || $password === '') {
        return array('success' => false, 'message' => 'Введите логин и пароль.');
    }

    require_once __DIR__ . '/config.php';

    // Проверка администратора
    if (strtolower($login) === strtolower(ADMIN_LOGIN)) {
        $mysqli = db_connect();
        if (!$mysqli) {
            return array('success' => false, 'message' => 'Ошибка подключения к БД.');
        }
        $stmt = $mysqli->prepare('SELECT value FROM br_tabel_config WHERE `key` = ?');
        $key = 'admin_password_hash';
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        $mysqli->close();

        if ($row && password_verify($password, $row['value'])) {
            $_SESSION['user_id'] = 0;
            $_SESSION['role'] = 'admin';
            $_SESSION['login'] = $login;
            return array('success' => true);
        }
        return array('success' => false, 'message' => 'Неверный логин или пароль.');
    }

    // Проверка исполнителя (логин из sections)
    $mysqli = db_connect();
    if (!$mysqli) {
        return array('success' => false, 'message' => 'Ошибка подключения к БД.');
    }

    $loginLower = mb_strtolower($login, 'UTF-8');
    $stmt = $mysqli->prepare('SELECT id, login, password_hash FROM br_tabel_sections WHERE LOWER(login) = ? LIMIT 1');
    $stmt->bind_param('s', $loginLower);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        $mysqli->close();
        return array('success' => false, 'message' => 'Раздел с таким логином не найден.');
    }

    if (!password_verify($password, $row['password_hash'])) {
        $mysqli->close();
        return array('success' => false, 'message' => 'Неверный пароль для этого раздела.');
    }

    $_SESSION['user_id'] = (int) $row['id'];
    $_SESSION['role'] = 'executor';
    $_SESSION['section_id'] = (int) $row['id'];
    $_SESSION['login'] = $login;
    $mysqli->close();

    return array('success' => true);
}

function logout()
{
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
