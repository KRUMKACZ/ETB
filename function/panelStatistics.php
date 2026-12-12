<?php
require_once __DIR__ . '/panelDatabase.php';
require_once __DIR__ . '/statistics.php';

const ETB_LOG_DIR = __DIR__ . '/../files/logFiles';

function etbStatsDb(): ?PDO
{
    try {
        $store = new EtbDatabase();
        if (!@is_file($store->file)) return null;
        $db = $store->connect(false, 300);
        if ((int)$db->query('PRAGMA user_version')->fetchColumn() >= 3) return $db;
    } catch (Throwable $e) {
        error_log('ETB: SQLite недоступна для статистики.');
    }
    return null;
}

function etbRecordStat(string $game, ?float $seconds = null): void
{
    if ($seconds !== null && (!is_finite($seconds) || $seconds < 0)) return;
    if (!preg_match('/^[1-9][0-9]{0,17}$/D', $game)) return;
    $mark = $seconds === null;
    $time = date('Y-m-d H:i:s');
    $db = etbStatsDb();
    if ($db) {
        try {
            $stmt = $db->prepare($mark
                ? 'INSERT INTO monitoring_marks(game_number,local_time) VALUES(?,?)'
                : 'INSERT INTO statistics(game_number,execution_ms) VALUES(?,?)');
            $stmt->execute([$game, $mark ? $time : $seconds * 1000]);
            return;
        } catch (Throwable $e) {
            error_log('ETB: запись статистики в резервный файл.');
        }
    }
    $path = ETB_LOG_DIR . ($mark ? "/timeGameLog/timeGameLog_$game.txt" : "/gamesLog/logGames_$game.txt");
    if (@file_put_contents($path, ($mark ? $time : $seconds) . "\n", FILE_APPEND | LOCK_EX) === false) {
        error_log('ETB: резервная запись статистики недоступна.');
    }
}

function etbStatsFiles(string $root = ETB_LOG_DIR): array
{
    $files = [];
    foreach (['gamesLog/logGames_', 'timeGameLog/timeGameLog_'] as $prefix) {
        foreach (glob("$root/$prefix*.txt") ?: [] as $path) {
            if (!is_link($path) && is_file($path)
                && preg_match('/^(logGames|timeGameLog)_([1-9][0-9]{0,17})\.txt$/D', basename($path), $m)) {
                $files[$path] = [$m[2], $m[1] === 'timeGameLog'];
            }
        }
    }
    return $files;
}

// Одна транзакция на файл. Повторный запуск продолжает с проверенной границы.
function etbImportStatistics(PDO $db, string $root = ETB_LOG_DIR): array
{
    // Только точные копии пяти подтверждённых повреждённых журналов.
    $obsolete = [
        'logGames_31631.txt' => '8546b019aa80775bf4a450b361f82d874de412eab6dc075fcce32ab4a6ed1d51',
        'logGames_62612.txt' => '68ce67b9af272f61dae3c31210d5610a5284a518a3f50da7ec9bf37951b6624c',
        'logGames_63366.txt' => 'cc4c44e13dd2ede6736054dc6578eb58ef880c628ad4e70ab11fd442b4c6d5ca',
        'timeGameLog_77163.txt' => 'e2dac5360f9940f76025cabd01368e24af8565335d732c1ddd63882b2a17c831',
        'timeGameLog_78800.txt' => '99dc46a77fd3be24d24f3123e08e19a54c9b3d48e907642b123acec71b325cd9',
    ];
    $report = ['cycles'=>0, 'marks'=>0, 'rejected'=>0, 'conflicts'=>0];
    $lookup = $db->prepare('SELECT * FROM statistics_imports WHERE filename=?');
    $save = $db->prepare('INSERT OR REPLACE INTO statistics_imports VALUES(?,?,?,?,?,CURRENT_TIMESTAMP)');
    foreach (etbStatsFiles($root) as $path => [$game, $mark]) {
        $handle = fopen($path, 'rb');
        if (!$handle) throw new RuntimeException('Cannot open log');
        try {
            if (!flock($handle, LOCK_SH | LOCK_NB)) throw new RuntimeException('Log busy');
            $name = basename($path);
            if (isset($obsolete[$name]) && $root === ETB_LOG_DIR
                && (int)$db->query('PRAGMA user_version')->fetchColumn() === 4
                && hash_file('sha256', $path) === $obsolete[$name]) {
                if (!flock($handle, LOCK_EX | LOCK_NB)) throw new RuntimeException('Log busy');
                rewind($handle);
                $check = hash_init('sha256');
                hash_update_stream($check, $handle);
                if (is_link($path) || hash_final($check) !== $obsolete[$name] || !unlink($path)) {
                    throw new RuntimeException('Cannot retire old log');
                }
                continue;
            }
            $db->beginTransaction();
            $lookup->execute([$name]);
            $old = $lookup->fetch(PDO::FETCH_ASSOC);
            $lookup->closeCursor();
            $offset = (int)($old['bytes'] ?? 0);
            $hash = hash_init('sha256');
            if ($old && (hash_update_stream($hash, $handle, $offset) !== $offset ||
                hash_final(hash_copy($hash)) !== $old['checksum'])) {
                $report['conflicts']++;
                $db->rollBack();
                continue;
            }
            if ($old && fstat($handle)['size'] === $offset) {
                $report['rejected'] += $old['rejected'];
                $db->rollBack();
                continue;
            }
            $added = 0;
            $bad = (int)($old['rejected'] ?? 0);
            $batch = [];
            $sql = $mark ? 'INSERT INTO monitoring_marks(game_number,local_time) VALUES '
                         : 'INSERT INTO statistics(game_number,execution_ms,recorded_at) VALUES ';
            $tuple = $mark ? '(?,?)' : '(?,?,NULL)';
            $flush = static function () use ($db, &$batch, $sql, $tuple) {
                if (!$batch) return;
                $db->prepare($sql . implode(',', array_fill(0, intdiv(count($batch), 2), $tuple)))->execute($batch);
                $batch = [];
            };
            while (($raw = fgets($handle)) !== false) {
                hash_update($hash, $raw);
                $value = trim($raw);
                if ($value === '') continue;
                if ($mark) {
                    if (str_contains($value, "\0") || etbMonitoringDuration([$value, $value]) === null) {
                        ++$bad;
                        // Сохраняем разрыв пары, чтобы не завысить длительность.
                        $value = '';
                    }
                } elseif (!is_numeric($value) || $value < 0 || !is_finite((float)$value * 1000)) {
                    ++$bad;
                    continue;
                }
                $batch[] = $game;
                $batch[] = $mark ? $value : (float)$value * 1000;
                ++$added;
                if (count($batch) >= 600) $flush();
            }
            if (!feof($handle)) throw new RuntimeException('Incomplete read');
            $flush();
            $save->execute([$name, ftell($handle), hash_final($hash), ($old['accepted'] ?? 0) + $added, $bad]);
            $db->commit();
            $report[$mark ? 'marks' : 'cycles'] += $added;
            $report['rejected'] += $bad;
        } finally {
            if ($db->inTransaction()) $db->rollBack();
            fclose($handle);
        }
    }
    return $report;
}

function etbStatsSeconds(PDO $db, string $game): Generator
{
    $stmt = $db->prepare('SELECT execution_ms FROM statistics WHERE game_number=? ORDER BY id');
    $stmt->execute([$game]);
    while (($ms = $stmt->fetchColumn()) !== false) yield (float)$ms / 1000;
}

function etbStatsDuration(PDO $db, string $game): ?int
{
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() >= 4) {
        $clock = $db->prepare('SELECT started_at, stopped_at FROM game_clock WHERE game_number=?');
        $clock->execute([$game]);
        if ($row = $clock->fetch(PDO::FETCH_ASSOC)) {
            return $row['stopped_at'] === null ? null : $row['stopped_at'] - $row['started_at'];
        }
    }
    $stmt = $db->prepare('SELECT local_time FROM monitoring_marks WHERE game_number=? ORDER BY id');
    $stmt->execute([$game]);
    $times = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (etbMonitoringDuration($times) === null) return null;
    return etbMonitoringDuration([$times[0], end($times)]);
}
