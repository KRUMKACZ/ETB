<?php
require_once __DIR__ . '/../function/panelGuard.php';
if (empty($ready)) return;
?>
<section class="et-section db-browser" data-table="<?= $escape($table) ?>">
    <nav class="db-tabs" aria-label="Разделы базы данных">
        <?php foreach (etbTables() as $key=>$name): ?>
            <?php if ($key === $table): ?>
                <span aria-current="page"><?= $name ?></span>
            <?php else: ?>
                <?php $form('view',$name,['table'=>$key]); ?>
            <?php endif ?>
        <?php endforeach ?>
    </nav>
    <?php if ($games): ?>
        <form class="et-db-action db-controls" method="post" action="/template/tmp_database.php">
            <input type="hidden" name="csrf" value="<?= $escape($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" value="view">
            <input type="hidden" name="table" value="task_log">
            <select name="archive" aria-label="Выберите игру">
                <?php foreach ($games as $key=>$item): ?>
                    <option value="<?= (int)$key ?>" <?= $key == $archive ? 'selected' : '' ?>>Игра №<?= (int)$item['game_number'] ?> · <?= $escape(parse_url($item['engine_url'],PHP_URL_HOST)) ?></option>
                <?php endforeach ?>
            </select>
            <button type="submit">Открыть игру</button>
        </form>
    <?php endif ?>
    <?php if (!$records): ?>
        <p class="db-empty"><?= $table === 'task_log' ? 'Пока нет сохранённых заданий. Они появятся после отправки в Telegram.' : 'Записей пока нет.' ?></p>
    <?php else: ?>
        <p class="db-meta">Записей · <?= $number($total) ?> &nbsp; / &nbsp; Время в UTC</p>
        <?php foreach ($records as $i=>$row): ?>
            <?php if ($table === 'task_log'): ?>
                <details class="db-record" <?= !$i ? 'open' : '' ?>>
                    <summary>Уровень <?= $escape($row['level_number']) ?><?php if ($row['changes']): ?> · Изменено (<?= $escape($row['changes']) ?>)<?php endif; ?> <time><?= $escape($row['delivered_at']) ?></time></summary>
                    <div class="db-task"><?= $escape(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i',"\n",$row['task'])),ENT_QUOTES | ENT_HTML5,'UTF-8')) ?></div>
                </details>
            <?php elseif ($table === 'admin'): ?>
                <div class="db-line">
                    <b><?= $escape($row['username']) ?></b>
                    <span><?= $row['last_login_at'] ? 'Последний вход · '.$escape($row['last_login_at']) : 'Ещё не входил' ?></span>
                </div>
            <?php else: ?>
                <details class="db-record">
                    <summary><b class="<?= $row['result'] == 200 ? 'db-ok' : 'db-failed' ?>"><?= $escape(ETB_LOGIN_RESULTS[$row['result']] ?? 'Вход отклонён') ?></b>
                        <?= $escape($row['username']) ?> <time><?= $escape($row['created_at']) ?></time>
                    </summary>
                    <?php foreach (['ip'=>'IP-адрес','country'=>'Страна','browser'=>'Браузер','os'=>'Система','transport'=>'Соединение'] as $field=>$label): ?>
                        <?php if ($row[$field]): ?><div class="db-line"><span><?= $label ?></span><b><?= $escape($row[$field]) ?></b></div><?php endif ?>
                    <?php endforeach ?>
                </details>
            <?php endif ?>
        <?php endforeach ?>
    <?php endif ?>
    <?php if ($pages > 1): $params = ['table'=>$table,'archive'=>$archive]; ?>
        <div class="db-controls db-pages">
            <?php if ($page > 1) $form('view','← Назад',$params+['page'=>$page-1]); ?>
            <span>Страница <?= $page ?> из <?= $pages ?></span>
            <?php if ($page < $pages) $form('view','Далее →',$params+['page'=>$page+1]); ?>
        </div>
    <?php endif ?>
</section>
