<?php
declare(strict_types=1);

require_once __DIR__ . '/panelDatabase.php';

final class EtbPanelSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?string $loaded = null;
    private string $original = '';

    public function __construct(private PDO $db) {}

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function validateId(string $id): bool
    {
        $query = $this->db->prepare('SELECT 1 FROM panel_sessions WHERE id_hash=? AND expires_at>?');
        $query->execute([hash('sha256', $id), time()]);
        return (bool)$query->fetchColumn();
    }

    public function read(string $id): string|false
    {
        $hash = hash('sha256', $id);
        $query = $this->db->prepare('SELECT payload FROM panel_sessions WHERE id_hash=? AND expires_at>?');
        $query->execute([$hash, time()]);
        $value = $query->fetchColumn();
        $this->loaded = $value === false ? null : $hash;
        return $this->original = (string)$value;
    }

    public function write(string $id, string $data): bool
    {
        $hash = hash('sha256', $id);
        $expires = time() + 7200;
        // Параллельный запрос после выхода не должен восстановить удалённую сессию.
        if ($this->loaded === $hash) {
            $stmt = $this->db->prepare('UPDATE panel_sessions SET payload=CAST(? AS BLOB), expires_at=?
                WHERE id_hash=? AND expires_at>? AND payload=CAST(? AS BLOB)');
            return $stmt->execute([$data, $expires, $hash, time(), $this->original]);
        }
        $stmt = $this->db->prepare('INSERT INTO panel_sessions(id_hash,payload,expires_at) VALUES(?,CAST(? AS BLOB),?)');
        return $stmt->execute([$hash, $data, $expires]);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $stmt = $this->db->prepare('UPDATE panel_sessions SET expires_at=? WHERE id_hash=? AND expires_at>?');
        return $stmt->execute([time() + 7200, hash('sha256', $id), time()]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM panel_sessions WHERE id_hash=?');
        return $stmt->execute([hash('sha256', $id)]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->db->prepare('DELETE FROM panel_sessions WHERE expires_at<=?');
        $stmt->execute([time()]);
        return $stmt->rowCount();
    }
}
