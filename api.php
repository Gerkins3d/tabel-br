<?php
/**
 * API для табеля замещения.
 * Использует MySQL, авторизацию, фильтрацию по разделу для исполнителей.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/reset_check.php';

require_login();

$mysqli = get_db();
if (!$mysqli) {
    echo json_encode(array('success' => false, 'message' => 'Ошибка подключения к БД.'), JSON_UNESCAPED_UNICODE);
    exit;
}

// Проверка и сброс при наступлении следующих суток после целевой даты
check_and_reset_if_needed($mysqli);

$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

if ($method === 'GET') {
    // Сбор данных для отображения
    $sectionId = is_executor() ? get_executor_section_id() : null;

    $rows = array();

    $sectionsRes = $mysqli->query("SELECT id, title FROM br_tabel_sections ORDER BY sort_order ASC, id ASC");
    if (!$sectionsRes) {
        echo json_encode(array('success' => false, 'message' => 'Ошибка получения разделов.'), JSON_UNESCAPED_UNICODE);
        exit;
    }

    while ($sec = $sectionsRes->fetch_assoc()) {
        $sid = (int) $sec['id'];
        if ($sectionId !== null && $sid !== $sectionId) {
            continue; // Исполнитель видит только свой раздел
        }

        $rows[] = array('type' => 'section', 'title' => $sec['title']);

        $stmt = $mysqli->prepare("SELECT id, num, position, `rank`, fio, selected_fio, is_custom_fio, is_absent, reason, updated_at 
            FROM br_tabel_employees WHERE section_id = ? ORDER BY sort_order ASC, num ASC, id ASC");
        $stmt->bind_param('i', $sid);
        $stmt->execute();
        $empRes = $stmt->get_result();
        $stmt->close();

        while ($e = $empRes->fetch_assoc()) {
            $rows[] = array(
                'id' => (int) $e['id'],
                'num' => (int) $e['num'],
                'position' => $e['position'],
                'rank' => $e['rank'],
                'fio' => $e['fio'],
                'selected_fio' => $e['selected_fio'],
                'is_custom_fio' => (int) $e['is_custom_fio'],
                'is_absent' => (int) $e['is_absent'],
                'reason' => $e['reason'],
                'updatedAt' => $e['updated_at'] ? date('c', strtotime($e['updated_at'])) : null
            );
        }
    }

    echo json_encode(array(
        'success' => true,
        'rows' => $rows,
        'isAdmin' => is_admin()
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'update') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $rank = isset($_POST['rank']) ? trim($_POST['rank']) : '';
        $selected_fio = isset($_POST['selected_fio']) ? trim($_POST['selected_fio']) : '';
        $is_custom_fio = isset($_POST['is_custom_fio']) ? intval($_POST['is_custom_fio']) : 0;
        $is_absent = isset($_POST['is_absent']) ? intval($_POST['is_absent']) : 0;
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

        $rank = mb_substr($rank, 0, 255, 'UTF-8');
        $selected_fio = mb_substr($selected_fio, 0, 255, 'UTF-8');
        $reason = mb_substr($reason, 0, 500, 'UTF-8');

        if ($is_absent && mb_strlen($reason, 'UTF-8') < 30) {
            echo json_encode(array('success' => false, 'message' => 'Причина отсутствия на построении должна быть не менее 30 символов!'), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($id <= 0) {
            echo json_encode(array('success' => false, 'message' => 'Неверный идентификатор записи.'), JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Исполнитель может обновлять только сотрудников своего раздела
        if (is_executor()) {
            $sid = get_executor_section_id();
            $stmt = $mysqli->prepare("SELECT id FROM br_tabel_employees WHERE id = ? AND section_id = ? LIMIT 1");
            $stmt->bind_param('ii', $id, $sid);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            if (!$row) {
                echo json_encode(array('success' => false, 'message' => 'Нет доступа к этой записи.'), JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        $updatedAt = date('Y-m-d H:i:s');
        $stmt = $mysqli->prepare("UPDATE br_tabel_employees SET `rank` = ?, selected_fio = ?, is_custom_fio = ?, is_absent = ?, reason = ?, updated_at = ? WHERE id = ?");
        $stmt->bind_param('ssiisss', $rank, $selected_fio, $is_custom_fio, $is_absent, $reason, $updatedAt, $id);

        if (!$stmt->execute()) {
            echo json_encode(array('success' => false, 'message' => 'Ошибка обновления.'), JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt->close();
        echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(array('success' => false, 'message' => 'Неизвестное действие.'), JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(array('success' => false, 'message' => 'Неподдерживаемый метод запроса.'), JSON_UNESCAPED_UNICODE);
