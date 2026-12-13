<?php
declare(strict_types=1);

// Один экземпляр на цикл под monitor.lock. Сетевые вызовы выполняются вне транзакций.
final class EtbDelivery
{
    private array $state;
    private array $seen = [];

    public function __construct(private PDO $db, private int $revision)
    {
        $q = $db->prepare('SELECT d.* FROM delivery_state d JOIN settings s ON s.id=d.id WHERE s.revision=?');
        $q->execute([$revision]);
        $this->state = $q->fetch(PDO::FETCH_ASSOC) ?: throw new RuntimeException('Настройки изменились.');
        $q->closeCursor();
        foreach ($db->query('SELECT kind,item_id FROM delivery_receipts') as $row) {
            $this->seen[$row['kind']][$row['item_id']] = true;
        }
    }

    private function save(string $fields, array $params): void
    {
        $q = $this->db->prepare("UPDATE delivery_state SET $fields WHERE id=1
            AND EXISTS (SELECT 1 FROM settings WHERE id=1 AND revision=?)");
        $q->execute([...$params, $this->revision]);
        if ($q->rowCount() !== 1) throw new RuntimeException('Настройки изменились.');
    }

    public function event(): ?int
    {
        return $this->state['notified_event'];
    }

    public function notify(int $event): void
    {
        $this->save('notified_event=?', [$event]);
        $this->state['notified_event'] = $event;
    }

    public function needsTask(int $levelId, string $number): bool
    {
        if ($this->state['level_number'] !== $number) return true;
        if ($this->state['level_id'] === null) {
            // В старом файле и в настройках есть только номер.
            $this->save('level_id=?', [$levelId]);
            $this->state['level_id'] = $levelId;
        }
        return $this->state['level_id'] !== $levelId;
    }

    public function headerSent(string $key): bool
    {
        return $this->state['pending_header'] === $key;
    }

    public function confirmHeader(string $key): void
    {
        $this->save('pending_header=?', [$key]);
        $this->state['pending_header'] = $key;
    }

    public function confirmTask(int $levelId, string $number, string $task): void
    {
        $this->db->beginTransaction();
        try {
            $this->save('level_id=?,level_number=?,pending_header=NULL,legacy_hint=0', [$levelId,$number]);
            $this->db->exec("DELETE FROM delivery_receipts WHERE kind='hint'");
            $this->db->prepare('INSERT INTO task_log(engine_url,game_number,level_id,level_number,task)
                SELECT engine_url,game_number,?,?,? FROM settings WHERE id=1')->execute([$levelId,$number,$task]);
            $this->db->commit();
        } finally {
            if ($this->db->inTransaction()) $this->db->rollBack();
        }
        unset($this->seen['hint']);
        $this->state['legacy_hint'] = 0;
        $this->state['level_id'] = $levelId;
        $this->state['level_number'] = $number;
        $this->state['pending_header'] = null;
    }

    public function sent(string $kind, int $id): bool
    {
        return $id <= $this->state['legacy_'.$kind] || isset($this->seen[$kind][$id]);
    }

    public function confirm(string $kind, int $id): void
    {
        $q = $this->db->prepare('INSERT INTO delivery_receipts(kind,item_id)
            SELECT ?,? FROM settings WHERE id=1 AND revision=?');
        $q->execute([$kind,$id,$this->revision]);
        if ($q->rowCount() !== 1) throw new RuntimeException('Настройки изменились.');
        $this->seen[$kind][$id] = true;
    }
}
