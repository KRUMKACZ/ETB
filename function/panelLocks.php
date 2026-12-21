<?php
declare(strict_types=1);

// Короткая атомарная запись. Ни один HTTP-запрос не удерживает транзакцию SQLite.
final class EtbLease
{
    private int $refreshAt = 0;
    private static array $active = [];

    private function __construct(private PDO $db, private string $name, private string $owner, private int $ttl) {}

    public static function acquire(PDO $db, string $name): ?self
    {
        $now = time();
        $ttl = $name === 'cookies' ? 240 : 45;
        $owner = bin2hex(random_bytes(16));
        $q = $db->prepare('INSERT INTO process_locks(name,owner,expires_at) VALUES(?,?,?)
            ON CONFLICT(name) DO UPDATE SET owner=excluded.owner,expires_at=excluded.expires_at
            WHERE process_locks.expires_at<=CAST(? AS INTEGER)');
        $q->execute([$name,$owner,$now+$ttl,$now]);
        if (!$q->rowCount()) return null;
        $lease = new self($db,$name,$owner,$ttl);
        $lease->refreshAt = $now + 10;
        self::$active[$name] = $lease;
        return $lease;
    }

    public static function heartbeat(): void
    {
        $now = time();
        foreach (self::$active as $lease) {
            if ($lease->refreshAt > $now) continue;
            $q = $lease->db->prepare('UPDATE process_locks SET expires_at=? WHERE name=? AND owner=? AND expires_at>?');
            $q->execute([$now+$lease->ttl,$lease->name,$lease->owner,$now]);
            if (!$q->rowCount()) throw new RuntimeException('Блокировка процесса истекла.');
            $lease->refreshAt = $now + 10;
        }
    }

    public function release(): void
    {
        if ((self::$active[$this->name] ?? null) === $this) unset(self::$active[$this->name]);
        try {
            $this->db->prepare('DELETE FROM process_locks WHERE name=? AND owner=?')->execute([$this->name,$this->owner]);
        } catch (Throwable) {
            error_log('ETB: блокировка будет снята по таймауту.');
        }
    }
}
