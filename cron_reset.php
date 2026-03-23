<?php
/**
 * Скрипт для Cron: проверка и сброс данных при наступлении следующих суток после целевой даты.
 * Запуск: php cron_reset.php (или через crontab: 0 0 * * * php /path/to/cron_reset.php)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/reset_check.php';

$mysqli = db_connect();
if (!$mysqli) {
    exit(1);
}

$reset = check_and_reset_if_needed($mysqli);
$mysqli->close();

exit($reset ? 0 : 0); // 0 в любом случае для cron
