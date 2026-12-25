<?php require_once __DIR__ . '/../function/panelGuard.php'; ?>
<section id="et-live" class="et-section et-db">
    <div class="db-heading"><h2>Игра <span data-field="game">—</span></h2><small data-field="source">Проверяем связь</small></div>
    <p role="status" data-field="status">Получаем последний ответ…</p>
    <div class="db-summary">
        <div>Уровень<strong data-field="level">—</strong></div>
        <div>Осталось секторов<strong data-field="sectors">—</strong></div>
        <div>Автопереход<strong data-field="timer">—</strong></div>
        <div>Ответ за<strong data-field="latency">—</strong></div>
    </div>
    <?php foreach (['title'=>'Задание','event'=>'Состояние игры','observed'=>'Последний ответ','start'=>'Начало','end'=>'Окончание'] as $name=>$label): ?>
        <div class="db-line"><span><?= $label ?></span><b data-field="<?= $name ?>">—</b></div>
    <?php endforeach; ?>
    <div class="db-controls"><button type="button" disabled id="et-toggle">Проверяем…</button></div>
    <p data-field="help"></p>
</section>
<script>
(() => {
    const root = document.getElementById('et-live');
    const toggle = root.querySelector('#et-toggle');
    const put = (key, val) => { root.querySelector('[data-field="'+key+'"]').textContent = val ?? '—'; };
    const date = t => t ? new Date(t*1000).toLocaleString('ru-RU') : '—';
    let game, local = false, mode, timer, errors = 0;
    async function refresh(command = 'read') {
        if (!root.isConnected) return;
        const started = performance.now();
        clearTimeout(timer);
        toggle.disabled = true;
        try {
            const response = await fetch('/script/monitor.php', {
                method:'POST', cache:'no-store',
                body:new URLSearchParams({game:game || '',mode:command,csrf:document.querySelector('.et-account input[name="csrf"]').value})
            });
            if (!response.ok) throw Error();
            const r = await response.json();
            errors = r.failed ? Math.min(4, errors + 1) : 0;
            if (r.error) { put('status',r.error); local=false; return; }
            if (game !== r.game || r.runner || r.paused) local=false;
            game = r.game;
            if (command === 'resume' && !r.runner && !r.paused) local=true;
            const data = r.data || {};
            const age = r.seen ? Math.max(0,r.now-r.seen) : null;
            const active = r.runner || local;
            put('game','№'+game);
            put('source',r.runner ? 'Фоновый процесс' : local ? 'Браузер' : 'Просмотр');
            put('status',r.paused ? 'Опрос на паузе' : !active ? 'Фоновый процесс не обнаружен' :
                age === null ? 'Ожидаем первый ответ' : age > 12 ? 'Данные устарели · '+age+' с без ответа' :
                'Последний ответ '+age+' с назад');
            put('level',data.level);
            put('title',data.title);
            put('sectors',data.remaining == null ? null : data.remaining+' / '+data.required);
            put('event',data.event);
            put('timer',data.timeout > 0 && age <= 12 && active && !r.paused ?
                Math.max(0,Math.ceil(data.timeout-age))+' с' : null);
            put('latency',data.latency == null ? null : data.latency+' мс');
            put('observed',r.seen ? date(r.seen)+(r.source==='runner'?' · Фон':' · Браузер') : null);
            put('start',date(r.clock?.started_at));
            put('end',date(r.clock?.stopped_at));
            mode = r.paused || !active ? 'resume' : 'pause';
            toggle.textContent = mode==='pause' ? 'Приостановить опрос' : r.runner ? 'Продолжить опрос' : 'Запустить в браузере';
            put('help',r.runner ? 'Пауза останавливает опрос этой игры для всех окон. Supervisor продолжает работать.' :
                'Для опроса в браузере оставьте этот раздел открытым.');
            toggle.disabled = false;
        } catch {
            errors = Math.min(4, errors + 1);
            put('status','Нет связи с панелью. Повторяем запрос…');
            put('timer',null);
        } finally {
            const delay = errors ? Math.min(15000, 1500 * 2 ** errors)
                : local && command === 'tick' ? Math.max(100, 1500 - (performance.now() - started)) : 1500;
            if (root.isConnected) timer = setTimeout(()=>refresh(local ? 'tick' : 'read'), delay);
        }
    }
    toggle.onclick = () => refresh(mode);
    refresh();
})();
</script>
