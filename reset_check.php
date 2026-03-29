<?php
/**
 * Проверка и сброс данных при наступлении следующих суток после целевой даты.
 * Вызывать при загрузке главной страницы или из cron.
 */

require_once __DIR__ . '/config.php';

function check_and_reset_if_needed($mysqli)
{
    if (!$mysqli) {
        return false;
    }

    $targetDate = '';
    $lastResetTarget = '';

    $res = $mysqli->query("SELECT `key`, `value` FROM br_tabel_config WHERE `key` IN ('target_date', 'last_reset_target')");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            if ($row['key'] === 'target_date') {
                $targetDate = trim($row['value']);
            } elseif ($row['key'] === 'last_reset_target') {
                $lastResetTarget = trim($row['value']);
            }
        }
    }

    if ($targetDate === '') {
        return false;
    }

    $currentDate = date('Y-m-d');

    // Текущая дата должна быть СТРОГО больше целевой (следующие сутки)
    if ($currentDate <= $targetDate) {
        return false;
    }

    // Уже сбрасывали для этой целевой даты
    if ($lastResetTarget === $targetDate) {
        return false;
    }

    // Сброс: очищаем reason, substitute, updated_at у всех сотрудников
    $mysqli->query("UPDATE br_tabel_employees SET reason = '', substitute = '', updated_at = NULL");

    // Запоминаем, что сброс выполнен для данной целевой даты
    $stmt = $mysqli->prepare("INSERT INTO br_tabel_config (`key`, `value`) VALUES ('last_reset_target', ?) ON DUPLICATE KEY UPDATE `value` = ?");
    $stmt->bind_param('ss', $targetDate, $targetDate);
    $stmt->execute();
    $stmt->close();

    return true;
}
