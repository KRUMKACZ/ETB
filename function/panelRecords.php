<?php
// Ключи и имена столбцов задаются только здесь.
function etbTables(): array
{
    return [
        'statistics'=>['Циклы','id','execution_ms','Время, мс'],
        'monitoring_marks'=>['Архив отметок','id','local_time','Местное время'],
        'game_clock'=>['Время игр','game_number','started_at','Начало и конец, UTC'],
        'task_log'=>['Выданные задания','id',null,'Только просмотр'],
        'monitor_state'=>['Последние опросы','game_number',null,'Только просмотр'],
        'admin'=>['Пользователи','id',null,'Только просмотр'],
        'auth_logs'=>['Журнал входов','id',null,'Результат'],
    ];
}

function etbRecordList(PDO $db, string $table, int $game, int $page): array
{
    [, $key, $field] = etbTables()[$table] ?? throw new InvalidArgumentException();
    $cols = match ($table) {
        'auth_logs'=>'id,created_at,result,username,ip,browser,os,transport',
        'admin'=>'id,username,last_login_at',
        'monitor_state'=>'game_number,observed_at,source,payload',
        'task_log'=>'id,game_number,level_number,engine_url,delivered_at,task',
        default=>'*',
    };
    $where = $game && !in_array($table,['admin','auth_logs'],true) ? ' WHERE game_number=' . $game : '';
    $total = (int)$db->query("SELECT count(*) FROM $table$where")->fetchColumn();
    $pages = max(1,(int)ceil($total/15));
    $page = max(1,min($page,$pages));
    $rows = $db->query("SELECT $cols FROM $table$where ORDER BY $key DESC LIMIT 15 OFFSET " . (($page-1)*15))
        ->fetchAll(PDO::FETCH_ASSOC);
    if ($field) {
        foreach ($rows as &$record) {
            $record['stamp'] = hash('sha256',serialize($record));
        }
    }
    return [$rows,$page,$pages,$total];
}

function etbRecordDate(string $value): int
{
    $time = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$value,new DateTimeZone('UTC'));
    if (!$time || $time->format('Y-m-d H:i:s') !== $value) throw new InvalidArgumentException();
    return $time->getTimestamp();
}

function etbChangeRecord(EtbDatabase $store, PDO $db, array $post): void
{
    $table = $post['table'] ?? '';
    [, $key, $field] = etbTables()[$table] ?? throw new InvalidArgumentException();
    $id = filter_var($post['id'] ?? '', FILTER_VALIDATE_INT);
    $delete = ($post['remove'] ?? '') === 'yes';
    if (!$field || !$id || $id < 1 || ($delete && $table !== 'statistics')) throw new InvalidArgumentException();
    $value = trim($post['value'] ?? '');
    $set = "$field=?";
    $params = [$value];
    if (!$delete) {
        if ($table === 'statistics') {
            if (!is_numeric($value) || !is_finite((float)$value) || $value < 0 || $value > 86400000) {
                throw new InvalidArgumentException();
            }
        } elseif ($table === 'game_clock') {
            $start = etbRecordDate($value);
            $end = trim($post['end'] ?? '');
            $end = $end === '' ? null : etbRecordDate($end);
            if ($end !== null && $end < $start) throw new InvalidArgumentException();
            $set = 'started_at=?,stopped_at=?,finished=?';
            $params = [$start,$end,(int)($end !== null)];
        } else {
            etbRecordDate($value);
        }
    }
    $db->beginTransaction();
    try {
        $q = $db->prepare("SELECT * FROM $table WHERE $key=?");
        $q->execute([$id]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        $q->closeCursor();
        if (!$row || hash('sha256',serialize($row)) !== ($post['stamp'] ?? '')) {
            throw new InvalidArgumentException();
        }
        $store->backup();
        if ($delete) {
            $db->prepare("DELETE FROM $table WHERE $key=?")->execute([$id]);
        } else {
            $db->prepare("UPDATE $table SET $set WHERE $key=?")->execute([...$params,$id]);
        }
        $db->commit();
    } finally {
        if ($db->inTransaction()) $db->rollBack();
    }
}

function etbDatabaseOverview(PDO $db): array
{
    $now = time();
    $state = $db->query('SELECT s.game_number,s.engine_url,s.code_mode,s.reset_pending,s.initial_level,
        d.level_number,d.pending_header,c.verified_at,c.cookie_count,m.observed_at,
        (p.game_number IS NOT NULL) AS paused
        FROM settings s JOIN delivery_state d ON s.id=d.id LEFT JOIN encounter_session c ON c.id=s.id
        LEFT JOIN monitor_state m ON m.game_number=s.game_number
        LEFT JOIN monitor_pause p ON p.game_number=s.game_number')->fetch(PDO::FETCH_ASSOC);
    $counts = $db->query('SELECT (SELECT count(*) FROM task_log) AS tasks,
        (SELECT count(*) FROM admin) AS users, (SELECT count(*) FROM statistics) AS cycles,
        (SELECT count(*) FROM game_clock) AS games')->fetch(PDO::FETCH_ASSOC);
    $locks = $db->prepare('SELECT name,expires_at FROM process_locks WHERE expires_at>?');
    $locks->execute([$now]);
    $running = $locks->fetchAll(PDO::FETCH_KEY_PAIR);
    $q = $db->prepare('SELECT count(*),count(DISTINCT client) FROM login_attempts WHERE attempted_at>?');
    $q->execute([$now-300]);
    [$attempts,$addresses] = $q->fetch(PDO::FETCH_NUM);
    $mode = ['off'=>'Выключена','bonus'=>'Бонусное поле','on'=>'Основное поле'];
    $info = [
        'Сервер игры'=>$state['engine_url'] ?: 'Не задан',
        'Отправка кодов'=>$mode[$state['code_mode']],
        'Сессия Encounter'=>$state['verified_at'] ? 'Сохранена · '.gmdate('d.m.Y H:i:s',$state['verified_at']).' UTC' : 'Создайте cookies',
        'Последний опрос'=>$state['observed_at'] ? gmdate('d.m.Y H:i:s',$state['observed_at']).' UTC' : 'Нет данных',
        'Мониторинг'=>$state['paused'] ? 'Пауза' : (isset($running['monitor']) ? 'Выполняется запрос' : 'Нет активного запроса'),
        'Фоновый процесс'=>isset($running['runner']) ? 'Активен' : 'Не обнаружен',
        'Обновление cookies'=>isset($running['cookies']) ? 'Выполняется' : 'Нет активного запроса',
        'Попытки входа за 5 минут'=>$attempts.' · IP-адресов '.$addresses,
        'Пользователи панели'=>$counts['users'],
        'Игры с отметками времени'=>$counts['games'],
    ];
    return [$state,$counts,$info];
}

function etbObsoleteFiles(bool $sessionSaved, bool $remove = false, string $root = __DIR__."/../files/"): int
{
    $names = ['monitor.lock','runner.lock','cookies.txt.lock','level.txt','messageId.txt','hints.txt',
        'pendingHeader.txt','statusGameEvent.txt','config.txt'];
    if ($sessionSaved) $names[] = 'cookies.txt';
    foreach (glob($root.'login-*.txt') ?: [] as $path) {
        if (preg_match('/^login-[0-9a-f]{64}\.txt$/D',basename($path))) $names[] = basename($path);
    }
    $count = 0;
    foreach ($names as $name) {
        $path = $root.$name;
        if (is_link($path) || !is_file($path)) continue;
        if ($remove) {
            $handle = @fopen($path, 'rb');
            if (!$handle) continue;
            $free = flock($handle, LOCK_EX | LOCK_NB);
            fclose($handle);
            if (!$free || !@unlink($path)) continue;
        }
        ++$count;
    }
    return $count;
}
