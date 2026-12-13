<?php
require_once __DIR__ . '/panelLegacyState.php';

function etbTables(): array
{
    return ['task_log'=>'Архив заданий', 'admin'=>'Пользователи', 'auth_logs'=>'Журнал входов'];
}

// Первая запись служит стабильным ключом игры даже при добавлении новых заданий.
function etbArchiveGames(PDO $db): array
{
    return $db->query('SELECT MIN(id) AS archive, game_number, engine_url
        FROM task_log GROUP BY engine_url,game_number ORDER BY MAX(id) DESC')
        ->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

function etbRecordList(PDO $db, string $table, int $archive, int $page): array
{
    [$columns,$source,$order] = match ($table) {
        'task_log' => ['level_number,task,delivered_at',
            'task_log WHERE (engine_url,game_number) = (SELECT engine_url,game_number FROM task_log WHERE id=?)','id ASC'],
        'admin' => ['username,last_login_at','admin','username COLLATE NOCASE,id'],
        'auth_logs' => ['created_at,result,username,ip,country,browser,os,transport','auth_logs','created_at DESC,id DESC'],
        default => throw new InvalidArgumentException(),
    };
    $params = $table === 'task_log' ? [$archive] : [];
    $count = $db->prepare("SELECT COUNT(*) FROM $source");
    $count->execute($params);
    $total = (int)$count->fetchColumn();
    $pages = max(1,(int)ceil($total/15));
    $page = max(1,min($page,$pages));
    $list = $db->prepare("SELECT $columns FROM $source ORDER BY $order LIMIT 15 OFFSET " . (($page-1)*15));
    $list->execute($params);
    return [$list->fetchAll(PDO::FETCH_ASSOC),$page,$pages,$total];
}
