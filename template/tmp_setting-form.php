<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelSettings.php';
$current = etbCurrentSettings();
$settingValue = static fn(string $name, string $default = '') =>
    htmlspecialchars((string)($current[$name] ?? $default), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="et-intro">
    <h1>Настройки игры</h1>
    <p>Подключите игру Encounter и укажите чаты Telegram.</p>
</div>
<form id="settingForm" method="post" action="/script/setting-form.php">
    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?? '' require_once __DIR__ . '/../function/panelSettings.php';
$current = etbCurrentSettings();
$settingValue = static fn(string $name, string $default = '') =>
    htmlspecialchars((string)($current[$name] ?? $default), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>">
    <section class="et-section" aria-labelledby="section0">
        <h2 id="section0"><span><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-pin"/></svg></span>Игра</h2>
        <div class="et-fields et-game">
            <div class="et-field">
                <label for="urlGame">Ссылка на игру</label>
                <div class="et-control">
                    <input id="urlGame" aria-describedby="urlHint" name="serverGame" type="url" maxlength="2048" spellcheck="false" value="<?= $settingValue('engine_url', 'https://demo.en.cx/') ?>"  placeholder="https://demo.en.cx/" autocomplete="off" required>
                </div>
            </div>
            <div class="et-field">
                <label for="numberGame">Номер игры</label>
                <div class="et-control">
                    <input id="numberGame" name="nomberGame" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="16" value="<?= $settingValue('game_number') ?>"  placeholder="12345" autocomplete="off" required>
                </div>
            </div>
            <div class="et-field">
                <label for="nomberLevel">Стартовый уровень</label>
                <div class="et-control">
                    <input id="nomberLevel" name="nomberLevel" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="16" value="<?= $settingValue('initial_level', '0') ?>"  placeholder="0" autocomplete="off" required>
                </div>
            </div>
        </div>
        <p id="urlHint">Вставьте полную ссылку, чтобы заполнить номер игры автоматически.</p>
    </section>
    <section class="et-section" aria-labelledby="section1">
        <h2 id="section1"><span><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-user"/></svg></span>Аккаунт Encounter</h2>
        <div class="et-fields">
            <div class="et-field">
                <label for="login">Логин</label>
                <div class="et-control">
                    <input id="login" name="login" type="text" maxlength="20" value="<?= $settingValue('engine_login') ?>" placeholder="Логин Encounter" autocomplete="username" required>
                </div>
            </div>
            <div class="et-field">
                <label for="password">Пароль</label>
                <div class="et-control has-eye">
                    <input id="password" name="password" type="password" maxlength="20" value="" placeholder="<?= $current ? 'Сохранён' : 'Введите пароль' ?>" autocomplete="new-password" <?= $current ? '' : 'required' ?>>
                    <button type="button" class="et-reveal" aria-label="Показать пароль" aria-controls="password" aria-pressed="false"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-eye"/></svg><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-hide"/></svg></button>
                </div>
            </div>
            <div class="et-field">
                <label for="teamId">ID команды</label>
                <div class="et-control">
                    <input id="teamId" name="teamId" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="16" value="<?= $settingValue('team_id', '0') ?>"  placeholder="Например, 123456" autocomplete="off" required>
                </div>
            </div>
        </div>
    </section>
    <section class="et-section" aria-labelledby="section2">
        <h2 id="section2"><span><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-send"/></svg></span>Telegram</h2>
        <div class="et-fields">
            <div class="et-field">
                <label for="idСhat">ID полевого чата</label>
                <div class="et-control">
                    <input id="idСhat" name="idСhat" type="text" pattern="-?[0-9]+" maxlength="20" spellcheck="false" title="Целое число, например -1001234567890" value="<?= $settingValue('game_chat_id') ?>"  placeholder="−100…" autocomplete="off" required>
                </div>
            </div>
            <div class="et-field">
                <label for="idСhatCore">ID штабного чата</label>
                <div class="et-control">
                    <input id="idСhatCore" name="idСhatCore" type="text" pattern="-?[0-9]+" maxlength="20" spellcheck="false" title="Целое число, например -1001234567890" value="<?= $settingValue('staff_chat_id') ?>"  placeholder="−100…" autocomplete="off" required>
                </div>
            </div>
            <div class="et-field">
                <label for="keyBot">Ключ доступа</label>
                <div class="et-control has-eye">
                    <input id="keyBot" name="keyBot" type="password" value="" placeholder="Введите ключ бота" autocomplete="off" required>
                    <button type="button" class="et-reveal" aria-label="Показать ключ" aria-controls="keyBot" aria-pressed="false"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-eye"/></svg><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-hide"/></svg></button>
                </div>
            </div>
        </div>
    </section>
    <p>Пустой пароль сохраняет прежний пароль для того же логина и домена. При смене аккаунта создайте cookies заново.</p>
    <div class="et-actions">
        <span id="formMessage" role="status" aria-live="polite"></span>
        <button type="reset"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-reset"/></svg>Сбросить</button>
        <button type="submit" id="sendAjax"><svg aria-hidden="true" class="et-icon" viewBox="0 0 24 24"><use href="#et-save"/></svg><span>Сохранить настройки</span></button>
    </div>
</form>
