<?php
require_once __DIR__ . '/auth.php';

require_login();

$isAdmin = is_admin();
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Уточнение фамилий</title>
    <link rel="stylesheet" href="assets/css/tailwind.css">
</head>

<body class="bg-gray-100 min-h-screen">
    <div class="max-w-7xl mx-auto py-8 px-4">
        <div class="flex items-center justify-between mb-4">
            <h1 class="text-2xl font-bold text-gray-800">
                Уточнение фамилий (табель замещения)
            </h1>
            <div class="flex items-center gap-4">
                <span class="text-sm text-gray-600"><?php echo htmlspecialchars($_SESSION['login']); ?></span>
                <?php if ($isAdmin): ?>
                    <a href="admin/index.php" class="text-sm text-emerald-600 font-medium hover:underline">Админ-панель</a>
                <?php endif; ?>
                <a href="logout.php" class="text-sm text-blue-600 hover:underline">Выход</a>
            </div>
        </div>

        <div class="mb-4 flex items-center justify-between gap-4">
            <div id="message" class="text-sm hidden"></div>
            <?php if ($isAdmin): ?>
                <a id="export-word-btn" href="export-word.php"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded bg-green-600 text-white hover:bg-green-700 focus:outline-none">
                    Сохранить в Word
                </a>
            <?php else: ?>
                <div></div>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto bg-white shadow rounded-lg">
            <table class="min-w-full divide-y divide-gray-200 table-fixed">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="w-16 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Номер</th>
                        <th class="w-48 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Должность</th>
                        <th class="w-48 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Звание</th>
                        <th class="w-48 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">ФИО</th>
                        <th class="w-64 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Причина
                            отсутствия</th>
                        <th class="w-48 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Дата уточнения
                        </th>
                    </tr>
                </thead>
                <tbody id="table-body" class="bg-white divide-y divide-gray-200">
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function () {
            var MOCK_MODE = false;
            var LIMIT_TO_THU_FRI = false;

            function showMessage(text, isError) {
                var el = document.getElementById('message');
                el.textContent = text;
                el.classList.remove('hidden');
                el.classList.remove('text-red-700', 'bg-red-100', 'text-green-700', 'bg-green-100');
                if (isError) {
                    el.classList.add('text-red-700', 'bg-red-100', 'border', 'border-red-300', 'px-3', 'py-2', 'rounded');
                } else {
                    el.classList.add('text-green-700', 'bg-green-100', 'border', 'border-green-300', 'px-3', 'py-2', 'rounded');
                }
                setTimeout(function () { el.classList.add('hidden'); }, 4000);
            }

            function loadTable() {
                var xhr = new XMLHttpRequest();
                xhr.open('GET', 'api.php', true);
                xhr.onreadystatechange = function () {
                    if (xhr.readyState === 4) {
                        if (xhr.status === 200) {
                            try {
                                var data = JSON.parse(xhr.responseText);
                                if (!data || !data.rows) {
                                    showMessage('Неверный формат данных от сервера', true);
                                    return;
                                }
                                renderRows(data.rows);
                            } catch (e) {
                                showMessage('Ошибка обработки ответа сервера', true);
                            }
                        } else {
                            showMessage('Ошибка загрузки данных (код ' + xhr.status + ')', true);
                        }
                    }
                };
                xhr.send(null);
            }

            function pad2(n) {
                return n < 10 ? '0' + n : '' + n;
            }

            function formatDateTime(isoString) {
                if (!isoString) return '';
                var d = new Date(isoString);
                if (isNaN(d.getTime())) return '';
                return pad2(d.getDate()) + '.' + pad2(d.getMonth() + 1) + '.' + d.getFullYear() +
                    ' ' + pad2(d.getHours()) + ':' + pad2(d.getMinutes());
            }

            function isUpdatedThisFriday(isoString) {
                if (!isoString) return false;
                var upd = new Date(isoString);
                if (isNaN(upd.getTime())) return false;
                var day = upd.getDay();
                return day === 4 || day === 5;
            }

            function renderRows(rows) {
                var tbody = document.getElementById('table-body');
                tbody.innerHTML = '';

                for (var i = 0; i < rows.length; i++) {
                    var row = rows[i];

                    if (row && row.type === 'section') {
                        var secTr = document.createElement('tr');
                        var secTd = document.createElement('td');
                        secTd.colSpan = 6;
                        secTd.className = 'px-3 py-2 text-sm font-semibold text-gray-800 bg-gray-100 text-center uppercase tracking-wide';
                        secTd.textContent = row.title || '';
                        secTr.appendChild(secTd);
                        tbody.appendChild(secTr);
                        continue;
                    }

                    var tr = document.createElement('tr');
                    var trClass = i % 2 === 0 ? 'bg-white' : 'bg-gray-50';
                    if (row.is_absent == 1) trClass = 'bg-red-100';
                    else if (row.is_custom_fio == 1) trClass = 'bg-yellow-100';
                    tr.className = trClass;

                    function createCell(text) {
                        var td = document.createElement('td');
                        td.className = 'px-3 py-2 text-sm text-gray-700 align-top break-words';
                        td.textContent = text;
                        return td;
                    }

                    var numDisplay = (row.num !== undefined && row.num !== null && row.num !== '') ? row.num : (row.id || '');
                    tr.appendChild(createCell(numDisplay));
                    tr.appendChild(createCell(row.position));
                    var tdRank = document.createElement('td');
                    tdRank.className = 'px-3 py-2 text-sm text-gray-700 align-top';
                    var rankSelect = document.createElement('select');
                    rankSelect.className = 'w-full border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500';
                    var ranksList = [
                        { v: '', l: 'Без звания' }, { v: 'Рядовой', l: 'Рядовой' }, { v: 'Ефрейтор', l: 'Ефрейтор' },
                        { v: 'Младший сержант', l: 'Младший сержант' }, { v: 'Сержант', l: 'Сержант' },
                        { v: 'Старший сержант', l: 'Старший сержант' }, { v: 'Старшина', l: 'Старшина' },
                        { v: 'Прапорщик', l: 'Прапорщик' }, { v: 'Старший прапорщик', l: 'Старший прапорщик' },
                        { v: 'Младший лейтенант', l: 'Младший лейтенант' }, { v: 'Лейтенант', l: 'Лейтенант' },
                        { v: 'Старший лейтенант', l: 'Старший лейтенант' }, { v: 'Капитан', l: 'Капитан' },
                        { v: 'Майор', l: 'Майор' }, { v: 'Подполковник', l: 'Подполковник' }, { v: 'Полковник', l: 'Полковник' }
                    ];
                    for (var rk = 0; rk < ranksList.length; rk++) {
                        var opt = document.createElement('option');
                        opt.value = ranksList[rk].v;
                        opt.textContent = ranksList[rk].l;
                        if ((row.rank || '') === ranksList[rk].v) opt.selected = true;
                        rankSelect.appendChild(opt);
                    }
                    tdRank.appendChild(rankSelect);
                    tr.appendChild(tdRank);

                    var tdFio = document.createElement('td');
                    tdFio.className = 'px-3 py-2 text-sm text-gray-700 align-top';
                    var fioSelect = document.createElement('select');
                    fioSelect.className = 'w-full mb-2 border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500';
                    var fioInput = document.createElement('input');
                    fioInput.type = 'text';
                    fioInput.placeholder = 'Введите ФИО вручную...';
                    fioInput.className = 'w-full border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 hidden';
                    var predefinedPeople = [];
                    try {
                        predefinedPeople = JSON.parse(row.fio || '[]');
                    } catch (e) {
                        var lines = (row.fio || '').split('\\n');
                        for (var j = 0; j < lines.length; j++) {
                            if (lines[j].trim()) predefinedPeople.push({ rank: '', fio: lines[j].trim() });
                        }
                    }

                    var foundSelected = false;
                    for (var fi = 0; fi < predefinedPeople.length; fi++) {
                        var pName = predefinedPeople[fi].fio;
                        var pRank = predefinedPeople[fi].rank;
                        if (!pName) continue;
                        var optF = document.createElement('option');
                        optF.value = pName;
                        optF.textContent = pName;
                        optF.dataset.rank = pRank;
                        if (row.selected_fio === pName && row.is_custom_fio != 1) {
                            optF.selected = true;
                            foundSelected = true;
                        }
                        fioSelect.appendChild(optF);
                    }
                    var optCustom = document.createElement('option');
                    optCustom.value = '__custom__';
                    optCustom.textContent = 'Другой человек (ввести вручную)...';
                    if (row.is_custom_fio == 1 || (row.selected_fio && !foundSelected)) {
                        optCustom.selected = true;
                        fioInput.value = row.selected_fio || '';
                        fioInput.classList.remove('hidden');
                    }
                    if (predefinedPeople.length === 0 || (predefinedPeople.length === 1 && !predefinedPeople[0].fio)) {
                        optCustom.selected = true;
                        fioInput.classList.remove('hidden');
                    }
                    fioSelect.appendChild(optCustom);
                    fioSelect.onchange = function () {
                        if (fioSelect.value === '__custom__') {
                            fioInput.classList.remove('hidden');
                        } else {
                            fioInput.classList.add('hidden');
                            var selOpt = fioSelect.options[fioSelect.selectedIndex];
                            if (selOpt && selOpt.dataset.rank) {
                                rankSelect.value = selOpt.dataset.rank;
                            }
                        }
                    };

                    var absentLabel = document.createElement('label');
                    absentLabel.className = 'flex items-center gap-2 mt-2 cursor-pointer';
                    var absentCheck = document.createElement('input');
                    absentCheck.type = 'checkbox';
                    if (row.is_absent == 1) absentCheck.checked = true;
                    var absentSpan = document.createElement('span');
                    absentSpan.className = 'text-xs font-bold text-red-600';
                    absentSpan.textContent = 'Не будет на построении';
                    absentLabel.appendChild(absentCheck);
                    absentLabel.appendChild(absentSpan);

                    tdFio.appendChild(fioSelect);
                    tdFio.appendChild(fioInput);
                    tdFio.appendChild(absentLabel);
                    tr.appendChild(tdFio);

                    var tdReason = document.createElement('td');
                    tdReason.className = 'px-3 py-2 text-sm text-gray-700 align-top';
                    var reasonInput = document.createElement('textarea');
                    reasonInput.className = 'w-full border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500';
                    reasonInput.rows = 2;
                    reasonInput.placeholder = 'Укажите причину (мин. 30 символов)';
                    reasonInput.value = row.reason || '';
                    if (row.is_absent != 1) {
                        reasonInput.classList.add('hidden');
                    }
                    tdReason.appendChild(reasonInput);
                    tr.appendChild(tdReason);

                    absentCheck.onchange = function () {
                        if (absentCheck.checked) {
                            reasonInput.classList.remove('hidden');
                        } else {
                            reasonInput.classList.add('hidden');
                        }
                    };

                    // substitute column removed

                    var tdUpdated = document.createElement('td');
                    tdUpdated.className = 'px-3 py-2 text-sm align-top';
                    var updatedWrapper = document.createElement('div');
                    updatedWrapper.className = 'flex flex-col gap-2';

                    var timeSpan = document.createElement('div');
                    timeSpan.className = 'text-xs font-semibold whitespace-nowrap';
                    var formattedTime = formatDateTime(row.updatedAt);
                    var notClarified = !row.updatedAt || !isUpdatedThisFriday(row.updatedAt);
                    if (formattedTime) {
                        timeSpan.textContent = formattedTime;
                        timeSpan.className += notClarified ? ' text-red-600' : ' text-green-600';
                    } else {
                        timeSpan.textContent = '—';
                        timeSpan.className += ' text-gray-400';
                    }

                    var updateBtn = document.createElement('button');
                    updateBtn.type = 'button';
                    updateBtn.className = 'inline-flex items-center justify-center px-3 py-1.5 border border-transparent text-xs font-medium rounded bg-blue-600 text-white hover:bg-blue-700 focus:outline-none w-full';
                    updateBtn.textContent = 'Уточнить';

                    (function (rowId, rankEl, fioSel, fioInp, absentChk, reasonEl, btn) {
                        btn.onclick = function () {
                            var selectedFio = fioSel.value;
                            var isCustom = 0;
                            if (selectedFio === '__custom__') {
                                selectedFio = fioInp.value;
                                isCustom = 1;
                            }
                            var isAbsent = absentChk.checked ? 1 : 0;
                            saveRow(rowId, rankEl.value, selectedFio, isCustom, isAbsent, reasonEl.value, btn);
                        };
                    })(row.id, rankSelect, fioSelect, fioInput, absentCheck, reasonInput, updateBtn);

                    updatedWrapper.appendChild(timeSpan);
                    updatedWrapper.appendChild(updateBtn);
                    tdUpdated.appendChild(updatedWrapper);
                    tr.appendChild(tdUpdated);

                    tbody.appendChild(tr);
                }
            }

            function saveRow(id, rank, fio, isCustom, isAbsent, reason, button) {
                if (isAbsent == 1 && reason.trim().length < 30) {
                    showMessage('Причина отсутствия на построении должна быть не менее 30 символов!', true);
                    return;
                }

                var oldText = button.textContent;
                button.disabled = true;
                button.textContent = 'Сохранение...';

                if (LIMIT_TO_THU_FRI) {
                    var now = new Date();
                    if (now.getDay() !== 4 && now.getDay() !== 5) {
                        button.disabled = false;
                        button.textContent = oldText;
                        showMessage('Уточнять можно только с четверга по пятницу текущей недели.', true);
                        return;
                    }
                }

                var xhr = new XMLHttpRequest();
                xhr.open('POST', 'api.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');

                var params = 'action=update&id=' + encodeURIComponent(id) +
                    '&rank=' + encodeURIComponent(rank) +
                    '&selected_fio=' + encodeURIComponent(fio) +
                    '&is_custom_fio=' + encodeURIComponent(isCustom) +
                    '&is_absent=' + encodeURIComponent(isAbsent) +
                    '&reason=' + encodeURIComponent(reason);

                xhr.onreadystatechange = function () {
                    if (xhr.readyState === 4) {
                        button.disabled = false;
                        button.textContent = oldText;
                        if (xhr.status === 200) {
                            try {
                                var resp = JSON.parse(xhr.responseText);
                                if (resp && resp.success) {
                                    showMessage('Изменения сохранены.', false);
                                    loadTable();
                                } else {
                                    showMessage(resp && resp.message ? resp.message : 'Не удалось сохранить.', true);
                                }
                            } catch (e) {
                                showMessage('Ошибка обработки ответа сервера', true);
                            }
                        } else {
                            showMessage('Ошибка сохранения (код ' + xhr.status + ')', true);
                        }
                    }
                };
                xhr.send(params);
            }

            loadTable();
        })();
    </script>
</body>

</html>