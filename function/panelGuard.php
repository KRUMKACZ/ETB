<?php
// Supervisor и автономные тесты не используют браузерную сессию.
if (PHP_SAPI !== 'cli') {
    require_once __DIR__ . '/panelSession.php';
    etbRequirePanel(defined('ETB_PANEL_INDEX'));
}
