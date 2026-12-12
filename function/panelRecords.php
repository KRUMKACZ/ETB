<?php
// Ключи и имена столбцов задаются только здесь.
function etbTables(): array
{
    return [
        'statistics'=>['Циклы','id','execution_ms','Время, мс'],
        'monitoring_marks'=>['Архив отметок','id','local_time','Местное время'],
        'game_clock'=>['Время игр','game_number','started_at','Начало и конец, UTC'],
        'auth_logs'=>['Журнал входов','id',null,'Результат'],
    ];
}

function etbRecordList(PDO $db, string $table, int $game, int $page): array
{
    [, $key] = etbTables()[$table] ?? throw new InvalidArgumentException();
    $cols = $table === 'auth_logs' ? 'id,created_at,result,username,ip' : '*';
    $where = $game && $table !== 'auth_logs' ? ' WHERE game_number=' . $game : '';
    $pages = max(1,(int)ceil($db->query("SELECT count(*) FROM $table$where")->fetchColumn()/15));
    $page = max(1,min($page,$pages));
    $rows = $db->query("SELECT $cols FROM $table$where ORDER BY $key DESC LIMIT 15 OFFSET " . (($page-1)*15))
        ->fetchAll(PDO::FETCH_ASSOC);
    if ($table !== 'auth_logs') {
        foreach ($rows as &$record) {
            $record['stamp'] = hash('sha256',serialize($record));
        }
    }
    return [$rows,$page,$pages];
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
