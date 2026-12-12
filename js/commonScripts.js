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

    function show(link) {
        openMenu(false);
        if (link.getAttribute('aria-current') && !content.find('.et-retry').length) return;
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
        if (link.id === 'startGame') $.get('/function/timeGameLog.php');
        pending = $.ajax({url: link.href, dataType: 'html', cache: false})
            .done(html => content.html(html))
            .fail((xhr, status) => {
                if (xhr.status === 401) {
                    window.location.assign('/login.php');
                    return;
                }
                if (status === 'abort') return;
                content.text('Не удалось загрузить раздел. ');
                $('<button type="button" class="et-retry">Повторить</button>')
                    .on('click', () => show(link)).appendTo(content);
            });
    }
    links.forEach(link => link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        show(link);
    }));
    $(document).on('click', '#endGame', () => {
        $.get('/function/timeGameLog.php');
        show(document.querySelector('[data-home]'));
    });
})();
