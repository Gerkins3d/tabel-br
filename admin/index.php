<?php
require_once dirname(__DIR__) . '/auth.php';

require_admin();

$mysqli = get_db();
if (!$mysqli) {
    die('Ошибка подключения к БД.');
}

$targetDate = '';
$res = $mysqli->query("SELECT value FROM br_tabel_config WHERE `key` = 'target_date' LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    $targetDate = $row['value'];
}

$sections = array();
$res = $mysqli->query("SELECT id, title, login, sort_order FROM br_tabel_sections ORDER BY sort_order ASC, id ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $sections[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <style>
        .tab-btn.active {
            border-color: #2563eb;
            color: #2563eb;
            background: #eff6ff;
        }

        .tab-panel {
            display: none;
        }

        .tab-panel.active {
            display: block;
        }

        .toast {
            animation: slideIn .3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-10px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .copy-btn:active {
            transform: scale(.95);
        }
    </style>
</head>

<body class="bg-slate-50 min-h-screen">

    <!-- Шапка -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-brand-600 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                </div>
                <h1 class="text-lg font-bold text-slate-800">Панель управления</h1>
            </div>
            <div class="flex items-center gap-3">
                <span
                    class="text-sm text-slate-500 hidden sm:inline"><?php echo htmlspecialchars($_SESSION['login']); ?></span>
                <a href="../index.php" class="text-sm text-brand-600 hover:text-brand-700 font-medium">Табель</a>
                <a href="../export-word.php"
                    class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Word
                </a>
                <a href="../logout.php" class="text-sm text-slate-400 hover:text-red-500 transition">Выход</a>
            </div>
        </div>
    </header>

    <!-- Тост -->
    <div id="toast-container" class="fixed top-20 right-4 z-50 flex flex-col gap-2"></div>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6">

        <!-- Табы -->
        <div class="flex gap-1 mb-6 border-b border-slate-200">
            <button
                class="tab-btn active px-4 py-2.5 text-sm font-medium border-b-2 border-transparent rounded-t-lg transition"
                data-tab="sections">Разделы и сотрудники</button>
            <button
                class="tab-btn px-4 py-2.5 text-sm font-medium border-b-2 border-transparent rounded-t-lg transition text-slate-500 hover:text-slate-700"
                data-tab="settings">Настройки</button>
        </div>

        <!-- ============ ТАБ: Разделы и сотрудники ============ -->
        <div class="tab-panel active" id="panel-sections">

            <!-- Разделы -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 mb-6">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-800">Разделы (отделы)</h2>
                    <button id="toggle-add-section"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-brand-600 text-white text-sm font-medium rounded-lg hover:bg-brand-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Добавить
                    </button>
                </div>

                <!-- Форма добавления раздела -->
                <div id="add-section-panel" class="hidden px-5 py-4 bg-slate-50 border-b border-slate-100">
                    <form id="add-section-form" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <input type="text" name="title" placeholder="Название (1 ОТДЕЛ)"
                            class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none"
                            required>
                        <input type="text" name="login" placeholder="Логин (otdel1)"
                            class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none"
                            required>
                        <input type="text" name="password" placeholder="Пароль"
                            class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none"
                            required>
                        <button type="submit"
                            class="px-4 py-2 bg-brand-600 text-white text-sm font-medium rounded-lg hover:bg-brand-700 transition">Создать</button>
                    </form>
                </div>

                <!-- Таблица разделов -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-xs font-medium text-slate-500 uppercase tracking-wider">
                                <th class="px-5 py-3 text-left">Название</th>
                                <th class="px-5 py-3 text-left">Логин</th>
                                <th class="px-5 py-3 text-left">Пароль</th>
                                <th class="px-5 py-3 text-right">Действия</th>
                            </tr>
                        </thead>
                        <tbody id="sections-tbody" class="divide-y divide-slate-100">
                            <?php if (empty($sections)): ?>
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-slate-400">Пока нет разделов</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($sections as $s): ?>
                                <tr class="hover:bg-slate-50 transition" data-id="<?php echo (int) $s['id']; ?>">
                                    <td class="px-5 py-3">
                                        <span
                                            class="section-title font-medium text-slate-800"><?php echo htmlspecialchars($s['title']); ?></span>
                                    </td>
                                    <td class="px-5 py-3">
                                        <code
                                            class="section-login text-sm bg-slate-100 px-2 py-0.5 rounded text-slate-600"><?php echo htmlspecialchars($s['login']); ?></code>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-2">
                                            <code
                                                class="section-password text-sm bg-slate-100 px-2 py-0.5 rounded text-slate-400">********</code>
                                            <button type="button"
                                                class="regenerate-pwd text-xs text-brand-600 hover:text-brand-700 font-medium">Новый
                                                пароль</button>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button"
                                                class="edit-section p-1.5 text-slate-400 hover:text-brand-600 hover:bg-brand-50 rounded-lg transition"
                                                title="Изменить">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                            <button type="button"
                                                class="delete-section p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                                                title="Удалить">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Штатное расписание -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-3">
                    <h2 class="text-base font-semibold text-slate-800">Штатное расписание</h2>
                    <select id="staff-section"
                        class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none min-w-[200px]">
                        <option value="">Выберите раздел...</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?php echo (int) $s['id']; ?>"><?php echo htmlspecialchars($s['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="staff-list" class="px-5 py-8 text-center text-slate-400">
                    Выберите раздел для просмотра сотрудников
                </div>

                <!-- Форма добавления сотрудника -->
                <div id="add-employee-panel"
                    class="hidden border-t border-slate-100 px-5 py-4 bg-slate-50 rounded-b-xl">
                    <form id="add-employee-form" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                        <input type="number" name="num" placeholder="№"
                            class="col-span-1 sm:col-span-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none"
                            min="1">
                        <input type="text" name="position" placeholder="Должность"
                            class="col-span-1 sm:col-span-4 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none">

                        <div class="col-span-1 sm:col-span-5 bg-white border border-slate-200 rounded-lg p-3">
                            <label class="text-xs font-medium text-slate-500 mb-2 block">Список сотрудников на
                                должность</label>
                            <div id="add-fio-list"></div>
                            <button type="button" id="btn-add-fio-row"
                                class="text-sm text-brand-600 font-medium hover:underline mt-2">+ Добавить
                                человека</button>
                        </div>

                        <div class="col-span-1 sm:col-span-5">
                            <button type="submit"
                                class="px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition">
                                <span class="flex items-center justify-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Добавить должность
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div><!-- /panel-sections -->

        <!-- ============ ТАБ: Настройки ============ -->
        <div class="tab-panel" id="panel-settings">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Целевая дата -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-lg bg-amber-50 flex items-center justify-center">
                            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-800">Целевая дата</h2>
                            <p class="text-xs text-slate-500">Дата формирования табеля. После полуночи следующих суток
                                данные сбрасываются.</p>
                        </div>
                    </div>
                    <form id="target-date-form" class="flex gap-3 items-end">
                        <input type="date" name="target_date" id="target_date"
                            value="<?php echo htmlspecialchars($targetDate); ?>"
                            class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none">
                        <button type="submit"
                            class="px-4 py-2 bg-brand-600 text-white text-sm font-medium rounded-lg hover:bg-brand-700 transition">Сохранить</button>
                    </form>
                </div>

                <!-- Смена пароля -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-lg bg-rose-50 flex items-center justify-center">
                            <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-800">Пароль администратора</h2>
                            <p class="text-xs text-slate-500">Изменить пароль для логина admin</p>
                        </div>
                    </div>
                    <form id="admin-password-form" class="flex gap-3 items-end">
                        <input type="password" name="new_password" id="new_password" placeholder="Новый пароль"
                            class="flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none"
                            required minlength="4">
                        <button type="submit"
                            class="px-4 py-2 bg-brand-600 text-white text-sm font-medium rounded-lg hover:bg-brand-700 transition">Сменить</button>
                    </form>
                </div>

            </div>
        </div><!-- /panel-settings -->

    </main>

    <!-- Модалка редактирования сотрудника -->
    <div id="edit-emp-modal" class="fixed inset-0 z-40 hidden">
        <div class="absolute inset-0 bg-black/40" id="edit-emp-overlay"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 relative">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Редактирование сотрудника</h3>
                <form id="edit-emp-form" class="flex flex-col gap-3">
                    <input type="hidden" name="employee_id" id="edit-emp-id">
                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Номер</label>
                        <input type="number" name="num" id="edit-emp-num"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Должность</label>
                        <input type="text" name="position" id="edit-emp-position"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Список сотрудников на
                            должность</label>
                        <div class="bg-slate-50 border border-slate-300 rounded-lg p-3">
                            <div id="edit-fio-list"></div>
                            <button type="button" id="btn-edit-fio-row"
                                class="text-sm text-brand-600 font-medium hover:underline mt-2">+ Добавить
                                человека</button>
                        </div>
                    </div>
                    <div class="flex gap-3 mt-2">
                        <button type="submit"
                            class="flex-1 px-4 py-2 bg-brand-600 text-white text-sm font-medium rounded-lg hover:bg-brand-700 transition">Сохранить</button>
                        <button type="button" id="edit-emp-cancel"
                            class="flex-1 px-4 py-2 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg hover:bg-slate-200 transition">Отмена</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            // --- Тосты ---
            function toast(text, isErr) {
                var c = document.getElementById('toast-container');
                var el = document.createElement('div');
                el.className = 'toast flex items-center gap-2 px-4 py-3 rounded-lg shadow-lg text-sm font-medium ' +
                    (isErr ? 'bg-red-600 text-white' : 'bg-emerald-600 text-white');
                el.textContent = text;
                c.appendChild(el);
                setTimeout(function () {
                    el.style.opacity = '0';
                    el.style.transition = 'opacity .3s';
                    setTimeout(function () { el.remove(); }, 300);
                }, 3000);
            }

            // --- XHR ---
            function post(url, data, cb) {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', url, true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
                xhr.onreadystatechange = function () {
                    if (xhr.readyState === 4) {
                        try { cb(JSON.parse(xhr.responseText)); }
                        catch (e) { cb({ success: false, message: 'Ошибка ответа сервера' }); }
                    }
                };
                var params = [];
                for (var k in data) { params.push(encodeURIComponent(k) + '=' + encodeURIComponent(data[k])); }
                xhr.send(params.join('&'));
            }

            function createFioRow(rankVal, fioVal) {
                var div = document.createElement('div');
                div.className = 'flex items-center gap-2 mb-2 fio-row-item';

                var sel = document.createElement('select');
                sel.name = 'ranks[]';
                sel.className = 'w-1/3 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 outline-none bg-white';
                var opts = ['Без звания', 'Рядовой', 'Ефрейтор', 'Младший сержант', 'Сержант', 'Старший сержант', 'Старшина', 'Прапорщик', 'Старший прапорщик', 'Младший лейтенант', 'Лейтенант', 'Старший лейтенант', 'Капитан', 'Майор', 'Подполковник', 'Полковник'];
                for (var i = 0; i < opts.length; i++) {
                    var o = document.createElement('option');
                    o.value = opts[i] === 'Без звания' ? '' : opts[i];
                    o.textContent = opts[i];
                    if (o.value === (rankVal || '')) o.selected = true;
                    sel.appendChild(o);
                }
                div.appendChild(sel);

                var inp = document.createElement('input');
                inp.type = 'text';
                inp.name = 'fios[]';
                inp.placeholder = 'ФИО';
                inp.value = fioVal || '';
                inp.className = 'flex-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-500 outline-none bg-white';
                div.appendChild(inp);

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'text-slate-400 hover:text-red-600 font-bold px-2 text-lg transition';
                btn.innerHTML = '&times;';
                btn.onclick = function () { div.remove(); };
                div.appendChild(btn);

                return div;
            }

            function gatherFioJson(containerId) {
                var container = document.getElementById(containerId);
                if (!container) return '[]';
                var ranks = container.querySelectorAll('select[name="ranks[]"]');
                var fios = container.querySelectorAll('input[name="fios[]"]');
                var arr = [];
                for (var i = 0; i < fios.length; i++) {
                    var f = fios[i].value.trim();
                    if (f) arr.push({ rank: ranks[i].value, fio: f });
                }
                return JSON.stringify(arr);
            }

            function gatherFirstRank(containerId) {
                var container = document.getElementById(containerId);
                if (!container) return '';
                var ranks = container.querySelectorAll('select[name="ranks[]"]');
                var fios = container.querySelectorAll('input[name="fios[]"]');
                for (var i = 0; i < fios.length; i++) {
                    if (fios[i].value.trim()) return ranks[i].value;
                }
                return '';
            }

            // --- Табы ---
            var tabBtns = document.querySelectorAll('.tab-btn');
            for (var i = 0; i < tabBtns.length; i++) {
                tabBtns[i].onclick = function () {
                    for (var j = 0; j < tabBtns.length; j++) {
                        tabBtns[j].classList.remove('active');
                        tabBtns[j].classList.add('text-slate-500');
                    }
                    this.classList.add('active');
                    this.classList.remove('text-slate-500');
                    var panels = document.querySelectorAll('.tab-panel');
                    for (var j = 0; j < panels.length; j++) panels[j].classList.remove('active');
                    document.getElementById('panel-' + this.getAttribute('data-tab')).classList.add('active');
                };
            }

            // --- Показать/скрыть форму добавления раздела ---
            document.getElementById('toggle-add-section').onclick = function () {
                document.getElementById('add-section-panel').classList.toggle('hidden');
            };

            // --- Целевая дата ---
            document.getElementById('target-date-form').onsubmit = function (e) {
                e.preventDefault();
                post('api.php', { action: 'save_target_date', target_date: document.getElementById('target_date').value }, function (r) {
                    toast(r.success ? 'Целевая дата сохранена' : (r.message || 'Ошибка'), !r.success);
                });
            };

            // --- Пароль админа ---
            document.getElementById('admin-password-form').onsubmit = function (e) {
                e.preventDefault();
                var inp = document.getElementById('new_password');
                post('api.php', { action: 'change_admin_password', password: inp.value }, function (r) {
                    toast(r.success ? 'Пароль администратора изменён' : (r.message || 'Ошибка'), !r.success);
                    if (r.success) inp.value = '';
                });
            };

            // --- Добавление раздела ---
            document.getElementById('add-section-form').onsubmit = function (e) {
                e.preventDefault();
                var fd = new FormData(this);
                post('api.php', {
                    action: 'add_section',
                    title: fd.get('title'),
                    login: fd.get('login'),
                    password: fd.get('password')
                }, function (r) {
                    if (r.success) { toast('Раздел создан'); location.reload(); }
                    else toast(r.message || 'Ошибка', true);
                });
            };

            // --- Действия с разделами ---
            document.getElementById('sections-tbody').addEventListener('click', function (e) {
                var btn = e.target.closest('button');
                if (!btn) return;
                var tr = btn.closest('tr');
                if (!tr) return;
                var id = tr.getAttribute('data-id');

                if (btn.classList.contains('regenerate-pwd')) {
                    post('api.php', { action: 'regenerate_section_password', section_id: id }, function (r) {
                        if (r.success) {
                            var span = tr.querySelector('.section-password');
                            span.textContent = r.password;
                            span.classList.remove('text-slate-400');
                            span.classList.add('text-emerald-600');
                            toast('Новый пароль: ' + r.password);
                        } else toast(r.message || 'Ошибка', true);
                    });
                } else if (btn.classList.contains('edit-section')) {
                    var title = prompt('Новое название раздела:', tr.querySelector('.section-title').textContent);
                    if (title === null) return;
                    post('api.php', { action: 'edit_section', section_id: id, title: title }, function (r) {
                        if (r.success) { tr.querySelector('.section-title').textContent = title; toast('Раздел обновлён'); }
                        else toast(r.message || 'Ошибка', true);
                    });
                } else if (btn.classList.contains('delete-section')) {
                    if (!confirm('Удалить раздел «' + tr.querySelector('.section-title').textContent + '» и всех его сотрудников?')) return;
                    post('api.php', { action: 'delete_section', section_id: id }, function (r) {
                        if (r.success) { tr.remove(); toast('Раздел удалён'); }
                        else toast(r.message || 'Ошибка', true);
                    });
                }
            });

            // --- Штатное расписание ---
            var staffSelect = document.getElementById('staff-section');
            var staffList = document.getElementById('staff-list');
            var addEmpPanel = document.getElementById('add-employee-panel');
            var addEmpForm = document.getElementById('add-employee-form');

            function loadStaff() {
                var sid = staffSelect.value;
                if (!sid) {
                    staffList.innerHTML = '<div class="px-5 py-8 text-center text-slate-400">Выберите раздел</div>';
                    addEmpPanel.classList.add('hidden');
                    return;
                }
                staffList.innerHTML = '<div class="px-5 py-6 text-center text-slate-400">Загрузка...</div>';
                post('api.php', { action: 'list_employees', section_id: sid }, function (r) {
                    if (!r.success) { staffList.innerHTML = '<div class="px-5 py-6 text-center text-red-500">' + (r.message || 'Ошибка') + '</div>'; return; }
                    var rows = r.rows || [];
                    if (rows.length === 0) {
                        staffList.innerHTML = '<div class="px-5 py-8 text-center text-slate-400">Нет сотрудников в этом разделе</div>';
                        addEmpPanel.classList.remove('hidden');
                        addEmpForm.querySelector('input[name="num"]').value = 1;
                        return;
                    }
                    var html = '<div class="overflow-x-auto"><table class="w-full"><thead><tr class="text-xs font-medium text-slate-500 uppercase tracking-wider">';
                    html += '<th class="px-5 py-3 text-left w-16">№</th><th class="px-5 py-3 text-left">Должность</th><th class="px-5 py-3 text-left">ФИО</th><th class="px-5 py-3 text-right w-24"></th>';
                    html += '</tr></thead><tbody class="divide-y divide-slate-100">';
                    for (var i = 0; i < rows.length; i++) {
                        var row = rows[i];
                        var trClass = "hover:bg-slate-50 transition";
                        if (row.is_absent == 1) {
                            trClass = "bg-red-100 hover:bg-red-200 transition";
                        } else if (row.is_custom_fio == 1) {
                            trClass = "bg-yellow-100 hover:bg-yellow-200 transition";
                        }
                        html += '<tr class="' + trClass + '" data-id="' + row.id + '" data-num="' + (row.num || '') + '" data-position="' + (row.position || '').replace(/"/g, '&quot;') + '" data-rank="' + (row.rank || '').replace(/"/g, '&quot;') + '" data-fio="' + (row.fio || '').replace(/"/g, '&quot;') + '">';
                        html += '<td class="px-5 py-3 text-sm text-slate-500">' + (row.num || '') + '</td>';
                        html += '<td class="px-5 py-3 text-sm text-slate-700">' + (row.position || '') + '</td>';

                        var predefinedPeople = [];
                        try {
                            predefinedPeople = JSON.parse(row.fio || '[]');
                        } catch (e) {
                            var lines = (row.fio || '').split('\\n');
                            for (var j = 0; j < lines.length; j++) {
                                if (lines[j].trim()) predefinedPeople.push({ rank: '', fio: lines[j].trim() });
                            }
                        }

                        var fioDisplay = '';
                        for (var p = 0; p < predefinedPeople.length; p++) {
                            var pr = predefinedPeople[p].rank ? ('<span class="text-slate-500 text-xs">' + predefinedPeople[p].rank + '</span> ') : '';
                            fioDisplay += pr + predefinedPeople[p].fio + '<br>';
                        }

                        if (row.selected_fio) {
                            var badgeClass = (row.is_custom_fio == 1) ? "bg-yellow-200 text-yellow-800" : "bg-blue-100 text-blue-800";
                            fioDisplay += '<div class="mt-1"><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ' + badgeClass + '">Факт: ' + row.selected_fio + '</span></div>';
                        }
                        if (row.is_absent == 1) {
                            fioDisplay += '<div class="mt-1"><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-200 text-red-800">Отсутствует</span></div>';
                        }
                        html += '<td class="px-5 py-3 text-sm font-medium text-slate-800">' + fioDisplay + '</td>';
                        html += '<td class="px-5 py-3 text-right"><div class="flex items-center justify-end gap-1">';
                        html += '<button type="button" class="edit-emp p-1.5 text-slate-400 hover:text-brand-600 hover:bg-brand-50 rounded-lg transition" title="Изменить"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>';
                        html += '<button type="button" class="delete-emp p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Удалить"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>';
                        html += '</div></td></tr>';
                    }
                    html += '</tbody></table></div>';
                    staffList.innerHTML = html;
                    addEmpPanel.classList.remove('hidden');
                    addEmpForm.querySelector('input[name="num"]').value = rows.length + 1;

                    // Делегирование для редактирования / удаления
                    staffList.onclick = function (ev) {
                        var btn = ev.target.closest('button');
                        if (!btn) return;
                        var tr = btn.closest('tr');
                        if (!tr) return;
                        var eid = tr.getAttribute('data-id');

                        if (btn.classList.contains('edit-emp')) {
                            document.getElementById('edit-emp-id').value = eid;
                            document.getElementById('edit-emp-num').value = tr.getAttribute('data-num');
                            document.getElementById('edit-emp-position').value = tr.getAttribute('data-position');

                            var editContainer = document.getElementById('edit-fio-list');
                            editContainer.innerHTML = '';
                            var predefinedPeople = [];
                            try {
                                predefinedPeople = JSON.parse(tr.getAttribute('data-fio') || '[]');
                            } catch (e) {
                                var lines = (tr.getAttribute('data-fio') || '').split('\\n');
                                for (var j = 0; j < lines.length; j++) {
                                    if (lines[j].trim()) predefinedPeople.push({ rank: tr.getAttribute('data-rank') || '', fio: lines[j].trim() });
                                }
                            }
                            if (predefinedPeople.length === 0) {
                                editContainer.appendChild(createFioRow('', ''));
                            } else {
                                for (var p = 0; p < predefinedPeople.length; p++) {
                                    editContainer.appendChild(createFioRow(predefinedPeople[p].rank, predefinedPeople[p].fio));
                                }
                            }

                            document.getElementById('edit-emp-modal').classList.remove('hidden');
                        } else if (btn.classList.contains('delete-emp')) {
                            if (!confirm('Удалить сотрудника?')) return;
                            post('api.php', { action: 'delete_employee', employee_id: eid }, function (r) {
                                if (r.success) { tr.remove(); toast('Сотрудник удалён'); }
                                else toast(r.message || 'Ошибка', true);
                            });
                        }
                    };
                });
            }

            staffSelect.onchange = loadStaff;

            // --- Добавление сотрудника ---
            document.getElementById('btn-add-fio-row').onclick = function () {
                document.getElementById('add-fio-list').appendChild(createFioRow('', ''));
            };

            addEmpForm.onsubmit = function (e) {
                e.preventDefault();
                var fd = new FormData(this);
                var self = this;

                var newFioJson = gatherFioJson('add-fio-list');
                if (newFioJson === '[]') {
                    toast('Добавьте хотя бы одного человека с ФИО!', true);
                    return;
                }

                post('api.php', {
                    action: 'add_employee',
                    section_id: staffSelect.value,
                    num: fd.get('num') || 0,
                    position: fd.get('position'),
                    rank: gatherFirstRank('add-fio-list'),
                    fio: newFioJson
                }, function (r) {
                    if (r.success) {
                        toast('Должность и сотрудники добавлены');
                        loadStaff();
                        self.reset();
                        document.getElementById('add-fio-list').innerHTML = '';
                        document.getElementById('add-fio-list').appendChild(createFioRow('', ''));
                    }
                    else toast(r.message || 'Ошибка', true);
                });
            };

            // --- Модалка редактирования сотрудника ---
            document.getElementById('btn-edit-fio-row').onclick = function () {
                document.getElementById('edit-fio-list').appendChild(createFioRow('', ''));
            };

            function closeModal() { document.getElementById('edit-emp-modal').classList.add('hidden'); }
            document.getElementById('edit-emp-cancel').onclick = closeModal;
            document.getElementById('edit-emp-overlay').onclick = closeModal;

            document.getElementById('edit-emp-form').onsubmit = function (e) {
                e.preventDefault();
                var fd = new FormData(this);

                var newFioJson = gatherFioJson('edit-fio-list');
                if (newFioJson === '[]') {
                    toast('Должен быть хотя бы один человек с ФИО!', true);
                    return;
                }

                post('api.php', {
                    action: 'edit_employee',
                    employee_id: fd.get('employee_id'),
                    num: fd.get('num'),
                    position: fd.get('position'),
                    rank: gatherFirstRank('edit-fio-list'),
                    fio: newFioJson
                }, function (r) {
                    if (r.success) { toast('Запись успешно обновлена'); closeModal(); loadStaff(); }
                    else toast(r.message || 'Ошибка', true);
                });
            };
        })();
    </script>
</body>

</html>