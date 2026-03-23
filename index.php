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
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="max-w-7xl mx-auto py-8 px-4">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold text-gray-800">
            Уточнение фамилий (табель замещения)
        </h1>
        <div class="flex items-center gap-4">
            <span class="text-sm text-gray-600"><?php echo htmlspecialchars($_SESSION['login']); ?></span>
            <a href="logout.php" class="text-sm text-blue-600 hover:underline">Выход</a>
        </div>
    </div>

    <div class="mb-4 flex items-center justify-between gap-4">
        <div id="message" class="text-sm hidden"></div>
        <?php if ($isAdmin): ?>
        <a id="export-word-btn" href="export-word.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded bg-green-600 text-white hover:bg-green-700 focus:outline-none">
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
                <th class="w-64 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Причина отсутствия</th>
                <th class="w-64 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Кто замещает</th>
                <th class="w-48 px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Дата уточнения</th>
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
                secTd.colSpan = 7;
                secTd.className = 'px-3 py-2 text-sm font-semibold text-gray-800 bg-gray-100 text-center uppercase tracking-wide';
                secTd.textContent = row.title || '';
                secTr.appendChild(secTd);
                tbody.appendChild(secTr);
                continue;
            }

            var tr = document.createElement('tr');
            tr.className = i % 2 === 0 ? 'bg-white' : 'bg-gray-50';

            function createCell(text) {
                var td = document.createElement('td');
                td.className = 'px-3 py-2 text-sm text-gray-700 align-top break-words';
                td.textContent = text;
                return td;
            }

            var numDisplay = (row.num !== undefined && row.num !== null && row.num !== '') ? row.num : (row.id || '');
            tr.appendChild(createCell(numDisplay));
            tr.appendChild(createCell(row.position));
            tr.appendChild(createCell(row.rank));
            tr.appendChild(createCell(row.fio));

            var tdReason = document.createElement('td');
            tdReason.className = 'px-3 py-2 text-sm text-gray-700 align-top';
            var reasonInput = document.createElement('textarea');
            reasonInput.className = 'w-full border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500';
            reasonInput.rows = 2;
            reasonInput.value = row.reason || '';
            tdReason.appendChild(reasonInput);
            tr.appendChild(tdReason);

            var tdSub = document.createElement('td');
            tdSub.className = 'px-3 py-2 text-sm text-gray-700 align-top';
            var subInput = document.createElement('textarea');
            subInput.className = 'w-full border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500';
            subInput.rows = 2;
            subInput.value = row.substitute || '';
            tdSub.appendChild(subInput);
            tr.appendChild(tdSub);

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

            (function (rowId, reasonEl, subEl, btn) {
                btn.onclick = function () { saveRow(rowId, reasonEl.value, subEl.value, btn); };
            })(row.id, reasonInput, subInput, updateBtn);

            updatedWrapper.appendChild(timeSpan);
            updatedWrapper.appendChild(updateBtn);
            tdUpdated.appendChild(updatedWrapper);
            tr.appendChild(tdUpdated);

            tbody.appendChild(tr);
        }
    }

    function saveRow(id, reason, substitute, button) {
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
            '&reason=' + encodeURIComponent(reason) + '&substitute=' + encodeURIComponent(substitute);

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
