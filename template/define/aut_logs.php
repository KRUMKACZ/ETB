<?php
require_once __DIR__ . '/../../function/panelGuard.php';
require_once __DIR__ . '/../../function/panelAudit.php';
header('Cache-Control: no-store');
$labels = ['all' => 'Все попытки', 'ok' => 'Успешные', 'bad' => 'Неудачные'];
$filter = in_array($_GET['filter'] ?? '', ['ok', 'bad'], true) ? $_GET['filter'] : 'all';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
[$counts, $rows, $page, $pages, $unreadable, $source] = etbAuditPage(ETB_AUDIT_FILE, $filter, $page);
$esc = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="et-tool et-audit">
    <nav class="et-metrics" aria-label="Фильтр входов в панель">
        <?php foreach ($labels as $key => $label): ?>
            <a href="/template/define/aut_logs.php?filter=<?= $key ?>" <?= $filter === $key ? 'aria-current="page"' : '' ?>>
                <?= $label ?><strong><?= $counts[$key] ?></strong>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="et-section">
        <div class="et-session-top">
            <h2>Входы в панель · <?= $source ?></h2>
            <a href="/template/define/aut_logs.php?filter=<?= $filter ?>">Обновить</a>
        </div>
        <?php if (!$rows): ?>
            <p><?= $unreadable ? 'Не удалось прочитать журнал. Проверьте права доступа.' : 'Нет записей для отображения.' ?></p>
        <?php else: ?>
            <p>Сначала новые записи. Время указано по часам сервера.</p>
            <?php foreach ($rows as $entry):
                $success = $entry['result'] === 200;
                $ip = $entry['ip'] ?? '';
                $location = in_array($ip, ['127.0.0.1', '::1'], true) ? 'Локальный сервер' : ($entry['country'] ?? '');
                $date = str_replace('T', ' ', $entry['date']);
            ?>
                <article class="et-attempt">
                    <div>
                        <b class="<?= $success ? 'et-accepted' : 'et-denied' ?>"><?= ETB_LOGIN_RESULTS[$entry['result']] ?? ETB_LOGIN_RESULTS[0] ?></b>
                        <small><?= $esc($date) ?></small>
                    </div>
                    <div>
                        <b><?= $esc($ip ?: 'IP не записан') ?></b>
                        <small><?= $esc($location ?: ($entry['transport'] ?? 'Старая запись')) ?>
                            <?= $location && isset($entry['transport']) ? ' · ' . $esc($entry['transport']) : '' ?></small>
                    </div>
                    <div>
                        <b><?= $success ? $esc(($entry['user'] ?? '') ?: '—') : '—' ?></b>
                        <small><?= isset($entry['browser'], $entry['os']) ? $esc($entry['browser'] . ' · ' . $entry['os']) : 'Устройство неизвестно' ?></small>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if ($pages > 1): ?>
                <nav aria-label="Страницы журнала" class="et-audit-pages">
                    <?php if ($page > 1): ?><a href="/template/define/aut_logs.php?filter=<?= $filter ?>&amp;page=<?= $page - 1 ?>">← Новее</a><?php endif; ?>
                    <span><?= $page ?> из <?= $pages ?></span>
                    <?php if ($page < $pages): ?><a href="/template/define/aut_logs.php?filter=<?= $filter ?>&amp;page=<?= $page + 1 ?>">Старее →</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
