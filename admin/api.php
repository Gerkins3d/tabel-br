<?php
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/auth.php';

require_admin();

$mysqli = get_db();
if (!$mysqli) {
    echo json_encode(array('success' => false, 'message' => 'Ошибка подключения к БД.'), JSON_UNESCAPED_UNICODE);
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

switch ($action) {
    case 'save_target_date':
        $target = isset($_POST['target_date']) ? trim($_POST['target_date']) : '';
        $stmt = $mysqli->prepare("INSERT INTO br_tabel_config (`key`, `value`) VALUES ('target_date', ?) ON DUPLICATE KEY UPDATE `value` = ?");
        $stmt->bind_param('ss', $target, $target);
        $stmt->execute();
        $stmt->close();
        echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        break;

    case 'change_admin_password':
        $pwd = isset($_POST['password']) ? $_POST['password'] : '';
        if (strlen($pwd) < 4) {
            echo json_encode(array('success' => false, 'message' => 'Пароль должен быть не менее 4 символов.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $hash = password_hash($pwd, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("INSERT INTO br_tabel_config (`key`, `value`) VALUES ('admin_password_hash', ?) ON DUPLICATE KEY UPDATE `value` = ?");
        $stmt->bind_param('ss', $hash, $hash);
        $stmt->execute();
        $stmt->close();
        echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        break;

    case 'add_section':
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $login = isset($_POST['login']) ? trim($_POST['login']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        if ($title === '' || $login === '' || $password === '') {
            echo json_encode(array('success' => false, 'message' => 'Заполните все поля.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("INSERT INTO br_tabel_sections (title, login, password_hash, sort_order) VALUES (?, ?, ?, 0)");
        $stmt->bind_param('sss', $title, $login, $hash);
        if ($stmt->execute()) {
            echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(array('success' => false, 'message' => 'Ошибка (возможно, логин уже занят).'), JSON_UNESCAPED_UNICODE);
        }
        $stmt->close();
        break;

    case 'edit_section':
        $sid = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        if ($sid <= 0 || $title === '') {
            echo json_encode(array('success' => false, 'message' => 'Неверные данные.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $stmt = $mysqli->prepare("UPDATE br_tabel_sections SET title = ? WHERE id = ?");
        $stmt->bind_param('si', $title, $sid);
        $stmt->execute();
        $stmt->close();
        echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        break;

    case 'delete_section':
        $sid = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
        if ($sid <= 0) {
            echo json_encode(array('success' => false, 'message' => 'Неверный раздел.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $stmt = $mysqli->prepare("DELETE FROM br_tabel_sections WHERE id = ?");
        $stmt->bind_param('i', $sid);
        $stmt->execute();
        $stmt->close();
        echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        break;

    case 'regenerate_section_password':
        $sid = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
        if ($sid <= 0) {
            echo json_encode(array('success' => false, 'message' => 'Неверный раздел.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $newPwd = substr(md5(uniqid(mt_rand(), true)), 0, 8);
        $hash = password_hash($newPwd, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("UPDATE br_tabel_sections SET password_hash = ? WHERE id = ?");
        $stmt->bind_param('si', $hash, $sid);
        $stmt->execute();
        $stmt->close();
        echo json_encode(array('success' => true, 'password' => $newPwd), JSON_UNESCAPED_UNICODE);
        break;

    case 'list_employees':
        $sid = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
        if ($sid <= 0) {
            echo json_encode(array('success' => false, 'message' => 'Неверный раздел.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $stmt = $mysqli->prepare("SELECT id, num, position, `rank`, fio, selected_fio, is_custom_fio, is_absent FROM br_tabel_employees WHERE section_id = ? ORDER BY sort_order ASC, num ASC, id ASC");
        $stmt->bind_param('i', $sid);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = array();
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        $stmt->close();
        echo json_encode(array('success' => true, 'rows' => $rows), JSON_UNESCAPED_UNICODE);
        break;

    case 'add_employee':
        $sid = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
        $num = isset($_POST['num']) ? intval($_POST['num']) : 0;
        $position = isset($_POST['position']) ? trim($_POST['position']) : '';
        $rank = isset($_POST['rank']) ? trim($_POST['rank']) : '';
        $fio = isset($_POST['fio']) ? trim($_POST['fio']) : '';
        if ($sid <= 0 || $fio === '') {
            echo json_encode(array('success' => false, 'message' => 'Заполните ФИО и выберите раздел.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $stmt = $mysqli->prepare("INSERT INTO br_tabel_employees (section_id, num, position, `rank`, fio, sort_order) VALUES (?, ?, ?, ?, ?, 0)");
        $stmt->bind_param('iisss', $sid, $num, $position, $rank, $fio);
        $stmt->execute();
        $stmt->close();
        echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        break;

    case 'edit_employee':
        $eid = isset($_POST['employee_id']) ? intval($_POST['employee_id']) : 0;
        $num = isset($_POST['num']) ? intval($_POST['num']) : 0;
        $position = isset($_POST['position']) ? trim($_POST['position']) : '';
        $rank = isset($_POST['rank']) ? trim($_POST['rank']) : '';
        $fio = isset($_POST['fio']) ? trim($_POST['fio']) : '';
        if ($eid <= 0) {
            echo json_encode(array('success' => false, 'message' => 'Неверный сотрудник.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $stmt = $mysqli->prepare("UPDATE br_tabel_employees SET num = ?, position = ?, `rank` = ?, fio = ? WHERE id = ?");
        $stmt->bind_param('isssi', $num, $position, $rank, $fio, $eid);
        $stmt->execute();
        $stmt->close();
        echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        break;

    case 'delete_employee':
        $eid = isset($_POST['employee_id']) ? intval($_POST['employee_id']) : 0;
        if ($eid <= 0) {
            echo json_encode(array('success' => false, 'message' => 'Неверный сотрудник.'), JSON_UNESCAPED_UNICODE);
            break;
        }
        $stmt = $mysqli->prepare("DELETE FROM br_tabel_employees WHERE id = ?");
        $stmt->bind_param('i', $eid);
        $stmt->execute();
        $stmt->close();
        echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        break;

    default:
        echo json_encode(array('success' => false, 'message' => 'Неизвестное действие.'), JSON_UNESCAPED_UNICODE);
}
