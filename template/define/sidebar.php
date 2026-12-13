<nav id="nav" aria-label="Разделы панели">
    <h2>Игра</h2>
    <a href="/template/tmp_setting-form.php" aria-current="page" data-home><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-game"/></svg>Настройки игры</a>
    <a href="/template/tmp_monitoring.php" id="startGame"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-monitor"/></svg>Мониторинг</a>
    <a href="/script/mirror.php" target="_blank" rel="noopener noreferrer"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-mirror"/></svg>Зеркало<svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-arrow"/></svg></a>
    <h2>Инструменты</h2>
    <a href="/template/tmp_statistic.php"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-chart"/></svg>Статистика</a>
    <a href="/template/tmp_questtools.php"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-calc"/></svg>Расчёт уровней</a>
    <a href="/script/createCook.php"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-cookie"/></svg>Создать cookies</a>
    <h2>Система</h2>
    <a href="/template/tmp_users.php"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-user"/></svg>Пользователи</a>
    <a href="/template/tmp_database.php"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5M3 12a9 3 0 0 0 18 0"/></svg>База данных</a>
    <a href="/template/tmp_ngrok.php"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-link"/></svg>Настройка ngrok</a>
    <a href="/template/define/aut_logs.php"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-logs"/></svg>Журнал входов</a>
</nav>
<div class="et-account">
    <span class="et-avatar">ET</span>
    <div><strong>EnTeleBot</strong><small><?= htmlspecialchars($_SERVER['SERVER_NAME'] ?? 'localhost', ENT_QUOTES, 'UTF-8') ?></small></div>
    <form action="/logout.php" method="post">
        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?? '' ?>">
        <button type="submit" title="Выйти" aria-label="Выйти"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-logout"/></svg></button>
    </form>
</div>
