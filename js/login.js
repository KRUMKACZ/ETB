(() => {
    const password = document.getElementById('password');
    const reveal = document.getElementById('reveal');
    const caps = document.getElementById('caps');
    function show(visible) {
        password.type = visible ? 'text' : 'password';
        reveal.setAttribute('aria-pressed', String(visible));
        reveal.setAttribute('aria-label', visible ? 'Скрыть пароль' : 'Показать пароль');
    }
    reveal.hidden = false;
    reveal.addEventListener('click', () => show(password.type === 'password'));
    for (const event of ['keydown', 'keyup']) {
        password.addEventListener(event, e => { caps.hidden = !e.getModifierState('CapsLock'); });
    }
    password.addEventListener('blur', () => { caps.hidden = true; });
    password.form.addEventListener('submit', () => show(false));
    window.addEventListener('pageshow', () => show(false));
})();
