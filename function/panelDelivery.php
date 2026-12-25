<?php
declare(strict_types=1);

// Один экземпляр на цикл под блокировкой monitor. Сетевые вызовы выполняются вне транзакций.
final class EtbDelivery
{
    private array $state;
    private ?PDOStatement $receipt = null;
    private array $pending = [];

    public function __construct(private PDO $db, private int $revision)
    {
        $q = $db->prepare('SELECT d.* FROM delivery_state d JOIN settings s ON s.id=d.id WHERE s.revision=?');
        $q->execute([$revision]);
        $this->state = $q->fetch(PDO::FETCH_ASSOC) ?: throw new RuntimeException('Настройки изменились.');
        $q->closeCursor();
        // В схеме 8 в этом поле мог храниться только хеш заголовка.
        $raw = $this->state['pending_header'];
        if ($raw !== null) {
            $this->pending = str_starts_with($raw,'{') ? json_decode($raw,true,32,JSON_THROW_ON_ERROR) : ['header'=>$raw];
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

    public function needsTask(string $number): bool
    {
        return $this->state['level_number'] !== $number;
    }

    public function headerSent(string $key): bool
    {
        return ($this->pending['header'] ?? null) === $key;
    }

    public function confirmHeader(string $key): void
    {
        $this->pending = ['header'=>$key];
        $this->saveProgress();
    }

    public function sameSource(string $hash): bool
    {
        return $this->state['task_hash'] === $hash && !isset($this->pending['edit']);
    }

    // Не разбираем HTML на каждом опросе. После изменения исходника сравниваем
    // результат форматирования, включая URL фотографий и точки из ссылок.
    public static function taskParts(array $item): array
    {
        return [
            'html'=>hash('sha256',$item['html']),
            'images'=>hash('sha256',json_encode($item['images'],JSON_THROW_ON_ERROR)),
            'points'=>hash('sha256',json_encode($item['points'],JSON_THROW_ON_ERROR)),
        ];
    }

    public function changes(string $hash, array $parts): array
    {
        $old = json_decode($this->state['task_parts'] ?? '[]', true, 8, JSON_THROW_ON_ERROR);
        $changed = $old ? array_diff_assoc($parts,$old) : [];
        $edit = $this->pending['edit'] ?? null;
        if ($edit && $edit !== $parts) {
            // Пришла следующая правка во время дозагрузки. Сравниваем и с уже
            // показанной версией, чтобы заметить в том числе возврат к исходной.
            if ($this->partSent('editProgress',0)) $changed += array_diff_assoc($parts,$edit);
            unset($this->pending['edit'], $this->pending['editProgress']);
        }
        if ($changed) {
            $this->pending['edit'] = $parts;
            return array_intersect_key(['html'=>'текст','images'=>'фото','points'=>'координаты'],$changed);
        }
        // Первая сверка после миграции или техническое изменение разметки.
        $encoded = json_encode($parts,JSON_THROW_ON_ERROR);
        $this->save('task_hash=?,task_parts=?,pending_header=?',[$hash,$encoded,
            $this->pending ? json_encode($this->pending,JSON_THROW_ON_ERROR) : null]);
        $this->state['task_hash'] = $hash;
        $this->state['task_parts'] = $encoded;
        return [];
    }

    public function confirmTask(int $levelId, string $number, string $task, string $hash, array $parts, ?string $changes = null): void
    {
        $pending = $changes === null ? [] : $this->pending;
        unset($pending['edit'], $pending['editProgress']);
        $encoded = json_encode($parts,JSON_THROW_ON_ERROR);
        $this->db->beginTransaction();
        try {
            $this->save('level_id=?,level_number=?,task_hash=?,task_parts=?,pending_header=?'
                .($changes === null ? ',legacy_hint=0' : ''),
                [$levelId,$number,$hash,$encoded,$pending ? json_encode($pending,JSON_THROW_ON_ERROR) : null]);
            if ($changes === null) $this->db->exec("DELETE FROM delivery_receipts WHERE kind='hint'");
            $this->db->prepare('INSERT INTO task_log(engine_url,game_number,level_id,level_number,task,changes)
                SELECT engine_url,game_number,?,?,?,? FROM settings WHERE id=1')->execute([$levelId,$number,$task,$changes]);
            $this->db->commit();
        } finally {
            if ($this->db->inTransaction()) $this->db->rollBack();
        }
        if ($changes === null) $this->state['legacy_hint'] = 0;
        $this->state['level_id'] = $levelId;
        $this->state['level_number'] = $number;
        $this->state['task_hash'] = $hash;
        $this->state['task_parts'] = $encoded;
        $this->pending = $pending;
    }

    public function sent(string $kind, int $id): bool
    {
        if ($id <= $this->state['legacy_'.$kind]) return true;
        // Используем составной первичный ключ вместо чтения всех сообщений игры на каждом опросе.
        $this->receipt ??= $this->db->prepare('SELECT 1 FROM delivery_receipts WHERE kind=? AND item_id=?');
        $this->receipt->execute([$kind,$id]);
        $found = (bool)$this->receipt->fetchColumn();
        $this->receipt->closeCursor();
        return $found;
    }

    private function saveProgress(): void
    {
        $this->save('pending_header=?', [$this->pending ? json_encode($this->pending,JSON_THROW_ON_ERROR) : null]);
    }

    public function partSent(string $key, int $index): bool
    {
        return isset($this->pending[$key][$index]);
    }

    public function confirmPart(string $key, int $index): void
    {
        $this->pending[$key][$index] = true;
        $this->saveProgress();
    }

    public function retryAt(string $key): int
    {
        return $this->pending[$key]['retry_at'] ?? 0;
    }

    public function defer(string $key, int $until): void
    {
        $this->pending[$key]['retry_at'] = $until;
        $this->saveProgress();
    }

    public function failures(string $key, int $part): int
    {
        return $this->pending[$key]['failures'][$part] ?? 0;
    }

    public function failPart(string $key, int $part): int
    {
        $count = $this->failures($key, $part) + 1;
        $this->pending[$key]['failures'][$part] = $count;
        $this->saveProgress();
        return $count;
    }

    public function finishParts(string $key): void
    {
        if (!isset($this->pending[$key])) return;
        unset($this->pending[$key]);
        $this->saveProgress();
    }

    public function confirm(string $kind, int $id): void
    {
        $q = $this->db->prepare('INSERT INTO delivery_receipts(kind,item_id)
            SELECT ?,? FROM settings WHERE id=1 AND revision=?');
        $q->execute([$kind,$id,$this->revision]);
        if ($q->rowCount() !== 1) throw new RuntimeException('Настройки изменились.');
    }
}
