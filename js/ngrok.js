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
})();
