(() => {
    const form = document.getElementById('settingForm');
    const url = form.elements.serverGame;
    const number = form.elements.nomberGame;
    const submit = document.getElementById('sendAjax');
    const message = document.getElementById('formMessage');

    function notify(text, error = false) {
        message.textContent = text;
        message.classList.toggle('is-error', error);
    }

    function parseGame() {
        url.setCustomValidity('');
        if (!url.value) return;
        try {
            const link = new URL(url.value);
            if (link.protocol !== 'https:' || link.username || link.password) throw new Error();
            const match = link.pathname.match(/\/play\/(\d+)\/?$/i);
            const id = match?.[1] || [...link.searchParams].find(([key]) =>
                /^(gid|gameid|id|game_id)$/i.test(key))?.[1];
            if (id && /^\d+$/.test(id)) {
                number.value = id;
                url.value = link.origin + '/';
            } else if (link.pathname !== '/' || link.search) {
                url.setCustomValidity('Не удалось определить номер игры. Введите адрес сервера и номер отдельно.');
            } else {
                url.value = link.origin + '/';
            }
        } catch {
            url.setCustomValidity('Укажите полный адрес игры, начиная с https://');
        }
    }

    url.addEventListener('change', parseGame);
    form.addEventListener('input', () => {
        url.setCustomValidity('');
        notify('');
    });
    function reveal(button, visible) {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', (visible ? 'Скрыть ' : 'Показать ') +
            (input.name === 'password' ? 'пароль' : 'ключ'));
    }
    const buttons = form.querySelectorAll('.et-reveal');
    buttons.forEach(button => button.addEventListener('click', () =>
        reveal(button, button.getAttribute('aria-pressed') !== 'true')));
    form.addEventListener('reset', () => {
        buttons.forEach(button => reveal(button, false));
        url.setCustomValidity('');
        notify('');
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        parseGame();
        if (!form.reportValidity()) return;
        const data = new FormData(form);
        buttons.forEach(button => reveal(button, false));
        const controls = [...form.elements];
        controls.forEach(item => item.disabled = true);
        notify('Сохраняем…');
        try {
            const response = await fetch(form.action, { method: 'POST', body: data });
            if (response.status === 401 || response.status === 403) {
                window.location.assign('/login.php');
                return;
            }
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (result.msg === 'SUCCESS') {
                form.elements.password.value = form.elements.keyBot.value = '';
                form.elements.password.required = false;
                form.elements.password.placeholder = 'Сохранён';
                notify('Настройки сохранены');
            } else if (result.msg === 'INVALID') {
                notify('Проверьте поля. Для нового логина или домена введите пароль.', true);
            } else if (result.msg === 'STORAGE') {
                notify('Проверьте схему SQLite (версия 5), права и ключ Encounter.', true);
            }
            else notify('Проверьте ключ доступа и заполненные поля.', true);
        } catch {
            notify('Не удалось подтвердить сохранение. Проверьте соединение.', true);
        } finally {
            controls.forEach(item => item.disabled = false);
        }
    });
})();
