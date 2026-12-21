(() => {
    const field = document.getElementById('coords');
    const button = document.getElementById('coordsButton');
    let timer;
    button.onclick = async () => {
        let copied = false;
        try {
            await navigator.clipboard.writeText(field.value);
            copied = true;
        } catch {
            // В локальном Open Server по HTTP Clipboard API может быть недоступен.
            field.focus();
            field.select();
            try { copied = document.execCommand('copy'); } catch {}
        }
        button.textContent = copied ? 'Скопировано' : 'Нажмите Ctrl+C';
        clearTimeout(timer);
        timer = setTimeout(() => { button.textContent = 'Копировать'; }, 2500);
    };

    const input = document.getElementById('ngrokUrl');
    const form = input.form;
    const submit = form.querySelector('[type=submit]');
    const note = form.querySelector('.et-hook');
    const dismiss = note.querySelector('button');
    function show(state, title, message) {
        note.hidden = false;
        note.dataset.state = state;
        note.querySelector('span').textContent = {success: '✓', error: '!', warning: '?', pending: '…'}[state];
        note.querySelector('strong').textContent = title;
        note.querySelector('p').textContent = message;
        dismiss.hidden = state === 'pending';
    }
    dismiss.onclick = () => { note.hidden = true; input.focus(); };
    input.oninput = () => { note.hidden = true; };
    form.onsubmit = async event => {
        event.preventDefault();
        const body = new FormData(form);
        submit.disabled = true;
        input.readOnly = true;
        show('pending', 'Проверяем адрес', 'Ожидаем ответ Telegram…');
        try {
            const response = await fetch(form.action, {method: 'POST', body});
            if (response.status === 401) {
                window.location.assign('/login.php');
                return;
            }
            const result = await response.json();
            if (!['success', 'error', 'warning'].includes(result.state)) throw Error();
            show(result.state, result.title, result.message);
        } catch {
            show('warning', 'Статус неизвестен', 'Нет ответа от панели. Проверьте подключение и повторите попытку.');
        } finally {
            submit.disabled = false;
            input.readOnly = false;
        }
    };
})();
