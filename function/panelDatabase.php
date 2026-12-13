<?php
declare(strict_types=1);

final class EtbDatabase
{
    public readonly string $file;
    public readonly string $environment;
    private string $dir;

    public function __construct()
    {
        $config = __DIR__ . '/../config/db_config.php';
        $options = require (is_file($config) ? $config : __DIR__ . '/../config/db_config.example.php');
        $this->environment = $options['environment'];
        $this->dir = rtrim(str_replace('\\', '/', $options['directory']), '/');
        if (!preg_match(PHP_OS_FAMILY === 'Windows' ? '~^[a-z]:/~i' : '~^/~', $this->dir)
            || preg_match('~(?:^|/)\.\.?(?:/|$)|[?;#]~', $this->dir)) {
            throw new RuntimeException('Invalid data directory');
        }
        $this->file = $this->dir . '/database/entelebot.sqlite';
    }

    private function paths(bool $create): void
    {
        $root = strtolower(str_replace('\\', '/', dirname(__DIR__))) . '/';
        foreach ([$this->dir, dirname($this->file), $this->dir . '/backups'] as $path) {
            if ($create && !is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
                throw new RuntimeException('Cannot create storage directory');
            }
            $resolved = realpath($path);
            if (!$resolved || !is_dir($path) || is_link($path)
                || str_starts_with(strtolower(str_replace('\\', '/', $resolved)) . '/', $root)) {
                throw new RuntimeException('Use dedicated storage outside the site');
            }
        }
        if (is_link($this->file)) {
            throw new RuntimeException('Unexpected database link');
        }
    }

    public function connect(bool $create = false, int $timeoutMs = 5000): PDO
    {
        $this->paths($create);
        // PHP 8.5 помечает константы драйвера на базовом классе PDO устаревшими.
        $driver = class_exists(\Pdo\Sqlite::class) ? \Pdo\Sqlite::class : PDO::class;
        [$attribute, $readWrite, $createFlag] = $driver === PDO::class
            ? [PDO::SQLITE_ATTR_OPEN_FLAGS, PDO::SQLITE_OPEN_READWRITE, PDO::SQLITE_OPEN_CREATE]
            : [$driver::ATTR_OPEN_FLAGS, $driver::OPEN_READWRITE, $driver::OPEN_CREATE];
        $db = new PDO('sqlite:' . $this->file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
            $attribute => $readWrite | ($create ? $createFlag : 0),
        ]);
        $db->exec('PRAGMA busy_timeout=' . max(0, $timeoutMs));
        $db->exec('PRAGMA foreign_keys=ON; PRAGMA synchronous=FULL');
        return $db;
    }

    private static function integrity(PDO $db): void
    {
        if ($db->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN) !== ['ok']
            || $db->query('PRAGMA foreign_key_check')->fetch() !== false) {
            throw new RuntimeException('Integrity check failed');
        }
    }

    public function backup(): string
    {
        $this->paths(false);
        $file = $this->dir . '/backups/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.sqlite';
        $tmp = $file . '.part';
        try {
            $source = new SQLite3($this->file, SQLITE3_OPEN_READONLY);
            $target = new SQLite3($tmp);
            if (!$source->backup($target)) {
                throw new RuntimeException('Backup failed');
            }
            $target->close();
            $source->close();
            self::integrity(new PDO('sqlite:' . $tmp));
            if (!rename($tmp, $file)) {
                throw new RuntimeException('Cannot publish backup');
            }
            return $file;
        } finally {
            unset($source, $target);
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    private static function migrations(): array
    {
        $files = glob(__DIR__ . '/../database/migrations/*.sql');
        if (!$files) {
            throw new RuntimeException('Missing migrations');
        }
        $steps = [];
        foreach ($files as $file) {
            $version = count($steps) + 1;
            $sql = file_get_contents($file);
            if (!$sql || !str_starts_with(basename($file), sprintf('%03d_', $version))) {
                throw new RuntimeException('Invalid migration sequence');
            }
            $sql = str_replace("\r\n", "\n", $sql);
            $steps[$version] = [basename($file), hash('sha256', $sql), $sql];
        }
        return $steps;
    }

    private static function version(PDO $db, array $steps): int
    {
        $version = (int)$db->query('PRAGMA user_version')->fetchColumn();
        if (!$version && !$db->query('SELECT count(*) FROM sqlite_master')->fetchColumn()) {
            return 0;
        }
        $rows = $db->query('SELECT version,name,checksum FROM schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_NUM);
        if (!$version || count($rows) !== $version) {
            throw new RuntimeException('Invalid schema version');
        }
        foreach ($rows as $i => [$id, $name, $hash]) {
            if ((int)$id !== $i + 1 || !isset($steps[$id]) || [$name, $hash] !== array_slice($steps[$id], 0, 2)) {
                throw new RuntimeException('Migration mismatch');
            }
        }
        return $version;
    }

    public function check(): void
    {
        $db = $this->connect();
        self::integrity($db);
        $steps = self::migrations();
        if (self::version($db, $steps) !== count($steps)) {
            throw new RuntimeException('Migration required');
        }
        $db->query('SELECT game_number,initial_level,revision,reset_pending FROM settings LIMIT 0');
        $db->query('SELECT id,username,password_hash,session_key FROM admin LIMIT 0');
        $db->query('SELECT level_id,level_number,notified_event,pending_header FROM delivery_state LIMIT 0');
        $db->query('SELECT kind,item_id FROM delivery_receipts LIMIT 0');
        $db->query('SELECT game_number,task FROM task_log LIMIT 0');
        $db->query('SELECT ciphertext,cookie_count,verified_at FROM encounter_session LIMIT 0');
        $db->query('SELECT client,attempted_at FROM login_attempts LIMIT 0');
        $db->query('SELECT name,owner,expires_at FROM process_locks LIMIT 0');
        $db->query('SELECT import_key FROM auth_logs LIMIT 0');
        foreach (['settings','admin','auth_logs','games','game_sessions','levels','game_state',
                  'hints','events','telegram_updates','answers','telegram_outbox','statistics','monitoring_marks','statistics_imports','monitor_state','game_clock','monitor_pause'] as $table) {
            $db->query("SELECT 1 FROM $table LIMIT 0");
        }
    }

    public function migrate(bool $init): void
    {
        $steps = self::migrations();
        $this->paths($init);
        $lock = fopen(dirname($this->file) . '/migration.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Migration in progress');
        }
        try {
            $db = $this->connect($init);
            $version = self::version($db, $steps);
            if ($version === count($steps)) {
                $this->check();
                return;
            }
            if ($version && $init) {
                throw new RuntimeException('Use migrate for existing database');
            }
            if ($version) {
                $this->backup();
            }
            if ($db->query('PRAGMA journal_mode=DELETE')->fetchColumn() !== 'delete') {
                throw new RuntimeException('Journal unavailable');
            }
            $db->beginTransaction();
            if (!$version) {
                $db->exec('CREATE TABLE schema_migrations(version INTEGER PRIMARY KEY, name TEXT NOT NULL, checksum TEXT NOT NULL, applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
            }
            foreach ($steps as $id => [$name, $hash, $sql]) {
                if ($id > $version) {
                    $db->exec($sql);
                    if ($id === 7 && $version >= 5) {
                        require_once __DIR__ . '/panelLegacyState.php';
                        $copy = dirname($this->file) . '/legacy-state';
                        etbMigrateDelivery($db, is_dir($copy) ? $copy : __DIR__ . '/../files');
                    }
                    $db->prepare('INSERT INTO schema_migrations(version,name,checksum) VALUES(?,?,?)')->execute([$id,$name,$hash]);
                    $db->exec("PRAGMA user_version=$id");
                }
            }
            self::integrity($db);
            $db->commit();
        } finally {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            fclose($lock);
        }
    }
}
