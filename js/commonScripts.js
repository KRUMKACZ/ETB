(() => {
    const menu = document.getElementById('navToggle');
    const sections = document.getElementById('sections');
    const home = document.getElementById('home');
    const secondary = document.getElementById('secondary');
    const title = document.getElementById('pageTitle');
    const content = $('#content-ajax');
    const links = document.querySelectorAll('#nav a:not([target]), #versions');
    let pending;
    function openMenu(open) {
        menu.setAttribute('aria-expanded', String(open));
        sections.classList.toggle('is-open', open);
    }
    menu.addEventListener('click', () => openMenu(menu.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && sections.classList.contains('is-open')) {
            openMenu(false);
            menu.focus();
        }
    });
    document.addEventListener('click', event => {
        if (!menu.contains(event.target) && !sections.contains(event.target)) openMenu(false);
    });

    content.on('submit', '.et-db-action', function (event) {
        event.preventDefault();
        const data = $(this).serialize();
        // Поле name="action" перекрывает DOM-свойство form.action.
        const url = this.getAttribute('action');
        const view = this.elements.namedItem('action').value === 'view';
        content.text(view ? 'Загрузка…' : 'Выполняем операцию SQLite…');
        pending = $.ajax({url, method: 'POST', data, dataType: 'html'})
            .done(html => {
                content.html(html);
                if (view) content.find('.et-db section').eq(1)[0]?.scrollIntoView({block: 'start'});
                else window.scrollTo(0, 0);
            })
            .fail((xhr, status) => {
                if (status === 'abort') return;
                if ([401, 403].includes(xhr.status)) window.location.assign('/login.php');
                else content.text('Ответ не получен. Откройте раздел заново для проверки.');
            });
    });

    function show(link, retry = false, url = link.href) {
        openMenu(false);
        if (!retry && link.getAttribute('aria-current') && !content.find('.et-retry').length) return;
        pending?.abort();
        links.forEach(item => item.removeAttribute('aria-current'));
        link.setAttribute('aria-current', 'page');
        const isHome = link.hasAttribute('data-home');
        const label = link.id === 'versions' ? 'История версий' : link.textContent.trim();
        document.title = label + ' · EnTeleBot';
        home.hidden = !isHome;
        secondary.hidden = isHome;
        content.empty();
        window.scrollTo(0, 0);
        if (isHome) return;
        home.querySelectorAll('[aria-pressed="true"]').forEach(button => button.click());
        title.textContent = label;
        title.focus({preventScroll: true});
        content.text('Загрузка…');
        if (link.id === 'startGame') $.post('/function/timeGameLog.php', {csrf: document.querySelector('.et-account input[name="csrf"]').value});
        const options = {url, dataType: 'html', cache: false};
        if (link.pathname === '/script/createCook.php') {
            options.method = 'POST';
            options.data = {csrf: document.querySelector('.et-account input[name="csrf"]').value};
            content.text('Проверяем вход в Encounter и запись cookies…');
        }
        pending = $.ajax(options)
            .done(html => content.html(html))
            .fail((xhr, status) => {
                if (xhr.status === 401 || xhr.status === 403) {
                    window.location.assign('/login.php');
                    return;
                }
                if (status === 'abort') return;
                content.text('Не удалось загрузить раздел. ');
                $('<button type="button" class="et-retry">Повторить</button>')
                    .on('click', () => show(link)).appendTo(content);
            });
    }
    content.on('click', '.et-audit a', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        show(document.querySelector('#nav a[href="/template/define/aut_logs.php"]'), true, this.href);
    });
    content.on('submit', '.et-cookie-action', event => {
        event.preventDefault();
        show(document.querySelector('#nav a[href="/script/createCook.php"]'), true);
    });
    links.forEach(link => link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        show(link);
    }));
    $(document).on('click', '#endGame', () => {
        $.post('/function/timeGameLog.php', {csrf: document.querySelector('.et-account input[name="csrf"]').value});
        show(document.querySelector('[data-home]'));
    });
})();
