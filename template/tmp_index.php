<?php
require_once __DIR__ . '/../function/panelGuard.php';
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#101519">
    <title>Настройки игры · EnTeleBot</title>
    <link rel="icon" href="/image/ico.png">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/statistic.css">
    <link rel="stylesheet" href="/libraries/chartistJs/chartist.css">
    <link rel="stylesheet" href="/css/remodal.css">
    <link rel="stylesheet" href="/css/common-style.css?v=405">
    <script src="/js/jquery-3.7.1.min.js"></script>
    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="/js/sweetalert.js"></script>
    <script src="/js/post_header.js"></script>
    <script defer src="/js/commonScripts.js?v=405"></script>
    <script defer src="/js/setting.form.js?v=405"></script>
</head>
<body class="et-panel">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
    <path id="et-menu" d="M3 6h18M3 12h18M3 18h18"/>
    <path id="et-close" d="M5 5l14 14M19 5 5 19"/>
    <path id="et-game" d="M3 7h6m4 0h8M3 17h12m4 0h2M13 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0M19 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0"/>
    <path id="et-monitor" d="M2 12h5l3-9 4 18 3-9h5"/>
    <path id="et-mirror" d="M13 4h7v7m0-7L10 14m0-9H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/>
    <path id="et-chart" d="M4 20V10m8 10V4m8 16v-6"/>
    <path id="et-calc" d="M6 3h12q2 0 2 2v14q0 2-2 2H6q-2 0-2-2V5q0-2 2-2M8 7h8M8 12h.2M12 12h.2M16 12h.2M8 16h.2M12 16h.2M16 16h.2"/>
    <path id="et-link" d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-2 2M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 1 0 7 7l2-2"/>
    <path id="et-cookie" d="M21 12a9 9 0 1 1-9-9 5 5 0 0 0 5 5 4 4 0 0 0 4 4ZM8 10h.3M12 15h.3M8 15h.3M18 3h.3M21 6h.3"/>
    <path id="et-logs" d="M5 4h14v16H5zM9 8h6M9 12h6M9 16h4"/>
    <path id="et-server" d="M3 4h18v6H3zM3 14h18v6H3zM7 7h.5M7 17h.5"/>
    <path id="et-logout" d="M9 4H4v16h5m-1-8h13m-5-5 5 5-5 5"/>
    <path id="et-user" d="M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21c0-8 16-8 16 0"/>
    <path id="et-send" d="M2 11 22 3l-5 18-6-5-3 3v-6l9-6-7 7 1 2"/>
    <path id="et-eye" d="M2 12Q12 -4 22 12 12 28 2 12ZM15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0"/>
    <path id="et-hide" d="M3 3l18 18M10 5q7-1 12 7l-3 4M6 7l-4 5q6 9 14 6"/>
    <path id="et-save" d="M4 12l5 5L20 6"/>
    <path id="et-reset" d="M4 4v6h6M4 10a8 8 0 1 1 1 7"/>
    <path id="et-arrow" d="M6 18 18 6M8 6h10v10"/>
    <path id="et-pin" d="M19 10c0 5-7 12-7 12s-7-7-7-12a7 7 0 1 1 14 0ZM14 10a2 2 0 1 1-4 0 2 2 0 1 1 4 0"/>
    <path id="et-book" d="M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14"/>
    <path id="et-key" d="M21 8a5 5 0 1 1-10 0 5 5 0 1 1 10 0Zm-9 4L3 21m2-2 3 3m0-6 2 2"/>
</defs></svg>
<div class="et-frame">
    <header class="et-brand">
        <a href="/" aria-label="EnTeleBot, главная"><svg viewBox="0 0 40 40" width="36" height="36" aria-hidden="true"><rect width="40" height="40" rx="11" fill="currentColor"/><path d="M7 18 33 8l-9 25-6-10 8-9-11 7z" fill="#102120"/></svg>EnTeleBot</a>
        <button id="navToggle" type="button" aria-expanded="false" aria-label="Меню" aria-controls="sections"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-menu"/></svg><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-close"/></svg></button>
    </header>
    <aside id="sections"><?php require __DIR__ . '/define/sidebar.php'; ?></aside>
    <main id="workspace">
        <div class="et-wrap">
            <section id="home"><?php require __DIR__ . '/tmp_setting-form.php'; ?></section>
            <section id="secondary" hidden>
                <h1 id="pageTitle" tabindex="-1"></h1>
                <div id="content-ajax"></div>
            </section>
        </div>
    </main>
    <footer id="copyright">
        <div class="et-wrap"><span>© 2016–<?= date('Y') ?> <a href="https://arena.en.cx/" target="_blank" rel="noopener noreferrer">ARENA.EN.CX <svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-arrow"/></svg></a></span>
        <a id="versions" href="/template/define/news.php"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-book"/></svg> История версий <b>v4.0.5</b></a></div>
    </footer>
</div>
</body>
</html>
