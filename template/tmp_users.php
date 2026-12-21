<?php
require_once __DIR__ . '/../function/panelGuard.php';
require_once __DIR__ . '/../function/panelAuth.php';
header('Cache-Control: no-store');
$escape = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !etbCheckToken()) {
    http_response_code(403);
    exit;
}
$notice = '';
$ok = false;
try {
    $db = (new EtbDatabase())->connect();
    if ($post) {
        try {
            etbEditUser($db, $_SESSION, $_POST);
            if ($_POST['action'] === 'edit' && (int)$_POST['id'] === $_SESSION['user_id']) {
                echo '<p data-login-required>Данные изменены. <a href="/login.php">Войдите заново</a>.</p>';
                return;
            }
            $notice = ['add'=>'Пользователь добавлен.', 'edit'=>'Данные обновлены.', 'delete'=>'Пользователь удалён.'][$_POST['action']];
            $ok = true;
        } catch (InvalidArgumentException $e) {
            $notice = $e->getMessage();
        }
    }
    $users = $db->query('SELECT id,username FROM admin ORDER BY username')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    http_response_code(503);
    exit('Не удалось выполнить операцию. Проверьте доступ к базе.');
}
$hidden = static function ($action, $id) use ($escape) { ?>
    <input type="hidden" name="csrf" value="<?= $escape($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="<?= $action ?>">
    <input type="hidden" name="id" value="<?= (int)$id ?>">
<?php };
?>
<div class="et-tool et-users">
    <p>Все пользователи имеют одинаковый доступ к панели. После изменения логина или пароля потребуется войти заново.</p>
    <?php if ($notice !== ''): ?><p role="status" class="<?= $ok ? 'is-good' : 'is-bad' ?>"><?= $escape($notice) ?></p><?php endif ?>
    <?php foreach (array_merge([['id'=>0,'username'=>'']], $users) as $user):
        $id = (int)$user['id'];
        $own = $id === $_SESSION['user_id'];
    ?>
    <section class="et-section">
        <h2><?= $id ? $escape($user['username']) : 'Добавить пользователя' ?><?php if ($own): ?><small>Вы</small><?php endif ?></h2>
        <form class="et-db-action" action="/template/tmp_users.php" method="post">
            <?php $hidden($id ? 'edit' : 'add', $id); ?>
            <div class="et-fields et-chats">
                <div class="et-control"><label for="user-<?= $id ?>">Логин</label>
                    <input id="user-<?= $id ?>" name="username" value="<?= $escape($user['username']) ?>" required maxlength="256" autocomplete="off" spellcheck="false">
                </div>
                <div class="et-control"><label for="secret-<?= $id ?>"><?= $id ? 'Новый пароль' : 'Пароль' ?></label>
                    <input id="secret-<?= $id ?>" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="4096"
                           placeholder="<?= $id ? 'Пусто — оставить прежний' : 'Минимум 12 символов' ?>" <?= $id ? '' : 'required' ?>>
                </div>
            </div>
            <div class="et-actions"><button type="submit"><?= $id ? 'Сохранить' : 'Добавить' ?></button></div>
        </form>
        <?php if ($id && !$own && count($users) > 1): ?>
            <form class="et-db-action et-remove-user" action="/template/tmp_users.php" method="post"
                  data-confirm="Удалить пользователя «<?= $escape($user['username']) ?>»?">
                <?php $hidden('delete',$id); ?>
                <button class="et-retry" type="submit">Удалить</button>
            </form>
        <?php endif ?>
    </section>
    <?php endforeach ?>
</div>
