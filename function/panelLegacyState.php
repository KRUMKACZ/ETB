<?php
// Вызывается только внутри транзакции перехода на схему 7.
function etbMigrateDelivery(PDO $db, string $directory): void
{
    $settings = $db->query('SELECT revision,reset_pending FROM settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    if (!$settings['revision']) return;
    $read = static function (string $file) use ($directory): string {
        $path = $directory.'/'.$file;
        if (!is_file($path)) return '';
        if (is_link($path) || filesize($path) > 1024 || ($value = file_get_contents($path)) === false) {
            throw new RuntimeException('Не удалось прочитать '.$file);
        }
        return trim($value);
    };
    $mode = $read('config.txt');
    if (in_array($mode, ['on','bonus','off'], true)) {
        $db->prepare('UPDATE settings SET code_mode=? WHERE id=1')->execute([$mode]);
    }
    if ($settings['reset_pending']) return;
    $level = $read('level.txt');
    $hint = $read('hints.txt');
    $message = $read('messageId.txt');
    $header = $read('pendingHeader.txt');
    $event = $read('statusGameEvent.txt');
    $number = static fn($value) => preg_match('/^[0-9]{1,18}$/D', $value) === 1;
    $db->prepare('UPDATE delivery_state SET level_number=COALESCE(?,level_number),legacy_hint=?,
        legacy_message=?,pending_header=?,notified_event=? WHERE id=1')->execute([
        $level !== '' && !preg_match('/[\x00\r\n]/', $level) ? $level : null,
        $level !== '' && $number($hint) ? $hint : 0, $number($message) ? $message : 0,
        preg_match('/^[a-f0-9]{64}$/D', $header) ? $header : null, $number($event) ? $event : null,
    ]);
}
