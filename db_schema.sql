-- Схема БД для системы «Уточнение фамилий (табель замещения)»
-- MySQL 5.x+

SET NAMES utf8;
SET CHARACTER SET utf8;

CREATE DATABASE IF NOT EXISTS br_tabel CHARACTER SET utf8 COLLATE utf8_general_ci;
USE br_tabel;

-- Конфигурация (целевая дата, пароль админа)
CREATE TABLE IF NOT EXISTS br_tabel_config (
    `key` VARCHAR(50) PRIMARY KEY,
    `value` VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT INTO br_tabel_config (`key`, `value`) VALUES 
    ('target_date', ''),
    ('last_reset_target', ''),
    ('admin_password_hash', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE `key` = `key`;

-- Разделы/отделы (руководство, 1 отдел, 2 отдел и т.д.)
CREATE TABLE IF NOT EXISTS br_tabel_sections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    login VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Сотрудники (штатное расписание)
CREATE TABLE IF NOT EXISTS br_tabel_employees (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    num INT NOT NULL DEFAULT 0,
    position VARCHAR(255) NOT NULL DEFAULT '',
    `rank` VARCHAR(255) NOT NULL DEFAULT '',
    fio VARCHAR(1000) NOT NULL DEFAULT '',
    selected_fio VARCHAR(255) NOT NULL DEFAULT '',
    is_custom_fio TINYINT(1) NOT NULL DEFAULT 0,
    is_absent TINYINT(1) NOT NULL DEFAULT 0,
    reason VARCHAR(500) NOT NULL DEFAULT '',
    updated_at DATETIME NULL,
    sort_order INT NOT NULL DEFAULT 0,
    FOREIGN KEY (section_id) REFERENCES br_tabel_sections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Индексы для быстрого поиска
CREATE INDEX idx_employees_section ON br_tabel_employees(section_id);
CREATE INDEX idx_sections_sort ON br_tabel_sections(sort_order);
