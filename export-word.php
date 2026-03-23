<?php
/**
 * Экспорт табеля в Word DOCX.
 * Доступно только администратору. Данные берутся из MySQL через gather_all_data_for_export().
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/export_data.php';

require_admin();

$mysqli = get_db();
if (!$mysqli) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Ошибка подключения к БД.';
    exit;
}

// Сбор ВСЕХ данных из всех разделов
$all_data = gather_all_data_for_export($mysqli);

// Здесь вызывается ваш готовый скрипт Word, передаем ему массив $all_data.
// Формат $all_data: чередование элементов:
//   - section: array('type' => 'section', 'title' => 'НАЗВАНИЕ РАЗДЕЛА')
//   - employee: array('id', 'num', 'position', 'rank', 'fio', 'reason', 'substitute', 'updatedAt')

function xml_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function format_dt($val) {
    if (!$val) return '';
    $ts = strtotime($val);
    if ($ts === false) return '';
    return date('d.m.Y H:i', $ts);
}

function w_p($text, $bold) {
    $t = xml_escape($text);
    $rPr = $bold ? '<w:rPr><w:b/></w:rPr>' : '';
    return '<w:p><w:r>' . $rPr . '<w:t xml:space="preserve">' . $t . '</w:t></w:r></w:p>';
}

function w_tc($text, $bold) {
    $t = xml_escape($text);
    $rPr = $bold ? '<w:rPr><w:b/></w:rPr>' : '';
    return '<w:tc><w:tcPr/><w:p><w:r>' . $rPr . '<w:t xml:space="preserve">' . $t . '</w:t></w:r></w:p></w:tc>';
}

function w_tc_span($text, $bold, $colspan) {
    $t = xml_escape($text);
    $rPr = $bold ? '<w:rPr><w:b/></w:rPr>' : '';
    $gridSpan = $colspan > 1 ? '<w:gridSpan w:val="' . (int)$colspan . '"/>' : '';
    return '<w:tc><w:tcPr>' . $gridSpan . '</w:tcPr><w:p><w:r>' . $rPr . '<w:t xml:space="preserve">' . $t . '</w:t></w:r></w:p></w:tc>';
}

if (!class_exists('ZipArchive')) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Ошибка: на сервере нет ZipArchive, DOCX экспорт недоступен.';
    exit;
}

$doc = '';
$doc .= '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
$doc .= '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">';
$doc .= '<w:body>';
$doc .= w_p('Уточнение фамилий (табель замещения)', true);

$doc .= '<w:tbl>';
$doc .= '<w:tblPr>';
$doc .= '<w:tblBorders>'
    . '<w:top w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
    . '<w:left w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
    . '<w:bottom w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
    . '<w:right w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
    . '<w:insideH w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
    . '<w:insideV w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
    . '</w:tblBorders>';
$doc .= '</w:tblPr>';

$doc .= '<w:tr>';
$doc .= w_tc('Номер', true);
$doc .= w_tc('Должность', true);
$doc .= w_tc('Звание', true);
$doc .= w_tc('ФИО', true);
$doc .= w_tc('Причина отсутствия', true);
$doc .= w_tc('Кто замещает', true);
$doc .= w_tc('Дата уточнения', true);
$doc .= '</w:tr>';

for ($i = 0; $i < count($all_data); $i++) {
    $r = $all_data[$i];

    if (isset($r['type']) && $r['type'] === 'section') {
        $doc .= '<w:tr>';
        $doc .= w_tc_span(isset($r['title']) ? $r['title'] : '', true, 7);
        $doc .= '</w:tr>';
    } else {
        $doc .= '<w:tr>';
        $doc .= w_tc(isset($r['num']) ? $r['num'] : (isset($r['id']) ? $r['id'] : ''), false);
        $doc .= w_tc(isset($r['position']) ? $r['position'] : '', false);
        $doc .= w_tc(isset($r['rank']) ? $r['rank'] : '', false);
        $doc .= w_tc(isset($r['fio']) ? $r['fio'] : '', false);
        $doc .= w_tc(isset($r['reason']) ? $r['reason'] : '', false);
        $doc .= w_tc(isset($r['substitute']) ? $r['substitute'] : '', false);
        $doc .= w_tc(format_dt(isset($r['updatedAt']) ? $r['updatedAt'] : ''), false);
        $doc .= '</w:tr>';
    }
}

$doc .= '</w:tbl>';

$doc .= '<w:sectPr>'
    . '<w:pgSz w:w="16840" w:h="11900" w:orient="landscape"/>'
    . '<w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720" w:header="720" w:footer="720" w:gutter="0"/>'
    . '</w:sectPr>';

$doc .= '</w:body></w:document>';

$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
$contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
$contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
$contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
$contentTypes .= '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>';
$contentTypes .= '</Types>';

$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
$rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
$rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>';
$rels .= '</Relationships>';

$tmp = tempnam(sys_get_temp_dir(), 'utochnenie_');
if ($tmp === false) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Ошибка: не удалось создать временный файл.';
    exit;
}

$zipPath = $tmp . '.docx';
@unlink($zipPath);

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
    @unlink($tmp);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Ошибка: не удалось создать DOCX архив.';
    exit;
}

$zip->addFromString('[Content_Types].xml', $contentTypes);
$zip->addFromString('_rels/.rels', $rels);
$zip->addFromString('word/document.xml', $doc);
$zip->close();

if (ob_get_length()) {
    @ob_end_clean();
}

$filename = 'utochnenie_' . date('Y-m-d') . '.docx';
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($zipPath));

readfile($zipPath);

@unlink($zipPath);
@unlink($tmp);
exit;
