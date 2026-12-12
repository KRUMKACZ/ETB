<?php
require_once __DIR__ . '/../function/panelGuard.php';
if (!isset($ready) || !$ready) return;
[$caption,$key,$field,$hint] = etbTables()[$table];
$csrf = $escape($_SESSION['csrf']);
?>
<section class="et-section">
    <div class="db-heading"><h2>Записи</h2><small><?= $page ?> / <?= $pages ?></small></div>
    <form class="et-db-action db-controls" action="/template/tmp_database.php" method="post">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="view">
        <select name="table" aria-label="Таблица">
            <?php foreach (etbTables() as $name=>[$title]): ?>
                <option value="<?= $name ?>" <?= $name===$table?'selected':'' ?>><?= $title ?></option>
            <?php endforeach; ?>
        </select>
        <input name="game" aria-label="Номер игры" type="number" min="1" placeholder="№ игры" value="<?= $game ?: '' ?>">
        <button type="submit">Показать</button>
    </form>
    <p><?= $field ? $hint . ' · Перед изменением создаётся копия базы.' : 'Только просмотр · Время UTC' ?></p>
    <?php if (!$records): ?><p>Записей нет.</p><?php endif; ?>
    <?php foreach ($records as $record):
        $id = (int)$record[$key];
        $display = match ($table) {
            'game_clock'=>gmdate('Y-m-d H:i:s',$record['started_at']).' — '.($record['stopped_at']===null?'…':gmdate('Y-m-d H:i:s',$record['stopped_at'])),
            'statistics'=>round($record['execution_ms'],3).' мс · '.($record['recorded_at'] ?? 'Архив'),
            'auth_logs'=>$record['created_at'].' · '.(ETB_LOGIN_RESULTS[$record['result']] ?? '—').' · '.($record['username'] ?? '').' '.($record['ip'] ?? ''),
            default=>$record['local_time']
        };
    ?>
        <details class="db-record">
            <summary><?= $table==='auth_logs' ? '№'.$id : 'Игра №'.(int)$record['game_number'] ?> · <?= $escape($display) ?></summary>
            <p>ID <?= $id ?></p>
            <?php if ($field): ?>
            <form class="et-db-action db-controls" method="post" action="/template/tmp_database.php">
                <?php foreach (['csrf'=>$_SESSION['csrf'],'action'=>'save','table'=>$table,'game'=>$game,'page'=>$page,'id'=>$id,'stamp'=>$record['stamp']] as $k=>$v): ?>
                    <input type="hidden" name="<?= $k ?>" value="<?= $escape($v) ?>">
                <?php endforeach; ?>
                <label><?= $table==='game_clock'?'Начало UTC':$hint ?>
                    <input name="value" required value="<?= $escape($table==='game_clock'?gmdate('Y-m-d H:i:s',$record[$field]):$record[$field]) ?>">
                </label>
                <?php if ($table==='game_clock'): ?>
                    <label>Конец UTC<input name="end" value="<?= $record['stopped_at']===null?'':gmdate('Y-m-d H:i:s',$record['stopped_at']) ?>"></label>
                    <p>Заполненный конец фиксирует завершение. Очистите его, чтобы возобновить отсчёт.</p>
                <?php endif; ?>
                <button type="submit">Сохранить</button>
            </form>
            <?php if ($table==='statistics'): ?>
                <details><summary>Удалить цикл</summary>
                    <?php $form('save','Подтвердить удаление',['table'=>$table,'game'=>$game,'page'=>$page,'id'=>$id,'stamp'=>$record['stamp'],'remove'=>'yes']); ?>
                </details>
            <?php endif; endif; ?>
        </details>
    <?php endforeach; ?>
    <div class="db-controls">
        <?php if ($page>1) $form('view','← Назад',['table'=>$table,'game'=>$game,'page'=>$page-1]); ?>
        <?php if ($page<$pages) $form('view','Далее →',['table'=>$table,'game'=>$game,'page'=>$page+1]); ?>
    </div>
</section>
