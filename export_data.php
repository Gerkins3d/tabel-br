<?php
/**
 * Подготовка данных для экспорта в Word.
 * Собирает ВСЕ разделы и сотрудников с заполненными причинами и замещениями.
 *
 * @param mysqli $mysqli
 * @return array Структурированный массив для передачи в скрипт экспорта
 */
function gather_all_data_for_export($mysqli)
{
    $all_data = array();

    if (!$mysqli) {
        return $all_data;
    }

    $sectionsRes = $mysqli->query("SELECT id, title FROM br_tabel_sections ORDER BY sort_order ASC, id ASC");
    if (!$sectionsRes) {
        return $all_data;
    }

    while ($sec = $sectionsRes->fetch_assoc()) {
        $sid = (int) $sec['id'];

        $all_data[] = array(
            'type' => 'section',
            'title' => $sec['title']
        );

        $stmt = $mysqli->prepare("SELECT id, num, position, `rank`, fio, selected_fio, is_custom_fio, is_absent, reason, updated_at 
            FROM br_tabel_employees WHERE section_id = ? ORDER BY sort_order ASC, num ASC, id ASC");
        $stmt->bind_param('i', $sid);
        $stmt->execute();
        $empRes = $stmt->get_result();
        $stmt->close();

        while ($e = $empRes->fetch_assoc()) {
            $fioList = explode("\\n", $e['fio']);
            $firstFio = count($fioList) > 0 ? trim($fioList[0]) : '';
            $displayFio = !empty($e['selected_fio']) ? trim($e['selected_fio']) : $firstFio;

            $all_data[] = array(
                'id' => (int) $e['id'],
                'num' => (int) $e['num'],
                'position' => $e['position'],
                'rank' => $e['rank'],
                'fio' => $displayFio,
                'reason' => $e['reason'],
                'updatedAt' => $e['updated_at'] ? date('c', strtotime($e['updated_at'])) : null
            );
        }
    }

    return $all_data;
}
