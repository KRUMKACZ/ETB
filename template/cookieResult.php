<?php
require_once __DIR__ . '/../function/panelGuard.php';
$escape = static fn($value) => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$ok = isset($report) && $report['step'] === 5;
?>
<section class="et-section et-tool et-session" aria-live="polite">
    <?php if (isset($report)): ?>
        <div class="et-session-top">
            <h2 class="<?= $ok ? 'is-good' : 'is-bad' ?>"><?= $ok ? 'Сессия создана' : 'Сессия не обновлена' ?></h2>
            <strong><?= $escape($report['host']) ?></strong>
        </div>
        <p><?= $ok ? 'Encounter подтвердил вход с сохранёнными cookies. Бот может использовать новую сессию.'
            : $escape($report['error']) . ' Сохранённая сессия не заменена.' ?></p>
        <ol>
            <?php foreach (['Запрос входа', 'Получение cookies', 'Загрузка в новый клиент cURL',
                'Проверка входа без пароля', 'Шифрование и проверка записи в SQLite'] as $i => $label):
                $done = $i < $report['step'];
                $failed = $i === $report['step']; ?>
                <li><span><?= $label ?></span>
                    <b class="<?= $done ? 'is-good' : ($failed ? 'is-bad' : '') ?>">
                        <?= $done ? ($i === 1 ? 'Получено · ' . (int) $report['count'] : 'Готово') : ($failed ? 'Ошибка' : 'Пропущено') ?>
                    </b>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php if ($report['http']): ?>
            <div class="et-http">Ответы HTTP <code><?= implode(' → ', array_map('intval', $report['http'])) ?></code></div>
        <?php endif; ?>
    <?php else: ?>
        <h2>Авторизация в Encounter</h2>
        <p>Для создания сессии будут использованы сохранённые настройки игры.</p>
    <?php endif; ?>
    <?php if (!$ok): ?>
        <form action="/script/createCook.php" method="post" class="et-cookie-action">
            <input type="hidden" name="csrf" value="<?= $escape($_SESSION['csrf'] ?? '') ?>">
            <button type="submit" class="send_buttom"><?= isset($report) ? 'Повторить' : 'Создать cookies' ?></button>
        </form>
    <?php endif; ?>
</section>

<?php if (!empty($preview)): ?>
    <?php require __DIR__ . '/cookiePreview.php'; ?>
<?php elseif (isset($report) && !$ok): ?>
    <p>Сервер не вернул страницу для предпросмотра.</p>
<?php endif; ?>
