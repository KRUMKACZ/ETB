<?php
require_once __DIR__ . '/../function/panelGuard.php';
$logs = preg_grep('/^logGames_[0-9]+\.txt$/D', array_map('basename',
    glob(__DIR__ . '/../files/logFiles/gamesLog/logGames_*.txt') ?: []));
require_once __DIR__ . '/../function/panelStatistics.php';
$statsDb = etbStatsDb();
$stored = [];
if ($statsDb) {
    foreach ($statsDb->query('SELECT DISTINCT game_number FROM statistics') as $record) {
        $stored['logGames_' . $record['game_number'] . '.txt'] = true;
    }
    $logs = array_unique(array_merge($logs, array_keys($stored)));
}
rsort($logs, SORT_NATURAL);
?>
<form id="statisticForm" class="et-section et-tool" method="post" action="/script/statistics.php">
    <label for="gameLog">Журнал игры</label>
    <div class="et-tool-row">
        <select id="gameLog" class="select" name="arrayLog" required <?= $logs ? '' : 'disabled' ?>>
            <option value="">Выберите журнал</option>
            <?php foreach ($logs as $log): ?>
                <option value="<?= htmlspecialchars($log, ENT_QUOTES, 'UTF-8') ?>">Игра №<?= substr($log, 9, -4) ?> · <?= isset($stored[$log]) ? 'SQLite' : 'Файл' ?></option>
            <?php endforeach; ?>
        </select>
        <button id="calculation" type="submit" class="send_buttom et-primary" <?= $logs ? '' : 'disabled' ?>>Рассчитать</button>
    </div>
    <p role="status"><?= $logs ? 'Одна запись журнала соответствует одному завершённому циклу скрипта.' : 'Журналов игр пока нет.' ?></p>
</form>
<div id="et-results" hidden>
    <div class="et-metrics">
        <div>Циклов в журнале<strong id="et-count"></strong></div>
        <div>Время мониторинга<strong id="et-duration"></strong></div>
        <div>Сумма времени циклов<strong id="et-total"></strong></div>
    </div>
    <section class="et-section et-tool">
        <h2><span><svg class="et-icon" aria-hidden="true" viewBox="0 0 24 24"><use href="#et-chart"/></svg></span>Время выполнения цикла</h2>
        <div id="et-summary"></div>
        <p>Среднее и выборочное стандартное отклонение без пауз между циклами.</p>
    </section>
    <section class="et-section et-tool">
        <h2>Распределение циклов</h2>
        <div class="et-bin et-legend"><span>Время, с</span><span>Циклы</span><span>Доля</span></div>
        <div id="et-bins"></div>
        <p>Левая граница входит в интервал, правая — в следующий. Длина полосы показывает число циклов относительно самого частого интервала.</p>
    </section>
</div>
<script src="/js/statistic.js?v=406"></script>
