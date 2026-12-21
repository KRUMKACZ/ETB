<?php
// Одноразовый перенос старых журналов и настроек. Сайт и runner этот модуль не загружают.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../function/panelAudit.php';
require_once __DIR__ . '/../function/panelStatistics.php';
require_once __DIR__ . '/../function/panelSettings.php';

const ETB_AUDIT_FILE = __DIR__ . '/../files/logFiles/auth_log.txt';

function etbReadLogin(string $line): ?array
{
    // Старые строки могут содержать пароль. Не возвращаем исходную строку даже при ошибке разбора.
    if (preg_match('/^(true|false)\s*\|\s*Date(?: and Time)?:\s*([0-9.\/: -]+)\|\s*Login:\s*([^|\r\n]*)/i', $line, $m)) {
        $ok = strtolower($m[1]) === 'true';
        return ['date' => trim($m[2]), 'result' => $ok ? 200 : 0, 'user' => $ok ? trim($m[3]) : ''];
    }
    $entry = json_decode($line, true);
    if (!is_int($entry['result'] ?? null) || !isset(ETB_LOGIN_RESULTS[$entry['result']])
        || !is_string($entry['date'] ?? null)) {
        return null;
    }
    return array_filter($entry, static fn($v) => is_string($v) || is_int($v));
}

function etbImportAudit(PDO $db, string $file = ETB_AUDIT_FILE): array
{
    $stats = ['added' => 0, 'duplicate' => 0, 'invalid' => 0];
    if (!file_exists($file)) return $stats;
    $handle = fopen($file, 'rb');
    if (!$handle) throw new RuntimeException('Cannot open audit file');
    try {
        if (!flock($handle, LOCK_SH | LOCK_NB)) throw new RuntimeException('Audit file busy');
        $db->beginTransaction();
        $seen = [];
        while (($line = fgets($handle)) !== false) {
            if (trim($line) === '' || ($file === ETB_AUDIT_FILE && preg_match('/^(true|false)\s*\|/i', $line))) continue;
            $entry = etbReadLogin($line);
            if (!$entry || str_contains($entry['date'], "\0") || !etbAuditTime($entry['date'])) {
                ++$stats['invalid'];
                continue;
            }
            ++$stats[etbAuditInsert($db, $entry, $seen) ? 'added' : 'duplicate'];
        }
        if (!feof($handle)) throw new RuntimeException('Cannot read audit file');
        $db->commit();
        return $stats;
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        fclose($handle);
    }
}

// Удаляется только штатный файл. При любой ошибке сверки оставляем его на месте.
function etbCleanAudit(EtbDatabase $store): bool
{
    $file = ETB_AUDIT_FILE;
    if (!is_file($file) || is_link($file)) return false;
    $before = hash_file('sha256', $file);
    $db = $store->connect();
    $stats = etbImportAudit($db);
    if ($stats['invalid'] || !$before) return false;
    $backup = $store->backup();
    $copy = new PDO('sqlite:' . $backup);
    $copy->exec('PRAGMA query_only=ON');
    $handle = fopen($file, 'rb');
    if (!$handle) return false;
    try {
        if (!flock($handle, LOCK_EX | LOCK_NB)) return false;
        $hash = hash_init('sha256');
        $seen = [];
        $verified = 0;
        while (($line = fgets($handle)) !== false) {
            hash_update($hash, $line);
            if (trim($line) === '' || ($file === ETB_AUDIT_FILE && preg_match('/^(true|false)\s*\|/i', $line))) continue;
            $entry = etbReadLogin($line);
            if (!$entry || etbAuditInsert($copy, $entry, $seen, true) !== 1) return false;
            ++$verified;
        }
        if (!feof($handle) || $verified !== $stats['added'] + $stats['duplicate']
            || hash_final($hash) !== $before || is_link($file)) return false;
        return unlink($file);
    } finally {
        fclose($handle);
    }
}

const ETB_LOG_DIR = __DIR__ . '/../files/logFiles';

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
                && (int)$db->query('PRAGMA user_version')->fetchColumn() >= 4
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

function etbImportSettings(EtbDatabase $store): void
{
    $path = dirname($store->file) . '/legacy-data.txt';
    if (is_link($path) || !is_file($path) || filesize($path) > 32768) throw new InvalidArgumentException();
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if (!$lines || count($lines) !== 9) throw new InvalidArgumentException();
    etbSaveSettings($store, [
        'login'=>$lines[0], 'password'=>$lines[1], 'serverGame'=>$lines[3],
        'idСhat'=>$lines[4], 'idСhatCore'=>$lines[5], 'nomberGame'=>$lines[7],
        'teamId'=>$lines[8], 'nomberLevel'=>'0',
    ], true);
}
