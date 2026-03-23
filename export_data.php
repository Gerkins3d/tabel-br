<?php
/**
 * Подготовка данных для экспорта в Word.
 * Собирает ВСЕ разделы и сотрудников с заполненными причинами и замещениями.
 *
 * @param mysqli $mysqli
 * @return array Структурированный массив для передачи в скрипт экспорта
 */
function gather_all_data_for_export($mysqli) {
    $all_data = array();

    if (!$mysqli) {
        return $all_data;
    }

    $sectionsRes = $mysqli->query("SELECT id, title FROM sections ORDER BY sort_order ASC, id ASC");
    if (!$sectionsRes) {
        return $all_data;
    }

    while ($sec = $sectionsRes->fetch_assoc()) {
        $sid = (int)$sec['id'];

        $all_data[] = array(
            'type' => 'section',
            'title' => $sec['title']
        );

        $stmt = $mysqli->prepare("SELECT id, num, position, `rank`, fio, reason, substitute, updated_at 
            FROM employees WHERE section_id = ? ORDER BY sort_order ASC, num ASC, id ASC");
        $stmt->bind_param('i', $sid);
        $stmt->execute();
        $empRes = $stmt->get_result();
        $stmt->close();

        while ($e = $empRes->fetch_assoc()) {
            $all_data[] = array(
                'id' => (int)$e['id'],
                'num' => (int)$e['num'],
                'position' => $e['position'],
                'rank' => $e['rank'],
                'fio' => $e['fio'],
                'reason' => $e['reason'],
                'substitute' => $e['substitute'],
                'updatedAt' => $e['updated_at'] ? date('c', strtotime($e['updated_at'])) : null
            );
        }
    }

    return $all_data;
}
